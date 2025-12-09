<?php
// Файл: /public_html/seotuz.ru/ai-handler.php - ФИНАЛЬНАЯ ВЕРСИЯ С МАРКИРОВКА ЛИДОВ ДЛЯ СТАТИСТИКИ

// ----- БЛОК 0: ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ -----

function decrypt_value($encrypted_value) {
    if (!defined('ENCRYPTION_KEY')) { return null; }
    if (empty($encrypted_value) || strpos($encrypted_value, '::') === false) return null;
    list($iv_b64, $encrypted) = explode('::', $encrypted_value, 2);
    if (!$iv_b64 || !$encrypted) return null;
    $iv = base64_decode($iv_b64);
    return openssl_decrypt($encrypted, 'aes-256-cbc', ENCRYPTION_KEY, 0, $iv);
}

function sendLeadToProxy($leadData, $proxyUrl, $listId) {
    if (empty($proxyUrl) || empty($listId) || empty($leadData['email'])) {
        return;
    }
    $dataToSend = [
        'name'    => $leadData['name'] ?? '',
        'email'   => $leadData['email'],
        'phone'   => $leadData['phone'] ?? '',
        'list_id' => (int)$listId
    ];
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $proxyUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($dataToSend));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_exec($ch);
    curl_close($ch);
}

// ----- БЛОК 1: КОНФИГУРАЦИЯ И CORS -----
$configPath = dirname(dirname($_SERVER['DOCUMENT_ROOT'])) . '/user/config/config.php';
if (!file_exists($configPath)) {
    http_response_code(500);
    echo json_encode(['error' => 'Critical Server Error: Main config file not found.']);
    exit();
}
require_once $configPath;
$clientsConfig = require_once 'client_config.php';

$allowed_origin = null; if (isset($_SERVER['HTTP_ORIGIN'])) { $origin = $_SERVER['HTTP_ORIGIN']; $origin_domain = preg_replace('#^https?://#', '', $origin); try { $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS); $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); $stmt = $pdo->prepare("SELECT id FROM ai_clients WHERE client_domain = ? AND is_active = 1"); $stmt->execute([$origin_domain]); if ($stmt->fetch()) { $allowed_origin = $origin; } } catch (Throwable $t) { http_response_code(500); echo json_encode(['error' => 'DB Connection failed.', 'details' => $t->getMessage()]); exit(); } } if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') { if ($allowed_origin) { header("Access-Control-Allow-Origin: " . $allowed_origin); header("Access-Control-Allow-Methods: POST, OPTIONS"); header("Access-Control-Allow-Headers: Content-Type"); http_response_code(200); } else { http_response_code(403); } exit(); } if ($allowed_origin) { header("Access-Control-Allow-Origin: " . $allowed_origin); } else { http_response_code(403); echo json_encode(['error' => 'Доступ запрещен.']); exit(); } header('Content-Type: application/json');

// ----- БЛОК 2: ОСНОВНАЯ ЛОГИКА -----
$input = json_decode(file_get_contents('php://input'), true);
if (!isset($input['client_id'], $input['session_id'], $input['action'])) { http_response_code(400); echo json_encode(['error' => 'Отсутствуют ключевые параметры.']); exit(); }
$clientId = (int)$input['client_id'];
$sessionId = $input['session_id'];
$action = $input['action'];

