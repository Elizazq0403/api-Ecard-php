<?php
declare(strict_types=1);

function handle_empresas_route(string $method, array $segments): void {
    $conn = get_db_connection();
    
    // POST /api/empresas
    if (count($segments) === 1 && $method === 'POST') {
        $data = get_request_json();
        
        $stmt = $conn->prepare("
            INSERT INTO Empresa (
                nit, razon_social, nombre_usuario_url, direccion, telefono, correo_electronico,
                link_logo, link_ubicacion_maps, link_qr,
                pantone1, pantone2
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param(
            'sssssssssss',
            $data['nit'],
            $data['razon_social'],
            $data['nombre_usuario_url'],
            $data['direccion'],
            $data['telefono'],
            $data['correo_electronico'],
            $data['link_logo'],
            $data['link_ubicacion_maps'],
            $data['link_qr'],
            $data['pantone1'],
            $data['pantone2']
        );
        
        if ($stmt->execute()) {
            json_response(['message' => '✅ Empresa insertada correctamente']);
        } else {
            error_response('Error al insertar empresa: ' . $stmt->error);
        }
    }
    
    // GET /api/empresas
    elseif (count($segments) === 1 && $method === 'GET') {
        $result = $conn->query("SELECT * FROM Empresa");
        $empresas = [];
        while ($row = $result->fetch_assoc()) {
            $empresas[] = $row;
        }
        json_response($empresas);
    }
    
    // GET /api/empresas/slug/{slug}
    elseif (count($segments) === 3 && $segments[1] === 'slug' && $method === 'GET') {
        $slug = $segments[2];
        $stmt = $conn->prepare("
            SELECT
                nit, razon_social, nombre_usuario_url, direccion, telefono, correo_electronico,
                link_logo, link_ubicacion_maps, link_qr,
                pantone1, pantone2
            FROM Empresa
            WHERE nombre_usuario_url = ?
        ");
        
        $stmt->bind_param('s', $slug);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            json_response($row);
        } else {
            error_response('Empresa no encontrada', 404);
        }
    }
    
    // PUT /api/empresas/{id}
    elseif (count($segments) === 2 && is_numeric($segments[1]) && $method === 'PUT') {
        $id = (int)$segments[1];
        $data = get_request_json();
        
        $stmt = $conn->prepare("
            UPDATE Empresa SET
                nit=?, razon_social=?, nombre_usuario_url=?, direccion=?, telefono=?, correo_electronico=?,
                link_logo=?, link_ubicacion_maps=?, link_qr=?,
                pantone1=?, pantone2=?
            WHERE id_empresa=?
        ");
        
        $stmt->bind_param(
            'sssssssssssi',
            $data['nit'],
            $data['razon_social'],
            $data['nombre_usuario_url'],
            $data['direccion'],
            $data['telefono'],
            $data['correo_electronico'],
            $data['link_logo'],
            $data['link_ubicacion_maps'],
            $data['link_qr'],
            $data['pantone1'],
            $data['pantone2'],
            $id
        );
        
        if ($stmt->execute()) {
            json_response(['message' => '✅ Empresa actualizada correctamente']);
        } else {
            error_response('Error al actualizar empresa: ' . $stmt->error);
        }
    }
    
    // PUT /api/empresas/{id}/inhabilitar
    elseif (count($segments) === 3 && $segments[2] === 'inhabilitar' && $method === 'PUT') {
        $id = (int)$segments[1];
        $stmt = $conn->prepare("UPDATE Empresa SET activo = 0 WHERE id_empresa = ?");
        $stmt->bind_param('i', $id);
        
        if ($stmt->execute()) {
            json_response(['message' => "✅ Empresa con ID $id inhabilitada correctamente."]);
        } else {
            error_response('Error al inhabilitar empresa: ' . $stmt->error);
        }
    }
    
    else {
        error_response('Ruta no válida para empresas', 404);
    }
}
?>