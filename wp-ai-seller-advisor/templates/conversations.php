<div class="wrap">
    <h1>AI Seller Advisor Conversations</h1>
    
    <div class="chat-admin-container">
        <div class="header">
            <h1>Панель просмотра диалогов</h1>
        </div>
        <div class="main-container">
            <div class="dialogues-list">
                <h2>Диалоги</h2>
                <div id="conversations-pagination" class="pagination"></div>
                <div id="dialogues-content">
                    <p>Loading dialogues...</p>
                </div>
                <div id="conversations-pagination-bottom" class="pagination"></div>
            </div>
            <div class="chat-view">
                <h2>Диалог</h2>
                <div id="chat-detail-content">
                    <h3>Выберите диалог из списка слева.</h3>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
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
        let container = $('#dialogues-content');
        container.empty();
        
        if (conversations.length === 0) {
            container.append('<p>Нет диалогов.</p>');
            return;
        }
        
        $.each(conversations, function(index, conversation) {
            let status = conversation.converted == 1 ? '<span style="color: green;">(Конверсия)</span>' : '<span style="color: orange;">(Без конверсии)</span>';
            let row = `
                <a href="#" class="dialogue-item" data-id="${conversation.id}">
                    <b>Диалог от ${conversation.created_at}</b><br>
                    <small>${status} | ID: ${conversation.session_id.substring(0, 10)}...</small>
                </a>
            `;
            container.append(row);
        });
        
        // Add pagination
        renderPagination(paginationData);
        
        // Bind events
        $('.dialogue-item').on('click', function(e) {
            e.preventDefault();
            let id = $(this).data('id');
            viewConversation(id);
        });
    }
    
    function renderPagination(paginationData) {
        let paginationHtml = `
            <div class="tablenav-pages">
                <span class="displaying-num">${paginationData.total} диалогов</span>
                <span class="pagination-links">
                    ${paginationData.current_page > 1 ? `<a class="first-page button" href="#" data-page="1">«</a> <a class="prev-page button" href="#" data-page="${paginationData.current_page - 1}">‹</a>` : '<span class="button disabled">«</span> <span class="button disabled">‹</span>'}
                    <span class="paging-input">
                        <input class="current-page" id="current-page-selector" type="text" name="paged" value="${paginationData.current_page}" size="3">
                        из <span class="total-pages">${paginationData.pages}</span>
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
        // Find the conversation in the current list to get session ID
        let conversationRow = $(`.dialogue-item[data-id="${id}"]`);
        let sessionId = conversationRow.find('small').text().split(' | ID: ')[1].replace('...', '');
        
        // For now, we'll show a message since we don't have the actual messages in the DB
        // In a real implementation, you would fetch the messages from your central system
        $('#chat-detail-content').html(`
            <h3>Сессия: ${sessionId}</h3>
            <p>Для просмотра полной истории диалога, система должна подключиться к вашему центральному хранилищу сообщений.</p>
            <div id="conversation-messages-container">
                <!-- Messages would be loaded here -->
                <p>В реальной системе здесь отображалась бы история сообщений для этой сессии.</p>
            </div>
        `);
    }
});
</script>

<style>
body {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    margin: 0;
    background-color: #f4f6f9;
}

.chat-admin-container {
    display: flex;
    flex-direction: column;
}

.main-container {
    display: flex;
    height: 70vh;
    margin-top: 20px;
}

.header {
    background: #fff;
    padding: 10px 20px;
    border-bottom: 1px solid #ddd;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.dialogues-list {
    flex: 0 0 350px;
    background: #fff;
    border-right: 1px solid #ddd;
    overflow-y: auto;
    padding: 10px;
}

.chat-view {
    flex-grow: 1;
    padding: 20px;
    overflow-y: auto;
    background: #fff;
    margin-left: 10px;
}

.dialogues-list a {
    display: block;
    padding: 15px;
    text-decoration: none;
    color: #333;
    border-bottom: 1px solid #eee;
    cursor: pointer;
}

.dialogues-list a:hover {
    background-color: #f0f0f0;
}

.message {
    margin-bottom: 15px;
    padding: 10px 15px;
    border-radius: 18px;
    max-width: 70%;
    line-height: 1.4;
}

.user {
    background-color: #007bff;
    color: white;
    margin-left: auto;
}

.bot {
    background-color: #e9ecef;
    color: #333;
    margin-right: auto;
}

.message small {
    display: block;
    font-size: 0.75em;
    color: #a0a0a0;
    margin-top: 5px;
}

.user small {
    color: #cce5ff;
}

.pagination {
    margin: 10px 0;
}

@media (max-width: 768px) {
    .main-container {
        flex-direction: column;
        height: auto;
    }
    
    .dialogues-list {
        flex: none;
        height: 300px;
    }
    
    .chat-view {
        margin-left: 0;
        margin-top: 10px;
    }
}
</style>