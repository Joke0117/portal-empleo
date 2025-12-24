<?php
session_start();
if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION["codigo_usuario"])) {
    die("Error: Sesión no configurada.");
}
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

echo "<h1>Probando API: Actualizar Experiencia Laboral (PUT via POST Spoofing)</h1>";

// --- CONFIGURACIÓN ---
$idExperienciaAActualizar = 2; // ID de la experiencia a actualizar
$codigoEgresado = 845;           // Código del egresado dueño
$usuarioSistema = $_SESSION["codigo_usuario"];

$api = new apiWebinca();

// Endpoint para POST con el ID en la URL
$urlApi = "egresado/experiencia/" . $idExperienciaAActualizar;
$requestType = "POST"; // *** CAMBIO CLAVE: Usamos POST ***

// --- DATOS A ENVIAR (BODY) ---
$postfields = array(
    // *** CAMBIO CLAVE 1: Spoofing del método ***
    "_method" => "PUT", 
    
    // *** CAMBIO CLAVE 2: Incluir IDs en el cuerpo para auditoría ***
    "codigo_egresado" => $codigoEgresado, 
    "usuario_sistema" => $usuarioSistema,

    // Datos a actualizar (igual que antes, ya corregidos los nombres)
    "nombre_cargo" => "Desarrollador Semi-Senior - ACTUALIZADO " . rand(100, 999),
    "empresa" => "Otra Empresa",
    "ocupacion" => "Backend Developer",
    "codigo_pais" => 1,
    "codigo_departamento" => 5,
    "codigo_municipio" => "6", 
    "fecha_inicio" => "2022-06-01",
    // Asegúrate de que 'fecha_finalizacion' se envíe como 'null' o se omita si el valor es null. 
    // Para simplificar, lo enviamos como string. Si el valor es null en PHP, apiWebinca debe manejarlo.
    "fecha_finalizacion" => "2024-12-31", 
    "funciones" => "Funciones actualizadas: API REST, bases de datos.",
    "perfil" => "Rol con más responsabilidades.",
);

echo "<p><b>Enviando petición a:</b> {$urlApi}</p>";
echo "<p><b>Tipo:</b> {$requestType} (Method Spoofed to PUT)</p>";
echo "<p><b>Con los datos en el cuerpo:</b></p><pre>" . print_r($postfields, true) . "</pre>";

$response = $api->sendRequest($urlApi, $requestType, $postfields);

echo "<hr>";
echo "<h2>Respuesta API:</h2>";
echo "<pre>"; print_r($response); echo "</pre>";
echo "<hr>";

if ($response && isset($response["http_code"])) {
    echo "<p><b>Código HTTP:</b> " . $response["http_code"] . "</p>";
    echo "<p><b>Cuerpo:</b></p><pre>" . print_r($response["body"], true) . "</pre>";
    if ($response["http_code"] == 200) { // El éxito de la actualización es 200 OK
        echo "<p style='color:green; font-weight:bold;'>¡ÉXITO! Experiencia actualizada.</p>";
        if (isset($response['body']['data']) && !empty($response['body']['data'])) {
             echo "<p style='color:blue;'>Datos actualizados:</p><pre>" . print_r($response['body']['data'], true) . "</pre>";
        } else {
             echo "<p style='color:orange;'>Advertencia: Código 200 pero el objeto 'data' está vacío o ausente.</p>";
        }
    } else {
        $msg = $response["body"]["message"] ?? 'Error desconocido.';
        echo "<p style='color:red; font-weight:bold;'>ERROR ({$response["http_code"]}): " . htmlspecialchars($msg) . "</p>";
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