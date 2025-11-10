<?php
require_once __DIR__ . '/config/Database.php';

if ($argc < 3) {
    echo "Использование: php create_api_key.php <user_id> <plain_key>\n";
    echo "Пример: php create_api_key.php 1 my_secret_key_123\n";
    exit(1);
}

$userId = intval($argv[1]);
$plainKey = $argv[2];

if ($userId <= 0) {
    echo "Ошибка: user_id должен быть положительным числом\n";
    exit(1);
}

if (empty($plainKey)) {
    echo "Ошибка: API-ключ не может быть пустым\n";
    exit(1);
}

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        echo "Ошибка: не удалось подключиться к базе данных\n";
        exit(1);
    }
    
    $hashedKey = password_hash($plainKey, PASSWORD_DEFAULT);
    
    $query = "INSERT INTO api_keys (api_key, user_id, is_active) VALUES (:api_key, :user_id, 1)";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':api_key', $hashedKey);
    $stmt->bindParam(':user_id', $userId);
    
    if ($stmt->execute()) {
        echo "API-ключ успешно создан!\n";
        echo "ID записи: " . $conn->lastInsertId() . "\n";
        echo "User ID: " . $userId . "\n";
        echo "Плоский ключ: " . $plainKey . "\n";
        echo "Хешированный ключ: " . $hashedKey . "\n";
        echo "\nИспользуйте следующий заголовок в запросах:\n";
        echo "X-API-Key: " . $plainKey . "\n";
    } else {
        echo "Ошибка при создании API-ключа\n";
        exit(1);
    }
} catch (Exception $e) {
    echo "Ошибка: " . $e->getMessage() . "\n";
    exit(1);
}
?>

