<?php
session_start();

// 1. Validar sesión
if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_usuario'])) {
    header('Content-Type: application/json');
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();
$postfields = array();
header('Content-Type: application/json');

// 2. Validar parámetros de entrada
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['codigo_egresado'])) {

    $codigoEgresado = $_GET['codigo_egresado'];
    $usuarioSistema = $_SESSION['codigo_usuario'];

    /**
     * RUTA CORREGIDA: coincide con routes/api.php
     * Prefix: empleo/prestador
     * Path: /postulaciones/egresado/{id}/perfil
     */
    $urlApi = "empleo/prestador/postulaciones/egresado/" . urlencode($codigoEgresado) . "/perfil";
    $queryString = http_build_query(['usuario_sistema' => $usuarioSistema]);

    // 3. Ejecutar petición a la API
    $response = $api->sendRequest($urlApi . "?" . $queryString, "GET", $postfields);
    $api->close();

    if ($response && isset($response["http_code"])) {
        $httpCode = $response["http_code"];
        $rawBody = $response["body"] ?? null;
        $jsonBody = null;

        // Decodificar respuesta
        if (is_string($rawBody)) {
            $jsonBody = json_decode($rawBody, true);
        } elseif (is_array($rawBody)) {
            $jsonBody = $rawBody;
        }

        // 4. Manejo de respuesta exitosa
        if ($httpCode == 200) {
            echo json_encode([
                "resultado" => 1,
                "mensaje"   => "Perfil cargado correctamente",
                "data"      => $jsonBody["data"] ?? null
            ]);
        } 
        // 5. Manejo de errores detallados (Captura el debug de tu controlador)
        else {
            echo json_encode([
                "resultado"     => 0,
                // Prioriza 'mensaje' (usado en tu controlador) sobre 'message' (estándar Laravel)
                "mensaje"       => $jsonBody["mensaje"] ?? ($jsonBody["message"] ?? "Error al cargar perfil"),
                "debug"         => $jsonBody["debug"] ?? null,
                "error_detalle" => $jsonBody["error_detalle"] ?? "Error HTTP: " . $httpCode
            ]);
        }
    } else {
        echo json_encode(["resultado" => 0, "mensaje" => "No se recibió respuesta de la API"]);
    }
} else {
    echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido o faltan parámetros"]);
}
?>