<?php
/**
 * Adding browser uploads to a bucket's CORS rules without losing any.
 *
 * @package SugarCommerce\S3
 */

declare( strict_types=1 );

namespace SugarCommerce\S3\Tests\Cors;

use PHPUnit\Framework\TestCase;
use SugarCommerce\S3\Bucket;
use SugarCommerce\S3\Cors\Policy;
use SugarCommerce\S3\Cors\Rule;
use SugarCommerce\S3\Signer;
use SugarCommerce\S3\Tests\Support\FakeHttp;
use SugarCommerce\S3\Tests\Support\FakeS3;

/**
 * Policy::with_browser_uploads() and Bucket::allow_browser_uploads().
 */
final class BrowserUploadsTest extends TestCase {

	/**
	 * The site the uploader runs on.
	 */
	private const ORIGIN = 'https://shop.example';

	/**
	 * The bucket in memory.
	 *
	 * @var FakeS3
	 */
	private FakeS3 $s3;

	/**
	 * The bucket.
	 *
	 * @var Bucket
	 */
	private Bucket $bucket;

	/**
	 * A fresh bucket with no CORS.
	 */
	protected function setUp(): void {
		wp_test_reset();

		$this->s3     = FakeS3::install( 'bucket' );
		$this->bucket = new Bucket( new Signer( 'test-access', 'test-secret', 'storage.example.com', 'auto', 1700000000 ), 'bucket' );
	}

	/**
	 * Clear the responder.
	 */
	protected function tearDown(): void {
		FakeHttp::reset();
	}

	/**
	 * An empty policy gets the upload rule, which then works.
	 */
	public function test_an_empty_policy_gets_the_upload_rule(): void {
		$policy = ( new Policy() )->with_browser_uploads( [ self::ORIGIN ] );

		$this->assertCount( 1, $policy );
		$this->assertTrue( $policy->supports_multipart_upload( self::ORIGIN )['ok'] );
		$this->assertTrue( $policy->accepts( self::ORIGIN, 'PUT', 'Content-MD5' ) );
	}

	/**
	 * Every rule already there is kept, after the upload rule.
	 */
	public function test_other_rules_are_kept_after_it(): void {
		$fonts  = new Rule( [ 'https://fonts.example' ], [ 'GET' ], [ 'Range' ], [], 600, 'Fonts' );
		$policy = ( new Policy( [ $fonts ] ) )->with_browser_uploads( [ self::ORIGIN ] );

		$this->assertCount( 2, $policy );
		$this->assertSame( 'BrowserUpload', $policy->rules[0]->id );
		$this->assertSame( $fonts, $policy->rules[1] );
	}

	/**
	 * A rule that allows PUT but hides ETag is beaten by the upload rule,
	 * put first, and kept.
	 */
	public function test_a_rule_hiding_etag_is_put_behind(): void {
		$old    = new Rule( [ self::ORIGIN ], [ 'PUT' ] );
		$policy = ( new Policy( [ $old ] ) )->with_browser_uploads( [ self::ORIGIN ] );

		$this->assertSame( [ 'ETag' ], $policy->rules[0]->expose );
		$this->assertSame( $old, $policy->rules[1] );
	}

	/**
	 * A policy that already lets every origin upload comes back unchanged.
	 */
	public function test_a_policy_that_works_is_left_alone(): void {
		$policy = Policy::for_browser_uploads( [ self::ORIGIN ] );

		$this->assertSame( $policy, $policy->with_browser_uploads( [ self::ORIGIN ] ) );
	}

	/**
	 * Only origins that cannot upload are added, and an upload rule added
	 * before is folded in rather than repeated.
	 */
	public function test_an_earlier_upload_rule_is_folded_in(): void {
		$earlier = Policy::for_browser_uploads( [ 'https://old.example' ] );
		$policy  = $earlier->with_browser_uploads( [ 'https://old.example', self::ORIGIN ] );

		$uploads = array_values( array_filter( $policy->rules, static fn( Rule $rule ): bool => 'BrowserUpload' === $rule->id ) );

		$this->assertCount( 1, $uploads );
		$this->assertSame( [ 'https://old.example', self::ORIGIN ], $uploads[0]->origins );
		$this->assertCount( 2, $policy );
	}

