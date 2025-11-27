<?php

if (!defined('ABSPATH')) {
    exit;
}

// Add subscription options to thank you page
add_action('woocommerce_thankyou', 'add_subscription_options_to_thankyou', 10, 1);
function add_subscription_options_to_thankyou($order_id) {
    if (!$order_id) return;
    
    $order = wc_get_order($order_id);
    if (!$order || $order->get_payment_method() !== 'stripe') {
        return;
    }
    
    // Check if subscription already created
    if ($order->get_meta('_stripe_external_subscription_id')) {
        return;
    }
	$items = $order->get_items();
	$first_item = reset($items);
	$product_id = $first_item->get_product_id();
	$allow_installments = get_post_meta($product_id,'allow_installments',true);
    if(!$allow_installments){
		return;
	}
    $order_total = $order->get_total();

	$minimum_donation = get_post_meta($product_id,'min_donation',true);
	$order_total=$order->get_total();


	if($minimum_donation > $order_total){
		return;
	}
	$max_installments = get_post_meta($product_id,'max_installments',true);
// 	if($max_installments){
// 		return;
// 	}
    ?>
    <div id="subscription-options" style="border: 1px solid #ddd; padding: 20px; margin: 20px 0; background: #f9f9f9;">
        <h3>Convert to Installment Plan</h3>
        <p>Would you like to convert this payment into monthly installments?</p>
        
        <form id="subscription-form">
            <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
            <input type="hidden" name="action" value="create_subscription">
            <?php wp_nonce_field('create_subscription_nonce', 'nonce'); ?>
            
            <p><strong>Choose your installment plan:</strong></p>
            <div style="margin: 10px 0;">
                <label for="installment_months">Number of months: </label>
                <select name="installment_months" id="installment_months" onchange="updateMonthlyAmount()">
                    <?php for ($i = 1; $i <= (int)$max_installments; $i++): ?>
                        <option value="<?php echo $i; ?>" <?php echo $i === 3 ? 'selected' : ''; ?>>
                            <?php echo $i; ?> month<?php echo $i > 1 ? 's' : ''; ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
            
            <div style="margin: 10px 0;">
                <strong id="monthly-amount">Monthly payment: $<?php echo number_format($order_total / 3, 2); ?></strong>
            </div>
            
            <p style="margin: 15px 0;">
                <button type="submit" class="button" style="background: #0073aa; color: white; padding: 10px 20px; border: none; cursor: pointer;">
                    Create Installment Plan
                </button>
            </p>
            
            <div id="subscription-message" style="display: none; margin-top: 10px;"></div>
        </form>
    </div>
    
    <script>
    var orderTotal = <?php echo $order_total; ?>;
    
    function updateMonthlyAmount() {
        var months = document.getElementById('installment_months').value;
        var monthlyAmount = (orderTotal / months).toFixed(2);
        document.getElementById('monthly-amount').innerHTML = 'Monthly payment: $' + monthlyAmount;
    }
    
    jQuery(document).ready(function($) {
        $('#subscription-form').on('submit', function(e) {
            e.preventDefault();
            
            var button = $(this).find('button[type="submit"]');
            var message = $('#subscription-message');
            
            button.prop('disabled', true).text('Creating...');
            message.hide();
            
            $.ajax({
                url: '<?php echo admin_url("admin-ajax.php"); ?>',
                type: 'POST',
                data: $(this).serialize(),
                success: function(response) {
					console.log(response);
                    if (response.success) {
                        message.removeClass('error').addClass('success')
                               .html('<p style="color: green;">✓ Installment plan created successfully! </p>')
                               .show();
                        $('#subscription-options form button').hide();
                    } else {
                        message.removeClass('success').addClass('error')
                               .html('<p style="color: red;">✗ Error: ' + response.data.message + '</p>')
                               .show();
                        button.prop('disabled', false).text('Create Installment Plan');
                    }
                },
                error: function() {
                    message.removeClass('success').addClass('error')
                           .html('<p style="color: red;">✗ Something went wrong. Please try again.</p>')
                           .show();
                    button.prop('disabled', false).text('Create Installment Plan');
                }
            });
        });
    });
    </script>
    <?php
}

