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
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postData = json_decode(file_get_contents("php://input"), true);
} else {
    $postData = null;
}

if ($postData !== null && isset($postData['fecha_corte'])) {

    $urlApi = "empleo/exportar/vacantes"; // POST /api/empleo/exportar/vacantes
    $requestType = "POST";

    // Añadir usuario_sistema (tomado de la sesión) al cuerpo
    $postfields = $postData;
    $postfields['usuario_sistema'] = $_SESSION['codigo_usuario'];

    $response = $api->sendRequest($urlApi, $requestType, $postfields);
    $api->close();

    if ($response && isset($response["http_code"])) {
        $httpCode = $response["http_code"];
        $rawBody = $response["body"] ?? null;
        $jsonBody = null;
        if (is_string($rawBody)) { $jsonBody = json_decode($rawBody, true); }
        elseif (is_array($rawBody)) { $jsonBody = $rawBody; }

        if ($httpCode == 202) { // Accepted
            echo json_encode([
                "resultado" => 1,
                "mensaje" => $jsonBody["message"] ?? "Proceso encolado."
            ]);
        } else {
            $errorMessage = "Error API ({$httpCode}): ";
            $errorMessage .= ($jsonBody["message"] ?? "No se pudo encolar la exportación.");
            $finalResponse = ["resultado" => 0, "mensaje" => $errorMessage];
             if ($jsonBody && isset($jsonBody["errors"])) { $finalResponse["detalles_validacion"] = $jsonBody["errors"]; }
             $finalResponse["respuesta_api_cruda"] = $rawBody;
            echo json_encode($finalResponse);
        }
    } else {
         echo json_encode(["resultado" => 0, "mensaje" => "No se recibió respuesta de la API."]);
    }

} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido o falta fecha de corte."]);
}
?>