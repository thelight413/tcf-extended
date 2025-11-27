jQuery(document).ready(function($) {
    // Add modal HTML to the page
    $('body').append(`
        <div id="quantity-confirmation-modal" style="display: none; position: fixed; z-index: 999999; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5);">
            <div style="background-color: #fff; margin: 15% auto; padding: 20px; border-radius: 5px; width: 80%; max-width: 500px; position: relative; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                <h3 style="margin-top: 0; color: #333;">Confirm Quantity</h3>
                <p style="color: #666; margin-bottom: 20px;">You are adding more than <b>${quantityConfirmation.maxQuantity} tickets</b>. Are you sure you want to proceed?</p>
                <div style="text-align: right;">
                    <button id="modal-cancel" style="background: #f1f1f1; border: none; padding: 8px 16px; margin-right: 10px; border-radius: 4px; cursor: pointer;">Cancel</button>
                    <button id="modal-confirm" style="background: #ff491b; color: white; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer;">Proceed</button>
                </div>
            </div>
        </div>
    `);

    let currentQuantityInput = null;
    let currentForm = null;

    // Function to show modal
    function showModal(input, form) {
        currentQuantityInput = input;
        currentForm = form;
        $('#quantity-confirmation-modal').fadeIn(200);
    }

    // Function to hide modal
    function hideModal() {
        $('#quantity-confirmation-modal').fadeOut(200);
        currentQuantityInput = null;
        currentForm = null;
    }

    // Handle modal buttons
    $('#modal-cancel').on('click', function() {
        if (currentQuantityInput) {
            $(currentQuantityInput).val(quantityConfirmation.maxQuantity);
        }
        hideModal();
    });

    $('#modal-confirm').on('click', function() {
        if (currentForm) {
            currentForm.submit();
        }
        hideModal();
    });

    // Close modal when clicking outside
    $(window).on('click', function(e) {
        if ($(e.target).is('#quantity-confirmation-modal')) {
            hideModal();
        }
    });

    // Listen for quantity changes
    $('form.cart').on('change', 'input.qty', function() {
        const quantity = parseInt($(this).val());
        
        if (quantity > quantityConfirmation.maxQuantity) {
            showModal(this, null);
            return false;
        }
    });

    // Handle the add to cart button click
    $('form.cart').on('submit', function(e) {
        const quantity = parseInt($(this).find('input.qty').val());
        
        if (quantity > quantityConfirmation.maxQuantity) {
            e.preventDefault();
            showModal(null, this);
            return false;
        }
    });
}); 