<?php
session_start();
if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION["codigo_usuario"])) { die("Error: Sesión no configurada."); }
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

echo "<h1>Probando API: Crear Experiencia Laboral (POST)</h1>";

$codigoEgresado = 845; // !! USA UN CODIGO_EGRESADO VÁLIDO !!
$usuarioSistema = $_SESSION["codigo_usuario"];

$api = new apiWebinca();
$urlApi = "egresado/experiencia";
$requestType = "POST";

// --- DATOS A ENVIAR (BODY) - CORREGIDOS ---
$postfields = array(
    "codigo_egresado" => $codigoEgresado,
    "usuario_sistema" => $usuarioSistema,

    // Datos del formulario (NOMBRES CORREGIDOS para coincidir con el Request)
    "nombre_cargo" => "Desarrollador Junior " . rand(100, 999), // Req
    "empresa" => "Empresa Ficticia S.A.S.", // CORREGIDO (antes empresa_experiencia) - Req
    "ocupacion" => "Programador Web", // Opcional
    "codigo_pais" => 1,                // CORREGIDO (antes codigo_pais_experiencia) - Req
    "codigo_departamento" => 8,       // CORREGIDO (antes codigo_departamento_experiencia) - Req
    "codigo_municipio" => "200",      // CORREGIDO (antes codigo_municipio_experiencia) - Nullable, String? Check Request (si, es string)
    "fecha_inicio" => "2023-01-15",     // CORREGIDO (antes fecha_inicio_experiencia) - Req
    "fecha_finalizacion" => null,     // CORREGIDO (antes fecha_fin_experiencia) - Nullable
    "funciones" => "Desarrollo y mantenimiento...", // Opcional
    "perfil" => "Rol inicial en desarrollo.",    // CORREGIDO (antes perfil_experiencia) - Nullable
    // "total_meses" // Lo calcula el backend o es nullable
);

echo "<p><b>Enviando petición a:</b> {$urlApi}</p>";
echo "<p><b>Tipo:</b> {$requestType}</p>";
echo "<p><b>Con los datos en el cuerpo:</b></p><pre>" . print_r($postfields, true) . "</pre>";

$response = $api->sendRequest($urlApi, $requestType, $postfields);

echo "<hr>";
echo "<h2>Respuesta API:</h2>";
echo "<pre>"; print_r($response); echo "</pre>";
echo "<hr>";

if ($response && isset($response["http_code"])) {
    echo "<p><b>Código HTTP:</b> " . $response["http_code"] . "</p>";
    echo "<p><b>Cuerpo:</b></p><pre>" . print_r($response["body"], true) . "</pre>";
    if ($response["http_code"] == 201) {
        echo "<p style='color:green; font-weight:bold;'>¡ÉXITO! Experiencia creada.</p>";
        // Verifica que 'data' ahora contenga los campos esperados
        if (isset($response['body']['data']) && !empty($response['body']['data'])) {
             echo "<p style='color:blue;'>Datos creados:</p><pre>" . print_r($response['body']['data'], true) . "</pre>";
        } else {
             echo "<p style='color:orange;'>Advertencia: Código 201 pero el objeto 'data' está vacío o ausente.</p>";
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