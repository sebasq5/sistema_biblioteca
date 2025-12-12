<?php
/**
 * TimePickerVisual Component
 * Selector visual de hora sin escribir
 * Uso: <?php echo TimePickerVisual('hora_inicio', '14:30', 'Hora Inicio'); ?>
 */

function TimePickerVisual($fieldName, $defaultValue = '12:00', $label = null) {
    // Parse hora
    $parts = explode(':', $defaultValue);
    $horas = (int)($parts[0] ?? 12);
    $minutos = (int)($parts[1] ?? 0);
    
    $id = 'timepicker-' . uniqid();
    
    ob_start();
    ?>
    <div class="time-picker-visual" id="<?php echo $id; ?>">
        <?php if ($label): ?>
            <label class="time-picker-label"><?php echo htmlspecialchars($label); ?></label>
        <?php endif; ?>
        
        <input type="hidden" name="<?php echo $fieldName; ?>" id="<?php echo $fieldName; ?>" value="<?php echo htmlspecialchars($defaultValue); ?>">
        
        <div class="time-picker-container">
            <!-- RELOJ VISUAL -->
            <div class="time-picker-clock">
                <svg viewBox="0 0 200 200" class="clock-svg">
                    <!-- Fondo -->
                    <circle cx="100" cy="100" r="95" fill="white" stroke="#ddd" stroke-width="2"/>
                    
                    <!-- Números -->
                    <text x="100" y="25" text-anchor="middle" class="clock-number">12</text>
                    <text x="175" y="105" text-anchor="middle" class="clock-number">3</text>
                    <text x="100" y="180" text-anchor="middle" class="clock-number">6</text>
                    <text x="25" y="105" text-anchor="middle" class="clock-number">9</text>
                    
                    <!-- Marcas -->
                    <g class="clock-marks" stroke="#999" stroke-width="1">
                        <line x1="100" y1="15" x2="100" y2="25"/>
                        <line x1="100" y1="175" x2="100" y2="185"/>
                        <line x1="185" y1="100" x2="175" y2="100"/>
                        <line x1="25" y1="100" x2="15" y2="100"/>
                    </g>
                    
                    <!-- Manecilla de horas -->
                    <line class="clock-hour-hand" x1="100" y1="100" x2="100" y2="60" stroke="#0A2874" stroke-width="4" stroke-linecap="round"/>
                    
                    <!-- Manecilla de minutos -->
                    <line class="clock-minute-hand" x1="100" y1="100" x2="100" y2="40" stroke="#2C6488" stroke-width="3" stroke-linecap="round"/>
                    
                    <!-- Centro -->
                    <circle cx="100" cy="100" r="5" fill="#0A2874"/>
                </svg>
            </div>
            
            <!-- CONTROLES -->
            <div class="time-picker-controls">
                <div class="time-input-group">
                    <div class="time-spin">
                        <button type="button" class="time-btn-up hour-up">▲</button>
                        <input type="number" class="time-input hour-input" value="<?php echo str_pad($horas, 2, '0', STR_PAD_LEFT); ?>" min="0" max="23" readonly>
                        <button type="button" class="time-btn-down hour-down">▼</button>
                    </div>
                    <span class="time-separator">:</span>
                    <div class="time-spin">
                        <button type="button" class="time-btn-up minute-up">▲</button>
                        <input type="number" class="time-input minute-input" value="<?php echo str_pad($minutos, 2, '0', STR_PAD_LEFT); ?>" min="0" max="59" readonly>
                        <button type="button" class="time-btn-down minute-down">▼</button>
                    </div>
                </div>
                
                <!-- PRESETS -->
                <div class="time-presets">
                    <button type="button" class="preset-btn" data-time="06:00">🌅 6AM</button>
                    <button type="button" class="preset-btn" data-time="12:00">🌞 12PM</button>
                    <button type="button" class="preset-btn" data-time="18:00">🌆 6PM</button>
                </div>
            </div>
        </div>
    </div>

    <style>
        .time-picker-visual {
            margin: 16px 0;
        }

        .time-picker-label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            font-size: 0.95rem;
        }

        .time-picker-container {
            display: flex;
            gap: 20px;
            padding: 16px;
            background-color: #f9fafb;
            border-radius: 12px;
            border: 2px solid #e5e7eb;
        }

        .time-picker-clock {
            width: 180px;
            height: 180px;
            flex-shrink: 0;
        }

        .clock-svg {
            width: 100%;
            height: 100%;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.05));
        }

        .clock-number {
            font-size: 16px;
            font-weight: 600;
            fill: #333;
        }

        .clock-hour-hand {
            transform-origin: 100px 100px;
            transition: transform 0.3s ease;
        }

        .clock-minute-hand {
            transform-origin: 100px 100px;
            transition: transform 0.3s ease;
        }

        .time-picker-controls {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 16px;
            justify-content: center;
        }

        .time-input-group {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .time-spin {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
        }

        .time-btn-up, .time-btn-down {
            width: 40px;
            height: 28px;
            border: 1px solid #ddd;
            background-color: white;
            color: #333;
            cursor: pointer;
            border-radius: 4px;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .time-btn-up:hover, .time-btn-down:hover {
            background-color: #0A2874;
            color: white;
            border-color: #0A2874;
        }

        .time-input {
            width: 50px;
            height: 40px;
            font-size: 1.2rem;
            font-weight: 700;
            text-align: center;
            border: 2px solid #ddd;
            border-radius: 6px;
            background-color: white;
            color: #0A2874;
        }

        .time-separator {
            font-size: 2rem;
            font-weight: bold;
            color: #333;
            margin-bottom: 4px;
        }

        .time-presets {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .preset-btn {
            flex: 1;
            min-width: 80px;
            padding: 8px 12px;
            background-color: #e9ecef;
            border: 1px solid #adb5bd;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .preset-btn:hover {
            background-color: #0A2874;
            color: white;
            border-color: #0A2874;
        }

        @media (max-width: 576px) {
            .time-picker-container {
                flex-direction: column;
                gap: 12px;
            }

            .time-picker-clock {
                width: 140px;
                height: 140px;
                margin: 0 auto;
            }

            .time-presets {
                justify-content: center;
            }
        }
    </style>

    <script>
    (function() {
        const container = document.getElementById('<?php echo $id; ?>');
        const hiddenInput = document.getElementById('<?php echo $fieldName; ?>');
        const hourInput = container.querySelector('.hour-input');
        const minuteInput = container.querySelector('.minute-input');
        const hourHandEl = container.querySelector('.clock-hour-hand');
        const minuteHandEl = container.querySelector('.clock-minute-hand');
        const presetBtns = container.querySelectorAll('.preset-btn');

        function updateDisplay() {
            const h = parseInt(hourInput.value) || 0;
            const m = parseInt(minuteInput.value) || 0;
            
            // Actualizar valor oculto
            hiddenInput.value = String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0') + ':00';
            
            // Actualizar manecillas
            const hourDeg = (h % 12) * 30 + m * 0.5;
            const minuteDeg = m * 6;
            
            hourHandEl.style.transform = `rotate(${hourDeg}deg)`;
            minuteHandEl.style.transform = `rotate(${minuteDeg}deg)`;
        }

        // Botones +-
        container.querySelector('.hour-up').addEventListener('click', () => {
            hourInput.value = String((parseInt(hourInput.value) + 1) % 24).padStart(2, '0');
            updateDisplay();
        });

        container.querySelector('.hour-down').addEventListener('click', () => {
            hourInput.value = String((parseInt(hourInput.value) - 1 + 24) % 24).padStart(2, '0');
            updateDisplay();
        });

        container.querySelector('.minute-up').addEventListener('click', () => {
            minuteInput.value = String((parseInt(minuteInput.value) + 15) % 60).padStart(2, '0');
            updateDisplay();
        });

        container.querySelector('.minute-down').addEventListener('click', () => {
            minuteInput.value = String((parseInt(minuteInput.value) - 15 + 60) % 60).padStart(2, '0');
            updateDisplay();
        });

        // Presets
        presetBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const [h, m] = btn.dataset.time.split(':');
                hourInput.value = h;
                minuteInput.value = m;
                updateDisplay();
            });
        });

        // Init
        updateDisplay();
    })();
    </script>
    <?php
    return ob_get_clean();
}
