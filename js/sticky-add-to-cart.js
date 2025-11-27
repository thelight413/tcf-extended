jQuery(document).ready(function($) {
    const $stickyCart = $('#sticky-add-to-cart');
	console.log($stickyCart);
    const $originalForm = $('form.cart');
    const $body = $('body');
    
//     if ($stickyCart.length === 0 || $originalForm.length === 0) {
//         return;
//     }
    
    // Get the original form's position
    const originalFormOffset = $originalForm.offset().top;
    const originalFormHeight = $originalForm.outerHeight();
    const triggerPoint = originalFormOffset + originalFormHeight;
    $body.addClass('sticky-cart-active');
//     // Function to check if sticky should be shown
//     function checkStickyVisibility() {
//         const scrollTop = $(window).scrollTop();
//         const windowHeight = $(window).height();
        
//         // Show sticky when original form is out of view
//         if (scrollTop > triggerPoint - windowHeight) {
//             if (!$stickyCart.hasClass('show')) {
//                 $stickyCart.addClass('show');
//                 $body.addClass('sticky-cart-active');
//             }
//         } else {
//             if ($stickyCart.hasClass('show')) {
//                 $stickyCart.removeClass('show');
//                 $body.removeClass('sticky-cart-active');
//             }
//         }
//     }
    
    // Handle sticky form submission
    $stickyCart.on('submit', 'form.cart', function(e) {
        e.preventDefault();
        
        const $stickyForm = $(this);
        const $originalForm = $('form.cart').not('.sticky-cart-form');
        
        // Copy values from sticky form to original form
        $stickyForm.find('input, select, textarea').each(function() {
            const $input = $(this);
            const name = $input.attr('name');
            const value = $input.val();
            
            if (name) {
                $originalForm.find(`[name="${name}"]`).val(value);
            }
        });
        
        // Submit the original form
        $originalForm.submit();
    });
    
    // Sync quantity changes between forms
    $('input.qty').on('change', function() {
        const value = $(this).val();
        $('input.qty').val(value);
    });
    
    // Handle variation changes
    $('select, input[type="radio"]').on('change', function() {
        const name = $(this).attr('name');
        const value = $(this).val();
        
        if (name) {
            $(`[name="${name}"]`).val(value);
        }
    });
    
    // Check visibility on scroll
//     $(window).on('scroll', checkStickyVisibility);
    
    // Check visibility on resize
//     $(window).on('resize', function() {
//         // Recalculate trigger point
//         const newOriginalFormOffset = $originalForm.offset().top;
//         const newOriginalFormHeight = $originalForm.outerHeight();
//         triggerPoint = newOriginalFormOffset + newOriginalFormHeight;
        
//         checkStickyVisibility();
//     });
    
//     // Initial check
//     checkStickyVisibility();
}); 