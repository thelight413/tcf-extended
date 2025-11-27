<?php
if (!defined('ABSPATH')) exit;
add_action( 'woocommerce_after_shop_loop_item', 'remove_add_cart_button', 10 );
add_action( 'woocommerce_single_product_summary', 'remove_add_cart_button', 30 );
	 function remove_add_cart_button(){
    		$increment = get_post_meta(get_the_ID(),'increment',true);
			if(get_post_meta(get_the_ID(),'hide_purchase_button',true) == "yes" and $increment > 0){
				echo "<style>[name='add-to-cart']{display: none!important;}</style>";
			}
	}
add_filter( 'woocommerce_product_single_add_to_cart_text', 'woocommerce_add_to_cart_button_text_single',50,2 ); 
function woocommerce_add_to_cart_button_text_single($button_text, $product) {
	$increment = $product->get_meta('increment');
	if($increment == 0){
		return "Buy Now($".$product->get_price().")"; 
	}
    return $button_text; 
}
class TCF_Buy_Now_Button {
    public function __construct() {
        add_action('woocommerce_after_add_to_cart_button', array($this, 'add_buy_now_button'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_ajax_tcf_buy_now', array($this, 'handle_buy_now'));
        add_action('wp_ajax_nopriv_tcf_buy_now', array($this, 'handle_buy_now'));
         add_action('wp_ajax_tcf_buy_highest_ticket', array($this, 'handle_buy_highest_ticket'));
        add_action('wp_ajax_nopriv_tcf_buy_highest_ticket', array($this, 'handle_buy_highest_ticket'));
        // Add cart item meta
        add_filter('woocommerce_add_cart_item_data', array($this, 'add_cart_item_meta'), 10, 3);
        
        // Display cart item meta
        add_filter('woocommerce_get_item_data', array($this, 'display_cart_item_meta'), 10, 2);
        
        // Add order meta
        add_action('woocommerce_checkout_create_order_line_item', array($this, 'add_order_item_meta'), 10, 4);
        
        // Display order meta in admin
        add_action('woocommerce_after_order_itemmeta', array($this, 'display_order_item_meta'), 10, 3);

    }

    public function enqueue_scripts() {
        wp_enqueue_script(
            'tcf-buy-now',
            plugins_url('js/buy-now.js', __FILE__),
            array('jquery'),
            '1.0.0',
            true
        );

        wp_localize_script('tcf-buy-now', 'tcfBuyNow', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('tcf-buy-now-nonce')
        ));
		 wp_localize_script('tcf-buy-now', 'tcfBuyHighestTicket', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('tcf-buy-highest-ticket-nonce')
        ));
    }

    public function add_buy_now_button() {
        global $product;
        if (!$product) return;
		$buynow = $product->get_meta('buy_now_button') == "yes";
	
		if($buynow){
			$buynow_start = $product->get_meta('buy_now_start_date');
			$buynow_end = $product->get_meta('buy_now_end_date');
			$now = new DateTime('now', new DateTimeZone('America/New_York'));


			$show = true; // Default to true unless conditions say otherwise

			if ($buynow_start) {
				try {
					$start = new DateTime($buynow_start, new DateTimeZone('America/New_York'));

					if ($start > $now) {
						$show = false;
					}
				} catch (Exception $e) {
					error_log("Invalid start date: " . $buynow_start);
				}
			}

			if ($buynow_end) {
				try {
					$end = new DateTime($buynow_end, new DateTimeZone('America/New_York'));

					if ($end < $now) {
						$show = false;
					}
				} catch (Exception $e) {
					error_log("Invalid end date: " . $buynow_end);
				}
			}

		if($show){
			$buy_now_price = $product->get_meta('buy_now_price');
			echo '<button type="button" class="single_add_to_cart_button button alt tcf-buy-now-button">Buy Now ($'.$buy_now_price.')</button>';
		}
		}
		$buynow = $product->get_meta('show_buy_highest_ticket') == "yes";
		if($buynow){
			
        echo '<button type="button" class="single_add_to_cart_button button alt tcf-buy-highest-ticket-button">Buy Highest Available Ticket</button>';
		}
		$show_donate_button = $product->get_meta('show_donate_button') == "yes";
		if($show_donate_button){
			$cause = $product->get_meta('cause');
			$subdomain = $product->get_meta('subdomain');
			global $debug;
			if($debug){
				$url = 'https://the-chesed-fund-dev.appspot.com/';
			}else{
				$url = 'https://thechesedfund.com/';
			}
			echo '<a href="'.$url.$subdomain.'/'.$cause.'" class="single_add_to_cart_button button alt donate-button" target="_blank">Donate</a>';
		}
    }

