<?php
/**
 * The site's own origin.
 *
 * @package   SugarCommerce\S3
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\S3\Cors;

/**
 * The site's own origin.
 *
 * @since 1.0.0
 */
final class Origin {

	/**
	 * The origin this site is served from, as CORS spells it.
	 *
	 * Read from the site's configured URL rather than from the request.
	 * $_SERVER['HTTP_HOST'] is the Host header, which the client supplies and
	 * can set to anything, and this value does not merely get displayed: it is
	 * written into the bucket's CORS configuration as an allowed origin, and
	 * stays there. A forged Host header on the CORS-setup request would
	 * persist someone else's origin as one the bucket accepts browser uploads
	 * from.
	 *
	 * home_url() comes from the database, so it is whatever the site owner
	 * configured and nothing a request can influence.
	 *
	 * @since 1.0.0
	 *
	 * @return string Scheme, host and port -- no path, no trailing slash.
	 */
	public static function current(): string {
		return self::of( home_url() );
	}

	/**
	 * The origin of a URL: scheme, host and a port that is not the
	 * default -- for the admin, say, when it is served from another
	 * address than the site (`admin_url()`).
	 *
	 * @since 1.0.0
	 *
	 * @param string $url A URL.
	 *
	 * @return string Scheme, host and port -- no path, no trailing slash;
	 *                '' when it names no host.
	 */
	public static function of( string $url ): string {
		$parts = wp_parse_url( $url );

		if ( empty( $parts['host'] ) ) {
			return '';
		}

		$scheme = $parts['scheme'] ?? ( is_ssl() ? 'https' : 'http' );
		$origin = $scheme . '://' . $parts['host'];

		// A non-default port is part of the origin: https://example.com and
		// https://example.com:8443 are distinct to a browser, and a rule
		// naming one does not cover the other.
		if ( ! empty( $parts['port'] ) ) {
			$origin .= ':' . $parts['port'];
		}

		return $origin;
	}
}
