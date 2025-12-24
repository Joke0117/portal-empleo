<?php
session_start();

// Validar sesión del Empleador
if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario']) || ($_SESSION['tipo_usuario'] ?? null) != 3) {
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

// Validar datos requeridos del POST y Query String (que JS debería haber añadido)
if ($postData !== null && isset($postData['postulaciones']) && is_array($postData['postulaciones']) && !empty($postData['postulaciones']) && isset($_GET['codigo_empresa']) && isset($_GET['usuario_sistema'])) {

    $codigoEmpresaQuery = $_GET['codigo_empresa'];
    $usuarioSistemaQuery = $_GET['usuario_sistema'];
    $codigoEmpresaSesion = $_SESSION['codigo_origen'];
    $usuarioSistemaSesion = $_SESSION['codigo_usuario'];

    // Seguridad: Validar que los IDs coincidan con la sesión
    if ($codigoEmpresaQuery != $codigoEmpresaSesion || $usuarioSistemaQuery != $usuarioSistemaSesion) {
        echo json_encode(["resultado" => 0, "mensaje" => "Conflicto de sesión o permisos."]);
        exit;
    }

    // API Endpoint: POST /api/empresa/postulantes/preseleccionar?codigo_empresa=...&usuario_sistema=...
    $urlApi = "empresa/postulantes/preseleccionar";
    $requestType = "POST";
    // Pasamos IDs en la query string
    $queryString = http_build_query([
        'codigo_empresa' => $codigoEmpresaSesion,
        'usuario_sistema' => $usuarioSistemaSesion
    ]);

    // Los datos (array de postulaciones) van en el body
    $postfields = ['postulaciones' => $postData['postulaciones']];

    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $postfields);
    $api->close();

    // Interpretar respuesta
    if ($response && isset($response["http_code"])) {
        $httpCode = $response["http_code"];
        $rawBody = $response["body"] ?? null;
        $jsonBody = null;
        if (is_string($rawBody)) { $jsonBody = json_decode($rawBody, true); }
        elseif (is_array($rawBody)) { $jsonBody = $rawBody; }

        if ($httpCode == 200) { // OK
            echo json_encode([
                "resultado" => 1,
                "mensaje" => $jsonBody["message"] ?? "Postulantes preseleccionados."
                // No suele haber 'data' en esta respuesta, solo mensaje
            ]);
        } else { // Manejar errores 404, 422, 500, etc.
            $errorMessage = "Error API ({$httpCode}): ";
            $errorMessage .= ($jsonBody["message"] ?? "No se pudo completar la preselección.");
            $finalResponse = ["resultado" => 0, "mensaje" => $errorMessage];
             if ($jsonBody && isset($jsonBody["errors"])) { $finalResponse["detalles_validacion"] = $jsonBody["errors"]; }
             $finalResponse["respuesta_api_cruda"] = $rawBody;
            echo json_encode($finalResponse);
        }
    } else {
         echo json_encode(["resultado" => 0, "mensaje" => "No se recibió respuesta de la API."]);
    }

} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido o faltan datos requeridos (postulaciones, IDs en URL)."]);
}
?>