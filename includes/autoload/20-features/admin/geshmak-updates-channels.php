<?php
/** בס״ד
 * GESHMAK! UPDATE CHANNELS
 *
 * Adds a table to the shared "Geshmak!" > Updates screen: for each installed Geshmak!
 * plugin, its version, actions and a choice of Production (the default) or Development.
 *
 *   Production  - stable releases only. A GitHub release marked "pre-release" is
 *                 never offered. This is how every site behaves unless it is
 *                 switched.
 *   Development - also takes releases marked "pre-release" on GitHub, so a build
 *                 can be tested on a chosen site through the normal update path
 *                 (and its auto-update switch) before it is released to everyone.
 *
 * The choice is stored in the site option `geshmak_update_channels` as
 * slug => 'development'. A slug that is absent is on Production, so a missing or
 * damaged option can only ever mean "stable only".
 *
 * Identical in every Geshmak! plugin on purpose, like the Updates screen itself:
 * every function uses the shared `geshmak_updates_` namespace and is
 * function_exists()-guarded, so whichever copy loads first does the work. The table
 * is added as a settings section on the Updates page's own slug rather than by
 * editing the page file, so it appears even when an older copy of that file owns
 * the page.
 *
 * HOW A PLUGIN TAKES PART
 * The plugin's main file reads the option itself, because it builds its update
 * checker before this file loads (see CLAUDE.md > Plugin Update Checker):
 *
 *   $channels = get_option( 'geshmak_update_channels', array() );
 *   if ( is_array( $channels ) && isset( $channels['geshmak-my-plugin'] ) && 'development' === $channels['geshmak-my-plugin'] ) {
 *       $api = $myUpdateChecker->getVcsApi();
 *       $api->setReleaseFilter( '__return_true', $api::RELEASE_FILTER_ALL );
 *   }
 *
 * and says so in its update-source registration with `'channels' => true`. A plugin
 * that has not been updated this way is listed as Production only.
 *
 * RELEASING TO THE DEVELOPMENT CHANNEL
 * Give the build a pre-release version (3.16.0-beta.1: it sorts below 3.16.0) and
 * run `gh release create 3.16.0-beta.1 --prerelease`. Promoting it is a normal
 * release of 3.16.0.
 *
 * DEVELOPED BY TOM GOLDSTEIN > GESHMAK! > https://geshmak.com.au/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'GESHMAK_UPDATES_CHANNELS_OPTION' ) ) {
	define( 'GESHMAK_UPDATES_CHANNELS_OPTION', 'geshmak_update_channels' );
}
// Same values as the Updates screen's own constants (that file loads after this one).
if ( ! defined( 'GESHMAK_UPDATES_SETTINGS_GROUP' ) ) {
	define( 'GESHMAK_UPDATES_SETTINGS_GROUP', 'geshmak_updates_settings_group' );
}
if ( ! defined( 'GESHMAK_UPDATES_SETTINGS_SLUG' ) ) {
	define( 'GESHMAK_UPDATES_SETTINGS_SLUG', 'geshmak-updates' );
}

// ---------------------------------------------------------------------------
// HELPERS
// ---------------------------------------------------------------------------

if ( ! function_exists( 'geshmak_updates_channel_for' ) ) {
	/**
	 * The channel a plugin is on: 'development' only when the site was switched,
	 * otherwise 'production'.
	 *
	 * @param string $slug Plugin slug as registered in $GLOBALS['geshmak_update_sources'].
	 * @return string 'production' or 'development'.
	 */
	function geshmak_updates_channel_for( $slug ) {
		$channels = get_option( GESHMAK_UPDATES_CHANNELS_OPTION, array() );
		if ( is_array( $channels ) && isset( $channels[ $slug ] ) && 'development' === $channels[ $slug ] ) {
			return 'development';
		}
		return 'production';
	}
}

if ( ! function_exists( 'geshmak_updates_channel_sources' ) ) {
	/**
	 * Every Geshmak! plugin that registered itself for updates, by slug.
	 *
	 * @return array slug => { label, repo, channels? }.
	 */
	function geshmak_updates_channel_sources() {
		$sources = ( isset( $GLOBALS['geshmak_update_sources'] ) && is_array( $GLOBALS['geshmak_update_sources'] ) )
			? $GLOBALS['geshmak_update_sources']
			: array();
		ksort( $sources );
		return $sources;
	}
}

