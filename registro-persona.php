<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

// ============================================================
// CONFIGURACIÓN DE RESPUESTA
// ============================================================

header('Content-Type: application/json; charset=utf-8');

// ============================================================
// MANEJO DE OPTIONS
// ============================================================
// CORS ya se maneja en config.php.
// Este archivo solamente finaliza el preflight si llega hasta aquí.

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ============================================================
// VALIDAR MÉTODO
// ============================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_response(
        'Método no permitido.',
        405
    );
}

// ============================================================
// OBTENER DATOS JSON
// ============================================================

$data = get_request_json();

// ============================================================
// FUNCIÓN PARA CAMPOS OPCIONALES
// ============================================================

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

    $value = trim((string) $data[$field]);

    return $value === '' ? null : $value;
}

// ============================================================
// CAMPOS OPCIONALES
// ============================================================

$nombre = get_optional_string($data, 'nombre');

$celular = get_optional_string(
    $data,
    'celular'
);

$link_foto = get_optional_string(
    $data,
    'link_foto'
);

$cargo = get_optional_string(
    $data,
    'cargo'
);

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

// ============================================================
// CAMPOS OBLIGATORIOS
// ============================================================

// ------------------------------------------------------------
// nombre_usuario_url
// ------------------------------------------------------------

$nombre_usuario_url = get_optional_string(
    $data,
    'nombre_usuario_url'
);

if ($nombre_usuario_url === null) {
    error_response(
        'El campo nombre_usuario_url es obligatorio.',
        400
    );
}

// Validar formato del slug
if (
    !preg_match(
        '/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
        $nombre_usuario_url
    )
) {
    error_response(
        'El nombre_usuario_url no tiene un formato válido.',
        400
    );
}

// ------------------------------------------------------------
// id_empresa
// ------------------------------------------------------------

if (
    !array_key_exists('id_empresa', $data) ||
    filter_var(
        $data['id_empresa'],
        FILTER_VALIDATE_INT
    ) === false
) {
    error_response(
        'El campo id_empresa es obligatorio y debe ser un número entero.',
        400
    );
}

$id_empresa = (int) $data['id_empresa'];

if ($id_empresa <= 0) {
    error_response(
        'El id_empresa debe ser mayor que cero.',
        400
    );
}

// ============================================================
// VALIDAR CORREO
// ============================================================

if (
    $correo_electronico !== null &&
    !filter_var(
        $correo_electronico,
        FILTER_VALIDATE_EMAIL
    )
) {
    error_response(
        'El correo electrónico no es válido.',
        400
    );
}

// ============================================================
// VALIDAR URLS
// ============================================================

$urlFields = [
    'link_foto' => $link_foto,
    'link_whatsapp' => $link_whatsapp,
    'link_facebook' => $link_facebook,
    'link_instagram' => $link_instagram,
    'link_linkedin' => $link_linkedin,
    'link_pagina_web' => $link_pagina_web,
    'link_dcard' => $link_dcard,
];

foreach ($urlFields as $field => $value) {
    if (
        $value !== null &&
        !filter_var($value, FILTER_VALIDATE_URL)
    ) {
        error_response(
            "El campo {$field} no contiene una URL válida.",
            400
        );
    }
}

// ============================================================
// CONEXIÓN A BASE DE DATOS
// ============================================================

$conn = get_db_connection();

// ============================================================
// VERIFICAR QUE LA EMPRESA EXISTA
// ============================================================

$stmt = $conn->prepare(
    'SELECT id_empresa
     FROM Empresa
     WHERE id_empresa = ?
     LIMIT 1'
);

if (!$stmt) {
    error_log(
        'Error preparando consulta Empresa: ' .
        $conn->error
    );

    error_response(
        'No fue posible validar la empresa.',
        500
    );
}

$stmt->bind_param(
    'i',
    $id_empresa
);

if (!$stmt->execute()) {
    error_log(
        'Error ejecutando consulta Empresa: ' .
        $stmt->error
    );

    $stmt->close();

    error_response(
        'No fue posible validar la empresa.',
        500
    );
}

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();

    error_response(
        'La empresa seleccionada no existe.',
        404
    );
}

$stmt->close();

// ============================================================
// VERIFICAR NOMBRE DE USUARIO DUPLICADO
// ============================================================

$stmt = $conn->prepare(
    'SELECT id_persona
     FROM Persona
     WHERE nombre_usuario_url = ?
     LIMIT 1'
);

if (!$stmt) {
    error_log(
        'Error preparando consulta slug: ' .
        $conn->error
    );

    error_response(
        'No fue posible validar el nombre de usuario.',
        500
    );
}

$stmt->bind_param(
    's',
    $nombre_usuario_url
);

if (!$stmt->execute()) {
    error_log(
        'Error ejecutando consulta slug: ' .
        $stmt->error
    );

    $stmt->close();

    error_response(
        'No fue posible validar el nombre de usuario.',
        500
    );
}

$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $stmt->close();

    error_response(
        'El nombre de usuario ya está registrado.',
        409
    );
}

$stmt->close();

// ============================================================
// INSERTAR PERSONA
// ============================================================

$sql = '
    INSERT INTO Persona (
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
    )
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
';

$stmt = $conn->prepare($sql);

if (!$stmt) {
    error_log(
        'Error preparando INSERT Persona: ' .
        $conn->error
    );

    error_response(
        'No fue posible preparar el registro.',
        500
    );
}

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

// ============================================================
// EJECUTAR INSERT
// ============================================================

if (!$stmt->execute()) {
    error_log(
        'Error insertando Persona: ' .
        $stmt->error
    );

    $stmt->close();

    error_response(
        'No fue posible registrar la persona.',
        500
    );
}

$id_persona = $conn->insert_id;

$stmt->close();

// ============================================================
// RESPUESTA EXITOSA
// ============================================================

json_response(
    [
        'message' => 'Persona registrada correctamente.',
        'data' => [
            'id_persona' => $id_persona,
            'nombre_usuario_url' => $nombre_usuario_url,
            'id_empresa' => $id_empresa,
        ],
    ],
    201
);