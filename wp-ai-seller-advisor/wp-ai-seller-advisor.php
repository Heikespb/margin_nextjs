<?php
/**
 * Plugin Name: WP AI Seller Advisor
 * Description: A WordPress plugin for an AI-powered sales consultant that helps customers and captures leads.
 * Version: 1.0.0
 * Author: Your Name
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('WP_AI_SELLER_ADVISOR_VERSION', '1.0.0');
define('WP_AI_SELLER_ADVISOR_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WP_AI_SELLER_ADVISOR_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include required files
require_once WP_AI_SELLER_ADVISOR_PLUGIN_DIR . 'includes/class-database.php';
require_once WP_AI_SELLER_ADVISOR_PLUGIN_DIR . 'includes/class-api.php';
require_once WP_AI_SELLER_ADVISOR_PLUGIN_DIR . 'includes/class-admin.php';
require_once WP_AI_SELLER_ADVISOR_PLUGIN_DIR . 'includes/class-frontend.php';

/**
 * Main plugin class
 */
class WP_AI_Seller_Advisor {

    /**
     * Constructor
     */
    public function __construct() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));

        add_action('init', array($this, 'init'));
        add_action('admin_init', array($this, 'register_settings'));
    }

    /**
     * Register plugin settings
     */
    public function register_settings() {
        register_setting('wp_ai_seller_advisor_settings', 'wp_ai_seller_advisor_prompt');
        register_setting('wp_ai_seller_advisor_settings', 'wp_ai_seller_advisor_custom_styles');
        register_setting('wp_ai_seller_advisor_settings', 'wp_ai_seller_advisor_widget_name');
        register_setting('wp_ai_seller_advisor_settings', 'wp_ai_seller_advisor_client_id');
    }

    /**
     * Activation hook
     */
    public function activate() {
        $database = new WP_AI_Seller_Advisor_Database();
        $database->create_tables();
        
        // Set default options
        if (false === get_option('wp_ai_seller_advisor_prompt')) {
            update_option('wp_ai_seller_advisor_prompt', 'You are a helpful sales assistant. Answer customer questions and help them find what they need.');
        }
        
        if (false === get_option('wp_ai_seller_advisor_widget_name')) {
            update_option('wp_ai_seller_advisor_widget_name', 'AI-консультант');
        }
        
        if (false === get_option('wp_ai_seller_advisor_client_id')) {
            update_option('wp_ai_seller_advisor_client_id', 1);
        }
    }

    /**
     * Deactivation hook
     */
    public function deactivate() {
        // Cleanup if needed
    }

    /**
     * Initialize the plugin
     */
    public function init() {
        // Load the database class
        $this->database = new WP_AI_Seller_Advisor_Database();
        
        // Load the API handler
        $this->api = new WP_AI_Seller_Advisor_API();
        
        // Load the admin interface
        $this->admin = new WP_AI_Seller_Advisor_Admin();
        
        // Load the frontend components
        $this->frontend = new WP_AI_Seller_Advisor_Frontend();
    }
}

// Initialize the plugin
new WP_AI_Seller_Advisor();