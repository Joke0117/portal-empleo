<?php
session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();

// Recibe datos via POST (FormData desde JS)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $urlApi = "empresa/vacantes"; // API Endpoint: POST /api/empresa/vacantes
    $requestType = "POST";


    $postfields = $_POST;

    // Asegurarse que los IDs correctos de sesión se envíen
    $postfields['codigo_empresa'] = $_SESSION['codigo_origen'];
    $postfields['usuario_sistema'] = $_SESSION['codigo_usuario'];

    // Convertir valores 'on' de checkboxes a '1' si es necesario por la API
    // (FormData envía 'on' si está marcado, nada si no lo está)
    // El Request de Laravel debería manejar 'on' como true si la regla es 'boolean'

    $response = $api->sendRequest($urlApi, $requestType, $postfields);
    $api->close();

    if ($response["http_code"] == 201) { // Created
        echo json_encode([
            "resultado" => 1,
            "mensaje" => $response["body"]["message"] ?? "Vacante creada.",
            "data" => $response["body"]["data"] ?? null
        ]);
    } else {
        $errorMsg = "Error API (" . $response["http_code"] . "): " . ($response["body"]["message"] ?? "Error al crear vacante.");
        if (isset($response["body"]["errors"])) {
            $errorMsg .= " Detalles: " . json_encode($response["body"]["errors"]);
        }
        echo json_encode(["resultado" => 0, "mensaje" => $errorMsg]);
    }
} else {
    echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido."]);
}
