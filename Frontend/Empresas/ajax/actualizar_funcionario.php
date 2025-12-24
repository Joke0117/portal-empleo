<?php
session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();

if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
     $putData = json_decode(file_get_contents("php://input"), true);
} else {
    $putData = null;
}

if ($putData !== null && isset($putData['codigo_empresa_funcionario'])) {
    
    $idFuncionario = $putData['codigo_empresa_funcionario'];
    $urlApi = "empresa/funcionarios/" . urlencode($idFuncionario); // API Endpoint: PUT /api/empresa/funcionarios/{id}
    $requestType = "PUT";
    
    $queryString = http_build_query([
        'codigo_empresa' => $putData['codigo_empresa'],
        'usuario_sistema' => $putData['usuario_sistema']
    ]);

    // Eliminar IDs que ya están en la URL/query del cuerpo
    unset($putData['codigo_empresa_funcionario']); 
    unset($putData['codigo_empresa']);
    unset($putData['usuario_sistema']); 

    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $putData);
    $api->close();

    if ($response["http_code"] == 200) {
        echo json_encode(["resultado" => 1, "mensaje" => $response["body"]["message"] ?? "Funcionario actualizado.", "data" => $response["body"]["data"] ?? null]);
    } else {
        echo json_encode(["resultado" => 0, "mensaje" => "Error API (" . $response["http_code"] . "): " . ($response["body"]["message"] ?? "Error al actualizar funcionario.")]);
    }
} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido o datos incompletos."]);
}
?>