    public function handle_buy_now() {
//         check_ajax_referer('tcf-buy-now-nonce', 'nonce');

        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;

        if (!$product_id) {
            wp_send_json_error('Invalid product ID');
            return;
        }

        // Clear cart
        WC()->cart->empty_cart();

        // Add product to cart with buy now meta
        $cart_item_data = array('_buy_now' => true);
		error_log("BUY NOW");
        $added = WC()->cart->add_to_cart($product_id, $quantity, 0, array(), $cart_item_data);

        if ($added) {
            wp_send_json_success(array(
                'redirect' => wc_get_checkout_url()
            ));
        } else {
            wp_send_json_error('Failed to add product to cart');
        }
    }
	public function handle_buy_highest_ticket() {
        check_ajax_referer('tcf-buy-highest-ticket-nonce', 'nonce');

        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;

        if (!$product_id) {
            wp_send_json_error('Invalid product ID');
            return;
        }

        // Clear cart
        WC()->cart->empty_cart();

        // Add product to cart with buy now meta
        $cart_item_data = array('_buy_highest_ticket' => true);
        $added = WC()->cart->add_to_cart($product_id, $quantity, 0, array(), $cart_item_data);

        if ($added) {
            wp_send_json_success(array(
                'redirect' => wc_get_checkout_url()
            ));
        } else {
            wp_send_json_error('Failed to add product to cart');
        }
    }
    public function add_cart_item_meta($cart_item_data, $product_id, $variation_id) {
        if (isset($_POST['_buy_now']) && $_POST['_buy_now'] === 'true') {
            $cart_item_data['_buy_now'] = true;
        }
		 if (isset($_POST['_buy_highest_ticket']) && $_POST['_buy_highest_ticket'] === 'true') {
            $cart_item_data['_buy_highest_ticket'] = true;
        }
		 if (isset($_GET['_buy_now']) && $_GET['_buy_now'] === 'true') {
            $cart_item_data['_buy_now'] = true;
        }
		 if (isset($_GET['_buy_highest_ticket']) && $_GET['_buy_highest_ticket'] === 'true') {
            $cart_item_data['_buy_highest_ticket'] = true;
        }
        return $cart_item_data;
    }

    public function display_cart_item_meta($item_data, $cart_item) {
        if (isset($cart_item['_buy_now']) && $cart_item['_buy_now']) {
            $item_data[] = array(
                'key'     => 'Purchase Type',
                'value'   => 'Buy Now',
                'display' => 'Buy Now Price',
            );
        }
		 if (isset($cart_item['_buy_highest_ticket']) && $cart_item['_buy_highest_ticket']) {
            $item_data[] = array(
                'key'     => 'Purchase Type',
                'value'   => 'Buy highest ticket',
                'display' => 'Buy highest ticket',
            );
        }
		
        return $item_data;
    }

    public function add_order_item_meta($item, $cart_item_key, $values, $order) {
        if (isset($values['_buy_now']) && $values['_buy_now']) {
            $item->add_meta_data('_buy_now', 'yes');
        }
		  if (isset($values['_buy_highest_ticket']) && $values['_buy_highest_ticket']) {
            $item->add_meta_data('_buy_highest_ticket', 'yes');
        }
		 $ticket_price = WC()->session->get('ticket_price' . $cart_item_key);
        if ($ticket_price) {
            $item->add_meta_data('ticket_price', $ticket_price);
        }
    }

    public function display_order_item_meta($item_id, $item, $product) {
        $buy_now = $item->get_meta('_buy_now');
        if ($buy_now === 'yes') {
            echo '<div class="buy-now-meta">';
            echo '<strong>Purchase Type:</strong> Buy Now';
            echo '</div>';
        }
		$buy_now = $item->get_meta('_buy_highest_ticket');
        if ($buy_now === 'yes') {
            echo '<div class="buy-highest-ticket-meta">';
            echo '<strong>Purchase Type:</strong> Buy Highest Available Ticket';
            echo '</div>';
        }
    }
}

new TCF_Buy_Now_Button(); 