<?php
session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();

// Leer datos PUT del body (esperando JSON)
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
     $putData = json_decode(file_get_contents("php://input"), true);
} else {
    $putData = null;
}

$codigoEmpresaSesion = $_SESSION['codigo_origen'];
$usuarioSistemaSesion = $_SESSION['codigo_usuario'];

if ($putData !== null) {
    // La API recibe el código de empresa y usuario_sistema en la query string
    $urlApi = "empresa/perfil"; // API Endpoint: PUT /api/empresa/perfil
    $requestType = "PUT";
    $queryString = http_build_query([
        'codigo_empresa' => $codigoEmpresaSesion, 
        'usuario_sistema' => $usuarioSistemaSesion
    ]);

    // Los datos del perfil van en el body
    $postfields = $putData;
    
    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $postfields);
    $api->close();

    if ($response["http_code"] == 200) {
        echo json_encode(["resultado" => 1, "mensaje" => $response["body"]["message"] ?? "Perfil actualizado.", "data" => $response["body"]["data"] ?? null]);
    } else {
        echo json_encode(["resultado" => 0, "mensaje" => "Error API (" . $response["http_code"] . "): " . ($response["body"]["message"] ?? "Error al actualizar perfil.")]);
    }
} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido o datos no recibidos."]);
}
?>