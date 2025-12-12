#!/bin/bash
# VERIFICAR INSTALACIÓN DE REDISEÑO
# Script para validar que todos los archivos nuevos existen y tienen contenido

echo "═══════════════════════════════════════════════════════════════"
echo "  🔍 VERIFICACIÓN DE REDISEÑO - SISTEMA DE RESERVAS PUCESA"
echo "═══════════════════════════════════════════════════════════════"
echo ""

# Colores
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Directorio base
BASE="/c/laragon/www/biblioteca_pucesa"

# Verificar si estamos en directorio correcto
if [ ! -f "$BASE/index.php" ]; then
    echo -e "${RED}✗ Error: No se encontró el directorio base${NC}"
    echo "  Asegúrate de estar en: c:\\laragon\\www\\biblioteca_pucesa"
    exit 1
fi

echo -e "${GREEN}✓ Directorio base encontrado${NC}"
echo ""

# Contadores
TOTAL=0
OK=0
MISSING=0

# Función para verificar archivo
check_file() {
    local file=$1
    local desc=$2
    TOTAL=$((TOTAL + 1))
    
    if [ -f "$file" ]; then
        local lines=$(wc -l < "$file")
        echo -e "${GREEN}✓${NC} $desc (${lines} líneas)"
        OK=$((OK + 1))
    else
        echo -e "${RED}✗${NC} $desc - FALTA"
        MISSING=$((MISSING + 1))
    fi
}

echo "📚 VERIFICANDO MÓDULOS NUEVOS..."
echo "─────────────────────────────────"
echo ""

echo "Admin:"
check_file "$BASE/admin/dashboard_new.php" "Dashboard Admin"
check_file "$BASE/admin/horarios_new.php" "Horarios (Rediseño)"
check_file "$BASE/admin/espacios_new.php" "Espacios (Rediseño)"
check_file "$BASE/admin/reservas_pendientes_new.php" "Reservas Pendientes"
check_file "$BASE/admin/reportes_new.php" "Reportes"
check_file "$BASE/admin/sanciones_new.php" "Sanciones"
echo ""

echo "Estudiante:"
check_file "$BASE/estudiante/dashboard_new.php" "Dashboard Estudiante"
check_file "$BASE/estudiante/reservar_new.php" "Reservar (Rediseño)"
check_file "$BASE/estudiante/mis_reservas_new.php" "Mis Reservas"
echo ""

echo "🔧 VERIFICANDO COMPONENTES..."
echo "─────────────────────────────────"
echo ""
check_file "$BASE/includes/components/StateSwitch.php" "Componente StateSwitch"
check_file "$BASE/includes/components/AforoVisualBar.php" "Componente AforoVisualBar"
check_file "$BASE/includes/components/TimePickerVisual.php" "Componente TimePickerVisual"
echo ""

echo "📖 VERIFICANDO DOCUMENTACIÓN..."
echo "─────────────────────────────────"
echo ""
check_file "$BASE/INICIO_RAPIDO.txt" "Guía Rápida"
check_file "$BASE/RESUMEN_REDISENO.md" "Resumen Ejecutivo"
check_file "$BASE/README_REDISENO.md" "README Técnico"
check_file "$BASE/PLAN_REDISENO_INTEGRAL.md" "Plan Integral"
check_file "$BASE/ANTES_DESPUES.md" "Comparativa Antes/Después"
check_file "$BASE/SUMMARY.txt" "Summary Técnico"
check_file "$BASE/INDICE.md" "Índice de Documentación"
echo ""

echo "🧪 VERIFICANDO HERRAMIENTAS..."
echo "─────────────────────────────────"
echo ""
check_file "$BASE/testing/check_rediseno.php" "Script Verificación"
check_file "$BASE/TEST_RUTAS.html" "Archivo Pruebas HTML"
check_file "$BASE/MIGRATE.sh" "Script Migración"
echo ""

echo "═══════════════════════════════════════════════════════════════"
echo "  📊 RESUMEN"
echo "═══════════════════════════════════════════════════════════════"
echo ""
echo -e "Total archivos esperados: ${BLUE}$TOTAL${NC}"
echo -e "Encontrados: ${GREEN}$OK${NC}"
if [ $MISSING -gt 0 ]; then
    echo -e "Faltantes: ${RED}$MISSING${NC}"
else
    echo -e "Faltantes: ${GREEN}0${NC}"
fi
echo ""

# Resumen final
if [ $MISSING -eq 0 ]; then
    echo -e "${GREEN}✓ ¡INSTALACIÓN COMPLETA!${NC}"
    echo ""
    echo "Próximos pasos:"
    echo "1. Abre: http://localhost/biblioteca_pucesa/TEST_RUTAS.html"
    echo "2. Prueba los módulos nuevos"
    echo "3. Ejecuta: /testing/check_rediseno.php"
    echo "4. Si todo está bien, ejecuta MIGRATE.sh para producción"
else
    echo -e "${RED}✗ FALTAN ARCHIVOS${NC}"
    echo "Por favor, verifica que todos los archivos fueron creados correctamente."
fi

echo ""
echo "═══════════════════════════════════════════════════════════════"
