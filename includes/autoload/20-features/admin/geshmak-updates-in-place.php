<?php
/** בס״ד
 * GESHMAK UPDATES: CHECK ALL, UPDATE ALL, UPDATE IN PLACE
 *
 * Adds two buttons above the plugin table on Geshmak > Updates ("Check for updates"
 * and "Update all"), and runs every update on that screen without leaving it, through
 * WordPress's own `update-plugin` AJAX action (the one the Plugins page uses).
 *
 * Identical in every Geshmak plugin on purpose, like the table itself: every function
 * uses the shared `geshmak_updates_bulk_` namespace and is function_exists()-guarded,
 * so whichever copy loads first does the work.
 *
 * It wraps the table rather than editing it: whichever copy of
 * geshmak-updates-channels.php draws the table, including an older one, gets the
 * buttons. The "Update now" links are picked up by their own address, so without
 * JavaScript they still work the standard WordPress way.
 *
 * DEVELOPED BY TOM KRIHA GOLDSTEIN // GESHMAK // https://geshmak.com.au/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'geshmak_updates_bulk_register' ) ) {

	// After the table's own priority-21 registration: same section id, so this one wins.
	add_action( 'admin_init', 'geshmak_updates_bulk_register', 22 );

	/**
	 * Take over the table section so the buttons and script surround the table.
	 *
	 * @return void
	 */
	function geshmak_updates_bulk_register() {
		if ( ! function_exists( 'geshmak_updates_table_render' ) ) {
			return;
		}
		add_settings_section(
			'geshmak_updates_channels',
			__( 'Geshmak plugins', 'geshmak-updates' ),
			'geshmak_updates_bulk_render',
			defined( 'GESHMAK_UPDATES_SETTINGS_SLUG' ) ? GESHMAK_UPDATES_SETTINGS_SLUG : 'geshmak-updates'
		);
	}
}

