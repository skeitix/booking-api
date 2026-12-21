<?php

function sendSuccess($message, $data = null)
{
    return [
        'success' => true,
        'message' => $message,
        'data' => $data
    ];

}

function sendError($message)
{
    return [
        'success' => false,
        'message' => $message,
    ];
}