/* Mi Ruta Pe — utilidades compartidas del MVP */
(function () {
  const csrf = () => document.querySelector('meta[name="csrf-token"]').content;

  const MRP = {
    COLORES_NIVEL: ['', '#16A34A', '#65A30D', '#D97706', '#EA580C', '#DC2626'],

    async json(url, opciones = {}) {
      const r = await fetch(url, {
        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() },
        credentials: 'same-origin',
        ...opciones,
        body: opciones.body ? JSON.stringify(opciones.body) : undefined,
      });
      let datos = {};
      try { datos = await r.json(); } catch (e) { /* sin cuerpo */ }
      if (!r.ok) throw Object.assign(new Error(datos.mensaje || datos.message || 'Error'), { datos, estado: r.status });
      return datos;
    },

    mapa(id, centro = [-12.09, -77.034], zoom = 14) {
      const mapa = L.map(id, { zoomControl: false, attributionControl: true }).setView(centro, zoom);
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
      }).addTo(mapa);
      return mapa;
    },

    dibujarRuta(mapa, recorrido, color = '#F59E0B') {
      L.polyline(recorrido, { color: '#0B1220', weight: 9, opacity: .18 }).addTo(mapa);
      return L.polyline(recorrido, { color, weight: 6, opacity: .95 }).addTo(mapa);
    },

    iconoBus(placa, clase = '') {
      return L.divIcon({
        className: '', iconSize: [34, 34], iconAnchor: [17, 17],
        html: `<div class="bus-marcador ${clase}">${placa ? `<span class="bus-placa">${placa}</span>` : ''}
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><rect x="4" y="3.5" width="16" height="14" rx="3"/><path d="M4 10.5h16M8 21v-3.5M16 21v-3.5"/></svg></div>`,
      });
    },

    iconoParadero(clase = '', cuenta = 0) {
      return L.divIcon({
        className: '', iconSize: [14, 14], iconAnchor: [7, 7],
        html: `<div class="paradero-marcador ${clase}" style="position:relative">${cuenta ? `<span class="cuenta-espera">${cuenta}</span>` : ''}</div>`,
      });
    },

    barras(nivel) {
      const color = this.COLORES_NIVEL[nivel] || '#94A3B8';
      let html = `<span class="barras-ocup" style="color:${color}">`;
      for (let i = 1; i <= 5; i++) html += `<i class="${i <= nivel ? 'on' : ''}"></i>`;
      return html + '</span>';
    },

    km(metros) {
      if (metros == null) return '—';
      return metros < 1000 ? `${Math.round(metros / 10) * 10} m` : `${(metros / 1000).toFixed(1)} km`;
    },

    /** Mueve un marcador suavemente hasta su nueva posición. */
    mover(marcador, destino, ms = 1200) {
      const inicio = marcador.getLatLng();
      const t0 = performance.now();
      const paso = (t) => {
        const k = Math.min(1, (t - t0) / ms);
        marcador.setLatLng([inicio.lat + (destino[0] - inicio.lat) * k, inicio.lng + (destino[1] - inicio.lng) * k]);
        if (k < 1) requestAnimationFrame(paso);
      };
      requestAnimationFrame(paso);
    },

    repetir(fn, ms) {
      fn();
      return setInterval(() => { if (!document.hidden) fn(); }, ms);
    },
  };
  window.MRP = MRP;

  /* ---- Pasajero: aviso de pasaje pagado y pregunta de ocupación ---- */
  document.addEventListener('DOMContentLoaded', () => {
    const raiz = document.querySelector('.movil[data-rol="pasajero"]');
    if (!raiz) return;
    const modal = document.getElementById('modal-ocupacion');
    let viajeActual = null;

    const omitidos = () => JSON.parse(sessionStorage.getItem('mrp-omitidos') || '[]');

    async function revisar() {
      try {
        const e = await MRP.json(raiz.dataset.estadoUrl);
        document.querySelectorAll('[data-saldo]').forEach((el) => { el.textContent = e.saldo; });
        const p = e.pendiente;
        if (p && !omitidos().includes(p.viaje_id) && modal.classList.contains('oculto')) {
          viajeActual = p.viaje_id;
          modal.querySelector('[data-ruta]').textContent = p.ruta;
          modal.querySelector('[data-placa]').textContent = p.placa;
          modal.querySelector('[data-monto]').textContent = p.monto;
          modal.querySelector('[data-hora]').textContent = p.hora;
          modal.classList.remove('oculto');
        }
      } catch (err) { /* sin conexión: se reintenta */ }
    }

    modal.querySelectorAll('[data-nivel]').forEach((b) => b.addEventListener('click', async () => {
      try {
        const r = await MRP.json(raiz.dataset.ocupacionUrl, { method: 'POST', body: { viaje_id: viajeActual, nivel: +b.dataset.nivel } });
        modal.querySelector('.modal').innerHTML = `<div style="text-align:center;padding:10px 0 4px">
          <div class="check-grande" style="margin:0 auto 12px"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg></div>
          <h3 style="font-size:19px;font-weight:800">¡Gracias por avisar!</h3>
          <p class="muted small" style="margin-top:4px">Reportaste: <b>${r.etiqueta}</b>. Los demás pasajeros ya lo ven en el mapa.</p></div>`;
        setTimeout(() => location.reload(), 1600);
      } catch (err) { alert(err.message); }
    }));
    modal.querySelector('[data-omitir]').addEventListener('click', () => {
      sessionStorage.setItem('mrp-omitidos', JSON.stringify([...omitidos(), viajeActual]));
      modal.classList.add('oculto');
    });

    MRP.repetir(revisar, 4000);
  });
})();
