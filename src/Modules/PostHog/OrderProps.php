<?php
/**
 * Order event properties.
 *
 * Builds the properties of the purchase events (order_placed, order_completed
 * and product_purchased) from WooCommerce CRUD objects. Kept in one place so
 * every order event carries the same revenue fields, named the way PostHog
 * revenue analytics and its ecommerce spec expect: `revenue` (major units, e.g.
 * 109.00 for £109), `currency` (ISO 4217), `coupon`, and per-line `price`,
 * `quantity`, `sku`, `product_id`, `variation_id`.
 *
 * @package Tagbridge\Modules\PostHog
 */

namespace Tagbridge\Modules\PostHog;

/**
 * Property builder for order and line-item events.
 */
final class OrderProps {

	/**
	 * Properties for an order-level event (order_placed, order_completed).
	 *
	 * `revenue` and `value` are the order total the customer paid (gross: after
	 * discounts, including shipping and tax), so a sum of `revenue` matches
	 * WooCommerce's order totals. `subtotal` is the items before discounts.
	 *
	 * @param \WC_Order $order The order.
	 * @return array<string,mixed>
	 */
	public static function order( $order ) {
		$products = array();
		foreach ( self::product_items( $order ) as $item ) {
			$line       = self::line_item( $order, $item );
			$products[] = array(
				'product_id'   => $line['product_id'],
				'variation_id' => $line['variation_id'],
				'sku'          => $line['sku'],
				'name'         => $line['name'],
				'category'     => $line['category'],
				'variant'      => $line['variant'],
				'price'        => $line['price'],
				'quantity'     => $line['quantity'],
				'revenue'      => $line['revenue'],
			);
		}

		$total = self::money( $order->get_total() );

		return array(
			'order_id'       => $order->get_id(),
			'order_number'   => (string) $order->get_order_number(),
			'revenue'        => $total,
			'value'          => $total,
			'subtotal'       => self::money( $order->get_subtotal() ),
			'shipping'       => self::money( $order->get_shipping_total() ),
			'tax'            => self::money( $order->get_total_tax() ),
			'discount'       => self::money( $order->get_discount_total() ),
			'coupon'         => self::coupon( $order ),
			'currency'       => (string) $order->get_currency(),
			'payment_method' => (string) $order->get_payment_method(),
			'created_via'    => (string) $order->get_created_via(),
			'item_count'     => (int) $order->get_item_count(),
			'products'       => $products,
		);
	}

	/**
	 * Properties for one product_purchased event (one order line).
	 *
	 * `price` is the unit price before order discounts (line subtotal divided by
	 * quantity); `revenue` is what the line contributed after discounts, before
	 * tax. Both are always numbers, never null.
	 *
	 * @param \WC_Order              $order The order.
	 * @param \WC_Order_Item_Product $item  The line item.
	 * @return array<string,mixed>
	 */
	public static function line_item( $order, $item ) {
		$product    = $item->get_product();
		$is_variant = $product instanceof \WC_Product && $product->is_type( 'variation' );
		$parent     = $is_variant && function_exists( 'wc_get_product' ) ? wc_get_product( $product->get_parent_id() ) : $product;
		$quantity   = (int) $item->get_quantity();
		$subtotal   = self::money( $item->get_subtotal() );
		$line_total = self::money( $item->get_total() );

		// Unit price before discounts. A zero-quantity line (an edited admin
		// order) has no unit price of its own, so fall back to the product price.
		if ( $quantity > 0 ) {
			$price = round( $subtotal / $quantity, 2 );
		} else {
			$price = $product instanceof \WC_Product ? self::money( $product->get_price() ) : 0.0;
		}

		return array(
			'order_id'     => $order->get_id(),
			'product_id'   => (int) $item->get_product_id(),
			'variation_id' => (int) $item->get_variation_id(),
			'sku'          => $product instanceof \WC_Product && '' !== (string) $product->get_sku() ? (string) $product->get_sku() : null,
			'name'         => (string) $item->get_name(),
			'product'      => (string) $item->get_name(),
			'category'     => ProductMeta::primary_category( $parent ),
			'variant'      => $is_variant ? self::readable_variation( $product->get_variation_attributes() ) : null,
			'price'        => $price,
			'quantity'     => $quantity,
			'subtotal'     => $subtotal,
			'discount'     => round( $subtotal - $line_total, 2 ),
			'tax'          => self::money( $item->get_total_tax() ),
			'revenue'      => $line_total,
			'line_total'   => $line_total,
			'value'        => $line_total,
			'coupon'       => self::coupon( $order ),
			'currency'     => (string) $order->get_currency(),
		);
	}

	/**
	 * Whether the order's payment is too old to be reported as a purchase now.
	 *
	 * Purchases are de-duplicated with an order flag, but orders from before the
	 * flag existed have none, so a later status change (completed, shipped) would
	 * report them as new purchases. A payment taken more than
	 * `tagbridge_purchase_max_age_days` days ago (default 7) is treated as such an
	 * old order. Orders without a payment date (marked paid by hand) are new.
	 *
	 * @param \WC_Order $order The order.
	 * @param int       $now   Current Unix time.
	 * @return bool
	 */
	public static function is_stale_payment( $order, $now ) {
		$paid = $order->get_date_paid();
		if ( ! $paid instanceof \DateTimeInterface ) {
			return false;
		}

		$days = function_exists( 'apply_filters' ) ? (int) apply_filters( 'tagbridge_purchase_max_age_days', 7 ) : 7;
		if ( $days <= 0 ) {
			return false;
		}

		return ( $now - $paid->getTimestamp() ) > $days * 86400;
	}

	/**
	 * The order's product line items.
	 *
	 * @param \WC_Order $order The order.
	 * @return \WC_Order_Item_Product[]
	 */
	public static function product_items( $order ) {
		$items = array();
		foreach ( $order->get_items() as $item ) {
			if ( $item instanceof \WC_Order_Item_Product ) {
				$items[] = $item;
			}
		}
		return $items;
	}

	/**
	 * The coupon codes used on an order, comma-separated, or null.
	 *
	 * @param \WC_Order $order The order.
	 * @return string|null
	 */
	public static function coupon( $order ) {
		$codes = $order->get_coupon_codes();
		return $codes ? implode( ',', $codes ) : null;
	}

	/**
	 * Turn a chosen-variation array (attribute_pa_size => m) into a readable
	 * string (size: m), or null when empty.
	 *
	 * @param array $variation Chosen variation attributes.
	 * @return string|null
	 */
	public static function readable_variation( $variation ) {
		if ( ! is_array( $variation ) || empty( $variation ) ) {
			return null;
		}

		$parts = array();
		foreach ( $variation as $key => $value ) {
			if ( '' === (string) $value ) {
				continue;
			}
			$key     = preg_replace( '/^attribute_(pa_)?/', '', (string) $key );
			$parts[] = $key . ': ' . $value;
		}

		return $parts ? implode( ', ', $parts ) : null;
	}

	/**
	 * A WooCommerce amount (string, float or empty) as a float rounded to 2 dp.
	 *
	 * @param mixed $amount Amount.
	 * @return float
	 */
	public static function money( $amount ) {
		return round( (float) $amount, 2 );
	}
}
