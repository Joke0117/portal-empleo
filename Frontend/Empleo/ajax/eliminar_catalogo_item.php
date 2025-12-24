<?php
session_start();

if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_usuario'])) {
    header('Content-Type: application/json');
    echo json_encode(["resultado" => 0, "mensaje" => "Sesión inválida o falta usuario."]);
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

if ($_SERVER['REQUEST_METHOD'] === 'DELETE' && isset($_GET['catalogo']) && isset($_GET['id']) && isset($_GET['usuario_sistema'])) {

    $catalogoKey = $_GET['catalogo'];
    $itemId = $_GET['id'];

    $urlApi = "empleo/catalogos/" . urlencode($catalogoKey) . "/" . urlencode($itemId);
    $requestType = "DELETE";
    
    $queryString = http_build_query(['usuario_sistema' => $_GET['usuario_sistema']]);

    $response = $api->sendRequest($urlApi . "?" . $queryString, $requestType, $postfields);
    $api->close();

    if ($response && isset($response["http_code"])) {
        $httpCode = $response["http_code"];
        $rawBody = $response["body"] ?? null;
        $jsonBody = null;
        if (is_string($rawBody)) { $jsonBody = json_decode($rawBody, true); }
        elseif (is_array($rawBody)) { $jsonBody = $rawBody; }

        if ($httpCode == 200 || $httpCode == 204) {
            echo json_encode([
                "resultado" => 1,
                "mensaje" => $jsonBody["message"] ?? "Ítem desactivado con éxito."
            ]);
        } else {
            $errorMessage = "Error API ({$httpCode}): ";
            $errorMessage .= ($jsonBody["message"] ?? "Error al desactivar el ítem.");
            $finalResponse = ["resultado" => 0, "mensaje" => $errorMessage];
             $finalResponse["respuesta_api_cruda"] = $rawBody;
            echo json_encode($finalResponse);
        }
    } else {
         echo json_encode(["resultado" => 0, "mensaje" => "No se recibió respuesta de la API."]);
    }

} else {
     echo json_encode(["resultado" => 0, "mensaje" => "Método no permitido o faltan datos."]);
}
?>