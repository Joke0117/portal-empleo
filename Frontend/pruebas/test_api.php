<?php
session_start();
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

echo "<h1>Prueba Definitiva: Conexión Fantasma</h1>";

$api = new apiWebinca();

// Llamamos a la nueva ruta simple (recuerda que apiWebinca le pone el "api/" al inicio)
$urlApi = "test-conexion-modulo"; 
$requestType = "GET";

echo "<p><b>Enviando petición a:</b> {$urlApi}</p>";

$response = $api->sendRequest($urlApi, $requestType, []);

echo "<hr>";
echo "<h2>Respuesta Final de la API:</h2>";
echo "<pre>" . print_r($response, true) . "</pre>";

$api->close();
?>