<?php
// --------------------------------------------------------
// CONFIGURACIÓN UTF-8
// --------------------------------------------------------
header('Content-Type: application/json; charset=UTF-8');
mb_internal_encoding('UTF-8');

session_start();

if (!isset($_SESSION["RUTA_RAIZ"])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();
$postfields = array();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    $queryParams = $_GET;

    if (empty($queryParams['codigo_egresado'])) {
        echo json_encode(["resultado" => 0, "mensaje" => "Contexto de egresado no encontrado."]);
        $api->close();
        exit;
    }

    $urlApi = "egresado/dashboard";
    $requestType = "GET";
    $queryString = http_build_query($queryParams);

    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $postfields);
    $api->close();

    if ($response["http_code"] == 200) {
        $data = $response["body"] ?? [];

        // 🔧 APLICAR CONVERSIÓN UTF-8 A LOS DATOS DEL DASHBOARD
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

        // Aplicar a todos los campos de texto en el array de respuesta
        array_walk_recursive($data, function (&$item, $key) {
            if (is_string($item)) {
                $item = convertirAUTF8($item);
            }
        });

        echo json_encode([
            "resultado" => 1,
            "mensaje" => "Dashboard cargado",
            "data" => $data
        ], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode([
            "resultado" => 0,
            "mensaje" => "Error API (" . $response["http_code"] . "): " . ($response["body"]["message"] ?? "No se pudo cargar el dashboard.")
        ], JSON_UNESCAPED_UNICODE);
    }
} else {
    echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido."], JSON_UNESCAPED_UNICODE);
}
