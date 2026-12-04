<?php
/** בס״ד
 * ELEMENTOR (V3) DYNAMIC TAGS
 *
 * Registers Luach dynamic tags so any Heading / Text / Button widget can bind to
 * this week's parsha, candle lighting, today's Hebrew date, the next holiday, a
 * chosen zman, etc. — mirroring the shortcode coverage. Every tag calls the shared
 * Hebcal service. Tag settings allow per-instance location / transliteration override.
 *
 * Output is plain text (dynamic tags feed into widgets that handle their own markup).
 *
 * DEVELOPED BY TOM KRIHA GOLDSTEIN // GESHMAK // https://geshmak.com.au/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Plugin' ) ) {
	return;
}

// Tag classes are defined lazily on the registration hook, when Elementor's
// base Tag class is guaranteed to be loaded.
add_action( 'elementor/dynamic_tags/register', 'geshmak_luach_register_dynamic_tags' );

if ( ! function_exists( 'geshmak_luach_register_dynamic_tags' ) ) {
	/**
	 * Define and register the Luach dynamic tags + group.
	 *
	 * @param mixed $tags Elementor dynamic tags manager.
	 * @return void
	 */
	function geshmak_luach_register_dynamic_tags( $tags ) {

		if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
			return;
		}

		geshmak_luach_define_dynamic_tag_classes();

		// Register the Luach group (literal string key — no Pro-only constants).
		if ( method_exists( $tags, 'register_group' ) ) {
			$tags->register_group( 'geshmak-luach', array( 'title' => __( 'Luach', 'geshmak-luach' ) ) );
		}

		$classes = array(
			'Geshmak_Luach_Tag_Parsha',
			'Geshmak_Luach_Tag_Special_Shabbos',
			'Geshmak_Luach_Tag_Candles',
			'Geshmak_Luach_Tag_Havdalah',
			'Geshmak_Luach_Tag_Hebrew_Date',
			'Geshmak_Luach_Tag_Next_Holiday',
			'Geshmak_Luach_Tag_Zman',
			'Geshmak_Luach_Tag_Convert',
			'Geshmak_Luach_Tag_Assur_Melacha',
			'Geshmak_Luach_Tag_Learning',
		);

		foreach ( $classes as $class ) {
			if ( ! class_exists( $class ) ) {
				continue;
			}
			try {
				if ( method_exists( $tags, 'register' ) ) {
					$tags->register( new $class() );
				} elseif ( method_exists( $tags, 'register_tag' ) ) {
					$tags->register_tag( $class );
				}
			} catch ( \Throwable $e ) {
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( '[Geshmak Luach] Dynamic tag ' . $class . ' skipped: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
				}
			}
		}
	}
}

if ( ! function_exists( 'geshmak_luach_parsha_name' ) ) {
	/**
	 * Strip the "Parshas" / "Parashat" / "Parsha" / "פרשת" lead-in from a parsha title.
	 *
	 * @param string $title Parsha title as returned by the service.
	 * @return string Just the parsha name.
	 */
	function geshmak_luach_parsha_name( $title ) {
		$name = preg_replace( '/^\s*(?:Par(?:a)?sh(?:at|as|ah|a)?|פרשת)\s+/iu', '', (string) $title );
		return null === $name || '' === trim( $name ) ? (string) $title : trim( $name );
	}
}

