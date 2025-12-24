<?php
session_start();

// Validar sesión - Solo RUTA_RAIZ y usuario_sistema (sin validar tipo 5)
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
header('Content-Type: application/json'); // Asegurar respuesta JSON

// Recibe datos via POST (FormData desde JS)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // API Endpoint: POST /api/empleo/orientaciones
    $urlApi = "empleo/orientaciones";
    $requestType = "POST";

    // Los datos del formulario vienen en $_POST
    $postfields = $_POST;

    // Asegurar que 'usuario_sistema' se envíe (tomado de la sesión)
    $postfields['usuario_sistema'] = $_SESSION['codigo_usuario'];

    // Formatear la fecha si viene de datetime-local (YYYY-MM-DDTHH:MM) a YYYY-MM-DD HH:MM:SS
    // El CrearOrientacionRequest espera 'Y-m-d H:i:s'
    if (isset($postfields['fecha']) && strpos($postfields['fecha'], 'T') !== false) {
        try {
            // Intenta crear un objeto DateTime y formatearlo
            $dateTime = new DateTime($postfields['fecha']);
            $postfields['fecha'] = $dateTime->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            // Si la fecha no es válida, la validación del FormRequest lo detectará
            // No hacemos nada aquí, dejamos que la API valide
            // Podrías añadir un log aquí si quieres
             error_log("Formato de fecha inválido recibido: " . $postfields['fecha']);
        }
    }


    $response = $api->sendRequest($urlApi, $requestType, $postfields);
    $api->close();

    // Interpretar respuesta
    if ($response && isset($response["http_code"])) {
        $httpCode = $response["http_code"];
        $rawBody = $response["body"] ?? null;
        $jsonBody = null;
        if (is_string($rawBody)) { $jsonBody = json_decode($rawBody, true); }
        elseif (is_array($rawBody)) { $jsonBody = $rawBody; }

        if ($httpCode == 201) { // Created
            echo json_encode([
                "resultado" => 1,
                "mensaje" => $jsonBody["message"] ?? "Orientación registrada correctamente.",
                "data" => $jsonBody["data"] ?? null
            ]);
        } else { // Manejar errores (422, 500, etc.)
            $errorMessage = "Error API ({$httpCode}): ";
            $errorMessage .= ($jsonBody["message"] ?? "Error al registrar la orientación.");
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