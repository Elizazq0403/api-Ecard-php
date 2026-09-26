<?php
declare(strict_types=1);

define('DB_CONFIG', [
    'host' => '162.241.61.135',  //para trabajar en local desde el equipo
    //'host' => 'localhost', // para subir a hostgator
    'user' => 'asherind_web-z',
    'pass' => 'Web-Z2026*',
    'name' => 'asherind_web-z',
    'port' => 3306
]);


// Otras constantes si las necesitas
define('API_BASE_PATH', '/Api-Dcard/'); // ← Cambiar según tu estructura

// ==================== CORS ====================

$allowedOrigins = [
    'http://localhost:3000',
    'https://tudcard.com',
];

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if (in_array($origin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: {$origin}");
    header('Vary: Origin');
}

header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

// ==================== PRE-FLIGHT OPTIONS ====================

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ==============================
// VERIFICACIÓN DE CONEXIÓN A DB
// ==============================
function test_db_connection(): string {
    try {
        $config = DB_CONFIG;
        $conn = new mysqli(
            $config['host'],
            $config['user'],
            $config['pass'],
            $config['name'],
            $config['port']
        );
        
        if ($conn->connect_errno) {
            return "❌ Error DB: " . $conn->connect_error;
        }
        
        // Obtener versión de MySQL
        $result = $conn->query("SELECT VERSION() as version");
        $version = $result->fetch_assoc()['version'];
        $conn->close();
        
        return "✅ Conectado a MySQL $version";
        
    } catch (Exception $e) {
        return "❌ Exception: " . $e->getMessage();
    }
}

// Mostrar mensaje SOLO si se ejecuta directamente
if (php_sapi_name() === 'cli' && basename(__FILE__) === 'config.php') {
    echo "<h2>🔧 Probando conexión a DB...</h2>";
    echo "<p>" . test_db_connection() . "</p>";
}
?>