// ---------------------------------------------------------------------------
// SETTINGS
// ---------------------------------------------------------------------------

if ( ! function_exists( 'geshmak_updates_channels_register' ) ) {

	add_action( 'admin_init', 'geshmak_updates_channels_register', 20 );

	/**
	 * Register the channel option. The table's section is added further down.
	 *
	 * @return void
	 */
	function geshmak_updates_channels_register() {
		register_setting(
			GESHMAK_UPDATES_SETTINGS_GROUP,
			GESHMAK_UPDATES_CHANNELS_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'geshmak_updates_sanitize_channels',
				'default'           => array(),
			)
		);
	}
}

if ( ! function_exists( 'geshmak_updates_sanitize_channels' ) ) {
	/**
	 * Keep only 'development' choices for plugins that are registered and take part.
	 * Anything not posted for a registered plugin goes back to Production; entries for
	 * plugins that are not active right now are left as they were.
	 *
	 * @param mixed $value Posted slug => channel array.
	 * @return array slug => 'development'.
	 */
	function geshmak_updates_sanitize_channels( $value ) {
		$old = get_option( GESHMAK_UPDATES_CHANNELS_OPTION, array() );
		$old = is_array( $old ) ? $old : array();

		if ( ! is_array( $value ) ) {
			return $old;
		}

		$new = $old;
		foreach ( geshmak_updates_channel_sources() as $slug => $source ) {
			if ( empty( $source['channels'] ) ) {
				continue;
			}
			if ( isset( $value[ $slug ] ) && 'development' === $value[ $slug ] ) {
				$new[ $slug ] = 'development';
			} else {
				unset( $new[ $slug ] );
			}
		}
		return $new;
	}
}

if ( ! function_exists( 'geshmak_updates_channels_changed' ) ) {

	add_action( 'update_option_' . GESHMAK_UPDATES_CHANNELS_OPTION, 'geshmak_updates_channels_changed', 10, 2 );
	add_action(
		'add_option_' . GESHMAK_UPDATES_CHANNELS_OPTION,
		function ( $option, $value ) {
			geshmak_updates_channels_changed( array(), $value );
		},
		10,
		2
	);

	/**
	 * A plugin's channel changed: forget the update checker's saved result for it, so
	 * the next check uses the new channel instead of waiting out the 12-hour cache.
	 *
	 * @param mixed $old Previous value.
	 * @param mixed $new New value.
	 * @return void
	 */
	function geshmak_updates_channels_changed( $old, $new ) {
		$old = is_array( $old ) ? $old : array();
		$new = is_array( $new ) ? $new : array();

		$changed = false;
		foreach ( array_unique( array_merge( array_keys( $old ), array_keys( $new ) ) ) as $slug ) {
			$was = isset( $old[ $slug ] ) && 'development' === $old[ $slug ];
			$now = isset( $new[ $slug ] ) && 'development' === $new[ $slug ];
			if ( $was !== $now ) {
				// The update checker's own book-keeping option (external_updates-{slug}).
				delete_site_option( 'external_updates-' . $slug );
				$changed = true;
			}
		}
		if ( $changed ) {
			delete_site_transient( 'update_plugins' );
		}
	}
}

// ---------------------------------------------------------------------------
// TABLE
//
// Every function here is named geshmak_updates_table_*. Older copies of this file in
// other Geshmak! plugins may load first and win the older names, so the table uses
// names of its own and takes over the section at priority 21.
// ---------------------------------------------------------------------------

if ( ! function_exists( 'geshmak_updates_table_register' ) ) {

	// After any copy's priority-20 registration: same section id, so this one wins.
	add_action( 'admin_init', 'geshmak_updates_table_register', 21 );

	/**
	 * Add the plugin table section to the Updates screen.
	 *
	 * @return void
	 */
	function geshmak_updates_table_register() {
		add_settings_section(
			'geshmak_updates_channels',
			__( 'Geshmak! plugins', 'geshmak-updates' ),
			'geshmak_updates_table_render',
			GESHMAK_UPDATES_SETTINGS_SLUG
		);
	}
}

