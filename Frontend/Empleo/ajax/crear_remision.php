<?php
session_start();

// Validar sesión básica
if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_usuario'])) {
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
header('Content-Type: application/json');

// Recibe datos via POST (JSON desde JS)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postData = json_decode(file_get_contents("php://input"), true);
} else {
    $postData = null;
}

// Validar datos requeridos del POST
if ($postData !== null && isset($postData['codigo_vacante']) && isset($postData['postulaciones']) && is_array($postData['postulaciones']) && !empty($postData['postulaciones'])) {

    // API Endpoint: POST /api/empleo/remisiones
    $urlApi = "empleo/remisiones";
    $requestType = "POST";

    // Los datos (codigo_vacante, postulaciones[], observaciones, usuario_sistema) van en el body
    // Asegurar que usuario_sistema_global se envíe (si no viene ya en $postData)
    if (!isset($postData['usuario_sistema'])) {
        $postData['usuario_sistema'] = $_SESSION['codigo_usuario'];
    }
    $postfields = $postData;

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
                "mensaje" => $jsonBody["message"] ?? "Remisión creada con éxito.",
                "data" => $jsonBody["data"] ?? null // Si la API devuelve la remisión creada
            ]);
        } else { // Manejar errores 404 (vacante no encontrada), 422 (validación), 500, etc.
            $errorMessage = "Error API ({$httpCode}): ";
            $errorMessage .= ($jsonBody["message"] ?? "Error al crear la remisión.");
            $finalResponse = ["resultado" => 0, "mensaje" => $errorMessage];
             if ($jsonBody && isset($jsonBody["errors"])) { $finalResponse["detalles_validacion"] = $jsonBody["errors"]; }
             $finalResponse["respuesta_api_cruda"] = $rawBody;
            echo json_encode($finalResponse);
        }
    } else {
         echo json_encode(["resultado" => 0, "mensaje" => "No se recibió respuesta de la API al crear la remisión."]);
    }

} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido o faltan datos requeridos (vacante, postulaciones)."]);
}
?>