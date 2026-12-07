<?php
/**
 * What a settings form shows for each provider's keys.
 *
 * @package   SugarCommerce\S3
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\S3\Support;

use SugarCommerce\S3\Provider;

/**
 * Each provider's own words for its keys, the shape they come in, and
 * where in its dashboard they are made.
 *
 * Data, as Signing\Regions is; Provider::field() and the methods beside it
 * are the way in. A shape is shown only where the provider's own
 * documentation shows it -- a prefix it names, a length it states, or its
 * documented example -- and is cut short with an ellipsis so it is never
 * mistaken for a key. Where the documentation says nothing, the box says
 * what to paste and not what it looks like, rather than guess:
 *
 *   - Amazon S3: `AKIA` long-term keys, the 20 and 40 character examples
 *     (IAM user guide, "Manage access keys"; reference_identifiers).
 *   - Cloudflare R2: the Access Key ID is the token's id, 32 characters;
 *     the secret is the SHA-256 hex digest of the token value, 64; the
 *     account ID 32 (r2/api/tokens, the Create Token API, find-account-id).
 *   - Backblaze B2: key IDs of 25 characters starting `00`, application
 *     keys of 31 starting `K00` (b2_create_key's examples); the master key
 *     does not work with the S3 API.
 *   - Google Cloud: an HMAC access ID is 61 characters for a service
 *     account, its secret 40 in Base64 (storage/docs/authentication/hmackeys).
 *   - Akamai (Linode): the 20 and 40 character examples in its API reference.
 *   - MinIO: at least 3 and 8 characters (its own credentials code).
 *   - Tencent COS: a 36-character SecretId and 32-character SecretKey.
 *   - Alibaba OSS: an AccessKey ID starting `LTAI`.
 *
 * DigitalOcean, Wasabi and the rest document no shape, so they have none.
 *
 * @since 1.0.0
 */
final class Setup {

	/**
	 * The boxes a form may show, in order.
	 *
	 * @since 1.0.0
	 */
	public const array FIELDS = array( 'access_key', 'secret_key', 'bucket', 'account_id', 'region', 'endpoint' );

	/**
	 * One box: its label, its placeholder and a line of help.
	 *
	 * @since 1.0.0
	 *
	 * @param Provider $provider Who runs the bucket.
	 * @param string   $name     One of FIELDS.
	 *
	 * @return array{label: string, placeholder: string, help: string}
	 */
	public static function field( Provider $provider, string $name ): array {
		$own = match ( $name ) {
			'access_key' => self::access_key( $provider ),
			'secret_key' => self::secret_key( $provider ),
			'account_id' => self::account_id( $provider ),
			'region'     => self::region( $provider ),
			'endpoint'   => self::endpoint( $provider ),
			'bucket'     => array(
				'label'       => __( 'Bucket', 'sugarcommerce' ),
				'placeholder' => 'my-shop-files',
				'help'        => '',
			),
			default      => array(),
		};

		return array(
			'label'       => (string) ( $own['label'] ?? '' ),
			'placeholder' => (string) ( $own['placeholder'] ?? '' ),
			'help'        => (string) ( $own['help'] ?? '' ),
		);
	}

