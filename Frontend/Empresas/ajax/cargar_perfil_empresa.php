<?php
session_start();

// --- INICIO SIMULACIÓN ---
// !! REEMPLAZA '1' CON UN codigo_empresa VÁLIDO Y EXISTENTE PARA TU PRUEBA !!
// Quita esta línea cuando el login real funcione
$_SESSION['codigo_origen'] = 1; // <--- ¡¡LÍNEA DE SIMULACIÓN!!
// Opcional: También simula el tipo de usuario si es necesario
$_SESSION['tipo_usuario'] = 3; // 3 = Empresario
// --- FIN SIMULACIÓN ---


// Validar sesión (ahora debería pasar gracias a la simulación O el login real)
if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    header('Content-Type: application/json');
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

// Verificar si RUTA_RAIZ es válido antes de incluir
if (!file_exists($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php")) {
    header('Content-Type: application/json');
    echo json_encode(["resultado" => 0, "mensaje" => "Error interno: No se encuentra la clase API."]);
    exit;
}
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();
$postfields = array();
header('Content-Type: application/json'); // Asegurar que la respuesta sea JSON

if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    // Usar el código de la sesión (sea real o simulada)
    $codigoEmpresa = $_SESSION['codigo_origen'];

    // Validar que codigoEmpresa sea un número válido (básico)
    if (empty($codigoEmpresa) || !is_numeric($codigoEmpresa)) {
        echo json_encode(["resultado" => 0, "mensaje" => "Código de empresa inválido en la sesión."]);
        exit;
    }

    $urlApi = "empresa/perfil"; // API Endpoint: GET /api/empresa/perfil
    $requestType = "GET";
    // Pasamos el código de empresa en la query string como lo espera la API
    $queryString = http_build_query(['codigo_empresa' => $codigoEmpresa]);

    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $postfields);
    $api->close();

    if ($response && isset($response["http_code"])) {
        $httpCode = $response["http_code"];
        $rawBody = $response["body"] ?? null;
        $jsonBody = null;

        // Intentar decodificar el cuerpo si es un string
        if (is_string($rawBody)) {
            $jsonBody = json_decode($rawBody, true);
        } elseif (is_array($rawBody)) { // Si apiWebinca ya lo decodificó
            $jsonBody = $rawBody;
        }

        if ($httpCode == 200) {
            echo json_encode([
                "resultado" => 1,
                "mensaje" => "Perfil cargado",
                "data" => $jsonBody["data"] ?? [] // Devolver data si existe
            ]);
        } elseif ($httpCode == 404) {
            echo json_encode(["resultado" => 0, "mensaje" => "Empresa con código {$codigoEmpresa} no encontrada."]);
        } else {
            // Manejo de otros errores (incluyendo 500)
            $errorMessage = "Error API ({$httpCode}): ";
            $errorDetails = null;

            if ($jsonBody && isset($jsonBody["message"])) {
                $errorMessage .= $jsonBody["message"];
            } else {
                $errorMessage .= "Error desconocido o respuesta no JSON válida desde la API.";
            }

            // Intentar extraer más detalles si es 500 y hay información extra
            if ($httpCode == 500 && $jsonBody) {
                $details = [];
                if (isset($jsonBody["exception"])) $details['exception'] = $jsonBody["exception"];
                if (isset($jsonBody["file"])) $details['file'] = $jsonBody["file"];
                if (isset($jsonBody["line"])) $details['line'] = $jsonBody["line"];
                if (isset($jsonBody["error"])) $details['error_message'] = $jsonBody["error"];
                // Podrías añadir trace si estuviera disponible y lo necesitaras
                if (!empty($details)) {
                    $errorDetails = $details;
                }
            }

            // Construir la respuesta final de error
            $finalResponse = [
                "resultado" => 0,
                "mensaje" => $errorMessage
            ];
            if ($errorDetails !== null) {
                $finalResponse["detalles_error_api"] = $errorDetails;
            }
            // Incluir el cuerpo crudo siempre ayuda a depurar
            $finalResponse["respuesta_api_cruda"] = $rawBody;

            echo json_encode($finalResponse);
        }
    } else {
        echo json_encode(["resultado" => 0, "mensaje" => "No se recibió respuesta de la API."]);
    }
} else {
    // Si el método no es GET
    echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido."]);
}
