<?php
declare(strict_types=1);

// --- 1. CONFIGURACIÓN DE CABECERAS PARA API ---
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Manejo de peticiones OPTIONS (Preflight) para CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

/**
 * Función principal para manejar la ruta de persona
 */
function handle_persona_route(string $method, array $input): void {
    // Asegúrate de que esta función exista en tu archivo de conexión
    $conn = get_db_connection();
    
    $formData = $input['formData'] ?? null;
    $nombre_usuario_url = $input['nombre_usuario_url'] ?? null; 

    if ($method === 'POST' && $formData) {
        // Mapeo de campos desde el formulario
        $id_persona = $formData['id_persona'] ?? null;
        $nombre = $formData['nombre'] ?? null;
        $celular = $formData['celular'] ?? null;
        $correo = $formData['correo_electronico'] ?? null;
        $cargo = $formData['cargo'] ?? null;
        $id_empresa = $formData['id_empresa'] ?? null;
        
        // Enlaces sociales y multimedia
        $link_foto = $formData['link_foto'] ?? null;
        $link_whatsapp = $formData['link_whatsapp'] ?? null;
        $link_facebook = $formData['link_facebook'] ?? null;
        $link_instagram = $formData['link_instagram'] ?? null;
        $link_linkedin = $formData['link_linkedin'] ?? null; // 🌟 Nuevo campo añadido
        $link_pagina_web = $formData['link_pagina_web'] ?? null;

        if ($id_persona) {
            // --- ACTUALIZACIÓN (UPDATE) ---
            $stmt = $conn->prepare("
                UPDATE persona SET 
                    nombre = ?, 
                    celular = ?, 
                    correo_electronico = ?, 
                    cargo = ?, 
                    link_foto = ?, 
                    link_whatsapp = ?, 
                    link_facebook = ?, 
                    link_instagram = ?, 
                    link_linkedin = ?, 
                    link_pagina_web = ?
                WHERE nombre_usuario_url = ?
            ");

            // Se agregó una 's' adicional (ahora son 11 strings)
            $stmt->bind_param(
                'sssssssssss', 
                $nombre, $celular, $correo, $cargo, 
                $link_foto, $link_whatsapp, $link_facebook, 
                $link_instagram, $link_linkedin, $link_pagina_web, 
                $nombre_usuario_url
            );
            
            if ($stmt->execute()) {
                echo json_encode(['status' => 'success', 'message' => 'Perfil actualizado correctamente']);
            } else {
                http_response_code(500);
                echo json_encode(['status' => 'error', 'message' => 'Error al actualizar: ' . $conn->error]);
            }

        } else {
            // --- INSERCIÓN (INSERT) ---
            if (!$nombre_usuario_url) {
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'El identificador nombre_usuario_url es obligatorio']);
                return;
            }

            $stmt = $conn->prepare("
                INSERT INTO persona (
                    nombre, celular, correo_electronico, cargo, 
                    link_foto, link_whatsapp, link_facebook, 
                    link_instagram, link_linkedin, link_pagina_web, 
                    nombre_usuario_url, id_empresa, activo
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
            ");

            // Se agregó una 's' adicional (ahora son 11 strings + 1 entero = sssssssssssi)
            $stmt->bind_param(
                'sssssssssssi', 
                $nombre, $celular, $correo, $cargo, 
                $link_foto, $link_whatsapp, $link_facebook, 
                $link_instagram, $link_linkedin, $link_pagina_web, 
                $nombre_usuario_url, $id_empresa
            );

            if ($stmt->execute()) {
                http_response_code(201);
                echo json_encode([
                    'status' => 'success', 
                    'message' => 'Persona creada con éxito', 
                    'id' => $conn->insert_id
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['status' => 'error', 'message' => 'Error al crear: ' . $conn->error]);
            }
        }
    } else {
        http_response_code(405);
        echo json_encode(['status' => 'error', 'message' => 'Método no permitido o datos inválidos']);
    }
}

// --- 2. LÓGICA DE EJECUCIÓN (PRUEBA VS REAL) ---

$method = $_SERVER['REQUEST_METHOD'];
$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true);

// Si entras desde el navegador (GET) y no hay datos, cargamos los datos de prueba
if ($method === 'GET') {
    echo "<h1>Modo Prueba: Enviando datos de Elizabeth Zapata...</h1>";
    $testInput = [
        "nombre_usuario_url" => "elizabeth-zapata",
        "formData" => [
            "id_persona" => 3, // Cambia a null si quieres probar un INSERT
            "nombre" => "Elizabeth Zapata Quiceno TEST",
            "celular" => "3216921887",
            "correo_electronico" => "admin@tudcard.com",
            "cargo" => "Lider de Proyecto",
            "id_empresa" => 1,
            "link_foto" => "https://tudcard.com/img/Logo_D-Card_ok.jpg",
            "link_whatsapp" => "https://wa.me/573216921887",
            "link_facebook" => "https://www.facebook.com/profile.php?id=1000670878...",
            "link_instagram" => "https://www.instagram.com/eliza.bethzq/",
            "link_linkedin" => "https://www.linkedin.com/in/elizabeth-zapata/", // Mapeado en test
            "link_pagina_web" => "https://tudcard.com"
        ]
    ];
    handle_persona_route('POST', $testInput);
} else {
    // Si viene de Postman o React (POST)
    handle_persona_route($method, $input ?? []);
}
?>