<?php
// Запускаем сессию. ЭТО ДОЛЖНО БЫТЬ САМОЙ ПЕРВОЙ СТРОКОЙ В ФАЙЛЕ!
session_start();

// --- НАСТРОЙКИ БЕЗОПАСНОСТИ ---
$admin_user = 'admin';
// ВАЖНО: Никогда не храните пароль в открытом виде!
// Этот хэш сгенерирован для пароля 'YourSecretPassword123'.
// Обязательно сгенерируйте свой собственный хэш (инструкция ниже).
$admin_pass_hash = '$2y$10$wI5fQ9.Y5s6C3A6.2/E14eY.A5jA6.jP/F.rT9L2y3i4b5u6C7D8e';
// --- КОНЕЦ НАСТРОЕК ---


// Обработка выхода
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: chat_admin.php');
    exit;
}

// Обработка попытки входа
$login_error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = $_POST['username'] ?? '';
    $pass = $_POST['password'] ?? '';

    // Проверяем логин и хэш пароля
    if ($user === $admin_user && password_verify($pass, $admin_pass_hash)) {
        $_SESSION['loggedin'] = true;
        header('Location: chat_admin.php');
        exit;
    } else {
        $login_error = 'Неверный логин или пароль';
    }
}

// --- НАЧАЛО HTML-СТРАНИЦЫ ---
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ-панель чата</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; margin: 0; background-color: #f4f6f9; }
        .login-container { width: 300px; margin: 100px auto; padding: 20px; background: white; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .login-container input { width: 100%; padding: 10px; margin-bottom: 10px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        .login-container button { width: 100%; padding: 10px; background-color: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .login-container .error { color: #dc3545; text-align: center; margin-bottom: 10px; }
        .main-container { display: flex; height: 100vh; }
        .header { background: #fff; padding: 10px 20px; border-bottom: 1px solid #ddd; display: flex; justify-content: space-between; align-items: center; }
        .logout-btn { color: #007bff; text-decoration: none; }
        .dialogues-list { flex: 0 0 350px; background: #fff; border-right: 1px solid #ddd; overflow-y: auto; }
        .chat-view { flex-grow: 1; padding: 20px; overflow-y: auto; }
        .dialogues-list a { display: block; padding: 15px; text-decoration: none; color: #333; border-bottom: 1px solid #eee; }
        .dialogues-list a.active { background-color: #007bff; color: white; }
        .dialogues-list a small { color: #888; }
        .dialogues-list a.active small { color: #eee; }
        .message { margin-bottom: 15px; padding: 10px 15px; border-radius: 18px; max-width: 70%; line-height: 1.4; }
        .user { background-color: #007bff; color: white; margin-left: auto; }
        .bot { background-color: #e9ecef; color: #333; margin-right: auto; }
        .message small { display: block; font-size: 0.75em; color: #a0a0a0; margin-top: 5px; }
        .user small { color: #cce5ff; }
    </style>
</head>
<body>

<?php
// Проверяем, авторизован ли пользователь
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true):
    // Если да, показываем админ-панель
    require_once __DIR__ . "/inc/config.php";
    $selected_session_id = $_GET['session_id'] ?? null;
?>
    <div class="header">
        <h1>Панель просмотра диалогов</h1>
        <a href="?logout=true" class="logout-btn">Выйти</a>
    </div>
    <div class="main-container">
        <div class="dialogues-list">
            <?php
            $dialogues_stmt = $pdo->query("SELECT session_id, MAX(created_at) as last_message_time, COUNT(id) as message_count FROM messages GROUP BY session_id ORDER BY last_message_time DESC");
            while ($dialogue = $dialogues_stmt->fetch(PDO::FETCH_ASSOC)) {
                $class = ($dialogue['session_id'] == $selected_session_id) ? 'active' : '';
                echo "<a href='?session_id=" . htmlspecialchars($dialogue['session_id']) . "' class='" . $class . "'>";
                echo "<b>Диалог от " . date('d.m.Y H:i', strtotime($dialogue['last_message_time'])) . "</b><br>";
                echo "<small>" . $dialogue['message_count'] . " сообщ. | ID: " . substr(htmlspecialchars($dialogue['session_id']), 0, 10) . "...</small>";
                echo "</a>";
            }
            ?>
        </div>
        <div class="chat-view">
            <?php
            if ($selected_session_id) {
                $messages_stmt = $pdo->prepare("SELECT * FROM messages WHERE session_id = :session_id ORDER BY id ASC");
                $messages_stmt->execute([':session_id' => $selected_session_id]);
                while ($msg = $messages_stmt->fetch(PDO::FETCH_ASSOC)) {
                    $class = ($msg['sender'] == 'Пользователь') ? 'user' : 'bot';
                    echo "<div class='message " . $class . "'>";
                    echo "<b>" . htmlspecialchars($msg['sender']) . "</b><br>";
                    echo nl2br(htmlspecialchars($msg['message']));
                    echo "<small>" . $msg['created_at'] . "</small>";
                    echo "</div>";
                }
            } else {
                echo "<h3>Выберите диалог из списка слева.</h3>";
            }
            ?>
        </div>
    </div>

<?php else: ?>
    
    <!-- Если нет, показываем форму входа -->
    <div class="login-container">
        <h2>Вход в панель</h2>
        <?php if ($login_error): ?>
            <p class="error"><?php echo $login_error; ?></p>
        <?php endif; ?>
        <form method="post" action="">
            <input type="text" name="username" placeholder="Логин" required>
            <input type="password" name="password" placeholder="Пароль" required>
            <button type="submit">Войти</button>
        </form>
    </div>

<?php endif; ?>

</body>
</html>