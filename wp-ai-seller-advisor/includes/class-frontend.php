<?php
if (!defined('ABSPATH')) {
    exit;
}

class WP_AI_Seller_Advisor_Frontend {
    
    public function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
        add_action('wp_footer', array($this, 'render_chat_widget'));
        add_shortcode('ai_seller_advisor', array($this, 'chat_shortcode'));
    }
    
    public function enqueue_frontend_scripts() {
        // Enqueue your existing JavaScript widget
        wp_enqueue_script(
            'wp-ai-seller-advisor-widget',
            WP_AI_SELLER_ADVISOR_PLUGIN_URL . 'assets/js/consultant-widget.js',
            array(),
            WP_AI_SELLER_ADVISOR_VERSION,
            true
        );
        
        // Localize script with necessary data
        wp_localize_script('wp-ai-seller-advisor-widget', 'wp_ai_seller_advisor_params', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wp_ai_seller_advisor_nonce'),
            'session_id' => $this->get_or_create_session_id(),
            'client_id' => get_option('wp_ai_seller_advisor_client_id', 1)
        ));
    }
    
    private function get_or_create_session_id() {
        if (!session_id()) {
            @session_start();
        }
        
        if (empty($_SESSION['wp_ai_seller_advisor_session_id'])) {
            $_SESSION['wp_ai_seller_advisor_session_id'] = uniqid('wp_ai_', true);
        }
        
        return $_SESSION['wp_ai_seller_advisor_session_id'];
    }
    
    public function render_chat_widget() {
        // Only render on frontend, not in admin
        if (is_admin()) {
            return;
        }
        
        // Output the script tag for your existing widget with the required attributes
        $client_id = get_option('wp_ai_seller_advisor_client_id', 1);
        $widget_name = get_option('wp_ai_seller_advisor_widget_name', 'AI-консультант');
        
        echo '<script src="' . esc_url(WP_AI_SELLER_ADVISOR_PLUGIN_URL . 'assets/js/consultant-widget.js') . '" 
                  data-client-id="' . esc_attr($client_id) . '" 
                  data-widget-name="' . esc_attr($widget_name) . '"></script>';
    }
    
    public function chat_shortcode($atts) {
        $atts = shortcode_atts(array(
            'client_id' => get_option('wp_ai_seller_advisor_client_id', 1),
            'widget_name' => get_option('wp_ai_seller_advisor_widget_name', 'AI-консультант')
        ), $atts);
        
        // Output the script tag for your existing widget with shortcode attributes
        ob_start();
        ?>
        <script src="<?php echo esc_url(WP_AI_SELLER_ADVISOR_PLUGIN_URL . 'assets/js/consultant-widget.js'); ?>" 
                data-client-id="<?php echo esc_attr($atts['client_id']); ?>" 
                data-widget-name="<?php echo esc_attr($atts['widget_name']); ?>"></script>
        <?php
        return ob_get_clean();
    }
}