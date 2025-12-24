<?php
session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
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

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['codigo_vacante'])) {

    $idVacante = $_GET['codigo_vacante'];

    // ======================================================================
    // CORRECCIÓN DE SESIÓN: SIMULACIÓN SEGURA DE EMPRESA ID
    // ======================================================================
    $codigoEmpresaSesion = $_SESSION['codigo_origen'] ?? null;
    $tipoUsuario = $_SESSION['tipo_usuario'] ?? null;

    $codigoEmpresa = $codigoEmpresaSesion;

    // Si la sesión no es de tipo 3 (Empresa), forzamos ID 1 (Centro Inca)
    if ($tipoUsuario != 3) {
        $codigoEmpresa = 1;
    } elseif (empty($codigoEmpresa)) {
        $codigoEmpresa = 1; // Fallback
    }

    // API Endpoint: GET /api/empresa/vacantes/{id}
    $urlApi = "empresa/vacantes/" . urlencode($idVacante);
    $requestType = "GET";
    $queryString = http_build_query(['codigo_empresa' => $codigoEmpresa]);

    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $postfields);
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
                "mensaje" => "Detalle de vacante cargado",
                "data" => $jsonBody["data"] ?? null
            ]);
        } elseif ($httpCode == 404) {
            echo json_encode(["resultado" => 0, "mensaje" => "Vacante no encontrada."]);
        } else {
            // Manejo de errores 500/Otros
            $errorMessage = "Error API ({$httpCode}): ";
            $errorMsgFromApi = $jsonBody["message"] ?? "Error al cargar detalle.";
            $errorDebugFromApi = $jsonBody["debug_error"] ?? "";

            $errorMessage .= $errorMsgFromApi;

            echo json_encode([
                "resultado" => 0,
                "mensaje" => $errorMessage,
                "detalles" => $errorDebugFromApi
            ]);
        }
    } else {
        echo json_encode(["resultado" => 0, "mensaje" => "No se recibió respuesta de la API o la conexión falló."]);
    }
} else {
    echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido o falta el código de vacante."]);
}
