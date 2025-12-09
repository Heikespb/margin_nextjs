jQuery(document).ready(function($) {
    // Admin functionality for AI Seller Advisor
    
    // Load stats on page load for dashboard
    if (jQuery('.wrap h1:contains("AI Seller Advisor Dashboard")').length > 0) {
        loadDashboardStats();
    }
    
    function loadDashboardStats() {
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
    
    // Manual prompt update in settings
    if ($('#save-prompt-btn').length) {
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
    }
    
    // Manual styles update in settings
    if ($('#save-styles-btn').length) {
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
    }
    
    // Conversations page functionality
    if (jQuery('.wrap h1:contains("AI Seller Advisor Conversations")').length > 0) {
        let currentPage = 1;
        
        // Load conversations on page load
        loadConversations(currentPage);
        
        function loadConversations(page) {
            $.post(ajaxurl, {
                action: 'get_conversations',
                page: page,
                nonce: wp_ai_seller_advisor_ajax.nonce
            }, function(response) {
                if (response.success) {
                    renderConversations(response.data.conversations, response.data);
                }
            });
        }
        
        function renderConversations(conversations, paginationData) {
            let tbody = $('#conversations-tbody');
            tbody.empty();
            
            if (conversations.length === 0) {
                tbody.append('<tr><td colspan="6">No conversations found.</td></tr>');
                return;
            }
            
            $.each(conversations, function(index, conversation) {
                let status = conversation.converted == 1 ? '<span class="status-converted">Converted</span>' : '<span class="status-not-converted">Not Converted</span>';
                let row = `
                    <tr data-id="${conversation.id}">
                        <td>${conversation.id}</td>
                        <td>${conversation.session_id.substring(0, 10)}...</td>
                        <td>${conversation.user_id || 'Guest'}</td>
                        <td>${status}</td>
                        <td>${conversation.created_at}</td>
                        <td>
                            <button class="button view-conversation-btn" data-id="${conversation.id}">View</button>
                            ${conversation.converted == 0 ? `<button class="button mark-converted-btn" data-id="${conversation.id}">Mark Converted</button>` : ''}
                        </td>
                    </tr>
                `;
                tbody.append(row);
            });
            
            // Add pagination
            renderPagination(paginationData);
            
            // Bind events
            $('.view-conversation-btn').on('click', function() {
                let id = $(this).data('id');
                viewConversation(id);
            });
            
            $('.mark-converted-btn').on('click', function() {
                let id = $(this).data('id');
                markConverted(id);
            });
        }
        
        function renderPagination(paginationData) {
            let paginationHtml = `
                <div class="tablenav-pages">
                    <span class="displaying-num">${paginationData.total} items</span>
                    <span class="pagination-links">
                        ${paginationData.current_page > 1 ? `<a class="first-page button" href="#" data-page="1">«</a> <a class="prev-page button" href="#" data-page="${paginationData.current_page - 1}">‹</a>` : '<span class="button disabled">«</span> <span class="button disabled">‹</span>'}
                        <span class="paging-input">
                            <input class="current-page" id="current-page-selector" type="text" name="paged" value="${paginationData.current_page}" size="3">
                            of <span class="total-pages">${paginationData.pages}</span>
                        </span>
                        ${paginationData.current_page < paginationData.pages ? `<a class="next-page button" href="#" data-page="${paginationData.current_page + 1}">›</a> <a class="last-page button" href="#" data-page="${paginationData.pages}">»</a>` : '<span class="button disabled">›</span> <span class="button disabled">»</span>'}
                    </span>
                </div>
            `;
            
            $('#conversations-pagination').html(paginationHtml);
            $('#conversations-pagination-bottom').html(paginationHtml);
            
            // Bind pagination events
            $('.first-page, .prev-page, .next-page, .last-page').on('click', function(e) {
                e.preventDefault();
                let page = $(this).data('page');
                if (page) {
                    currentPage = parseInt(page);
                    loadConversations(currentPage);
                }
            });
            
            $('#current-page-selector').on('change', function() {
                let page = parseInt($(this).val());
                if (page >= 1 && page <= paginationData.pages) {
                    currentPage = page;
                    loadConversations(currentPage);
                }
            });
        }
        
        function viewConversation(id) {
            // In a real implementation, you would fetch the full conversation details
            // For now, we'll just show a message
            $('#conversation-detail-content').html('<p>Loading conversation details...</p>');
            
            // Find the conversation in the current list
            let conversationRow = $(`.view-conversation-btn[data-id="${id}"]`).closest('tr');
            let sessionId = conversationRow.find('td:nth-child(2)').text();
            
            $('#conversation-detail-content').html(`
                <h3>Session: ${sessionId}</h3>
                <p>This is where conversation details would be displayed. In a real implementation, this would show the full conversation history between the user and AI.</p>
                <div class="conversation-messages">
                    <!-- Messages would be loaded here -->
                </div>
            `);
        }
        
        function markConverted(id) {
            if (confirm('Are you sure you want to mark this conversation as converted?')) {
                $.post(ajaxurl, {
                    action: 'wp_ai_seller_advisor_mark_converted',
                    session_id: $(`.mark-converted-btn[data-id="${id}"]`).closest('tr').find('td:nth-child(2)').text().replace('...', ''),
                    nonce: wp_ai_seller_advisor_ajax.nonce
                }, function(response) {
                    if (response.success) {
                        alert('Conversation marked as converted!');
                        loadConversations(currentPage);
                    } else {
                        alert('Error: ' + response.data.error);
                    }
                });
            }
        }
    }
    
    // Statistics page functionality
    if (jQuery('.wrap h1:contains("AI Seller Advisor Statistics")').length > 0) {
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
            if (document.getElementById('conversationsChart')) {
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
            }
            
            // Conversion rate chart
            if (document.getElementById('conversionRateChart')) {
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
        }
    }
});