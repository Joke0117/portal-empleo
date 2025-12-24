<?php
session_start();

// Validar sesión básica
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
$postfields = array();
header('Content-Type: application/json');

// Validar datos requeridos del GET
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['codigo_vacante'])) {

    $idVacante = $_GET['codigo_vacante'];

    // !! IMPORTANTE: Endpoint API que lista postulantes FILTRANDO por estado PRESELECCIONADO !!
    // Puede ser el mismo endpoint de postulantes con un filtro de estado
    $urlApi = "empleo/vacantes/" . urlencode($idVacante) . "/postulantes"; // EJEMPLO (Ajusta)
    $requestType = "GET";
    // Añadir filtro por estado preseleccionado (asumiendo código 2) y usuario
    $queryParams = [
        'codigo_estado' => 2, // Filtro crucial para obtener solo preseleccionados
        'usuario_sistema' => $_SESSION['codigo_usuario'] // Si la API lo requiere
        // 'codigo_empresa' => ?? // ¿Necesita código empresa aquí? Depende de tu API
    ];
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
                "mensaje" => "Postulantes preseleccionados cargados.",
                "data" => $jsonBody["data"] ?? [] // La API devuelve { data: [...] }
            ]);
        } else {
            $errorMessage = "Error API ({$httpCode}): ";
            $errorMessage .= ($jsonBody["message"] ?? "Error al cargar postulantes preseleccionados.");
            $finalResponse = ["resultado" => 0, "mensaje" => $errorMessage];
            $finalResponse["respuesta_api_cruda"] = $rawBody;
            echo json_encode($finalResponse);
        }
    } else {
         echo json_encode(["resultado" => 0, "mensaje" => "No se recibió respuesta de la API."]);
    }
} else {
     echo json_encode([
        "resultado" => 0, "mensaje" => "Método no permitido o falta código de vacante."
    ]);
}
?>