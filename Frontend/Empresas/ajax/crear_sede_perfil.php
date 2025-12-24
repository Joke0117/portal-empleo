<?php
session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['codigo_empresa'])) {

    $urlApi = "empresa/sedes"; // API Endpoint: POST /api/empresa/sedes
    $requestType = "POST";
    
    // Todos los datos (incluyendo IDs de sesión) se envían en el cuerpo POST
    $postfields = $_POST;
    
    $response = $api->sendRequest($urlApi, $requestType, $postfields);
    $api->close();

    if ($response["http_code"] == 201) { // Created
        echo json_encode(["resultado" => 1, "mensaje" => $response["body"]["message"] ?? "Sede creada.", "data" => $response["body"]["data"] ?? null]);
    } else {
        echo json_encode(["resultado" => 0, "mensaje" => "Error API (" . $response["http_code"] . "): " . ($response["body"]["message"] ?? "Error al crear sede.")]);
    }
} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido o falta código de empresa."]);
}
?>