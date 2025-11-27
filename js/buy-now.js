jQuery(document).ready(function($) {
    $('.tcf-buy-now-button').on('click', function(e) {
        e.preventDefault();
        
        const $form = $(this).closest('form');
		console.log($form);
        const productId = $form.find('[name="add-to-cart"]').val();
        const quantity = $form.find('input[name="quantity"]').val() || 1;
		console.log(productId);
        $.ajax({
            url: tcfBuyNow.ajaxurl,
            type: 'POST',
            data: {
                action: 'tcf_buy_now',
                product_id: productId,
                quantity: quantity,
                buy_now: 'true',
                nonce: tcfBuyNow.nonce
            },
            success: function(response) {
                if (response.success && response.data.redirect) {
                    window.location.href = response.data.redirect;
                } else {
                    alert('Failed to process Buy Now request. Please try again.');
                }
            },
            error: function() {
                alert('An error occurred. Please try again.');
            }
        });
    });
	$('.tcf-buy-highest-ticket-button').on('click', function(e) {
        e.preventDefault();
        
        const $form = $(this).closest('form');
		console.log($form);
        const productId = $form.find('[name="add-to-cart"]').val();
        const quantity = $form.find('input[name="quantity"]').val() || 1;
        $.ajax({
            url: tcfBuyHighestTicket.ajaxurl,
            type: 'POST',
            data: {
                action: 'tcf_buy_highest_ticket',
                product_id: productId,
                quantity: quantity,
                buy_now: 'true',
                nonce: tcfBuyHighestTicket.nonce
            },
            success: function(response) {
                if (response.success && response.data.redirect) {
                    window.location.href = response.data.redirect;
                } else {
                    alert('Failed to process Buy Now request. Please try again.');
                }
            },
            error: function() {
                alert('An error occurred. Please try again.');
            }
        });
    });
}); 