	/**
	 * No origin is a mistake, said out loud.
	 */
	public function test_no_origin_is_refused(): void {
		$this->expectException( \InvalidArgumentException::class );

		( new Policy() )->with_browser_uploads( [ '' ] );
	}

	/**
	 * The bucket's policy is read, added to and written back, the other
	 * rules still in it.
	 */
	public function test_the_bucket_is_added_to(): void {
		$this->bucket->set_cors( new Policy( [ new Rule( [ 'https://fonts.example' ], [ 'GET' ] ) ] ) );

		$result = $this->bucket->allow_browser_uploads( [ self::ORIGIN ] );
		$now    = $this->bucket->cors()['policy'];

		$this->assertTrue( $result['ok'] );
		$this->assertTrue( $result['changed'] );
		$this->assertTrue( $result['read'] );
		$this->assertTrue( $now->supports_multipart_upload( self::ORIGIN )['ok'] );
		$this->assertTrue( $now->allows( 'https://fonts.example', 'GET' ) );
	}

	/**
	 * A bucket that needs nothing is not written to.
	 */
	public function test_a_bucket_that_works_is_not_written(): void {
		$this->bucket->set_cors( Policy::for_browser_uploads( [ self::ORIGIN ] ) );
		$writes = count( $this->s3->requests( 'PUT', 'cors' ) );

		$result = $this->bucket->allow_browser_uploads( [ self::ORIGIN ] );

		$this->assertTrue( $result['ok'] );
		$this->assertFalse( $result['changed'] );
		$this->assertCount( $writes, $this->s3->requests( 'PUT', 'cors' ) );
	}

	/**
	 * A policy the keys may not read is never written over: the rule to add
	 * by hand comes back instead.
	 */
	public function test_a_policy_that_cannot_be_read_is_not_overwritten(): void {
		$this->s3->fail( static fn( $method, $key, $query ) => 'GET' === $method && isset( $query['cors'] ), FakeS3::error( 403, 'AccessDenied', 'Access Denied' ), 99 );

		$result = $this->bucket->allow_browser_uploads( [ self::ORIGIN ] );

		$this->assertFalse( $result['ok'] );
		$this->assertFalse( $result['read'] );
		$this->assertFalse( $result['changed'] );
		$this->assertSame( 403, $result['status'] );
		$this->assertSame( 'AccessDenied', $result['code'] );
		$this->assertTrue( $result['policy']->supports_multipart_upload( self::ORIGIN )['ok'] );
		$this->assertSame( [], $this->s3->requests( 'PUT', 'cors' ) );
	}

	/**
	 * Keys that may read the policy but not write it say so.
	 */
	public function test_a_refused_write_is_reported(): void {
		$this->s3->fail( static fn( $method, $key, $query ) => 'PUT' === $method && isset( $query['cors'] ), FakeS3::error( 403, 'AccessDenied', 'Access Denied' ) );

		$result = $this->bucket->allow_browser_uploads( [ self::ORIGIN ] );

		$this->assertFalse( $result['ok'] );
		$this->assertTrue( $result['read'] );
		$this->assertFalse( $result['changed'] );
		$this->assertSame( 'AccessDenied', $result['code'] );
		$this->assertSame( '', $this->s3->cors );
	}

	/**
	 * An object's plain address has no signature, and only a public bucket
	 * answers it with the file.
	 */
	public function test_an_unsigned_url(): void {
		$url = $this->bucket->unsigned_url( 'packs/a b.zip' );

		$this->assertSame( 'https://storage.example.com/bucket/packs/a%20b.zip', $url );
		$this->assertStringNotContainsString( 'X-Amz', $url );
	}
}
