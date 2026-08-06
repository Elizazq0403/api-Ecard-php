<?php
declare(strict_types=1);

function handle_sectores_route(string $method, array $segments): void {
    $conn = get_db_connection();

    // POST /api/sectores
    if (count($segments) === 1 && $method === 'POST') {
        $data = get_request_json();

        $stmt = $conn->prepare("
            INSERT INTO Sector (nombre, icono, estado)
            VALUES (?, ?, ?)
        ");

        $estado = $data['estado'] ?? 1;

        $stmt->bind_param(
            'ssi',
            $data['nombre'],
            $data['icono'],
            $estado
        );

        if ($stmt->execute()) {
            json_response(['message' => '✅ Sector insertado correctamente']);
        } else {
            error_response('Error al insertar sector: ' . $stmt->error);
        }
    }

    // GET /api/sectores
    elseif (count($segments) === 1 && $method === 'GET') {
        $result = $conn->query("SELECT * FROM Sector");
        $sectores = [];
        while ($row = $result->fetch_assoc()) {
            $sectores[] = $row;
        }
        json_response($sectores);
    }

    // GET /api/sectores/activos
    elseif (count($segments) === 2 && $segments[1] === 'activos' && $method === 'GET') {
        $result = $conn->query("SELECT * FROM Sector WHERE estado = 1");
        $sectores = [];
        while ($row = $result->fetch_assoc()) {
            $sectores[] = $row;
        }
        json_response($sectores);
    }

    // GET /api/sectores/{id}
    elseif (count($segments) === 2 && is_numeric($segments[1]) && $method === 'GET') {
        $id = (int)$segments[1];
        $stmt = $conn->prepare("SELECT * FROM Sector WHERE id_sector = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            json_response($row);
        } else {
            error_response('Sector no encontrado', 404);
        }
    }

    // PUT /api/sectores/{id}
    elseif (count($segments) === 2 && is_numeric($segments[1]) && $method === 'PUT') {
        $id = (int)$segments[1];
        $data = get_request_json();

        $stmt = $conn->prepare("
            UPDATE Sector SET
                nombre = ?, icono = ?, estado = ?
            WHERE id_sector = ?
        ");

        $stmt->bind_param(
            'ssii',
            $data['nombre'],
            $data['icono'],
            $data['estado'],
            $id
        );

        if ($stmt->execute()) {
            json_response(['message' => '✅ Sector actualizado correctamente']);
        } else {
            error_response('Error al actualizar sector: ' . $stmt->error);
        }
    }

    // PUT /api/sectores/{id}/inhabilitar
    elseif (count($segments) === 3 && $segments[2] === 'inhabilitar' && $method === 'PUT') {
        $id = (int)$segments[1];
        $stmt = $conn->prepare("UPDATE Sector SET estado = 0 WHERE id_sector = ?");
        $stmt->bind_param('i', $id);

        if ($stmt->execute()) {
            json_response(['message' => "✅ Sector con ID $id inhabilitado correctamente."]);
        } else {
            error_response('Error al inhabilitar sector: ' . $stmt->error);
        }
    }

    // PUT /api/sectores/{id}/habilitar
    elseif (count($segments) === 3 && $segments[2] === 'habilitar' && $method === 'PUT') {
        $id = (int)$segments[1];
        $stmt = $conn->prepare("UPDATE Sector SET estado = 1 WHERE id_sector = ?");
        $stmt->bind_param('i', $id);

        if ($stmt->execute()) {
            json_response(['message' => "✅ Sector con ID $id habilitado correctamente."]);
        } else {
            error_response('Error al habilitar sector: ' . $stmt->error);
        }
    }

    // DELETE /api/sectores/{id}
    elseif (count($segments) === 2 && is_numeric($segments[1]) && $method === 'DELETE') {
        $id = (int)$segments[1];
        $stmt = $conn->prepare("DELETE FROM Sector WHERE id_sector = ?");
        $stmt->bind_param('i', $id);

        if ($stmt->execute()) {
            json_response(['message' => "✅ Sector con ID $id eliminado correctamente."]);
        } else {
            error_response('Error al eliminar sector: ' . $stmt->error);
        }
    }

    else {
        error_response('Ruta no válida para sectores', 404);
    }
}
?>