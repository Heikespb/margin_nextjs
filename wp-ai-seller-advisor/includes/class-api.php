<?php
if (!defined('ABSPATH')) {
    exit;
}

class WP_AI_Seller_Advisor_API {
    
    public function __construct() {
        add_action('wp_ajax_nopriv_wp_ai_seller_advisor_chat', array($this, 'handle_chat'));
        add_action('wp_ajax_wp_ai_seller_advisor_chat', array($this, 'handle_chat'));
        add_action('wp_ajax_nopriv_wp_ai_seller_advisor_mark_converted', array($this, 'mark_converted'));
        add_action('wp_ajax_wp_ai_seller_advisor_mark_converted', array($this, 'mark_converted'));
        add_action('rest_api_init', array($this, 'register_routes'));
    }

    /**
     * Register API routes for REST API
     */
    public function register_routes() {
        register_rest_route('wp-ai-seller-advisor/v1', '/send-message', array(
            'methods' => 'POST',
            'callback' => array($this, 'handle_send_message'),
            'permission_callback' => '__return_true',
        ));

        register_rest_route('wp-ai-seller-advisor/v1', '/load-history', array(
            'methods' => 'POST',
            'callback' => array($this, 'handle_load_history'),
            'permission_callback' => '__return_true',
        ));
    }

    /**
     * Handle sending a message via REST API
     */
    public function handle_send_message($request) {
        $params = $request->get_params();
        $client_id = isset($params['client_id']) ? intval($params['client_id']) : 0;
        $session_id = isset($params['session_id']) ? sanitize_text_field($params['session_id']) : '';
        $message_text = isset($params['message_text']) ? sanitize_textarea_field($params['message_text']) : '';
        $current_url = isset($params['current_url']) ? esc_url_raw($params['current_url']) : '';
        $page_title = isset($params['page_title']) ? sanitize_text_field($params['page_title']) : '';

        if (empty($client_id) || empty($session_id) || empty($message_text)) {
            return new WP_Error('missing_params', 'Client ID, Session ID, and Message are required', array('status' => 400));
        }

        // Forward request to your existing ai-handler.php
        $response = $this->call_external_ai_handler(array(
            'client_id' => $client_id,
            'session_id' => $session_id,
            'message_text' => $message_text,
            'action' => 'sendMessage',
            'current_url' => $current_url,
            'page_title' => $page_title
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        return array(
            'success' => true,
            'reply' => $response['reply']
        );
    }

    /**
     * Handle loading chat history via REST API
     */
    public function handle_load_history($request) {
        $params = $request->get_params();
        $client_id = isset($params['client_id']) ? intval($params['client_id']) : 0;
        $session_id = isset($params['session_id']) ? sanitize_text_field($params['session_id']) : '';

        if (empty($client_id) || empty($session_id)) {
            return new WP_Error('missing_params', 'Client ID and Session ID are required', array('status' => 400));
        }

        // Forward request to your existing ai-handler.php
        $response = $this->call_external_ai_handler(array(
            'client_id' => $client_id,
            'session_id' => $session_id,
            'action' => 'loadHistory'
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        return array(
            'success' => true,
            'messages' => $response
        );
    }
    
    public function handle_chat() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wp_ai_seller_advisor_nonce')) {
            wp_die('Security check failed');
        }
        
        $user_message = sanitize_textarea_field($_POST['message']);
        $session_id = sanitize_text_field($_POST['session_id']);
        
        if (empty($user_message) || empty($session_id)) {
            wp_send_json_error(array('error' => 'Missing required parameters'));
        }
        
        // Get the conversation or create a new one
        $conversation = WP_AI_Seller_Advisor_Database::get_conversation_by_session($session_id);
        
        if (!$conversation) {
            $user_id = get_current_user_id();
            $conversation_id = WP_AI_Seller_Advisor_Database::insert_conversation($session_id, $user_id);
        } else {
            $conversation_id = $conversation->id;
        }
        
        // Save user message
        WP_AI_Seller_Advisor_Database::add_message_to_conversation($conversation_id, 'user', $user_message);
        
        // Get AI response from your existing system
        $ai_response = $this->get_ai_response($user_message, $session_id);
        
        // Save AI response
        WP_AI_Seller_Advisor_Database::add_message_to_conversation($conversation_id, 'ai', $ai_response);
        
        wp_send_json_success(array(
            'response' => $ai_response,
            'timestamp' => current_time('mysql')
        ));
    }
    
    public function mark_converted() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wp_ai_seller_advisor_nonce')) {
            wp_die('Security check failed');
        }
        
        $session_id = sanitize_text_field($_POST['session_id']);
        
        if (empty($session_id)) {
            wp_send_json_error(array('error' => 'Missing session ID'));
        }
        
        // Get conversation by session ID
        $conversation = WP_AI_Seller_Advisor_Database::get_conversation_by_session($session_id);
        
        if ($conversation) {
            WP_AI_Seller_Advisor_Database::mark_conversation_converted($conversation->id);
            wp_send_json_success(array('message' => 'Conversion marked successfully'));
        } else {
            wp_send_json_error(array('error' => 'Conversation not found'));
        }
    }
    
    private function get_ai_response($user_message, $session_id) {
        // Get the configured prompt from your existing system
        $prompt = get_option('wp_ai_seller_advisor_prompt', 'You are a helpful sales assistant. Answer customer questions and help them find what they need.');
        
        // In a real implementation, you would connect to your central AI system
        // This is where we integrate with your existing ai-handler.php
        
        // Example of how you might connect to your existing system:
        $api_url = 'https://seotuz.ru/ai-handler.php'; // Your existing endpoint
        
        $response = wp_remote_post($api_url, array(
            'headers' => array(
                'Content-Type' => 'application/json',
            ),
            'body' => json_encode(array(
                'client_id' => 1, // This should be dynamic based on your client
                'session_id' => $session_id,
                'message_text' => $user_message,
                'action' => 'sendMessage',
                'current_url' => home_url(add_query_arg(array())), // Current page URL
                'page_title' => get_the_title() // Current page title
            )),
            'timeout' => 30
        ));
        
        if (is_wp_error($response)) {
            return 'Sorry, I\'m having trouble connecting right now. Please try again later.';
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['reply'])) {
            return $data['reply'];
        } else {
            return 'I received your message and will get back to you shortly.';
        }
    }
    
    /**
     * Call your external AI handler
     */
    private function call_external_ai_handler($data) {
        // This method allows direct integration with your existing ai-handler.php
        $api_url = 'https://seotuz.ru/ai-handler.php'; // Your existing endpoint
        
        $response = wp_remote_post($api_url, array(
            'headers' => array(
                'Content-Type' => 'application/json',
            ),
            'body' => json_encode($data),
            'timeout' => 30
        ));
        
        if (is_wp_error($response)) {
            return new WP_Error('api_error', 'Failed to connect to AI service');
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['error'])) {
            return new WP_Error('api_error', $data['error']);
        }
        
        return $data;
    }
}