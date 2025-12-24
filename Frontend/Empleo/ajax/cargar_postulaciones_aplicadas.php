<?php
session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_usuario'])) {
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
$postfields = array();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    
    $usuarioSistema = $_SESSION['codigo_usuario'];
    
    // GET /api/empleo/prestador/postulaciones?usuario_sistema=X
    $urlApi = "empleo/prestador/postulaciones";
    $requestType = "GET";
    $queryString = http_build_query(['usuario_sistema' => $usuarioSistema]);

    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $postfields);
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
            $data = $jsonBody["data"] ?? [];
            
            // Log para debug
            error_log("📊 Total de postulaciones recibidas: " . count($data));
            
            echo json_encode([
                "resultado" => 1,
                "mensaje" => "Postulaciones cargadas correctamente",
                "data" => $data,
                "total" => count($data)
            ]);
        } else {
            $errorMessage = "Error API ({$httpCode}): ";
            $errorMessage .= ($jsonBody["message"] ?? "Error al cargar postulaciones.");
            
            error_log("❌ Error en API: " . $errorMessage);
            
            echo json_encode([
                "resultado" => 0, 
                "mensaje" => $errorMessage,
                "debug" => [
                    "http_code" => $httpCode,
                    "response" => $rawBody
                ]
            ]);
        }
    } else {
        error_log("❌ No se recibió respuesta de la API");
        echo json_encode(["resultado" => 0, "mensaje" => "No se recibió respuesta de la API."]);
    }
} else {
    echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido."]);
}
?>