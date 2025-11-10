<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-Key');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/config/Auth.php';
require_once __DIR__ . '/models/PostModel.php';

function sendResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit();
}

function sendError($message, $statusCode = 400) {
    sendResponse([
        'success' => false,
        'error' => $message
    ], $statusCode);
}

function parseUrl() {
    $requestUri = $_SERVER['REQUEST_URI'];
    $scriptName = $_SERVER['SCRIPT_NAME'];
    
    $requestUri = strtok($requestUri, '?');
    
    $basePath = dirname($scriptName);
    if ($basePath !== '/') {
        $requestUri = substr($requestUri, strlen($basePath));
    }
    
    $path = trim($requestUri, '/');
    $segments = explode('/', $path);
    
    return $segments;
}

$method = $_SERVER['REQUEST_METHOD'];
$segments = parseUrl();

if (count($segments) < 2 || $segments[0] !== 'api' || $segments[1] !== 'posts') {
    sendError('Неверный путь API. Используйте /api/posts', 404);
}

$auth = new Auth();
$user = $auth->validateApiKey();

if (!$user) {
    sendError('Неверный или отсутствующий API-ключ. Добавьте заголовок X-API-Key', 401);
}

$postModel = new PostModel();

$id = null;
if (isset($segments[2]) && is_numeric($segments[2])) {
    $id = intval($segments[2]);
}

try {
    switch ($method) {
        case 'GET':
            if ($id) {
                $post = $postModel->getById($id);
                if ($post) {
                    sendResponse([
                        'success' => true,
                        'data' => $post
                    ], 200);
                } else {
                    sendError('Пост с ID ' . $id . ' не найден', 404);
                }
            } else {
                $posts = $postModel->getAll();
                sendResponse([
                    'success' => true,
                    'data' => $posts,
                    'count' => count($posts)
                ], 200);
            }
            break;

        case 'POST':
            $input = file_get_contents('php://input');
            $data = json_decode($input, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                sendError('Неверный формат JSON: ' . json_last_error_msg(), 400);
            }
            
            $errors = $postModel->validate($data, true);
            if (!empty($errors)) {
                sendError('Ошибки валидации: ' . implode(', ', $errors), 400);
            }
            
            $post = $postModel->create($data);
            if ($post) {
                sendResponse([
                    'success' => true,
                    'message' => 'Пост успешно создан',
                    'data' => $post
                ], 201);
            } else {
                sendError('Ошибка при создании поста', 500);
            }
            break;

        case 'PUT':
            if (!$id) {
                sendError('ID поста обязателен для обновления', 400);
            }
            
            $existingPost = $postModel->getById($id);
            if (!$existingPost) {
                sendError('Пост с ID ' . $id . ' не найден', 404);
            }
            
            $input = file_get_contents('php://input');
            $data = json_decode($input, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                sendError('Неверный формат JSON: ' . json_last_error_msg(), 400);
            }
            
            if (empty($data)) {
                sendError('Тело запроса не может быть пустым', 400);
            }
            
            $errors = $postModel->validate($data, false);
            if (!empty($errors)) {
                sendError('Ошибки валидации: ' . implode(', ', $errors), 400);
            }
            
            $post = $postModel->update($id, $data);
            if ($post) {
                sendResponse([
                    'success' => true,
                    'message' => 'Пост успешно обновлен',
                    'data' => $post
                ], 200);
            } else {
                sendError('Ошибка при обновлении поста', 500);
            }
            break;

        case 'DELETE':
            if (!$id) {
                sendError('ID поста обязателен для удаления', 400);
            }
            
            $existingPost = $postModel->getById($id);
            if (!$existingPost) {
                sendError('Пост с ID ' . $id . ' не найден', 404);
            }
            
            if ($postModel->delete($id)) {
                sendResponse([
                    'success' => true,
                    'message' => 'Пост успешно удален'
                ], 200);
            } else {
                sendError('Ошибка при удалении поста', 500);
            }
            break;

        default:
            sendError('Метод ' . $method . ' не поддерживается', 405);
            break;
    }
} catch (Exception $e) {
    error_log("API Error: " . $e->getMessage());
    sendError('Внутренняя ошибка сервера', 500);
}
?>

