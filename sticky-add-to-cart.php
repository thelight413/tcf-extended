<?php
if (!defined('ABSPATH')) exit;

// Enqueue sticky add to cart styles and scripts
add_action('wp_enqueue_scripts', 'enqueue_sticky_add_to_cart');
function enqueue_sticky_add_to_cart() {
    if (!is_product()) {
        return;
    }

    wp_enqueue_script(
        'sticky-add-to-cart',
        plugins_url('js/sticky-add-to-cart.js', __FILE__),
        array('jquery'),
        '1.0.0',
        true
    );

    wp_enqueue_style(
        'sticky-add-to-cart-style',
        plugins_url('css/sticky-add-to-cart.css', __FILE__),
        array(),
        '1.0.0'
    );
}

// Add sticky add to cart form to the page
add_action('wp_footer', 'add_sticky_add_to_cart_form');
function add_sticky_add_to_cart_form() {
    if (!is_product()) {
        return;
    }

    global $product;
    if (!$product) {
        return;
    }
	$sticky = get_post_meta($product->get_id(),'sticky_buy_button',true) == "yes";
	if(!$sticky){
		return;
	}
    // Get the original form
    ob_start();
    ?>
    <div id="sticky-add-to-cart" class="show" >
        <div class="sticky-add-to-cart-container">
            <div class="sticky-product-info">
                <div class="sticky-product-image">
                    <?php echo woocommerce_get_product_thumbnail('thumbnail'); ?>
                </div>
                <div class="sticky-product-details">
                    <h4><?php echo esc_html($product->get_name()); ?></h4>
                    <div class="sticky-price">
                        <?php echo $product->get_price_html(); ?>
                    </div>
                </div>
            </div>
            <div class="sticky-add-to-cart-form">
              <?php
                // Clone the original form
//                 $original_form = ob_get_clean();
                ob_start();
                woocommerce_template_single_add_to_cart();
                $add_to_cart_form = ob_get_clean();
                
                // Clean up the form for sticky use
                $add_to_cart_form = str_replace('form.cart', 'form.cart sticky-cart-form', $add_to_cart_form);
                echo $add_to_cart_form;
                ?>
            </div>
        </div>
    </div>

    <?php
	echo ob_get_clean();
} 