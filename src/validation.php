<?php

function isValidString($value)
{
    return is_string($value) && trim($value) !== '';
}

function isValidJson($json)
{
    $data = json_decode($json, true);
    return json_last_error() === JSON_ERROR_NONE && is_array($data);
}

function hasBookingRequiredFields($data)
{
    return isset($data['room_id']) && isset($data['customer_name']) && isset($data['starts_at']) && isset($data['ends_at']);
}

function isValidStatus($value, $allowedStatuses)
{
    return is_string($value) && in_array(mb_strtolower(trim($value), 'UTF-8'), $allowedStatuses, true);
}

function isValidDateTime($dateStr)
{
    if (!is_string($dateStr)) {
        return false;
    }

    $date = DateTime::createFromFormat('!Y-m-d H:i:s', $dateStr);
    $errors = DateTime::getLastErrors();

    return $date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0)) && $date->format('Y-m-d H:i:s') === $dateStr;
}
