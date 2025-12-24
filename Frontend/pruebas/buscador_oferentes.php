<?php
session_start();

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

echo "<h1>Probando API: Búsqueda de Oferentes (Egresados)</h1>";

// --- CONFIGURACIÓN DE LA PRUEBA ---


$filtros = [
    'palabra_clave' => 'perez',          // Busca por nombres, apellidos o perfil profesional.
    'nivel_estudio' => 4,           // 6 = Universitario. Busca egresados con ese nivel.
    'profesion' => 'sistemas',        // Busca egresados cuya profesión contenga "sistemas".
    'experiencia_min' => 24,          // Busca egresados con al menos 24 meses de experiencia total.
    'municipio' => '05001',           // Busca egresados que vivan en Medellín.
    //'aspiracion_max' => 3000000,      // Busca egresados con aspiración salarial menor o igual a 3 millones.
    //'teletrabajo' => true,            // Busca egresados que acepten teletrabajo.
];
// ---------------------------------

$api = new apiWebinca();

// Construye la URL con los filtros como parámetros de consulta
$queryString = http_build_query($filtros);
$urlApi = "empresa/oferentes/buscar?" . $queryString;

$requestType = "GET";

// Para GET, el cuerpo va vacío.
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

    if ($response["http_code"] == 200) {
        echo "<p style='color:green; font-weight:bold;'>¡ÉXITO! La búsqueda se realizó correctamente.</p>";
        if (isset($response["body"]["data"]) && count($response["body"]["data"]) > 0) {
            echo "<p>Se encontraron " . $response["body"]["total"] . " oferentes.</p>";
        } else {
            echo "<p>No se encontraron oferentes que coincidan con los filtros.</p>";
        }
    } else {
        $errorMessage = $response["body"]["error"] ?? ($response["body"]["message"] ?? 'Error desconocido.');
        echo "<p style='color:red; font-weight:bold;'>ERROR DETALLADO: " . $errorMessage . "</p>";
    }
} else {
    echo "<p style='color:red; font-weight:bold;'>ERROR: No se recibió una respuesta válida de la API.</p>";
}

$api->close();
?>