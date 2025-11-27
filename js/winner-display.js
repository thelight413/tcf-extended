jQuery(document).ready(function($) {
    // Handle winner choice form submission
    $('.winner-choice-form').on('submit', function(e) {
        e.preventDefault();
        
        const $form = $(this);
        const $submitBtn = $form.find('.submit-choices-btn');
        const $messageContainer = $form.find('.winner-message');
        
        // Remove any existing messages
        $messageContainer.remove();
        
        // Get form data
        const formData = {
            action: 'submit_winner_choices',
            nonce: winnerDisplay.nonce,
            product_id: $form.data('product-id'),
            prize_option: $form.find('select[name="prize_option"]').val(),
            contact_method: $form.find('select[name="contact_method"]').val(),
            message: $form.find('textarea[name="message"]').val()
        };
        
        // Validate required fields
        if (!formData.prize_option || !formData.contact_method) {
            showMessage($form, 'Please fill in all required fields.', 'error');
            return;
        }
        
        // Show loading state
        $submitBtn.prop('disabled', true).text('Submitting...');
        $form.addClass('loading');
        
        // Submit via AJAX
        $.ajax({
            url: winnerDisplay.ajaxurl,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    showMessage($form, response.data.message, 'success');
                    // Clear form
                    $form[0].reset();
                } else {
                    showMessage($form, response.data || 'An error occurred. Please try again.', 'error');
                }
            },
            error: function() {
                showMessage($form, 'Network error. Please try again.', 'error');
            },
            complete: function() {
                // Reset button and loading state
                $submitBtn.prop('disabled', false).text('Submit Choices');
                $form.removeClass('loading');
            }
        });
    });
    
    // Function to show success/error messages
    function showMessage($form, message, type) {
        const $message = $('<div class="winner-message ' + type + '">' + message + '</div>');
        $form.prepend($message);
        
        // Auto-hide success messages after 5 seconds
        if (type === 'success') {
            setTimeout(function() {
                $message.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 5000);
        }
    }
    
    // Add some interactive effects
    $('.winner-choice-form select, .winner-choice-form textarea').on('focus', function() {
        $(this).parent().addClass('focused');
    }).on('blur', function() {
        $(this).parent().removeClass('focused');
    });
    
    // Animate statistics on page load
    $('.stat-number').each(function() {
        const $this = $(this);
        const finalNumber = parseInt($this.text());
        const duration = 2000;
        const increment = finalNumber / (duration / 16); // 60fps
        let currentNumber = 0;
        
        const timer = setInterval(function() {
            currentNumber += increment;
            if (currentNumber >= finalNumber) {
                currentNumber = finalNumber;
                clearInterval(timer);
            }
            $this.text(Math.floor(currentNumber));
        }, 16);
    });
    
    // Add confetti effect for winner announcement
    if ($('.winner-announcement').length > 0) {
        setTimeout(function() {
            createConfetti();
        }, 1000);
    }
    
    // Simple confetti effect
    function createConfetti() {
        const colors = ['#ff6b6b', '#4ecdc4', '#45b7d1', '#96ceb4', '#feca57'];
        const confettiCount = 50;
        
        for (let i = 0; i < confettiCount; i++) {
            setTimeout(function() {
                const confetti = $('<div class="confetti"></div>');
                confetti.css({
                    position: 'fixed',
                    left: Math.random() * 100 + 'vw',
                    top: '-10px',
                    width: '10px',
                    height: '10px',
                    backgroundColor: colors[Math.floor(Math.random() * colors.length)],
                    borderRadius: '50%',
                    pointerEvents: 'none',
                    zIndex: 9999,
                    animation: 'fall 3s linear forwards'
                });
                
                $('body').append(confetti);
                
                // Remove confetti after animation
                setTimeout(function() {
                    confetti.remove();
                }, 3000);
            }, i * 100);
        }
    }
    
    // Add CSS for confetti animation
    if (!$('#confetti-style').length) {
        $('head').append(`
            <style id="confetti-style">
                @keyframes fall {
                    to {
                        transform: translateY(100vh) rotate(360deg);
                        opacity: 0;
                    }
                }
                .choice-group.focused label {
                    color: #0073aa;
                }
            </style>
        `);
    }
}); 