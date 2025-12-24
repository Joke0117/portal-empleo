<?php

session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();
$postfields = array(); 

$codigoEgresadoSesion = $_SESSION['codigo_origen'];
$usuarioSistemaSesion = $_SESSION['codigo_usuario'];

// El ID de postulación viene en la URL/GET, junto con los IDs de validación
if ($_SERVER['REQUEST_METHOD'] === 'DELETE' && isset($_GET['codigo_postulacion'])) {

    $idPostulacion = $_GET['codigo_postulacion'];
    
    // Endpoint: DELETE /api/egresado/postulaciones/{id}
    $urlApi = "egresado/postulaciones/" . urlencode($idPostulacion); 
    $requestType = "DELETE";
    
    // Los IDs de sesión se pasan en la query string para que Laravel los valide
    $queryString = "?codigo_egresado=" . urlencode($codigoEgresadoSesion) . "&usuario_sistema=" . urlencode($usuarioSistemaSesion);

    $response = $api->sendRequest($urlApi . $queryString, $requestType, $postfields);
    $api->close();

    if ($response["http_code"] == 200 || $response["http_code"] == 204) { // OK o No Content
        echo json_encode([
            "resultado" => 1,
            "mensaje" => $response["body"]["message"] ?? "Postulación retirada correctamente"
        ]);
    } else {
        echo json_encode([
            "resultado" => 0,
            "mensaje" => "Error API (" . $response["http_code"] . "): " . ($response["body"]["message"] ?? "No se pudo retirar la postulación.")
        ]);
    }
} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido o falta el código de postulación."]);
}
?>