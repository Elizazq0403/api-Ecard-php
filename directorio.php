<?php
declare(strict_types=1);

function handle_directorio_route(string $method, array $segments): void
{
    $conn = get_db_connection();

    /*
    ==========================================================
    GET /api/directorio/sector/{id_sector}
    Devuelve todas las empresas de un sector
    ==========================================================
    */

    if (
        count($segments) === 3 &&
        $segments[1] === 'sector' &&
        is_numeric($segments[2]) &&
        $method === 'GET'
    ) {

        $id_sector = (int)$segments[2];

        $stmt = $conn->prepare("
            SELECT

                e.id_empresa,
                e.razon_social,
                e.nombre_usuario_url,
                e.direccion,
                e.telefono,
                e.link_logo,
                e.pantone1,
                e.pantone2,
                e.estado,

                s.id_sector,
                s.nombre AS sector,

                p.cargo,
                p.link_dcard,

                pr.id_promocion,
                pr.titulo,
                pr.descripcion,
                pr.porcentaje_descuento,
                pr.fecha_inicio,
                pr.fecha_fin

            FROM Empresa e

            INNER JOIN Sector s
                ON s.id_sector = e.id_sector

            LEFT JOIN Persona p
                ON p.id_empresa = e.id_empresa

            LEFT JOIN Promocion pr
                ON pr.id_empresa = e.id_empresa
                AND pr.activo = 1

            WHERE
                e.id_sector = ?
                AND e.activo = 1

            ORDER BY e.razon_social ASC
        ");

        $stmt->bind_param("i", $id_sector);
        $stmt->execute();

        $result = $stmt->get_result();

        $empresas = [];

        while ($row = $result->fetch_assoc()) {
            $empresas[] = $row;
        }

        json_response($empresas);
    }

    /*
    ==========================================================
    GET /api/directorio/empresa/{id_empresa}
    Devuelve una empresa específica
    ==========================================================
    */

    elseif (
        count($segments) === 3 &&
        $segments[1] === 'empresa' &&
        is_numeric($segments[2]) &&
        $method === 'GET'
    ) {

        $id_empresa = (int)$segments[2];

        $stmt = $conn->prepare("
            SELECT

                e.*,

                s.nombre AS sector,

                p.cargo,
                p.link_dcard,

                pr.id_promocion,
                pr.titulo,
                pr.descripcion,
                pr.porcentaje_descuento,
                pr.fecha_inicio,
                pr.fecha_fin

            FROM Empresa e

            INNER JOIN Sector s
                ON s.id_sector = e.id_sector

            LEFT JOIN Persona p
                ON p.id_empresa = e.id_empresa

            LEFT JOIN Promocion pr
                ON pr.id_empresa = e.id_empresa
                AND pr.activo = 1

            WHERE
                e.id_empresa = ?
                AND e.activo = 1
        ");

        $stmt->bind_param("i", $id_empresa);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($empresa = $result->fetch_assoc()) {
            json_response($empresa);
        } else {
            error_response("Empresa no encontrada", 404);
        }
    }

    else {

        error_response("Ruta no válida para directorio", 404);

    }
}
?>