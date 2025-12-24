<?php
session_start();
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

echo "<h1>Probando API: Ver Detalle de Vacante (Completo)</h1>";


$idVacanteAVer = 9; 
$codigoEmpresa = 10; 


$api = new apiWebinca();
$urlApi = "empresa/vacantes/" . $idVacanteAVer . "?codigo_empresa=" . $codigoEmpresa;
$requestType = "GET";
$postfields = []; 

echo "<p><b>Enviando petición a:</b> {$urlApi}</p>";

$response = $api->sendRequest($urlApi, $requestType, $postfields);

echo "<hr><h2>Respuesta COMPLETA:</h2><pre>"; print_r($response); echo "</pre><hr>";

if ($response && isset($response["http_code"])) {
    echo "<p><b>Código HTTP:</b> " . $response["http_code"] . "</p>";
    echo "<p><b>Cuerpo:</b></p><pre>" . print_r($response["body"], true) . "</pre>";
    if ($response["http_code"] == 200) {
        echo "<p style='color:green; font-weight:bold;'>¡ÉXITO! Datos de la vacante obtenidos.</p>";
    } else {
        $errorMessage = $response["body"]["error"] ?? ($response["body"]["message"] ?? 'Error desconocido.');
        echo "<p style='color:red; font-weight:bold;'>ERROR: " . $errorMessage . "</p>";
    }
} else {
    echo "<p style='color:red; font-weight:bold;'>ERROR: No hubo respuesta válida.</p>";
}
$api->close();
?>