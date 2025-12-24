<?php
session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario']) || ($_SESSION['tipo_usuario'] ?? null) != 3) {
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

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['codigo_egresado']) && isset($_GET['codigo_empresa'])) {

    $codigoEgresado = $_GET['codigo_egresado'];
    $codigoEmpresa = $_GET['codigo_empresa'];
    $codigoEmpresaSesion = $_SESSION['codigo_origen'];

    if ($codigoEmpresa != $codigoEmpresaSesion) {
        echo json_encode(["resultado" => 0, "mensaje" => "No autorizado"]);
        exit;
    }

    // GET /api/empresa/egresados/{id}/perfil
    $urlApi = "empresa/egresados/" . urlencode($codigoEgresado) . "/perfil";
    $queryString = http_build_query(['codigo_empresa' => $codigoEmpresa]);

    $response = $api->sendRequest($urlApi . "?" . $queryString, "GET", $postfields);
    $api->close();

    if ($response && isset($response["http_code"])) {
        $httpCode = $response["http_code"];
        $rawBody = $response["body"] ?? null;
        $jsonBody = null;
        if (is_string($rawBody)) {
            $jsonBody = json_decode($rawBody, true);
        } elseif (is_array($rawBody)) {
            $jsonBody = $rawBody;
        }

        if ($httpCode == 200) {
            echo json_encode([
                "resultado" => 1,
                "mensaje" => "Perfil cargado correctamente",
                "data" => $jsonBody["data"] ?? null
            ]);
        } else {
            echo json_encode([
                "resultado" => 0,
                "mensaje" => $jsonBody["message"] ?? "Error al cargar perfil"
            ]);
        }
    } else {
        echo json_encode(["resultado" => 0, "mensaje" => "No se recibió respuesta de la API"]);
    }
} else {
    echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido o faltan parámetros"]);
}
?>