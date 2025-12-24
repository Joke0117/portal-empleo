<?php

/**
 * guardar_datos_personales.php
 * Proxy hacia la API sin romper el JSON — reenvía exactamente la respuesta JSON del backend para que se muestre en pantalla.
 */

// DEBUG: para mostrar errores en pantalla durante la depuración local.
// Si estás en producción, cambia a 0.
ini_set('display_errors', 1);
error_reporting(E_ALL);

ob_start(); // Captura cualquier salida no deseada
mb_internal_encoding('UTF-8');
session_start();
ob_end_clean(); // Limpia buffer previo

// Validación básica de sesión
if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_usuario'])) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['resultado' => 0, 'message' => 'Sesión inválida o no autorizada.']);
    exit;
}

// Cargar apiWebinca de forma segura
ob_start();
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");
ob_end_clean();

$api = new apiWebinca();

// Recolectar datos enviados desde el JS (POST o PUT convertido)
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $jsonInput = file_get_contents('php://input');
    $data = json_decode($jsonInput, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
        $_POST = $data;
    }
}

// Validar campos esenciales
$codigoEgresado = $_POST['codigo_egresado'] ?? null;
$usuarioSistema = $_POST['usuario_sistema'] ?? null;

if (!$codigoEgresado || !$usuarioSistema) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['resultado' => 0, 'message' => 'Faltan datos obligatorios: código_egresado o usuario_sistema.']);
    exit;
}

// Definir endpoint y método de la API (NO CAMBIO LA RUTA)
$urlApi = "egresado/datos-personales";
$requestType = "POST";

// Llamar a la API mediante apiWebinca
$response = $api->sendRequest($urlApi, $requestType, $_POST);

// Manejo de errores o respuestas inesperadas
if (!$response) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['resultado' => 0, 'message' => 'No hubo respuesta del servidor de la API.']);
    exit;
}

$httpCode = $response['http_code'] ?? 500;
$body = $response['body'] ?? null;

// DEFINIR HEADERS
header('Content-Type: application/json; charset=utf-8');
http_response_code($httpCode);

// Asegurar salida limpia (sin HTML previo)
if (ob_get_length()) {
    ob_clean();
}

// Si $body es cadena JSON válida -> devolverla tal cual (para que el navegador muestre el trace)
if (is_string($body)) {
    $decoded = json_decode($body, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        // reenvío EXACTO el JSON que devolvió la API
        echo json_encode($decoded);
        $api->close();
        exit;
    } else {
        // No era JSON válido: devolver texto crudo
        echo json_encode(['resultado' => 0, 'message' => 'Respuesta no JSON desde la API', 'raw' => $body]);
        $api->close();
        exit;
    }
}

// Si $body ya es array/objeto (según implementación de apiWebinca), lo devolvemos
if (is_array($body) || is_object($body)) {
    echo json_encode($body);
    $api->close();
    exit;
}

// Caso por defecto (vacío)
echo json_encode(['resultado' => 0, 'message' => 'Respuesta vacía o inesperada.', 'body' => $body]);
$api->close();
exit;
