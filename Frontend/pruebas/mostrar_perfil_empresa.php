<?php
session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    // Asegúrate de enviar JSON también en caso de error de sesión
    header('Content-Type: application/json');
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();
$postfields = array();

// Siempre prepara para devolver JSON
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['codigo_empresa'])) {

    $codigoEmpresa = $_GET['codigo_empresa'];
    // Validar si el código de empresa de la URL coincide con la sesión por seguridad
    if ($codigoEmpresa != $_SESSION['codigo_origen']) {
        echo json_encode(["resultado" => 0, "mensaje" => "Conflicto: El código de empresa no coincide con la sesión."]);
        exit;
    }

    $urlApi = "empresa/perfil"; // API Endpoint: GET /api/empresa/perfil
    $requestType = "GET";
    $queryString = http_build_query(['codigo_empresa' => $codigoEmpresa]);

    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $postfields);
    $api->close();

    if ($response && isset($response["http_code"])) {
        if ($response["http_code"] == 200) {
            echo json_encode([
                "resultado" => 1,
                "mensaje" => "Perfil cargado",
                "data" => $response["body"]["data"] ?? []
            ]);
        } elseif ($response["http_code"] == 404) {
             echo json_encode(["resultado" => 0, "mensaje" => "Empresa no encontrada."]);
        } else {
            // --- Manejo Detallado del Error ---
            $httpCode = $response["http_code"];
            $errorMessage = "Error API ({$httpCode}): ";
            $errorDetails = null; // Para detalles específicos del 500

            if (isset($response["body"]) && is_array($response["body"])) {
                $body = $response["body"];
                $errorMessage .= $body["message"] ?? "Error desconocido desde la API.";

                // Si es 500, intenta extraer más info (si Laravel la envía en modo debug)
                if ($httpCode == 500) {
                    $details = [];
                    if (isset($body["exception"])) $details['exception'] = $body["exception"];
                    if (isset($body["file"])) $details['file'] = $body["file"];
                    if (isset($body["line"])) $details['line'] = $body["line"];
                    if (isset($body["trace"])) $details['trace_preview'] = array_slice($body["trace"] ?? [], 0, 3); // Primeras líneas del trace
                    if (isset($body["error"])) $details['error_message'] = $body["error"]; // A veces se usa esta clave

                    if(!empty($details)){
                        $errorDetails = $details;
                    } else {
                        // Si no hay detalles específicos, al menos muestra el body completo
                         $errorDetails = ['raw_body' => $body];
                    }
                }

            } else {
                $errorMessage .= "La respuesta de la API no fue un JSON válido o estaba vacía.";
                $errorDetails = ['raw_response' => $response["body"] ?? null]; // Muestra la respuesta cruda si no es JSON
            }

            $finalResponse = [
                "resultado" => 0,
                "mensaje" => $errorMessage
            ];
            if ($errorDetails !== null) {
                $finalResponse["detalles_error"] = $errorDetails; // Añade los detalles extraídos
            }
            echo json_encode($finalResponse);
            // --- Fin Manejo Detallado ---
        }
    } else {
         echo json_encode(["resultado" => 0, "mensaje" => "No se recibió respuesta de la API."]);
    }
} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido o falta el código de empresa."]);
}
?>