	/**
	 * Where in the provider's dashboard the keys are made: the page, and
	 * the way to it in a sentence.
	 *
	 * @since 1.0.0
	 *
	 * @param Provider $provider Who runs the bucket.
	 *
	 * @return array{url: string, steps: string} '' for each where there is
	 *                                           no dashboard (MinIO, Other).
	 */
	public static function console( Provider $provider ): array {
		[ $url, $steps ] = match ( $provider ) {
			Provider::Aws          => array(
				'https://console.aws.amazon.com/iam/',
				__( 'In the AWS console, open IAM, choose a user, then Security credentials › Create access key. A user allowed only this bucket is safest.', 'sugarcommerce' ),
			),
			Provider::R2           => array(
				'https://dash.cloudflare.com/?to=/:account/r2/overview', // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- A link to the owner's dashboard, not something loaded.
				__( 'In Cloudflare, open R2. Your account ID is under Account Details; beside API Tokens choose Manage, then create a token with Object Read & Write for this bucket.', 'sugarcommerce' ),
			),
			Provider::Backblaze    => array(
				'https://www.backblaze.com/docs/cloud-storage-create-and-manage-app-keys',
				__( 'In Backblaze, open Application Keys and add a new key for this bucket. The master key does not work here, and the application key is shown only once.', 'sugarcommerce' ),
			),
			Provider::DigitalOcean => array(
				'https://cloud.digitalocean.com/spaces/access_keys',
				__( 'In DigitalOcean, open Spaces Object Storage › Access Keys and create a key limited to this bucket. The secret is shown only once.', 'sugarcommerce' ),
			),
			Provider::Wasabi       => array(
				'https://console.wasabisys.com/',
				__( 'In the Wasabi console, open Access Keys and create one. The secret is shown only once.', 'sugarcommerce' ),
			),
			Provider::GoogleCloud  => array(
				'https://console.cloud.google.com/storage/settings',
				__( 'In Google Cloud, open Cloud Storage › Settings › Interoperability and create a key for a service account.', 'sugarcommerce' ),
			),
			Provider::Linode       => array(
				'https://cloud.linode.com/',
				__( 'In Akamai Cloud Manager, open Object Storage › Access Keys and create a key for this bucket’s region. The secret is shown only once.', 'sugarcommerce' ),
			),
			Provider::Vultr        => array(
				'https://docs.vultr.com/products/storage/object-storage/management/manage-credentials',
				__( 'In Vultr, open your Object Storage subscription; the keys are under S3 Credentials.', 'sugarcommerce' ),
			),
			Provider::Hetzner      => array(
				'https://docs.hetzner.com/storage/object-storage/getting-started/generating-s3-keys/',
				__( 'In the Hetzner Console, open your project › Security › S3 Credentials and generate a key.', 'sugarcommerce' ),
			),
			Provider::Storj        => array(
				'https://storj.dev/dcs/api/s3/s3-compatible-gateway',
				__( 'In Storj, create an access grant, then generate S3 credentials for it.', 'sugarcommerce' ),
			),
			Provider::Filebase     => array(
				'https://console.filebase.com/keys',
				__( 'In the Filebase console, open Access Keys.', 'sugarcommerce' ),
			),
			Provider::IBMCloud     => array(
				'https://cloud.ibm.com/docs/cloud-object-storage?topic=cloud-object-storage-uhc-hmac-credentials-main',
				__( 'In IBM Cloud, create a Service Credential with “Include HMAC Credential” turned on; the keys are its access_key_id and secret_access_key.', 'sugarcommerce' ),
			),
			Provider::AlibabaOSS   => array(
				'https://ram.console.alibabacloud.com/',
				__( 'In the RAM console, open Users, choose a user, then Credential › Create AccessKey.', 'sugarcommerce' ),
			),
			Provider::TencentCOS   => array(
				'https://console.tencentcloud.com/cam/capi',
				__( 'In Tencent Cloud, open CAM › API Keys and create a key.', 'sugarcommerce' ),
			),
			Provider::MinIO, Provider::Other => array( '', '' ),
			default                => array(
				'',
				sprintf(
					/* translators: %s: a storage provider, such as Scaleway Object Storage. */
					__( 'Make an access key in your %s dashboard.', 'sugarcommerce' ),
					$provider->label()
				),
			),
		};

		return array(
			'url'   => $url,
			'steps' => $steps,
		);
	}

	/**
	 * Where the bucket's CORS rules are pasted, in a sentence, for a
	 * provider whose console takes the JSON Cors\Policy::to_console_json()
	 * writes; '' for the rest, which take them over the S3 API.
	 *
	 * @since 1.0.0
	 *
	 * @param Provider $provider Who runs the bucket.
	 *
	 * @return string
	 */
	public static function cors( Provider $provider ): string {
		return match ( $provider ) {
			Provider::Aws => __( 'In the S3 console, open the bucket, then Permissions › Cross-origin resource sharing (CORS) › Edit, and paste:', 'sugarcommerce' ),
			Provider::R2  => __( 'In Cloudflare, open R2 › the bucket › Settings › CORS Policy › Edit, and paste:', 'sugarcommerce' ),
			default       => '',
		};
	}

