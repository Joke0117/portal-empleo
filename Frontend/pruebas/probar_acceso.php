<?php
session_start();
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

echo "<h1>Probando API: Obtener Info Básica por Cédula (GET)</h1>";


$documentoIdentidadEgresado = '1007639777';


$api = new apiWebinca();


$urlApi = "egresado/info-basica-por-cedula?documento_identidad=" . urlencode($documentoIdentidadEgresado);
$requestType = "GET";
$postfields = null; 

echo "<p><b>Enviando petición a:</b> {$urlApi}</p>";
echo "<p><b>Tipo de Petición:</b> {$requestType}</p>";


$response = $api->sendRequest($urlApi, $requestType, $postfields);

echo "<hr>";
echo "<h2>Respuesta COMPLETA de la API (con print_r):</h2>";
echo "<pre>";
print_r($response);
echo "</pre>";
echo "<hr>";

// --- INTERPRETAR LA RESPUESTA ---
if ($response && isset($response["http_code"])) {
    echo "<p><b>Código HTTP:</b> " . $response["http_code"] . "</p>";
    echo "<p><b>Cuerpo de la respuesta:</b></p>";
    echo "<pre>" . print_r($response["body"], true) . "</pre>";

    // Éxito si el código es 200 y contiene el 'codigo_egresado'
    if ($response["http_code"] == 200 && isset($response["body"]["data"]["codigo_egresado"])) {
        $codigoObtenido = $response["body"]["data"]["codigo_egresado"];
        $nombres = $response["body"]["data"]["nombres"] ?? 'N/A';
        $apellidos = $response["body"]["data"]["apellidos"] ?? 'N/A';
        echo "<p style='color:green; font-weight:bold;'>¡ÉXITO! Se obtuvo la información básica del egresado.</p>";
        echo "<p style='font-weight:bold;'>Código Egresado Obtenido: {$codigoObtenido}</p>";
        echo "<p>Nombres: {$nombres} {$apellidos}</p>";
        echo "<p>El frontend ahora debería guardar el código {$codigoObtenido} para usarlo en las siguientes llamadas.</p>";

    // Error específico de egresado no encontrado
    } elseif ($response["http_code"] == 404) {
         echo "<p style='color:orange; font-weight:bold;'>AVISO: No se encontró un egresado con el documento '{$documentoIdentidadEgresado}'. Verifica que la cédula sea correcta y exista en tbl_egresados.</p>";

    // Otros errores (Validación, Servidor, etc.)
    } else {
        $errorMessage = $response["body"]["error"] ?? ($response["body"]["message"] ?? 'Error desconocido.');
        echo "<p style='color:red; font-weight:bold;'>ERROR DETALLADO ({$response["http_code"]}): " . htmlspecialchars($errorMessage) . "</p>";
         // Mostrar errores de validación si existen (Código 400 o 422)
        if (isset($response["body"]["errors"])) {
            echo "<ul style='color:red;'>";
            foreach ($response["body"]["errors"] as $field => $errors) {
                foreach ($errors as $error) {
                    echo "<li><b>" . htmlspecialchars($field) . ":</b> " . htmlspecialchars($error) . "</li>";
                }
            }
            echo "</ul>";
        }
    }
} else {
    echo "<p style='color:red; font-weight:bold;'>ERROR: No se recibió una respuesta válida de la API (posible problema de conexión o configuración de apiWebinca).</p>";
    if (isset($api) && method_exists($api, 'getLastError')) { // Si tu clase tiene un método para ver el último error
        echo "<p>Último error de apiWebinca: " . htmlspecialchars($api->getLastError()) . "</p>";
    }
}

$api->close();
?>