if ( ! function_exists( 'geshmak_luach_learning_labels' ) ) {
	/**
	 * Daily-learning schedules available to the learning tag: slug => label.
	 * Slugs are the ones get_holidays() understands.
	 *
	 * @return array
	 */
	function geshmak_luach_learning_labels() {
		return array(
			'dafyomi'                  => __( 'Daf Yomi (Talmud Bavli)', 'geshmak-luach' ),
			'mishnayomi'               => __( 'Mishna Yomis', 'geshmak-luach' ),
			'nachyomi'                 => __( 'Nach Yomi', 'geshmak-luach' ),
			'yerushalmi'               => __( 'Yerushalmi Yomi (Vilna)', 'geshmak-luach' ),
			'yerushalmi_schottenstein' => __( 'Yerushalmi Yomi (Schottenstein)', 'geshmak-luach' ),
			'tanachyomi'               => __( 'Tanach Yomi', 'geshmak-luach' ),
			'tehillim'                 => __( 'Daily Tehillim (monthly cycle)', 'geshmak-luach' ),
			'rambam1'                  => __( 'Daily Rambam (1 chapter)', 'geshmak-luach' ),
			'rambam3'                  => __( 'Daily Rambam (3 chapters)', 'geshmak-luach' ),
			'seferhamitzvos'           => __( 'Sefer Hamitzvos', 'geshmak-luach' ),
			'kitzur'                   => __( 'Kitzur Shulchan Aruch', 'geshmak-luach' ),
			'arukhhashulchan'          => __( 'Aruch Hashulchan Yomi', 'geshmak-luach' ),
			'chofetzchaim'             => __( 'Chofetz Chaim Yomi', 'geshmak-luach' ),
			'shemirashalashon'         => __( 'Shemiras Halashon Yomi', 'geshmak-luach' ),
			'pirkeiavos'               => __( 'Pirkei Avos (summer Shabbosos)', 'geshmak-luach' ),
			'dafweek'                  => __( 'Daf-a-Week (Shabbos only)', 'geshmak-luach' ),
		);
	}
}

