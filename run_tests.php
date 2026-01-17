<?php
require_once __DIR__ . '/../functions.php';

class APITester {
    private $base_url = 'http://localhost/Api-Dcard/';
    
    public function test_endpoint(string $path, string $method = 'GET', array $data = []): array {
        echo "\n🔍 Testing: $method $path\n";
        
        $url = $this->base_url . ltrim($path, '/');
        
        $options = [
            'http' => [
                'method' => $method,
                'header' => 'Content-Type: application/json',
                'content' => $data ? json_encode($data) : ''
            ]
        ];
        
        $context = stream_context_create($options);
        $start_time = microtime(true);
        
        try {
            $response = @file_get_contents($url, false, $context);
            $time_taken = round((microtime(true) - $start_time) * 1000, 2);
            
            if ($response === false) {
                return [
                    'success' => false,
                    'error' => 'No se pudo conectar al endpoint',
                    'time' => $time_taken
                ];
            }
            
            $decoded = json_decode($response, true);
            $http_response_header = $http_response_header ?? [];
            
            return [
                'success' => true,
                'status' => $this->get_http_status($http_response_header),
                'response' => $decoded,
                'time' => $time_taken . 'ms'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'time' => round((microtime(true) - $start_time) * 1000, 2) . 'ms'
            ];
        }
    }
    
    private function get_http_status(array $headers): int {
        foreach ($headers as $header) {
            if (preg_match('/HTTP\/\d\.\d\s+(\d+)/', $header, $matches)) {
                return (int)$matches[1];
            }
        }
        return 0;
    }
    
    public function run_all_tests(): void {
        echo "🚀 INICIANDO PRUEBAS DE API\n";
        echo str_repeat("=", 50) . "\n";
        
        $tests = [
            ['GET', '/', 'API Status'],
            ['GET', '/health', 'Health Check'],
            ['GET', '/test-db', 'Database Connection'],
            ['GET', '/prueba', 'React Connection Test'],
            ['GET', '/personas', 'List Personas'],
            ['POST', '/personas', 'Create Persona (sample)', [
                'nombre' => 'Test User',
                'celular' => '1234567890',
                'link_foto' => 'https://example.com/photo.jpg',
                'cargo' => 'Tester',
                'correo_electronico' => 'test@example.com',
                'link_whatsapp' => 'https://wa.me/1234567890',
                'link_facebook' => 'https://facebook.com/test',
                'link_instagram' => 'https://instagram.com/test',
                'link_pagina_web' => 'https://example.com',
                'nombre_usuario_url' => 'test-user-' . time()
            ]]
        ];
        
        $results = [];
        
        foreach ($tests as $test) {
            list($method, $path, $description) = $test;
            $data = $test[3] ?? [];
            
            echo "\n📋 $description\n";
            $result = $this->test_endpoint($path, $method, $data);
            
            if ($result['success']) {
                echo "✅ ÉXITO - Status: " . ($result['status'] ?? 'N/A') . " - Tiempo: " . $result['time'] . "\n";
            } else {
                echo "❌ FALLO - Error: " . ($result['error'] ?? 'Unknown') . "\n";
            }
            
            $results[] = [
                'test' => $description,
                'success' => $result['success'],
                'status' => $result['status'] ?? 0,
                'time' => $result['time']
            ];
        }
        
        echo "\n" . str_repeat("=", 50) . "\n";
        echo "📊 RESUMEN DE PRUEBAS:\n";
        
        $passed = count(array_filter($results, fn($r) => $r['success']));
        $total = count($results);
        
        echo "✅ Pasadas: $passed/$total\n";
        echo "❌ Falladas: " . ($total - $passed) . "/$total\n";
        
        if ($passed === $total) {
            echo "🎉 ¡TODAS LAS PRUEBAS PASARON!\n";
        }
    }
}

// Ejecutar pruebas
$tester = new APITester();
$tester->run_all_tests();
?>