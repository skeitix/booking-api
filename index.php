<?php

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/src/response.php';
require_once __DIR__ . '/src/validation.php';

try {
    require __DIR__ . '/config/database.php';

    $method = $_SERVER['REQUEST_METHOD'];
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH); //Получаем только путь из URL (без ?id=1)
    $route = trim($path, '/');
    switch ($method) {
        case 'GET':
            switch ($route) {
                case 'rooms':
                    require __DIR__ . '/rooms/get_rooms.php';
                    break;
                case 'bookings':
                    require __DIR__ . '/bookings/get_bookings.php';
                    break;
                default:
                    http_response_code(404);
                    $response = sendError('Директория не найдена');
            }
            break;
        case 'POST':
            switch ($route) {
                case 'bookings':
                    require __DIR__ . '/bookings/create_bookings.php';
                    break;
                case 'rooms':
                    http_response_code(405);
                    $response = sendError('Метод не поддерживается');
                    break;
                default:
                    http_response_code(404);
                    $response = sendError('Директория не найдена');
            }
            break;
        case 'PUT':
            switch ($route) {
                case 'bookings/status':
                    require __DIR__ . '/bookings/update_bookings.php';
                    break;
                case 'rooms':
                    http_response_code(405);
                    $response = sendError('Метод не поддерживается');
                    break;
                default:
                    http_response_code(404);
                    $response = sendError('Директория не найдена');
            }
            break;
        default:
            http_response_code(405);

            $response = sendError('Метод не поддерживается');
    }
}
catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);

    $response = sendError('Внутренняя ошибка сервера');
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);