<?php
session_start();

// Validar sesión del Empleador
if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario']) || ($_SESSION['tipo_usuario'] ?? null) != 3) { // Asumiendo tipo 3 = Empleador
    header('Content-Type: application/json');
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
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

    // Añadir el código de empresa de la sesión (requerido por la API para saber quién busca)
    $queryParams['codigo_empresa'] = $_SESSION['codigo_origen'];

    // Limpiar parámetros vacíos que el JS podría haber enviado (opcional, pero buena práctica)
    foreach ($queryParams as $key => $value) {
        if ($value === '' || $value === null) {
            unset($queryParams[$key]);
        }
        // Asegurarse que el booleano 'teletrabajo' se envíe como '1' si existe y es true, o no se envíe si es false
        if ($key === 'teletrabajo' && $value != '1') {
             unset($queryParams[$key]);
        }
    }

    // API Endpoint: GET /api/empresa/oferentes/buscar
    $urlApi = "empresa/oferentes/buscar";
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
            // La API devuelve directamente el objeto paginado de Laravel
            echo json_encode([
                "resultado" => 1,
                "mensaje" => "Búsqueda de oferentes completada.",
                "data" => $jsonBody ?? [] // Devolver el objeto paginado completo
            ]);
        } else {
            // Manejar errores (400, 422, 500, etc.)
            $errorMessage = "Error API ({$httpCode}): ";
            $errorMessage .= ($jsonBody["message"] ?? "Error al realizar la búsqueda de oferentes.");
             $finalResponse = ["resultado" => 0, "mensaje" => $errorMessage];
             if ($jsonBody && isset($jsonBody["errors"])) { $finalResponse["detalles_validacion"] = $jsonBody["errors"]; }
             $finalResponse["respuesta_api_cruda"] = $rawBody;
            echo json_encode($finalResponse);
        }
    } else {
         echo json_encode(["resultado" => 0, "mensaje" => "No se recibió respuesta de la API al buscar oferentes."]);
    }

} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido."]);
}
?>