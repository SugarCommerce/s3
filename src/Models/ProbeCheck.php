<?php
/**
 * One thing the connection test tries.
 *
 * @package   SugarCommerce\S3
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\S3\Models;

/**
 * Enum Check
 *
 * The steps of Probe::run(), in the order they run. Each is something a
 * plugin storing files in the bucket will later do for real.
 *
 * @since 1.0.0
 */
enum ProbeCheck: string {

	/** The endpoint answers, the keys are accepted and the bucket is listed. */
	case Reach = 'reach';

	/** The keys may write. */
	case Write = 'write';

	/** And read back what they wrote, by presigned URL, unchanged. */
	case Read = 'read';

	/** And nobody without a signed link can: the bucket is not public. */
	case Guarded = 'private';

	/** And delete it, which cleaning up a refused upload needs. */
	case Delete = 'delete';

	/** And start, list and abort a multipart upload: a file over 5 GB. */
	case Multipart = 'multipart';

	/** A browser on the uploader's page may upload straight to it. */
	case Cors = 'cors';

	/**
	 * The step as a verb with its preposition, for "may not write to".
	 *
	 * @since 1.0.0
	 *
	 * @return string Translated. '' for the CORS and privacy checks, which
	 *                are not something the keys are asked to do.
	 */
	public function verb(): string {
		return match ( $this ) {
			self::Reach     => __( 'list', 'sugarcommerce' ),
			self::Write     => __( 'write to', 'sugarcommerce' ),
			self::Read      => __( 'read from', 'sugarcommerce' ),
			self::Guarded   => '',
			self::Delete    => __( 'delete from', 'sugarcommerce' ),
			self::Multipart => __( 'upload large files to', 'sugarcommerce' ),
			self::Cors      => '',
		};
	}

	/**
	 * A short name for the step, for a checklist.
	 *
	 * @since 1.0.0
	 *
	 * @return string Translated.
	 */
	public function label(): string {
		return match ( $this ) {
			self::Reach     => __( 'Connect and list', 'sugarcommerce' ),
			self::Write     => __( 'Write a test file', 'sugarcommerce' ),
			self::Read      => __( 'Download it by a signed link', 'sugarcommerce' ),
			self::Guarded   => __( 'Private without a link', 'sugarcommerce' ),
			self::Delete    => __( 'Delete it', 'sugarcommerce' ),
			self::Multipart => __( 'Large-file uploads', 'sugarcommerce' ),
			self::Cors      => __( 'Uploads from this site', 'sugarcommerce' ),
		};
	}

	/**
	 * What a pass of the step found, in a sentence for a checklist.
	 *
	 * @since 1.0.0
	 *
	 * @return string Translated.
	 */
	public function passed(): string {
		return match ( $this ) {
			self::Reach     => __( 'The keys were accepted and the bucket answered.', 'sugarcommerce' ),
			self::Write     => __( 'A small test file was saved.', 'sugarcommerce' ),
			self::Read      => __( 'A signed download link fetched it, unchanged.', 'sugarcommerce' ),
			self::Guarded   => __( 'Nobody can download it without a signed link.', 'sugarcommerce' ),
			self::Delete    => __( 'The test file was removed again.', 'sugarcommerce' ),
			self::Multipart => __( 'A large-file upload could be started and cancelled.', 'sugarcommerce' ),
			self::Cors      => __( 'A browser on this site may upload straight to the bucket.', 'sugarcommerce' ),
		};
	}
}
