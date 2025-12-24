<?php
session_start();
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

echo "<h1>Probando API: Actualizar Vacante Existente</h1>";

$idVacanteAActualizar = 9; // 👇 Código de la vacante a actualizar
$codigoEmpresa = 10;

$api = new apiWebinca();

// ✅ Códigos enviados en la URL (query)
$urlApi = "empresa/vacantes/" . $idVacanteAActualizar . "?codigo_empresa=" . $codigoEmpresa . "&usuario_sistema=" . $_SESSION["codigo_usuario"];
$requestType = "PUT";

$postfields = array(
    // Datos del formulario para actualizar (sin códigos de sistema)
    "codigo_vacante_spe" => "VAC-UP-" . uniqid(),
    "titulo" => "Analista de Datos Senior (Actualizado)",
    "descripcion" => "Liderar análisis de datos estratégicos...",
    "cargo" => "Analista Senior",
    "cantidad" => 1,
    "fecha_publicacion" => date('Y-m-d'),
    "fecha_cierre" => date('Y-m-d', strtotime('+5 months')),
    "tipo_salario" => "RANGO",
    "salario_min" => 4000000,
    "salario_max" => 5000000,
    "salario_texto" => null,
    "codigo_tipo_contrato" => 2, // Indefinido
    "codigo_nivel_estudio" => 6, // Especialización (Comentado si tabla no existe)
    //"codigo_sector_economico" => 1,
    "municipios" => ["05001"], // Solo Medellín
    "codigo_tipo_documento" => 1, // NIT
    "documento_identidad" => "900111222-3", // Nombre con errata
    "razon_social" => "Empresa Analítica SAS", // Se sincronizará en el backend
    "disciplina_profesion" => "Estadística-Economía",
    "experiencia_meses" => 36,
    "teletrabajo" => true,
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
    if ($response["http_code"] == 200) {
        echo "<p style='color:green; font-weight:bold;'>¡ÉXITO! Vacante actualizada.</p>";
    } else {
        $errorMessage = $response["body"]["error"] ?? ($response["body"]["message"] ?? 'Error desconocido.');
        echo "<p style='color:red; font-weight:bold;'>ERROR: " . $errorMessage . "</p>";
    }
} else {
    echo "<p style='color:red; font-weight:bold;'>ERROR: No hubo respuesta válida.</p>";
}
$api->close();
?>