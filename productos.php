<?php
declare(strict_types=1);

function handle_productos_route(string $method, array $segments): void {
    // GET /api/productos/{empresa_id}
    if (count($segments) === 2 && $method === 'GET' && is_numeric($segments[1])) {
        $empresa_id = (int)$segments[1];
        $conn = get_db_connection();
        
        $stmt = $conn->prepare("
            SELECT 
                numero_producto, 
                titulo, 
                descripcion1, 
                link_producto, 
                descripcion2, 
                link_imagen_producto
            FROM Productos 
            WHERE empresa_id = ? 
            ORDER BY numero_producto
        ");
        $stmt->bind_param('i', $empresa_id);
        $stmt->execute();
        
        $result = $stmt->get_result();
        $productos = [];
        while ($row = $result->fetch_assoc()) {
            $productos[] = $row;
        }
        
        json_response($productos);
    } else {
        error_response('Ruta no válida para productos', 404);
    }
}
?>