<?php
if (!defined('ABSPATH')) {
    exit;
}

class WP_AI_Seller_Advisor_Database {
    
    public static function create_tables() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'ai_seller_advisor_conversations';
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) DEFAULT NULL,
            session_id varchar(255) NOT NULL,
            user_message text,
            ai_response text,
            converted tinyint(1) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY session_id (session_id),
            KEY user_id (user_id),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        
        // Create table for conversation messages
        $messages_table_name = $wpdb->prefix . 'ai_seller_advisor_messages';
        
        $sql_messages = "CREATE TABLE $messages_table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            conversation_id mediumint(9) NOT NULL,
            sender ENUM('user', 'ai') NOT NULL,
            message text NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY conversation_id (conversation_id),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        dbDelta($sql_messages);
    }
    
    public static function insert_conversation($session_id, $user_id = null) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'ai_seller_advisor_conversations';
        
        $wpdb->insert(
            $table_name,
            array(
                'session_id' => $session_id,
                'user_id' => $user_id,
            ),
            array(
                '%s',
                '%d'
            )
        );
        
        return $wpdb->insert_id;
    }
    
    public static function add_message_to_conversation($conversation_id, $sender, $message) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'ai_seller_advisor_messages';
        
        $wpdb->insert(
            $table_name,
            array(
                'conversation_id' => $conversation_id,
                'sender' => $sender,
                'message' => $message,
            ),
            array(
                '%d',
                '%s',
                '%s'
            )
        );
        
        return $wpdb->insert_id;
    }
    
    public static function mark_conversation_converted($conversation_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'ai_seller_advisor_conversations';
        
        $wpdb->update(
            $table_name,
            array('converted' => 1),
            array('id' => $conversation_id),
            array('%d'),
            array('%d')
        );
    }
    
    public static function get_conversation_by_session($session_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'ai_seller_advisor_conversations';
        $messages_table = $wpdb->prefix . 'ai_seller_advisor_messages';
        
        $conversation = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $table_name WHERE session_id = %s ORDER BY created_at DESC LIMIT 1",
                $session_id
            )
        );
        
        if ($conversation) {
            $messages = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM $messages_table WHERE conversation_id = %d ORDER BY created_at ASC",
                    $conversation->id
                )
            );
            $conversation->messages = $messages;
        }
        
        return $conversation;
    }
}