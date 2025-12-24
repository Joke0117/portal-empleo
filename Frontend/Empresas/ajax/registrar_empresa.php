<?php
session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_usuario'])) {
    
    header('Content-Type: application/json');
    echo json_encode(["resultado" => 0, "mensaje" => "Configuración inicial no encontrada."]);
    exit;
}

// Verificar si RUTA_RAIZ es válido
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

    $urlApi = "empresa/registro"; // API Endpoint: POST /api/empresa/registro
    $requestType = "POST";

    // Los datos del formulario vienen en $_POST
    $postfields = $_POST;

    // Asegurar usuario_sistema si no viene del form y la sesión existe
    if (!isset($postfields['usuario_sistema']) && isset($_SESSION['codigo_usuario'])) {
         $postfields['usuario_sistema'] = $_SESSION['codigo_usuario'];
    }
    
    if (isset($postfields['politica_tratamiento_aceptada']) && $postfields['politica_tratamiento_aceptada'] === 'on') {
        $postfields['politica_tratamiento_aceptada'] = '1'; // Laravel maneja '1' como true para 'accepted'
    } else if (!isset($postfields['politica_tratamiento_aceptada'])){
         $postfields['politica_tratamiento_aceptada'] = '0'; // Enviar '0' si no está marcado, si la API lo requiere
    }


    $response = $api->sendRequest($urlApi, $requestType, $postfields);
    $api->close();

    if ($response && isset($response["http_code"])) {
        if ($response["http_code"] == 201) { // Created
            echo json_encode([
                "resultado" => 1,
                "mensaje" => $response["body"]["message"] ?? "Empresa registrada exitosamente.",
                "data" => $response["body"]["data"] ?? null
            ]);
        } else {
            // Manejar errores (Validación 422, Servidor 500, etc.)
            $httpCode = $response["http_code"];
            $rawBody = $response["body"] ?? null;
            $jsonBody = null;
            if (is_string($rawBody)) { $jsonBody = json_decode($rawBody, true); }
            elseif (is_array($rawBody)) { $jsonBody = $rawBody; }

            $errorMessage = "Error API ({$httpCode}): ";
            if ($jsonBody && isset($jsonBody["message"])) {
                $errorMessage .= $jsonBody["message"];
            } else {
                $errorMessage .= "Error desconocido al registrar.";
            }

            $finalResponse = [
                "resultado" => 0,
                "mensaje" => $errorMessage
            ];
             // Añadir detalles de validación si existen
            if ($jsonBody && isset($jsonBody["errors"])) {
                 $finalResponse["detalles_validacion"] = $jsonBody["errors"];
            }
             $finalResponse["respuesta_api_cruda"] = $rawBody; // Para depuración

            echo json_encode($finalResponse);
        }
    } else {
        echo json_encode(["resultado" => 0, "mensaje" => "No se recibió respuesta de la API al intentar registrar."]);
    }

} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido."]);
}
?>