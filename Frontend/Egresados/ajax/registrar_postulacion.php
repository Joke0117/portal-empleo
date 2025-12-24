<?php

session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['codigo_vacante'])) {

    $codigoVacante = $_POST['codigo_vacante'];
    // 1. CORRECCIÓN: Inicializar la variable de usuario sistema
    $codigoEgresadoSesion = $_SESSION['codigo_origen'];
    $usuarioSistemaSesion = $_SESSION['codigo_usuario'];

    // API Endpoint: POST /api/egresado/vacantes/{id}/postular
    $urlApi = "egresado/vacantes/" . urlencode($codigoVacante) . "/postular";
    $requestType = "POST";
    
    // 2. SOLUCIÓN DE PARCHE: Añadir los datos requeridos por Laravel (codigo_egresado y usuario_sistema) 
    //    directamente a la URL como Query Parameters. Esto bypassa la limitación de apiWebinca.
    $urlApi .= "?codigo_egresado=" . urlencode($codigoEgresadoSesion) . "&usuario_sistema=" . urlencode($usuarioSistemaSesion);

    // 3. El payload (postfields) solo necesita el código de vacante
    //    ya que los otros campos se enviaron por la URL.
    $postfields = [
        'codigo_vacante' => $codigoVacante,
    ]; 
    $response = $api->sendRequest($urlApi, $requestType, $postfields);
    $api->close();

    if ($response["http_code"] == 201) { // Created
        echo json_encode([
            "resultado" => 1,
            "mensaje" => $response["body"]["message"] ?? "Postulación registrada correctamente",
            "data" => $response["body"]["data"] ?? null
        ]);
    } else {
        // El error de la API ahora debería contener el mensaje de Laravel (ej. "Ya te has postulado a esta vacante")
        $errorMsg = "Error API (" . $response["http_code"] . "): " . ($response["body"]["message"] ?? "No se pudo postular.");
        if (isset($response["body"]["errors"])) {
            $errorMsg .= " Detalles: " . json_encode($response["body"]["errors"]);
        }
        echo json_encode(["resultado" => 0, "mensaje" => $errorMsg]);
    }
} else {
    echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido o falta el código de vacante."]);
}