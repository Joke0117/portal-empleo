<?php
session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();
$postfields = array();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    // Recoger filtros desde el frontend
    $queryParams = $_GET;

    // Limpiar parámetros vacíos
    foreach ($queryParams as $key => $value) {
        if ($value === '' || $value === null) {
            unset($queryParams[$key]);
        }
    }

    // Construir URL completa con query string
    $urlApi = "empleo/vacantes/moderacion";
    $queryString = http_build_query($queryParams);
    $urlCompleta = $urlApi . ($queryString ? "?" . $queryString : "");

    // Llamar a la API
    $response = $api->sendRequest($urlCompleta, "GET", $postfields);
    $api->close();

    // Procesar respuesta
    if ($response && isset($response["http_code"])) {
        $httpCode = $response["http_code"];
        $rawBody = $response["body"] ?? null;

        // Parsear JSON (Lógica de debugging mejorada)
        $jsonBody = null;
        $debugBody = $rawBody;

        if (is_string($rawBody) && $rawBody !== '') {
            $decoded = json_decode($rawBody, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                // Éxito: El cuerpo es JSON válido
                $jsonBody = $decoded;
                $debugBody = null;
            } else {
                // Fallo: No es JSON válido, el cuerpo crudo se queda en debugBody
                $jsonBody = ["message" => "Error de formato JSON."];
            }
        } elseif (is_array($rawBody)) {
            $jsonBody = $rawBody;
            $debugBody = null;
        }

        if ($httpCode == 200 && $jsonBody && !isset($jsonBody['message']) && !isset($jsonBody['parse_error'])) {
            // Respuesta exitosa: Código 200 y cuerpo JSON válido
            echo json_encode([
                "resultado" => 1,
                "mensaje" => "Vacantes cargadas correctamente",
                "data" => $jsonBody
            ]);
        } else {
            // Error de la API o problema de parseo
            $errorMessage = "Error API ({$httpCode}): ";

            // Intentar extraer el mensaje de error de Laravel
            if (is_array($jsonBody)) {
                $errorMessage .= ($jsonBody["message"] ?? "Error al cargar vacantes. Revise el debug.");
            } else {
                $errorMessage .= "No se pudo decodificar el error.";
            }

            echo json_encode([
                "resultado" => 0,
                "mensaje" => $errorMessage,
                "debug" => $debugBody // Aquí obtenemos el texto crudo si el JSON falló
            ]);
        }
    } else {
        echo json_encode([
            "resultado" => 0,
            "mensaje" => "No se recibió respuesta de la API"
        ]);
    }
} else {
    echo json_encode([
        "resultado" => 0,
        "mensaje" => "Método no permitido"
    ]);
}
