<div class="wrap">
    <h1>AI Seller Advisor Statistics</h1>
    
    <div class="stats-container">
        <div class="stats-cards">
            <div class="stat-card">
                <h3>Total Conversations</h3>
                <p id="stat-total-conversations">0</p>
            </div>
            
            <div class="stat-card">
                <h3>Conversions</h3>
                <p id="stat-conversions">0</p>
            </div>
            
            <div class="stat-card">
                <h3>Conversion Rate</h3>
                <p id="stat-conversion-rate">0%</p>
            </div>
            
            <div class="stat-card">
                <h3>Unique Sessions</h3>
                <p id="stat-unique-sessions">0</p>
            </div>
        </div>
        
        <div class="charts-section">
            <div class="chart-container">
                <h3>Conversations Over Time</h3>
                <canvas id="conversationsChart" width="400" height="200"></canvas>
            </div>
            
            <div class="chart-container">
                <h3>Conversion Rate by Period</h3>
                <canvas id="conversionRateChart" width="400" height="200"></canvas>
            </div>
        </div>
        
        <div class="detailed-stats">
            <h3>Detailed Statistics</h3>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Conversations</th>
                        <th>Conversions</th>
                        <th>Conversion Rate</th>
                    </tr>
                </thead>
                <tbody id="detailed-stats-tbody">
                    <tr><td colspan="4">Loading statistics...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                $('#stat-total-conversations').text(response.data.total_conversations);
                $('#stat-conversions').text(response.data.conversions);
                $('#stat-conversion-rate').text(response.data.conversion_rate + '%');
                
                // For now, we'll set unique sessions equal to total conversations
                // In a real implementation, this would be calculated separately
                $('#stat-unique-sessions').text(response.data.total_conversations);
            }
        });
        
        // Load detailed stats
        loadDetailedStats();
    }
    
    function loadDetailedStats() {
        // In a real implementation, this would fetch detailed stats from the server
        // For now, we'll simulate data
        let detailedStats = [
            {date: '2023-01-01', conversations: 15, conversions: 3, conversion_rate: '20.00'},
            {date: '2023-01-02', conversations: 22, conversions: 5, conversion_rate: '22.73'},
            {date: '2023-01-03', conversations: 18, conversions: 4, conversion_rate: '22.22'},
            {date: '2023-01-04', conversations: 30, conversions: 8, conversion_rate: '26.67'},
            {date: '2023-01-05', conversations: 25, conversions: 6, conversion_rate: '24.00'},
        ];
        
        let tbody = $('#detailed-stats-tbody');
        tbody.empty();
        
        $.each(detailedStats, function(index, stat) {
            let row = `
                <tr>
                    <td>${stat.date}</td>
                    <td>${stat.conversations}</td>
                    <td>${stat.conversions}</td>
                    <td>${stat.conversion_rate}%</td>
                </tr>
            `;
            tbody.append(row);
        });
        
        // Initialize charts with simulated data
        initCharts(detailedStats);
    }
    
    function initCharts(data) {
        // Prepare data for charts
        const dates = data.map(item => item.date);
        const conversations = data.map(item => item.conversations);
        const conversions = data.map(item => item.conversions);
        const conversionRates = data.map(item => parseFloat(item.conversion_rate));
        
        // Conversations chart
        const ctx1 = document.getElementById('conversationsChart').getContext('2d');
        new Chart(ctx1, {
            type: 'line',
            data: {
                labels: dates,
                datasets: [{
                    label: 'Conversations',
                    data: conversations,
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    tension: 0.1
                }, {
                    label: 'Conversions',
                    data: conversions,
                    borderColor: 'rgb(255, 99, 132)',
                    backgroundColor: 'rgba(255, 99, 132, 0.2)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
        
        // Conversion rate chart
        const ctx2 = document.getElementById('conversionRateChart').getContext('2d');
        new Chart(ctx2, {
            type: 'bar',
            data: {
                labels: dates,
                datasets: [{
                    label: 'Conversion Rate %',
                    data: conversionRates,
                    borderColor: 'rgb(53, 162, 235)',
                    backgroundColor: 'rgba(53, 162, 235, 0.5)',
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }
});
</script>

<style>
.stats-container {
    margin-top: 20px;
}

.stats-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    text-align: center;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

.stat-card h3 {
    margin-top: 0;
    color: #23282d;
    font-size: 14px;
    font-weight: 500;
}

.stat-card p {
    font-size: 2em;
    font-weight: bold;
    margin: 10px 0;
    color: #0073aa;
}

.charts-section {
    display: grid;
    grid-template-columns: 1fr;
    gap: 30px;
    margin-bottom: 30px;
}

.chart-container {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

.chart-container h3 {
    margin-top: 0;
    color: #23282d;
}

.detailed-stats {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

.detailed-stats h3 {
    margin-top: 0;
    color: #23282d;
}

@media (min-width: 960px) {
    .charts-section {
        grid-template-columns: 1fr 1fr;
    }
}
</style>