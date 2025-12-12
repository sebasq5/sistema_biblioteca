<?php
/**
 * AforoVisualBar Component
 * Barra visual de ocupación: ■■■■■□□
 * Uso: <?php echo AforoVisualBar(5, 8); ?>  // 5 de 8
 */

function AforoVisualBar($actual, $maximo, $showNumbers = true, $colorMode = 'auto') {
    $porcentaje = ($actual / $maximo) * 100;
    
    // Determinar color según porcentaje
    if ($colorMode === 'auto') {
        if ($porcentaje <= 33) {
            $color = '#28a745'; // Verde
            $bgColor = '#d4edda';
        } elseif ($porcentaje <= 66) {
            $color = '#ffc107'; // Amarillo
            $bgColor = '#fff3cd';
        } else {
            $color = '#dc3545'; // Rojo
            $bgColor = '#f8d7da';
        }
    } else {
        $color = $colorMode;
        $bgColor = $colorMode . '20';
    }
    
    // Generar barras visuales
    $barras = '';
    for ($i = 1; $i <= $maximo; $i++) {
        $lleno = $i <= $actual ? '■' : '□';
        $barras .= $lleno;
    }
    
    ob_start();
    ?>
    <div class="aforo-visual-bar-container">
        <div class="aforo-bar" style="background-color: <?php echo $bgColor; ?>;">
            <div class="aforo-fills" style="width: <?php echo $porcentaje; ?>%; background-color: <?php echo $color; ?>;"></div>
        </div>
        <div class="aforo-info">
            <span class="aforo-blocks" title="<?php echo $actual; ?> de <?php echo $maximo; ?>">
                <?php echo htmlspecialchars($barras); ?>
            </span>
            <?php if ($showNumbers): ?>
                <span class="aforo-numbers">
                    <strong><?php echo $actual; ?></strong>/<span><?php echo $maximo; ?></span>
                </span>
            <?php endif; ?>
        </div>
    </div>

    <style>
        .aforo-visual-bar-container {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 8px 0;
        }

        .aforo-bar {
            flex: 1;
            height: 24px;
            border-radius: 12px;
            overflow: hidden;
            background-color: #f0f0f0;
            border: 1px solid #ddd;
            position: relative;
        }

        .aforo-fills {
            height: 100%;
            transition: all 0.3s ease;
            border-radius: 12px 0 0 12px;
        }

        .aforo-info {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 100px;
            font-size: 0.9rem;
        }

        .aforo-blocks {
            font-weight: 600;
            letter-spacing: 2px;
            font-size: 1rem;
        }

        .aforo-numbers {
            color: #666;
            font-size: 0.85rem;
        }

        .aforo-numbers strong {
            color: #0a2874;
            font-weight: 700;
        }

        @media (max-width: 576px) {
            .aforo-info {
                font-size: 0.75rem;
                min-width: 70px;
            }

            .aforo-blocks {
                font-size: 0.9rem;
            }
        }
    </style>
    <?php
    return ob_get_clean();
}

/**
 * Versión horizontal con labels
 */
function AforoVisualBarHorizontal($actual, $maximo, $label = null) {
    $porcentaje = ($actual / $maximo) * 100;
    
    if ($porcentaje <= 33) {
        $color = '#28a745';
        $badge = '✓ Disponible';
    } elseif ($porcentaje <= 66) {
        $color = '#ffc107';
        $badge = '⚠ Casi lleno';
    } else {
        $color = '#dc3545';
        $badge = '🔴 Lleno';
    }
    
    ob_start();
    ?>
    <div class="aforo-horizontal">
        <?php if ($label): ?>
            <div class="aforo-label"><?php echo htmlspecialchars($label); ?></div>
        <?php endif; ?>
        
        <div class="aforo-progress-wrapper">
            <div class="aforo-progress-bar">
                <div class="aforo-progress-fill" style="width: <?php echo $porcentaje; ?>%; background-color: <?php echo $color; ?>;"></div>
            </div>
            <div class="aforo-progress-text">
                <span><?php echo $actual; ?>/<?php echo $maximo; ?></span>
                <span class="aforo-badge"><?php echo $badge; ?></span>
            </div>
        </div>
    </div>

    <style>
        .aforo-horizontal {
            margin: 12px 0;
        }

        .aforo-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 6px;
        }

        .aforo-progress-wrapper {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .aforo-progress-bar {
            flex: 1;
            height: 20px;
            background-color: #e9ecef;
            border-radius: 10px;
            overflow: hidden;
        }

        .aforo-progress-fill {
            height: 100%;
            transition: width 0.3s ease;
            border-radius: 10px;
        }

        .aforo-progress-text {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.85rem;
            min-width: 120px;
        }

        .aforo-badge {
            font-weight: 600;
        }
    </style>
    <?php
    return ob_get_clean();
}
