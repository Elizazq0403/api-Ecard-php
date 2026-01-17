<?php
declare(strict_types=1);

function handle_sesiones_route(string $method, array $segments): void {
    // GET /api/sesiones/{empresa_id}
    if (count($segments) === 2 && $method === 'GET' && is_numeric($segments[1])) {
        $empresa_id = (int)$segments[1];
        $conn = get_db_connection();
        
        $stmt = $conn->prepare("
            SELECT numero_sesion, titulo, descripcion 
            FROM Sesiones 
            WHERE empresa_id = ? 
            ORDER BY numero_sesion
        ");
        $stmt->bind_param('i', $empresa_id);
        $stmt->execute();
        
        $result = $stmt->get_result();
        $sesiones = [];
        while ($row = $result->fetch_assoc()) {
            $sesiones[] = $row;
        }
        
        json_response($sesiones);
    } else {
        error_response('Ruta no válida para sesiones', 404);
    }
}
?>