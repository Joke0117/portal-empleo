<<?php 
 error_reporting(E_ALL);
 ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
     session_start();
 }

 //🔒 Validar sesión
 if (!isset($_SESSION["RUTA_RAIZ"]) || !isset($_SESSION['codigo_origen']) || !isset($_SESSION['codigo_usuario'])) {
    http_response_code(403);
    die("Sesión inválida o no autorizado.");
 }

 require_once($_SESSION["RUTA_RAIZ"] . "/vendor/autoload.php"); // Asegúrate de que dompdf esté instalado
 use Dompdf\Dompdf;
 use Dompdf\Options;

 $codigoEgresado = $_GET['codigo_egresado'] ?? null;

 if (!$codigoEgresado) {
     http_response_code(400);
     die("Código de egresado no especificado.");
 }

 if ($codigoEgresado != $_SESSION['codigo_origen']) {
    http_response_code(403);
     die("No tiene permisos para descargar este perfil.");
 }

 // URL de la hoja de vida (vista HTML)
$urlHojaVida = "http://192.168.5.58/webinca/pattern.php?form=2326&codigo_egresado=" . urlencode($codigoEgresado);

 // 🧾 Obtener el contenido HTML de la vista
 $html = @file_get_contents($urlHojaVida);
 if ($html === false) {
    http_response_code(500);
    die("No se pudo obtener el contenido de la hoja de vida desde la URL.");
 }

// // ⚙️ Configurar Dompdf
 $options = new Options();
 $options->set('isRemoteEnabled', true); 
 $options->set('defaultFont', 'Helvetica');

 $dompdf = new Dompdf($options);
 $dompdf->loadHtml($html);
 $dompdf->setPaper('A4', 'portrait');
 $dompdf->render();

// // 📄 Descargar el PDF
 $filename = "Hoja_de_Vida_INCA_" . $codigoEgresado . ".pdf";
 $dompdf->stream($filename, ["Attachment" F=> true]);
 exit; 
