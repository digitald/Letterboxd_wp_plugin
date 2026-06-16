<?php
/**
 * Registers and renders the [letterboxd] shortcode.
 *
 * @package Letterboxd_RSS_Widget
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcode output for the Letterboxd movie grid.
 *
 * @since 1.0.0
 */
class Letterboxd_Shortcode {

	/** @var string Option name for the default Letterboxd username. */
	const OPT_USERNAME = 'letterboxd_default_username';

	/** @var string Option name for the default movie count. */
	const OPT_COUNT = 'letterboxd_default_count';

	/**
	 * Registers plugin shortcodes.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function register() {
		add_shortcode( 'letterboxd', array( __CLASS__, 'render' ) );
	}

	/**
	 * Renders the [letterboxd] shortcode.
	 *
	 * Supported attributes:
	 * - username: Letterboxd username.
	 * - count: number of movies to display (1-50).
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public static function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'username' => '',
				'count'    => '',
			),
			(array) $atts,
			'letterboxd'
		);

		$username = isset( $atts['username'] ) ? (string) $atts['username'] : '';
		$count    = isset( $atts['count'] ) ? $atts['count'] : '';

		if ( trim( $username ) === '' ) {
			$username = (string) get_option( self::OPT_USERNAME, '' );
		}
		if ( $count === '' || $count === null ) {
			$count = (int) get_option( self::OPT_COUNT, 10 );
		}

		$username = sanitize_text_field( $username );
		$count    = absint( $count );
		if ( $count < LETTERBOXD_RSS_WIDGET_MIN_COUNT ) {
			$count = 10;
		}
		if ( $count > LETTERBOXD_RSS_WIDGET_MAX_COUNT ) {
			$count = LETTERBOXD_RSS_WIDGET_MAX_COUNT;
		}

		if ( ! wp_style_is( 'letterboxd-rss-widget', 'enqueued' ) ) {
			wp_enqueue_style(
				'letterboxd-rss-widget',
				LETTERBOXD_RSS_WIDGET_URL . 'assets/style.css',
				array(),
				LETTERBOXD_RSS_WIDGET_VERSION
			);
		}

		if ( $username === '' || ! preg_match( '/^[a-zA-Z0-9_-]+$/', $username ) ) {
			return '<div class="letterboxd-error">' . esc_html__( 'Imposta un username Letterboxd valido.', 'letterboxd-rss-widget' ) . '</div>';
		}

		$movies = Letterboxd_Feed::get_movies( $username, $count );
		if ( empty( $movies ) ) {
			return '<div class="letterboxd-error">' . esc_html__( 'Feed non disponibile.', 'letterboxd-rss-widget' ) . '</div>';
		}

		ob_start();
		?>
		<div class="letterboxd-grid" aria-label="<?php echo esc_attr__( 'Ultimi film da Letterboxd', 'letterboxd-rss-widget' ); ?>">
			<?php foreach ( $movies as $movie ) : ?>
				<?php
				$title  = isset( $movie['title'] ) ? (string) $movie['title'] : '';
				$year   = isset( $movie['year'] ) ? (int) $movie['year'] : 0;
				$rating = isset( $movie['rating'] ) ? (float) $movie['rating'] : 0.0;
				$poster = isset( $movie['poster'] ) ? $movie['poster'] : null;
				$link   = isset( $movie['link'] ) ? (string) $movie['link'] : '';

				$star_str = self::render_stars( $rating );
				$alt_text = $title;
				if ( $year > 0 ) {
					$alt_text .= ' (' . (string) $year . ')';
				}
				?>
				<article class="letterboxd-item">
					<a class="letterboxd-poster-link" href="<?php echo esc_url( $link ); ?>">
						<?php if ( ! empty( $poster ) ) : ?>
							<img
								class="letterboxd-poster"
								src="<?php echo esc_url( (string) $poster ); ?>"
								alt="<?php echo esc_attr( $alt_text ); ?>"
								loading="lazy"
								width="120"
								height="180"
							/>
						<?php endif; ?>
					</a>
					<h3 class="letterboxd-title">
						<a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $title ); ?></a>
						<?php if ( $year > 0 ) : ?>
							<span class="letterboxd-year">(<?php echo esc_html( (string) $year ); ?>)</span>
						<?php endif; ?>
					</h3>
					<?php if ( $rating > 0 ) : ?>
						<div class="letterboxd-rating" role="img" aria-label="<?php echo esc_attr( self::render_rating_aria( $rating ) ); ?>">
							<?php echo esc_html( $star_str ); ?>
						</div>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
		<?php

		return (string) ob_get_clean();
	}

	/**
	 * Builds an accessible rating label.
	 *
	 * @since 1.0.0
	 *
	 * @param float $rating Numeric rating.
	 * @return string
	 */
	private static function render_rating_aria( $rating ) {
		$rating = max( 0, min( 5, (float) $rating ) );
		return sprintf(
			/* translators: %s: star rating out of 5, e.g. 3.5 */
			__( '%s su 5 stelle', 'letterboxd-rss-widget' ),
			number_format( $rating, 1 )
		);
	}

	/**
	 * Converts a numeric rating into star characters.
	 *
	 * @since 1.0.0
	 *
	 * @param float $rating Numeric rating from 0.5 to 5.0.
	 * @return string
	 */
	private static function render_stars( $rating ) {
		if ( $rating <= 0 ) {
			return '';
		}

		$half_steps = (int) round( (float) $rating * 2 );
		if ( $half_steps < 0 ) {
			$half_steps = 0;
		}
		if ( $half_steps > 10 ) {
			$half_steps = 10;
		}

		$full_stars = intdiv( $half_steps, 2 );
		$has_half   = ( $half_steps % 2 ) === 1;

		$out = '';
		for ( $i = 1; $i <= 5; $i++ ) {
			if ( $i <= $full_stars ) {
				$out .= '★';
			} elseif ( $has_half && $i === $full_stars + 1 ) {
				$out .= '½';
			} else {
				$out .= '☆';
			}
		}

		return $out;
	}
}
