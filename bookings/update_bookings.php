<?php

$allowedStatuses = ['pending', 'confirmed', 'cancelled'];
$allowedStatusChanges = ['pending' => ['confirmed', 'cancelled'], 'confirmed' =>['cancelled']];
if (!isset($_GET['id'])) {
    http_response_code(400);
    $response = sendError('Не передан обязательный параметр ID');
}else {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($id === false || $id === null || $id <= 0) {
        http_response_code(400);
        $response = sendError('Некорректный ID');
    } else {
        $json = file_get_contents('php://input');
        if (!isValidJson($json)) {
            http_response_code(400);
            $response = sendError('Некорректный JSON');
        } else {
            $data = json_decode($json, true);
            if (!isset($data['status'])) {
                http_response_code(400);
                $response = sendError('Не все обязательные поля переданы');
            } elseif (!isValidString($data['status']) || !isValidStatus($data['status'], $allowedStatuses)) {
                http_response_code(422);
                $response = sendError('Значение поля status некорректное');
            }else {
                $status = mb_strtolower(trim($data['status']), 'UTF-8');
                $sql = "SELECT id, status FROM bookings WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':id' => $id]);
                $booking = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($booking === false) {
                    http_response_code(404);
                    $response = sendError('Бронирование не найдено');
                }else {
                    if (!isset($allowedStatusChanges[$booking['status']]) || !in_array($status, $allowedStatusChanges[$booking['status']], true)) {
                        http_response_code(422);
                        $response = sendError('Недопустимый переход статуса бронирования');
                    }else{
                        $sql = "UPDATE bookings SET status = :status WHERE id = :id";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([':status' => $status, ':id' => $id]);
                        $bookingId = $id;
                        $updatedBooking = [
                            'id' => $bookingId,
                            'status' => $status,
                        ];
                        http_response_code(200);
                        $response = sendSuccess('Информация о бронировании успешно обновлена', $updatedBooking);
                    }
                }
            }
        }
    }
}