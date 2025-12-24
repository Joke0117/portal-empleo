<?php
session_start();

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

echo "<h1>Probando API: Crear Nueva Sede</h1>";

$resultado = 0;
$mensaje = "";

$api = new apiWebinca();

$urlApi = "empresa/sedes";
$requestType = "POST";

$postfields = array(
    "nombre" => "Sede INCA Web prueba",
    "codigo_empresa" => 1,
    "codigo_municipio" => "05001", 
    "direccion" => "Calle Falsa 123, Oficina 404",
    "telefono" => "6041234567",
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

    if ($response["http_code"] == 201) {
        echo "<p style='color:green; font-weight:bold;'>¡ÉXITO! La sede fue creada correctamente.</p>";
    } else {
        // mensaje de error en la respuesta
        $errorMessage = $response["body"]["error"] ?? ($response["body"]["message"] ?? 'Error desconocido.');
        echo "<p style='color:red; font-weight:bold;'>ERROR DETALLADO: " . $errorMessage . "</p>";
    }
} else {
    echo "<p style='color:red; font-weight:bold;'>ERROR: No se recibió una respuesta válida de la API.</p>";
}

$api->close();


echo json_encode(array("resultado" => $resultado, "mensaje" => $mensaje, "data" => $data));
?>