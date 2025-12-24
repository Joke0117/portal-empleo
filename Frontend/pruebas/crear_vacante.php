<?php
session_start();
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

echo "<h1>Probando API: Crear Nueva Vacante</h1>";

$codigoEmpresa = 10;

$api = new apiWebinca();
$urlApi = "empresa/vacantes"; // URL genérica para store
$requestType = "POST";

$postfields = array(
    // ✅ Códigos enviados en el cuerpo (input)
    "codigo_empresa" => $codigoEmpresa,
    "usuario_sistema" => $_SESSION["codigo_usuario"],

    // Datos del formulario
    "codigo_vacante_spe" => "VAC-PR-" . uniqid(),
    "titulo" => "Analista de Datos Jr.",
    "descripcion" => "Analizar datos, generar reportes...",
    "cargo" => "Analista",
    "cantidad" => 1,
    "fecha_publicacion" => date('Y-m-d'),
    "fecha_cierre" => date('Y-m-d', strtotime('+2 months')),
    "tipo_salario" => "ABSOLUTO",
    "salario_min" => 2800000,
    "salario_max" => null,
    "salario_texto" => null,
    "codigo_tipo_contrato" => 1, // Fijo (Verificar código)
    "codigo_nivel_estudio" => 5, // Comentado si tabla no existe
    //"codigo_sector_economico" => 1, // (Verificar código)
    "municipios" => ["05001"], // Medellín (Verificar código DANE)
    "codigo_tipo_documento" => 1, // NIT (Verificar código)
    "documento_identidad" => "900111222-3", // Nombre con errata
    "razon_social" => "Empresa Analítica SAS",
    "disciplina_profesion" => "Estadística o afines",
    "experiencia_meses" => 6,
    "teletrabajo" => false,
    "discapacidad" => false,
    "confidencialidad" => false,
    "excepcion_publicacion" => false,
    "url_detalle" => null
);

echo "<p><b>Enviando petición a:</b> {$urlApi}</p>";
echo "<p><b>Con los datos en el cuerpo:</b></p><pre>" . print_r($postfields, true) . "</pre>";

$response = $api->sendRequest($urlApi, $requestType, $postfields);

echo "<hr><h2>Respuesta COMPLETA:</h2><pre>"; print_r($response); echo "</pre><hr>";

if ($response && isset($response["http_code"])) {
    echo "<p><b>Código HTTP:</b> " . $response["http_code"] . "</p>";
    echo "<p><b>Cuerpo:</b></p><pre>" . print_r($response["body"], true) . "</pre>";
    if ($response["http_code"] == 201) {
        echo "<p style='color:green; font-weight:bold;'>¡ÉXITO! Vacante creada.</p>";
    } else {
        $errorMessage = $response["body"]["error"] ?? ($response["body"]["message"] ?? 'Error desconocido.');
        echo "<p style='color:red; font-weight:bold;'>ERROR: " . $errorMessage . "</p>";
    }
} else {
    echo "<p style='color:red; font-weight:bold;'>ERROR: No hubo respuesta válida.</p>";
}
$api->close();
?>