// Handle AJAX subscription creation
add_action('wp_ajax_create_subscription', 'handle_subscription_creation');
add_action('wp_ajax_nopriv_create_subscription', 'handle_subscription_creation');
function handle_subscription_creation() {
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'create_subscription_nonce')) {
        wp_send_json_error(['message' => 'Security check failed']);
    }
    $order_id = intval($_POST['order_id']);
    $installment_months = intval($_POST['installment_months']);
    
    if (!$order_id || $installment_months < 1 || $installment_months > 12) {
        wp_send_json_error(['message' => 'Invalid parameters']);
    }
    
    $order = wc_get_order($order_id);
    if (!$order || $order->get_payment_method() !== 'stripe') {
        wp_send_json_error(['message' => 'Invalid order or payment method']);
    }
    
    // Check if subscription already created
    if ($order->get_meta('_stripe_external_subscription_id')) {
        wp_send_json_error(['message' => 'Subscription already exists for this order']);
    }
    
    // Get payment method ID
    $payment_method_id = $order->get_meta('_stripe_source_id');
    if (!$payment_method_id) {
        wp_send_json_error(['message' => 'Payment method not found']);
    }
    
    // Calculate installment amount
    $order_total = $order->get_total();
    $installment_amount = intval(($order_total / $installment_months) * 100); // Amount in cents
    $items = $order->get_items();
	$first_item = reset($items);
	$product_id = $first_item->get_product_id();
	$cause_id = get_post_meta($product_id,'cause_id',true);
	$subdomain = get_post_meta($product_id,'subdomain',true);
	$cause = get_post_meta($product_id,'cause',true);
	if(!$cause_id){
		$cause_id = tcf_get_campaign_cause_id($subdomain,$cause);
		update_post_meta($product_id,'cause_id',$cause_id);
	}
	
    // Build the payload for Server A
    $payload = [
        'payment_method_id'   => $payment_method_id,
        'customer_email'      => $order->get_billing_email(),
        'order_id'            => $order->get_id(),
        'installment_count'   => $installment_months,
        'installment_amount'  => $installment_amount,
        'donor_email'         => $order->get_billing_email(),
        'donor_first_name'    => $order->get_billing_first_name(),
        'donor_last_name'     => $order->get_billing_last_name(),
        'fee_covered_amount_cents' => 0,
        'amount_cents'        => $installment_amount,
        'dedication'          => '',
        'cause_id'            => $cause_id,
        'cause_name'          => $cause,
        'cause_slug'          => $cause,
        'amount_currency'     => 'usd',
        'repeat_interval'     => 'monthly',
        'max_repeat_count'    => $installment_months,
        'multiplier'          => 1,
        'customer_id'         => $order->get_meta('_stripe_customer_id'),
		'subdomain' => $subdomain
    ];
    // Send to Server A
//     $payment_intent_id = $order->get_meta('_stripe_intent_id');

// 	if ( $payment_intent_id ) {
// 		try {
// 			$response = WC_Stripe_API::request(
// 				array(), // No body needed
// 				"payment_intents/{$payment_intent_id}/cancel"
// 			);

// 			$order->add_order_note("Stripe PaymentIntent canceled via Woo wrapper: {$payment_intent_id}");
// // 			$order->update_meta_data('_stripe_intent_cancelled', true);
// 			$order->save();

// 		} catch ( Exception $e ) {
// 			error_log('Woo Stripe PI cancel failed: ' . $e->getMessage());
// 		}
// 	}
    $response = wp_remote_post('https://us-central1-tcf-backend.cloudfunctions.net/recurring_donations_v2/create-with-pm/'.$subdomain.'/'.$cause_id, [
        'headers' => ['Content-Type' => 'application/json'],
        'body'    => json_encode($payload),
        'timeout' => 30,
    ]);
    if (is_wp_error($response)) {
        wp_send_json_error(['message' => 'Failed to contact server: ' . $response->get_error_message()]);
    }
    
    $body = json_decode(wp_remote_retrieve_body($response), true);
    $subscription_id = $body['data']['id'] ?? null;
    error_log(json_encode($body));
    if (!$subscription_id) {
        $error_msg = isset($body['message']) ? $body['message'] : 'Unknown error';
        wp_send_json_error(['message' => 'Failed to create subscription: ' . $error_msg]);
    }
    
    // Update order with subscription info
    $order->update_meta_data('_stripe_external_subscription_id', $subscription_id);
    $order->update_meta_data('_subscription_installment_months', $installment_months);
    $order->update_meta_data('_stripe_charge_captured', true );
	$payment_intent_id = $order->get_meta('_stripe_intent_id');

	if ( $payment_intent_id ) {
		try {
			$response = WC_Stripe_API::request(
				array(), // No body needed
				"payment_intents/{$payment_intent_id}/cancel"
			);
			error_log(json_encode($response));
			$order->add_order_note("Stripe PaymentIntent canceled via Woo wrapper: {$payment_intent_id}");
// 			$order->update_meta_data('_stripe_intent_cancelled', true);
			$order->save();

		} catch ( Exception $e ) {
			error_log('Woo Stripe PI cancel failed: ' . $e->getMessage());
		}
	}
	$order->update_meta_data('_stripe_intent_id', '123' );

	
	$order->update_status('completed');
    $monthly_amount = number_format($installment_amount/100, 2);
    $order->add_order_note("Installment plan created: {$installment_months} months, \${$monthly_amount} per month. Subscription ID: {$subscription_id}");
    $order->save();
    
    wp_send_json_success(['subscription_id' => $subscription_id, 'months' => $installment_months]);
}
