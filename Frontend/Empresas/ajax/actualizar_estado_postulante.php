<?php
session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario']) || ($_SESSION['tipo_usuario'] ?? null) != 3) {
    header('Content-Type: application/json');
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

if (!file_exists($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php")) {
    header('Content-Type: application/json');
    echo json_encode(["resultado" => 0, "mensaje" => "Error interno: No se encuentra la clase API."]);
    exit;
}
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    $codigoPostulacion = $input['codigo_postulacion'] ?? null;
    $nuevoEstado = $input['codigo_estado_postulacion'] ?? null;
    $codigoEmpresa = $input['codigo_empresa'] ?? $_SESSION['codigo_origen'];
    $usuarioSistema = $input['usuario_sistema'] ?? $_SESSION['codigo_usuario'];

    if (!$codigoPostulacion || !$nuevoEstado) {
        echo json_encode(["resultado" => 0, "mensaje" => "Faltan parámetros requeridos"]);
        exit;
    }

    // Validar que sea la empresa correcta
    if ($codigoEmpresa != $_SESSION['codigo_origen']) {
        echo json_encode(["resultado" => 0, "mensaje" => "No autorizado"]);
        exit;
    }

    // PUT /api/empresa/postulantes/{id}/estado
    $urlApi = "empresa/postulantes/" . urlencode($codigoPostulacion) . "/estado";
    $queryString = http_build_query([
        'codigo_empresa' => $codigoEmpresa,
        'usuario_sistema' => $usuarioSistema
    ]);

    $postfields = [
        'codigo_estado_postulacion' => $nuevoEstado
    ];

    $response = $api->sendRequest($urlApi . "?" . $queryString, "PUT", $postfields);
    $api->close();

    if ($response && isset($response["http_code"])) {
        $httpCode = $response["http_code"];
        $rawBody = $response["body"] ?? null;
        $jsonBody = null;
        if (is_string($rawBody)) {
            $jsonBody = json_decode($rawBody, true);
        } elseif (is_array($rawBody)) {
            $jsonBody = $rawBody;
        }

        if ($httpCode == 200) {
            echo json_encode([
                "resultado" => 1,
                "mensaje" => $jsonBody["message"] ?? "Estado actualizado correctamente",
                "data" => $jsonBody["data"] ?? null
            ]);
        } else {
            echo json_encode([
                "resultado" => 0,
                "mensaje" => $jsonBody["message"] ?? "Error al actualizar estado"
            ]);
        }
    } else {
        echo json_encode(["resultado" => 0, "mensaje" => "No se recibió respuesta de la API"]);
    }
} else {
    echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido"]);
}
?>