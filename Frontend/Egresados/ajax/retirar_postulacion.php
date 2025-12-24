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

if ($_SERVER['REQUEST_METHOD'] === 'DELETE' && isset($_GET['codigo_postulacion']) && isset($_GET['codigo_egresado']) && isset($_GET['usuario_sistema'])) {

    $idPostulacion = $_GET['codigo_postulacion'];
    $codigoEgresadoQuery = $_GET['codigo_egresado'];
    $usuarioSistemaQuery = $_GET['usuario_sistema'];
    
    if ($codigoEgresadoQuery != $_SESSION['codigo_origen'] || $usuarioSistemaQuery != $_SESSION['codigo_usuario']) {
        echo json_encode(["resultado" => 0, "mensaje" => "Conflicto de sesión."]);
        exit;
    }

    $urlApi = "egresado/postulaciones/" . urlencode($idPostulacion); // DELETE /api/egresado/postulaciones/{id}
    $requestType = "DELETE";
    
    $queryString = http_build_query([
        'codigo_egresado' => $codigoEgresadoQuery,
        'usuario_sistema' => $usuarioSistemaQuery
    ]);

    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $postfields);
    $api->close();

    if ($response && isset($response["http_code"])) {
        $httpCode = $response["http_code"];
        $rawBody = $response["body"] ?? null;
        $jsonBody = null;
        if (is_string($rawBody)) { $jsonBody = json_decode($rawBody, true); }
        elseif (is_array($rawBody)) { $jsonBody = $rawBody; }

        if ($httpCode == 200 || $httpCode == 204) {
            echo json_encode([
                "resultado" => 1,
                "mensaje" => $jsonBody["message"] ?? "Postulación retirada correctamente"
            ]);
        } else {
            $errorMessage = "Error API ({$httpCode}): ";
            $errorMessage .= ($jsonBody["message"] ?? "No se pudo retirar la postulación.");
            echo json_encode(["resultado" => 0, "mensaje" => $errorMessage, "respuesta_api_cruda" => $rawBody]);
        }
    } else {
         echo json_encode(["resultado" => 0, "mensaje" => "No se recibió respuesta de la API."]);
    }
} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido o faltan datos requeridos."]);
}
?>