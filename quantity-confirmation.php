<?php
if (!defined('ABSPATH')) exit;

// Enqueue the quantity confirmation script
add_action('wp_enqueue_scripts', 'enqueue_quantity_confirmation_script');
function enqueue_quantity_confirmation_script() {
    // Only enqueue on product pages
    if (!is_product()) {
        return;
    }

    global $product;
    if (!$product) {
        return;
    }

    // Get max quantity from product meta
    $max_quantity = get_post_meta(get_the_ID(), 'confirmation_quantity', true);
    
    // If no meta is set, default to 5
    if (!$max_quantity) {
        $max_quantity = 5;
    }

    wp_enqueue_script(
        'quantity-confirmation',
        plugins_url('js/quantity-confirmation.js', __FILE__),
        array('jquery'),
        '1.0.0',
        true
    );

    // Pass max quantity to JavaScript
    wp_localize_script('quantity-confirmation', 'quantityConfirmation', array(
        'maxQuantity' => intval($max_quantity)
    ));
} 