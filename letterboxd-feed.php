<?php
/**
 * Plugin Name:       Letterboxd RSS Widget
 * Plugin URI:        https://github.com/digitald/Letterboxd_wp_plugin
 * Description:       Mostra gli ultimi film dal feed RSS pubblico di Letterboxd con titolo, anno, stelline, poster e link.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            digitald
 * Author URI:        https://github.com/digitald
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       letterboxd-rss-widget
 * Domain Path:       /languages
 *
 * @package Letterboxd_RSS_Widget
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Plugin version. */
define( 'LETTERBOXD_RSS_WIDGET_VERSION', '1.0.0' );

/** Absolute path to the main plugin file. */
define( 'LETTERBOXD_RSS_WIDGET_FILE', __FILE__ );

/** Public URL to the plugin directory. */
define( 'LETTERBOXD_RSS_WIDGET_URL', plugin_dir_url( __FILE__ ) );

/** Absolute path to the plugin directory. */
define( 'LETTERBOXD_RSS_WIDGET_PATH', plugin_dir_path( __FILE__ ) );

/** Minimum number of movies per shortcode request. */
define( 'LETTERBOXD_RSS_WIDGET_MIN_COUNT', 1 );

/** Maximum number of movies per shortcode request. */
define( 'LETTERBOXD_RSS_WIDGET_MAX_COUNT', 50 );

/** Feed cache lifetime in seconds. */
define( 'LETTERBOXD_RSS_WIDGET_CACHE_SECONDS', HOUR_IN_SECONDS );

require_once LETTERBOXD_RSS_WIDGET_PATH . 'includes/class-feed.php';
require_once LETTERBOXD_RSS_WIDGET_PATH . 'includes/class-shortcode.php';

register_activation_hook( LETTERBOXD_RSS_WIDGET_FILE, 'letterboxd_rss_widget_activate' );
register_deactivation_hook( LETTERBOXD_RSS_WIDGET_FILE, 'letterboxd_rss_widget_deactivate' );

add_action( 'plugins_loaded', 'letterboxd_rss_widget_bootstrap' );

/**
 * Checks minimum WordPress and PHP requirements.
 *
 * @since 1.0.0
 * @return bool True when requirements are met.
 */
function letterboxd_rss_widget_requirements_met() {
	global $wp_version;

	return version_compare( PHP_VERSION, '7.4', '>=' )
		&& isset( $wp_version )
		&& version_compare( $wp_version, '5.8', '>=' );
}

/**
 * Displays an admin notice when plugin requirements are not met.
 *
 * @since 1.0.0
 * @return void
 */
function letterboxd_rss_widget_requirements_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	echo '<div class="notice notice-error"><p>';
	echo esc_html__(
		'Letterboxd RSS Widget richiede WordPress 5.8 o superiore e PHP 7.4 o superiore.',
		'letterboxd-rss-widget'
	);
	echo '</p></div>';
}

/**
 * Plugin activation callback.
 *
 * @since 1.0.0
 * @return void
 */
function letterboxd_rss_widget_activate() {
	if ( ! letterboxd_rss_widget_requirements_met() ) {
		deactivate_plugins( plugin_basename( LETTERBOXD_RSS_WIDGET_FILE ) );
		wp_die(
			esc_html__(
				'Letterboxd RSS Widget non può essere attivato: aggiorna WordPress o PHP per soddisfare i requisiti minimi.',
				'letterboxd-rss-widget'
			)
		);
	}

	Letterboxd_Feed::on_activation();
}

/**
 * Plugin deactivation callback.
 *
 * @since 1.0.0
 * @return void
 */
function letterboxd_rss_widget_deactivate() {
	Letterboxd_Feed::on_deactivation();
}

/**
 * Bootstraps plugin hooks after requirements are verified.
 *
 * @since 1.0.0
 * @return void
 */
function letterboxd_rss_widget_bootstrap() {
	if ( ! letterboxd_rss_widget_requirements_met() ) {
		add_action( 'admin_notices', 'letterboxd_rss_widget_requirements_notice' );
		return;
	}

	load_plugin_textdomain(
		'letterboxd-rss-widget',
		false,
		dirname( plugin_basename( LETTERBOXD_RSS_WIDGET_FILE ) ) . '/languages'
	);

	add_action( 'init', array( 'Letterboxd_Shortcode', 'register' ) );
	add_action( 'admin_menu', array( 'Letterboxd_Admin', 'add_options_page' ) );
	add_action( 'admin_init', array( 'Letterboxd_Admin', 'register_settings' ) );
}

