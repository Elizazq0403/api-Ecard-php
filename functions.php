<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

// ==============================
// FUNCIONES DE CONEXIÓN
// ==============================
function get_db_connection(): mysqli {
    static $connection = null;
    
    if ($connection === null || !$connection->ping()) {
        $config = DB_CONFIG;
        $connection = new mysqli(
            $config['host'],
            $config['user'],
            $config['pass'],
            $config['name'],
            $config['port']
        );
        
        if ($connection->connect_errno) {
            http_response_code(500);
            echo json_encode([
                'error' => true,
                'message' => 'Database connection failed',
                'code' => $connection->connect_errno,
                'detail' => $connection->connect_error
            ], JSON_UNESCAPED_UNICODE);
            exit(1);
        }
        
        $connection->set_charset('utf8mb4');
    }
    
    return $connection;
}

// ==============================
// FUNCIONES DE RESPUESTA
// ==============================
function json_response(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit(0);
}

function error_response(string $message, int $status = 500): never {
    json_response(['error' => $message], $status);
}

// ==============================
// FUNCIONES UTILITARIAS
// ==============================
function get_request_json(): array {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_response('Invalid JSON payload: ' . json_last_error_msg(), 400);
    }
    
    return $data ?? [];
}

function sanitize_string($value): string {
    return htmlspecialchars(strip_tags(trim($value ?? '')), ENT_QUOTES, 'UTF-8');
}

function get_route_segments(): array {
    $route = $_GET['route'] ?? '';
    return $route ? explode('/', trim($route, '/')) : [];
}
?>