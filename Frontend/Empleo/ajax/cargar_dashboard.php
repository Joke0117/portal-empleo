<?php
// --------------------------------------------------------
// CONFIGURACIÓN UTF-8
// --------------------------------------------------------
header('Content-Type: application/json; charset=UTF-8');
mb_internal_encoding('UTF-8');

session_start();

// --------------------------------------------------------
// VALIDAR SESIÓN
// --------------------------------------------------------
if (!isset($_SESSION["RUTA_RAIZ"])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida."]);
    exit;
}

// --------------------------------------------------------
// DEPENDENCIAS
// --------------------------------------------------------
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();
$postfields = array();

// --------------------------------------------------------
// SOLO SE PERMITE GET
// --------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    // Aquí puedes leer parámetros cuando el dashboard sea real
    // Ej: $codigoPrestador = $_GET['codigo_prestador'] ?? null;

    // Por ahora: no pedimos parámetros obligatorios
    // Solo cargamos dashboard general
    $urlApi = "empleo/dashboard";   // <<< Ajusta cuando exista el endpoint real
    $requestType = "GET";

    // Construir query string (aunque esté vacío)
    $queryString = http_build_query($_GET);

    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $postfields);
    $api->close();

    // --------------------------------------------------------
    // RESPUESTA API EXITOSA
    // --------------------------------------------------------
    if ($response["http_code"] == 200) {

        $data = $response["body"] ?? [];

        // FUNCIÓN DE SANITIZACIÓN UTF-8
        function convertirAUTF8($valor)
        {
            if (!is_string($valor)) return $valor;

            if (mb_check_encoding($valor, 'UTF-8')) return $valor;

            $convertido = mb_convert_encoding($valor, 'UTF-8', 'ISO-8859-1');

            if (strpos($convertido, 'Ã') !== false) {
                $convertido = utf8_decode($convertido);
            }

            return $convertido;
        }

        // Aplicar a todos los elementos
        array_walk_recursive($data, function (&$item, $key) {
            if (is_string($item)) {
                $item = convertirAUTF8($item);
            }
        });

        echo json_encode([
            "resultado" => 1,
            "mensaje"  => "Dashboard cargado correctamente.",
            "data"     => $data
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // --------------------------------------------------------
    // RESPUESTA API CON ERROR
    // --------------------------------------------------------
    echo json_encode([
        "resultado" => 0,
        "mensaje"   => "Error API (" . $response["http_code"] . "): " .
            ($response["body"]["message"] ?? "No se pudo cargar el dashboard.")
    ], JSON_UNESCAPED_UNICODE);
    exit;
} else {
    echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido."], JSON_UNESCAPED_UNICODE);
    exit;
}
