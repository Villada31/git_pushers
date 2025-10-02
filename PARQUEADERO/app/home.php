<?php
// Configuración de la base de datos
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "parqueadero";

// Conectar a MySQL
$conn = new mysqli($host, $user, $pass, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Consulta de datos (incluyendo idvehiculo)
$sql = "SELECT idvehiculo, propdoc, entrada, salida FROM vehiculo";
$result = $conn->query($sql);

// Tarifa por hora
$tarifa = 3000;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Parqueadero - Home</title>
    <link rel="stylesheet" href="home.css">
</head>
<body>
    <h1>Control de Parqueadero</h1>
    <table border="1" cellpadding="5" cellspacing="0">
        <thead>
            <tr>
                <th>Documento</th>
                <th>Hora Entrada</th>
                <th>Hora Salida</th>
                <th>Tiempo (horas)</th>
                <th>Total a Pagar</th>
                <th>Acción</th>
            </tr>
        </thead>
        <button onclick="window.location.href='../index.php'">volver</button>
        <tbody>
            <?php
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {

                    // Validar que exista hora de entrada
                    if (empty($row['entrada'])) {
                        continue;
                    }

                    // Crear objeto DateTime para la entrada
                    $dtEntrada = new DateTime($row['entrada']);

                    // Si no hay salida, usar la hora actual
                    $dtSalida = !empty($row['salida']) ? new DateTime($row['salida']) : new DateTime();

                    // Calcular diferencia
                    $intervalo = $dtEntrada->diff($dtSalida);
                    $horas = $intervalo->h + ($intervalo->days * 24);

                    // Si hay minutos o segundos extra, redondear hacia arriba
                    if ($intervalo->i > 0 || $intervalo->s > 0) {
                        $horas++;
                    }

                    // Calcular total
                    $total = $horas * $tarifa;

                    echo "<tr>
                            <td>{$row['propdoc']}</td>
                            <td>{$row['entrada']}</td>
                            <td>" . (!empty($row['salida']) ? $row['salida'] : "En curso") . "</td>
                            <td>{$horas}</td>
                            <td>$" . number_format($total, 0, ',', '.') . "</td>
                            <td><a href='factura.php?id={$row['idvehiculo']}' target='_blank'>Generar PDF</a></td>
                          </tr>";
                }
            } else {
                echo "<tr><td colspan='6'>No hay registros</td></tr>";
            }
            ?>
        </tbody>
    </table>
</body>
</html>
<?php $conn->close(); ?>
