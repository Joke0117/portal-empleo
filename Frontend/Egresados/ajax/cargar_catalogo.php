<?php

session_start();

// Validar sesión si es necesario para catálogos
if (!isset($_SESSION["RUTA_RAIZ"]) /*|| !isset($_SESSION['codigo_usuario'])*/) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();
$postfields = array();

if (isset($_GET['catalogo'])) {
    $nombreCatalogo = $_GET['catalogo'];
    $queryParams = $_GET;
    unset($queryParams['catalogo']);

    $urlApi = "egresado/catalogos/" . urlencode($nombreCatalogo); // API Endpoint: GET /api/empleo/catalogos/{catalogo}
    $requestType = "GET";
    $queryString = http_build_query($queryParams);

    $response = $api->sendRequest($urlApi . ($queryString ? "?".$queryString : ""), $requestType, $postfields);
    $api->close();

    if ($response["http_code"] == 200) {
        echo json_encode([
            "resultado" => 1,
            "mensaje" => "Catálogo cargado",
            
            "data" => $response["body"]["data"] ?? ($response["body"] ?? [])
        ]);
    } else {
        echo json_encode([
            "resultado" => 0,
            "mensaje" => "Error API (" . $response["http_code"] . "): " . ($response["body"]["message"] ?? "No se encontró '$nombreCatalogo'")
        ]);
    }
} else {
    echo json_encode([
        "resultado" => 0,
        "mensaje" => "Nombre de catálogo requerido."
    ]);
}
?>