if ( ! function_exists( 'geshmak_updates_table_rows' ) ) {
	/**
	 * Every installed Geshmak! plugin, active or not, matched to its update registration.
	 *
	 * A plugin's folder is not always its update slug, so a registration also matches on
	 * its repository's name or its main file's name.
	 *
	 * @return array plugin file => { slug, name, version, source|null }.
	 */
	function geshmak_updates_table_rows() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$sources = geshmak_updates_channel_sources();
		$rows    = array();

		foreach ( get_plugins() as $file => $data ) {
			$folder = dirname( $file );
			$slug   = '';

			foreach ( $sources as $key => $source ) {
				if ( $folder === $key || basename( $file, '.php' ) === $key || ( ! empty( $source['repo'] ) && basename( $source['repo'] ) === $folder ) ) {
					$slug = $key;
					break;
				}
			}

			if ( '' === $slug && 0 !== strpos( $folder, 'geshmak-' ) ) {
				continue;
			}

			$rows[ $file ] = array(
				'slug'    => '' !== $slug ? $slug : $folder,
				'name'    => $data['Name'],
				'version' => $data['Version'],
				'source'  => '' !== $slug ? $sources[ $slug ] : null,
			);
		}

		return $rows;
	}
}

if ( ! function_exists( 'geshmak_updates_table_actions' ) ) {
	/**
	 * The action links for one plugin, limited to what the user is allowed to do.
	 *
	 * @param string $file       Plugin file (folder/file.php).
	 * @param array  $row        One row from geshmak_updates_table_rows().
	 * @param bool   $has_update Whether a newer version is known.
	 * @return string[] Escaped links.
	 */
	function geshmak_updates_table_actions( $file, $row, $has_update ) {
		$actions = array();
		$active  = is_plugin_active( $file );
		$encoded = rawurlencode( $file );

		// Only a plugin with a running update checker can show details or be checked.
		if ( null !== $row['source'] ) {
			$actions[] = sprintf(
				'<a href="%1$s" class="thickbox open-plugin-details-modal">%2$s</a>',
				esc_url( self_admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . rawurlencode( $row['slug'] ) . '&section=changelog&TB_iframe=true&width=600&height=800' ) ),
				esc_html__( 'View details', 'geshmak-updates' )
			);
			if ( current_user_can( 'update_plugins' ) ) {
				$actions[] = sprintf(
					'<a href="%1$s">%2$s</a>',
					esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=geshmak_updates_check&slug=' . rawurlencode( $row['slug'] ) ), 'geshmak_updates_check' ) ),
					esc_html__( 'Check for updates', 'geshmak-updates' )
				);
			}
		}

		if ( $has_update && current_user_can( 'update_plugins' ) ) {
			$actions[] = sprintf(
				'<a href="%1$s"><strong>%2$s</strong></a>',
				esc_url( wp_nonce_url( self_admin_url( 'update.php?action=upgrade-plugin&plugin=' . $encoded ), 'upgrade-plugin_' . $file ) ),
				esc_html__( 'Update now', 'geshmak-updates' )
			);
		}

		if ( $active && current_user_can( 'deactivate_plugin', $file ) ) {
			$actions[] = sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( wp_nonce_url( self_admin_url( 'plugins.php?action=deactivate&plugin=' . $encoded ), 'deactivate-plugin_' . $file ) ),
				esc_html__( 'Deactivate', 'geshmak-updates' )
			);
		} elseif ( ! $active && current_user_can( 'activate_plugin', $file ) ) {
			$actions[] = sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . $encoded ), 'activate-plugin_' . $file ) ),
				esc_html__( 'Activate', 'geshmak-updates' )
			);
		}

		return $actions;
	}
}

