/* js/validaciones.js
 * Funciones de validación reutilizables para formularios del SRB.
 * Se expone un objeto global window.Validaciones con helpers.
 */
(function(global){
  'use strict';

  /**
   * validarEmailInstitucional(correo)
   * Retorna true si el correo cumple el dominio institucional @pucesa.edu.ec
   */
  function validarEmailInstitucional(correo){
    if(typeof correo !== 'string') return false;
    const email = correo.trim();
    const regex = /^[A-Za-z0-9._%+-]+@pucesa\.edu\.ec$/i; // i -> case-insensitive
    return regex.test(email);
  }

  /**
   * validarCamposObligatorios(form)
   * Recorre los elementos con atributo required y verifica que tengan valor.
   * Retorna un array de nombres de campo vacíos (si vacío => todo OK).
   * Acepta: HTMLFormElement
   */
  function validarCamposObligatorios(form){
    const vacios = [];
    if(!form || !form.querySelectorAll) return ['Formulario inválido'];
    const requiredElements = form.querySelectorAll('[required]');
    requiredElements.forEach(el => {
      // Ignorar elementos deshabilitados
      if(el.disabled) return;
      let valor = '';
      if(el.tagName === 'SELECT') {
        valor = el.value.trim();
      } else if(el.type === 'checkbox' || el.type === 'radio') {
        // Para grupos de radio se evalúa por name
        if(el.type === 'radio') {
          const grupo = form.querySelectorAll(`input[type=radio][name='${el.name}']`);
          const algunoMarcado = Array.from(grupo).some(r => r.checked);
          if(!algunoMarcado) vacios.push(el.name || el.id || '(radio-sin-nombre)');
          return; // continuar siguiente elemento
        } else {
          if(!el.checked) vacios.push(el.name || el.id || '(checkbox)');
          return;
        }
      } else {
        valor = (el.value || '').trim();
      }
      if(!valor) vacios.push(el.name || el.id || '(sin-nombre)');
    });
    return vacios;
  }

  /**
   * validarHoraRango(horaInicio, horaFin)
   * Acepta cadenas en formato HH:MM o HH:MM:SS.
   * Valida que ambas estén entre 06:00 y 20:00 y que horaFin > horaInicio.
   * Retorna un objeto { valido: boolean, errores: string[] }.
   */
  function validarHoraRango(horaInicio, horaFin){
    const errores = [];
    const parseHora = (h) => {
      if(typeof h !== 'string') return null;
      const trimmed = h.trim();
      const match = trimmed.match(/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/); // Permitir HH:MM o HH:MM:SS
      if(!match) return null;
      const hh = parseInt(match[1],10);
      const mm = parseInt(match[2],10);
      return hh*60 + mm; // minutos desde medianoche
    };
    const iniMin = parseHora(horaInicio);
    const finMin = parseHora(horaFin);
    if(iniMin === null) errores.push('Hora inicio inválida');
    if(finMin === null) errores.push('Hora fin inválida');
    // Rango permitido 06:00 a 20:00 inclusive (hora inicio) y fin <= 20:00
    const apertura = 6*60; // 360
    const cierre   = 20*60; // 1200
    if(errores.length === 0){
      if(iniMin < apertura || iniMin > cierre) errores.push('Hora inicio fuera del rango 06:00-20:00');
      if(finMin < apertura || finMin > cierre) errores.push('Hora fin fuera del rango 06:00-20:00');
      if(finMin <= iniMin) errores.push('La hora fin debe ser mayor que la hora inicio');
    }
    return { valido: errores.length === 0, errores };
  }

  /**
   * validarDuracionPermitida(duracionMin)
   * Solo acepta 30, 60 o 120 minutos. Retorna boolean.
   */
  function validarDuracionPermitida(duracionMin){
    const permitidas = [30,60,120];
    const valor = typeof duracionMin === 'string' ? parseInt(duracionMin,10) : duracionMin;
    return permitidas.includes(valor);
  }

  // Exponer API pública
  global.Validaciones = {
    validarEmailInstitucional,
    validarCamposObligatorios,
    validarHoraRango,
    validarDuracionPermitida
  };

})(window);

/* ------------------------------------------------------------
 * Ejemplo de uso en un formulario de reserva (HTML aproximado):
 * <form id="formReserva">
 *   <input type="email" name="email" required>
 *   <input type="time" name="hora_inicio" required>
 *   <input type="time" name="hora_fin" required>
 *   <select name="duracion" required>
 *     <option value="">Seleccione...</option>
 *     <option value="30">30</option>
 *     <option value="60">60</option>
 *     <option value="120">120</option>
 *   </select>
 *   <button type="submit">Reservar</button>
 * </form>
 * ------------------------------------------------------------
 * JS:
 * document.getElementById('formReserva').addEventListener('submit', function(e){
 *   const form = this;
 *   const errores = [];
 *   // 1. Campos obligatorios
 *   const faltantes = Validaciones.validarCamposObligatorios(form);
 *   if(faltantes.length){
 *     errores.push('Campos requeridos vacíos: ' + faltantes.join(', '));
 *   }
 *   // 2. Email institucional
 *   const email = form.email.value.trim();
 *   if(email && !Validaciones.validarEmailInstitucional(email)){
 *     errores.push('El correo debe terminar en @pucesa.edu.ec');
 *   }
 *   // 3. Rango horario
 *   const horaIni = form.hora_inicio.value;
 *   const horaFin = form.hora_fin.value;
 *   const rango = Validaciones.validarHoraRango(horaIni, horaFin);
 *   if(!rango.valido){
 *     errores.push(...rango.errores);
 *   }
 *   // 4. Duración permitida
 *   const duracion = form.duracion.value;
 *   if(duracion && !Validaciones.validarDuracionPermitida(duracion)){
 *     errores.push('Duración inválida (solo 30, 60, 120).');
 *   }
 *   if(errores.length){
 *     e.preventDefault();
 *     alert(errores.join('\n'));
 *   }
 * });
 */
