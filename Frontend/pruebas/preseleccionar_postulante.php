<?php
session_start();

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

echo "<h1>Probando API: Preseleccionar Postulantes</h1>";

$codigoEmpresa = 1; 


$codigosPostulacion = [1, 3, 5]; 
// ---------------------------------

$api = new apiWebinca();

// La URL se construye con los códigos de sistema como parámetros de consulta.
$urlApi = "empresa/postulantes/preseleccionar?codigo_empresa=" . $codigoEmpresa . "&usuario_sistema=" . $_SESSION["codigo_usuario"];

// La ruta usa el método POST.
$requestType = "POST";

// El cuerpo de la petición contiene el array con los códigos de postulación.
$postfields = array(
    "postulaciones" => $codigosPostulacion
);

echo "<p><b>Enviando petición a:</b> {$urlApi}</p>";
echo "<p><b>Con los datos en el cuerpo:</b></p>";
echo "<pre>" . print_r($postfields, true) . "</pre>";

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

    // Una preselección exitosa devuelve un código 200 OK.
    if ($response["http_code"] == 200) {
        echo "<p style='color:green; font-weight:bold;'>¡ÉXITO! Los postulantes fueron preseleccionados correctamente.</p>";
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