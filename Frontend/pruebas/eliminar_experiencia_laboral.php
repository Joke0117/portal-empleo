<?php
session_start();
// Asegúrate que estas variables de sesión existan
if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION["codigo_usuario"])) {
    die("Error: Sesión no configurada.");
}
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

echo "<h1>Probando API: Eliminar (Desactivar) Experiencia Laboral (DELETE)</h1>";

// --- CONFIGURACIÓN ---
// !! AJUSTA ESTOS VALORES CON DATOS REALES DE TU BD !!
$idExperienciaAEliminar = 1; // !! ID de la experiencia a desactivar (debe existir) !!
$codigoEgresado = 845;    // !! Código del egresado dueño !!
$usuarioSistema = $_SESSION["codigo_usuario"]; // Usuario que realiza la acción

$api = new apiWebinca();

// Endpoint + QueryString con IDs para DELETE (Llama al método destroyExperiencia)
$urlApi = "egresado/experiencia/" . $idExperienciaAEliminar . "?codigo_egresado=" . $codigoEgresado . "&usuario_sistema=" . $usuarioSistema;
$requestType = "DELETE";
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

    $httpCode = $response["http_code"];
    $msg = $response["body"]["message"] ?? 'Error desconocido.';

    if ($httpCode == 200 && $msg == 'Experiencia desactivada') {
        echo "<p style='color:green; font-weight:bold;'>¡ÉXITO! Experiencia desactivada correctamente (Soft Delete).</p>";
    } elseif ($httpCode == 404) {
         echo "<p style='color:orange; font-weight:bold;'>AVISO: Recurso no encontrado (ID no existe o no pertenece al egresado).</p>";
    } elseif ($httpCode == 409) {
         echo "<p style='color:orange; font-weight:bold;'>AVISO: La experiencia ya estaba desactivada.</p>";
    } elseif ($httpCode >= 500) {
        echo "<p style='color:red; font-weight:bold;'>ERROR CRÍTICO ({$httpCode}): Fallo interno del servidor.</p>";
    } else {
        echo "<p style='color:red; font-weight:bold;'>ERROR ({$httpCode}): " . htmlspecialchars($msg) . "</p>";
    }
} else {
     echo "<p style='color:red; font-weight:bold;'>ERROR: No se recibió respuesta válida de la API.</p>";
}
$api->close();
?>