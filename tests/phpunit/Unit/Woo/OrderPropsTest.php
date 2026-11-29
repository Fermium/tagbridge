<?php
/**
 * Tests for the order / line-item revenue properties.
 *
 * @package Tagbridge\Tests
 */

namespace Tagbridge\Tests\Unit\Woo;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Tagbridge\Modules\PostHog\OrderProps;

require_once dirname( __DIR__, 2 ) . '/Stubs/WooCommerce.php';

final class OrderPropsTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'wp_get_post_terms' )->justReturn( array( 'Chinese Slicers' ) );
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\when( 'wc_get_product' )->alias(
			static function ( $id ) {
				return new \WC_Product(
					array(
						'id'    => $id,
						'sku'   => 'PARENT',
						'price' => '119',
					)
				);
			}
		);
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * A £109 order: slicer variant x1 at £119 with a £10 coupon, plus a free
	 * shipping line, £0 shipping, VAT included in the line totals.
	 *
	 * @param array<string,mixed> $overrides Order fields to replace.
	 * @return \WC_Order
	 */
	private function order( array $overrides = array() ) {
		$variant = new \WC_Product(
			array(
				'id'                   => 1982,
				'type'                 => 'variation',
				'parent_id'            => 1981,
				'sku'                  => 'CCK-1303',
				'price'                => '119',
				'variation_attributes' => array( 'attribute_pa_handle' => 'wood' ),
			)
		);

		$items = array(
			new \WC_Order_Item_Product(
				array(
					'product'      => $variant,
					'product_id'   => 1981,
					'variation_id' => 1982,
					'name'         => 'CCK Slicer - Wood',
					'quantity'     => 1,
					'subtotal'     => '119.00',
					'total'        => '109.00',
					'total_tax'    => '0',
				)
			),
			new \WC_Order_Item_Shipping( array( 'name' => 'Royal Mail' ) ),
		);

		return new \WC_Order(
			$overrides + array(
				'id'             => 2570,
				'order_number'   => '2570',
				'total'          => '109.00',
				'subtotal'       => 119.0,
				'shipping_total' => '0',
				'total_tax'      => '0',
				'discount_total' => '10',
				'coupon_codes'   => array( 'save10' ),
				'currency'       => 'GBP',
				'payment_method' => 'stripe_klarna',
				'created_via'    => 'checkout',
				'item_count'     => 1,
				'items'          => $items,
			)
		);
	}

	public function test_order_carries_revenue_and_breakdown(): void {
		$props = OrderProps::order( $this->order() );

		$this->assertSame( 109.0, $props['revenue'] );
		$this->assertSame( 109.0, $props['value'] );
		$this->assertSame( 'GBP', $props['currency'] );
		$this->assertSame( 119.0, $props['subtotal'] );
		$this->assertSame( 10.0, $props['discount'] );
		$this->assertSame( 0.0, $props['shipping'] );
		$this->assertSame( 0.0, $props['tax'] );
		$this->assertSame( 'save10', $props['coupon'] );
		$this->assertSame( 'stripe_klarna', $props['payment_method'] );
		$this->assertCount( 1, $props['products'], 'Shipping lines are not products.' );
		$this->assertSame( 'CCK-1303', $props['products'][0]['sku'] );
		$this->assertSame( 109.0, $props['products'][0]['revenue'] );
	}

	public function test_revenue_is_a_number_even_when_woo_returns_empty_strings(): void {
		$props = OrderProps::order(
			$this->order(
				array(
					'total'          => '',
					'shipping_total' => '',
					'discount_total' => '',
					'coupon_codes'   => array(),
					'currency'       => 'GBP',
				)
			)
		);

		$this->assertSame( 0.0, $props['revenue'] );
		$this->assertNull( $props['coupon'] );
	}

	public function test_line_item_has_price_quantity_revenue_and_ids(): void {
		$order = $this->order();
		$item  = OrderProps::product_items( $order )[0];
		$line  = OrderProps::line_item( $order, $item );

		$this->assertSame( 1981, $line['product_id'] );
		$this->assertSame( 1982, $line['variation_id'] );
		$this->assertSame( 'CCK-1303', $line['sku'] );
		$this->assertSame( 119.0, $line['price'] );
		$this->assertSame( 1, $line['quantity'] );
		$this->assertSame( 109.0, $line['revenue'] );
		$this->assertSame( 10.0, $line['discount'] );
		$this->assertSame( 'GBP', $line['currency'] );
		$this->assertSame( 'handle: wood', $line['variant'] );
		$this->assertSame( 'Chinese Slicers', $line['category'] );
	}

	public function test_line_price_never_null(): void {
		$order = $this->order();

		// Zero quantity: price falls back to the product price.
		$zero = new \WC_Order_Item_Product(
			array(
				'product'    => new \WC_Product(
					array(
						'id'    => 5,
						'sku'   => '',
						'price' => '25',
					)
				),
				'product_id' => 5,
				'quantity'   => 0,
				'subtotal'   => '0',
				'total'      => '0',
			)
		);
		$line = OrderProps::line_item( $order, $zero );
		$this->assertSame( 25.0, $line['price'] );
		$this->assertNull( $line['sku'], 'Empty SKU is null, not an empty string.' );

		// Product deleted since the order: still numeric.
		$gone = new \WC_Order_Item_Product(
			array(
				'product_id' => 9,
				'quantity'   => 2,
				'subtotal'   => '50',
				'total'      => '45',
			)
		);
		$line = OrderProps::line_item( $order, $gone );
		$this->assertSame( 25.0, $line['price'] );
		$this->assertSame( 45.0, $line['revenue'] );
		$this->assertSame( 0, $line['variation_id'] );
	}

	public function test_stale_payment(): void {
		Functions\when( 'apply_filters' )->returnArg( 2 );
		$now = strtotime( '2026-11-27 09:33:42 UTC' );

		$old = $this->order( array( 'date_paid' => new \DateTimeImmutable( '2026-06-08 11:31:57 UTC' ) ) );
		$this->assertTrue( OrderProps::is_stale_payment( $old, $now ), 'A June payment re-statused in November is not a purchase.' );

		$fresh = $this->order( array( 'date_paid' => new \DateTimeImmutable( '2026-11-27 09:30:00 UTC' ) ) );
		$this->assertFalse( OrderProps::is_stale_payment( $fresh, $now ) );

		$unpaid = $this->order( array( 'date_paid' => null ) );
		$this->assertFalse( OrderProps::is_stale_payment( $unpaid, $now ), 'No payment date: a manual order, treat as new.' );
	}
}