if ( ! function_exists( 'geshmak_updates_bulk_render' ) ) {
	/**
	 * Render the buttons, the table and the script that updates in place.
	 *
	 * @return void
	 */
	function geshmak_updates_bulk_render() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			geshmak_updates_table_render();
			return;
		}

		$check_url = wp_nonce_url( admin_url( 'admin-post.php?action=geshmak_updates_check_all' ), 'geshmak_updates_check_all' );
		?>
		<div id="geshmak-updates-bulk">
			<p>
				<a href="<?php echo esc_url( $check_url ); ?>" class="button" id="geshmak-updates-check-all"><?php echo esc_html__( 'Check for updates', 'geshmak-updates' ); ?></a>
				<button type="button" class="button button-primary" id="geshmak-updates-update-all" style="display:none"><?php echo esc_html__( 'Update all', 'geshmak-updates' ); ?></button>
				<span id="geshmak-updates-status" role="status" aria-live="polite" style="display:inline-block;margin-left:.5em;line-height:30px"></span>
			</p>
			<?php geshmak_updates_table_render(); ?>
		</div>
		<?php
		$config = array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'updates' ),
			'text'    => array(
				'updateAll' => __( 'Update all', 'geshmak-updates' ),
				'updating'  => __( 'Updating…', 'geshmak-updates' ),
				'waiting'   => __( 'Waiting…', 'geshmak-updates' ),
				'updated'   => __( 'Updated', 'geshmak-updates' ),
				'failed'    => __( 'Update failed:', 'geshmak-updates' ),
				'unknown'   => __( 'no clear answer from the site. Reload the page to see the installed version.', 'geshmak-updates' ),
				'checking'  => __( 'Checking…', 'geshmak-updates' ),
				'done'      => __( 'All updates installed.', 'geshmak-updates' ),
				'problems'  => __( 'Finished with errors. See the table.', 'geshmak-updates' ),
			),
		);
		?>
		<script>
		( function ( config ) {
			var root = document.getElementById( 'geshmak-updates-bulk' );
			if ( ! root || ! window.fetch || ! window.URL ) {
				return;
			}

			var updateAll = document.getElementById( 'geshmak-updates-update-all' );
			var checkAll  = document.getElementById( 'geshmak-updates-check-all' );
			var status    = document.getElementById( 'geshmak-updates-status' );
			var queue     = Promise.resolve();
			var pending   = 0;
			var failures  = 0;

			// "Update now" links not already queued.
			function links() {
				return Array.prototype.filter.call(
					root.querySelectorAll( 'a[href*="action=upgrade-plugin"]' ),
					function ( link ) {
						return ! link.getAttribute( 'data-geshmak-queued' );
					}
				);
			}

			function refreshButton() {
				var count = links().length;
				updateAll.style.display = count ? '' : 'none';
				updateAll.textContent = config.text.updateAll + ' (' + count + ')';
			}

			// A line under the version number that says how this plugin's update is going.
			function note( row, message, isError ) {
				var cell = row.cells[1];
				var line = cell.querySelector( '.geshmak-updates-note' );
				if ( ! line ) {
					line = document.createElement( 'div' );
					line.className = 'geshmak-updates-note';
					cell.appendChild( line );
				}
				line.textContent = message;
				line.style.color = isError ? '#b32d2e' : '';
			}

			// Replace "1.0.0 / Update available: 1.1.0" with the new version.
			function showVersion( row, version ) {
				var cell = row.cells[1];
				cell.textContent = version;
			}

			function install( link, row ) {
				var file = new URL( link.href, window.location.href ).searchParams.get( 'plugin' );
				var body = new URLSearchParams();
				body.set( 'action', 'update-plugin' );
				body.set( '_ajax_nonce', config.nonce );
				body.set( 'plugin', file );
				body.set( 'slug', file.split( '/' )[0] );

				note( row, config.text.updating );

				return fetch( config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
					.then( function ( response ) {
						return response.json();
					} )
					.then( function ( result ) {
						var data = ( result && result.data ) || {};
						if ( ! result || ! result.success ) {
							throw new Error( data.errorMessage || config.text.unknown );
						}
						// WordPress answers "Version 1.2.3"; the column holds the number only.
						var match = /[0-9][0-9A-Za-z.+-]*$/.exec( data.newVersion || '' );
						if ( match ) {
							showVersion( row, match[0] );
						}
						note( row, config.text.updated );
						// Remove the link and the separator beside it.
						var next = link.nextSibling || link.previousSibling;
						if ( next && 3 === next.nodeType ) {
							next.parentNode.removeChild( next );
						}
						link.parentNode.removeChild( link );
					} )
					.catch( function ( error ) {
						failures++;
						var message = error instanceof SyntaxError || error instanceof TypeError ? config.text.unknown : error.message;
						note( row, config.text.failed + ' ' + message, true );
						link.removeAttribute( 'data-geshmak-queued' );
					} );
			}

			// One at a time: WordPress puts the site into maintenance mode while it updates.
			function add( link ) {
				if ( link.getAttribute( 'data-geshmak-queued' ) ) {
					return;
				}
				var row = link.closest( 'tr' );
				link.setAttribute( 'data-geshmak-queued', '1' );
				if ( ! pending ) {
					failures = 0;
					status.textContent = config.text.updating;
				}
				pending++;
				note( row, config.text.waiting );
				refreshButton();

				queue = queue.then( function () {
					return install( link, row );
				} ).then( function () {
					pending--;
					if ( ! pending ) {
						status.textContent = failures ? config.text.problems : config.text.done;
						refreshButton();
					}
				} );
			}

			root.addEventListener( 'click', function ( event ) {
				var link = event.target.closest( 'a[href*="action=upgrade-plugin"]' );
				if ( link ) {
					event.preventDefault();
					add( link );
				}
			} );

			updateAll.addEventListener( 'click', function () {
				links().forEach( add );
			} );

			checkAll.addEventListener( 'click', function ( event ) {
				if ( pending ) {
					event.preventDefault();
					return;
				}
				status.textContent = config.text.checking;
			} );

			// Leaving mid-update would drop the rest of the queue.
			window.addEventListener( 'beforeunload', function ( event ) {
				if ( pending ) {
					event.preventDefault();
					event.returnValue = '';
				}
			} );

			refreshButton();
		}( <?php echo wp_json_encode( $config ); ?> ) );
		</script>
		<?php
	}
}

if ( ! function_exists( 'geshmak_updates_bulk_check' ) ) {

	add_action( 'admin_post_geshmak_updates_check_all', 'geshmak_updates_bulk_check' );

	/**
	 * Check every registered Geshmak plugin for updates, then return to the screen.
	 *
	 * @return void
	 */
	function geshmak_updates_bulk_check() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'You are not allowed to update plugins.', 'geshmak-updates' ) );
		}
		check_admin_referer( 'geshmak_updates_check_all' );

		$sources = ( isset( $GLOBALS['geshmak_update_sources'] ) && is_array( $GLOBALS['geshmak_update_sources'] ) )
			? $GLOBALS['geshmak_update_sources']
			: array();

		foreach ( array_keys( $sources ) as $slug ) {
			// One GitHub request per plugin: allow each its own time.
			if ( function_exists( 'set_time_limit' ) ) {
				set_time_limit( 60 );
			}
			add_filter( 'puc_check_now-' . $slug, '__return_true' );
			do_action( 'puc_cron_check_updates-' . $slug );
		}

		delete_site_transient( 'update_plugins' );
		wp_update_plugins();

		$page = defined( 'GESHMAK_UPDATES_SETTINGS_SLUG' ) ? GESHMAK_UPDATES_SETTINGS_SLUG : 'geshmak-updates';
		wp_safe_redirect( admin_url( 'admin.php?page=' . $page . '&geshmak_checked=1' ) );
		exit;
	}
}
