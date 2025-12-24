<?php
session_start();
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");
echo "<h1>Probando API: Actualizar Datos Personales (PUT)</h1>";

// --- CONFIGURACIÓN ---
$codigoEgresado = 845;


$api = new apiWebinca();

$urlApi = "egresado/hoja-vida?codigo_egresado=" . $codigoEgresado . "&usuario_sistema=" . $_SESSION["codigo_usuario"];
$requestType = "PUT";


$postfields = array(
    // Datos validados por ActualizarDatosPersonalesRequest (excluyendo codigo_egresado y usuario_sistema)
    //"nombres" => "Nombre Final PUT " . rand(1, 100),
    //"apellidos" => "Apellido Final PUT " . rand(1, 100),
    //"codigo_tipo_documento" => 2, // EJ: CC (Verificar código real)
    //"documento_identidad" => "123456789", // Documento del egresado
    "fecha_nacimiento" => "1996-02-15", // Formato YYYY-MM-DD
    "codigo_pais_nacimiento" => 1,      // EJ: Colombia (Verificar)
    "codigo_departamento_nacimiento" => 5, // EJ: Antioquia (Verificar)
    "codigo_municipio_nacimiento" => 6, // EJ: Medellín (Verificar PK de tbl_items_municipios)
    "codigo_genero" => 1,             // EJ: Masculino (Verificar)
    "codigo_pais_residencia" => 1,      // EJ: Colombia
    "codigo_departamento_residencia" => 8, // EJ: Atlántico
    "codigo_municipio_residencia" => 200, // EJ: Barranquilla (Verificar PK)
    "telefono_movil" => "3019876543",
    "email" => "egresado_put_" . uniqid() . "@correo.test", // Email único
    "perfil_profesional" => "Perfil profesional actualizado via script PUT final.",
    "codigo_aspiracion_salarial" => 3, // EJ: < $1M (Verificar código real)
    "telefono_fijo" => null,            // Opcional
    "direccion_calle" => "Calle Falsa 456", // Opcional
    "direccion_casa" => "Apto 102",        // Opcional
);

echo "<p><b>Enviando petición a:</b> {$urlApi}</p>";
echo "<p><b>Con los datos en el cuerpo:</b></p><pre>" . print_r($postfields, true) . "</pre>";

// 4. ENVIAR LA PETICIÓN
$response = $api->sendRequest($urlApi, $requestType, $postfields);

echo "<hr>";
echo "<h2>Respuesta COMPLETA de la API (con print_r):</h2>";
echo "<pre>";
print_r($response);
echo "</pre>";
echo "<hr>";

// 5. INTERPRETAR LA RESPUESTA
if ($response && isset($response["http_code"])) {
    echo "<p><b>Código HTTP:</b> " . $response["http_code"] . "</p>";
    echo "<p><b>Cuerpo de la respuesta:</b></p>";
    echo "<pre>" . print_r($response["body"], true) . "</pre>";

    if ($response["http_code"] == 200) {
        echo "<p style='color:green; font-weight:bold;'>¡ÉXITO! El perfil del egresado fue actualizado/creado correctamente.</p>";
    } else {
        $errorMessage = $response["body"]["error"] ?? ($response["body"]["message"] ?? 'Error desconocido.');
        echo "<p style='color:red; font-weight:bold;'>ERROR DETALLADO: " . $errorMessage . "</p>";
         // Mostrar errores de validación si existen (Código 422)
        if (isset($response["body"]["errors"])) {
            echo "<ul style='color:red;'>";
            foreach ($response["body"]["errors"] as $field => $errors) {
                foreach ($errors as $error) {
                    echo "<li><b>{$field}:</b> {$error}</li>";
                }
            }
            echo "</ul>";
        }
    }
} else {
    echo "<p style='color:red; font-weight:bold;'>ERROR: No se recibió una respuesta válida de la API.</p>";
}

$api->close();
?>