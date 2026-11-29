<?php
/**
 * Tests for the browser-side (cache-safe) view events.
 *
 * @package Tagbridge\Tests
 *
 * phpcs:disable WordPress.PHP.DiscouragedPHPFunctions.system_calls_shell_exec, WordPress.WP.AlternativeFunctions.json_encode_json_encode
 */

namespace Tagbridge\Tests\Unit\Frontend;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Tagbridge\Modules\PostHog\Frontend\BrowserEvents;

final class BrowserEventsTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		BrowserEvents::reset();
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
		Functions\when( 'add_action' )->justReturn( true );
	}

	protected function tearDown(): void {
		BrowserEvents::reset();
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_queued_event_prints_a_capture_call(): void {
		BrowserEvents::add(
			'product_viewed',
			array(
				'product_id' => 1981,
				'name'       => '</script><b>x',
			)
		);
		$js = BrowserEvents::script();

		$this->assertStringContainsString( 'p.capture("product_viewed",', $js );
		$this->assertStringNotContainsString( '</script>', $js, 'Product names cannot break out of the script tag.' );

		$node = trim( (string) shell_exec( 'command -v node 2>/dev/null' ) );
		if ( '' === $node ) {
			return;
		}
		$harness = 'var calls=[];var window={posthog:{capture:function(e,p){calls.push([e,p]);}}};' . $js . 'process.stdout.write(JSON.stringify(calls));';
		$out     = shell_exec( escapeshellarg( $node ) . ' -e ' . escapeshellarg( $harness ) );
		$calls   = json_decode( (string) $out, true );
		$this->assertSame(
			array(
				array(
					'product_viewed',
					array(
						'product_id' => 1981,
						'name'       => '</script><b>x',
					),
				),
			),
			$calls
		);
	}

	public function test_nothing_queued_prints_nothing(): void {
		$this->assertSame( '', BrowserEvents::script() );
	}

	public function test_script_is_a_no_op_without_posthog(): void {
		BrowserEvents::add( 'product_list_viewed', array( 'list_type' => 'shop' ) );
		$js = BrowserEvents::script();

		$node = trim( (string) shell_exec( 'command -v node 2>/dev/null' ) );
		if ( '' === $node ) {
			$this->markTestSkipped( 'Node is not available.' );
		}
		$out = shell_exec( escapeshellarg( $node ) . ' -e ' . escapeshellarg( 'var window={};' . $js . 'process.stdout.write("ok");' ) . ' 2>&1' );
		$this->assertSame( 'ok', $out );
	}
}
