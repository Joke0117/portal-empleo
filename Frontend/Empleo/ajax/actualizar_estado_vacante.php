<?php
session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();
header('Content-Type: application/json');

$requestMethod = $_SERVER['REQUEST_METHOD'];
$isPatchOrPut = ($requestMethod === 'PATCH' || $requestMethod === 'PUT');

if ($isPatchOrPut) {
    $bodyData = json_decode(file_get_contents("php://input"), true);
} else {
    $bodyData = null;
}

if ($isPatchOrPut && isset($bodyData['codigo_estado']) && isset($_GET['codigo_vacante']) && isset($_GET['usuario_sistema'])) {

    $idVacante = $_GET['codigo_vacante'];
    $usuarioSistemaQuery = $_GET['usuario_sistema'];
    $usuarioSistemaSesion = $_SESSION['codigo_usuario'];

    // Seguridad: Validar que el usuario de la query coincida con la sesión
    if ($usuarioSistemaQuery != $usuarioSistemaSesion) {
        echo json_encode(["resultado" => 0, "mensaje" => "Conflicto de usuario."]);
        exit;
    }

    $urlApi = "empleo/vacantes/" . urlencode($idVacante) . "/moderar";
    $requestType = $requestMethod;
    $queryString = http_build_query(['usuario_sistema' => $usuarioSistemaSesion]);

    $postfields = $bodyData;

    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $postfields);
    $api->close();

    // Interpretar respuesta
    if ($response && isset($response["http_code"])) {
        $httpCode = $response["http_code"];
        $rawBody = $response["body"] ?? null;

        // Parsear JSON
        $jsonBody = null;
        if (is_string($rawBody) && !empty($rawBody)) {
            $jsonBody = json_decode($rawBody, true);
        } elseif (is_array($rawBody)) {
            $jsonBody = $rawBody;
        }

        // ✅ RESPUESTA EXITOSA
        if ($httpCode == 200) {
            echo json_encode([
                "resultado" => 1,
                "mensaje" => $jsonBody["message"] ?? "Estado de vacante actualizado correctamente.",
                "data" => $jsonBody["data"] ?? null
            ]);
        }
        // ⚠️ ERROR DE VALIDACIÓN (422)
        elseif ($httpCode == 422) {
            $erroresValidacion = [];
            if (isset($jsonBody["errors"]) && is_array($jsonBody["errors"])) {
                foreach ($jsonBody["errors"] as $campo => $mensajes) {
                    $erroresValidacion[] = is_array($mensajes) ? implode(", ", $mensajes) : $mensajes;
                }
            }

            $mensajeError = "Error de validación: " . implode("; ", $erroresValidacion);
            if (empty($erroresValidacion)) {
                $mensajeError = $jsonBody["message"] ?? "Los datos enviados no son válidos.";
            }

            echo json_encode([
                "resultado" => 0,
                "mensaje" => $mensajeError,
                "detalles_validacion" => $jsonBody["errors"] ?? null
            ]);
        }
        // ❌ VACANTE NO ENCONTRADA (404)
        elseif ($httpCode == 404) {
            echo json_encode([
                "resultado" => 0,
                "mensaje" => "Vacante no encontrada. Puede que haya sido eliminada."
            ]);
        }
        // 🔥 ERROR DEL SERVIDOR (500)
        elseif ($httpCode == 500) {
            echo json_encode([
                "resultado" => 0,
                "mensaje" => "Error interno del servidor. Revise los logs de Laravel.",
                "error_detalle" => $jsonBody["error"] ?? $jsonBody["message"] ?? "Error desconocido",
                "respuesta_cruda" => $rawBody
            ]);
        }
        // ❓ OTROS ERRORES
        else {
            echo json_encode([
                "resultado" => 0,
                "mensaje" => "Error API ({$httpCode}): " . ($jsonBody["message"] ?? "Error desconocido"),
                "respuesta_cruda" => $rawBody
            ]);
        }
    } else {
        echo json_encode([
            "resultado" => 0,
            "mensaje" => "No se recibió respuesta de la API. Verifique la conexión."
        ]);
    }
} else {
    // Validar qué falta exactamente
    $faltantes = [];
    if (!$isPatchOrPut) $faltantes[] = "método debe ser PATCH o PUT";
    if (!isset($bodyData['codigo_estado'])) $faltantes[] = "codigo_estado en el body";
    if (!isset($_GET['codigo_vacante'])) $faltantes[] = "codigo_vacante en la URL";
    if (!isset($_GET['usuario_sistema'])) $faltantes[] = "usuario_sistema en la URL";

    echo json_encode([
        "resultado" => 0,
        "mensaje" => "Solicitud incompleta. Faltan: " . implode(", ", $faltantes)
    ]);
}
