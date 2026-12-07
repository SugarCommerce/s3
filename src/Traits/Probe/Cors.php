<?php
/**
 * The connection test's CORS question: may a browser on the site upload?
 *
 * @package   SugarCommerce\S3
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\S3\Traits\Probe;

use SugarCommerce\S3\Bucket;
use SugarCommerce\S3\Cors\Policy;
use SugarCommerce\S3\Models\ProbeCheck;
use SugarCommerce\S3\Models\ProbeFault;
use SugarCommerce\S3\Models\ProbeStep;
use SugarCommerce\S3\Transport;

/**
 * The last step of Probe::run(), the browser's own question, and the rules
 * that would answer it -- to paste, or for Bucket::allow_browser_uploads()
 * to add.
 *
 * @since 1.0.0
 */
trait Cors {

	/**
	 * Step 7: would a browser on each origin be allowed to upload?
	 *
	 * @param Bucket             $bucket  The bucket.
	 * @param string             $key     Test object key.
	 * @param array<int, string> $origins Origins the uploader runs on.
	 * @param array|null         $put     The answer to the test write.
	 *
	 * @return ProbeStep
	 * @since 1.0.0
	 */
	private function cors( Bucket $bucket, string $key, array $origins, ?array $put ): ProbeStep {
		if ( array() === $origins ) {
			return new ProbeStep( ProbeCheck::Cors, null, 0, '', '', __( 'Not checked: no site address was given to check uploads from.', 'sugarcommerce' ) );
		}

		$stored = $bucket->cors();

		if ( $stored['ok'] && $stored['policy'] instanceof Policy ) {
			$verdict = $stored['policy']->supports_multipart_upload_from( $origins );

			if ( ! $verdict['ok'] ) {
				return new ProbeStep(
					ProbeCheck::Cors,
					ProbeFault::CorsPolicy,
					0,
					$verdict['reason'],
					sprintf(
						/* translators: %s: why the bucket's CORS rules do not allow it. */
						__( 'Uploads from this site\'s browser will not work: %s', 'sugarcommerce' ),
						$verdict['reason']
					),
					'',
					'',
					self::fix( $stored['policy'], $origins )
				);
			}

			foreach ( $origins as $origin ) {
				if ( ! $stored['policy']->accepts( $origin, 'PUT', 'Content-MD5' ) ) {
					return new ProbeStep( ProbeCheck::Cors, null, 200, '', '', self::no_checksums() );
				}
			}

			return new ProbeStep( ProbeCheck::Cors, null, 200 );
		}

		// The keys may not read the policy, which a well-scoped key often
		// may not: ask the way a browser does.
		$url      = $bucket->signer()->presign_put( $bucket->name(), $key, 300 );
		$checksum = true;

		foreach ( $origins as $origin ) {
			if ( ! self::preflight( $url, $origin, 'content-type' ) ) {
				return new ProbeStep(
					ProbeCheck::Cors,
					ProbeFault::CorsOrigin,
					0,
					$origin,
					sprintf(
						/* translators: %s: a web origin, such as https://example.com. */
						__( 'The bucket\'s CORS rules do not let a browser on %s upload to it. Add a rule allowing PUT from that origin.', 'sugarcommerce' ),
						$origin
					),
					'',
					'',
					self::fix( null, $origins )
				);
			}

			$checksum = $checksum && self::preflight( $url, $origin, 'content-type,content-md5' );
		}

		if ( ! str_contains( strtolower( Transport::header( $put ?? array( 'headers' => array() ), 'access-control-expose-headers' ) ), 'etag' ) ) {
			return new ProbeStep(
				ProbeCheck::Cors,
				ProbeFault::EtagHidden,
				0,
				'',
				__( 'The bucket\'s CORS rules allow uploads but do not expose the ETag header. Add ETag to ExposeHeaders, or large uploads cannot confirm their parts.', 'sugarcommerce' ),
				'',
				'',
				self::fix( null, $origins )
			);
		}

		return new ProbeStep( ProbeCheck::Cors, null, 200, '', '', $checksum ? '' : self::no_checksums() );
	}

	/**
	 * Ask the bucket, as a browser would, whether a page on one origin may
	 * PUT with these request headers.
	 *
	 * A CORS preflight, sent from here: the answer is the bucket's, whoever
	 * asks, so the uploader can know before its first part whether a
	 * Content-MD5 header will be let through.
	 *
	 * @since 1.0.0
	 *
	 * @param string $url     A URL the browser would PUT to.
	 * @param string $origin  The page's origin.
	 * @param string $headers Request headers the browser would send,
	 *                        comma-separated and lower-case.
	 *
	 * @return bool
	 */
	public static function preflight( string $url, string $origin, string $headers ): bool {
		$response = Transport::request(
			'OPTIONS',
			$url,
			array(
				'Origin'                         => $origin,
				'Access-Control-Request-Method'  => 'PUT',
				'Access-Control-Request-Headers' => $headers,
			),
			null,
			array(
				'limit_response_size' => self::MAX_READ,
				'timeout'             => 15,
			)
		);

		$allowed = Transport::header( $response, 'access-control-allow-origin' );
		$methods = strtoupper( Transport::header( $response, 'access-control-allow-methods' ) );

		return Transport::is_success( $response['status'] ) && in_array( $allowed, array( $origin, '*' ), true ) && str_contains( $methods, 'PUT' );
	}

	/**
	 * The CORS rules to paste into a provider's console: the bucket's whole
	 * policy with uploads added, when it could be read -- a console takes
	 * the whole policy, and pasting the one rule would drop the others --
	 * else the upload rule alone, to add beside whatever is there.
	 *
	 * @since 1.0.0
	 *
	 * @param Policy|null        $current The bucket's policy, or null when
	 *                                    the keys may not read it.
	 * @param array<int, string> $origins Origins the uploader runs on.
	 *
	 * @return string JSON, or '' when it cannot be made.
	 */
	public static function fix( ?Policy $current, array $origins ): string {
		try {
			return ( $current ?? new Policy() )->with_browser_uploads( $origins )->to_console_json();
		} catch ( \InvalidArgumentException ) {
			return '';
		}
	}

	/**
	 * The note for a bucket that will not take Content-MD5 from a browser.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function no_checksums(): string {
		return __( 'Uploads work, but the CORS rules do not allow the Content-MD5 header, so browser uploads go without a checksum per part. Add Content-MD5 (or *) to AllowedHeaders.', 'sugarcommerce' );
	}
}
