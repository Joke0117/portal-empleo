<?php

session_start();

if (!isset($_SESSION["RUTA_RAIZ"])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();
$postfields = array();

// Los filtros se esperan en $_GET
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    
    $queryParams = $_GET;
    $urlApi = "egresado/vacantes"; // API Endpoint: GET /api/egresado/vacantes
    $requestType = "GET";
    $queryString = http_build_query($queryParams);

    $response = $api->sendRequest($urlApi . ($queryString ? "?".$queryString : ""), $requestType, $postfields);
    $api->close();

    if ($response["http_code"] == 200) {
        // La API devuelve un objeto paginado de Laravel
        echo json_encode([
            "resultado" => 1,
            "mensaje" => "Vacantes cargadas",
            "data" => $response["body"] ?? [] // Contiene data, meta, links, etc.
        ]);
    } else {
        echo json_encode([
            "resultado" => 0,
            "mensaje" => "Error API (" . $response["http_code"] . "): " . ($response["body"]["message"] ?? "No se pudo realizar la búsqueda.")
        ]);
    }
} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido."]);
}
?>