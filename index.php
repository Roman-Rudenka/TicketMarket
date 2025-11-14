<?php
// Настройки CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: X-API-Key, Content-Type, Authorization");

// Обработка preflight запросов
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Подключаем файлы
require_once 'config/Database.php';
require_once 'config/Auth.php';
require_once 'models/TicketModel.php';
require_once 'controllers/TicketController.php';

try {
    // Инициализация базы данных
    $database = new Database();
    $db = $database->getConnection();

    if (!$db) {
        throw new Exception("Unable to connect to database");
    }

    // Создаем контроллер и обрабатываем запрос
    $controller = new TicketController($db);
    $controller->handleRequest();

} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error',
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
?>