<?php
// actualizar_formacion.php - Proxy PUT para actualizar formación (reemplazar archivo existente)
session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

// No imprimir nada antes de json_encode
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");
$api = new apiWebinca();

// Solo atender PUT
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $putData = json_decode(file_get_contents("php://input"), true);
} else {
    $putData = null;
}

$codigoEgresadoSesion = $_SESSION['codigo_origen'];
$usuarioSistemaSesion = $_SESSION['codigo_usuario'];

if ($putData !== null && isset($putData['codigo_formacion']) && isset($putData['codigo_egresado']) && $putData['codigo_egresado'] == $codigoEgresadoSesion) {

    $idFormacion = intval($putData['codigo_formacion']);
    $urlApi = "egresado/formacion/" . urlencode($idFormacion); // Endpoint en Laravel
    $requestType = "PUT";
    $queryString = "?codigo_egresado=" . urlencode($codigoEgresadoSesion) . "&usuario_sistema=" . urlencode($usuarioSistemaSesion);

    // Construir body para la API (no enviar codigo_formacion ni codigo_egresado en body si ya van en URL/query)
    $postfields = $putData;
    unset($postfields['codigo_formacion']);
    unset($postfields['codigo_egresado']);


    // Campos opcionales: permitir null si vienen vacíos
    if (array_key_exists('fecha_finalizacion', $postfields) && empty($postfields['fecha_finalizacion'])) {
        $postfields['fecha_finalizacion'] = null;
    }
    // Estos ya deberían ser null por el bucle superior, pero los dejamos si son necesarios por otra razón
    if (array_key_exists('codigo_pais', $postfields) && $postfields['codigo_pais'] === null) {
        $postfields['codigo_pais'] = null;
    }
    if (array_key_exists('profesion', $postfields) && $postfields['profesion'] === null) {
        $postfields['profesion'] = null;
    }

    // Verificación mínima (se mantiene, aunque Laravel la hace)
    $required = ['codigo_nivel_estudio', 'institucion', 'titulo', 'fecha_finalizacion', 'codigo_pais', 'profesion'];
    $faltantes = [];
    foreach ($required as $r) {
        if (!array_key_exists($r, $postfields) || $postfields[$r] === null) {
            $faltantes[] = $r;
        }
    }
    if (!empty($faltantes)) {
        echo json_encode(["resultado" => 0, "mensaje" => "Faltan campos obligatorios: " . implode(', ', $faltantes) . "."]);
        exit;
    }

    // Enviar petición al microservicio/API Laravel
    $response = $api->sendRequest($urlApi . $queryString, $requestType, $postfields);
    $api->close();

    if ($response["http_code"] == 200) { // OK
        echo json_encode([
            "resultado" => 1,
            "mensaje" => $response["body"]["message"] ?? "Formación actualizada correctamente",
            "data" => $response["body"]["data"] ?? null
        ]);
    } else {
        $httpCode = $response["http_code"];
        $responseBody = $response["body"];

        // 🔴 CORRECCIÓN 2: Captura detallada del error 500 para debug
        if ($httpCode >= 500) {
            $errorDetail = is_array($responseBody) ? json_encode($responseBody) : $responseBody;
            $errorMsg = "Error API ({$httpCode}): Revise la consola del navegador para la traza del error.";

            // Devolvemos el mensaje genérico, pero también el detalle completo en un campo nuevo
            echo json_encode([
                "resultado" => 0,
                "mensaje" => $errorMsg,
                "api_response_detail" => $errorDetail // <-- ¡Campo CLAVE para el debug!
            ]);
        } else {
            // Manejo de errores 4xx (validación, 404)
            $errorMsg = "Error API ({$httpCode}): " . ($responseBody["message"] ?? "No se pudo actualizar.");
            if (isset($responseBody["errors"])) {
                $errorMsg .= " Detalles: " . json_encode($responseBody["errors"]);
            }
            echo json_encode(["resultado" => 0, "mensaje" => $errorMsg]);
        }
    }
} else {
    echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido, faltan datos o conflicto de egresado."]);
}
