<?php
// Cargamos la conexión PDO 
require_once 'conexion.php';

// Solo se permiten peticiones POST para iniciar sesión
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(405, [
        'status'  => 'error',
        'mensaje' => 'Método no permitido. Usa POST.'
    ]);
}

// Leemos el JSON enviado en el cuerpo de la petición
$rawInput = file_get_contents('php://input');
$data     = json_decode($rawInput, true);

// Respaldo por si llegan datos como formulario estándar
if (!is_array($data)) {
    $data = $_POST;
}

// Obtenemos el identificador de acceso 
$correo   = trim($data['correo'] ?? ($data['usuario'] ?? ''));
$password = $data['password'] ?? '';

// Si faltan datos, devolvemos error de autenticación
if ($correo === '' || $password === '') {
    responderJson(401, [
        'status'  => 'error',
        'mensaje' => 'Error en la autenticación'
    ]);
}

try {
    // Buscamos el usuario por correo usando consulta preparada
    $sql  = 'SELECT id, nombre, correo, password FROM usuarios WHERE correo = :correo LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':correo' => $correo]);
    $usuario = $stmt->fetch();

    // Verificamos que el usuario exista y que la contraseña coincida con el hash de la base de datos
    if ($usuario && password_verify($password, $usuario['password'])) {
        responderJson(200, [
            'status'  => 'ok',
            'mensaje' => 'Autenticación satisfactoria',
            'usuario' => [
                'id'     => (int) $usuario['id'],
                'nombre' => $usuario['nombre'],
                'correo' => $usuario['correo']
            ]
        ]);
    } else {
        // Credenciales inválidas: nunca decimos si falló el correo o la clave por seguridad
        responderJson(401, [
            'status'  => 'error',
            'mensaje' => 'Error en la autenticación'
        ]);
    }
} catch (\PDOException $e) {
    responderJson(500, [
        'status'  => 'error',
        'mensaje' => 'Error interno al validar la autenticación.'
    ]);
}