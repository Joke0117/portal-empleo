<?php
session_start();
// Asegúrate que estas variables de sesión existan
if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION["codigo_usuario"])) {
    die("Error: Sesión no configurada.");
}
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

echo "<h1>Probando API: Crear Formación Académica (POST)</h1>";

// --- CONFIGURACIÓN ---
$codigoEgresado = 845; // !! USA UN CODIGO_EGRESADO VÁLIDO !!
$usuarioSistema = $_SESSION["codigo_usuario"]; // O un ID válido para pruebas

$api = new apiWebinca();

$urlApi = "egresado/formacion"; // Endpoint para crear
$requestType = "POST";

// --- DATOS A ENVIAR (BODY) ---
$postfields = array(
    // IDs requeridos en el BODY para POST
    "codigo_egresado" => $codigoEgresado,
    "usuario_sistema" => $usuarioSistema,

    // Datos del formulario (validados por GuardarFormacionRequest)
    "codigo_nivel_estudio" => 4, // !! Usa un código válido de tbl_items_nivel_estudio !! (Ej: 4=Técnico)
    "titulo" => "Técnico en Sistemas " . rand(100, 999), // Título único para prueba
    "institucion" => "Instituto de Prueba", // Opcional
    "codigo_pais" => 1, // !! Usa un código válido de tbl_items_paises !! (Ej: 1=Colombia)
    "fecha_inicio" => "2024-05-15",
    "fecha_finalizacion" => "2024-05-15", // Formato YYYY-MM-DD (Opcional)
    "profesion" => "Técnico de Soporte", // Obligatorio si nivel aplica, sino 'NA'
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
    if ($response["http_code"] == 201) {
        echo "<p style='color:green; font-weight:bold;'>¡ÉXITO! Formación creada.</p>";
    } else {
        $msg = $response["body"]["message"] ?? 'Error desconocido.';
        echo "<p style='color:red; font-weight:bold;'>ERROR: " . htmlspecialchars($msg) . "</p>";
        // Mostrar errores de validación si existen
        if (isset($response["body"]["errors"])) {
            echo "<ul style='color:red;'>";
            foreach ($response["body"]["errors"] as $field => $errors) {
                foreach ($errors as $error) echo "<li><b>" . htmlspecialchars($field) . ":</b> " . htmlspecialchars($error) . "</li>";
            }
            echo "</ul>";
        }
    }
} else {
    echo "<p style='color:red; font-weight:bold;'>ERROR: No se recibió respuesta válida.</p>";
}
$api->close();
?>