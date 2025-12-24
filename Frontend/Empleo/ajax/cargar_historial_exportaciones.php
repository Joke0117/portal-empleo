<?php
session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_usuario'])) {
    header('Content-Type: application/json');
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o falta usuario."]);
    exit;
}
if (!file_exists($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php")) {
    header('Content-Type: application/json');
    echo json_encode(["resultado" => 0, "mensaje" => "Error interno: No se encuentra la clase API."]);
    exit;
}
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();
$postfields = array();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    $queryParams = $_GET; // Recibe 'page'

    // !! IMPORTANTE: Define el endpoint API correcto para obtener el historial !!
    $urlApi = "empleo/exportaciones/historial"; // EJEMPLO: GET /api/empleo/exportaciones/historial
    $requestType = "GET";
    $queryString = http_build_query($queryParams);

    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $postfields);
    $api->close();

    if ($response && isset($response["http_code"])) {
        $httpCode = $response["http_code"];
        $rawBody = $response["body"] ?? null;
        $jsonBody = null;
        if (is_string($rawBody)) { $jsonBody = json_decode($rawBody, true); }
        elseif (is_array($rawBody)) { $jsonBody = $rawBody; }

        if ($httpCode == 200) {
            echo json_encode([
                "resultado" => 1,
                "mensaje" => "Historial cargado.",
                "data" => $jsonBody ?? [] // La API debe devolver el objeto paginado
            ]);
        } else {
            $errorMessage = "Error API ({$httpCode}): ";
            $errorMessage .= ($jsonBody["message"] ?? "Error al cargar historial.");
            $finalResponse = ["resultado" => 0, "mensaje" => $errorMessage];
            $finalResponse["respuesta_api_cruda"] = $rawBody;
            echo json_encode($finalResponse);
        }
    } else {
         echo json_encode(["resultado" => 0, "mensaje" => "No se recibió respuesta de la API."]);
    }

} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido."]);
}
?>