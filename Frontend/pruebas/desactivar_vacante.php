<?php
session_start();
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

echo "<h1>Probando API: Desactivar Vacante (Soft Delete - Completo)</h1>";

// --- CONFIGURACIÓN ---
$idVacanteADesactivar = 1; 
$codigoEmpresa = 1; 
// ---------------------

$api = new apiWebinca();
$urlApi = "empresa/vacantes/" . $idVacanteADesactivar . "?codigo_empresa=" . $codigoEmpresa . "&usuario_sistema=" . $_SESSION["codigo_usuario"];
$requestType = "DELETE";
$postfields = []; 

echo "<p><b>Enviando petición a:</b> {$urlApi}</p>";

$response = $api->sendRequest($urlApi, $requestType, $postfields);

echo "<hr><h2>Respuesta COMPLETA:</h2><pre>"; print_r($response); echo "</pre><hr>";

if ($response && isset($response["http_code"])) {
    echo "<p><b>Código HTTP:</b> " . $response["http_code"] . "</p>";
    echo "<p><b>Cuerpo:</b></p><pre>" . print_r($response["body"], true) . "</pre>";
    if ($response["http_code"] == 200) { 
        echo "<p style='color:green; font-weight:bold;'>¡ÉXITO! Vacante desactivada.</p>";
    } else {
        $errorMessage = $response["body"]["error"] ?? ($response["body"]["message"] ?? 'Error desconocido.');
        echo "<p style='color:red; font-weight:bold;'>ERROR: " . $errorMessage . "</p>";
    }
} else {
    echo "<p style='color:red; font-weight:bold;'>ERROR: No hubo respuesta válida.</p>";
}
$api->close();
?>