	/**
	 * The access key's box.
	 *
	 * @param Provider $provider Who runs the bucket.
	 *
	 * @return array<string, string>
	 * @since 1.0.0
	 */
	private static function access_key( Provider $provider ): array {
		return match ( $provider ) {
			Provider::Aws         => array(
				'label'       => __( 'Access key ID', 'sugarcommerce' ),
				'placeholder' => self::shape( 'AKIA', 20 ),
			),
			Provider::R2          => array(
				'label'       => __( 'Access Key ID', 'sugarcommerce' ),
				'placeholder' => self::shape( 'ed1757', 32 ),
			),
			Provider::Backblaze   => array(
				'label'       => __( 'Key ID', 'sugarcommerce' ),
				'placeholder' => self::shape( '005a1b2c3', 25 ),
			),
			Provider::GoogleCloud => array(
				'label'       => __( 'Access ID', 'sugarcommerce' ),
				'placeholder' => self::shape( 'GOOG', 61 ),
				'help'        => __( 'An HMAC key’s access ID: 61 characters for a service account’s.', 'sugarcommerce' ),
			),
			Provider::Linode      => array(
				'label'       => __( 'Access key', 'sugarcommerce' ),
				'placeholder' => self::shape( 'ITF2Z8', 20 ),
			),
			Provider::MinIO       => array(
				'label'       => __( 'Access key', 'sugarcommerce' ),
				'placeholder' => __( 'At least 3 characters', 'sugarcommerce' ),
			),
			Provider::AlibabaOSS  => array(
				'label'       => __( 'AccessKey ID', 'sugarcommerce' ),
				'placeholder' => 'LTAI…',
			),
			Provider::TencentCOS  => array(
				'label'       => __( 'SecretId', 'sugarcommerce' ),
				'placeholder' => self::shape( '', 36 ),
			),
			default               => array(
				'label' => __( 'Access key', 'sugarcommerce' ),
			),
		};
	}

	/**
	 * The secret's box.
	 *
	 * @param Provider $provider Who runs the bucket.
	 *
	 * @return array<string, string>
	 * @since 1.0.0
	 */
	private static function secret_key( Provider $provider ): array {
		return match ( $provider ) {
			Provider::Aws         => array(
				'label'       => __( 'Secret access key', 'sugarcommerce' ),
				'placeholder' => self::shape( 'wJalr', 40 ),
			),
			Provider::R2          => array(
				'label'       => __( 'Secret Access Key', 'sugarcommerce' ),
				'placeholder' => self::shape( '', 64 ),
				'help'        => __( 'Shown once, when the token is created.', 'sugarcommerce' ),
			),
			Provider::Backblaze   => array(
				'label'       => __( 'Application key', 'sugarcommerce' ),
				'placeholder' => self::shape( 'K005', 31 ),
				'help'        => __( 'Shown once, when the key is created.', 'sugarcommerce' ),
			),
			Provider::GoogleCloud => array(
				'label'       => __( 'Secret', 'sugarcommerce' ),
				'placeholder' => self::shape( 'bGoa+V', 40 ),
			),
			Provider::Linode      => array(
				'label'       => __( 'Secret key', 'sugarcommerce' ),
				'placeholder' => self::shape( 'dlRdj7', 40 ),
			),
			Provider::MinIO       => array(
				'label'       => __( 'Secret key', 'sugarcommerce' ),
				'placeholder' => __( 'At least 8 characters', 'sugarcommerce' ),
			),
			Provider::AlibabaOSS  => array(
				'label' => __( 'AccessKey secret', 'sugarcommerce' ),
			),
			Provider::TencentCOS  => array(
				'label'       => __( 'SecretKey', 'sugarcommerce' ),
				'placeholder' => self::shape( '', 32 ),
			),
			default               => array(
				'label' => __( 'Secret key', 'sugarcommerce' ),
			),
		};
	}