/**
 * Admin settings page and default options.
 *
 * @since 1.0.0
 */
class Letterboxd_Admin {

	/** @var string Option name for the default Letterboxd username. */
	const OPT_USERNAME = 'letterboxd_default_username';

	/** @var string Option name for the default movie count. */
	const OPT_COUNT = 'letterboxd_default_count';

	/**
	 * Registers the settings page under Settings.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function add_options_page() {
		add_options_page(
			__( 'Letterboxd', 'letterboxd-rss-widget' ),
			__( 'Letterboxd', 'letterboxd-rss-widget' ),
			'manage_options',
			'letterboxd-rss-widget',
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Registers plugin options and settings fields.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function register_settings() {
		register_setting(
			'letterboxd_rss_widget',
			self::OPT_USERNAME,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_username' ),
				'default'           => '',
			)
		);

		register_setting(
			'letterboxd_rss_widget',
			self::OPT_COUNT,
			array(
				'type'              => 'integer',
				'sanitize_callback' => array( __CLASS__, 'sanitize_count' ),
				'default'           => 10,
			)
		);

		add_settings_section(
			'letterboxd_rss_widget_main',
			__( 'Impostazioni predefinite', 'letterboxd-rss-widget' ),
			array( __CLASS__, 'render_settings_section' ),
			'letterboxd-rss-widget'
		);

		add_settings_field(
			self::OPT_USERNAME,
			__( 'Letterboxd username', 'letterboxd-rss-widget' ),
			array( __CLASS__, 'render_username_field' ),
			'letterboxd-rss-widget',
			'letterboxd_rss_widget_main'
		);

		add_settings_field(
			self::OPT_COUNT,
			__( 'Numero film', 'letterboxd-rss-widget' ),
			array( __CLASS__, 'render_count_field' ),
			'letterboxd-rss-widget',
			'letterboxd_rss_widget_main'
		);
	}

	/**
	 * Renders the intro text for the settings section.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function render_settings_section() {
		echo '<p>' . esc_html__(
			'Queste impostazioni vengono usate dallo shortcode [letterboxd] quando non specifichi attributi. Il campo username è obbligatorio.',
			'letterboxd-rss-widget'
		) . '</p>';
	}

	/**
	 * Renders the plugin settings page.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$username = (string) get_option( self::OPT_USERNAME, '' );
		$count    = (int) get_option( self::OPT_COUNT, 10 );

		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Letterboxd RSS Widget', 'letterboxd-rss-widget' ); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'letterboxd_rss_widget' );
				do_settings_sections( 'letterboxd-rss-widget' );
				submit_button();
				?>
			</form>
			<?php self::render_help( $username, $count ); ?>
		</div>
		<?php
	}

	/**
	 * Renders inline usage help on the settings page.
	 *
	 * @since 1.0.0
	 *
	 * @param string $username Saved Letterboxd username.
	 * @param int    $count    Saved default movie count.
	 * @return void
	 */
	private static function render_help( $username, $count ) {
		$count = max( LETTERBOXD_RSS_WIDGET_MIN_COUNT, min( LETTERBOXD_RSS_WIDGET_MAX_COUNT, $count ) );

		$shortcode_default = '[letterboxd]';
		$shortcode_count   = '[letterboxd count="' . $count . '"]';
		$shortcode_full    = $username !== ''
			? '[letterboxd username="' . $username . '" count="' . $count . '"]'
			: '[letterboxd username="yourusername" count="6"]';

		?>
		<div class="card" style="max-width: 720px; margin-top: 20px; padding: 16px 20px;">
			<h2 style="margin-top: 0;"><?php esc_html_e( 'Come usarlo', 'letterboxd-rss-widget' ); ?></h2>
			<p><?php esc_html_e( 'Inserisci uno shortcode in una pagina, un articolo o un widget per mostrare i tuoi ultimi film da Letterboxd.', 'letterboxd-rss-widget' ); ?></p>

			<h3><?php esc_html_e( 'Shortcode', 'letterboxd-rss-widget' ); ?></h3>
			<p><?php esc_html_e( 'Usa i valori salvati sopra:', 'letterboxd-rss-widget' ); ?></p>
			<p><code><?php echo esc_html( $shortcode_default ); ?></code></p>

			<p><?php esc_html_e( 'Sovrascrivi solo il numero di film:', 'letterboxd-rss-widget' ); ?></p>
			<p><code><?php echo esc_html( $shortcode_count ); ?></code></p>

			<p><?php esc_html_e( 'Sovrascrivi username e numero film:', 'letterboxd-rss-widget' ); ?></p>
			<p><code><?php echo esc_html( $shortcode_full ); ?></code></p>

			<h3><?php esc_html_e( 'Widget (sidebar / footer)', 'letterboxd-rss-widget' ); ?></h3>
			<ol>
				<li><?php esc_html_e( 'Vai in Aspetto → Widget (o Personalizza → Widget).', 'letterboxd-rss-widget' ); ?></li>
				<li><?php esc_html_e( 'Aggiungi un blocco Shortcode.', 'letterboxd-rss-widget' ); ?></li>
				<li><?php esc_html_e( 'Incolla lo shortcode e salva.', 'letterboxd-rss-widget' ); ?></li>
			</ol>
			<p><?php esc_html_e( 'Nei temi con widget classici puoi usare anche un widget Testo o HTML personalizzato.', 'letterboxd-rss-widget' ); ?></p>

			<h3><?php esc_html_e( 'Limiti e compatibilità', 'letterboxd-rss-widget' ); ?></h3>
			<ul>
				<li><?php esc_html_e( 'Richiede un profilo Letterboxd pubblico con feed RSS attivo.', 'letterboxd-rss-widget' ); ?></li>
				<li><?php printf( esc_html__( 'Numero film visualizzabili: da %1$d a %2$d per shortcode.', 'letterboxd-rss-widget' ), LETTERBOXD_RSS_WIDGET_MIN_COUNT, LETTERBOXD_RSS_WIDGET_MAX_COUNT ); ?></li>
				<li><?php esc_html_e( 'Cache del feed: 1 ora.', 'letterboxd-rss-widget' ); ?></li>
				<li><?php esc_html_e( 'Compatibile con WordPress 5.8+ e PHP 7.4+.', 'letterboxd-rss-widget' ); ?></li>
			</ul>

			<h3><?php esc_html_e( 'Feed RSS', 'letterboxd-rss-widget' ); ?></h3>
			<?php if ( $username !== '' ) : ?>
				<p><?php esc_html_e( 'Il plugin legge il feed pubblico:', 'letterboxd-rss-widget' ); ?></p>
				<p>
					<a href="<?php echo esc_url( 'https://letterboxd.com/' . rawurlencode( $username ) . '/rss/' ); ?>" target="_blank" rel="noopener noreferrer">
						<?php echo esc_html( 'https://letterboxd.com/' . $username . '/rss/' ); ?>
					</a>
				</p>
			<?php else : ?>
				<p><?php esc_html_e( 'Dopo aver salvato l\'username, il feed sarà disponibile su:', 'letterboxd-rss-widget' ); ?></p>
				<p><code>https://letterboxd.com/yourusername/rss/</code></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Sanitizes the default Letterboxd username option.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value Raw option value.
	 * @return string
	 */
	public static function sanitize_username( $value ) {
		$value = sanitize_text_field( (string) $value );
		if ( $value === '' ) {
			return '';
		}

		if ( ! preg_match( '/^[a-zA-Z0-9_-]+$/', $value ) ) {
			return '';
		}

		return $value;
	}

	/**
	 * Sanitizes the default movie count option.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value Raw option value.
	 * @return int
	 */
	public static function sanitize_count( $value ) {
		$value = absint( $value );
		if ( $value < LETTERBOXD_RSS_WIDGET_MIN_COUNT ) {
			return LETTERBOXD_RSS_WIDGET_MIN_COUNT;
		}
		if ( $value > LETTERBOXD_RSS_WIDGET_MAX_COUNT ) {
			return LETTERBOXD_RSS_WIDGET_MAX_COUNT;
		}
		return $value;
	}

	/**
	 * Renders the username settings field.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function render_username_field() {
		$value = get_option( self::OPT_USERNAME, '' );
		printf(
			'<input type="text" name="%1$s" value="%2$s" class="regular-text" placeholder="%3$s" />',
			esc_attr( self::OPT_USERNAME ),
			esc_attr( $value ),
			esc_attr__( 'your-letterboxd-username', 'letterboxd-rss-widget' )
		);
	}

	/**
	 * Renders the movie count settings field.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function render_count_field() {
		$value = (int) get_option( self::OPT_COUNT, 10 );
		printf(
			'<input type="number" name="%1$s" value="%2$d" min="%3$d" max="%4$d" />',
			esc_attr( self::OPT_COUNT ),
			$value,
			LETTERBOXD_RSS_WIDGET_MIN_COUNT,
			LETTERBOXD_RSS_WIDGET_MAX_COUNT
		);
	}
}
