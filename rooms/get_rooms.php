<?php

if(isset($_GET['id'])){
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($id === false || $id === null || $id <= 0) {
        http_response_code(400);
        $response = sendError('Некорректный ID');
    }else{
        $sql = "SELECT id, name, occupancy AS capacity, is_active FROM rooms WHERE id = :id AND is_active = 1";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $room = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($room === false) {
            http_response_code(404);
            $response = sendError('Комната не найдена');
        } else {
            $response = sendSuccess('Комната получена', $room);
        }
    }
}else{
    $sql = "SELECT id, name, occupancy AS capacity, is_active FROM rooms WHERE is_active = 1";
    $stmt = $pdo->query($sql);
    $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $response = sendSuccess('Список комнат получен', $rooms);
}