<?php
// Indicamos que las respuestas de nuestra API siempre serán en formato JSON 
header('Content-Type: application/json; charset=utf-8');

/**
 * Envía una respuesta y JSON finaliza la ejecución.
 */
function responderJson(int $codigoHttp, array $datos): void
{
    http_response_code($codigoHttp);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

// Parámetros de conexión 
$host    = '127.0.0.1';
$db      = 'tienda_pc';
$user    = 'root';
$pass    = '58402817#';         
$charset = 'utf8mb4';


$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

// Opciones de seguridad y comportamiento de PDO
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, 
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       
    PDO::ATTR_EMULATE_PREPARES   => false,                  
];

try {
    // Instanciamos la conexión para reutilizarla
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // Si falla la conexse responde con código HTTP 500 y un JSON controlado
    responderJson(500, [
        'status'  => 'error',
        'mensaje' => 'Error al conectar con la base de datos'
    ]);
}