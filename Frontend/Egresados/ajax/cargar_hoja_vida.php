<?php
// --------------------------------------------------------
// CONFIGURACIÓN UTF-8 SIMPLE
// --------------------------------------------------------
header('Content-Type: application/json; charset=UTF-8');
mb_internal_encoding('UTF-8');

session_start();

// --------------------------------------------------------
// Validar sesión activa
// --------------------------------------------------------
if (
    !isset($_SESSION["RUTA_RAIZ"]) ||
    !isset($_SESSION['codigo_origen']) ||
    !isset($_SESSION['codigo_usuario'])
) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();

// --------------------------------------------------------
// Solo aceptar método GET
// --------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    $codigoEgresado = $_GET['codigo_egresado'] ?? null;
    $usuarioSistema = $_SESSION['codigo_usuario'];

    if (!$codigoEgresado) {
        echo json_encode(["resultado" => 0, "mensaje" => "No se pudo identificar al egresado."], JSON_UNESCAPED_UNICODE);
        $api->close();
        exit;
    }

    // --------------------------------------------------------
    // Preparar endpoint y parámetros
    // --------------------------------------------------------
    $urlApi = "egresado/hoja-vida";
    $requestType = "GET";

    $queryParams = [
        'codigo_egresado' => $codigoEgresado,
        'usuario_sistema' => $usuarioSistema
    ];
    $queryString = http_build_query($queryParams);

    // --------------------------------------------------------
    // Llamar a la API
    // --------------------------------------------------------
    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, null);
    $api->close();

    // --------------------------------------------------------
    // Procesar respuesta - SOLUCIÓN PRÁCTICA
    // --------------------------------------------------------
    if (isset($response["http_code"]) && $response["http_code"] == 200) {
        $data = $response["body"]["data"] ?? [];

        // 🔧 CONVERSIÓN DIRECTA A UTF-8
        function convertirAUTF8($valor)
        {
            if (!is_string($valor)) return $valor;

            // Si ya es UTF-8 válido, retornar tal cual
            if (mb_check_encoding($valor, 'UTF-8')) {
                return $valor;
            }

            // Intentar conversión desde Latin1 (el más común)
            $convertido = mb_convert_encoding($valor, 'UTF-8', 'ISO-8859-1');

            // Si la conversión produjo caracteres "Ã", significa que ya estaba en UTF-8 pero corrupto
            if (strpos($convertido, 'Ã') !== false) {
                // Aplicar utf8_decode para reparar doble codificación
                $convertido = utf8_decode($convertido);
            }

            return $convertido;
        }

        // Aplicar a todos los campos de texto
        array_walk_recursive($data, function (&$item, $key) {
            if (is_string($item)) {
                $item = convertirAUTF8($item);
            }
        });

        echo json_encode([
            "resultado" => 1,
            "mensaje" => "Perfil cargado correctamente.",
            "data" => $data
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } else {
        $errorMsg = "Error API (" . ($response["http_code"] ?? 'N/A') . "): " .
            ($response["body"]["message"] ?? "No se pudo cargar el perfil.");

        echo json_encode([
            "resultado" => 0,
            "mensaje" => $errorMsg,
            "respuesta_api_cruda" => $response["body"] ?? null
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} else {
    echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido."], JSON_UNESCAPED_UNICODE);
}
