<?php
session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();
$postfields = array();

if ($_SERVER['REQUEST_METHOD'] === 'DELETE' && isset($_GET['codigo_empresa_funcionario'])) {

    $idFuncionario = $_GET['codigo_empresa_funcionario'];
    $urlApi = "empresa/funcionarios/" . urlencode($idFuncionario); // API Endpoint: DELETE /api/empresa/funcionarios/{id}
    $requestType = "DELETE";
    
    $queryString = http_build_query([
        'codigo_empresa' => $_GET['codigo_empresa'],
        'usuario_sistema' => $_GET['usuario_sistema']
    ]);

    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $postfields);
    $api->close();

    if ($response["http_code"] == 200 || $response["http_code"] == 204) {
        echo json_encode(["resultado" => 1, "mensaje" => $response["body"]["message"] ?? "Funcionario eliminado correctamente"]);
    } else {
        echo json_encode(["resultado" => 0, "mensaje" => "Error API (" . $response["http_code"] . "): " . ($response["body"]["message"] ?? "No se pudo eliminar el funcionario.")]);
    }
} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido o falta el código de funcionario."]);
}
?>