if ( ! function_exists( 'geshmak_updates_table_render' ) ) {
	/**
	 * Render the plugin table: version, actions and update channel.
	 *
	 * @return void
	 */
	function geshmak_updates_table_render() {
		add_thickbox();
		wp_enqueue_script( 'plugin-install' );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses a message.
		if ( isset( $_GET['geshmak_checked'] ) ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Checked for updates.', 'geshmak-updates' ) . '</p></div>';
		}

		echo '<p>' . esc_html__( 'Production gives a plugin stable releases only, and is the right choice for a live site. Development also takes releases marked "pre-release" on GitHub. Switching back to Production does not downgrade. Press "Save Changes" after changing a channel.', 'geshmak-updates' ) . '</p>';

		$rows = geshmak_updates_table_rows();
		if ( empty( $rows ) ) {
			echo '<p>' . esc_html__( 'No Geshmak! plugins are installed.', 'geshmak-updates' ) . '</p>';
			return;
		}

		$updates = get_site_transient( 'update_plugins' );

		echo '<table class="widefat striped" style="max-width:70rem"><thead><tr>';
		echo '<th scope="col">' . esc_html__( 'Plugin', 'geshmak-updates' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Version', 'geshmak-updates' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Actions', 'geshmak-updates' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Channel', 'geshmak-updates' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $rows as $file => $row ) {
			$new        = ( is_object( $updates ) && ! empty( $updates->response[ $file ]->new_version ) ) ? (string) $updates->response[ $file ]->new_version : '';
			$has_update = '' !== $new && $new !== $row['version'];
			$takes      = ! empty( $row['source']['channels'] );
			$channel    = $takes ? geshmak_updates_channel_for( $row['slug'] ) : 'production';

			echo '<tr><th scope="row">' . esc_html( $row['name'] );
			if ( ! is_plugin_active( $file ) ) {
				echo '<br /><span class="description">' . esc_html__( 'Inactive', 'geshmak-updates' ) . '</span>';
			}
			echo '</th>';

			echo '<td>' . esc_html( $row['version'] );
			if ( $has_update ) {
				echo '<br /><strong>' . esc_html(
					/* translators: %s: version number. */
					sprintf( __( 'Update available: %s', 'geshmak-updates' ), $new )
				) . '</strong>';
			}
			echo '</td>';

			// Each link is escaped where it is built.
			echo '<td>' . implode( ' | ', geshmak_updates_table_actions( $file, $row, $has_update ) ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

			printf(
				'<td><select name="%1$s" aria-label="%2$s" %3$s><option value="production" %4$s>%5$s</option><option value="development" %6$s>%7$s</option></select>',
				esc_attr( GESHMAK_UPDATES_CHANNELS_OPTION . '[' . $row['slug'] . ']' ),
				/* translators: %s: plugin name. */
				esc_attr( sprintf( __( 'Update channel for %s', 'geshmak-updates' ), $row['name'] ) ),
				disabled( $takes, false, false ),
				selected( 'production', $channel, false ),
				esc_html__( 'Production', 'geshmak-updates' ),
				selected( 'development', $channel, false ),
				esc_html__( 'Development', 'geshmak-updates' )
			);
			if ( ! $takes && is_plugin_active( $file ) ) {
				echo '<br /><span class="description">' . esc_html__( 'Production only until this plugin is updated.', 'geshmak-updates' ) . '</span>';
			}
			echo '</td></tr>';
		}

		echo '</tbody></table>';
	}
}

// ---------------------------------------------------------------------------
// CHECK FOR UPDATES
// ---------------------------------------------------------------------------

if ( ! function_exists( 'geshmak_updates_table_check' ) ) {

	add_action( 'admin_post_geshmak_updates_check', 'geshmak_updates_table_check' );

	/**
	 * Check one plugin for updates now, then return to the Updates screen.
	 *
	 * Runs the update checker through its own scheduled hook, forced to check.
	 *
	 * @return void
	 */
	function geshmak_updates_table_check() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'You are not allowed to update plugins.', 'geshmak-updates' ) );
		}
		check_admin_referer( 'geshmak_updates_check' );

		$slug    = isset( $_GET['slug'] ) ? sanitize_key( wp_unslash( $_GET['slug'] ) ) : '';
		$sources = geshmak_updates_channel_sources();
		if ( isset( $sources[ $slug ] ) ) {
			add_filter( 'puc_check_now-' . $slug, '__return_true' );
			do_action( 'puc_cron_check_updates-' . $slug );
			delete_site_transient( 'update_plugins' );
			wp_update_plugins();
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . GESHMAK_UPDATES_SETTINGS_SLUG . '&geshmak_checked=1' ) );
		exit;
	}
}
