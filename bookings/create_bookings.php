<?php

$json = file_get_contents('php://input');
$combinedItems = [];
if (!isValidJson($json)) {
    http_response_code(400);
    $response = sendError('Некорректный JSON');
} else {
    $data = json_decode($json, true);
    if (!hasBookingRequiredFields($data)) {
        http_response_code(400);
        $response = sendError('Не все обязательные поля переданы');
    } elseif (!is_int($data['room_id']) || $data['room_id'] <= 0) {
        http_response_code(422);
        $response = sendError('Поле room_id должно быть положительным целым числом');
    } elseif (!isValidString($data['customer_name'])) {
        http_response_code(422);
        $response = sendError('Поле customer_name должно быть непустой строкой');
    } elseif (!isValidDateTime($data['ends_at']) || !isValidDateTime($data['starts_at'])) {
        http_response_code(422);
        $response = sendError('Неверно передан формат времени для бронирования');
    } else {
        // Нормализация данных
        $room_id = $data['room_id'];
        $client_name = trim($data['customer_name']);
        $starts_at = trim($data['starts_at']);
        $ends_at = trim($data['ends_at']);
        if ($starts_at >= $ends_at) {
            http_response_code(422);
            $response = sendError('Время начала бронирования не может быть больше времени конца бронирования');
        } elseif (mb_strlen($client_name, 'UTF-8') > 100) {
            http_response_code(422);
            $response = sendError('Превышена допустимая длина имени клиента');
        } else {
            $sql = "SELECT id, name, occupancy FROM rooms WHERE id = :room_id AND is_active = 1";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':room_id', $room_id, PDO::PARAM_INT);
            $stmt->execute();
            $room = $stmt->fetch();
            if ($room === false) {
                http_response_code(404);
                $response = sendError('Комната не найдена');
            } else {
                try {
                    // Блокируем запись в SQLite до проверки пересечений,
                    // чтобы два параллельных запроса не создали конфликтующие бронирования.
                    $pdo->exec('BEGIN IMMEDIATE TRANSACTION');
                    $sql = "SELECT COUNT(*) FROM bookings WHERE id_room = :room_id AND starts_at < :new_ends_at AND ends_at > :new_starts_at AND status != 'cancelled'";
                    $stmt = $pdo->prepare($sql);
                    $stmt->bindValue(':room_id', $room_id, PDO::PARAM_INT);
                    $stmt->bindValue(':new_ends_at', $ends_at, PDO::PARAM_STR);
                    $stmt->bindValue(':new_starts_at', $starts_at, PDO::PARAM_STR);
                    $stmt->execute();
                    $bookings = (int)$stmt->fetchColumn();
                    if ($bookings > 0) {
                        // Время занято — откатываем транзакцию.
                        $pdo->exec('ROLLBACK');
                        http_response_code(422);
                        $response = sendError('Комната уже забронирована на это время');
                    }
                    else{
                        $createdAt = date('Y-m-d H:i:s');
                        $insertSql = "INSERT INTO bookings (id_room, client_name, starts_at, ends_at, status, created_at) VALUES (:room_id, :client_name, :starts_at, :ends_at, 'pending', :created_at)";
                        $stmt = $pdo->prepare($insertSql);
                        $stmt->bindValue(':room_id', $room_id, PDO::PARAM_INT);
                        $stmt->bindValue(':client_name', $client_name, PDO::PARAM_STR);
                        $stmt->bindValue(':starts_at', $starts_at, PDO::PARAM_STR);
                        $stmt->bindValue(':ends_at', $ends_at, PDO::PARAM_STR);
                        $stmt->bindValue(':created_at', $createdAt, PDO::PARAM_STR);
                        $stmt->execute();
                        $bookingId = $pdo->lastInsertId();
                        $booking = [
                            'id' => (int)$bookingId,
                            'room_id' => (int)$room_id,
                            'customer_name' => $client_name,
                            'starts_at' => $starts_at,
                            'ends_at' => $ends_at,
                            'status' => 'pending',
                            'created_at' => $createdAt
                        ];
                        $pdo->exec('COMMIT');
                        http_response_code(201);
                        $response = sendSuccess('Бронирование успешно создано', $booking);
                    }
                }
                catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->exec('ROLLBACK');
                    }
                    error_log($e->getMessage());
                    http_response_code(500);
                    $response = sendError('Внутренняя ошибка сервера');
                }
            }
        }
    }
}

