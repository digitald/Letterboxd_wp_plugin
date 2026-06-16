<?php
/**
 * Plugin Name: Letterboxd RSS Widget
 * Description: Mostra gli ultimi film dal feed RSS di Letterboxd con titolo, anno, stelline e poster.
 * Version: 0.1.0
 * Author: Letterboxd RSS Widget
 * Text Domain: letterboxd-rss-widget
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LETTERBOXD_RSS_WIDGET_VERSION', '0.1.0' );
define( 'LETTERBOXD_RSS_WIDGET_FILE', __FILE__ );
define( 'LETTERBOXD_RSS_WIDGET_URL', plugin_dir_url( __FILE__ ) );
define( 'LETTERBOXD_RSS_WIDGET_PATH', plugin_dir_path( __FILE__ ) );

require_once LETTERBOXD_RSS_WIDGET_PATH . 'includes/class-feed.php';
require_once LETTERBOXD_RSS_WIDGET_PATH . 'includes/class-shortcode.php';

// Activation/deactivation: best-effort cleanup of stored transients.
register_activation_hook( LETTERBOXD_RSS_WIDGET_FILE, array( 'Letterboxd_Feed', 'on_activation' ) );
register_deactivation_hook( LETTERBOXD_RSS_WIDGET_FILE, array( 'Letterboxd_Feed', 'on_deactivation' ) );

add_action( 'init', array( 'Letterboxd_Shortcode', 'register' ) );

// Admin settings page (simple defaults used by the shortcode).
add_action( 'admin_menu', array( 'Letterboxd_Admin', 'add_options_page' ) );
add_action( 'admin_init', array( 'Letterboxd_Admin', 'register_settings' ) );

/**
 * Admin UI for defaults.
 */
class Letterboxd_Admin {
	const OPT_USERNAME = 'letterboxd_default_username';
	const OPT_COUNT    = 'letterboxd_default_count';

	public static function add_options_page() {
		add_options_page(
			'Letterboxd',
			'Letterboxd',
			'manage_options',
			'letterboxd-rss-widget',
			array( __CLASS__, 'render_page' )
		);
	}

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
			'Defaults',
			function () {
				echo '<p>Impostazioni usate quando usi lo shortcode senza attributi. Il campo username è obbligatorio.</p>';
			},
			'letterboxd-rss-widget'
		);

		add_settings_field(
			self::OPT_USERNAME,
			'Letterboxd username',
			array( __CLASS__, 'render_username_field' ),
			'letterboxd-rss-widget',
			'letterboxd_rss_widget_main'
		);

		add_settings_field(
			self::OPT_COUNT,
			'Numero film',
			array( __CLASS__, 'render_count_field' ),
			'letterboxd-rss-widget',
			'letterboxd_rss_widget_main'
		);
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$username = (string) get_option( self::OPT_USERNAME, '' );
		$count    = (int) get_option( self::OPT_COUNT, 10 );

		?>
		<div class="wrap">
			<h1>Letterboxd RSS Widget</h1>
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

	private static function render_help( $username, $count ) {
		$shortcode_default = '[letterboxd]';
		$shortcode_count   = '[letterboxd count="' . max( 1, min( 50, $count ) ) . '"]';
		$shortcode_full    = $username !== ''
			? '[letterboxd username="' . $username . '" count="' . max( 1, min( 50, $count ) ) . '"]'
			: '[letterboxd username="yourusername" count="6"]';

		?>
		<div class="card" style="max-width: 720px; margin-top: 20px; padding: 16px 20px;">
			<h2 style="margin-top: 0;">Come usarlo</h2>
			<p>Inserisci uno shortcode in una pagina, un articolo o un widget per mostrare i tuoi ultimi film da Letterboxd.</p>

			<h3>Shortcode</h3>
			<p>Usa i valori salvati sopra:</p>
			<p><code><?php echo esc_html( $shortcode_default ); ?></code></p>

			<p>Sovrascrivi solo il numero di film:</p>
			<p><code><?php echo esc_html( $shortcode_count ); ?></code></p>

			<p>Sovrascrivi username e numero film:</p>
			<p><code><?php echo esc_html( $shortcode_full ); ?></code></p>

			<h3>Widget (sidebar / footer)</h3>
			<ol>
				<li>Vai in <strong>Aspetto → Widget</strong> (o <strong>Personalizza → Widget</strong>).</li>
				<li>Aggiungi un blocco <strong>Shortcode</strong>.</li>
				<li>Incolla ad esempio <code><?php echo esc_html( $shortcode_default ); ?></code>.</li>
				<li>Salva.</li>
			</ol>
			<p>Nei temi con widget classici puoi usare anche un widget <strong>Testo</strong> o <strong>HTML personalizzato</strong>.</p>

			<h3>Feed RSS</h3>
			<?php if ( $username !== '' ) : ?>
				<p>Il plugin legge il feed pubblico:</p>
				<p>
					<a href="<?php echo esc_url( 'https://letterboxd.com/' . rawurlencode( $username ) . '/rss/' ); ?>" target="_blank" rel="noopener noreferrer">
						<?php echo esc_html( 'https://letterboxd.com/' . $username . '/rss/' ); ?>
					</a>
				</p>
			<?php else : ?>
				<p>Dopo aver salvato l'username, il feed sarà disponibile su:</p>
				<p><code>https://letterboxd.com/yourusername/rss/</code></p>
			<?php endif; ?>

			<p><em>Suggerimento: i dati vengono messi in cache per 1 ora per ridurre le richieste a Letterboxd.</em></p>
		</div>
		<?php
	}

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

	public static function sanitize_count( $value ) {
		$value = absint( $value );
		if ( $value < 1 ) {
			return 1;
		}
		if ( $value > 50 ) {
			return 50;
		}
		return $value;
	}

	public static function render_username_field() {
		$value = get_option( self::OPT_USERNAME, '' );
		printf(
			'<input type="text" name="%1$s" value="%2$s" class="regular-text" placeholder="your-letterboxd-username" />',
			esc_attr( self::OPT_USERNAME ),
			esc_attr( $value )
		);
	}

	public static function render_count_field() {
		$value = get_option( self::OPT_COUNT, 10 );
		printf(
			'<input type="number" name="%1$s" value="%2$d" min="1" max="50" />',
			esc_attr( self::OPT_COUNT ),
			(int) $value
		);
	}
}

