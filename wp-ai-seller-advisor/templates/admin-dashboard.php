<div class="wrap">
    <h1>AI Seller Advisor Dashboard</h1>
    
    <div class="dashboard-widgets">
        <div class="widget-card">
            <h3>Total Conversations</h3>
            <p id="total-conversations">Loading...</p>
        </div>
        
        <div class="widget-card">
            <h3>Conversions</h3>
            <p id="total-conversions">Loading...</p>
        </div>
        
        <div class="widget-card">
            <h3>Conversion Rate</h3>
            <p id="conversion-rate">Loading...</p>
        </div>
    </div>
    
    <div class="quick-actions">
        <a href="<?php echo admin_url('admin.php?page=wp-ai-seller-advisor-settings'); ?>" class="button button-primary">Manage Settings</a>
        <a href="<?php echo admin_url('admin.php?page=wp-ai-seller-advisor-conversations'); ?>" class="button">View Conversations</a>
        <a href="<?php echo admin_url('admin.php?page=wp-ai-seller-advisor-stats'); ?>" class="button">View Statistics</a>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Load stats on page load
    loadStats();
    
    function loadStats() {
        $.post(ajaxurl, {
            action: 'get_conversation_stats',
            nonce: wp_ai_seller_advisor_ajax.nonce
        }, function(response) {
            if (response.success) {
                $('#total-conversations').text(response.data.total_conversations);
                $('#total-conversions').text(response.data.conversions);
                $('#conversion-rate').text(response.data.conversion_rate + '%');
            }
        });
    }
});
</script>

<style>
.dashboard-widgets {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.widget-card {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    text-align: center;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

.widget-card h3 {
    margin-top: 0;
    color: #23282d;
}

.widget-card p {
    font-size: 2em;
    font-weight: bold;
    margin: 10px 0;
    color: #0073aa;
}

.quick-actions {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    text-align: center;
}

.quick-actions .button {
    margin: 0 10px 10px 0;
}
</style>