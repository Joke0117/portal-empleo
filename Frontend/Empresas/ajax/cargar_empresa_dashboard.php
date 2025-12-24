<?php
session_start();

// 1. Validar sesión básica (Que estés logueado en la plataforma)
if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_usuario'])) {
    header('Content-Type: application/json');
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

// 2. Validar existencia de la API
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

    // ============================================================
    // ⚡ SIMULACIÓN SEGURA (Hardcode ID 1)
    // ============================================================
    // En lugar de leer el $_GET o la $_SESSION, forzamos el ID 1
    // porque confirmamos en BD que es "CENTRO INCA".
    $codigoEmpresaParaAPI = 1;

    /* NOTA: Comentamos la validación estricta para permitirte ver el dashboard
       aunque tu usuario no sea esta empresa.
    
    if ($codigoEmpresaQuery != $_SESSION['codigo_origen']) {
       ... Error ...
    } 
    */
    // ============================================================

    $urlApi = "empresa/dashboard";
    $requestType = "GET";

    // Enviamos siempre el ID 1 a Laravel
    $queryString = http_build_query(['codigo_empresa' => $codigoEmpresaParaAPI]);

    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $postfields);
    $api->close();

    if ($response && isset($response["http_code"])) {
        $httpCode = $response["http_code"];
        $rawBody = $response["body"] ?? null;

        // Decodificación segura del JSON que viene de Laravel
        $jsonBody = null;
        if (is_string($rawBody)) {
            $jsonBody = json_decode($rawBody, true);
        } elseif (is_array($rawBody)) {
            $jsonBody = $rawBody;
        }

        if ($httpCode == 200 && isset($jsonBody["data"])) {
            echo json_encode([
                "resultado" => 1,
                "mensaje" => "Dashboard cargado correctamente",
                "data" => $jsonBody["data"]
            ]);
        } else {
            // Capturamos el mensaje de error real de Laravel si existe
            $msgLaravel = $jsonBody["message"] ?? "Error desconocido";
            $debugLaravel = $jsonBody["debug_error"] ?? ""; // Solo visible si el controlador lo envía

            $errorMessage = "Error API ({$httpCode}): " . $msgLaravel . " " . $debugLaravel;

            echo json_encode([
                "resultado" => 0,
                "mensaje" => $errorMessage,
                "respuesta_api_cruda" => $rawBody // Útil para ver si hay HTML colado (dd)
            ]);
        }
    } else {
        echo json_encode(["resultado" => 0, "mensaje" => "No se recibió respuesta de la API."]);
    }
} else {
    echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido."]);
}
