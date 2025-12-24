<?php
session_start();

// Asegúrate que la ruta a tu clase API sea correcta
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

echo "<h1>Probando API: Registrar Nueva Empresa</h1>";

$api = new apiWebinca();

// Endpoint de la API
$urlApi = "empresa/registro"; // Asegúrate que sea la ruta correcta en api.php
$requestType = "POST";

// Datos a enviar en el cuerpo de la petición
$postfields = array(
    // Datos principales de la empresa
    "nombre" => "Empresa de Prueba Costeña SAS",
    "nit" => "900.123.456-" . rand(1, 9), // NIT único para cada prueba
    "email" => "contacto@" . uniqid() . ".prueba.com", // Email único
    "direccion" => "Calle Falsa 123, Barranquilla",
    "telefono" => "6051234567",
    "pagina_web" => "https://empresa-prueba.com",
    "representante_legal" => "Juan Valdez", // Se validará pero el controlador lo quitará para tbl_empresas

    // Códigos de catálogos / Llaves foráneas
    "codigo_tipo_documento" => 1,      // Se validará pero el controlador lo quitará para tbl_empresas
    "codigo_sector_produccion" => 1,   // Código válido existente
    "codigo_municipio" => "08001",    // Código DANE válido (mapea a codigo_ciudad)
    "codigo_barrio" => "0",           // ¡NUEVO! Valor por defecto como string o integer según tu BD

    // Campos lógicos / Sistema
    "politica_tratamiento_aceptada" => true, // Para pasar la validación 'accepted'
    "usuario_sistema" => $_SESSION["codigo_usuario"]
);

// Imprime la información de la petición
echo "<p><b>Enviando petición a:</b> {$urlApi}</p>";
echo "<p><b>Con los datos:</b></p>";
echo "<pre>" . print_r($postfields, true) . "</pre>";

// Envía la petición
$response = $api->sendRequest($urlApi, $requestType, $postfields);

echo "<hr>";
echo "<h2>Respuesta COMPLETA de la API (con print_r):</h2>";
echo "<pre>";
print_r($response);
echo "</pre>";
echo "<hr>";

// Interpreta la respuesta
if ($response && isset($response["http_code"])) {
    echo "<p><b>Código HTTP:</b> " . $response["http_code"] . "</p>";
    echo "<p><b>Cuerpo de la respuesta:</b></p>";
    echo "<pre>" . print_r($response["body"], true) . "</pre>";

    if ($response["http_code"] == 201) {
        echo "<p style='color:green; font-weight:bold;'>¡ÉXITO! La empresa fue registrada correctamente.</p>";
    } else {
        $errorMessage = $response["body"]["error"] ?? ($response["body"]["message"] ?? 'Error desconocido.');
        echo "<p style='color:red; font-weight:bold;'>ERROR DETALLADO: " . $errorMessage . "</p>";
        // Si hay errores de validación específicos, mostrarlos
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