<?php
session_start();

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

echo "<h1>Probando API: Actualizar una Sede Existente</h1>";


$idSedeAActualizar = 1; 


$codigoEmpresa = 1;
// ---------------------------------

$api = new apiWebinca();

// La URL ahora incluye el ID de la sede y el método es PUT
$urlApi = "empresa/sedes/" . $idSedeAActualizar;
$requestType = "PUT";

// Datos que se enviarán en el cuerpo de la solicitud
$postfields = array(
    // Datos del formulario para actualizar
    "nombre" => "Sede Actualizada - El Poblado",
    "codigo_municipio" => "05001", 
    "direccion" => "Avenida Siempre Viva 742, Piso 10",
    "telefono" => "6049876543",

    // Datos de "sistema" que el controlador espera en el input
    "codigo_empresa" => $codigoEmpresa, 
    "usuario_sistema" => $_SESSION["codigo_usuario"]
);

echo "<p><b>Enviando petición a:</b> {$urlApi}</p>";
echo "<p><b>Con los datos:</b></p>";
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

    // Un UPDATE exitoso devuelve un código 200 OK
    if ($response["http_code"] == 200) {
        echo "<p style='color:green; font-weight:bold;'>¡ÉXITO! La sede fue actualizada correctamente.</p>";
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