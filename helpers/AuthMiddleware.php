<?php
function getBearerToken() {
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? '';

    if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
        echo Response::json(false, "Authorization token not provided");
        exit;
    }

    return str_replace('Bearer ', '', $authHeader);
}

?>