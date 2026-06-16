<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Letterboxd_Shortcode {
	const OPT_USERNAME = 'letterboxd_default_username';
	const OPT_COUNT    = 'letterboxd_default_count';

	public static function register() {
		add_shortcode( 'letterboxd', array( __CLASS__, 'render' ) );
	}

	/**
	 * @param array<string, mixed> $atts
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
		$count = absint( $count );
		if ( $count < 1 ) {
			$count = 10;
		}
		if ( $count > 50 ) {
			$count = 50;
		}

		// Enqueue styles only when shortcode is used.
		if ( ! wp_style_is( 'letterboxd-rss-widget', 'enqueued' ) ) {
			wp_enqueue_style(
				'letterboxd-rss-widget',
				LETTERBOXD_RSS_WIDGET_URL . 'assets/style.css',
				array(),
				LETTERBOXD_RSS_WIDGET_VERSION
			);
		}

		if ( $username === '' || ! preg_match( '/^[a-zA-Z0-9_-]+$/', $username ) ) {
			return '<div class="letterboxd-error">Imposta un username Letterboxd valido.</div>';
		}

		$movies = Letterboxd_Feed::get_movies( $username, $count );
		if ( empty( $movies ) ) {
			return '<div class="letterboxd-error">Feed non disponibile.</div>';
		}

		ob_start();
		?>
		<div class="letterboxd-grid" aria-label="Letterboxd latest movies">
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

	private static function render_rating_aria( $rating ) {
		$rating = max( 0, min( 5, (float) $rating ) );
		return number_format( $rating, 1 ) . ' su 5 stelle';
	}

	private static function render_stars( $rating ) {
		if ( $rating <= 0 ) {
			return '';
		}

		// Convert to half-step units (Letterboxd is 0.5 increments).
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

