<?php
/**
 * Browser-side page-view events.
 *
 * Some WooCommerce view events describe a page that a full-page cache
 * (LiteSpeed, WP Rocket, Cloudflare APO, ...) serves to most visitors without
 * running PHP. Captured server-side, such an event only fires when the cache is
 * rebuilt, not when a shopper visits. These events are instead printed into the
 * page as a small posthog-js capture call: the page (and the call) can be
 * cached, because the properties describe the product or list, not the visitor,
 * and posthog-js sends the event on every real view.
 *
 * @package Tagbridge\Modules\PostHog
 */

namespace Tagbridge\Modules\PostHog\Frontend;

use Tagbridge\Core\Events\Schema;
use Tagbridge\Modules\PostHog\Settings;

/**
 * Queues events during the request and prints them in the footer.
 */
final class BrowserEvents {

	/**
	 * Events queued for this page: list of [ event name, properties ].
	 *
	 * @var array<int,array{0:string,1:array<string,mixed>}>
	 */
	private static $queue = array();

	/**
	 * Whether the footer hook is registered.
	 *
	 * @var bool
	 */
	private static $hooked = false;

	/**
	 * Queue an event to be captured by posthog-js on this page, if its setting
	 * (same toggle as the server event) is enabled.
	 *
	 * @param string              $event_key  Settings/event key (Schema key).
	 * @param array<string,mixed> $properties Event properties.
	 * @return void
	 */
	public static function queue( $event_key, array $properties ) {
		if ( ! Settings::is_configured() || ! Settings::is_server_event_enabled( $event_key ) ) {
			return;
		}

		$events = Schema::all_events();
		if ( ! isset( $events[ $event_key ] ) ) {
			return;
		}

		self::add( $events[ $event_key ], $properties );
	}

	/**
	 * Queue an event by its PostHog name, without the settings check.
	 *
	 * @param string              $event      PostHog event name.
	 * @param array<string,mixed> $properties Event properties.
	 * @return void
	 */
	public static function add( $event, array $properties ) {
		self::$queue[] = array( (string) $event, $properties );

		if ( ! self::$hooked && function_exists( 'add_action' ) ) {
			add_action( 'wp_footer', array( self::class, 'print_script' ), 20 );
			self::$hooked = true;
		}
	}

	/**
	 * Print the queued capture calls.
	 *
	 * @return void
	 */
	public static function print_script() {
		$script = self::script();
		if ( '' === $script ) {
			return;
		}
		echo '<script>' . $script . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-encoded data only.
		self::$queue = array();
	}

	/**
	 * The JavaScript for the queued events, or '' when nothing is queued.
	 *
	 * The posthog-js stub (printed in the head) queues capture calls until the
	 * library loads, so calling it here is safe. If the snippet is absent the
	 * call is skipped.
	 *
	 * @return string
	 */
	public static function script() {
		if ( empty( self::$queue ) ) {
			return '';
		}

		$calls = array();
		foreach ( self::$queue as $event ) {
			$calls[] = 'p.capture(' . wp_json_encode( $event[0] ) . ',' . wp_json_encode( $event[1] ) . ');';
		}

		return '(function(){var p=window.posthog;if(!p||typeof p.capture!=="function"){return;}' . implode( '', $calls ) . '})();';
	}

	/**
	 * Drop queued events (tests).
	 *
	 * @return void
	 */
	public static function reset() {
		self::$queue  = array();
		self::$hooked = false;
	}
}
