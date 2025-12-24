<?php 

session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

// --- LEER JSON DEL CUERPO DE LA PETICIÓN ---
$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, TRUE);

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();
header('Content-Type: application/json');

// Validar si el código viene en $_POST o en el JSON decodificado
$codigoPostulacion = $_POST['codigo_postulacion'] ?? $input['codigo_postulacion'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $codigoPostulacion) {

    $codigoEgresadoSesion = $_SESSION['codigo_origen'];
    $usuarioSistemaSesion = $_SESSION['codigo_usuario'];

    // API Endpoint: PUT /api/egresado/postulaciones/{id}/reactivar
    $urlApi = "egresado/postulaciones/" . urlencode($codigoPostulacion) . "/reactivar";
    $requestType = "PUT"; // Laravel espera PUT según tu archivo de rutas
    
    // Parámetros de query para el controlador
    $urlApi .= "?codigo_egresado=" . urlencode($codigoEgresadoSesion) . "&usuario_sistema=" . urlencode($usuarioSistemaSesion);

    $postfields = []; 
    
    $response = $api->sendRequest($urlApi, $requestType, $postfields);
    $api->close();

    if ($response["http_code"] == 200) {
        echo json_encode([
            "resultado" => 1,
            "mensaje" => $response["body"]["message"] ?? "Postulación reactivada correctamente",
            "data" => $response["body"]["data"] ?? null
        ]);
    } else {
        $errorMsg = "Error API (" . $response["http_code"] . "): " . ($response["body"]["message"] ?? "No se pudo reactivar.");
        echo json_encode(["resultado" => 0, "mensaje" => $errorMsg]);
    }
} else {
    echo json_encode(["resultado" => 0, "mensaje" => "Falta el código de postulación o método inválido."]);
}