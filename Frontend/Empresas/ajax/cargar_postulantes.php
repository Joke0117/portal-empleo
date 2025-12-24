<?php
session_start();

// Validar sesión del Empleador
if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario']) || ($_SESSION['tipo_usuario'] ?? null) != 3) { // Asumiendo tipo 3 = Empleador
    header('Content-Type: application/json');
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

// Verificar clase API
if (!file_exists($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php")) {
    header('Content-Type: application/json');
    echo json_encode(["resultado" => 0, "mensaje" => "Error interno: No se encuentra la clase API."]);
    exit;
}
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();
$postfields = array();
header('Content-Type: application/json'); // Asegurar respuesta JSON

// Validar datos requeridos del GET
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['codigo_vacante']) && isset($_GET['codigo_empresa'])) {

    $idVacante = $_GET['codigo_vacante'];
    $codigoEmpresaQuery = $_GET['codigo_empresa'];
    $codigoEmpresaSesion = $_SESSION['codigo_origen'];

    // Seguridad: Validar que el código de empresa de la URL coincida con la sesión
    if ($codigoEmpresaQuery != $codigoEmpresaSesion) {
        echo json_encode(["resultado" => 0, "mensaje" => "Conflicto: El código de empresa no coincide con la sesión."]);
        exit;
    }

    // API Endpoint: GET /api/empresa/vacantes/{idVacante}/postulantes?codigo_empresa=...
    $urlApi = "empresa/vacantes/" . urlencode($idVacante) . "/postulantes";
    $requestType = "GET";
    // Pasamos el código de empresa en la query string
    $queryString = http_build_query(['codigo_empresa' => $codigoEmpresaSesion]);

    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $postfields);
    $api->close();

    // Interpretar respuesta
    if ($response && isset($response["http_code"])) {
        $httpCode = $response["http_code"];
        $rawBody = $response["body"] ?? null;
        $jsonBody = null;
        if (is_string($rawBody)) { $jsonBody = json_decode($rawBody, true); }
        elseif (is_array($rawBody)) { $jsonBody = $rawBody; }

        if ($httpCode == 200) {
            echo json_encode([
                "resultado" => 1,
                "mensaje" => "Postulantes cargados",
                "data" => $jsonBody["data"] ?? [], // La API devuelve { data: [...] }
                "titulo_vacante" => $jsonBody["titulo_vacante"] ?? null // Si la API devuelve el título
            ]);
        } else {
            $errorMessage = "Error API ({$httpCode}): ";
            $errorMessage .= ($jsonBody["message"] ?? "Error al cargar postulantes.");
            echo json_encode(["resultado" => 0, "mensaje" => $errorMessage]);
        }
    } else {
         echo json_encode(["resultado" => 0, "mensaje" => "No se recibió respuesta de la API."]);
    }
} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido o faltan datos requeridos (código vacante/empresa)."]);
}
?>