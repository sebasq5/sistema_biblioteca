<?php
/**
 * StateSwitch Component
 * Switch iOS-style para activar/desactivar estados
 * Uso: <?php echo StateSwitch('campo_id', 'Activo', true, 'cambio_auto'); ?>
 */

function StateSwitch($id, $label, $isActive = false, $onChangeFunction = null) {
    $checked = $isActive ? 'checked' : '';
    $className = $isActive ? 'active' : 'inactive';
    
    $js = '';
    if ($onChangeFunction) {
        $js = "onchange=\"$onChangeFunction(this)\"";
    }
    
    ob_start();
    ?>
    <div class="state-switch-container" id="switch-<?php echo $id; ?>">
        <div class="state-switch">
            <input 
                type="checkbox" 
                id="<?php echo $id; ?>" 
                class="state-switch-input" 
                <?php echo $checked; ?>
                <?php echo $js; ?>
            >
            <label for="<?php echo $id; ?>" class="state-switch-label">
                <span class="state-switch-circle"></span>
                <span class="state-switch-text">
                    <?php echo htmlspecialchars($label); ?>
                </span>
            </label>
        </div>
    </div>

    <style>
        .state-switch-container {
            display: inline-block;
        }

        .state-switch {
            position: relative;
            display: inline-block;
        }

        .state-switch-input {
            display: none;
        }

        .state-switch-label {
            display: flex;
            align-items: center;
            cursor: pointer;
            user-select: none;
            padding: 4px 12px;
            border-radius: 20px;
            background-color: #f0f0f0;
            transition: all 0.3s ease;
            border: 2px solid #ddd;
            gap: 8px;
        }

        .state-switch-input:checked + .state-switch-label {
            background-color: #28a745;
            border-color: #1e7e34;
            color: white;
        }

        .state-switch-input:not(:checked) + .state-switch-label {
            background-color: #e9ecef;
            border-color: #adb5bd;
            color: #666;
        }

        .state-switch-circle {
            display: inline-block;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background-color: white;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .state-switch-input:checked + .state-switch-label .state-switch-circle {
            background-color: #fff;
            transform: scale(1.1);
        }

        .state-switch-text {
            font-weight: 500;
            font-size: 0.95rem;
        }

        /* Animación de pulse en cambio */
        @keyframes pulse-success {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .state-switch-input:checked + .state-switch-label {
            animation: pulse-success 0.3s ease;
        }
    </style>
    <?php
    return ob_get_clean();
}

/**
 * Versión con valor oculto para formularios
 */
function StateSwitchHidden($id, $label, $value, $isActive = false, $onChangeFunction = null) {
    $checked = $isActive ? 'checked' : '';
    $js = '';
    if ($onChangeFunction) {
        $js = "onchange=\"$onChangeFunction(this)\"";
    }
    
    ob_start();
    ?>
    <div class="state-switch-container" id="switch-<?php echo $id; ?>">
        <input type="hidden" name="<?php echo $id; ?>" id="<?php echo $id; ?>-hidden" value="<?php echo htmlspecialchars($value); ?>">
        <div class="state-switch">
            <input 
                type="checkbox" 
                id="<?php echo $id; ?>" 
                class="state-switch-input" 
                <?php echo $checked; ?>
                <?php echo $js; ?>
            >
            <label for="<?php echo $id; ?>" class="state-switch-label">
                <span class="state-switch-circle"></span>
                <span class="state-switch-text">
                    <?php echo htmlspecialchars($label); ?>
                </span>
            </label>
        </div>
    </div>

    <style>
        .state-switch-container {
            display: inline-block;
        }

        .state-switch {
            position: relative;
            display: inline-block;
        }

        .state-switch-input {
            display: none;
        }

        .state-switch-label {
            display: flex;
            align-items: center;
            cursor: pointer;
            user-select: none;
            padding: 4px 12px;
            border-radius: 20px;
            background-color: #f0f0f0;
            transition: all 0.3s ease;
            border: 2px solid #ddd;
            gap: 8px;
        }

        .state-switch-input:checked + .state-switch-label {
            background-color: #28a745;
            border-color: #1e7e34;
            color: white;
        }

        .state-switch-input:not(:checked) + .state-switch-label {
            background-color: #e9ecef;
            border-color: #adb5bd;
            color: #666;
        }

        .state-switch-circle {
            display: inline-block;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background-color: white;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .state-switch-input:checked + .state-switch-label .state-switch-circle {
            background-color: #fff;
            transform: scale(1.1);
        }

        .state-switch-text {
            font-weight: 500;
            font-size: 0.95rem;
        }

        @keyframes pulse-success {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .state-switch-input:checked + .state-switch-label {
            animation: pulse-success 0.3s ease;
        }
    </style>
    <?php
    return ob_get_clean();
}
