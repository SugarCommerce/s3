<?php
/**
 * Each provider's words for its keys, their shapes, and where they are made.
 *
 * @package SugarCommerce\S3
 */

declare( strict_types=1 );

namespace SugarCommerce\S3\Tests\Providers;

use PHPUnit\Framework\TestCase;
use SugarCommerce\S3\Provider;

/**
 * Provider::field(), fields(), console() and cors_console().
 */
final class ProviderSetupTest extends TestCase {

	/**
	 * Amazon's keys in Amazon's words and shapes.
	 */
	public function test_amazon(): void {
		$fields = Provider::Aws->fields();

		$this->assertSame( [ 'access_key', 'secret_key', 'bucket', 'region' ], array_keys( $fields ) );
		$this->assertSame( 'Access key ID', $fields['access_key']['label'] );
		$this->assertSame( 'AKIA… (20 characters)', $fields['access_key']['placeholder'] );
		$this->assertSame( 'Secret access key', $fields['secret_key']['label'] );
		$this->assertStringEndsWith( '(40 characters)', $fields['secret_key']['placeholder'] );
		$this->assertSame( 'eu-west-2', $fields['region']['placeholder'] );
		$this->assertStringStartsWith( 'https://console.aws.amazon.com/', Provider::Aws->console()['url'] );
		$this->assertStringContainsString( 'Permissions', Provider::Aws->cors_console() );
	}

	/**
	 * Cloudflare's: an account ID, no region, and where the ID is shown.
	 */
	public function test_cloudflare_r2(): void {
		$fields = Provider::R2->fields();

		$this->assertSame( [ 'access_key', 'secret_key', 'bucket', 'account_id' ], array_keys( $fields ) );
		$this->assertStringEndsWith( '(32 characters)', $fields['access_key']['placeholder'] );
		$this->assertSame( '64 characters', $fields['secret_key']['placeholder'] );
		$this->assertStringEndsWith( '(32 characters)', $fields['account_id']['placeholder'] );
		$this->assertStringContainsString( 'Account Details', $fields['account_id']['help'] );
		$this->assertStringStartsWith( 'https://dash.cloudflare.com/', Provider::R2->console()['url'] );
		$this->assertStringContainsString( 'CORS Policy', Provider::R2->cors_console() );
	}

	/**
	 * Backblaze's key ID and application key, and its region from the
	 * bucket's endpoint.
	 */
	public function test_backblaze(): void {
		$fields = Provider::Backblaze->fields();

		$this->assertSame( 'Key ID', $fields['access_key']['label'] );
		$this->assertSame( '005a1b2c3… (25 characters)', $fields['access_key']['placeholder'] );
		$this->assertSame( 'Application key', $fields['secret_key']['label'] );
		$this->assertSame( 'K005… (31 characters)', $fields['secret_key']['placeholder'] );
		$this->assertSame( 'us-west-004', $fields['region']['placeholder'] );
		$this->assertStringContainsString( 's3.us-west-004.backblazeb2.com', $fields['region']['help'] );
		$this->assertStringContainsString( 'master key', Provider::Backblaze->console()['steps'] );
		$this->assertSame( '', Provider::Backblaze->cors_console() );
	}

	/**
	 * A provider that documents no shape gets none: a label and a region,
	 * not a guess.
	 */
	public function test_no_shape_where_none_is_documented(): void {
		foreach ( [ Provider::DigitalOcean, Provider::Wasabi ] as $provider ) {
			$this->assertSame( '', $provider->field( 'access_key' )['placeholder'], $provider->value );
			$this->assertSame( '', $provider->field( 'secret_key' )['placeholder'], $provider->value );
			$this->assertNotSame( '', $provider->console()['url'], $provider->value );
		}

		$this->assertSame( 'ams3', Provider::DigitalOcean->field( 'region' )['placeholder'] );
	}

	/**
	 * A self-hosted service has an endpoint box and no dashboard.
	 */
	public function test_self_hosted(): void {
		$fields = Provider::MinIO->fields();

		$this->assertSame( [ 'access_key', 'secret_key', 'bucket', 'region', 'endpoint' ], array_keys( $fields ) );
		$this->assertSame( 'minio.example.com:9000', $fields['endpoint']['placeholder'] );
		$this->assertSame( [
			'url' => '',
			'steps' => '',
		], Provider::MinIO->console() );
		$this->assertSame( 's3.example.com', Provider::Other->field( 'endpoint' )['placeholder'] );
	}

	/**
	 * Every provider has a label for each box it uses and none for a box it
	 * does not; every dashboard is https; no placeholder could be a whole key.
	 */
	public function test_every_provider(): void {
		foreach ( Provider::cases() as $provider ) {
			$fields = $provider->fields();

			$this->assertArrayHasKey( 'access_key', $fields, $provider->value );
			$this->assertArrayHasKey( 'secret_key', $fields, $provider->value );
			$this->assertSame( $provider->needs_account_id(), isset( $fields['account_id'] ), $provider->value );
			$this->assertSame( $provider->needs_endpoint(), isset( $fields['endpoint'] ), $provider->value );
			$this->assertSame( $provider->has_regions() || $provider->needs_endpoint(), isset( $fields['region'] ), $provider->value );
			$this->assertSame( [
				'label' => '',
				'placeholder' => '',
				'help' => '',
			], $provider->field( 'nothing' ) );

			$url = $provider->console()['url'];

			$this->assertTrue( '' === $url || str_starts_with( $url, 'https://' ), $provider->value );

			foreach ( [ 'access_key', 'secret_key' ] as $key ) {
				$this->assertLessThan( 24, strlen( str_replace( ' characters)', '', $fields[ $key ]['placeholder'] ) ), $provider->value . ' ' . $key );
			}
		}
	}
}
