<?php

if(isset($_GET['id'])){
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($id === false || $id === null || $id <= 0) {
        http_response_code(400);
        $response = sendError('Некорректный ID');
    }else{
        $sql = "SELECT id, id_room AS room_id, client_name AS customer_name, starts_at, ends_at, status, created_at FROM bookings WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($booking === false) {
            http_response_code(404);
            $response = sendError('Бронирование не найдено');
        } else {
            $response = sendSuccess('Бронирование получено', $booking);
        }
    }
}else{
    $sql = "SELECT id, id_room AS room_id, client_name AS customer_name, starts_at, ends_at, status, created_at FROM bookings";
    $stmt = $pdo->query($sql);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $response = sendSuccess('Список бронирований получен', $bookings);
}