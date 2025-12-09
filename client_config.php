<?php
// Файл: /public_html/seotuz.ru/client_config.php
// Хранилище настроек Telegram для каждого клиента.
// Ключ массива - это ID клиента из вашей таблицы `ai_clients`.

return [
    // --- Клиент с ID = 1 (например, Kosmopt) ---
    1 => [
        'telegram_bot_token' => '8448943417:AAHMBTf6Lo0hbBu1U5g_we3X6L5-wAJe4DI', // Токен вашего бота
        'telegram_chat_id'   => '130083749', // ID чата для уведомлений клиента "Kosmopt"
    ],

    // --- Клиент с ID = 3 (например, другой клиент) ---
    3 => [
        'telegram_bot_token' => '8448943417:AAHMBTf6Lo0hbBu1U5g_we3X6L5-wAJe4DI', // Можно использовать того же бота
        'telegram_chat_id'   => '130083749', // А сюда вписать ID чата менеджера ДРУГОГО клиента
    ],

    // --- Клиент с ID = 4 (например, другой клиент) ---
    4 => [
        'telegram_bot_token' => '8448943417:AAHMBTf6Lo0hbBu1U5g_we3X6L5-wAJe4DI', // Можно использовать того же бота
        'telegram_chat_id'   => '130083749', // А сюда вписать ID чата менеджера ДРУГОГО клиента
    ],
    
    // --- Настройки по умолчанию ---
    // Используются, если ID клиента не найден в списке выше.
    'default' => [
        'telegram_bot_token' => '8448943417:AAHMBTf6Lo0hbBu1U5g_we3X6L5-wAJe4DI', // Ваш токен по умолчанию
        'telegram_chat_id'   => '130083749', // Ваш ЛИЧНЫЙ Chat ID для "неизвестных" лидов
    ]
];