	/**
	 * The account ID's box: Cloudflare R2 alone has one.
	 *
	 * @param Provider $provider Who runs the bucket.
	 *
	 * @return array<string, string>
	 * @since 1.0.0
	 */
	private static function account_id( Provider $provider ): array {
		return $provider->needs_account_id()
			? array(
				'label'       => __( 'Account ID', 'sugarcommerce' ),
				'placeholder' => self::shape( '3f4b7e', 32 ),
				'help'        => __( 'On the R2 overview page of your Cloudflare dashboard, under Account Details.', 'sugarcommerce' ),
			)
			: array();
	}

	/**
	 * The region's box, where the provider has regions.
	 *
	 * @param Provider $provider Who runs the bucket.
	 *
	 * @return array<string, string>
	 * @since 1.0.0
	 */
	private static function region( Provider $provider ): array {
		if ( ! $provider->has_regions() && ! $provider->needs_endpoint() ) {
			return array();
		}

		return match ( $provider ) {
			Provider::Aws          => array(
				'label'       => __( 'Region', 'sugarcommerce' ),
				'placeholder' => 'eu-west-2',
				'help'        => __( 'Shown beside the bucket in the S3 console, such as eu-west-2.', 'sugarcommerce' ),
			),
			Provider::Backblaze    => array(
				'label'       => __( 'Region', 'sugarcommerce' ),
				'placeholder' => 'us-west-004',
				'help'        => __( 'From the bucket’s Endpoint on the Buckets page: s3.us-west-004.backblazeb2.com is us-west-004.', 'sugarcommerce' ),
			),
			Provider::DigitalOcean => array(
				'label'       => __( 'Region', 'sugarcommerce' ),
				'placeholder' => 'ams3',
				'help'        => __( 'The datacenter the Space is in, such as ams3 or nyc3.', 'sugarcommerce' ),
			),
			Provider::MinIO, Provider::Other => array(
				'label'       => __( 'Region', 'sugarcommerce' ),
				'placeholder' => 'us-east-1',
				'help'        => __( 'Whatever the service is set up with; us-east-1 when it was never set.', 'sugarcommerce' ),
			),
			default                => array(
				'label'       => __( 'Region', 'sugarcommerce' ),
				'placeholder' => $provider->default_region(),
			),
		};
	}

	/**
	 * The endpoint's box, for a service with no address of its own.
	 *
	 * @param Provider $provider Who runs the bucket.
	 *
	 * @return array<string, string>
	 * @since 1.0.0
	 */
	private static function endpoint( Provider $provider ): array {
		return match ( $provider ) {
			Provider::MinIO => array(
				'label'       => __( 'Endpoint', 'sugarcommerce' ),
				'placeholder' => 'minio.example.com:9000',
				'help'        => __( 'The address of your MinIO server, with its port.', 'sugarcommerce' ),
			),
			Provider::Other => array(
				'label'       => __( 'Endpoint', 'sugarcommerce' ),
				'placeholder' => 's3.example.com',
				'help'        => __( 'The S3 address your provider gives, without the bucket.', 'sugarcommerce' ),
			),
			default         => array(),
		};
	}

	/**
	 * A key's shape, cut short: how it starts, and how long it is.
	 *
	 * @param string $start  Its first characters, from the documentation.
	 * @param int    $length How many characters it has.
	 *
	 * @return string Such as "AKIA… (20 characters)"; with no start, "64
	 *                characters".
	 * @since 1.0.0
	 */
	private static function shape( string $start, int $length ): string {
		if ( '' === $start ) {
			/* translators: %d: how many characters a key has. */
			return sprintf( __( '%d characters', 'sugarcommerce' ), $length );
		}

		return sprintf(
			/* translators: 1: how a key starts, such as AKIA, 2: how many characters it has. */
			__( '%1$s… (%2$d characters)', 'sugarcommerce' ),
			$start,
			$length
		);
	}
}
