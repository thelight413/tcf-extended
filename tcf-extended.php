<?php
/*
Plugin Name: TCF Extended
Description: Extended functionality for TCF.
Version: 1.0
Author: TCF
*/

if (!defined('ABSPATH')) exit;

require_once __DIR__ . '/vendor/autoload.php';

include 'block-prepaids.php';
include 'stripe-fees.php';
include 'stripe-installments.php';
include 'buy-now.php';
include 'quantity-confirmation.php';
include 'sticky-add-to-cart.php';
include 'donations.php';
include 'teams.php';

//Hide coupon

function hide_coupon_field_on_cart( $enabled ) {
    if ( ! WC()->cart ) return $enabled; // fallback

    foreach ( WC()->cart->get_cart() as $cart_item ) {
        $product_id = $cart_item['product_id'];
        $hide = get_post_meta( $product_id, 'hide_coupons', true );
        if ( $hide === 'yes' ) {
            return false; // Disable coupons if any product requires it
        }
    }

    return $enabled; // Otherwise keep default behavior
}
add_filter( 'woocommerce_coupons_enabled', 'hide_coupon_field_on_cart' );

// Add checkbox to checkout
// add_action('woocommerce_review_order_before_payment','add_quantity_approval');
// function add_quantity_approval(){
//     $cart_count = WC()->cart->get_cart_contents_count();
//     if($cart_count > 1){
//         woocommerce_form_field('quantity_approval', array(
//             'type'     => 'checkbox',
//             'class'    => array('form-row-wide'),
//             'required' => true,
//             'label'    => "I understand that I'm ordering ".$cart_count." tickets.",
//         ), WC()->checkout->get_value('quantity_approval'));
//     }
// }

// Validate checkbox
add_action('woocommerce_checkout_process', 'validate_quantity_approval');
function validate_quantity_approval() {
    $cart_count = WC()->cart->get_cart_contents_count();
    if($cart_count > 1 && empty($_POST['quantity_approval'])){
        wc_add_notice(__('Please confirm that you understand the quantity of tickets.'), 'error');
    }
}

// Save checkbox value into order meta (optional)
add_action('woocommerce_checkout_update_order_meta', 'save_quantity_approval');
function save_quantity_approval($order_id) {
    if (isset($_POST['quantity_approval'])) {
        update_post_meta($order_id, 'quantity_approval', 'yes');
    }
	 if (isset($_POST['custom_question'])) {
        update_post_meta($order_id, 'custom_question', $_POST['custom_question']);
    }
}
add_action('woocommerce_after_checkout_billing_form','add_custom_question',10);
function add_custom_question(){
 	if ( ! WC()->cart ) return $enabled; // fallback
	$product_id = null;
    foreach ( WC()->cart->get_cart() as $cart_item ) {
        $product_id = $cart_item['product_id'];
		break;
       
    }
	if($product_id == 4447){
		woocommerce_form_field('custom_question', array(
            'type'     => 'text',
            'class'    => array('form-row-wide'),
            'required' => false,
            'label'    => "Please write the first and last name of who sold you the ticket:",
        ), "");
	}
}
add_action( 'template_redirect', 'skip_cart_redirect' );
function skip_cart_redirect(){
    // Redirect to checkout (when cart is not empty)
    if ( ! WC()->cart->is_empty() && is_cart() ) {
        wp_safe_redirect( wc_get_checkout_url() ); 
        exit();
    }
}