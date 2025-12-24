<?php
session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();
$postfields = array();

// Los IDs vienen en la query string
if ($_SERVER['REQUEST_METHOD'] === 'DELETE' && isset($_GET['codigo_vacante']) && isset($_GET['codigo_empresa']) && isset($_GET['usuario_sistema'])) {

    $idVacante = $_GET['codigo_vacante'];
    $codigoEmpresaQuery = $_GET['codigo_empresa'];
    $usuarioSistemaQuery = $_GET['usuario_sistema'];
    
    if ($codigoEmpresaQuery != $_SESSION['codigo_origen']) {
        echo json_encode(["resultado" => 0, "mensaje" => "Conflicto de empresa."]);
        exit;
    }

    $urlApi = "empresa/vacantes/" . urlencode($idVacante); 
    $requestType = "DELETE";
    
    // Reconstruir query string para la API
    $queryString = http_build_query([
        'codigo_empresa' => $codigoEmpresaQuery,
        'usuario_sistema' => $usuarioSistemaQuery
    ]);

    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $postfields);
    $api->close();

    if ($response["http_code"] == 200 || $response["http_code"] == 204) { 
        echo json_encode([
            "resultado" => 1,
            "mensaje" => $response["body"]["message"] ?? "Vacante desactivada correctamente"
        ]);
    } else {
        echo json_encode([
            "resultado" => 0,
            "mensaje" => "Error API (" . $response["http_code"] . "): " . ($response["body"]["message"] ?? "No se pudo desactivar la vacante.")
        ]);
    }
} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido o faltan datos requeridos."]);
}
?>