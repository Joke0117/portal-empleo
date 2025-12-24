<?php
header('Content-Type: application/json; charset=UTF-8');
mb_internal_encoding('UTF-8');
ini_set('default_charset', 'UTF-8');
session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();
$postfields = array();

$codigoEgresadoSesion = $_SESSION['codigo_origen'];
$usuarioSistemaSesion = $_SESSION['codigo_usuario'];

if ($_SERVER['REQUEST_METHOD'] === 'DELETE' && isset($_GET['codigo_experiencia']) && isset($_GET['codigo_egresado']) && $_GET['codigo_egresado'] == $codigoEgresadoSesion) {

    $idExperiencia = $_GET['codigo_experiencia'];
    $urlApi = "egresado/experiencia/" . urlencode($idExperiencia); // API Endpoint: DELETE /api/egresado/experiencia/{id}
    $requestType = "DELETE";
    $queryString = "?codigo_egresado=" . urlencode($codigoEgresadoSesion) . "&usuario_sistema=" . urlencode($usuarioSistemaSesion);

    $response = $api->sendRequest($urlApi . $queryString, $requestType, $postfields);
    $api->close();

    if ($response["http_code"] == 200 || $response["http_code"] == 204) {
        echo json_encode([
            "resultado" => 1,
            "mensaje" => $response["body"]["message"] ?? "Experiencia eliminada correctamente"
        ]);
    } else {
        echo json_encode([
            "resultado" => 0,
            "mensaje" => "Error API (" . $response["http_code"] . "): " . ($response["body"]["message"] ?? "No se pudo eliminar.")
        ]);
    }
} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido, faltan datos o conflicto de egresado."]);
}
?>