if ( ! function_exists( 'geshmak_luach_define_dynamic_tag_classes' ) ) {
	/**
	 * Define the Luach dynamic tag classes (guarded against redefinition).
	 *
	 * @return void
	 */
	function geshmak_luach_define_dynamic_tag_classes() {

		if ( class_exists( 'Geshmak_Luach_Tag_Base' ) ) {
			return;
		}

		/**
		 * Shared base for all Luach text tags.
		 */
		abstract class Geshmak_Luach_Tag_Base extends \Elementor\Core\DynamicTags\Tag {

			public function get_group() {
				return 'geshmak-luach';
			}

			public function get_categories() {
				// Literal category keys — avoids Pro-only Module constants.
				return array( 'text' );
			}

			/**
			 * Common location / transliteration override controls.
			 */
			protected function register_controls() {
				$this->add_control(
					'geonameid',
					array(
						'label'       => __( 'GeoNames ID (override)', 'geshmak-luach' ),
						'type'        => \Elementor\Controls_Manager::TEXT,
						'description' => __( 'Leave blank to use the site default location.', 'geshmak-luach' ),
					)
				);
				$this->add_control(
					'translit',
					array(
						'label'   => __( 'Transliteration', 'geshmak-luach' ),
						'type'    => \Elementor\Controls_Manager::SELECT,
						'default' => '',
						'options' => array_merge(
							array( '' => __( 'Site default', 'geshmak-luach' ) ),
							geshmak_luach_translit_schemes()
						),
					)
				);
			}

			/**
			 * Build service args from the shared controls.
			 *
			 * @return array
			 */
			protected function service_args() {
				$settings = $this->get_settings();
				$args     = array();
				if ( ! empty( $settings['geonameid'] ) ) {
					$args['geonameid'] = $settings['geonameid'];
				}
				if ( ! empty( $settings['translit'] ) ) {
					$args['translit'] = $settings['translit'];
				}
				return $args;
			}

			/**
			 * Echo a plain-text value.
			 *
			 * @param string $value
			 * @return void
			 */
			protected function output( $value ) {
				echo esc_html( $value );
			}
		}

		/**
		 * This week's parsha.
		 */
		class Geshmak_Luach_Tag_Parsha extends Geshmak_Luach_Tag_Base {
			public function get_name() {
				return 'geshmak-luach-parsha';
			}
			public function get_title() {
				return __( 'Luach: Parsha', 'geshmak-luach' );
			}
			public function render() {
				$data = geshmak_luach_service()->get_parsha( $this->service_args() );
				if ( ! empty( $data['items'][0]['title'] ) ) {
					// Just the name ("Toldos"), without the "Parshas" / "Parashat" lead-in.
					$this->output( geshmak_luach_parsha_name( $data['items'][0]['title'] ) );
				}
			}
		}

		/**
		 * This week's special Shabbos (Zachor, Parah, HaChodesh, Shekalim, HaGadol,
		 * Shuva…). Renders nothing on an ordinary week, so it can sit in a layout
		 * permanently and simply disappear when it does not apply.
		 */
		class Geshmak_Luach_Tag_Special_Shabbos extends Geshmak_Luach_Tag_Base {
			public function get_name() {
				return 'geshmak-luach-special-shabbos';
			}
			public function get_title() {
				return __( 'Luach: Special Shabbos', 'geshmak-luach' );
			}
			public function render() {
				$data = geshmak_luach_service()->get_parsha( $this->service_args() );
				if ( ! empty( $data['items'][0]['special']['title'] ) ) {
					$this->output( $data['items'][0]['special']['title'] );
				}
			}
		}

		/**
		 * Next candle lighting time.
		 */
		class Geshmak_Luach_Tag_Candles extends Geshmak_Luach_Tag_Base {
			public function get_name() {
				return 'geshmak-luach-candles';
			}
			public function get_title() {
				return __( 'Luach: Candle Lighting', 'geshmak-luach' );
			}
			public function render() {
				$data = geshmak_luach_service()->get_candle_times( $this->service_args() );
				foreach ( (array) $data['items'] as $item ) {
					if ( 'candles' === $item['category'] ) {
						$this->output( $item['time'] ? $item['time'] : geshmak_luach_format_time( $item['date'] ) );
						return;
					}
				}
			}
		}

		/**
		 * Next havdalah time.
		 */
		class Geshmak_Luach_Tag_Havdalah extends Geshmak_Luach_Tag_Base {
			public function get_name() {
				return 'geshmak-luach-havdalah';
			}
			public function get_title() {
				return __( 'Luach: Havdalah', 'geshmak-luach' );
			}
			public function render() {
				$data = geshmak_luach_service()->get_candle_times( $this->service_args() );
				foreach ( (array) $data['items'] as $item ) {
					if ( 'havdalah' === $item['category'] ) {
						$this->output( $item['time'] ? $item['time'] : geshmak_luach_format_time( $item['date'] ) );
						return;
					}
				}
			}
		}

		/**
		 * Today's Hebrew date.
		 */
		class Geshmak_Luach_Tag_Hebrew_Date extends Geshmak_Luach_Tag_Base {
			public function get_name() {
				return 'geshmak-luach-hebrew-date';
			}
			public function get_title() {
				return __( 'Luach: Hebrew Date (today)', 'geshmak-luach' );
			}
			public function render() {
				$data  = geshmak_luach_service()->get_hebrew_date( $this->service_args() );
				$value = ! empty( $data['display'] ) ? $data['display'] : ( ! empty( $data['hebrew'] ) ? $data['hebrew'] : '' );
				if ( $value ) {
					$this->output( $value );
				}
			}
		}

		/**
		 * Next holiday.
		 */
		class Geshmak_Luach_Tag_Next_Holiday extends Geshmak_Luach_Tag_Base {
			public function get_name() {
				return 'geshmak-luach-next-holiday';
			}
			public function get_title() {
				return __( 'Luach: Next Holiday', 'geshmak-luach' );
			}
			public function render() {
				$args             = $this->service_args();
				$args['upcoming'] = true;
				$args['limit']    = 1;
				$data             = geshmak_luach_service()->get_holidays( $args );
				if ( ! empty( $data['items'][0]['title'] ) ) {
					$this->output( $data['items'][0]['title'] );
				}
			}
		}

		/**
		 * One or more zmanim, chosen from a list. The tag keeps its original name
		 * (geshmak-luach-zman) so existing pages still resolve; a saved single value
		 * is treated as a one-item selection.
		 */
		class Geshmak_Luach_Tag_Zman extends Geshmak_Luach_Tag_Base {
			public function get_name() {
				return 'geshmak-luach-zman';
			}
			public function get_title() {
				return __( 'Luach: Zmanim', 'geshmak-luach' );
			}
			protected function register_controls() {
				parent::register_controls();
				$this->add_control(
					'zman',
					array(
						'label'       => __( 'Which time(s)', 'geshmak-luach' ),
						'type'        => \Elementor\Controls_Manager::SELECT2,
						'multiple'    => true,
						'default'     => array( 'sunset' ),
						'options'     => geshmak_luach_zman_labels(),
						'label_block' => true,
					)
				);
				$this->add_control(
					'show_labels',
					array(
						'label'        => __( 'Show the name of each time', 'geshmak-luach' ),
						'type'         => \Elementor\Controls_Manager::SWITCHER,
						'return_value' => 'yes',
						'default'      => '',
					)
				);
				$this->add_control(
					'date',
					array(
						'label'       => __( 'Date (YYYY-MM-DD)', 'geshmak-luach' ),
						'type'        => \Elementor\Controls_Manager::TEXT,
						'description' => __( 'Leave blank for today.', 'geshmak-luach' ),
					)
				);
			}
			public function render() {
				$settings = $this->get_settings();
				$keys     = array_values( array_filter( (array) ( ! empty( $settings['zman'] ) ? $settings['zman'] : array( 'sunset' ) ) ) );
				if ( empty( $keys ) ) {
					return;
				}

				$args          = $this->service_args();
				$args['times'] = $keys;
				if ( ! empty( $settings['date'] ) ) {
					$args['date'] = $settings['date'];
				}
				$data   = geshmak_luach_service()->get_zmanim( $args );
				$labels = geshmak_luach_zman_labels();
				$show   = ! empty( $settings['show_labels'] );
				$parts  = array();

				foreach ( $keys as $key ) {
					if ( empty( $data['times'][ $key ]['time'] ) ) {
						continue;
					}
					$time = geshmak_luach_format_iso_time( $data['times'][ $key ]['time'] );
					if ( '' === $time ) {
						continue;
					}
					$parts[] = ( $show && isset( $labels[ $key ] ) ) ? $labels[ $key ] . ': ' . $time : $time;
				}
				if ( $parts ) {
					$this->output( implode( ', ', $parts ) );
				}
			}
		}

		/**
		 * Date conversion, either direction.
		 */
		class Geshmak_Luach_Tag_Convert extends Geshmak_Luach_Tag_Base {
			public function get_name() {
				return 'geshmak-luach-convert';
			}
			public function get_title() {
				return __( 'Luach: Date conversion', 'geshmak-luach' );
			}
			protected function register_controls() {
				$this->add_control(
					'direction',
					array(
						'label'   => __( 'Convert', 'geshmak-luach' ),
						'type'    => \Elementor\Controls_Manager::SELECT,
						'default' => 'g2h',
						'options' => array(
							'g2h' => __( 'Gregorian to Hebrew', 'geshmak-luach' ),
							'h2g' => __( 'Hebrew to Gregorian', 'geshmak-luach' ),
						),
					)
				);
				$this->add_control(
					'date',
					array(
						'label'       => __( 'Gregorian date (YYYY-MM-DD)', 'geshmak-luach' ),
						'type'        => \Elementor\Controls_Manager::TEXT,
						'description' => __( 'Gregorian to Hebrew only. Leave blank for today.', 'geshmak-luach' ),
						'condition'   => array( 'direction' => 'g2h' ),
					)
				);
				$this->add_control(
					'after_sunset',
					array(
						'label'        => __( 'After sunset', 'geshmak-luach' ),
						'type'         => \Elementor\Controls_Manager::SWITCHER,
						'return_value' => 'yes',
						'default'      => '',
						'description'  => __( 'Counts the date as the next Hebrew day.', 'geshmak-luach' ),
						'condition'    => array( 'direction' => 'g2h' ),
					)
				);
				$this->add_control(
					'output',
					array(
						'label'     => __( 'Show', 'geshmak-luach' ),
						'type'      => \Elementor\Controls_Manager::SELECT,
						'default'   => 'display',
						'options'   => array(
							'display' => __( 'Transliterated', 'geshmak-luach' ),
							'hebrew'  => __( 'Hebrew', 'geshmak-luach' ),
							'both'    => __( 'Both', 'geshmak-luach' ),
						),
						'condition' => array( 'direction' => 'g2h' ),
					)
				);
				$this->add_control(
					'hy',
					array(
						'label'     => __( 'Hebrew year (e.g. 5787)', 'geshmak-luach' ),
						'type'      => \Elementor\Controls_Manager::TEXT,
						'condition' => array( 'direction' => 'h2g' ),
					)
				);
				$this->add_control(
					'hm',
					array(
						'label'       => __( 'Hebrew month (e.g. Kislev)', 'geshmak-luach' ),
						'type'        => \Elementor\Controls_Manager::TEXT,
						'condition'   => array( 'direction' => 'h2g' ),
					)
				);
				$this->add_control(
					'hd',
					array(
						'label'     => __( 'Hebrew day (e.g. 25)', 'geshmak-luach' ),
						'type'      => \Elementor\Controls_Manager::TEXT,
						'condition' => array( 'direction' => 'h2g' ),
					)
				);
				$this->add_control(
					'translit',
					array(
						'label'   => __( 'Transliteration', 'geshmak-luach' ),
						'type'    => \Elementor\Controls_Manager::SELECT,
						'default' => '',
						'options' => array_merge(
							array( '' => __( 'Site default', 'geshmak-luach' ) ),
							geshmak_luach_translit_schemes()
						),
					)
				);
			}
			public function render() {
				$settings  = $this->get_settings();
				$direction = ( ! empty( $settings['direction'] ) && 'h2g' === $settings['direction'] ) ? 'h2g' : 'g2h';
				$args      = array( 'direction' => $direction );
				if ( ! empty( $settings['translit'] ) ) {
					$args['translit'] = $settings['translit'];
				}

				if ( 'h2g' === $direction ) {
					foreach ( array( 'hy', 'hm', 'hd' ) as $k ) {
						if ( ! empty( $settings[ $k ] ) ) {
							$args[ $k ] = $settings[ $k ];
						}
					}
					$data = geshmak_luach_service()->convert_date( $args );
					if ( ! empty( $data['gregorian'] ) ) {
						$this->output( geshmak_luach_format_iso_date( $data['gregorian'] ) );
					}
					return;
				}

				if ( ! empty( $settings['date'] ) ) {
					$args['date'] = $settings['date'];
				}
				if ( ! empty( $settings['after_sunset'] ) ) {
					$args['after_sunset'] = 1;
				}
				$data   = geshmak_luach_service()->convert_date( $args );
				$output = ! empty( $settings['output'] ) ? $settings['output'] : 'display';
				$parts  = array();
				if ( 'hebrew' !== $output && ! empty( $data['display'] ) ) {
					$parts[] = $data['display'];
				}
				if ( 'display' !== $output && ! empty( $data['hebrew'] ) ) {
					$parts[] = $data['hebrew'];
				}
				if ( $parts ) {
					$this->output( implode( ' ', $parts ) );
				}
			}
		}

		/**
		 * Whether melacha is forbidden right now (Shabbos / yom tov) at the location,
		 * with optional custom wording for each state.
		 */
		class Geshmak_Luach_Tag_Assur_Melacha extends Geshmak_Luach_Tag_Base {
			public function get_name() {
				return 'geshmak-luach-assur-melacha';
			}
			public function get_title() {
				return __( 'Luach: Assur Melacha', 'geshmak-luach' );
			}
			protected function register_controls() {
				parent::register_controls();
				$this->add_control(
					'text_assur',
					array(
						'label'       => __( 'Text when melacha is forbidden', 'geshmak-luach' ),
						'type'        => \Elementor\Controls_Manager::TEXT,
						'placeholder' => __( 'Melacha is currently forbidden', 'geshmak-luach' ),
					)
				);
				$this->add_control(
					'text_mutar',
					array(
						'label'       => __( 'Text when melacha is permitted', 'geshmak-luach' ),
						'type'        => \Elementor\Controls_Manager::TEXT,
						'placeholder' => __( 'Melacha is currently permitted', 'geshmak-luach' ),
					)
				);
			}
			public function render() {
				$settings = $this->get_settings();
				$data     = geshmak_luach_service()->get_assur_melacha( $this->service_args() );
				if ( empty( $data['ok'] ) ) {
					return;
				}
				if ( ! empty( $data['is_assur'] ) ) {
					$text = ! empty( $settings['text_assur'] ) ? $settings['text_assur'] : __( 'Melacha is currently forbidden', 'geshmak-luach' );
				} else {
					$text = ! empty( $settings['text_mutar'] ) ? $settings['text_mutar'] : __( 'Melacha is currently permitted', 'geshmak-luach' );
				}
				$this->output( $text );
			}
		}

		/**
		 * Today's portion of a chosen daily-learning schedule (Daf Yomi, Mishna Yomis…).
		 */
		class Geshmak_Luach_Tag_Learning extends Geshmak_Luach_Tag_Base {
			public function get_name() {
				return 'geshmak-luach-learning';
			}
			public function get_title() {
				return __( 'Luach: Learning schedule', 'geshmak-luach' );
			}
			protected function register_controls() {
				parent::register_controls();
				$this->add_control(
					'schedule',
					array(
						'label'   => __( 'Schedule', 'geshmak-luach' ),
						'type'    => \Elementor\Controls_Manager::SELECT,
						'default' => 'dafyomi',
						'options' => geshmak_luach_learning_labels(),
					)
				);
				$this->add_control(
					'output',
					array(
						'label'   => __( 'Show', 'geshmak-luach' ),
						'type'    => \Elementor\Controls_Manager::SELECT,
						'default' => 'display',
						'options' => array(
							'display' => __( 'Transliterated', 'geshmak-luach' ),
							'hebrew'  => __( 'Hebrew', 'geshmak-luach' ),
							'both'    => __( 'Both', 'geshmak-luach' ),
						),
					)
				);
				$this->add_control(
					'date',
					array(
						'label'       => __( 'Date (YYYY-MM-DD)', 'geshmak-luach' ),
						'type'        => \Elementor\Controls_Manager::TEXT,
						'description' => __( 'Leave blank for today.', 'geshmak-luach' ),
					)
				);
			}
			public function render() {
				$settings = $this->get_settings();
				$labels   = geshmak_luach_learning_labels();
				$slug     = ( ! empty( $settings['schedule'] ) && isset( $labels[ $settings['schedule'] ] ) ) ? $settings['schedule'] : 'dafyomi';
				$date     = ! empty( $settings['date'] ) ? $settings['date'] : current_time( 'Y-m-d' );

				$args             = $this->service_args();
				$args['learning'] = $slug;
				$args['start']    = $date;
				$args['end']      = $date;
				$data             = geshmak_luach_service()->get_holidays( $args );

				$output = ! empty( $settings['output'] ) ? $settings['output'] : 'display';
				$parts  = array();
				foreach ( (array) ( isset( $data['items'] ) ? $data['items'] : array() ) as $item ) {
					$bits = array();
					if ( 'hebrew' !== $output && ! empty( $item['title'] ) ) {
						$bits[] = $item['title'];
					}
					if ( 'display' !== $output && ! empty( $item['hebrew'] ) && $item['hebrew'] !== $item['title'] ) {
						$bits[] = $item['hebrew'];
					}
					if ( $bits ) {
						$parts[] = implode( ' ', $bits );
					}
				}
				if ( $parts ) {
					$this->output( implode( ', ', $parts ) );
				}
			}
		}
	}
}
