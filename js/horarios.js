/**
 * js/horarios.js
 * HU-05: Cargar horarios automáticamente al seleccionar fecha y sala
 * Realiza AJAX para obtener horarios disponibles sin escribir manualmente.
 */

(function (global) {
  'use strict';

  /**
   * obtenerHorariosDisponibles(sala_id, fecha)
   * GET /api/horarios.php?sala_id=X&fecha=YYYY-MM-DD
   * Retorna: { horarios: [{hora_inicio, hora_fin, disponible}, ...], error?: string }
   */
  function obtenerHorariosDisponibles(salaId, fecha) {
    return fetch(`/biblioteca_pucesa/api/horarios.php?sala_id=${encodeURIComponent(salaId)}&fecha=${encodeURIComponent(fecha)}`)
      .then(res => {
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        return res.json();
      })
      .catch(err => ({
        error: `No se pudieron cargar los horarios: ${err.message}`,
        horarios: []
      }));
  }

  /**
   * renderizarHorarios(horarios, contenerdorId, callback)
   * Renderiza botones de horarios disponibles en una grilla.
   * callback(hora_inicio) se ejecuta al seleccionar.
   */
  function renderizarHorarios(horarios, contenedorId, callback) {
    const container = document.getElementById(contenedorId);
    if (!container) return;

    if (!horarios || horarios.length === 0) {
      container.innerHTML = '<p class="text-muted">⏳ No hay horarios disponibles.</p>';
      return;
    }

    let html = '<div class="horarios-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(100px,1fr));gap:0.5rem;">';
    horarios.forEach(h => {
      const disponible = h.disponible !== false;
      const btnClass = disponible ? 'btn-success' : 'btn-secondary disabled';
      const titulo = `${h.hora_inicio} - ${h.hora_fin}`;
      html += `<button type="button" class="btn btn-sm ${btnClass}" data-hora="${h.hora_inicio}" ${!disponible ? 'disabled' : ''} title="${titulo}">⏱ ${h.hora_inicio}</button>`;
    });
    html += '</div>';
    container.innerHTML = html;

    // Agregar listeners
    container.querySelectorAll('.horarios-grid button:not(.disabled)').forEach(btn => {
      btn.addEventListener('click', () => {
        const hora = btn.getAttribute('data-hora');
        if (callback) callback(hora);
      });
    });
  }

  /**
   * setupCargaAutomaticaHorarios(selectorFecha, selectorSala, contenedorHorarios, callbackHora)
   * Carga horarios automáticamente al cambiar fecha o sala.
   * HU-05: Sin escritura manual de horas.
   */
  function setupCargaAutomaticaHorarios(selectorFecha, selectorSala, contenedorHorarios, callbackHora) {
    const fechaInput = document.querySelector(selectorFecha);
    const salaInput = document.querySelector(selectorSala);
    const container = document.getElementById(contenedorHorarios);

    if (!fechaInput || !salaInput || !container) {
      console.warn('HU-05: Selectores incompletos para carga automática de horarios.');
      return;
    }

    function cargarHorarios() {
      const fecha = fechaInput.value;
      const salaId = salaInput.value;

      if (!fecha || !salaId) {
        container.innerHTML = '<p class="text-muted">Selecciona fecha y sala.</p>';
        return;
      }

      container.innerHTML = '<p class="text-muted">⏳ Cargando horarios...</p>';

      obtenerHorariosDisponibles(salaId, fecha).then(resultado => {
        if (resultado.error) {
          container.innerHTML = `<p class="text-danger">${resultado.error}</p>`;
        } else {
          renderizarHorarios(resultado.horarios, contenedorHorarios, callbackHora);
        }
      });
    }

    fechaInput.addEventListener('change', cargarHorarios);
    salaInput.addEventListener('change', cargarHorarios);
  }

  // Exponer API pública
  global.Horarios = {
    obtenerHorariosDisponibles,
    renderizarHorarios,
    setupCargaAutomaticaHorarios
  };

})(window);
