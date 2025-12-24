<?php
session_start();
if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_usuario'])) {
    header('Content-Type: application/json');
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida."]);
    exit;
}
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");
$api = new apiWebinca();
$postfields = array();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['codigo_vacante'])) {
    $codigoVacante = $_GET['codigo_vacante'];
    $usuarioSistema = $_SESSION['codigo_usuario'];

    // Ajusta la URL según tu api.php (ejemplo: empleo/prestador/vacantes/12)
    $urlApi = "empleo/prestador/vacantes/" . urlencode($codigoVacante);
    $queryString = http_build_query(['usuario_sistema' => $usuarioSistema]);

    $response = $api->sendRequest($urlApi . "?" . $queryString, "GET", $postfields);
    $api->close();

    if ($response && isset($response["http_code"])) {
        $httpCode = $response["http_code"];
        $rawBody = $response["body"] ?? null;
        $jsonBody = is_string($rawBody) ? json_decode($rawBody, true) : $rawBody;

        if ($httpCode == 200) {
            echo json_encode([
                "resultado" => 1,
                "mensaje" => "Vacante cargada",
                "data" => $jsonBody["data"] ?? null
            ]);
        } else {
            // MOSTRAR ERROR REAL DE LARAVEL
            echo json_encode([
                "resultado" => 0,
                "mensaje" => $jsonBody["mensaje"] ?? ($jsonBody["message"] ?? "Error al cargar vacante"),
                "debug" => $jsonBody["debug"] ?? null,
                "error_detalle" => $jsonBody["error_detalle"] ?? "Código HTTP: " . $httpCode
            ]);
        }
    } else {
        echo json_encode(["resultado" => 0, "mensaje" => "No se recibió respuesta de la API"]);
    }
}
?>