<?php
declare(strict_types=1);

function generar_vcf(string $slug_unificado): void {
    $partes = explode('-', $slug_unificado, 2);
    
    if (count($partes) !== 2) {
        error_response('Slug inválido. Formato esperado: empresa-persona', 400);
    }
    
    list($slug_empresa, $slug_persona) = $partes;
    $conn = get_db_connection();
    
    // Consultar Empresa
    $stmt1 = $conn->prepare("
        SELECT
            razon_social,
            direccion,
            telefono,
            correo_electronico,
            link_ubicacion_maps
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
    $stmt2 = $conn->prepare("
        SELECT 
            nombre,
            cargo,
            celular,
            correo_electronico
        FROM Persona
        WHERE nombre_usuario_url = ?
    ");
    $stmt2->bind_param('s', $slug_persona);
    $stmt2->execute();
    $persona = $stmt2->get_result()->fetch_assoc();
    
    if (!$persona) {
        error_response('Persona no encontrada', 404);
    }
    
    // Construir vCard
    $nombre = htmlspecialchars(trim($persona['nombre'] ?? ''), ENT_QUOTES);
    $cargo = htmlspecialchars(trim($persona['cargo'] ?? ''), ENT_QUOTES);
    $celular = preg_replace('/\D/', '', $persona['celular'] ?? '');
    $email = htmlspecialchars(trim($persona['correo_electronico'] ?? ''), ENT_QUOTES);
    $org = htmlspecialchars(trim($empresa['razon_social'] ?? ''), ENT_QUOTES);
    $direccion = htmlspecialchars(trim($empresa['direccion'] ?? ''), ENT_QUOTES);
    
    $vcf = [
        "BEGIN:VCARD",
        "VERSION:3.0",
        "N:;{$nombre};;;",
        "FN:{$nombre}",
        "ORG:{$org}",
        "TITLE:{$cargo}",
        "TEL;TYPE=CELL:{$celular}",
        "EMAIL;TYPE=WORK:{$email}",
        "ADR;TYPE=WORK:;;{$direccion}",
        "END:VCARD"
    ];
    
    $vcf_content = implode("\r\n", $vcf);
    
    // Enviar como archivo .vcf
    header('Content-Type: text/vcard; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . str_replace(' ', '_', $nombre) . '.vcf"');
    header('Content-Length: ' . strlen($vcf_content));
    
    echo $vcf_content;
    exit(0);
}
?>
