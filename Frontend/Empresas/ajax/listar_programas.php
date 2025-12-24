<?php
session_start();

if (!isset($_SESSION["RUTA_RAIZ"])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();

// ENDPOINT DE LA API REAL (Laravel)
// PRUEBA 1: Solo con el prefijo API, que es el más común
$urlApi = "api/academico/programas";
$requestType = "GET";

$response = $api->sendRequest($urlApi, $requestType);
$api->close();

// Manejo de respuesta
if ($response["http_code"] == 200) {
    echo json_encode([
        "resultado" => 1,
        "data" => $response["body"]["data"]
    ]);
} else {
    echo json_encode([
        "resultado" => 0,
        "mensaje"  => "Error API (" . $response["http_code"] . ")",
        "detalles" => $response["body"]
    ]);
}
