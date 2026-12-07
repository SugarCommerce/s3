<?php
declare( strict_types=1 );

namespace SugarCommerce\S3\Tests\Signing;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use SugarCommerce\S3\Signing\Endpoint;

/**
 * Object key encoding.
 *
 * Encoding is shared by the request URL and the SigV4 canonical URI, so a
 * change here silently breaks every signature.
 */
final class RequestKeyTest extends TestCase {

	public function test_encodes_spaces_as_percent_twenty(): void {
		$this->assertSame( 'folder/my%20file.zip', Endpoint::request_key( 'folder/my file.zip' ) );
	}

	public function test_preserves_path_separators(): void {
		$this->assertSame( 'a/b/c/d.txt', Endpoint::request_key( 'a/b/c/d.txt' ) );
	}

	public function test_strips_leading_slash(): void {
		$this->assertSame( 'a/b.txt', Endpoint::request_key( '/a/b.txt' ) );
	}

	public function test_empty_key_returns_empty(): void {
		$this->assertSame( '', Endpoint::request_key( '' ) );
	}

	/**
	 * Dots are legal anywhere in an S3 key. A substring test for '..' rejected
	 * real filenames, so only whole segments count as traversal.
	 */
	public function test_allows_dots_inside_a_segment(): void {
		$this->assertSame( 'mixes/v1..2.wav', Endpoint::request_key( 'mixes/v1..2.wav' ) );
		$this->assertSame( 'report..final.pdf', Endpoint::request_key( 'report..final.pdf' ) );
	}

	public function test_rejects_traversal_segment(): void {
		$this->expectException( InvalidArgumentException::class );
		Endpoint::request_key( 'a/../../etc/passwd' );
	}

	public function test_rejects_single_dot_segment(): void {
		$this->expectException( InvalidArgumentException::class );
		Endpoint::request_key( './x' );
	}

	public function test_rejects_nul_byte(): void {
		$this->expectException( InvalidArgumentException::class );
		Endpoint::request_key( "a\0b.txt" );
	}

	public function test_encodes_unicode(): void {
		$this->assertSame(
			'Kits/D%C3%A9j%C3%A0%20vu.zip',
			Endpoint::request_key( 'Kits/Déjà vu.zip' )
		);
	}
}
