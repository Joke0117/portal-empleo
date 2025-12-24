<?php
session_start();
if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION["codigo_usuario"])) { die("Error: Sesión no configurada."); }
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

echo "<h1>Probando API: Actualizar Formación Académica (PUT)</h1>";

// --- CONFIGURACIÓN ---
$idFormacionAActualizar = 1; // !! USA UN ID DE FORMACIÓN EXISTENTE !!
$codigoEgresado = 845;     // !! Código del egresado dueño de esa formación !!
$usuarioSistema = $_SESSION["codigo_usuario"]; // O un ID válido

$api = new apiWebinca();

// Endpoint + QueryString con IDs para PUT
$urlApi = "egresado/formacion/" . $idFormacionAActualizar . "?codigo_egresado=" . $codigoEgresado . "&usuario_sistema=" . $usuarioSistema;
$requestType = "PUT";

// --- DATOS A ENVIAR (BODY) ---
$postfields = array(
    // Datos a actualizar (validados por GuardarFormacionRequest)
    // No incluyas codigo_egresado ni usuario_sistema aquí para PUT
    "codigo_nivel_estudio" => 5, // !! Cambia a otro nivel válido !! (Ej: 5=Tecnólogo)
    "titulo" => "Tecnólogo en Desarrollo - ACTUALIZADO " . rand(100, 999),
    "institucion" => "Instituto Actualizado",
    "codigo_pais" => 1,
    "fecha_inicio" => "2024-01-10",
    "fecha_finalizacion" => "2025-01-10",
    "profesion" => "Desarrollador Web",
);

echo "<p><b>Enviando petición a:</b> {$urlApi}</p>";
echo "<p><b>Tipo:</b> {$requestType}</p>";
echo "<p><b>Con los datos en el cuerpo:</b></p><pre>" . print_r($postfields, true) . "</pre>";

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
    if ($response["http_code"] == 200) {
        echo "<p style='color:green; font-weight:bold;'>¡ÉXITO! Formación actualizada.</p>";
    } else {
        $msg = $response["body"]["message"] ?? 'Error desconocido.';
        echo "<p style='color:red; font-weight:bold;'>ERROR: " . htmlspecialchars($msg) . "</p>";
        if (isset($response["body"]["errors"])) { /* ... (mostrar errores) ... */ }
    }
} else { /* ... (error respuesta) ... */ }
$api->close();
?>