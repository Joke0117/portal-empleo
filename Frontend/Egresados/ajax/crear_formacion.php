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
        $urlApi = "egresado/formacion"; // API Endpoint: POST /api/egresado/formacion
        $requestType = "POST";
        $postfields = $_POST; // Usar todos los datos del POST
        $postfields['usuario_sistema'] = $usuarioSistemaSesion; // Asegurar usuario sistema

        // Limpiar/convertir valores vacíos a null si es necesario por la API
        foreach ($postfields as $key => $value) {
            if ($value === '') {
                 $postfields[$key] = null; // O mantener '' si la API lo prefiere
            }
        }

        $response = $api->sendRequest($urlApi, $requestType, $postfields);
        $api->close();

        if ($response["http_code"] == 201) { // Created
            echo json_encode([
                "resultado" => 1,
                "mensaje" => $response["body"]["message"] ?? "Formación creada correctamente",
                "data" => $response["body"]["data"] ?? null // Devolver el registro creado si la API lo manda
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