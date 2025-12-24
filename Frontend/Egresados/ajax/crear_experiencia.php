<?php

session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['codigo_egresado'])) {

    $codigoEgresadoPost = $_POST['codigo_egresado'];
    $codigoEgresadoSesion = $_SESSION['codigo_origen'];
    $usuarioSistemaSesion = $_SESSION['codigo_usuario'];

    if ($codigoEgresadoPost != $codigoEgresadoSesion) {
         echo json_encode(["resultado" => 0, "mensaje" => "Conflicto de Egresado."]);
    } else {
        $urlApi = "egresado/experiencia"; // API Endpoint: POST /api/egresado/experiencia
        $requestType = "POST";
        $postfields = $_POST;
        $postfields['usuario_sistema'] = $usuarioSistemaSesion;

        // Limpiar/convertir vacíos a null
        foreach ($postfields as $key => $value) {
            if ($value === '') { $postfields[$key] = null; }
        }
        if (empty($postfields['fecha_fin'])) { $postfields['fecha_fin'] = null; }

        $response = $api->sendRequest($urlApi, $requestType, $postfields);
        $api->close();

        if ($response["http_code"] == 201) { // Created
            echo json_encode([
                "resultado" => 1,
                "mensaje" => $response["body"]["message"] ?? "Experiencia creada correctamente",
                "data" => $response["body"]["data"] ?? null
            ]);
        } else {
            $errorMsg = "Error API (" . $response["http_code"] . "): " . ($response["body"]["message"] ?? "No se pudo crear.");
             if (isset($response["body"]["errors"])) { $errorMsg .= " Detalles: " . json_encode($response["body"]["errors"]); }
            echo json_encode(["resultado" => 0, "mensaje" => $errorMsg]);
        }
    }
} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido o faltan datos requeridos."]);
}
?>