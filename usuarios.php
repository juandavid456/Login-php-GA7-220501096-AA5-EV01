<?php
require_once 'conexion.php';


 //Lee el cuerpo JSON de la petición y retorna un arreglo asociativo.

function leerJsonEntrada(): array
{
    $rawInput = file_get_contents('php://input');
    $data     = json_decode($rawInput, true);

    return is_array($data) ? $data : $_POST;
}


//Obtiene y valida un ID entero positivo desde ?id= o desde el cuerpo JSON.

function obtenerIdValido(array $data = []): int
{
    $valor = $_GET['id'] ?? ($data['id'] ?? null);
    $id    = filter_var($valor, FILTER_VALIDATE_INT);

    if ($id === false || $id <= 0) {
        responderJson(400, [
            'status'  => 'error',
            'mensaje' => 'Debes indicar un id numérico válido.'
        ]);
    }

    return $id;
}

$metodo = $_SERVER['REQUEST_METHOD'];

try {
    switch ($metodo) {
        case 'GET':
            // Nunca exponemos el campo password en las respuestas de lectura
            if (isset($_GET['id'])) {
                $id   = obtenerIdValido();
                $sql  = 'SELECT id, nombre, correo, telefono, fecha_registro FROM usuarios WHERE id = :id LIMIT 1';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':id' => $id]);
                $usuario = $stmt->fetch();

                if (!$usuario) {
                    responderJson(404, [
                        'status'  => 'error',
                        'mensaje' => 'Usuario no encontrado.'
                    ]);
                }

                responderJson(200, [
                    'status'  => 'ok',
                    'usuario' => $usuario
                ]);
            }

            $sql      = 'SELECT id, nombre, correo, telefono, fecha_registro FROM usuarios ORDER BY id DESC';
            $usuarios = $pdo->query($sql)->fetchAll();

            responderJson(200, [
                'status'   => 'ok',
                'total'    => count($usuarios),
                'usuarios' => $usuarios
            ]);

        case 'POST':
            $data     = leerJsonEntrada();
            $nombre   = trim($data['nombre'] ?? '');
            $correo   = trim($data['correo'] ?? '');
            $password = $data['password'] ?? '';
            $telefono = trim($data['telefono'] ?? '');

            if ($nombre === '' || $correo === '' || $password === '') {
                responderJson(400, [
                    'status'  => 'error',
                    'mensaje' => 'Los campos nombre, correo y password son obligatorios.'
                ]);
            }

            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                responderJson(400, [
                    'status'  => 'error',
                    'mensaje' => 'El formato del correo electrónico no es válido.'
                ]);
            }

            $stmtCheck = $pdo->prepare('SELECT id FROM usuarios WHERE correo = :correo LIMIT 1');
            $stmtCheck->execute([':correo' => $correo]);
            if ($stmtCheck->fetch()) {
                responderJson(409, [
                    'status'  => 'error',
                    'mensaje' => 'El correo ya está registrado.'
                ]);
            }

            $sql  = 'INSERT INTO usuarios (nombre, correo, password, telefono) VALUES (:nombre, :correo, :password, :telefono)';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nombre'   => $nombre,
                ':correo'   => $correo,
                ':password' => password_hash($password, PASSWORD_DEFAULT),
                ':telefono' => $telefono !== '' ? $telefono : null
            ]);

            responderJson(201, [
                'status'  => 'ok',
                'mensaje' => 'Usuario creado correctamente.',
                'id'      => (int) $pdo->lastInsertId()
            ]);

        case 'PUT':
            $data     = leerJsonEntrada();
            $id       = obtenerIdValido($data);
            $nombre   = trim($data['nombre'] ?? '');
            $correo   = trim($data['correo'] ?? '');
            $telefono = trim($data['telefono'] ?? '');
            $password = $data['password'] ?? '';

            if ($nombre === '' || $correo === '') {
                responderJson(400, [
                    'status'  => 'error',
                    'mensaje' => 'Los campos nombre y correo son obligatorios para actualizar.'
                ]);
            }

            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                responderJson(400, [
                    'status'  => 'error',
                    'mensaje' => 'El formato del correo electrónico no es válido.'
                ]);
            }

            $stmtExists = $pdo->prepare('SELECT id FROM usuarios WHERE id = :id LIMIT 1');
            $stmtExists->execute([':id' => $id]);
            if (!$stmtExists->fetch()) {
                responderJson(404, [
                    'status'  => 'error',
                    'mensaje' => 'Usuario no encontrado.'
                ]);
            }

            // Evitamos duplicar un correo que ya pertenezca a otro usuario
            $stmtDup = $pdo->prepare('SELECT id FROM usuarios WHERE correo = :correo AND id != :id LIMIT 1');
            $stmtDup->execute([':correo' => $correo, ':id' => $id]);
            if ($stmtDup->fetch()) {
                responderJson(409, [
                    'status'  => 'error',
                    'mensaje' => 'El correo ya está en uso por otro usuario.'
                ]);
            }

            $params = [
                ':nombre'   => $nombre,
                ':correo'   => $correo,
                ':telefono' => $telefono !== '' ? $telefono : null,
                ':id'       => $id
            ];

            if ($password !== '') {
                $sql = 'UPDATE usuarios SET nombre = :nombre, correo = :correo, telefono = :telefono, password = :password WHERE id = :id';
                $params[':password'] = password_hash($password, PASSWORD_DEFAULT);
            } else {
                $sql = 'UPDATE usuarios SET nombre = :nombre, correo = :correo, telefono = :telefono WHERE id = :id';
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            responderJson(200, [
                'status'  => 'ok',
                'mensaje' => 'Usuario actualizado correctamente.'
            ]);

        case 'DELETE':
            $data = leerJsonEntrada();
            $id   = obtenerIdValido($data);

            $stmt = $pdo->prepare('DELETE FROM usuarios WHERE id = :id');
            $stmt->execute([':id' => $id]);

            if ($stmt->rowCount() === 0) {
                responderJson(404, [
                    'status'  => 'error',
                    'mensaje' => 'Usuario no encontrado.'
                ]);
            }

            responderJson(200, [
                'status'  => 'ok',
                'mensaje' => 'Usuario eliminado correctamente.'
            ]);

        default:
            responderJson(405, [
                'status'  => 'error',
                'mensaje' => 'Método no permitido. Usa GET, POST, PUT o DELETE.'
            ]);
    }
} catch (\PDOException $e) {
    responderJson(500, [
        'status'  => 'error',
        'mensaje' => 'Error interno en la base de datos.'
    ]);
}
