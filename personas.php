<?php

declare(strict_types=1);

function handle_personas_route(string $method, array $segments): void
{
    $conn = get_db_connection();

    /*
     * ============================================================
     * POST /api/personas
     * Crear una persona
     * ============================================================
     */
    if (count($segments) === 1 && $method === 'POST') {

        $data = get_request_json();

        /*
         * --------------------------------------------------------
         * CAMBIO 1
         * Campos obligatorios según las reglas de negocio
         * --------------------------------------------------------
         *
         * Todos los demás campos son opcionales porque actualmente
         * permiten NULL en la base de datos.
         *
         * id_empresa es obligatorio por regla de negocio aunque
         * actualmente la columna permita NULL.
         */
        $required = [
            'nombre_usuario_url',
            'id_empresa'
        ];

        foreach ($required as $field) {
            if (
                !array_key_exists($field, $data) ||
                $data[$field] === null ||
                (
                    is_string($data[$field]) &&
                    trim($data[$field]) === ''
                )
            ) {
                error_response(
                    "Campo requerido: {$field}",
                    400
                );
            }
        }

        /*
         * --------------------------------------------------------
         * CAMBIO 1
         * Validar id_empresa
         * --------------------------------------------------------
         */
        $id_empresa = filter_var(
            $data['id_empresa'],
            FILTER_VALIDATE_INT
        );

        if ($id_empresa === false || $id_empresa <= 0) {
            error_response(
                'id_empresa debe ser un número entero válido.',
                400
            );
        }

        /*
         * --------------------------------------------------------
         * Obtener campos opcionales
         *
         * Si no llegan, se almacenarán como NULL.
         * --------------------------------------------------------
         */

        $nombre = get_optional_string($data, 'nombre');
        $celular = get_optional_string($data, 'celular');
        $link_foto = get_optional_string($data, 'link_foto');
        $cargo = get_optional_string($data, 'cargo');
        $correo_electronico = get_optional_string(
            $data,
            'correo_electronico'
        );
        $link_whatsapp = get_optional_string(
            $data,
            'link_whatsapp'
        );
        $link_facebook = get_optional_string(
            $data,
            'link_facebook'
        );
        $link_instagram = get_optional_string(
            $data,
            'link_instagram'
        );
        $link_linkedin = get_optional_string(
            $data,
            'link_linkedin'
        );
        $link_pagina_web = get_optional_string(
            $data,
            'link_pagina_web'
        );

        /*
         * --------------------------------------------------------
         * CAMBIO 2
         * link_dcard es opcional
         * --------------------------------------------------------
         */
        $link_dcard = get_optional_string(
            $data,
            'link_dcard'
        );

        /*
         * nombre_usuario_url es obligatorio
         */
        $nombre_usuario_url = trim(
            (string) $data['nombre_usuario_url']
        );

        /*
         * --------------------------------------------------------
         * CAMBIO 3
         * Validaciones básicas
         * --------------------------------------------------------
         */

        if (mb_strlen($nombre_usuario_url) > 255) {
            error_response(
                'nombre_usuario_url no puede superar los 255 caracteres.',
                400
            );
        }

        /*
         * Validamos el formato del slug.
         *
         * Ejemplos válidos:
         * maria-perez
         * juan-gomez
         * empresa123
         */
        if (
            !preg_match(
                '/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                $nombre_usuario_url
            )
        ) {
            error_response(
                'nombre_usuario_url contiene caracteres no permitidos.',
                400
            );
        }

        /*
         * Validar correo solamente si fue enviado.
         */
        if (
            $correo_electronico !== null &&
            !filter_var(
                $correo_electronico,
                FILTER_VALIDATE_EMAIL
            )
        ) {
            error_response(
                'El correo electrónico no tiene un formato válido.',
                400
            );
        }

        /*
         * Validar URLs solamente cuando fueron enviadas.
         */
        $url_fields = [
            'link_foto' => $link_foto,
            'link_whatsapp' => $link_whatsapp,
            'link_facebook' => $link_facebook,
            'link_instagram' => $link_instagram,
            'link_linkedin' => $link_linkedin,
            'link_pagina_web' => $link_pagina_web,
            'link_dcard' => $link_dcard
        ];

        foreach ($url_fields as $field => $url) {

            if (
                $url !== null &&
                !filter_var($url, FILTER_VALIDATE_URL)
            ) {
                error_response(
                    "El campo {$field} debe contener una URL válida.",
                    400
                );
            }
        }

        /*
         * --------------------------------------------------------
         * Verificar que la empresa exista
         * --------------------------------------------------------
         */

        $stmt_empresa = $conn->prepare(
            'SELECT id_empresa
             FROM Empresa
             WHERE id_empresa = ?
             LIMIT 1'
        );

        if (!$stmt_empresa) {

            /*
             * CAMBIO 4:
             * No exponemos el error interno de MySQL.
             * Se registra internamente.
             */
            error_log(
                'Error preparando consulta Empresa: '
                . $conn->error
            );

            error_response(
                'No fue posible validar la empresa.',
                500
            );
        }

        $stmt_empresa->bind_param(
            'i',
            $id_empresa
        );

        if (!$stmt_empresa->execute()) {

            error_log(
                'Error ejecutando consulta Empresa: '
                . $stmt_empresa->error
            );

            $stmt_empresa->close();

            error_response(
                'No fue posible validar la empresa.',
                500
            );
        }

        $result_empresa = $stmt_empresa->get_result();

        if (!$result_empresa->fetch_assoc()) {

            $stmt_empresa->close();

            error_response(
                'La empresa indicada no existe.',
                404
            );
        }

        $stmt_empresa->close();

        /*
         * --------------------------------------------------------
         * Verificar nombre_usuario_url duplicado
         * --------------------------------------------------------
         */

        $stmt_slug = $conn->prepare(
            'SELECT id_persona
             FROM Persona
             WHERE nombre_usuario_url = ?
             LIMIT 1'
        );

        if (!$stmt_slug) {

            error_log(
                'Error preparando validación de nombre_usuario_url: '
                . $conn->error
            );

            error_response(
                'No fue posible validar el nombre de usuario.',
                500
            );
        }

        $stmt_slug->bind_param(
            's',
            $nombre_usuario_url
        );

        if (!$stmt_slug->execute()) {

            error_log(
                'Error ejecutando validación de nombre_usuario_url: '
                . $stmt_slug->error
            );

            $stmt_slug->close();

            error_response(
                'No fue posible validar el nombre de usuario.',
                500
            );
        }

        $result_slug = $stmt_slug->get_result();

        if ($result_slug->fetch_assoc()) {

            $stmt_slug->close();

            error_response(
                'El nombre_usuario_url ya está registrado.',
                409
            );
        }

        $stmt_slug->close();

        /*
         * --------------------------------------------------------
         * INSERT
         * --------------------------------------------------------
         */

        $stmt = $conn->prepare(
            'INSERT INTO Persona (
                nombre,
                celular,
                link_foto,
                cargo,
                correo_electronico,
                link_whatsapp,
                link_facebook,
                link_instagram,
                link_linkedin,
                link_pagina_web,
                link_dcard,
                nombre_usuario_url,
                id_empresa
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        if (!$stmt) {

            error_log(
                'Error preparando INSERT Persona: '
                . $conn->error
            );

            error_response(
                'No fue posible preparar la creación de la persona.',
                500
            );
        }

        /*
         * --------------------------------------------------------
         * IMPORTANTE
         *
         * mysqli permite enviar NULL mediante bind_param cuando
         * la variable contiene null.
         * --------------------------------------------------------
         */

        $stmt->bind_param(
            'ssssssssssssi',
            $nombre,
            $celular,
            $link_foto,
            $cargo,
            $correo_electronico,
            $link_whatsapp,
            $link_facebook,
            $link_instagram,
            $link_linkedin,
            $link_pagina_web,
            $link_dcard,
            $nombre_usuario_url,
            $id_empresa
        );

        /*
         * --------------------------------------------------------
         * Ejecutar INSERT
         * --------------------------------------------------------
         */

        if (!$stmt->execute()) {

            /*
             * CAMBIO 4:
             * El error real queda solamente en el log.
             *
             * Nunca devolvemos $stmt->error al cliente.
             */
            error_log(
                'Error INSERT Persona: '
                . $stmt->error
            );

            $stmt->close();

            error_response(
                'No fue posible crear la persona.',
                500
            );
        }

        /*
         * --------------------------------------------------------
         * Obtener ID generado
         * --------------------------------------------------------
         */

        $id_persona = $stmt->insert_id;

        $stmt->close();

        /*
         * --------------------------------------------------------
         * Respuesta HTTP 201
         * --------------------------------------------------------
         */

        http_response_code(201);

        json_response([
            'success' => true,
            'message' => 'Persona creada correctamente.',
            'data' => [
                'id_persona' => $id_persona,
                'nombre_usuario_url' => $nombre_usuario_url,
                'id_empresa' => $id_empresa
            ]
        ]);
    }

    /*
     * ============================================================
     * GET /api/personas
     * ============================================================
     */
    elseif (count($segments) === 1 && $method === 'GET') {

        $result = $conn->query(
            'SELECT * FROM Persona'
        );

        $personas = [];

        while ($row = $result->fetch_assoc()) {
            $personas[] = $row;
        }

        json_response($personas);
    }

    /*
 * ============================================================
 * PUT /api/personas/{id_persona}
 * Actualizar una persona
 * ============================================================
 */
elseif (
    count($segments) === 2 &&
    ctype_digit($segments[1]) &&
    $method === 'PUT'
) {

    $id_persona = (int) $segments[1];

    if ($id_persona <= 0) {
        error_response(
            'El ID de la persona no es válido.',
            400
        );
    }

    $data = get_request_json();

    /*
     * --------------------------------------------------------
     * Campos obligatorios
     * --------------------------------------------------------
     */

    $required = [
        'nombre_usuario_url',
        'id_empresa'
    ];

    foreach ($required as $field) {
        if (
            !array_key_exists($field, $data) ||
            $data[$field] === null ||
            (
                is_string($data[$field]) &&
                trim($data[$field]) === ''
            )
        ) {
            error_response(
                "Campo requerido: {$field}",
                400
            );
        }
    }

    /*
     * --------------------------------------------------------
     * Validar id_empresa
     * --------------------------------------------------------
     */

    $id_empresa = filter_var(
        $data['id_empresa'],
        FILTER_VALIDATE_INT
    );

    if ($id_empresa === false || $id_empresa <= 0) {
        error_response(
            'id_empresa debe ser un número entero válido.',
            400
        );
    }

    /*
     * --------------------------------------------------------
     * Obtener campos
     * --------------------------------------------------------
     */

    $nombre = get_optional_string($data, 'nombre');
    $celular = get_optional_string($data, 'celular');
    $link_foto = get_optional_string($data, 'link_foto');
    $cargo = get_optional_string($data, 'cargo');

    $correo_electronico = get_optional_string(
        $data,
        'correo_electronico'
    );

    $link_whatsapp = get_optional_string(
        $data,
        'link_whatsapp'
    );

    $link_facebook = get_optional_string(
        $data,
        'link_facebook'
    );

    $link_instagram = get_optional_string(
        $data,
        'link_instagram'
    );

    $link_linkedin = get_optional_string(
        $data,
        'link_linkedin'
    );

    $link_pagina_web = get_optional_string(
        $data,
        'link_pagina_web'
    );

    $link_dcard = get_optional_string(
        $data,
        'link_dcard'
    );

    $nombre_usuario_url = trim(
        (string) $data['nombre_usuario_url']
    );

    /*
     * --------------------------------------------------------
     * Validar nombre_usuario_url
     * --------------------------------------------------------
     */

    if (mb_strlen($nombre_usuario_url) > 255) {
        error_response(
            'nombre_usuario_url no puede superar los 255 caracteres.',
            400
        );
    }

    if (
        !preg_match(
            '/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
            $nombre_usuario_url
        )
    ) {
        error_response(
            'nombre_usuario_url contiene caracteres no permitidos.',
            400
        );
    }

    /*
     * --------------------------------------------------------
     * Validar correo
     * --------------------------------------------------------
     */

    if (
        $correo_electronico !== null &&
        !filter_var(
            $correo_electronico,
            FILTER_VALIDATE_EMAIL
        )
    ) {
        error_response(
            'El correo electrónico no tiene un formato válido.',
            400
        );
    }

    /*
     * --------------------------------------------------------
     * Validar URLs
     * --------------------------------------------------------
     */

    $url_fields = [
        'link_foto' => $link_foto,
        'link_whatsapp' => $link_whatsapp,
        'link_facebook' => $link_facebook,
        'link_instagram' => $link_instagram,
        'link_linkedin' => $link_linkedin,
        'link_pagina_web' => $link_pagina_web,
        'link_dcard' => $link_dcard
    ];

    foreach ($url_fields as $field => $url) {

        if (
            $url !== null &&
            !filter_var($url, FILTER_VALIDATE_URL)
        ) {
            error_response(
                "El campo {$field} debe contener una URL válida.",
                400
            );
        }
    }

    /*
     * --------------------------------------------------------
     * Verificar que la persona exista
     * --------------------------------------------------------
     */

    $stmt_persona = $conn->prepare(
        'SELECT id_persona
         FROM Persona
         WHERE id_persona = ?
         LIMIT 1'
    );

    if (!$stmt_persona) {

        error_log(
            'Error preparando consulta Persona: '
            . $conn->error
        );

        error_response(
            'No fue posible validar la persona.',
            500
        );
    }

    $stmt_persona->bind_param(
        'i',
        $id_persona
    );

    if (!$stmt_persona->execute()) {

        error_log(
            'Error ejecutando consulta Persona: '
            . $stmt_persona->error
        );

        $stmt_persona->close();

        error_response(
            'No fue posible validar la persona.',
            500
        );
    }

    $result_persona = $stmt_persona->get_result();

    if (!$result_persona->fetch_assoc()) {

        $stmt_persona->close();

        error_response(
            'La persona no existe.',
            404
        );
    }

    $stmt_persona->close();

    /*
     * --------------------------------------------------------
     * Verificar que la empresa exista
     * --------------------------------------------------------
     */

    $stmt_empresa = $conn->prepare(
        'SELECT id_empresa
         FROM Empresa
         WHERE id_empresa = ?
         LIMIT 1'
    );

    if (!$stmt_empresa) {

        error_log(
            'Error preparando consulta Empresa: '
            . $conn->error
        );

        error_response(
            'No fue posible validar la empresa.',
            500
        );
    }

    $stmt_empresa->bind_param(
        'i',
        $id_empresa
    );

    if (!$stmt_empresa->execute()) {

        error_log(
            'Error ejecutando consulta Empresa: '
            . $stmt_empresa->error
        );

        $stmt_empresa->close();

        error_response(
            'No fue posible validar la empresa.',
            500
        );
    }

    $result_empresa = $stmt_empresa->get_result();

    if (!$result_empresa->fetch_assoc()) {

        $stmt_empresa->close();

        error_response(
            'La empresa indicada no existe.',
            404
        );
    }

    $stmt_empresa->close();

    /*
     * --------------------------------------------------------
     * Verificar nombre_usuario_url duplicado
     *
     * Se excluye la persona que estamos actualizando.
     * --------------------------------------------------------
     */

    $stmt_slug = $conn->prepare(
        'SELECT id_persona
         FROM Persona
         WHERE nombre_usuario_url = ?
         AND id_persona <> ?
         LIMIT 1'
    );

    if (!$stmt_slug) {

        error_log(
            'Error preparando validación de nombre_usuario_url: '
            . $conn->error
        );

        error_response(
            'No fue posible validar el nombre de usuario.',
            500
        );
    }

    $stmt_slug->bind_param(
        'si',
        $nombre_usuario_url,
        $id_persona
    );

    if (!$stmt_slug->execute()) {

        error_log(
            'Error ejecutando validación de nombre_usuario_url: '
            . $stmt_slug->error
        );

        $stmt_slug->close();

        error_response(
            'No fue posible validar el nombre de usuario.',
            500
        );
    }

    $result_slug = $stmt_slug->get_result();

    if ($result_slug->fetch_assoc()) {

        $stmt_slug->close();

        error_response(
            'El nombre_usuario_url ya está registrado por otra persona.',
            409
        );
    }

    $stmt_slug->close();

    /*
     * --------------------------------------------------------
     * UPDATE
     * --------------------------------------------------------
     */

    $stmt = $conn->prepare(
        'UPDATE Persona SET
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
            link_dcard = ?,
            nombre_usuario_url = ?,
            id_empresa = ?
         WHERE id_persona = ?'
    );

    if (!$stmt) {

        error_log(
            'Error preparando UPDATE Persona: '
            . $conn->error
        );

        error_response(
            'No fue posible preparar la actualización de la persona.',
            500
        );
    }

    $stmt->bind_param(
        'ssssssssssssii',
        $nombre,
        $celular,
        $link_foto,
        $cargo,
        $correo_electronico,
        $link_whatsapp,
        $link_facebook,
        $link_instagram,
        $link_linkedin,
        $link_pagina_web,
        $link_dcard,
        $nombre_usuario_url,
        $id_empresa,
        $id_persona
    );

    if (!$stmt->execute()) {

        error_log(
            'Error UPDATE Persona: '
            . $stmt->error
        );

        $stmt->close();

        error_response(
            'No fue posible actualizar la persona.',
            500
        );
    }

    $stmt->close();

    /*
     * --------------------------------------------------------
     * Respuesta
     * --------------------------------------------------------
     */

    json_response([
        'success' => true,
        'message' => 'Persona actualizada correctamente.',
        'data' => [
            'id_persona' => $id_persona,
            'nombre_usuario_url' => $nombre_usuario_url,
            'id_empresa' => $id_empresa
        ]
    ]);
}

    /*
     * ============================================================
     * PUT /api/personas/{id}/inhabilitar
     * ============================================================
     */
    elseif (
        count($segments) === 3 &&
        $segments[2] === 'inhabilitar' &&
        $method === 'PUT'
    ) {

        $id = (int) $segments[1];

        $stmt = $conn->prepare(
            'UPDATE Persona
             SET activo = 0
             WHERE id = ?'
        );

        $stmt->bind_param(
            'i',
            $id
        );

        if ($stmt->execute()) {

            json_response([
                'message' =>
                    "Persona con ID {$id} inhabilitada correctamente."
            ]);
        } else {

            error_log(
                'Error inhabilitando Persona: '
                . $stmt->error
            );

            error_response(
                'No fue posible inhabilitar la persona.',
                500
            );
        }
    }

    /*
     * ============================================================
     * GET /api/personas/slug/{slug}
     * ============================================================
     */
    elseif (
        count($segments) === 3 &&
        $segments[1] === 'slug' &&
        $method === 'GET'
    ) {

        $slug = $segments[2];

        $stmt = $conn->prepare(
        'SELECT
            id_persona,
            nombre_usuario_url,
            id_empresa,
            nombre,
            celular,
            link_foto,
            cargo,
            correo_electronico,
            link_whatsapp,
            link_facebook,
            link_instagram,
            link_linkedin,
            link_pagina_web,
            link_dcard
        FROM Persona
        WHERE nombre_usuario_url = ?
        LIMIT 1'
);

        $stmt->bind_param(
            's',
            $slug
        );

        $stmt->execute();

        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {

            json_response($row);

        } else {

            error_response(
                'Persona no encontrada.',
                404
            );
        }
    }

        /*
    * ============================================================
    * GET /personas/form-schema
    * ============================================================
    *
    * Devuelve la configuración de los campos que React debe
    * utilizar para construir dinámicamente el formulario de Persona.
    *
    * IMPORTANTE:
    * Este endpoint NO expone directamente la estructura interna
    * de MySQL.
    *
    * Solo devuelve los campos que hemos decidido que forman parte
    * del formulario.
    * ============================================================
    */
    elseif (
        count($segments) === 2 &&
        $segments[1] === 'form-schema' &&
        $method === 'GET'
    ) {

        $schema = [
            'entity' => 'Persona',

            'fields' => [

                /*
                * ----------------------------------------------------
                * Nombre
                * ----------------------------------------------------
                */
                [
                    'name' => 'nombre',
                    'label' => 'Nombre',
                    'type' => 'text',
                    'required' => false,
                    'editable' => true,
                    'maxLength' => 255
                ],

                /*
                * ----------------------------------------------------
                * Celular
                * ----------------------------------------------------
                */
                [
                    'name' => 'celular',
                    'label' => 'Celular',
                    'type' => 'tel',
                    'required' => false,
                    'editable' => true,
                    'maxLength' => 50
                ],

                /*
                * ----------------------------------------------------
                * Foto
                * ----------------------------------------------------
                */
                [
                    'name' => 'link_foto',
                    'label' => 'Foto',
                    'type' => 'url',
                    'required' => false,
                    'editable' => true
                ],

                /*
                * ----------------------------------------------------
                * Cargo
                * ----------------------------------------------------
                */
                [
                    'name' => 'cargo',
                    'label' => 'Cargo',
                    'type' => 'text',
                    'required' => false,
                    'editable' => true,
                    'maxLength' => 255
                ],

                /*
                * ----------------------------------------------------
                * Correo electrónico
                * ----------------------------------------------------
                */
                [
                    'name' => 'correo_electronico',
                    'label' => 'Correo electrónico',
                    'type' => 'email',
                    'required' => false,
                    'editable' => true,
                    'maxLength' => 255
                ],

                /*
                * ----------------------------------------------------
                * WhatsApp
                * ----------------------------------------------------
                */
                [
                    'name' => 'link_whatsapp',
                    'label' => 'WhatsApp',
                    'type' => 'url',
                    'required' => false,
                    'editable' => true
                ],

                /*
                * ----------------------------------------------------
                * Facebook
                * ----------------------------------------------------
                */
                [
                    'name' => 'link_facebook',
                    'label' => 'Facebook',
                    'type' => 'url',
                    'required' => false,
                    'editable' => true
                ],

                /*
                * ----------------------------------------------------
                * Instagram
                * ----------------------------------------------------
                */
                [
                    'name' => 'link_instagram',
                    'label' => 'Instagram',
                    'type' => 'url',
                    'required' => false,
                    'editable' => true
                ],

                /*
                * ----------------------------------------------------
                * LinkedIn
                * ----------------------------------------------------
                */
                [
                    'name' => 'link_linkedin',
                    'label' => 'LinkedIn',
                    'type' => 'url',
                    'required' => false,
                    'editable' => true
                ],

                /*
                * ----------------------------------------------------
                * Página web
                * ----------------------------------------------------
                */
                [
                    'name' => 'link_pagina_web',
                    'label' => 'Página web',
                    'type' => 'url',
                    'required' => false,
                    'editable' => true
                ],

                /*
                * ----------------------------------------------------
                * D-Card
                * ----------------------------------------------------
                */
                [
                    'name' => 'link_dcard',
                    'label' => 'Enlace D-Card',
                    'type' => 'url',
                    'required' => false,
                    'editable' => true
                ],

                /*
                * ----------------------------------------------------
                * Nombre de usuario / Slug
                * ----------------------------------------------------
                *
                * Este campo sí es obligatorio según las reglas
                * actuales de la API.
                */
                [
                    'name' => 'nombre_usuario_url',
                    'label' => 'Nombre de usuario',
                    'type' => 'slug',
                    'required' => true,
                    'editable' => true,
                    'maxLength' => 255
                ],

                /*
                * ----------------------------------------------------
                * Empresa
                * ----------------------------------------------------
                *
                * id_empresa es obligatorio por regla de negocio,
                * aunque actualmente la columna permita NULL.
                */
                [
                    'name' => 'id_empresa',
                    'label' => 'Empresa',
                    'type' => 'select',
                    'required' => true,
                    'editable' => true,
                    'source' => '/empresas'
                ]
            ]
        ];

        json_response($schema);
    }

    /*
     * ============================================================
     * GET /api/personas/{slug_unificado}
     * ============================================================
     */
    elseif (
        count($segments) === 2 &&
        $method === 'GET'
    ) {

        $slug_unificado = $segments[1];

        $partes = explode(
            '-',
            $slug_unificado,
            2
        );

        if (count($partes) !== 2) {

            error_response(
                'Slug inválido. Formato esperado: empresa-persona.',
                400
            );
        }

        list(
            $slug_empresa,
            $slug_persona
        ) = $partes;

        /*
         * --------------------------------------------------------
         * Consultar Empresa
         * --------------------------------------------------------
         */

        $stmt1 = $conn->prepare(
            'SELECT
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
             WHERE nombre_usuario_url = ?'
        );

        $stmt1->bind_param(
            's',
            $slug_empresa
        );

        $stmt1->execute();

        $empresa = $stmt1
            ->get_result()
            ->fetch_assoc();

        if (!$empresa) {

            error_response(
                'Empresa no encontrada.',
                404
            );
        }

        /*
         * --------------------------------------------------------
         * Consultar Persona
         * --------------------------------------------------------
         */

        $stmt2 = $conn->prepare(
            'SELECT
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
             WHERE nombre_usuario_url = ?'
        );

        $stmt2->bind_param(
            's',
            $slug_persona
        );

        $stmt2->execute();

        $persona = $stmt2
            ->get_result()
            ->fetch_assoc();

        if (!$persona) {

            error_response(
                'Persona no encontrada.',
                404
            );
        }

        json_response([
            'empresa' => $empresa,
            'persona' => $persona
        ]);
    }

    /*
     * ============================================================
     * Ruta no encontrada
     * ============================================================
     */

    
    else {

        error_response(
            'Ruta no válida para personas.',
            404
        );
    }
}


/*
 * ================================================================
 * FUNCIÓN AUXILIAR
 * ================================================================
 *
 * Obtiene un campo opcional del JSON.
 *
 * Si:
 *   - no existe
 *   - viene como NULL
 *   - viene vacío
 *
 * devuelve NULL.
 *
 * Esto permite respetar los campos opcionales de la tabla Persona.
 * ================================================================
 */
function get_optional_string(
    array $data,
    string $field
): ?string {

    if (
        !array_key_exists($field, $data) ||
        $data[$field] === null
    ) {
        return null;
    }

    $value = trim(
        (string) $data[$field]
    );

    if ($value === '') {
        return null;
    }

    return $value;
}
?>