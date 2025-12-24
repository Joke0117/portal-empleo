<?php
session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();
$postfields = array();

if ($_SERVER['REQUEST_METHOD'] === 'DELETE' && isset($_GET['codigo_sede'])) {

    $idSede = $_GET['codigo_sede'];
    $urlApi = "empresa/sedes/" . urlencode($idSede); // API Endpoint: DELETE /api/empresa/sedes/{id}
    $requestType = "DELETE";
    
    // IDs se pasan en la query string para validación
    $queryString = http_build_query([
        'codigo_empresa' => $_GET['codigo_empresa'],
        'usuario_sistema' => $_GET['usuario_sistema']
    ]);

    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $postfields);
    $api->close();

    if ($response["http_code"] == 200 || $response["http_code"] == 204) {
        echo json_encode(["resultado" => 1, "mensaje" => $response["body"]["message"] ?? "Sede eliminada correctamente"]);
    } else {
        echo json_encode(["resultado" => 0, "mensaje" => "Error API (" . $response["http_code"] . "): " . ($response["body"]["message"] ?? "No se pudo eliminar la sede.")]);
    }
} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido o falta el código de sede."]);
}
?>