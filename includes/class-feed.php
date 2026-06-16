<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Letterboxd_Feed {
	private const LETTERBOXD_NAMESPACE = 'https://letterboxd.com';
	private const TRANSIENT_PREFIX   = 'letterboxd_feed_v2_';

	public static function on_activation() {
		self::delete_all_transients();
	}

	public static function on_deactivation() {
		self::delete_all_transients();
	}

	/**
	 * Get movies from Letterboxd RSS, cached in transients.
	 *
	 * @return array<int, array{title:string,year:int,rating:float,poster:?string,link:string}>
	 */
	public static function get_movies( $username, $count ) {
		$username = self::sanitize_username( $username );
		if ( $username === '' ) {
			return array();
		}

		$count = self::sanitize_count( $count );
		$cache_key = self::TRANSIENT_PREFIX . $username;

		$cached = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return array_slice( $cached, 0, $count );
		}

		$movies = self::fetch_movies( $username );
		set_transient( $cache_key, $movies, HOUR_IN_SECONDS );

		return array_slice( $movies, 0, $count );
	}

	private static function sanitize_username( $username ) {
		$username = sanitize_text_field( (string) $username );
		if ( $username === '' ) {
			return '';
		}

		// Letterboxd usernames are URL-safe; keep it restrictive to avoid surprises.
		if ( ! preg_match( '/^[a-zA-Z0-9_-]+$/', $username ) ) {
			return '';
		}

		return $username;
	}

	private static function sanitize_count( $count ) {
		$count = absint( $count );
		if ( $count < 1 ) {
			return 1;
		}
		if ( $count > 50 ) {
			return 50;
		}
		return $count;
	}

	private static function fetch_movies( $username ) {
		require_once ABSPATH . WPINC . '/feed.php';

		$url = 'https://letterboxd.com/' . rawurlencode( $username ) . '/rss/';

		$feed = fetch_feed( $url );
		if ( is_wp_error( $feed ) ) {
			return array();
		}

		$maxitems = $feed->get_item_quantity();
		if ( ! is_int( $maxitems ) || $maxitems < 1 ) {
			$maxitems = 10;
		}

		$items = $feed->get_items( 0, $maxitems );
		if ( empty( $items ) ) {
			return array();
		}

		$out = array();
		foreach ( $items as $item ) {
			$rss_title   = method_exists( $item, 'get_title' ) ? (string) $item->get_title() : '';
			$link        = method_exists( $item, 'get_link' ) ? (string) $item->get_link() : '';
			$description = method_exists( $item, 'get_description' ) ? (string) $item->get_description() : '';

			$title  = self::get_item_tag( $item, 'filmTitle' );
			$year   = self::get_item_tag( $item, 'filmYear' );
			$rating = self::get_item_tag( $item, 'memberRating' );

			if ( $title === '' || $year === '' ) {
				$parsed = self::parse_rss_title( $rss_title );
				if ( $title === '' && $parsed['title'] !== '' ) {
					$title = $parsed['title'];
				}
				if ( $year === '' && $parsed['year'] > 0 ) {
					$year = (string) $parsed['year'];
				}
				if ( $rating === '' && $parsed['rating'] > 0 ) {
					$rating = (string) $parsed['rating'];
				}
			}

			$poster = self::extract_poster_src( $description );

			$out[] = array(
				'title'  => $title,
				'year'   => absint( $year ),
				'rating' => self::parse_rating( $rating ),
				'poster' => $poster,
				'link'   => $link,
			);
		}

		return $out;
	}

	private static function get_item_tag( $item, $tag ) {
		if ( ! method_exists( $item, 'get_item_tags' ) ) {
			return '';
		}

		$tags = $item->get_item_tags( self::LETTERBOXD_NAMESPACE, $tag );
		if ( empty( $tags ) || ! is_array( $tags ) ) {
			return '';
		}

		$first = $tags[0];
		if ( is_array( $first ) && isset( $first['data'] ) ) {
			return trim( (string) $first['data'] );
		}

		if ( is_string( $first ) ) {
			return trim( $first );
		}

		return '';
	}

	/**
	 * Fallback parser for RSS titles like "Film Title, 1945 - ★★★".
	 *
	 * @return array{title:string,year:int,rating:float}
	 */
	private static function parse_rss_title( $rss_title ) {
		$result = array(
			'title'  => '',
			'year'   => 0,
			'rating' => 0.0,
		);

		$rss_title = html_entity_decode( trim( (string) $rss_title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( $rss_title === '' ) {
			return $result;
		}

		if ( preg_match( '/^(.+),\s*(\d{4})\s*-\s*(.+)$/u', $rss_title, $matches ) ) {
			$result['title'] = trim( $matches[1] );
			$result['year']  = absint( $matches[2] );
			$result['rating'] = self::parse_star_rating( trim( $matches[3] ) );
		}

		return $result;
	}

	private static function parse_star_rating( $stars ) {
		if ( $stars === '' ) {
			return 0.0;
		}

		$full  = substr_count( $stars, '★' );
		$half  = ( strpos( $stars, '½' ) !== false ) ? 0.5 : 0.0;
		$rating = (float) $full + $half;

		if ( $rating > 5 ) {
			$rating = 5.0;
		}

		return $rating;
	}

	private static function parse_rating( $rating ) {
		$rating = str_replace( ',', '.', trim( (string) $rating ) );
		$rating = floatval( $rating );
		if ( $rating <= 0 ) {
			return 0.0;
		}

		// Letterboxd uses 0.5 steps up to 5.0.
		if ( $rating > 5 ) {
			$rating = 5.0;
		}

		return $rating;
	}

	private static function extract_poster_src( $description ) {
		if ( $description === '' ) {
			return null;
		}

		// RSS description contains: <img src="..."/>
		if ( preg_match( '/<img[^>]+src=[\'"]([^\'"]+)[\'"]/i', $description, $m ) ) {
			$src = trim( (string) $m[1] );
			if ( $src !== '' ) {
				return $src;
			}
		}

		return null;
	}

	private static function delete_all_transients() {
		global $wpdb;

		if ( ! isset( $wpdb ) ) {
			return;
		}

		// Delete both value and timeout rows.
		$option_like     = $wpdb->esc_like( 'transient_' . self::TRANSIENT_PREFIX ) . '%';
		$timeout_option  = $wpdb->esc_like( 'transient_timeout_' . self::TRANSIENT_PREFIX ) . '%';

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
				$option_like
			)
		);
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
				$timeout_option
			)
		);
	}
}

