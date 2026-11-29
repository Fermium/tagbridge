<?php
/**
 * Minimal WooCommerce CRUD stand-ins for unit tests (no WordPress loaded).
 *
 * Only the getters Tagbridge reads are implemented; values come from an array.
 *
 * @package Tagbridge\Tests
 *
 * phpcs:disable Generic.Files.OneObjectStructurePerFile.MultipleFound, Squiz.Commenting, Generic.Commenting, WordPress.NamingConventions
 */

if ( ! class_exists( 'WC_Data' ) ) {
	class WC_Data {
		protected $d;
		public function __construct( array $d = array() ) {
			$this->d = $d;
		}
		public function __call( $name, $args ) {
			$key = preg_replace( '/^get_/', '', $name );
			return array_key_exists( $key, $this->d ) ? $this->d[ $key ] : null;
		}
	}
}

if ( ! class_exists( 'WC_Product' ) ) {
	class WC_Product extends WC_Data {
		public function is_type( $type ) {
			return ( $this->d['type'] ?? 'simple' ) === $type;
		}
	}
}

if ( ! class_exists( 'WC_Order_Item_Product' ) ) {
	class WC_Order_Item_Product extends WC_Data {}
}

if ( ! class_exists( 'WC_Order_Item_Shipping' ) ) {
	class WC_Order_Item_Shipping extends WC_Data {}
}

if ( ! class_exists( 'WC_Order' ) ) {
	class WC_Order extends WC_Data {}
}
