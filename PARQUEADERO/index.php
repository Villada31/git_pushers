<?php
// Conexión a la base de datos
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "parqueadero";

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Verificar si se envió el formulario
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre    = $_POST['nombre'];
    $documento = $_POST['documento'];
    $contacto  = $_POST['contacto'];
    $placa     = $_POST['placa'];
    $tipo      = $_POST['tipo'];

    // 1. Insertar propietario
    $stmt1 = $conn->prepare("INSERT INTO propietario (nombre, ncontacto) VALUES (?, ?)");
    $stmt1->bind_param("ss", $nombre, $contacto);
    $stmt1->execute();
    $idPropietario = $stmt1->insert_id;
    $stmt1->close();

    // 2. Insertar vehículo
    $stmt2 = $conn->prepare("INSERT INTO vehiculo (placa, tipo, propietario_idpropietario, propdoc) 
                             VALUES (?, ?, ?, ?)");
    $stmt2->bind_param("ssis", $placa, $tipo, $idPropietario, $documento);
    $stmt2->execute();
    $stmt2->close();

    echo "<div class='mensaje-exito'>✅ Registro exitoso del vehículo con placa: <strong>$placa</strong></div>";
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro Parqueadero</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h2 class="titulo-registro">Registro de Estacionamiento</h2>
    <form class="form-registro" method="POST" action="">
        <fieldset class="seccion-dueno">
            <legend>Información del dueño</legend>
            <label for="nombre">Nombre completo:</label>
            <input type="text" id="nombre" name="nombre" required>

            <label for="documento">Documento de identidad:</label>
            <input type="text" id="documento" name="documento" required>

            <label for="contacto">Número de contacto:</label>
            <input type="tel" id="contacto" name="contacto" required>
        </fieldset>

        <fieldset class="seccion-vehiculo">
            <legend>Información del vehículo</legend>
            <label for="placa">Placa:</label>
            <input type="text" id="placa" name="placa" required>

            <label for="tipo">Tipo de vehículo:</label>
            <select id="tipo" name="tipo" required>
                <option value="">Seleccione...</option>
                <option value="carro">Carro</option>
                <option value="moto">Moto</option>
                <option value="otro">Otro</option>
            </select>
        </fieldset>

        <button type="submit" class="btn-registrar">Registrar</button>
        <br>
        <button type="button" class="btn-registrar" onclick="window.location.href='app/home.php'">Facturar</button>
    </form>
</body>
</html>