try {
    switch ($action) {
        case 'loadHistory':
            $stmt = $pdo->prepare("SELECT sender, message FROM chat_history WHERE client_id = ? AND session_id = ? ORDER BY timestamp ASC");
            $stmt->execute([$clientId, $sessionId]);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'sendMessage':
            $userMessage = trim($input['message_text']);
            $currentPage = $input['current_url'] ?? 'Не указана';
            $pageTitle = $input['page_title'] ?? '';
            if (empty($userMessage)) { throw new Exception('Пустое сообщение от пользователя.'); }

            $stmt = $pdo->prepare("INSERT INTO chat_history (client_id, session_id, sender, message) VALUES (?, ?, ?, ?)");
            $stmt->execute([$clientId, $sessionId, 'user', $userMessage]);

            $stmtClient = $pdo->prepare("SELECT * FROM ai_clients WHERE id = ? AND is_active = 1");
            $stmtClient->execute([$clientId]);
            $client = $stmtClient->fetch(PDO::FETCH_ASSOC);
            if (!$client) { throw new Exception('Клиент не найден или неактивен.'); }
            
            $system_prompt = $client['system_prompt'];
            $final_system_prompt = $system_prompt;

            if (strpos($system_prompt, '{{PRODUCTS_JSON}}') !== false) {
                // ... (код загрузки товаров без изменений) ...
                $telescope_category_id = '222'; $accessory_category_id = '223'; $category_to_fetch = null; $stmtHistoryForFilter = $pdo->prepare("SELECT message FROM chat_history WHERE client_id = ? AND session_id = ? AND sender = 'user' ORDER BY timestamp DESC LIMIT 5"); $stmtHistoryForFilter->execute([$clientId, $sessionId]); $full_user_context_lower = mb_strtolower(implode(' ', $stmtHistoryForFilter->fetchAll(PDO::FETCH_COLUMN)), 'UTF-8'); $telescope_keywords = ['телескоп', 'рефрактор', 'рефлектор', 'катадиоптрик']; $accessory_keywords = ['аксессуар', 'окуляр', 'штатив', 'объектив', 'адаптер', 'фильтр', 'линз']; foreach ($telescope_keywords as $keyword) { if (strpos($full_user_context_lower, $keyword) !== false) { $category_to_fetch = $telescope_category_id; break; } } if (!$category_to_fetch) { foreach ($accessory_keywords as $keyword) { if (strpos($full_user_context_lower, $keyword) !== false) { $category_to_fetch = $accessory_category_id; break; } } } $baseApiUrl = "https://shop.matesai.ru/wp-json/wc/v3/products?consumer_key=ck_a47067bfe409d3ed5ac5552db79e5d4f116d0fdf&consumer_secret=cs_9b16c484d9ea1105b87cd33d6bf72adb01e0a155&per_page=30"; $wooApiUrl = $baseApiUrl; if ($category_to_fetch) { $wooApiUrl .= "&category=" . $category_to_fetch; } $ch_wc = curl_init(); curl_setopt($ch_wc, CURLOPT_URL, $wooApiUrl); curl_setopt($ch_wc, CURLOPT_RETURNTRANSFER, 1); curl_setopt($ch_wc, CURLOPT_TIMEOUT, 10); $products_response = curl_exec($ch_wc); curl_close($ch_wc); $products_data = json_decode($products_response, true); if (is_array($products_data) && !empty($products_data)) { $products_string = ""; foreach ($products_data as $product) { $products_string .= "Название: " . ($product['name'] ?? '') . "\nСсылка: " . ($product['permalink'] ?? '') . "\nЦена: " . ($product['price'] ?? '') . " руб.\nКраткое описание: " . trim(strip_tags($product['short_description'])) . "\n---\n"; } $final_system_prompt = str_replace('{{PRODUCTS_JSON}}', trim($products_string), $system_prompt); } else { $final_system_prompt = str_replace('{{PRODUCTS_JSON}}', 'Список товаров пуст.', $system_prompt); }
            }
            
            $stmtHistory = $pdo->prepare("SELECT sender, message FROM chat_history WHERE client_id = ? AND session_id = ? ORDER BY timestamp DESC LIMIT 10");
            $stmtHistory->execute([$clientId, $sessionId]);
            $messagesForApi = [['role' => 'system', 'content' => $final_system_prompt]];
            foreach (array_reverse($stmtHistory->fetchAll(PDO::FETCH_ASSOC)) as $msg) { $messagesForApi[] = ['role' => ($msg['sender'] === 'bot' ? 'assistant' : 'user'), 'content' => $msg['message']]; }
            
            $apiKey = decrypt_value($client['api_key_encrypted']);
            if ($apiKey === false) { throw new Exception('Не удалось расшифровать ключ API Deepseek.'); }

            $ch = curl_init(); curl_setopt($ch, CURLOPT_URL, ' https://api.deepseek.com/v1/chat/completions '); curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1); curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['model' => 'deepseek-chat', 'messages' => $messagesForApi]));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Authorization: Bearer ' . $apiKey]);
            $response = curl_exec($ch);
            if (curl_errno($ch)) { throw new Exception('Ошибка cURL: ' . curl_error($ch)); }
            curl_close($ch);
            
            $result = json_decode($response, true);
            $ai_message = $result['choices'][0]['message']['content'] ?? 'Извините, произошла ошибка.';

            $replyToUser = $ai_message;
            $leadTagRegex = '/\[LEAD\](.*?)\[\/LEAD\]/s';
            if (preg_match($leadTagRegex, $ai_message, $matches) && !empty($matches[1])) {
                $leadData = json_decode(trim($matches[1]), true);
                if (is_array($leadData) && (!empty($leadData['phone']) || !empty($leadData['email']))) {
                    
                    $messageForManager = "🎉 Новый лид (Клиент ID: {$clientId})!\n\n";
                    if (!empty($leadData['name'])) $messageForManager .= "👤 Имя: " . htmlspecialchars($leadData['name']) . "\n";
                    if (!empty($leadData['phone'])) $messageForManager .= "📞 Телефон: " . htmlspecialchars($leadData['phone']) . "\n";
                    if (!empty($leadData['email'])) $messageForManager .= "✉️ Email: " . htmlspecialchars($leadData['email']) . "\n";
                    $productName = $leadData['product'] ?? null;
                    if (empty($productName) && !empty($pageTitle)) { $productName = $pageTitle; }
                    if (!empty($productName)) { $messageForManager .= "\n📝 Товар: " . htmlspecialchars($productName) . "\n"; }
                    if ($currentPage !== 'Не указана') { $messageForManager .= "🔗 Страница: " . htmlspecialchars($currentPage) . "\n"; }
                    if (isset($_SERVER['HTTP_ORIGIN'])) $messageForManager .= "\n🌐 Источник: " . $_SERVER['HTTP_ORIGIN'];
                    sendTelegramNotification($messageForManager, $clientId, $clientsConfig);

                    $proxyUrl = $client['crm_api_url'] ?? '';
                    $listId = $client['crm_list_id'] ?? 0;
                    if (!empty($proxyUrl) && !empty($listId)) {
                        sendLeadToProxy($leadData, $proxyUrl, $listId);
                    }
                    
                    // ===== НОВЫЙ БЛОК: Отмечаем, что этот диалог привел к лиду =====
                    $stmtLead = $pdo->prepare("UPDATE chat_history SET is_lead = 1 WHERE client_id = ? AND session_id = ?");
                    $stmtLead->execute([$clientId, $sessionId]);
                    // ==============================================================
                }
                $replyToUser = trim(str_replace($matches[0], '', $ai_message));
            }

            $stmt = $pdo->prepare("INSERT INTO chat_history (client_id, session_id, sender, message) VALUES (?, ?, ?, ?)");
            $stmt->execute([$clientId, $sessionId, 'bot', $replyToUser]);
            echo json_encode(['reply' => $replyToUser]);
            break;

        default:
            throw new Exception('Неизвестное действие.');
    }
} catch (Throwable $t) {
    http_response_code(500);
    echo json_encode(['error' => 'Произошла критическая ошибка сервера.', 'details' => $t->getMessage(), 'file' => $t->getFile(), 'line' => $t->getLine()]);
    exit();
}

function sendTelegramNotification($message, $clientId, $config) {
    $clientSettings = $config[$clientId] ?? $config['default'] ?? null;
    if (!$clientSettings) { return; }
    $botToken = $clientSettings['telegram_bot_token'] ?? null;
    $chatId   = $clientSettings['telegram_chat_id'] ?? null;
    if (!$botToken || !$chatId) { return; }
    $url = "https://api.telegram.org/bot {$botToken}/sendMessage";
    $params = ['chat_id' => $chatId, 'text' => $message, 'parse_mode' => 'Markdown'];
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url); curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2); curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_exec($ch); curl_close($ch);
}
?>