<?php

if (!defined('ABSPATH')) exit;

// Add Stripe fee checkbox to checkout
add_action('woocommerce_review_order_before_payment', 'add_stripe_fee_checkbox');
function add_stripe_fee_checkbox() {
    $stripe_fee_percentage = 0.029; // 2.9%
    $cart_total = WC()->cart->get_cart_contents_total();
    $fee_amount = $cart_total * $stripe_fee_percentage;
	$cart = WC()->cart->get_cart();
	$product = reset($cart);
	$product_id = $product['product_id'];
	$collect_fees = get_post_meta($product_id,'collect_fees',true) == "yes";
	if(!$collect_fees){
		return;
	}
	$default_checked = get_post_meta($product_id,'default_fees_checked',true) == "yes";

    // default to checked
    $checked = $default_checked ? '1' : '0';
//     if ($checked) {
	?>
	<style>
		.optional{
		display: none;
	}
		</style>
<?php
        woocommerce_form_field('pay_stripe_fee', array(
            'type' => 'checkbox',
            'class' => array('form-row-wide'),
            'label' => 'I want to cover the processing fees.',
        ),$checked);
	
//     }
}

// Add Stripe fee to cart total if checkbox is checked
add_action('woocommerce_cart_calculate_fees', 'add_stripe_fee_to_cart');
add_action('woocommerce_checkout_calculate_fees', 'add_stripe_fee_to_cart');
function add_stripe_fee_to_cart() {
    // For checkout, check POST data
    if (is_checkout()) {
        if (!isset($_POST['pay_stripe_fee']) || $_POST['pay_stripe_fee'] !== '1') {
            return;
        }
    } 
    // For cart, check if any product has an author that charges fees
    $vendor_id = 0;
	foreach (WC()->cart->get_cart() as $cart_item) {
		$product = wc_get_product($cart_item['product_id']);
		$vendor_id = get_post_field('post_author', $product->get_id());
		break;
		
	}
    $vendor_stripe_commission = get_user_meta($vendor_id,'stripe_connect_custom_commission',3);
	if($vendor_stripe_commission == 0){
		$vendor_stripe_commission = 2.9;
	}
	if($vendor_stripe_commission != 0){
		if(!$vendor_stripe_commission or $vendor_stripe_commission == ''){
			$vendor_stripe_commission = 5.9;
		}
	}
	$vendor_stripe_commission = $vendor_stripe_commission / 100;
	
    $cart_total = WC()->cart->get_cart_contents_total();
	$cart_total = $cart_total * 100;
    $fee_amount = round($cart_total * $vendor_stripe_commission + 30);

    WC()->cart->add_fee('Stripe Processing Fee', $fee_amount/100, true);
} 