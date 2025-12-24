<?php
session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();

// Recibe datos PUT en el body (JSON desde JS)
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
     $putData = json_decode(file_get_contents("php://input"), true);
} else {
    $putData = null;
}

// Los IDs de validación vienen en la query string
if ($putData !== null && isset($_GET['codigo_empresa']) && isset($_GET['usuario_sistema']) && isset($putData['codigo_vacante'])) {
    
    $idVacante = $putData['codigo_vacante'];
    $codigoEmpresaQuery = $_GET['codigo_empresa'];
    $usuarioSistemaQuery = $_GET['usuario_sistema'];
    
    // Validar que el codigo_empresa de la query coincida con la sesión
    if ($codigoEmpresaQuery != $_SESSION['codigo_origen']) {
        echo json_encode(["resultado" => 0, "mensaje" => "Conflicto de empresa."]);
        exit;
    }

    $urlApi = "empresa/vacantes/" . urlencode($idVacante); 
    $requestType = "PUT";
    
    
    $queryString = http_build_query([
        'codigo_empresa' => $codigoEmpresaQuery,
        'usuario_sistema' => $usuarioSistemaQuery
    ]);

    
    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $putData);
    $api->close();

    if ($response["http_code"] == 200) {
        echo json_encode([
            "resultado" => 1,
            "mensaje" => $response["body"]["message"] ?? "Vacante actualizada.",
            "data" => $response["body"]["data"] ?? null
        ]);
    } else {
        $errorMsg = "Error API (" . $response["http_code"] . "): " . ($response["body"]["message"] ?? "Error al actualizar vacante.");
         if (isset($response["body"]["errors"])) { $errorMsg .= " Detalles: " . json_encode($response["body"]["errors"]); }
        echo json_encode(["resultado" => 0, "mensaje" => $errorMsg]);
    }
} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido o datos incompletos."]);
}
?>