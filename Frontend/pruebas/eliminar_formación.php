<?php
session_start();
if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION["codigo_usuario"])) { die("Error: Sesión no configurada."); }
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

echo "<h1>Probando API: Eliminar (Desactivar) Formación Académica (DELETE)</h1>";

// --- CONFIGURACIÓN ---
$idFormacionAEliminar = 1; // !! USA UN ID DE FORMACIÓN ACTIVO Y EXISTENTE !!
$codigoEgresado = 845;    // !! Código del egresado dueño !!
$usuarioSistema = $_SESSION["codigo_usuario"];

$api = new apiWebinca();

// Endpoint + QueryString con IDs para DELETE (Esto llama al método destroyFormacion del controlador)
$urlApi = "egresado/formacion/" . $idFormacionAEliminar . "?codigo_egresado=" . $codigoEgresado . "&usuario_sistema=" . $usuarioSistema;
$requestType = "DELETE"; // Correcto: La acción solicitada es eliminar, el backend la implementa como desactivación.
$postfields = null; // DELETE no lleva cuerpo

echo "<p><b>Enviando petición a:</b> {$urlApi}</p>";
echo "<p><b>Tipo:</b> {$requestType}</p>";

// --- ENVIAR ---
$response = $api->sendRequest($urlApi, $requestType, $postfields);

// --- MOSTRAR RESPUESTA ---
echo "<hr>";
echo "<h2>Respuesta API:</h2>";
echo "<pre>"; print_r($response); echo "</pre>";
echo "<hr>";

if ($response && isset($response["http_code"])) {
    echo "<p><b>Código HTTP:</b> " . $response["http_code"] . "</p>";
    echo "<p><b>Cuerpo:</b></p><pre>" . print_r($response["body"], true) . "</pre>";
    // El controlador devuelve 200 OK si la desactivación fue exitosa
    if ($response["http_code"] == 200 && isset($response["body"]["message"]) && $response["body"]["message"] == 'Formación desactivada') {
        echo "<p style='color:green; font-weight:bold;'>¡ÉXITO! Formación desactivada correctamente (Soft Delete).</p>";
    } elseif ($response["http_code"] == 404) {
         echo "<p style='color:orange; font-weight:bold;'>AVISO: No se encontró la formación o no pertenece al egresado.</p>";
    } elseif ($response["http_code"] == 409) {
         echo "<p style='color:orange; font-weight:bold;'>AVISO: La formación ya estaba desactivada.</p>";
    }
     else {
        $msg = $response["body"]["message"] ?? 'Error desconocido.';
        echo "<p style='color:red; font-weight:bold;'>ERROR ({$response["http_code"]}): " . htmlspecialchars($msg) . "</p>";
    }
} else {
     echo "<p style='color:red; font-weight:bold;'>ERROR: No se recibió respuesta válida de la API.</p>";
}
$api->close();
?>