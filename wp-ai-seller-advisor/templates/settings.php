<div class="wrap">
    <h1>AI Seller Advisor Settings</h1>
    
    <form method="post" action="options.php">
        <?php settings_fields('wp_ai_seller_advisor_settings'); ?>
        <?php do_settings_sections('wp-ai-seller-advisor-settings'); ?>
        
        <table class="form-table">
            <tr>
                <th scope="row">Client ID</th>
                <td>
                    <input type="number" name="wp_ai_seller_advisor_client_id" id="wp_ai_seller_advisor_client_id" value="<?php echo esc_attr(get_option('wp_ai_seller_advisor_client_id', 1)); ?>" class="regular-text" />
                    <p class="description">Your client ID in the central management system. Default is 1.</p>
                </td>
            </tr>
            <tr>
                <th scope="row">Widget Name</th>
                <td>
                    <input type="text" name="wp_ai_seller_advisor_widget_name" id="wp_ai_seller_advisor_widget_name" value="<?php echo esc_attr(get_option('wp_ai_seller_advisor_widget_name', 'AI-консультант')); ?>" class="regular-text" />
                    <p class="description">The name displayed on the chat widget.</p>
                </td>
            </tr>
            <tr>
                <th scope="row">AI Prompt</th>
                <td>
                    <textarea name="wp_ai_seller_advisor_prompt" id="wp_ai_seller_advisor_prompt" rows="10" cols="50" class="large-text"><?php echo esc_textarea(get_option('wp_ai_seller_advisor_prompt', 'You are a helpful sales assistant. Answer customer questions and help them find what they need.')); ?></textarea>
                    <p class="description">Define how your AI assistant should behave and respond to customers.</p>
                </td>
            </tr>
            <tr>
                <th scope="row">Custom Styles</th>
                <td>
                    <textarea name="wp_ai_seller_advisor_custom_styles" id="wp_ai_seller_advisor_custom_styles" rows="10" cols="50" class="large-text"><?php echo esc_textarea(get_option('wp_ai_seller_advisor_custom_styles', '')); ?></textarea>
                    <p class="description">Add custom CSS to style the chat widget.</p>
                </td>
            </tr>
        </table>
        
        <?php submit_button(); ?>
    </form>
    
    <h2>Manual Settings Update</h2>
    <div id="manual-prompt-update">
        <h3>Prompt</h3>
        <textarea id="manual-prompt-textarea" rows="10" cols="50" class="large-text" placeholder="Enter your AI prompt here..."><?php echo esc_textarea(get_option('wp_ai_seller_advisor_prompt', 'You are a helpful sales assistant. Answer customer questions and help them find what they need.')); ?></textarea>
        <p><button id="save-prompt-btn" class="button button-primary">Save Prompt</button></p>
    </div>
    
    <div id="manual-styles-update">
        <h3>Custom Styles</h3>
        <textarea id="manual-styles-textarea" rows="10" cols="50" class="large-text" placeholder="Enter your custom CSS here..."><?php echo esc_textarea(get_option('wp_ai_seller_advisor_custom_styles', '')); ?></textarea>
        <p><button id="save-styles-btn" class="button button-primary">Save Styles</button></p>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Manual prompt update
    $('#save-prompt-btn').on('click', function() {
        var prompt = $('#manual-prompt-textarea').val();
        
        $.post(ajaxurl, {
            action: 'save_ai_prompt',
            prompt: prompt,
            nonce: wp_ai_seller_advisor_ajax.nonce
        }, function(response) {
            if (response.success) {
                alert('Prompt saved successfully!');
            } else {
                alert('Error saving prompt: ' + response.data);
            }
        });
    });
    
    // Manual styles update
    $('#save-styles-btn').on('click', function() {
        var styles = $('#manual-styles-textarea').val();
        
        $.post(ajaxurl, {
            action: 'save_custom_styles',
            styles: styles,
            nonce: wp_ai_seller_advisor_ajax.nonce
        }, function(response) {
            if (response.success) {
                alert('Styles saved successfully!');
                
                // Update the custom styles on the page
                if ($('#wp-ai-seller-advisor-custom-styles').length) {
                    $('#wp-ai-seller-advisor-custom-styles').html(styles);
                } else {
                    $('head').append('<style id="wp-ai-seller-advisor-custom-styles">' + styles + '</style>');
                }
            } else {
                alert('Error saving styles: ' + response.data);
            }
        });
    });
});
</script>