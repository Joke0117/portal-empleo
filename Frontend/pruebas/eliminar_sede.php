<?php
session_start();

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

echo "<h1>Probando API: Desactivar una Sede (Soft Delete)</h1>";

// --- CONFIGURACIÓN DE LA PRUEBA ---
// 👇 ¡IMPORTANTE! Cambia este número por el 'codigo_sede' que quieras desactivar.
$idSedeADesactivar = 3; 

// 👇 El 'codigo_empresa' al que pertenece la sede.
$codigoEmpresa = 1;
// ---------------------------------

$api = new apiWebinca();

// ✅ La URL se construye con todos los códigos necesarios como parámetros de consulta.
$urlApi = "empresa/sedes/" . $idSedeADesactivar . "?codigo_empresa=" . $codigoEmpresa . "&usuario_sistema=" . $_SESSION["codigo_usuario"];

$requestType = "DELETE"; // El verbo HTTP sigue siendo DELETE para indicar la intención.

// ✅ El cuerpo de la petición va vacío, como debe ser.
$postfields = [];

echo "<p><b>Enviando petición a:</b> {$urlApi}</p>";

// 4. ENVIAR LA PETICIÓN A LA API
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

    // ✅ Un "soft delete" exitoso devuelve un código 200 OK.
    if ($response["http_code"] == 200) {
        echo "<p style='color:green; font-weight:bold;'>¡ÉXITO! La sede fue desactivada correctamente.</p>";
    } else {
        // Mensaje de error en la respuesta
        $errorMessage = $response["body"]["error"] ?? ($response["body"]["message"] ?? 'Error desconocido.');
        echo "<p style='color:red; font-weight:bold;'>ERROR DETALLADO: " . $errorMessage . "</p>";
    }
} else {
    echo "<p style='color:red; font-weight:bold;'>ERROR: No se recibió una respuesta válida de la API.</p>";
}

$api->close();
?>