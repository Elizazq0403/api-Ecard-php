<?php
declare(strict_types=1);

// ==============================
// MANEJO ESPECIAL PARA PHP BUILT-IN SERVER
// ==============================
if (php_sapi_name() === 'cli-server') {
    $request_uri = $_SERVER['REQUEST_URI'] ?? '';
    $script_name = $_SERVER['SCRIPT_NAME'] ?? '';
    
    if ($request_uri !== $script_name && file_exists(__DIR__ . $request_uri)) {
        return false;
    }
    
    $route = str_replace(dirname($script_name), '', $request_uri);
    $route = explode('?', $route)[0];
    $route = trim($route, '/');
    
    $_GET['route'] = $route;
}

// Cargar funciones
require_once __DIR__ . '/functions.php';

// ==============================
// CONFIGURACIÓN Y HEADERS
// ==============================
error_reporting(E_ALL);
ini_set('display_errors', '0');

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit(0);
}

// ==============================
// ENRUTADOR PRINCIPAL
// ==============================
try {
    $method = $_SERVER['REQUEST_METHOD'];
    $segments = get_route_segments();
    $first_segment = $segments[0] ?? '';
    
    switch ($first_segment) {
        case '':
            if ($method === 'GET') {
                json_response([
                    'message' => '✅ API PHP funcionando LOCAL',
                    'version' => '1.0',
                    'endpoints' => [
                        'GET /' => 'API Status',
                        'GET /health' => 'Health Check',
                        'GET /test-db' => 'Test Database',
                        'GET /personas' => 'List all personas',
                        'POST /personas' => 'Create persona',
                        'GET /personas/slug/{slug}' => 'Get persona by slug'
                    ]
                ]);
            }
            break;
            
        case 'health':
            if ($method === 'GET') {
                json_response([
                    'status' => 'healthy',
                    'timestamp' => date('c'),
                    'environment' => php_sapi_name(),
                    'php_version' => PHP_VERSION
                ]);
            }
            break;
            
        case 'test-db':
            if ($method === 'GET') {
                $conn = get_db_connection();
                if ($conn->ping()) {
                    $result = $conn->query("SELECT VERSION() as version");
                    $version = $result->fetch_assoc()['version'];
                    
                    json_response([
                        'status' => 'connected',
                        'message' => '✅ Conexión DB exitosa',
                        'mysql_version' => $version,
                        'connection_info' => $conn->host_info
                    ]);
                } else {
                    error_response('❌ Error de conexión DB: ' . $conn->connect_error);
                }
            }
            break;
            
        case 'prueba':
            if ($method === 'GET') {
                json_response(['message' => '✅ Backend conectado con React']);
            }
            break;
            
        case 'personas':
            require_once __DIR__ . '/personas.php';
            handle_personas_route($method, $segments);
            break;
            
        case 'empresas':
            require_once __DIR__ . '/empresas.php';
            handle_empresas_route($method, $segments);
            break;
            
        case 'sesiones':
            require_once __DIR__ . '/sesiones.php';
            handle_sesiones_route($method, $segments);
            break;
            
        case 'productos':
            require_once __DIR__ . '/productos.php';
            handle_productos_route($method, $segments);
            break;
            
        case 'contacto':
            if ($method === 'GET' && count($segments) === 2) {
                $slug = $segments[1];
                $slug = str_replace('.vcf', '', $slug);
                require_once __DIR__ . '/utilidades.php';
                generar_vcf($slug);
            }
            break;
        case 'sectores':
            require_once __DIR__ . '/sectores.php';
            handle_sectores_route($method, $segments);
            break;
            
        case 'directorio':
            require_once __DIR__ . '/directorio.php';
            handle_directorio_route($method, $segments);
            break;
            
        default:
            error_response('Endpoint no encontrado: ' . $first_segment, 404);
    }
    
    // Si llegamos aquí, no se manejó la ruta
    error_response('Método no permitido para esta ruta', 405);
    
} catch (Exception $e) {
    error_response('Error interno del servidor: ' . $e->getMessage(), 500);
}
?>
