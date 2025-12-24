<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

// Ajusta la ruta a apiWebinca si tu flujo pasa por él — si no, consulta DB directo
if (!isset($_SESSION["RUTA_RAIZ"])) {
    echo json_encode(['success' => false, 'message' => 'Ruta raíz no configurada.']);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");
$api = new apiWebinca();

// Llamar al endpoint del módulo (usando el proxy API interno si existe)
$response = $api->sendRequest('egresado/niveles-estudio', 'GET', []);
$api->close();

if (!$response) {
    echo json_encode(['success' => false, 'message' => 'No hubo respuesta del servidor.']);
    exit;
}

$http = $response['http_code'] ?? 500;
$body = $response['body'] ?? null;

http_response_code($http);
header('Content-Type: application/json; charset=utf-8');

if (is_array($body) && isset($body['success'])) {
    echo json_encode($body);
} else {
    // si el proxy no devuelve estructura esperada convertimos
    if ($http >= 200 && $http < 300 && isset($body['data'])) {
        echo json_encode(['success' => true, 'data' => $body['data']]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al obtener niveles educativos', 'detail' => $body]);
    }
}
exit;
