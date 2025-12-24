<?php
session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();
$postfields = array();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    // código_empresa se toma de la sesión para seguridad
    $codigoEmpresa = $_SESSION['codigo_origen']; 
    $queryParams = $_GET; // Recibe 'page' u otros filtros si los añades
    $queryParams['codigo_empresa'] = $codigoEmpresa; // Asegura el código de empresa

    $urlApi = "empresa/vacantes"; // API Endpoint: GET /api/empresa/vacantes
    $requestType = "GET";
    $queryString = http_build_query($queryParams);

    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $postfields);
    $api->close();

    if ($response["http_code"] == 200) {
        // La API devuelve directamente el objeto paginado
        echo json_encode([
            "resultado" => 1,
            "mensaje" => "Vacantes cargadas",
            "data" => $response["body"] ?? [] 
        ]);
    } else {
        echo json_encode([
            "resultado" => 0,
            "mensaje" => "Error API (" . $response["http_code"] . "): " . ($response["body"]["message"] ?? "Error al cargar vacantes.")
        ]);
    }
} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido."]);
}
?>