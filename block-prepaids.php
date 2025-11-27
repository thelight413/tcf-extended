<?php

if (!defined('ABSPATH')) exit;



// Block prepaid cards for opted-in authors
add_filter('wc_stripe_allow_prepaid_card', function($allow) {
    
    if (!$allow) {
        return $allow;
    }

    $cart = WC()->cart;
    if (!$cart) {
        return $allow;
    }

    // Check if any product in cart has an author that blocks prepaid cards
    foreach ($cart->get_cart() as $cart_item) {
        $product = wc_get_product($cart_item['product_id']);
        $product_id = $cart_item['product_id'];
        
        if (get_post_meta($product_id, 'prevent_gift_cards', true) == 'yes') {
            wc_add_notice('We do not accept prepaid cards for products by this seller. Please use a debit or credit card.', 'error');
            return false;
        }
    }

    return $allow;
}, 10, 1);

