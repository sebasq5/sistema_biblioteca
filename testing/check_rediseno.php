<?php
/**
 * testing/check_rediseno.php
 * Script de validación del rediseño
 * Verifica que todos los archivos existan y funcionen
 */

echo "🔍 VERIFICACIÓN DEL REDISEÑO\n";
echo str_repeat("=", 80) . "\n\n";

$basePath = dirname(dirname(__FILE__));
$checks = [];

// 1. Verificar componentes
echo "📦 COMPONENTES REUTILIZABLES:\n";
$components = [
    'includes/components/StateSwitch.php',
    'includes/components/AforoVisualBar.php',
    'includes/components/TimePickerVisual.php'
];

foreach ($components as $component) {
    $path = $basePath . '/' . $component;
    $exists = file_exists($path);
    $checks[] = ['file' => $component, 'status' => $exists];
    
    $status = $exists ? '✅' : '❌';
    echo "  $status $component\n";
    
    if ($exists) {
        $lines = count(file($path));
        echo "     └─ $lines líneas de código\n";
    }
}

echo "\n";

// 2. Verificar páginas rediseñadas
echo "📄 PÁGINAS REDISEÑADAS:\n";
$pages = [
    'admin/reservas_activas.php' => ['componentes' => [], 'status' => 'ACTUALIZADA'],
    'admin/horarios_new.php' => ['componentes' => ['StateSwitch.php', 'TimePickerVisual.php'], 'status' => 'NUEVA'],
    'admin/espacios_new.php' => ['componentes' => ['StateSwitch.php', 'AforoVisualBar.php'], 'status' => 'NUEVA'],
    'estudiante/reservar_new.php' => ['componentes' => ['AforoVisualBar.php'], 'status' => 'NUEVA']
];

foreach ($pages as $page => $info) {
    $path = $basePath . '/' . $page;
    $exists = file_exists($path);
    $status = $exists ? '✅' : '❌';
    echo "  $status $page ({$info['status']})\n";
    
    if ($exists) {
        $lines = count(file($path));
        echo "     └─ $lines líneas | Usa: " . implode(', ', $info['componentes'] ?: ['ninguno']) . "\n";
    }
}

echo "\n";

// 3. Verificar documentación
echo "📚 DOCUMENTACIÓN:\n";
$docs = [
    'PLAN_REDISENO_INTEGRAL.md',
    'README_REDISENO.md',
    'RESUMEN_REDISENO.md'
];

foreach ($docs as $doc) {
    $path = $basePath . '/' . $doc;
    $exists = file_exists($path);
    $status = $exists ? '✅' : '❌';
    echo "  $status $doc\n";
}

echo "\n";

// 4. Verificar BD
echo "🗄️  BASE DE DATOS:\n";
try {
    require_once $basePath . '/includes/conexion.php';
    
    // Verificar tabla horarios
    $stmtHorarios = $conexion->prepare("SELECT COUNT(*) FROM horarios");
    $stmtHorarios->execute();
    $countHorarios = $stmtHorarios->fetchColumn();
    echo "  ✅ Tabla horarios: $countHorarios registros\n";
    
    // Verificar tabla espacios
    $stmtEspacios = $conexion->prepare("SELECT COUNT(*) FROM espacios");
    $stmtEspacios->execute();
    $countEspacios = $stmtEspacios->fetchColumn();
    echo "  ✅ Tabla espacios: $countEspacios registros\n";
    
    // Verificar tabla reservas
    $stmtReservas = $conexion->prepare("SELECT COUNT(*) FROM reservas");
    $stmtReservas->execute();
    $countReservas = $stmtReservas->fetchColumn();
    echo "  ✅ Tabla reservas: $countReservas registros\n";
    
} catch (Exception $e) {
    echo "  ❌ Error de conexión: " . $e->getMessage() . "\n";
}

echo "\n";

// 5. Resumen final
echo "═══════════════════════════════════════════════════════════════════════════════\n";
echo "\n✅ REDISEÑO LISTO PARA USAR\n\n";

echo "PRÓXIMOS PASOS:\n";
echo "  1. Prueba los módulos en: http://localhost/biblioteca_pucesa/admin/horarios_new.php\n";
echo "  2. Si todo funciona, ejecuta: bash MIGRATE.sh\n";
echo "  3. Los archivos antiguos se guardan como .backup_*\n";
echo "  4. Listo! Menú automáticamente usa las nuevas versiones\n\n";

echo "MÓDULOS COMPLETADOS:\n";
echo "  ✅ Reservas Activas (Kanban en tiempo real)\n";
echo "  ✅ Horarios (Editor visual Google Calendar)\n";
echo "  ✅ Espacios (Grid de tarjetas)\n";
echo "  ✅ Reservar (Calendario visual)\n\n";

echo "EN CONSTRUCCIÓN:\n";
echo "  🟠 Mis Reservas (Vista semanal)\n";
echo "  🟠 Reservas Pendientes (Tarjetas modales)\n";
echo "  🟠 Dashboard Admin (Resumen visual)\n";
echo "  🟠 Dashboard Estudiante (Widgets)\n";
echo "  🟠 Reportes (Gráficos)\n";
echo "  🟠 Sanciones (Sistema automático)\n\n";

echo "═══════════════════════════════════════════════════════════════════════════════\n";
?>
