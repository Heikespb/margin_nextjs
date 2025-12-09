// Файл: /public_html/seotuz.ru/consultant-widget.js - ВЕРСИЯ С ИЗОЛИРОВАННЫМИ СТИЛЯМИ

(() => {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeChat);
    } else {
        initializeChat();
    }

    function initializeChat() {
        // ----- БЛОК 1: ИНИЦИАЛИЗАЦИЯ -----
        const scriptTag = document.currentScript;
        const clientId = scriptTag ? scriptTag.getAttribute('data-client-id') : null;
        if (!clientId) {
            console.error('AI Widget: Атрибут data-client-id не найден.');
            return;
        }

        const widgetNameAttribute = scriptTag ? scriptTag.getAttribute('data-widget-name') : 'AI-консультант';
        const finalWidgetName = widgetNameAttribute || 'AI-консультант';
        
        injectMarkupAndStyles(clientId, finalWidgetName);
        
        const chatToggle = document.getElementById("chat-toggle");
        const chatWidget = document.getElementById("chat-widget");
        const chatMessages = document.getElementById("chat-messages");
        const userInput = document.getElementById("user-input");
        const sendBtn = document.getElementById("send-btn");

        // ----- БЛОК 2: ЛОГИКА СЕССИЙ (с сохранением истории) -----
        function getSessionId() {
            try {
                const urlParams = new URLSearchParams(window.location.search);
                let sid = urlParams.get('session_id');
                if (sid) {
                    localStorage.setItem(`chat_session_id_${clientId}`, sid);
                    return sid;
                }
                sid = localStorage.getItem(`chat_session_id_${clientId}`);
                if (!sid) {
                    sid = Date.now().toString(36) + Math.random().toString(36).substr(2);
                    localStorage.setItem(`chat_session_id_${clientId}`, sid);
                }
                return sid;
            } catch (e) {
                console.error("Не удалось получить доступ к хранилищу.", e);
                return 'fallback_session_' + Date.now().toString(36);
            }
        }
        const sessionId = getSessionId();

        // ----- Логика автооткрытия чата -----
        try {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('open_chat') === '1') {
                chatWidget.classList.add("chat-open");
            }
        } catch(e) { console.error("Ошибка при проверке URL для автооткрытия чата:", e); }
        
        // ----- БЛОК 3: ФУНКЦИИ ОТОБРАЖЕНИЯ (ИЗМЕНЕНЫ) -----
        function scrollToBottom() {
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        function addMessageToUI(sender, text) {
            const messageDiv = document.createElement("div");
            // ИСПОЛЬЗУЕМ НОВЫЕ, УНИКАЛЬНЫЕ КЛАССЫ
            messageDiv.classList.add("ai-widget-message", `ai-widget-${sender}`);

            if (sender === 'user') {
                messageDiv.textContent = text;
            } else {
                const tempContainer = document.createElement('div');
                tempContainer.innerHTML = text;
                const links = tempContainer.getElementsByTagName('a');
                for (let link of links) {
                    const url = new URL(link.href);
                    url.searchParams.set('session_id', sessionId);
                    link.href = url.toString();
                }
                messageDiv.innerHTML = tempContainer.innerHTML;
            }
            chatMessages.appendChild(messageDiv);
            scrollToBottom();
        }
        
        function showTypingIndicator() {
            const typingEl = document.createElement("div");
            // ИСПОЛЬЗУЕМ НОВЫЙ, УНИКАЛЬНЫЙ ID И КЛАССЫ
            typingEl.id = "ai-widget-typing-indicator";
            typingEl.className = "ai-widget-message ai-widget-bot";
            typingEl.innerHTML = `<div class="ai-widget-typing"><div class="ai-widget-dot"></div><div class="ai-widget-dot"></div><div class="ai-widget-dot"></div></div>`;
            chatMessages.appendChild(typingEl);
            scrollToBottom();
        }

        function removeTypingIndicator() {
            // ИСПОЛЬЗУЕМ НОВЫЙ, УНИКАЛЬНЫЙ ID
            const typingEl = document.getElementById("ai-widget-typing-indicator");
            if (typingEl) typingEl.remove();
        }

        // ----- БЛОК 4: ВЗАИМОДЕЙСТВИЕ С СЕРВЕРОМ (без изменений) -----
        async function handleSendMessage() {
            const userMessage = userInput.value.trim();
            if (!userMessage) return;

            userInput.disabled = true;
            sendBtn.disabled = true;

            let pageTitle = '';
            try {
                const h1Element = document.querySelector('h1');
                if (h1Element) { pageTitle = h1Element.innerText.trim(); }
            } catch (e) { /* Игнорируем ошибку */ }
            const currentUrl = window.location.href;
            
            addMessageToUI("user", userMessage);
            userInput.value = "";
            showTypingIndicator();

            try {
                const response = await fetch('https://seotuz.ru/ai-handler.php ', {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ client_id: clientId, session_id: sessionId, message_text: userMessage, action: 'sendMessage', current_url: currentUrl, page_title: pageTitle })
                });
                if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                const data = await response.json();
                if (data.error) throw new Error(data.error);
                if (data.reply) { addMessageToUI("bot", data.reply); }
            } catch (error) {
                console.error("Ошибка при получении ответа от AI:", error);
                addMessageToUI("bot", "Извините, произошла техническая ошибка.");
            } finally {
                removeTypingIndicator();
                userInput.disabled = false;
                sendBtn.disabled = false;
            }
        }

        async function loadHistory() {
            try {
                const response = await fetch('https://seotuz.ru/ai-handler.php ', { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ client_id: clientId, session_id: sessionId, action: 'loadHistory' }) });
                const messages = await response.json();
                if (messages.error) throw new Error(messages.error);
                chatMessages.innerHTML = "";
                messages.forEach(msg => addMessageToUI(msg.sender, msg.message));
            } catch (error) { console.error("Ошибка загрузки истории:", error); }
        }

        // ----- БЛОК 5: ОБРАБОТЧИКИ СОБЫТИЙ (без изменений) -----
        chatToggle.addEventListener("click", () => {
            chatWidget.classList.toggle("chat-open");
            if (chatWidget.classList.contains("chat-open") && chatMessages.children.length === 0) {
                loadHistory();
            }
        });
        
        if (chatWidget.classList.contains("chat-open")) {
            loadHistory();
        }

        sendBtn.addEventListener("click", handleSendMessage);
        userInput.addEventListener("keypress", (e) => {
            if (e.key === "Enter") {
                e.preventDefault();
                handleSendMessage();
            }
        });
    }

    // ----- Вспомогательная функция для внедрения HTML и CSS (ИЗМЕНЕНА) -----
    function injectMarkupAndStyles(id_from_init, name_from_init) {
        // ВНЕДРЯЕМ СТИЛИ С УНИКАЛЬНЫМИ ПРЕФИКСАМИ
        const styles = `
            #chat-toggle { position: fixed; bottom: 20px; right: 20px; z-index: 999; width: 60px; height: 60px; background-color: #20686c; border-radius: 25px 25px 5px 25px; background-image: url('https://seotuz.ru/assets/images/ai-icon.png '); background-size: 40px 40px; background-position: center; background-repeat: no-repeat; text-indent: -9999px; overflow: hidden; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2); cursor: pointer; transition: all 0.2s ease-in-out; }
            #chat-toggle:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.25); }
            #chat-widget { position: fixed; bottom: 90px; right: 20px; width: 550px; max-width: 90%; height: 500px; max-height: 80vh; background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); display: flex; flex-direction: column; overflow: hidden; z-index: 9998; transform: scale(0.8) translateY(20px); opacity: 0; visibility: hidden; transition: all 0.3s ease-in-out; transform-origin: bottom right; }
            #chat-widget.chat-open { transform: scale(1) translateY(0); opacity: 1; visibility: visible; }
            #chat-header { background-color: #20686c; color: white; padding: 15px; font-family: "Plus Jakarta Sans", sans-serif; font-weight: 700; font-size: 18px; text-align: center; }
            #chat-messages { flex-grow: 1; padding: 15px; overflow-y: auto; background-color: #f9f9f9; display: flex; flex-direction: column; }
            
            /* ИСПОЛЬЗУЕМ НОВЫЕ, УНИКАЛЬНЫЕ КЛАССЫ */
            .ai-widget-message { margin-bottom: 12px; padding: 8px 12px; border-radius: 18px; max-width: 85%; line-height: 1.4; font-family: "DM Sans", sans-serif; font-size: 15px; word-wrap: break-word; }
            .ai-widget-message.ai-widget-user { background-color: #fe982a; color: white; border-bottom-right-radius: 4px; align-self: flex-end; }
            .ai-widget-message.ai-widget-bot { background-color: #e9ecef; color: #333; border-bottom-left-radius: 4px; align-self: flex-start; }
            .ai-widget-message.ai-widget-bot a { color: #007bff; text-decoration: underline; }
            .ai-widget-message.ai-widget-bot a:hover { color: #0056b3; }
            
            #chat-input-area { display: flex; border-top: 1px solid #ddd; padding: 10px; background: #fff; }
            #user-input { flex-grow: 1; border: 1px solid #ccc; border-radius: 20px; padding: 10px 15px; font-size: 15px; outline: none; }
            #send-btn { background-color: #fe982a; color: white; border: none; border-radius: 50%; width: 40px; height: 40px; margin-left: 10px; cursor: pointer; font-size: 18px; display: flex; align-items: center; justify-content: center; }
            
            /* СТИЛИ ДЛЯ ИНДИКАТОРА ПЕЧАТИ ТАКЖЕ С НОВЫМИ КЛАССАМИ */
            .ai-widget-typing { display: inline-flex; gap: 4px; align-items: center; padding: 5px; }
            .ai-widget-typing .ai-widget-dot { width: 6px; height: 6px; background: #333; border-radius: 50%; animation: ai-widget-blink 1.4s infinite both; }
            .ai-widget-typing .ai-widget-dot:nth-child(1) { animation-delay: 0s; }
            .ai-widget-typing .ai-widget-dot:nth-child(2) { animation-delay: 0.2s; }
            .ai-widget-typing .ai-widget-dot:nth-child(3) { animation-delay: 0.4s; }
            @keyframes ai-widget-blink { 0%, 80%, 100% { opacity: .2; } 40% { opacity: 1; } }
        `;
         const styleSheet = document.createElement("style");
        styleSheet.innerText = styles;
        document.head.appendChild(styleSheet);
    
        if (!document.getElementById('chat-widget')) {
            const chatContainer = document.createElement('div');
            if(id_from_init) { chatContainer.id = `ai-widget-container-${id_from_init}`; }
            chatContainer.innerHTML = `
                <div id="chat-toggle"></div>
                <div id="chat-widget"> 
                  <div id="chat-header">${name_from_init}</div> 
                  <div id="chat-messages"></div>
                  <div id="chat-input-area">
                    <input id="user-input" placeholder="Напишите сообщение..." />
                    <button id="send-btn">➤</button>
                  </div>
                </div>
            `;
            document.body.appendChild(chatContainer);
        }
    }
})();