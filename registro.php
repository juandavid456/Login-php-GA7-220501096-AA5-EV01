<?php
// Incluimos la conexión PDO 
require_once 'conexion.php';

// Permitimos únicamente el método HTTP POST para registrar usuarios
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(405, [
        'status'  => 'error',
        'mensaje' => 'Método no permitido. Usa POST.'
    ]);
}

// Leemos el cuerpo crudo de la petición 
$rawInput = file_get_contents('php://input');
$data     = json_decode($rawInput, true);

// Si no llegó JSON válido, intentamos leer desde $_POST por compatibilidad
if (!is_array($data)) {
    $data = $_POST;
}

// limpieza de datos en la tabla
$nombre   = trim($data['nombre'] ?? '');
$correo   = trim($data['correo'] ?? '');
$password = $data['password'] ?? '';
$telefono = trim($data['telefono'] ?? '');

// Validamos que los campos obligatorios no estén vacíos
if ($nombre === '' || $correo === '' || $password === '') {
    responderJson(400, [
        'status'  => 'error',
        'mensaje' => 'Los campos nombre, correo y password son obligatorios.'
    ]);
}

// Validamos que el correo tenga un formato válido
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    responderJson(400, [
        'status'  => 'error',
        'mensaje' => 'El formato del correo electrónico no es válido.'
    ]);
}

try {
    // Verificamos si ya existe un usuario con ese correo
    $sqlCheck  = 'SELECT id FROM usuarios WHERE correo = :correo LIMIT 1';
    $stmtCheck = $pdo->prepare($sqlCheck);
    $stmtCheck->execute([':correo' => $correo]);

    if ($stmtCheck->fetch()) {
        responderJson(409, [
            'status'  => 'error',
            'mensaje' => 'El correo ya está registrado.'
        ]);
    }

    //  Generamos el hash seguro de la contraseña 
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // Insertamos el nuevo registro usando consulta preparada
    $sqlInsert  = 'INSERT INTO usuarios (nombre, correo, password, telefono) VALUES (:nombre, :correo, :password, :telefono)';
    $stmtInsert = $pdo->prepare($sqlInsert);
    $stmtInsert->execute([
        ':nombre'   => $nombre,
        ':correo'   => $correo,
        ':password' => $passwordHash,
        ':telefono' => $telefono !== '' ? $telefono : null
    ]);

    // Respondemos con estado 201 (Creado) y mensaje en JSON
    responderJson(201, [
        'status'  => 'ok',
        'mensaje' => 'Usuario registrado correctamente.',
        'id'      => (int) $pdo->lastInsertId()
    ]);
} catch (\PDOException $e) {
    responderJson(500, [
        'status'  => 'error',
        'mensaje' => 'Error al registrar el usuario en la base de datos.'
    ]);
}