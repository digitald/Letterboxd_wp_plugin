<?php
/**
 * Fetches and parses the Letterboxd RSS feed.
 *
 * @package Letterboxd_RSS_Widget
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles remote feed retrieval, caching, and item parsing.
 *
 * @since 1.0.0
 */
class Letterboxd_Feed {

	/** @var string Letterboxd XML namespace used in RSS items. */
	private const LETTERBOXD_NAMESPACE = 'https://letterboxd.com';

	/** @var string Prefix for WordPress transient cache keys. */
	private const TRANSIENT_PREFIX = 'letterboxd_feed_v2_';

	/**
	 * Plugin activation callback.
	 *
	 * Clears cached feed data so a fresh fetch runs on next render.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function on_activation() {
		self::delete_all_transients();
	}

	/**
	 * Plugin deactivation callback.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function on_deactivation() {
		self::delete_all_transients();
	}

	/**
	 * Returns parsed movies for a Letterboxd username.
	 *
	 * Results are cached for LETTERBOXD_RSS_WIDGET_CACHE_SECONDS.
	 *
	 * @since 1.0.0
	 *
	 * @param string $username Letterboxd username.
	 * @param int    $count    Maximum number of movies to return.
	 * @return array<int, array{title:string,year:int,rating:float,poster:?string,link:string}>
	 */
	public static function get_movies( $username, $count ) {
		$username = self::sanitize_username( $username );
		if ( $username === '' ) {
			return array();
		}

		$count     = self::sanitize_count( $count );
		$cache_key = self::TRANSIENT_PREFIX . $username;

		$cached = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return array_slice( $cached, 0, $count );
		}

		$movies = self::fetch_movies( $username );
		set_transient( $cache_key, $movies, LETTERBOXD_RSS_WIDGET_CACHE_SECONDS );

		return array_slice( $movies, 0, $count );
	}

	/**
	 * Sanitizes and validates a Letterboxd username.
	 *
	 * @since 1.0.0
	 *
	 * @param string $username Raw username input.
	 * @return string Sanitized username, or empty string when invalid.
	 */
	private static function sanitize_username( $username ) {
		$username = sanitize_text_field( (string) $username );
		if ( $username === '' ) {
			return '';
		}

		if ( ! preg_match( '/^[a-zA-Z0-9_-]+$/', $username ) ) {
			return '';
		}

		return $username;
	}

	/**
	 * Clamps movie count to plugin limits.
	 *
	 * @since 1.0.0
	 *
	 * @param int $count Requested movie count.
	 * @return int
	 */
	private static function sanitize_count( $count ) {
		$count = absint( $count );
		if ( $count < LETTERBOXD_RSS_WIDGET_MIN_COUNT ) {
			return LETTERBOXD_RSS_WIDGET_MIN_COUNT;
		}
		if ( $count > LETTERBOXD_RSS_WIDGET_MAX_COUNT ) {
			return LETTERBOXD_RSS_WIDGET_MAX_COUNT;
		}
		return $count;
	}

	/**
	 * Fetches movies from the public Letterboxd RSS feed.
	 *
	 * @since 1.0.0
	 *
	 * @param string $username Valid Letterboxd username.
	 * @return array<int, array{title:string,year:int,rating:float,poster:?string,link:string}>
	 */
	private static function fetch_movies( $username ) {
		require_once ABSPATH . WPINC . '/feed.php';

		$url  = 'https://letterboxd.com/' . rawurlencode( $username ) . '/rss/';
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

			$out[] = array(
				'title'  => $title,
				'year'   => absint( $year ),
				'rating' => self::parse_rating( $rating ),
				'poster' => self::extract_poster_src( $description ),
				'link'   => $link,
			);
		}

		return $out;
	}

	/**
	 * Reads a namespaced Letterboxd tag from a feed item.
	 *
	 * @since 1.0.0
	 *
	 * @param object $item SimplePie feed item.
	 * @param string $tag  Tag name without namespace prefix.
	 * @return string
	 */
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
	 * Parses the standard RSS item title as a fallback.
	 *
	 * Example: "They Were Expendable, 1945 - ★★★".
	 *
	 * @since 1.0.0
	 *
	 * @param string $rss_title RSS item title.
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
			$result['title']  = trim( $matches[1] );
			$result['year']   = absint( $matches[2] );
			$result['rating'] = self::parse_star_rating( trim( $matches[3] ) );
		}

		return $result;
	}

	/**
	 * Converts star characters from the RSS title into a numeric rating.
	 *
	 * @since 1.0.0
	 *
	 * @param string $stars Star string from RSS title.
	 * @return float
	 */
	private static function parse_star_rating( $stars ) {
		if ( $stars === '' ) {
			return 0.0;
		}

		$full   = substr_count( $stars, '★' );
		$half   = ( strpos( $stars, '½' ) !== false ) ? 0.5 : 0.0;
		$rating = (float) $full + $half;

		if ( $rating > 5 ) {
			$rating = 5.0;
		}

		return $rating;
	}

	/**
	 * Normalizes a numeric rating value.
	 *
	 * @since 1.0.0
	 *
	 * @param string $rating Raw rating value.
	 * @return float
	 */
	private static function parse_rating( $rating ) {
		$rating = str_replace( ',', '.', trim( (string) $rating ) );
		$rating = floatval( $rating );
		if ( $rating <= 0 ) {
			return 0.0;
		}
		if ( $rating > 5 ) {
			$rating = 5.0;
		}
		return $rating;
	}

	/**
	 * Extracts the poster image URL from the RSS description HTML.
	 *
	 * @since 1.0.0
	 *
	 * @param string $description RSS item description.
	 * @return string|null
	 */
	private static function extract_poster_src( $description ) {
		if ( $description === '' ) {
			return null;
		}

		if ( preg_match( '/<img[^>]+src=[\'"]([^\'"]+)[\'"]/i', $description, $matches ) ) {
			$src = trim( (string) $matches[1] );
			if ( $src !== '' ) {
				return $src;
			}
		}

		return null;
	}

	/**
	 * Deletes all plugin feed transients from the options table.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function delete_all_transients() {
		global $wpdb;

		if ( ! isset( $wpdb ) ) {
			return;
		}

		$option_like    = $wpdb->esc_like( '_transient_' . self::TRANSIENT_PREFIX ) . '%';
		$timeout_like   = $wpdb->esc_like( '_transient_timeout_' . self::TRANSIENT_PREFIX ) . '%';

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
				$option_like
			)
		);
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
				$timeout_like
			)
		);
	}
}
