<?php
session_start();

// Validar sesión del Prestador (sin validar tipo 5)
if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_usuario'])) {
    header('Content-Type: application/json');
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o falta usuario."]);
    exit;
}

// Verificar clase API
if (!file_exists($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php")) {
    header('Content-Type: application/json');
    echo json_encode(["resultado" => 0, "mensaje" => "Error interno: No se encuentra la clase API."]);
    exit;
}
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();
$postfields = array(); // No se usa body para GET
header('Content-Type: application/json'); // Asegurar respuesta JSON

// Validar método
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    // Recoger todos los filtros enviados desde el JS
    $queryParams = $_GET;

    // (Opcional) Añadir usuario_sistema si la API lo requiere para logs o permisos
    // $queryParams['usuario_sistema'] = $_SESSION['codigo_usuario'];

    // Limpiar parámetros vacíos
    foreach ($queryParams as $key => $value) {
        if ($value === '' || $value === null) {
            unset($queryParams[$key]);
        }
    }

    // API Endpoint: GET /api/empleo/reportes/colocacion
    $urlApi = "empleo/reportes/colocacion";
    $requestType = "GET";
    $queryString = http_build_query($queryParams); // Construir query string con todos los filtros

    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $postfields);
    $api->close();

    // Interpretar respuesta
    if ($response && isset($response["http_code"])) {
        $httpCode = $response["http_code"];
        $rawBody = $response["body"] ?? null;
        $jsonBody = null;
        if (is_string($rawBody)) { $jsonBody = json_decode($rawBody, true); }
        elseif (is_array($rawBody)) { $jsonBody = $rawBody; }

        if ($httpCode == 200) {
            // La API devuelve directamente { data: [...] }
            echo json_encode([
                "resultado" => 1,
                "mensaje" => "Reporte generado.",
                "data" => $jsonBody['data'] ?? [] // Devolver solo el array de datos
            ]);
        } else { // Manejar errores (422, 500, etc.)
            $errorMessage = "Error API ({$httpCode}): ";
            $errorMessage .= ($jsonBody["message"] ?? "Error al generar el reporte.");
            $finalResponse = ["resultado" => 0, "mensaje" => $errorMessage];
             if ($jsonBody && isset($jsonBody["errors"])) { $finalResponse["detalles_validacion"] = $jsonBody["errors"]; }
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