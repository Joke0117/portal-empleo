<?php
session_start();

// Validar sesión básica (RUTA_RAIZ y usuario logueado)
if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_usuario'])) {
    header('Content-Type: application/json');
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o no autorizado."]);
    exit;
}

// Verificar clase API
if (!file_exists($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php")) {
    header('Content-Type: application/json');
    echo json_encode(["resultado" => 0, "mensaje" => "Error interno: No se encuentra la clase API."]);
    exit;
}
require_once($_SESSION["RUTA_RAIZ"] . "/php/apiWebinca.class.php");

$api = new apiWebinca();
$postfields = array(); // No body for GET
header('Content-Type: application/json');

// Solo método GET permitido
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    // !! IMPORTANTE: Define el endpoint API correcto para listar vacantes con preseleccionados !!
    // Podría ser un endpoint dedicado o uno existente con filtros
    $urlApi = "empleo/vacantes/para-remision"; // EJEMPLO (ajusta según tu api.php)
    // Ejemplo alternativo: $urlApi = "empleo/vacantes?con_preseleccionados=1";
    $requestType = "GET";
    
    // Podrías pasar el usuario_sistema si la API lo requiere para filtrar por prestador
    $queryParams = ['usuario_sistema' => $_SESSION['codigo_usuario']];
    $queryString = http_build_query($queryParams);

    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $postfields);
    $api->close();

    // Interpretar respuesta
    if ($response && isset($response["http_code"])) {
        $httpCode = $response["http_code"];
        $rawBody = $response["body"] ?? null;
        $jsonBody = null;
        if (is_string($rawBody)) { $jsonBody = json_decode($rawBody, true); }
        elseif (is_array($rawBody)) { $jsonBody = $rawBody; }

        if ($httpCode == 200) {
            echo json_encode([
                "resultado" => 1,
                "mensaje" => "Vacantes para remisión cargadas.",
                // Asume que la API devuelve un array directamente o dentro de 'data'
                "data" => $jsonBody["data"] ?? ($jsonBody ?? []) 
            ]);
        } else {
            $errorMessage = "Error API ({$httpCode}): ";
            $errorMessage .= ($jsonBody["message"] ?? "Error al cargar vacantes para remisión.");
            $finalResponse = ["resultado" => 0, "mensaje" => $errorMessage];
            $finalResponse["respuesta_api_cruda"] = $rawBody;
            echo json_encode($finalResponse);
        }
    } else {
         echo json_encode(["resultado" => 0, "mensaje" => "No se recibió respuesta de la API al cargar vacantes."]);
    }

} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido."]);
}
?>