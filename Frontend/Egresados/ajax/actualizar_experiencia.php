<?php

session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();

if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $putData = json_decode(file_get_contents("php://input"), true);
} else {
    $putData = null;
}

$codigoEgresadoSesion = $_SESSION['codigo_origen'];
$usuarioSistemaSesion = $_SESSION['codigo_usuario'];

if ($putData !== null && isset($putData['codigo_experiencia']) && isset($putData['codigo_egresado']) && $putData['codigo_egresado'] == $codigoEgresadoSesion) {

    $idExperiencia = $putData['codigo_experiencia'];
    $urlApi = "egresado/experiencia/" . urlencode($idExperiencia); // API Endpoint: PUT /api/egresado/experiencia/{id}
    $requestType = "PUT";
    $queryString = "?codigo_egresado=" . urlencode($codigoEgresadoSesion) . "&usuario_sistema=" . urlencode($usuarioSistemaSesion);

    $postfields = $putData;
    unset($postfields['codigo_experiencia']);
    unset($postfields['codigo_egresado']);

    // Limpiar/convertir vacíos a null
    foreach ($postfields as $key => $value) {
        if ($value === '') {
            $postfields[$key] = null;
        }
    }
    if (empty($postfields['fecha_fin'])) {
        $postfields['fecha_fin'] = null;
    }

    $response = $api->sendRequest($urlApi . $queryString, $requestType, $postfields);
    $api->close();

    if ($response["http_code"] == 200) { // OK
        echo json_encode([
            "resultado" => 1,
            "mensaje" => $response["body"]["message"] ?? "Experiencia actualizada correctamente",
            "data" => $response["body"]["data"] ?? null
        ]);
    } else {
        $errorMsg = "Error API (" . $response["http_code"] . "): " . ($response["body"]["message"] ?? "No se pudo actualizar.");
        if (isset($response["body"]["errors"])) {
            $errorMsg .= " Detalles: " . json_encode($response["body"]["errors"]);
        }
        echo json_encode(["resultado" => 0, "mensaje" => $errorMsg]);
    }
} else {
    echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido, faltan datos o conflicto de egresado."]);
}
