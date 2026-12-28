<?php
/**
 * Plugin Name:       Kanxey Reaction
 * Plugin URI:        https://kanxey.com
 * Description:       Ultra-lightweight, zero-jQuery WordPress post reaction plugin with bilingual English & Nepali support, customizable labels, colors, visual presets, real-time AJAX counts & percentages, and shortcode support — crafted by KanxeY.
 * Version:           2.0.0
 * Requires at least: 5.5
 * Requires PHP:      7.4
 * Author:            Krishna Paksha Thapa (KanxeY)
 * Author URI:        https://kanxey.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kanxey-reaction
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KANXEY_REACTION_VERSION', '2.0.0' );
define( 'KANXEY_REACTION_DIR', plugin_dir_path( __FILE__ ) );
define( 'KANXEY_REACTION_URL', plugin_dir_url( __FILE__ ) );

class Kanxey_Reaction {

	const OPTION_KEY = 'kanxey_reaction_settings';
	const META_KEY   = '_kanxey_reaction_counts';

	/**
	 * Track whether frontend assets have been enqueued on the current request.
	 *
	 * @var bool
	 */
	private $assets_enqueued = false;

	/**
	 * Initialize Kanxey Reaction hooks.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_assets' ) );
		add_filter( 'the_content', array( $this, 'inject_into_content' ), 25 );
		add_shortcode( 'kanxey_reaction', array( $this, 'render_shortcode' ) );

		// AJAX endpoints for logged-in and guest visitors.
		add_action( 'wp_ajax_kanxey_submit_reaction', array( $this, 'handle_ajax_reaction' ) );
		add_action( 'wp_ajax_nopriv_kanxey_submit_reaction', array( $this, 'handle_ajax_reaction' ) );

		// Admin settings page, assets, and quick Settings link.
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'add_plugin_action_links' ) );
	}

	/**
	 * Built-in language packs (English & Nepali).
	 *
	 * @return array
	 */
	public static function get_language_packs() {
		return array(
			'en' => array(
				'heading'    => 'How did this post make you feel?',
				'thanks'     => 'Thanks for sharing your reaction!',
				'removed'    => 'Your reaction was removed.',
				'group_aria' => 'Post reaction options',
				'labels'     => array(
					'happy'     => 'Happy',
					'sad'       => 'Sad',
					'surprised' => 'Surprised',
					'excited'   => 'Excited',
					'angry'     => 'Angry',
				),
			),
			'ne' => array(
				'heading'    => 'यो पढेर तपाईंलाई कस्तो महसुस भयो?',
				'thanks'     => 'तपाईंको प्रतिक्रियाका लागि धन्यवाद!',
				'removed'    => 'तपाईंको प्रतिक्रिया हटाइयो।',
				'group_aria' => 'पोस्ट रियाक्सन विकल्पहरू',
				'labels'     => array(
					'happy'     => 'खुसी',
					'sad'       => 'दुःखी',
					'surprised' => 'अचम्मित',
					'excited'   => 'उत्साहित',
					'angry'     => 'आक्रोशित',
				),
			),
		);
	}

	/**
	 * Default plugin settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			// General & Display
			'auto_display'     => 1,
			'position'         => 'after', // after | before | both
			'post_types'       => array( 'post' ),
			'language'         => 'ne',    // ne | en | auto
			'number_format'    => 'auto',  // auto | en | ne
			'stat_mode'        => 'both',  // both | count | percent
			'show_credit'      => 1,

			// Customizable Text (empty = automatically uses active language pack)
			'heading'          => '',
			'thanks_text'      => '',
			'label_happy'      => '',
			'label_sad'        => '',
			'label_surprised'  => '',
			'label_excited'    => '',
			'label_angry'      => '',

			// Enabled Reactions
			'enabled_keys'     => array( 'happy', 'sad', 'surprised', 'excited', 'angry' ),

			// Visual Styling & Colors
			'style_preset'     => 'clean', // clean | neobrutal | minimal
			'box_bg'           => '#ffffff',
			'box_border'       => '#e6d7d2',
			'card_bg'          => '#ffffff',
			'card_hover_bg'    => '#fff9f7',
			'card_active_bg'   => '#fdf2ef',
			'accent_color'     => '#8b1e10',
			'text_color'       => '#181818',
			'muted_color'      => '#6b7280',
			'border_radius'    => 14,
		);
	}

	/**
	 * Retrieve merged settings (backward-compatible with v1.0.1 options).
	 *
	 * @return array
	 */
	public static function get_settings() {
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		// Seamless migration from v1.0.1 boolean nepali_digits option.
		if ( isset( $saved['nepali_digits'] ) && ! isset( $saved['number_format'] ) ) {
			$saved['number_format'] = ! empty( $saved['nepali_digits'] ) ? 'ne' : 'en';
		}

		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Resolve active frontend language ('en' or 'ne').
	 *
	 * @param array|null $settings Optional settings array.
	 * @return string
	 */
	public static function resolve_language( $settings = null ) {
		if ( null === $settings ) {
			$settings = self::get_settings();
		}
		$mode = isset( $settings['language'] ) ? $settings['language'] : 'ne';

		if ( 'en' === $mode || 'ne' === $mode ) {
			return $mode;
		}

		// Auto-detect bilingual or Nepali context.
		if ( function_exists( 'kba_is_nepali' ) && kba_is_nepali() ) {
			return 'ne';
		}
		if ( function_exists( 'kx_is_nepali_view' ) && kx_is_nepali_view() ) {
			return 'ne';
		}
		$req_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path    = (string) wp_parse_url( $req_uri, PHP_URL_PATH );
		if ( preg_match( '#^/ne(?:/|$)#i', $path ) ) {
			return 'ne';
		}
		if ( 0 === strpos( (string) get_locale(), 'ne' ) ) {
			return 'ne';
		}

		return 'en';
	}

	/**
	 * Determine whether Nepali digits should be used.
	 *
	 * @param array  $settings Settings array.
	 * @param string $lang     Resolved language ('en' or 'ne').
	 * @return bool
	 */
	public static function should_use_nepali_digits( $settings, $lang ) {
		$fmt = isset( $settings['number_format'] ) ? $settings['number_format'] : 'auto';
		if ( 'ne' === $fmt ) {
			return true;
		}
		if ( 'en' === $fmt ) {
			return false;
		}
		return ( 'ne' === $lang );
	}

	/**
	 * Reaction definitions with crisp inline SVG icons and resolved labels.
	 *
	 * @param array|null  $settings Optional settings array.
	 * @param string|null $lang     Optional language code ('en' or 'ne').
	 * @return array
	 */
	public static function get_reactions_config( $settings = null, $lang = null ) {
		if ( null === $settings ) {
			$settings = self::get_settings();
		}
		if ( null === $lang ) {
			$lang = self::resolve_language( $settings );
		}

		$packs  = self::get_language_packs();
		$pack   = isset( $packs[ $lang ] ) ? $packs[ $lang ] : $packs['en'];
		$svgs   = self::get_reaction_svgs();
		$config = array();

		foreach ( $svgs as $key => $svg ) {
			$custom_key = 'label_' . $key;
			$custom_lbl = isset( $settings[ $custom_key ] ) ? trim( (string) $settings[ $custom_key ] ) : '';
			$label      = '' !== $custom_lbl ? $custom_lbl : $pack['labels'][ $key ];

			$config[ $key ] = array(
				'label' => $label,
				'svg'   => $svg,
			);
		}

		return $config;
	}

	/**
	 * Pure inline SVG artwork for all 5 reactions (zero external icon fonts or image requests).
	 *
	 * @return array
	 */
	public static function get_reaction_svgs() {
		return array(
			'happy'     => '<svg viewBox="0 0 64 64" width="46" height="46" aria-hidden="true"><circle cx="32" cy="32" r="28" fill="#FFCA28"/><path d="M18.5 27.5c2.2-4.2 7.3-4.2 9.5 0" fill="none" stroke="#3E2723" stroke-width="3.2" stroke-linecap="round"/><path d="M36 27.5c2.2-4.2 7.3-4.2 9.5 0" fill="none" stroke="#3E2723" stroke-width="3.2" stroke-linecap="round"/><path d="M22.5 38.5c3.2 5.2 15.8 5.2 19 0" fill="none" stroke="#3E2723" stroke-width="3.2" stroke-linecap="round"/><path d="M16.5 34.5c-1.8-1.8-4.8-1.4-5.4 1.1-.5 2.1 1.6 4.4 5.4 6.6 3.8-2.2 5.9-4.5 5.4-6.6-.6-2.5-3.6-2.9-5.4-1.1z" fill="#FF6B9A"/><path d="M47.5 34.5c-1.8-1.8-4.8-1.4-5.4 1.1-.5 2.1 1.6 4.4 5.4 6.6 3.8-2.2 5.9-4.5 5.4-6.6-.6-2.5-3.6-2.9-5.4-1.1z" fill="#FF6B9A"/></svg>',
			'sad'       => '<svg viewBox="0 0 64 64" width="46" height="46" aria-hidden="true"><circle cx="32" cy="32" r="28" fill="#FFCA28"/><path d="M17 22.5c2.5-1.8 5.5-2.5 8.5-2" fill="none" stroke="#3E2723" stroke-width="2.6" stroke-linecap="round"/><path d="M47 22.5c-2.5-1.8-5.5-2.5-8.5-2" fill="none" stroke="#3E2723" stroke-width="2.6" stroke-linecap="round"/><circle cx="23.5" cy="29.5" r="3.4" fill="#3E2723"/><circle cx="40.5" cy="29.5" r="3.4" fill="#3E2723"/><path d="M23.5 44.5c3.2-4.8 13.8-4.8 17 0" fill="none" stroke="#3E2723" stroke-width="3.2" stroke-linecap="round"/><path d="M19 34.5s-5.2 6.5-5.2 9.8a5.2 5.2 0 0 0 10.4 0c0-3.3-5.2-9.8-5.2-9.8z" fill="#29B6F6"/><circle cx="17.4" cy="43.2" r="1.3" fill="#E1F5FE"/></svg>',
			'surprised' => '<svg viewBox="0 0 64 64" width="46" height="46" aria-hidden="true"><circle cx="32" cy="32" r="28" fill="#FFCA28"/><circle cx="23" cy="28" r="3.8" fill="#3E2723"/><circle cx="41" cy="28" r="3.8" fill="#3E2723"/><line x1="25" y1="42" x2="39" y2="42" stroke="#3E2723" stroke-width="3.5" stroke-linecap="round"/></svg>',
			'excited'   => '<svg viewBox="0 0 64 64" width="46" height="46" aria-hidden="true"><circle cx="32" cy="32" r="28" fill="#FFCA28"/><path d="M22.5 23.2c-2.3-2.6-6.5-2-7.3 1.4-.7 3 2.2 6.2 7.3 9.2 5.1-3 8-6.2 7.3-9.2-.8-3.4-5-4-7.3-1.4z" fill="#D32F2F"/><path d="M41.5 23.2c-2.3-2.6-6.5-2-7.3 1.4-.7 3 2.2 6.2 7.3 9.2 5.1-3 8-6.2 7.3-9.2-.8-3.4-5-4-7.3-1.4z" fill="#D32F2F"/><path d="M20.5 39c3 8.5 20 8.5 23 0z" fill="#3E2723"/><path d="M25.5 44.5c2.2-1.8 10.8-1.8 13 0-2.5 2.5-10.5 2.5-13 0z" fill="#EF5350"/></svg>',
			'angry'     => '<svg viewBox="0 0 64 64" width="46" height="46" aria-hidden="true"><circle cx="32" cy="32" r="28" fill="#D93848"/><path d="M16.5 22.5l11.5 4.8" fill="none" stroke="#2D1418" stroke-width="3.2" stroke-linecap="round"/><path d="M47.5 22.5l-11.5 4.8" fill="none" stroke="#2D1418" stroke-width="3.2" stroke-linecap="round"/><circle cx="23.5" cy="31" r="3.3" fill="#2D1418"/><circle cx="40.5" cy="31" r="3.3" fill="#2D1418"/><path d="M23 45.5c3.5-5.2 14.5-5.2 18 0" fill="none" stroke="#2D1418" stroke-width="3.4" stroke-linecap="round"/></svg>',
		);
	}

	/**
	 * Convert Arabic digits to Nepali digits when enabled.
	 */
	public static function format_number( $number, $use_nepali = false ) {
		$str = (string) $number;
		if ( ! $use_nepali ) {
			return $str;
		}
		$en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
		$ne = array( '०', '१', '२', '३', '४', '५', '६', '७', '८', '९' );
		return str_replace( $en, $ne, $str );
	}

	/**
	 * Format stat string according to display mode.
	 */
	public static function format_stat( $count, $percent, $use_nepali = false, $mode = 'both' ) {
		$c = self::format_number( $count, $use_nepali );
		$p = self::format_number( $percent, $use_nepali );

		if ( 'count' === $mode ) {
			return $c;
		}
		if ( 'percent' === $mode ) {
			return $p . '%';
		}
		return $c . ' (' . $p . '%)';
	}

	/**
	 * Get sanitized reaction counts for a post.
	 */
	public static function get_post_counts( $post_id ) {
		$keys   = array_keys( self::get_reaction_svgs() );
		$stored = get_post_meta( $post_id, self::META_KEY, true );
		$counts = array();

		foreach ( $keys as $key ) {
			$counts[ $key ] = isset( $stored[ $key ] ) ? max( 0, intval( $stored[ $key ] ) ) : 0;
		}

		return $counts;
	}

	/**
	 * Conditionally enqueue frontend CSS & JS only when needed.
	 */
	public function maybe_enqueue_assets() {
		$settings      = self::get_settings();
		$allowed_types = ! empty( $settings['post_types'] ) && is_array( $settings['post_types'] )
			? $settings['post_types']
			: array( 'post' );

		$should_load = false;
		if ( ! empty( $settings['auto_display'] ) && is_singular( $allowed_types ) ) {
			$should_load = true;
		} elseif ( is_singular() ) {
			global $post;
			if ( $post && has_shortcode( (string) $post->post_content, 'kanxey_reaction' ) ) {
				$should_load = true;
			}
		}

		if ( $should_load ) {
			$this->enqueue_frontend_assets( $settings );
		}
	}

	/**
	 * Enqueue frontend CSS/JS and dynamic theme-variable inline styles.
	 *
	 * @param array|null $settings Optional settings array.
	 */
	public function enqueue_frontend_assets( $settings = null ) {
		if ( $this->assets_enqueued ) {
			return;
		}
		$this->assets_enqueued = true;

		if ( null === $settings ) {
			$settings = self::get_settings();
		}

		$lang       = self::resolve_language( $settings );
		$packs      = self::get_language_packs();
		$pack       = isset( $packs[ $lang ] ) ? $packs[ $lang ] : $packs['en'];
		$use_nepali = self::should_use_nepali_digits( $settings, $lang );
		$thanks_txt = '' !== trim( (string) $settings['thanks_text'] ) ? $settings['thanks_text'] : $pack['thanks'];

		wp_enqueue_style(
			'kanxey-reaction-style',
			KANXEY_REACTION_URL . 'assets/css/kanxey-reaction.css',
			array(),
			KANXEY_REACTION_VERSION
		);

		$css_vars = array(
			'--kanxey-box-bg'       => sanitize_hex_color( $settings['box_bg'] ) ?: '#ffffff',
			'--kanxey-border'       => sanitize_hex_color( $settings['box_border'] ) ?: '#e6d7d2',
			'--kanxey-card-bg'      => sanitize_hex_color( $settings['card_bg'] ) ?: '#ffffff',
			'--kanxey-card-hover'   => sanitize_hex_color( $settings['card_hover_bg'] ) ?: '#fff9f7',
			'--kanxey-card-active'  => sanitize_hex_color( $settings['card_active_bg'] ) ?: '#fdf2ef',
			'--kanxey-accent'       => sanitize_hex_color( $settings['accent_color'] ) ?: '#8b1e10',
			'--kanxey-text'         => sanitize_hex_color( $settings['text_color'] ) ?: '#181818',
			'--kanxey-muted'        => sanitize_hex_color( $settings['muted_color'] ) ?: '#6b7280',
			'--kanxey-radius'       => max( 0, min( 32, intval( $settings['border_radius'] ) ) ) . 'px',
		);

		$var_lines = array();
		foreach ( $css_vars as $prop => $val ) {
			$var_lines[] = $prop . ': ' . $val . ';';
		}

		wp_add_inline_style(
			'kanxey-reaction-style',
			'.kanxey-reaction-box { ' . implode( ' ', $var_lines ) . ' }'
		);

		wp_enqueue_script(
			'kanxey-reaction-script',
			KANXEY_REACTION_URL . 'assets/js/kanxey-reaction.js',
			array(),
			KANXEY_REACTION_VERSION,
			true
		);

		wp_localize_script(
			'kanxey-reaction-script',
			'kanxeyReactionConfig',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'kanxey_reaction_nonce' ),
				'nepaliDigits' => $use_nepali,
				'statMode'     => isset( $settings['stat_mode'] ) ? $settings['stat_mode'] : 'both',
				'thanksText'   => $thanks_txt,
				'removedText'  => $pack['removed'],
			)
		);
	}

	/**
	 * Automatically inject reaction box before/after single post content.
	 */
	public function inject_into_content( $content ) {
		$settings = self::get_settings();

		if ( empty( $settings['auto_display'] ) ) {
			return $content;
		}

		$allowed_types = ! empty( $settings['post_types'] ) && is_array( $settings['post_types'] )
			? $settings['post_types']
			: array( 'post' );

		if ( ! is_singular( $allowed_types ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$box = $this->render_reactions_box( get_the_ID() );
		$pos = isset( $settings['position'] ) ? $settings['position'] : 'after';

		if ( 'before' === $pos ) {
			return $box . $content;
		}
		if ( 'both' === $pos ) {
			return $box . $content . $box;
		}

		return $content . $box;
	}

	/**
	 * Shortcode callback: [kanxey_reaction post_id="123" lang="en" style="neobrutal"]
	 */
	public function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'post_id' => get_the_ID(),
				'lang'    => '',
				'heading' => '',
				'style'   => '',
			),
			$atts,
			'kanxey_reaction'
		);

		$post_id = intval( $atts['post_id'] );
		if ( ! $post_id ) {
			return '';
		}

		$overrides = array();
		if ( in_array( $atts['lang'], array( 'en', 'ne' ), true ) ) {
			$overrides['language'] = $atts['lang'];
		}
		if ( '' !== trim( (string) $atts['heading'] ) ) {
			$overrides['heading'] = sanitize_text_field( $atts['heading'] );
		}
		if ( in_array( $atts['style'], array( 'clean', 'neobrutal', 'minimal' ), true ) ) {
			$overrides['style_preset'] = $atts['style'];
		}

		return $this->render_reactions_box( $post_id, $overrides );
	}

	/**
	 * Render HTML markup for the Kanxey Reaction box.
	 *
	 * @param int   $post_id   WordPress Post ID.
	 * @param array $overrides Optional shortcode overrides.
	 * @return string
	 */
	public function render_reactions_box( $post_id, $overrides = array() ) {
		$settings = wp_parse_args( $overrides, self::get_settings() );

		// Guarantee assets are loaded even when invoked via template/shortcode on archives.
		$this->enqueue_frontend_assets( $settings );

		$lang         = self::resolve_language( $settings );
		$packs        = self::get_language_packs();
		$pack         = isset( $packs[ $lang ] ) ? $packs[ $lang ] : $packs['en'];
		$all_reacts   = self::get_reactions_config( $settings, $lang );
		$enabled_keys = ! empty( $settings['enabled_keys'] ) && is_array( $settings['enabled_keys'] )
			? $settings['enabled_keys']
			: array_keys( $all_reacts );

		$reactions = array();
		foreach ( $all_reacts as $k => $v ) {
			if ( in_array( $k, $enabled_keys, true ) ) {
				$reactions[ $k ] = $v;
			}
		}
		if ( empty( $reactions ) ) {
			$reactions = $all_reacts;
		}

		$counts     = self::get_post_counts( $post_id );
		$total      = 0;
		foreach ( array_keys( $reactions ) as $rk ) {
			$total += isset( $counts[ $rk ] ) ? $counts[ $rk ] : 0;
		}

		$use_nepali = self::should_use_nepali_digits( $settings, $lang );
		$stat_mode  = isset( $settings['stat_mode'] ) ? $settings['stat_mode'] : 'both';
		$heading    = '' !== trim( (string) $settings['heading'] ) ? $settings['heading'] : $pack['heading'];
		$preset     = in_array( $settings['style_preset'], array( 'clean', 'neobrutal', 'minimal' ), true )
			? $settings['style_preset']
			: 'clean';

		ob_start();
		?>
		<section
			class="kanxey-reaction-box kanxey-preset-<?php echo esc_attr( $preset ); ?>"
			data-post-id="<?php echo esc_attr( $post_id ); ?>"
			data-lang="<?php echo esc_attr( $lang ); ?>"
			data-nepali-digits="<?php echo $use_nepali ? '1' : '0'; ?>"
			data-stat-mode="<?php echo esc_attr( $stat_mode ); ?>"
			aria-label="<?php echo esc_attr( $heading ); ?>"
		>
			<div class="kanxey-heading-wrap">
				<span class="kanxey-line kanxey-line-left" aria-hidden="true"></span>
				<h3 class="kanxey-heading"><?php echo esc_html( $heading ); ?></h3>
				<span class="kanxey-line kanxey-line-right" aria-hidden="true"></span>
			</div>

			<div class="kanxey-cards-grid" role="group" aria-label="<?php echo esc_attr( $pack['group_aria'] ); ?>">
				<?php foreach ( $reactions as $key => $item ) : ?>
					<?php
					$count   = isset( $counts[ $key ] ) ? $counts[ $key ] : 0;
					$percent = $total > 0 ? round( ( $count / $total ) * 100 ) : 0;
					$stat    = self::format_stat( $count, $percent, $use_nepali, $stat_mode );
					?>
					<button
						type="button"
						class="kanxey-card"
						data-reaction="<?php echo esc_attr( $key ); ?>"
						aria-pressed="false"
					>
						<span class="kanxey-emoji"><?php echo $item['svg']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<span class="kanxey-label"><?php echo esc_html( $item['label'] ); ?></span>
						<span class="kanxey-stats"><?php echo esc_html( $stat ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>

			<p class="kanxey-feedback-msg" aria-live="polite"></p>

			<?php if ( ! empty( $settings['show_credit'] ) ) : ?>
				<div class="kanxey-credit">
					<a href="https://kanxey.com" target="_blank" rel="noopener noreferrer">Powered by KanxeY</a>
				</div>
			<?php endif; ?>
		</section>
		<?php
		return ob_get_clean();
	}

	/**
	 * Process AJAX reaction vote with basic per-IP rate limiting.
	 */
	public function handle_ajax_reaction() {
		check_ajax_referer( 'kanxey_reaction_nonce', 'nonce' );

		// Lightweight spam throttle: max 30 reaction clicks per minute per IP.
		$ip       = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
		$rl_key   = 'kx_react_rl_' . md5( $ip );
		$rl_count = (int) get_transient( $rl_key );
		if ( $rl_count >= 30 ) {
			wp_send_json_error( array( 'message' => 'Too many requests. Please slow down.' ), 429 );
		}
		set_transient( $rl_key, $rl_count + 1, MINUTE_IN_SECONDS );

		$post_id       = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$reaction      = isset( $_POST['reaction'] ) ? sanitize_key( wp_unslash( $_POST['reaction'] ) ) : '';
		$prev_reaction = isset( $_POST['prev_reaction'] ) ? sanitize_key( wp_unslash( $_POST['prev_reaction'] ) ) : '';

		$valid_keys = array_keys( self::get_reaction_svgs() );
		$post_obj   = $post_id ? get_post( $post_id ) : null;

		if ( ! $post_obj || 'publish' !== $post_obj->post_status || ! in_array( $reaction, $valid_keys, true ) ) {
			wp_send_json_error( array( 'message' => 'Invalid request.' ), 400 );
		}

		$counts = self::get_post_counts( $post_id );
		$active = $reaction;

		if ( $prev_reaction && in_array( $prev_reaction, $valid_keys, true ) ) {
			if ( $prev_reaction === $reaction ) {
				$counts[ $reaction ] = max( 0, $counts[ $reaction ] - 1 );
				$active              = '';
			} else {
				$counts[ $prev_reaction ] = max( 0, $counts[ $prev_reaction ] - 1 );
				$counts[ $reaction ]      = $counts[ $reaction ] + 1;
			}
		} else {
			$counts[ $reaction ] = $counts[ $reaction ] + 1;
		}

		update_post_meta( $post_id, self::META_KEY, $counts );

		$settings     = self::get_settings();
		$enabled_keys = ! empty( $settings['enabled_keys'] ) && is_array( $settings['enabled_keys'] )
			? $settings['enabled_keys']
			: $valid_keys;

		$total = 0;
		foreach ( $enabled_keys as $ek ) {
			if ( isset( $counts[ $ek ] ) ) {
				$total += $counts[ $ek ];
			}
		}

		$percentages = array();
		foreach ( $counts as $key => $val ) {
			$percentages[ $key ] = $total > 0 ? round( ( $val / $total ) * 100 ) : 0;
		}

		wp_send_json_success(
			array(
				'counts'      => $counts,
				'percentages' => $percentages,
				'total'       => $total,
				'active'      => $active,
			)
		);
	}

	/**
	 * Quick Settings link under Kanxey Reaction on the Plugins screen.
	 */
	public function add_plugin_action_links( $links ) {
		$settings_url  = admin_url( 'options-general.php?page=kanxey-reaction' );
		$settings_link = '<a href="' . esc_url( $settings_url ) . '"><strong>Settings</strong></a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Register Settings -> Kanxey Reaction admin page.
	 */
	public function add_settings_page() {
		add_options_page(
			'Kanxey Reaction Settings',
			'Kanxey Reaction',
			'manage_options',
			'kanxey-reaction',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Enqueue admin styling and live preview JS strictly on plugin settings page.
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( 'settings_page_kanxey-reaction' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'kanxey-reaction-frontend-preview',
			KANXEY_REACTION_URL . 'assets/css/kanxey-reaction.css',
			array(),
			KANXEY_REACTION_VERSION
		);

		wp_enqueue_style(
			'kanxey-reaction-admin',
			KANXEY_REACTION_URL . 'assets/css/admin.css',
			array(),
			KANXEY_REACTION_VERSION
		);

		wp_enqueue_script(
			'kanxey-reaction-admin',
			KANXEY_REACTION_URL . 'assets/js/admin.js',
			array(),
			KANXEY_REACTION_VERSION,
			true
		);

		wp_localize_script(
			'kanxey-reaction-admin',
			'kanxeyReactionAdmin',
			array(
				'packs'    => self::get_language_packs(),
				'defaults' => self::get_defaults(),
			)
		);
	}

	/**
	 * Register settings option group with sanitization callback.
	 */
	public function register_settings() {
		register_setting(
			'kanxey_reaction_settings_group',
			self::OPTION_KEY,
			array( $this, 'sanitize_settings' )
		);
	}

	/**
	 * Strict sanitization for all dashboard settings.
	 */
	public function sanitize_settings( $input ) {
		$defaults = self::get_defaults();
		$input    = is_array( $input ) ? $input : array();
		$output   = array();

		$output['auto_display'] = ! empty( $input['auto_display'] ) ? 1 : 0;
		$output['show_credit']  = ! empty( $input['show_credit'] ) ? 1 : 0;

		$output['position'] = isset( $input['position'] ) && in_array( $input['position'], array( 'after', 'before', 'both' ), true )
			? $input['position']
			: $defaults['position'];

		$output['language'] = isset( $input['language'] ) && in_array( $input['language'], array( 'ne', 'en', 'auto' ), true )
			? $input['language']
			: $defaults['language'];

		$output['number_format'] = isset( $input['number_format'] ) && in_array( $input['number_format'], array( 'auto', 'en', 'ne' ), true )
			? $input['number_format']
			: $defaults['number_format'];

		$output['stat_mode'] = isset( $input['stat_mode'] ) && in_array( $input['stat_mode'], array( 'both', 'count', 'percent' ), true )
			? $input['stat_mode']
			: $defaults['stat_mode'];

		$output['style_preset'] = isset( $input['style_preset'] ) && in_array( $input['style_preset'], array( 'clean', 'neobrutal', 'minimal' ), true )
			? $input['style_preset']
			: $defaults['style_preset'];

		// Customizable labels & text (empty string cleanly falls back to selected language).
		$text_fields = array(
			'heading',
			'thanks_text',
			'label_happy',
			'label_sad',
			'label_surprised',
			'label_excited',
			'label_angry',
		);
		foreach ( $text_fields as $tf ) {
			$output[ $tf ] = isset( $input[ $tf ] ) ? sanitize_text_field( trim( (string) $input[ $tf ] ) ) : '';
		}

		// Enabled reactions (at least 1 must remain enabled).
		$all_keys     = array_keys( self::get_reaction_svgs() );
		$sel_keys     = isset( $input['enabled_keys'] ) && is_array( $input['enabled_keys'] ) ? $input['enabled_keys'] : $all_keys;
		$clean_keys   = array_values( array_intersect( $sel_keys, $all_keys ) );
		$output['enabled_keys'] = ! empty( $clean_keys ) ? $clean_keys : $all_keys;

		// Colors.
		$color_fields = array(
			'box_bg',
			'box_border',
			'card_bg',
			'card_hover_bg',
			'card_active_bg',
			'accent_color',
			'text_color',
			'muted_color',
		);
		foreach ( $color_fields as $cf ) {
			$c = isset( $input[ $cf ] ) ? sanitize_hex_color( $input[ $cf ] ) : '';
			$output[ $cf ] = $c ? $c : $defaults[ $cf ];
		}

		$output['border_radius'] = isset( $input['border_radius'] )
			? max( 0, min( 32, intval( $input['border_radius'] ) ) )
			: $defaults['border_radius'];

		// Post types.
		$valid_types    = get_post_types( array( 'public' => true ), 'names' );
		$selected_types = isset( $input['post_types'] ) && is_array( $input['post_types'] ) ? $input['post_types'] : array( 'post' );
		$output['post_types'] = array_values( array_intersect( $selected_types, $valid_types ) );

		return $output;
	}

	/**
	 * Render professional tabbed Admin Settings page with Live Preview.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$s          = self::get_settings();
		$post_types = get_post_types( array( 'public' => true ), 'objects' );
		$svgs       = self::get_reaction_svgs();
		$packs      = self::get_language_packs();
		$preview_l  = ( 'en' === $s['language'] ) ? 'en' : 'ne';
		$pack       = $packs[ $preview_l ];
		$opt        = self::OPTION_KEY;
		?>
		<div class="wrap kx-react-admin">
			<div class="kx-ra-header">
				<div>
					<h1>Kanxey Reaction <span class="kx-ra-ver">v<?php echo esc_html( KANXEY_REACTION_VERSION ); ?></span></h1>
					<p>Zero-bloat bilingual (English &amp; Nepali) WordPress reaction plugin with real-time AJAX stats &amp; full color/label customization.</p>
				</div>
				<div class="kx-ra-shortcode-pill">
					Shortcode: <code>[kanxey_reaction]</code>
				</div>
			</div>

			<!-- Live Interactive Preview -->
			<div class="kx-ra-preview-card">
				<div class="kx-ra-preview-bar">
					<strong>Live Preview</strong>
					<span>Changes to language, labels, colors &amp; style update instantly below.</span>
				</div>
				<div id="kx-ra-live-preview">
					<section
						class="kanxey-reaction-box kanxey-preset-<?php echo esc_attr( $s['style_preset'] ); ?>"
						style="--kanxey-box-bg:<?php echo esc_attr( $s['box_bg'] ); ?>;--kanxey-border:<?php echo esc_attr( $s['box_border'] ); ?>;--kanxey-card-bg:<?php echo esc_attr( $s['card_bg'] ); ?>;--kanxey-card-hover:<?php echo esc_attr( $s['card_hover_bg'] ); ?>;--kanxey-card-active:<?php echo esc_attr( $s['card_active_bg'] ); ?>;--kanxey-accent:<?php echo esc_attr( $s['accent_color'] ); ?>;--kanxey-text:<?php echo esc_attr( $s['text_color'] ); ?>;--kanxey-muted:<?php echo esc_attr( $s['muted_color'] ); ?>;--kanxey-radius:<?php echo esc_attr( $s['border_radius'] ); ?>px;"
					>
						<div class="kanxey-heading-wrap">
							<span class="kanxey-line kanxey-line-left" aria-hidden="true"></span>
							<h3 class="kanxey-heading" data-preview-heading><?php echo esc_html( '' !== $s['heading'] ? $s['heading'] : $pack['heading'] ); ?></h3>
							<span class="kanxey-line kanxey-line-right" aria-hidden="true"></span>
						</div>
						<div class="kanxey-cards-grid">
							<?php
							$sample_counts = array(
								'happy'     => array( 12, 48 ),
								'sad'       => array( 2, 8 ),
								'surprised' => array( 4, 16 ),
								'excited'   => array( 6, 24 ),
								'angry'     => array( 1, 4 ),
							);
							foreach ( $svgs as $rk => $svg ) :
								$is_on    = in_array( $rk, (array) $s['enabled_keys'], true );
								$lbl_val  = '' !== $s[ 'label_' . $rk ] ? $s[ 'label_' . $rk ] : $pack['labels'][ $rk ];
								$use_np   = self::should_use_nepali_digits( $s, $preview_l );
								$stat_txt = self::format_stat( $sample_counts[ $rk ][0], $sample_counts[ $rk ][1], $use_np, $s['stat_mode'] );
								?>
								<button
									type="button"
									class="kanxey-card<?php echo 'happy' === $rk ? ' is-selected' : ''; ?>"
									data-preview-card="<?php echo esc_attr( $rk ); ?>"
									data-sample-count="<?php echo esc_attr( $sample_counts[ $rk ][0] ); ?>"
									data-sample-pct="<?php echo esc_attr( $sample_counts[ $rk ][1] ); ?>"
									style="<?php echo $is_on ? '' : 'display:none !important;'; ?>"
								>
									<span class="kanxey-emoji"><?php echo $svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									<span class="kanxey-label" data-preview-label="<?php echo esc_attr( $rk ); ?>"><?php echo esc_html( $lbl_val ); ?></span>
									<span class="kanxey-stats" data-preview-stat="<?php echo esc_attr( $rk ); ?>"><?php echo esc_html( $stat_txt ); ?></span>
								</button>
							<?php endforeach; ?>
						</div>
						<p class="kanxey-feedback-msg is-visible" data-preview-thanks><?php echo esc_html( '' !== $s['thanks_text'] ? $s['thanks_text'] : $pack['thanks'] ); ?></p>
						<div class="kanxey-credit" data-preview-credit style="<?php echo ! empty( $s['show_credit'] ) ? '' : 'display:none;'; ?>">
							<a href="https://kanxey.com" target="_blank" rel="noopener noreferrer">Powered by KanxeY</a>
						</div>
					</section>
				</div>
			</div>

			<form method="post" action="options.php" id="kx-ra-form">
				<?php settings_fields( 'kanxey_reaction_settings_group' ); ?>

				<div class="kx-ra-grid">
					<!-- Card 1: Language & Display -->
					<div class="kx-ra-card">
						<h2>1. Language &amp; Display Settings</h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="kx-language">Plugin Language</label></th>
								<td>
									<select id="kx-language" name="<?php echo esc_attr( $opt ); ?>[language]" data-kx-live="language">
										<option value="ne" <?php selected( $s['language'], 'ne' ); ?>>नेपाली (Nepali)</option>
										<option value="en" <?php selected( $s['language'], 'en' ); ?>>English</option>
										<option value="auto" <?php selected( $s['language'], 'auto' ); ?>>Auto-Detect (Bilingual /ne/ &amp; WP Locale)</option>
									</select>
									<p class="description">Switches default heading, reaction labels, and feedback message automatically.</p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="kx-number-format">Number Format</label></th>
								<td>
									<select id="kx-number-format" name="<?php echo esc_attr( $opt ); ?>[number_format]" data-kx-live="number_format">
										<option value="auto" <?php selected( $s['number_format'], 'auto' ); ?>>Auto (Follows Active Language)</option>
										<option value="en" <?php selected( $s['number_format'], 'en' ); ?>>English Digits (0, 1, 2...)</option>
										<option value="ne" <?php selected( $s['number_format'], 'ne' ); ?>>Nepali Digits (०, १, २...)</option>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="kx-stat-mode">Counter Display</label></th>
								<td>
									<select id="kx-stat-mode" name="<?php echo esc_attr( $opt ); ?>[stat_mode]" data-kx-live="stat_mode">
										<option value="both" <?php selected( $s['stat_mode'], 'both' ); ?>>Count &amp; Percentage — 12 (48%)</option>
										<option value="count" <?php selected( $s['stat_mode'], 'count' ); ?>>Count Only — 12</option>
										<option value="percent" <?php selected( $s['stat_mode'], 'percent' ); ?>>Percentage Only — 48%</option>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row">Auto Display</th>
								<td>
									<label>
										<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[auto_display]" value="1" <?php checked( $s['auto_display'], 1 ); ?> />
										Automatically display reaction box on single posts
									</label>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="kx-position">Placement</label></th>
								<td>
									<select id="kx-position" name="<?php echo esc_attr( $opt ); ?>[position]">
										<option value="after" <?php selected( $s['position'], 'after' ); ?>>Below Post Content (Recommended)</option>
										<option value="before" <?php selected( $s['position'], 'before' ); ?>>Above Post Content</option>
										<option value="both" <?php selected( $s['position'], 'both' ); ?>>Both Above &amp; Below Content</option>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row">Post Types</th>
								<td>
									<?php foreach ( $post_types as $pt ) : ?>
										<?php if ( 'attachment' === $pt->name ) { continue; } ?>
										<label class="kx-ra-inline-check">
											<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[post_types][]" value="<?php echo esc_attr( $pt->name ); ?>" <?php checked( in_array( $pt->name, (array) $s['post_types'], true ) ); ?> />
											<?php echo esc_html( $pt->labels->singular_name ); ?>
										</label>
									<?php endforeach; ?>
								</td>
							</tr>
							<tr>
								<th scope="row">Attribution</th>
								<td>
									<label>
										<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[show_credit]" value="1" <?php checked( $s['show_credit'], 1 ); ?> data-kx-live="show_credit" />
										Show subtle <em>"Powered by KanxeY"</em> credit link
									</label>
								</td>
							</tr>
						</table>
					</div>

					<!-- Card 2: Reaction Texts & Active Buttons -->
					<div class="kx-ra-card">
						<h2>2. Customize Texts &amp; Reaction Labels</h2>
						<p class="description" style="margin-bottom:12px;">Leave any field blank to automatically use the selected language's default text (recommended for bilingual Auto-Detect sites).</p>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="kx-heading">Heading Text</label></th>
								<td>
									<input id="kx-heading" type="text" class="regular-text" name="<?php echo esc_attr( $opt ); ?>[heading]" value="<?php echo esc_attr( $s['heading'] ); ?>" placeholder="<?php echo esc_attr( $pack['heading'] ); ?>" data-kx-live="heading" />
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="kx-thanks">Thank-You Message</label></th>
								<td>
									<input id="kx-thanks" type="text" class="regular-text" name="<?php echo esc_attr( $opt ); ?>[thanks_text]" value="<?php echo esc_attr( $s['thanks_text'] ); ?>" placeholder="<?php echo esc_attr( $pack['thanks'] ); ?>" data-kx-live="thanks_text" />
								</td>
							</tr>
							<?php
							$reaction_meta = array(
								'happy'     => 'Happy / खुसी',
								'sad'       => 'Sad / दुःखी',
								'surprised' => 'Surprised / अचम्मित',
								'excited'   => 'Excited / उत्साहित',
								'angry'     => 'Angry / आक्रोशित',
							);
							foreach ( $reaction_meta as $rk => $rtitle ) :
								?>
								<tr>
									<th scope="row">
										<label class="kx-ra-react-toggle">
											<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[enabled_keys][]" value="<?php echo esc_attr( $rk ); ?>" <?php checked( in_array( $rk, (array) $s['enabled_keys'], true ) ); ?> data-kx-live-toggle="<?php echo esc_attr( $rk ); ?>" />
											<span><?php echo esc_html( $rtitle ); ?></span>
										</label>
									</th>
									<td>
										<input type="text" class="regular-text" name="<?php echo esc_attr( $opt ); ?>[label_<?php echo esc_attr( $rk ); ?>]" value="<?php echo esc_attr( $s[ 'label_' . $rk ] ); ?>" placeholder="<?php echo esc_attr( $pack['labels'][ $rk ] ); ?>" data-kx-live-label="<?php echo esc_attr( $rk ); ?>" />
									</td>
								</tr>
							<?php endforeach; ?>
						</table>
					</div>

					<!-- Card 3: Design, Colors & Presets -->
					<div class="kx-ra-card kx-ra-card-full">
						<div class="kx-ra-card-head">
							<h2>3. Design, Button Colors &amp; Style Presets</h2>
							<button type="button" class="button" id="kx-ra-reset-colors">Reset Default Colors</button>
						</div>

						<div class="kx-ra-style-row">
							<div>
								<label for="kx-style-preset"><strong>Visual Style Preset</strong></label><br />
								<select id="kx-style-preset" name="<?php echo esc_attr( $opt ); ?>[style_preset]" data-kx-live="style_preset">
									<option value="clean" <?php selected( $s['style_preset'], 'clean' ); ?>>Clean Modern (Soft Border)</option>
									<option value="neobrutal" <?php selected( $s['style_preset'], 'neobrutal' ); ?>>Neo-Brutalism (Bold Border + Hard Shadow)</option>
									<option value="minimal" <?php selected( $s['style_preset'], 'minimal' ); ?>>Minimal Borderless (Transparent Box)</option>
								</select>
							</div>
							<div>
								<label for="kx-border-radius"><strong>Corner Radius (<span id="kx-radius-val"><?php echo esc_html( $s['border_radius'] ); ?></span>px)</strong></label><br />
								<input id="kx-border-radius" type="range" min="0" max="28" step="1" name="<?php echo esc_attr( $opt ); ?>[border_radius]" value="<?php echo esc_attr( $s['border_radius'] ); ?>" data-kx-live="border_radius" />
							</div>
						</div>

						<div class="kx-ra-colors-grid">
							<?php
							$color_controls = array(
								'box_bg'         => array( 'Box Background', '--kanxey-box-bg' ),
								'box_border'     => array( 'Box & Card Border', '--kanxey-border' ),
								'card_bg'        => array( 'Button Background', '--kanxey-card-bg' ),
								'card_hover_bg'  => array( 'Button Hover BG', '--kanxey-card-hover' ),
								'card_active_bg' => array( 'Selected Button BG', '--kanxey-card-active' ),
								'accent_color'   => array( 'Accent / Active Line', '--kanxey-accent' ),
								'text_color'     => array( 'Primary Text Color', '--kanxey-text' ),
								'muted_color'    => array( 'Counter Text Color', '--kanxey-muted' ),
							);
							foreach ( $color_controls as $ck => $meta ) :
								?>
								<label class="kx-ra-color-item">
									<span><?php echo esc_html( $meta[0] ); ?></span>
									<div class="kx-ra-color-input">
										<input type="color" name="<?php echo esc_attr( $opt ); ?>[<?php echo esc_attr( $ck ); ?>]" value="<?php echo esc_attr( $s[ $ck ] ); ?>" data-kx-color-var="<?php echo esc_attr( $meta[1] ); ?>" data-kx-color-key="<?php echo esc_attr( $ck ); ?>" />
										<code><?php echo esc_html( $s[ $ck ] ); ?></code>
									</div>
								</label>
							<?php endforeach; ?>
						</div>
					</div>
				</div>

				<div class="kx-ra-footer-bar">
					<?php submit_button( 'Save Settings', 'primary large', 'submit', false ); ?>
					<span class="kx-ra-tip">Shortcode examples: <code>[kanxey_reaction]</code> &bull; <code>[kanxey_reaction lang="en" style="neobrutal"]</code></span>
				</div>
			</form>
		</div>
		<?php
	}
}

new Kanxey_Reaction();
