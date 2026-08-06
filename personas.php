<?php
declare(strict_types=1);

function handle_personas_route(string $method, array $segments): void {
    $conn = get_db_connection();
    
    // POST /api/personas
    if (count($segments) === 1 && $method === 'POST') {
        $data = get_request_json();
        
        // 🌟 'link_linkedin' añadido a campos requeridos
        $required = ['nombre', 'celular', 'link_foto', 'cargo', 'correo_electronico',
                    'link_whatsapp', 'link_facebook', 'link_instagram', 'link_linkedin', 
                    'link_pagina_web', 'nombre_usuario_url'];
        
        foreach ($required as $field) {
            if (!isset($data[$field])) {
                error_response("Campo requerido: $field", 400);
            }
        }
        
        // 🌟 Consulta INSERT modificada
        $stmt = $conn->prepare("
            INSERT INTO Persona (
                nombre, celular, link_foto, cargo, correo_electronico,
                link_whatsapp, link_facebook, link_instagram, link_linkedin, link_pagina_web, nombre_usuario_url
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        // sssssssssss (11 strings)
        $stmt->bind_param(
            'sssssssssss',
            $data['nombre'],
            $data['celular'],
            $data['link_foto'],
            $data['cargo'],
            $data['correo_electronico'],
            $data['link_whatsapp'],
            $data['link_facebook'],
            $data['link_instagram'],
            $data['link_linkedin'],
            $data['link_pagina_web'],
            $data['nombre_usuario_url']
        );
        
        if ($stmt->execute()) {
            json_response(['message' => 'Persona insertada correctamente ✅']);
        } else {
            error_response('Error al insertar persona: ' . $stmt->error);
        }
    }
    
    // GET /api/personas
    elseif (count($segments) === 1 && $method === 'GET') {
        $result = $conn->query("SELECT * FROM Persona");
        $personas = [];
        while ($row = $result->fetch_assoc()) {
            $personas[] = $row;
        }
        json_response($personas);
    }
    
    // PUT /api/personas/{id}
    elseif (count($segments) === 2 && is_numeric($segments[1]) && $method === 'PUT') {
        $id = (int)$segments[1];
        $data = get_request_json();
        
        // 🌟 Consulta UPDATE modificada
        $stmt = $conn->prepare("
            UPDATE Persona SET
                nombre = ?,
                celular = ?,
                link_foto = ?,
                cargo = ?,
                correo_electronico = ?,
                link_whatsapp = ?,
                link_facebook = ?,
                link_instagram = ?,
                link_linkedin = ?,
                link_pagina_web = ?,
                nombre_usuario_url = ?
            WHERE id = ?
        ");
        
        // sssssssssssi (11 strings + 1 entero para el ID)
        $stmt->bind_param(
            'sssssssssssi',
            $data['nombre'],
            $data['celular'],
            $data['link_foto'],
            $data['cargo'],
            $data['correo_electronico'],
            $data['link_whatsapp'],
            $data['link_facebook'],
            $data['link_instagram'],
            $data['link_linkedin'],
            $data['link_pagina_web'],
            $data['nombre_usuario_url'],
            $id
        );
        
        if ($stmt->execute()) {
            json_response(['message' => 'Persona actualizada correctamente ✅']);
        } else {
            error_response('Error al actualizar persona: ' . $stmt->error);
        }
    }
    
    // PUT /api/personas/{id}/inhabilitar
    elseif (count($segments) === 3 && $segments[2] === 'inhabilitar' && $method === 'PUT') {
        $id = (int)$segments[1];
        $stmt = $conn->prepare("UPDATE Persona SET activo = 0 WHERE id = ?");
        $stmt->bind_param('i', $id);
        
        if ($stmt->execute()) {
            json_response(['message' => "✅ Persona con ID $id inhabilitada correctamente."]);
        } else {
            error_response('Error al inhabilitar persona: ' . $stmt->error);
        }
    }
    
    // GET /api/personas/slug/{slug}
    elseif (count($segments) === 3 && $segments[1] === 'slug' && $method === 'GET') {
        $slug = $segments[2];
        
        // 🌟 link_linkedin añadido a la selección individual
        $stmt = $conn->prepare("
            SELECT 
                nombre,
                celular,
                link_foto,
                cargo,
                correo_electronico,
                link_whatsapp,
                link_linkedin
            FROM Persona
            WHERE nombre_usuario_url = ?
        ");
        
        $stmt->bind_param('s', $slug);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            json_response($row);
        } else {
            error_response('Persona no encontrada', 404);
        }
    }
    
    // GET /api/personas/{slug_unificado}
    elseif (count($segments) === 2 && $method === 'GET') {
        $slug_unificado = $segments[1];
        $partes = explode('-', $slug_unificado, 2);
        
        if (count($partes) !== 2) {
            error_response('Slug inválido. Formato esperado: empresa-persona', 400);
        }
        
        list($slug_empresa, $slug_persona) = $partes;
        
        // Consultar Empresa
        $stmt1 = $conn->prepare("
            SELECT
                id_empresa,
                nit,
                razon_social,
                nombre_usuario_url,
                direccion,
                telefono,
                correo_electronico,
                link_logo,
                link_ubicacion_maps,
                link_qr,
                pantone1,
                pantone2
            FROM Empresa
            WHERE nombre_usuario_url = ?
        ");
        $stmt1->bind_param('s', $slug_empresa);
        $stmt1->execute();
        $empresa = $stmt1->get_result()->fetch_assoc();
        
        if (!$empresa) {
            error_response('Empresa no encontrada', 404);
        }
        
        // Consultar Persona
        // 🌟 link_linkedin añadido a la selección del perfil unificado para React
        $stmt2 = $conn->prepare("
            SELECT 
                id_persona,
                nombre,
                cargo,
                celular,
                correo_electronico,
                link_whatsapp,
                link_foto,
                nombre_usuario_url,
                link_facebook,
                link_instagram,
                link_linkedin,
                link_pagina_web
            FROM Persona
            WHERE nombre_usuario_url = ?
        ");
        $stmt2->bind_param('s', $slug_persona);
        $stmt2->execute();
        $persona = $stmt2->get_result()->fetch_assoc();
        
        if (!$persona) {
            error_response('Persona no encontrada', 404);
        }
        
        json_response([
            'empresa' => $empresa,
            'persona' => $persona
        ]);
    }
    
    else {
        error_response('Ruta no válida para personas', 404);
    }
}
?>