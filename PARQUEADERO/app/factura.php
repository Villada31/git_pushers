<?php
// factura.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Definir ruta de fuentes para evitar Warning
define('FPDF_FONTPATH', __DIR__ . '/fpdf/font/');
require_once __DIR__ . '/fpdf/fpdf.php';

$host = "localhost";
$user = "root";
$pass = "";
$dbname = "parqueadero";

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Validar ID pasado por GET
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("ID inválido. Verifica que el enlace incluya ?id=IDvehiculo");
}
$id = intval($_GET['id']);
if ($id <= 0) {
    die("ID inválido (no numérico)");
}

// Traer datos del vehículo y propietario (LEFT JOIN en caso de que FK sea NULL)
$sql = "SELECT v.idvehiculo, v.placa, v.tipo, v.entrada, v.salida, v.propdoc,
               p.nombre AS propietario_nombre, p.ncontacto
        FROM vehiculo v
        LEFT JOIN propietario p ON v.propietario_idpropietario = p.idpropietario
        WHERE v.idvehiculo = ? LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    die("No se encontró ningún vehículo con ese ID");
}
$data = $res->fetch_assoc();
$stmt->close();

// Si no hay salida, puedes decidir:
// - impedir generar factura: show message and exit
// - o usar la hora actual como salida provisional.
// Aquí voy a permitir generar usando la hora actual si no existe salida.
$entradaDT = new DateTime($data['entrada']);
if (!empty($data['salida']) && $data['salida'] !== '0000-00-00 00:00:00') {
    $salidaDT = new DateTime($data['salida']);
    $usandoAhora = false;
} else {
    $salidaDT = new DateTime(); // ahora
    $usandoAhora = true;
}

// Calcular diferencia en segundos y horas a facturar (redondeo hacia arriba)
$diffSec = $salidaDT->getTimestamp() - $entradaDT->getTimestamp();
if ($diffSec < 0) $diffSec = 0;
$horasFacturar = (int) ceil($diffSec / 3600.0);

// Tarifa (ajusta si la guardas en BD)
$tarifa = 3000;
$total = $horasFacturar * $tarifa;

// Formateo
$valorFormateado = '$' . number_format($total, 0, ',', '.');

// Generar PDF con FPDF
$pdf = new FPDF('P','mm','A4');
$pdf->AddPage();
$pdf->SetMargins(15, 15);

// (opcional) logo
if (file_exists(__DIR__.'/logo.png')) {
    $pdf->Image(__DIR__.'/logo.png', 15, 10, 30);
    $pdf->Ln(18);
} else {
    $pdf->Ln(5);
}

// Título
$pdf->SetFont('Arial','B',16);
$pdf->Cell(0,10, ('Comprobante de Parqueadero'), 0, 1, 'C');
$pdf->Ln(5);

// Datos
$pdf->SetFont('Arial','',12);
$pdf->Cell(50,8, ('Propietario:'), 0, 0);
$pdf->Cell(0,8, ($data['propietario_nombre'] ?: '—'), 0, 1);

$pdf->Cell(50,8, ('Documento:'), 0, 0);
$pdf->Cell(0,8, ($data['propdoc']), 0, 1);

$pdf->Cell(50,8, ('Contacto:'), 0, 0);
$pdf->Cell(0,8, ($data['ncontacto'] ?: '—'), 0, 1);

$pdf->Ln(4);
$pdf->Cell(50,8, ('Placa:'), 0, 0);
$pdf->Cell(0,8, ($data['placa']), 0, 1);

$pdf->Cell(50,8, ('Tipo:'), 0, 0);
$pdf->Cell(0,8, ($data['tipo']), 0, 1);

$pdf->Ln(4);
$pdf->Cell(50,8, ('Hora entrada:'), 0, 0);
$pdf->Cell(0,8, ($entradaDT->format('Y-m-d H:i:s')), 0, 1);

$pdf->Cell(50,8, ('Hora salida:'), 0, 0);
$pdf->Cell(0,8, ($salidaDT->format('Y-m-d H:i:s') . ($usandoAhora ? ' (usando ahora)' : '')), 0, 1);

$pdf->Cell(50,8, ('Tiempo total:'), 0, 0);
$pdf->Cell(0,8, ($horasFacturar . ' hora(s)'), 0, 1);

$pdf->Ln(6);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(0,10, ('Valor a pagar: ' . $valorFormateado), 0, 1);

$pdf->Ln(8);
$pdf->SetFont('Arial','',10);
$pdf->Cell(0,6, ('Gracias por preferirnos.'), 0, 1, 'C');

// Forzar descarga o abrir inline. Cambia 'I' a 'D' si quieres forzar descarga.
$filename = 'comprobante_vehiculo_'.$data['idvehiculo'].'.pdf';
$pdf->Output('I', $filename);

$conn->close();
exit;
?>
