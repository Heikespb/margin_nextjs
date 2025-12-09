<?php
if (!defined('ABSPATH')) {
    exit;
}

class WP_AI_Seller_Advisor_Admin {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'admin_init'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_ajax_save_ai_prompt', array($this, 'save_ai_prompt'));
        add_action('wp_ajax_save_custom_styles', array($this, 'save_custom_styles'));
        add_action('wp_ajax_get_conversation_stats', array($this, 'get_conversation_stats'));
        add_action('wp_ajax_get_conversations', array($this, 'get_conversations'));
    }
    
    public function admin_init() {
        // Register settings
        register_setting('wp_ai_seller_advisor_settings', 'wp_ai_seller_advisor_prompt');
        register_setting('wp_ai_seller_advisor_settings', 'wp_ai_seller_advisor_custom_styles');
        register_setting('wp_ai_seller_advisor_settings', 'wp_ai_seller_advisor_widget_name');
        register_setting('wp_ai_seller_advisor_settings', 'wp_ai_seller_advisor_client_id');
    }
    
    public function add_admin_menu() {
        add_menu_page(
            'AI Seller Advisor',
            'AI Seller Advisor',
            'manage_options',
            'wp-ai-seller-advisor',
            array($this, 'admin_page'),
            'dashicons-lightbulb',
            30
        );
        
        add_submenu_page(
            'wp-ai-seller-advisor',
            'Settings',
            'Settings',
            'manage_options',
            'wp-ai-seller-advisor-settings',
            array($this, 'settings_page')
        );
        
        add_submenu_page(
            'wp-ai-seller-advisor',
            'Conversations',
            'Conversations',
            'manage_options',
            'wp-ai-seller-advisor-conversations',
            array($this, 'conversations_page')
        );
        
        add_submenu_page(
            'wp-ai-seller-advisor',
            'Statistics',
            'Statistics',
            'manage_options',
            'wp-ai-seller-advisor-stats',
            array($this, 'stats_page')
        );
    }
    
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'wp-ai-seller-advisor') !== false) {
            wp_enqueue_style(
                'wp-ai-seller-advisor-admin',
                WP_AI_SELLER_ADVISOR_PLUGIN_URL . 'assets/css/admin.css',
                array(),
                WP_AI_SELLER_ADVISOR_VERSION
            );
            
            wp_enqueue_script(
                'wp-ai-seller-advisor-admin-js',
                WP_AI_SELLER_ADVISOR_PLUGIN_URL . 'assets/js/admin.js',
                array('jquery'),
                WP_AI_SELLER_ADVISOR_VERSION,
                true
            );
            
            wp_localize_script('wp-ai-seller-advisor-admin-js', 'wp_ai_seller_advisor_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('wp_ai_seller_advisor_nonce')
            ));
        }
    }
    
    public function admin_page() {
        include WP_AI_SELLER_ADVISOR_PLUGIN_DIR . 'templates/admin-dashboard.php';
    }
    
    public function settings_page() {
        include WP_AI_SELLER_ADVISOR_PLUGIN_DIR . 'templates/settings.php';
    }
    
    public function conversations_page() {
        include WP_AI_SELLER_ADVISOR_PLUGIN_DIR . 'templates/conversations.php';
    }
    
    public function stats_page() {
        include WP_AI_SELLER_ADVISOR_PLUGIN_DIR . 'templates/statistics.php';
    }
    
    public function save_ai_prompt() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wp_ai_seller_advisor_nonce')) {
            wp_die('Security check failed');
        }
        
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $prompt = sanitize_textarea_field($_POST['prompt']);
        
        update_option('wp_ai_seller_advisor_prompt', $prompt);
        
        wp_send_json_success(array('message' => 'Prompt saved successfully'));
    }
    
    public function save_custom_styles() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wp_ai_seller_advisor_nonce')) {
            wp_die('Security check failed');
        }
        
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $styles = sanitize_textarea_field($_POST['styles']);
        
        update_option('wp_ai_seller_advisor_custom_styles', $styles);
        
        wp_send_json_success(array('message' => 'Styles saved successfully'));
    }
    
    public function get_conversation_stats() {
        global $wpdb;
        
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wp_ai_seller_advisor_nonce')) {
            wp_die('Security check failed');
        }
        
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $table_name = $wpdb->prefix . 'ai_seller_advisor_conversations';
        
        $total_conversations = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
        $conversions = $wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE converted = 1");
        
        $conversion_rate = $total_conversations > 0 ? round(($conversions / $total_conversations) * 100, 2) : 0;
        
        wp_send_json_success(array(
            'total_conversations' => intval($total_conversations),
            'conversions' => intval($conversions),
            'conversion_rate' => $conversion_rate
        ));
    }
    
    public function get_conversations() {
        global $wpdb;
        
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wp_ai_seller_advisor_nonce')) {
            wp_die('Security check failed');
        }
        
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $table_name = $wpdb->prefix . 'ai_seller_advisor_conversations';
        
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $limit = 20;
        $offset = ($page - 1) * $limit;
        
        $conversations = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table_name ORDER BY created_at DESC LIMIT %d OFFSET %d",
                $limit,
                $offset
            )
        );
        
        $total = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
        
        wp_send_json_success(array(
            'conversations' => $conversations,
            'total' => intval($total),
            'pages' => ceil($total / $limit),
            'current_page' => $page
        ));
    }
}