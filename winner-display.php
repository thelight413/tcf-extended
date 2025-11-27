<?php
if (!defined('ABSPATH')) exit;

// Enqueue scripts and styles for winner display
add_action('wp_enqueue_scripts', 'enqueue_winner_display_assets');
function enqueue_winner_display_assets() {
    wp_enqueue_script(
        'winner-display',
        plugins_url('js/winner-display.js', __FILE__),
        array('jquery'),
        '1.0.0',
        true
    );

    wp_enqueue_style(
        'winner-display-style',
        plugins_url('css/winner-display.css', __FILE__),
        array(),
        '1.0.0'
    );

    // Pass AJAX URL to JavaScript
    wp_localize_script('winner-display', 'winnerDisplay', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('winner-display-nonce')
    ));
}

// Add winner display shortcode
add_shortcode('winner_display', 'winner_display_shortcode');
function winner_display_shortcode($atts) {
    $atts = shortcode_atts(array(
        'product_id' => 0,
        'show_choices' => 'true',
        'show_statistics' => 'true',
        'title' => 'Winner Announcement'
    ), $atts);

    if (!$atts['product_id']) {
        return '<p>Error: Product ID is required.</p>';
    }

    $product_id = intval($atts['product_id']);
    $product = wc_get_product($product_id);
    
    if (!$product) {
        return '<p>Error: Product not found.</p>';
    }

    // Get winner and statistics
    $winner = get_winner_info($product_id);
    $stats = get_drawing_statistics($product_id);
    $order_details = get_order_details_by_product($product_id);

    ob_start();
    ?>
    <div class="winner-display-container">
        <h2 class="winner-title"><?php echo esc_html($atts['title']); ?></h2>
        
        <div class="product-info">
            <h3><?php echo esc_html($product->get_name()); ?></h3>
            <?php if ($product->get_image_id()): ?>
                <div class="product-image">
                    <?php echo wp_get_attachment_image($product->get_image_id(), 'medium'); ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($atts['show_statistics'] === 'true'): ?>
        <div class="drawing-statistics">
            <h4>Drawing Statistics</h4>
            <div class="stats-grid">
                <div class="stat-item">
                    <span class="stat-number"><?php echo $stats['total_orders']; ?></span>
                    <span class="stat-label">Total Orders</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo $stats['total_quantity']; ?></span>
                    <span class="stat-label">Total Products</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo $stats['total_entries']; ?></span>
                    <span class="stat-label">Total Entries</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo $stats['average_quantity_per_order']; ?></span>
                    <span class="stat-label">Avg per Order</span>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="winner-section">
            <?php if ($winner): ?>
                <div class="winner-announcement">
                    <h4>🎉 Congratulations to our Winner! 🎉</h4>
                    <div class="winner-details">
                        <div class="winner-name"><?php echo esc_html($winner['customer_name']); ?></div>
                        <div class="winner-order">Order #<?php echo esc_html($winner['order_number']); ?></div>
                        <div class="winner-quantity">Purchased: <?php echo esc_html($winner['product_quantity']); ?> item(s)</div>
                        <div class="winner-date">Order Date: <?php echo esc_html($winner['order_date']); ?></div>
                    </div>
                </div>

                <?php if ($atts['show_choices'] === 'true'): ?>
                <div class="winner-choices">
                    <h4>Winner's Choices</h4>
                    <form class="winner-choice-form" data-product-id="<?php echo $product_id; ?>">
                        <div class="choice-group">
                            <label>Prize Option:</label>
                            <select name="prize_option" required>
                                <option value="">Select your prize...</option>
                                <option value="refund">Full Refund</option>
                                <option value="upgrade">Product Upgrade</option>
                                <option value="gift_card">Gift Card</option>
                                <option value="donation">Donate to Charity</option>
                            </select>
                        </div>

                        <div class="choice-group">
                            <label>Contact Preference:</label>
                            <select name="contact_method" required>
                                <option value="">How should we contact you?</option>
                                <option value="email">Email</option>
                                <option value="phone">Phone</option>
                                <option value="both">Both</option>
                            </select>
                        </div>

                        <div class="choice-group">
                            <label>Additional Message:</label>
                            <textarea name="message" placeholder="Any special requests or comments..."></textarea>
                        </div>

                        <button type="submit" class="submit-choices-btn">Submit Choices</button>
                    </form>
                </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="no-winner">
                    <p>No winner has been selected yet or no orders found for this product.</p>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($atts['show_statistics'] === 'true' && !empty($order_details)): ?>
        <div class="participants-list">
            <h4>All Participants</h4>
            <div class="participants-grid">
                <?php foreach ($order_details as $detail): ?>
                <div class="participant-item">
                    <div class="participant-name"><?php echo esc_html($detail['customer_name']); ?></div>
                    <div class="participant-order">Order #<?php echo esc_html($detail['order_number']); ?></div>
                    <div class="participant-quantity">Quantity: <?php echo esc_html($detail['product_quantity']); ?></div>
                    <div class="participant-chances">Chances: <?php echo esc_html($detail['winning_chances']); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

// Handle AJAX submission of winner choices
add_action('wp_ajax_submit_winner_choices', 'handle_winner_choices_submission');
add_action('wp_ajax_nopriv_submit_winner_choices', 'handle_winner_choices_submission');
function handle_winner_choices_submission() {
    check_ajax_referer('winner-display-nonce', 'nonce');

    $product_id = intval($_POST['product_id']);
    $prize_option = sanitize_text_field($_POST['prize_option']);
    $contact_method = sanitize_text_field($_POST['contact_method']);
    $message = sanitize_textarea_field($_POST['message']);

    if (!$product_id || !$prize_option || !$contact_method) {
        wp_send_json_error('Missing required fields');
    }

    // Get the winner to verify
    $winner = get_winner_info($product_id);
    if (!$winner) {
        wp_send_json_error('No winner found for this product');
    }

    // Save the choices (you can modify this to save to database, send email, etc.)
    $choices_data = array(
        'product_id' => $product_id,
        'winner_order_id' => $winner['order_id'],
        'winner_name' => $winner['customer_name'],
        'winner_email' => $winner['customer_email'],
        'prize_option' => $prize_option,
        'contact_method' => $contact_method,
        'message' => $message,
        'submission_date' => current_time('mysql')
    );

    // For now, we'll just log it and send a success response
    // You can modify this to save to database or send notifications
    error_log('Winner choices submitted: ' . print_r($choices_data, true));

    // Send email notification (optional)
    $admin_email = get_option('admin_email');
    $subject = 'Winner Choices Submitted - Product #' . $product_id;
    $body = "Winner: {$winner['customer_name']}\n";
    $body .= "Prize Option: {$prize_option}\n";
    $body .= "Contact Method: {$contact_method}\n";
    $body .= "Message: {$message}\n";
    
    wp_mail($admin_email, $subject, $body);

    wp_send_json_success(array(
        'message' => 'Thank you! Your choices have been submitted successfully.',
        'choices' => $choices_data
    ));
} 