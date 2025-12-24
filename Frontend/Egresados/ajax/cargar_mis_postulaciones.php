<?php

session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    header('Content-Type: application/json');
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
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

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['codigo_egresado'])) {

    $codigoEgresadoQuery = $_GET['codigo_egresado'];
    
    if ($codigoEgresadoQuery != $_SESSION['codigo_origen']) {
        echo json_encode(["resultado" => 0, "mensaje" => "Conflicto: El código de egresado no coincide con la sesión."]);
        exit;
    }

    $urlApi = "egresado/postulaciones"; // API Endpoint: GET /api/egresado/postulaciones
    $requestType = "GET";
    $queryString = http_build_query(['codigo_egresado' => $codigoEgresadoQuery]);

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
                "mensaje" => "Postulaciones cargadas",
                "data" => $jsonBody["data"] ?? []
            ]);
        } else {
            $errorMessage = "Error API ({$httpCode}): ";
            $errorMessage .= ($jsonBody["message"] ?? "Error al cargar postulaciones.");
            echo json_encode(["resultado" => 0, "mensaje" => $errorMessage, "respuesta_api_cruda" => $rawBody]);
        }
    } else {
         echo json_encode(["resultado" => 0, "mensaje" => "No se recibió respuesta de la API."]);
    }
} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido o falta el código de egresado."]);
}
?>