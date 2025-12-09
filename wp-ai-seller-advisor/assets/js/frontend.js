jQuery(document).ready(function($) {
    // Chat widget functionality
    let chatOpen = false;
    const sessionId = wp_ai_seller_advisor_params.session_id;
    
    // Toggle chat widget
    $('#wp-ai-seller-advisor-toggle-btn').on('click', function() {
        toggleChat();
    });
    
    // Close chat when clicking outside
    $(document).on('click', function(e) {
        if (
            chatOpen && 
            !$(e.target).closest('#wp-ai-seller-advisor-chat-widget').length &&
            !$(e.target).closest('#wp-ai-seller-advisor-toggle-btn').length
        ) {
            toggleChat(false);
        }
    });
    
    // Send message on button click
    $('#wp-ai-seller-advisor-send-btn').on('click', sendMessage);
    
    // Send message on Enter key
    $('#wp-ai-seller-advisor-user-input').on('keypress', function(e) {
        if (e.which === 13) {
            sendMessage();
        }
    });
    
    function toggleChat(show) {
        if (show === undefined) {
            chatOpen = !chatOpen;
        } else {
            chatOpen = show;
        }
        
        if (chatOpen) {
            $('#wp-ai-seller-advisor-chat-widget').addClass('open');
            $('#wp-ai-seller-advisor-toggle-btn').addClass('hidden');
            $('#wp-ai-seller-advisor-user-input').focus();
        } else {
            $('#wp-ai-seller-advisor-chat-widget').removeClass('open');
            $('#wp-ai-seller-advisor-toggle-btn').removeClass('hidden');
        }
    }
    
    function sendMessage() {
        const message = $('#wp-ai-seller-advisor-user-input').val().trim();
        
        if (!message) {
            return;
        }
        
        // Add user message to chat
        addMessageToChat(message, 'user');
        $('#wp-ai-seller-advisor-user-input').val('');
        
        // Show typing indicator
        showTypingIndicator();
        
        // Send message to server
        $.post(wp_ai_seller_advisor_params.ajax_url, {
            action: 'wp_ai_seller_advisor_chat',
            message: message,
            session_id: sessionId,
            nonce: wp_ai_seller_advisor_params.nonce
        }, function(response) {
            // Remove typing indicator
            removeTypingIndicator();
            
            if (response.success) {
                // Add AI response to chat
                addMessageToChat(response.data.response, 'ai');
            } else {
                addMessageToChat('Sorry, I encountered an error. Please try again.', 'ai');
            }
        }).fail(function() {
            // Remove typing indicator
            removeTypingIndicator();
            addMessageToChat('Sorry, I\'m having trouble connecting right now. Please try again later.', 'ai');
        });
    }
    
    function addMessageToChat(message, sender) {
        const messageElement = $('<div class="message ' + sender + '">' + escapeHtml(message) + '</div>');
        $('#wp-ai-seller-advisor-chat-messages').append(messageElement);
        
        // Scroll to bottom
        const messagesContainer = $('#wp-ai-seller-advisor-chat-messages');
        messagesContainer.scrollTop(messagesContainer[0].scrollHeight);
    }
    
    function showTypingIndicator() {
        const typingElement = $('<div id="typing-indicator" class="message ai">AI is typing...</div>');
        $('#wp-ai-seller-advisor-chat-messages').append(typingElement);
        
        // Scroll to bottom
        const messagesContainer = $('#wp-ai-seller-advisor-chat-messages');
        messagesContainer.scrollTop(messagesContainer[0].scrollHeight);
    }
    
    function removeTypingIndicator() {
        $('#typing-indicator').remove();
    }
    
    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }
    
    // Embedded chat functionality (if shortcode is used)
    if ($('#wp-ai-seller-advisor-embedded-input').length) {
        // Send message on embedded button click
        $('#wp-ai-seller-advisor-embedded-send').on('click', sendEmbeddedMessage);
        
        // Send message on Enter key for embedded chat
        $('#wp-ai-seller-advisor-embedded-input').on('keypress', function(e) {
            if (e.which === 13) {
                sendEmbeddedMessage();
            }
        });
    }
    
    function sendEmbeddedMessage() {
        const message = $('#wp-ai-seller-advisor-embedded-input').val().trim();
        
        if (!message) {
            return;
        }
        
        // Add user message to embedded chat
        addEmbeddedMessageToChat(message, 'user');
        $('#wp-ai-seller-advisor-embedded-input').val('');
        
        // Show typing indicator
        showEmbeddedTypingIndicator();
        
        // Send message to server
        $.post(wp_ai_seller_advisor_params.ajax_url, {
            action: 'wp_ai_seller_advisor_chat',
            message: message,
            session_id: sessionId,
            nonce: wp_ai_seller_advisor_params.nonce
        }, function(response) {
            // Remove typing indicator
            removeEmbeddedTypingIndicator();
            
            if (response.success) {
                // Add AI response to embedded chat
                addEmbeddedMessageToChat(response.data.response, 'ai');
            } else {
                addEmbeddedMessageToChat('Sorry, I encountered an error. Please try again.', 'ai');
            }
        }).fail(function() {
            // Remove typing indicator
            removeEmbeddedTypingIndicator();
            addEmbeddedMessageToChat('Sorry, I\'m having trouble connecting right now. Please try again later.', 'ai');
        });
    }
    
    function addEmbeddedMessageToChat(message, sender) {
        const messageElement = $('<div class="message ' + sender + '">' + escapeHtml(message) + '</div>');
        $('#wp-ai-seller-advisor-embedded-messages').append(messageElement);
        
        // Scroll to bottom
        const messagesContainer = $('#wp-ai-seller-advisor-embedded-messages');
        messagesContainer.scrollTop(messagesContainer[0].scrollHeight);
    }
    
    function showEmbeddedTypingIndicator() {
        const typingElement = $('<div id="embedded-typing-indicator" class="message ai">AI is typing...</div>');
        $('#wp-ai-seller-advisor-embedded-messages').append(typingElement);
        
        // Scroll to bottom
        const messagesContainer = $('#wp-ai-seller-advisor-embedded-messages');
        messagesContainer.scrollTop(messagesContainer[0].scrollHeight);
    }
    
    function removeEmbeddedTypingIndicator() {
        $('#embedded-typing-indicator').remove();
    }
    
    // Mark conversion functionality
    window.markConversion = function() {
        $.post(wp_ai_seller_advisor_params.ajax_url, {
            action: 'wp_ai_seller_advisor_mark_converted',
            session_id: sessionId,
            nonce: wp_ai_seller_advisor_params.nonce
        }, function(response) {
            if (response.success) {
                console.log('Conversion marked successfully');
            } else {
                console.log('Error marking conversion: ' + response.data.error);
            }
        });
    };
});