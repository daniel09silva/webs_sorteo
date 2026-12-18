(() => {
    'use strict';

    const API = 'api.php';
    const CLAVE_VISTOS = 'amigoSecreto.vistos';
    const PAPELES = ['var(--rojo)', 'var(--oro)', 'var(--blanco)', 'var(--verde)'];
    const ESTRELLA = '<svg class="talon-estrella" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1.5l3 6.3 6.9 1-5 4.8 1.2 6.9L12 17.2l-6.1 3.3 1.2-6.9-5-4.8 6.9-1z"/></svg>';
    const ACEBO = document.querySelector('.seccion-rollo .acebo')?.outerHTML || '';
    const GIROS = [-1.4, 0.9, -0.6, 1.3, -1, 0.5];
    const reducirMovimiento = matchMedia('(prefers-reduced-motion: reduce)').matches;

    const $rollo = document.getElementById('rollo');
    const $contador = document.getElementById('contador');
    const $ventana = document.getElementById('ventana');
    const $premio = document.getElementById('premio');
    const $premioNum = document.getElementById('premio-num');
    const $premioNombre = document.getElementById('premio-nombre');
    const $lienzo = document.getElementById('lienzo');
    const $ayuda = document.getElementById('ayuda');
    const $listo = document.getElementById('listo');

    let sorteoId = null;
    let participantes = [];
    let actual = null;          // participante elegido
    let limpiarRaspado = null;

    /* ---------- Boletos abiertos en este teléfono (solo para el sello) ---------- */

    const leerVistos = () => {
        try { return JSON.parse(localStorage.getItem(CLAVE_VISTOS)) || {}; }
        catch { return {}; }
    };
    const loVi = (nombre) => Boolean(leerVistos()[`${sorteoId}:${nombre}`]);
    const marcarVisto = (nombre) => {
        const vistos = leerVistos();
        vistos[`${sorteoId}:${nombre}`] = true;
        try { localStorage.setItem(CLAVE_VISTOS, JSON.stringify(vistos)); } catch { /* sin almacenamiento */ }
    };

    /* ---------- Carga y pintado de boletos ---------- */

    async function cargar() {
        try {
            const r = await fetch(`${API}?accion=estado`, { cache: 'no-store' });
            const datos = await r.json();
            if (!r.ok) throw new Error(datos.mensaje || 'Error del servidor');
            sorteoId = datos.id;
            participantes = datos.participantes;
            pintar();
        } catch (err) {
            $rollo.innerHTML = '';
            const li = document.createElement('li');
            li.className = 'aviso';
            li.innerHTML = '<p>No se pudieron cargar los boletos. Abre la página desde el servidor (Laragon) y vuelve a intentarlo.</p>';
            const btn = document.createElement('button');
            btn.className = 'btn btn-secundario';
            btn.type = 'button';
            btn.textContent = 'Volver a intentar';
            btn.addEventListener('click', cargar);
            li.append(btn);
            $rollo.append(li);
            console.error(err);
        }
    }

    function pintar() {
        $rollo.innerHTML = '';
        const abiertos = participantes.filter((p) => p.abierto).length;
        $contador.textContent = `${abiertos} de ${participantes.length}`;

        participantes.forEach((p, i) => {
            const mio = p.abierto && loVi(p.nombre);
            const li = document.createElement('li');
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'boleto' + (p.abierto ? ' abierto' : '') + (mio ? ' mio' : '');
            btn.style.setProperty('--stock', PAPELES[i % PAPELES.length]);
            btn.style.setProperty('--giro', `${GIROS[i % GIROS.length]}deg`);

            const numero = String(p.numero).padStart(4, '0');
            const pie = mio ? 'Ya viste a tu amigo secreto'
                : p.abierto ? 'Este boleto ya se abrió'
                : 'Toca para abrir tu boleto';
            const sello = mio ? 'Abierto aquí' : 'Ya sorteado';

            btn.innerHTML = `
                <span class="talon" aria-hidden="true">
                    <span class="talon-num">Nº ${numero}</span>
                    ${ESTRELLA}
                </span>
                <span class="cuerpo">
                    ${ACEBO}
                    <span class="cuerpo-de">Boleto de</span>
                    <span class="cuerpo-nombre"></span>
                    <span class="cuerpo-pie">${pie}</span>
                </span>
                <span class="sello" aria-hidden="true">${sello}</span>`;
            btn.querySelector('.cuerpo-nombre').textContent = p.nombre;
            btn.setAttribute('aria-label', `Boleto de ${p.nombre}. ${pie}.`);
            btn.addEventListener('click', () => elegir(p, i));

            li.append(btn);
            $rollo.append(li);
        });
    }

    /* ---------- Ventana ---------- */

    function mostrarPaso(nombre) {
        $ventana.querySelectorAll('.paso').forEach((paso) => {
            paso.hidden = paso.dataset.paso !== nombre;
        });
    }

    function ponerNombre(nombre) {
        $ventana.querySelectorAll('[data-nombre]').forEach((el) => { el.textContent = nombre; });
    }

    function elegir(p, indice) {
        actual = { ...p, indice };
        ponerNombre(p.nombre);
        $premio.style.setProperty('--stock', PAPELES[indice % PAPELES.length]);

        if (p.abierto) {
            mostrarYaAbierto(p.nombre);
        } else {
            mostrarPaso('confirmar');
        }
        if (!$ventana.open) $ventana.showModal();
    }

    function mostrarYaAbierto(nombre) {
        if (loVi(nombre)) {
            mostrarError(
                'Ya abriste tu boleto',
                'Cada boleto se puede abrir una sola vez, así que ya no se puede volver a ver. Si olvidaste el nombre, habla con quien organiza el sorteo.'
            );
        } else {
            mostrarError(
                'Este boleto ya está abierto',
                `El boleto de ${nombre} ya se abrió y no se puede volver a abrir. Si eres ${nombre} y no fuiste tú, avísale a quien organiza el sorteo.`
            );
        }
    }

    function mostrarError(titulo, texto) {
        document.getElementById('error-titulo').textContent = titulo;
        document.getElementById('error-texto').textContent = texto;
        mostrarPaso('error');
    }

    async function abrir() {
        const cuerpo = new FormData();
        cuerpo.append('accion', 'abrir');
        cuerpo.append('nombre', actual.nombre);

        let datos;
        try {
            const r = await fetch(API, { method: 'POST', body: cuerpo });
            datos = await r.json();
            if (!r.ok) {
                if (datos.error === 'ya_abierto') mostrarYaAbierto(actual.nombre);
                else mostrarError('No se pudo abrir el boleto', datos.mensaje);
                if (!$ventana.open) $ventana.showModal();
                cargar();
                return;
            }
        } catch {
            mostrarError('No se pudo abrir el boleto', 'Revisa la conexión con el servidor y vuelve a intentarlo.');
            if (!$ventana.open) $ventana.showModal();
            return;
        }

        marcarVisto(actual.nombre);
        $premioNum.textContent = `Nº ${String(datos.numero).padStart(4, '0')}`;
        $premioNombre.textContent = datos.para;
        $premioNombre.setAttribute('aria-hidden', 'true');
        $listo.hidden = true;
        $ayuda.hidden = false;
        $ventana.querySelector('[data-accion="revelar"]').hidden = false;
        $lienzo.parentElement.classList.remove('revelado');

        mostrarPaso('raspar');
        if (!$ventana.open) $ventana.showModal();
        requestAnimationFrame(() => { limpiarRaspado = prepararRaspado($lienzo, revelar); });
    }

    function revelar() {
        const raspadito = $lienzo.parentElement;
        if (raspadito.classList.contains('revelado')) return;
        raspadito.classList.add('revelado');
        $premioNombre.removeAttribute('aria-hidden');
        $ayuda.hidden = true;
        $ventana.querySelector('[data-accion="revelar"]').hidden = true;
        $listo.hidden = false;
        $listo.focus();
        lanzarPapelitos();
    }

    function cerrar() {
        if (limpiarRaspado) { limpiarRaspado(); limpiarRaspado = null; }
        $premioNombre.textContent = '';
        $ventana.close();
    }

    $ventana.addEventListener('click', (ev) => {
        const accion = ev.target.closest('[data-accion]')?.dataset.accion;
        if (accion === 'abrir') abrir();
        if (accion === 'revelar') revelar();
        if (accion === 'cerrar') cerrar();
    });

    // Mientras se ve el boleto, la ventana solo se cierra con "Listo"
    // (evita perderlo con la tecla Esc o el botón atrás del teléfono).
    $ventana.addEventListener('cancel', (ev) => {
        const raspando = !$ventana.querySelector('[data-paso="raspar"]').hidden;
        if (raspando) ev.preventDefault();
    });

    $ventana.addEventListener('close', () => {
        if (limpiarRaspado) { limpiarRaspado(); limpiarRaspado = null; }
        $premioNombre.textContent = '';
        cargar();
    });

    /* ---------- Raspadito ---------- */

    function prepararRaspado(canvas, alTerminar) {
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        const caja = canvas.getBoundingClientRect();
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        const w = caja.width;
        const h = caja.height;
        canvas.width = Math.round(w * dpr);
        canvas.height = Math.round(h * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        ctx.globalCompositeOperation = 'source-over';

        // Lámina dorada
        const brillo = ctx.createLinearGradient(0, 0, w, h);
        brillo.addColorStop(0, '#B07F25');
        brillo.addColorStop(0.35, '#E8C25E');
        brillo.addColorStop(0.5, '#FBE7A1');
        brillo.addColorStop(0.65, '#E3B94E');
        brillo.addColorStop(1, '#A4741E');
        ctx.fillStyle = brillo;
        ctx.fillRect(0, 0, w, h);

        for (let i = 0; i < (w * h) / 18; i++) {
            ctx.fillStyle = Math.random() > 0.5 ? 'rgba(255,255,255,0.22)' : 'rgba(110,70,10,0.18)';
            ctx.fillRect(Math.random() * w, Math.random() * h, 1, 1);
        }

        // Estrellas y copos grabados
        ctx.fillStyle = 'rgba(120,80,15,0.28)';
        ctx.strokeStyle = 'rgba(120,80,15,0.32)';
        ctx.lineWidth = 1.2;
        let fila = 0;
        for (let y = 16; y < h; y += 30, fila++) {
            let col = 0;
            for (let x = fila % 2 ? 12 : 27; x < w; x += 30, col++) {
                if ((fila + col) % 2) estrella(ctx, x, y, 3.6);
                else copo(ctx, x, y, 4.5);
            }
        }

        ctx.fillStyle = 'rgba(255,248,225,0.75)';
        ctx.beginPath();
        ctx.roundRect(w / 2 - 98, h / 2 - 17, 196, 34, 17);
        ctx.fill();
        ctx.fillStyle = 'rgba(80,50,6,0.9)';
        ctx.font = '600 16px "Instrument Sans", system-ui, sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText('Raspa para descubrir', w / 2, h / 2 + 1);

        ctx.globalCompositeOperation = 'destination-out';
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.lineWidth = Math.max(34, h * 0.32);

        let raspando = false;
        let ultimo = null;
        let trazos = 0;
        let terminado = false;

        const punto = (ev) => {
            const r = canvas.getBoundingClientRect();
            return { x: ev.clientX - r.left, y: ev.clientY - r.top };
        };

        const medir = () => {
            const { data } = ctx.getImageData(0, 0, canvas.width, canvas.height);
            let vacios = 0;
            let total = 0;
            for (let i = 3; i < data.length; i += 4 * 24) {
                total++;
                if (data[i] < 40) vacios++;
            }
            return vacios / total;
        };

        const bajar = (ev) => {
            if (terminado) return;
            raspando = true;
            ultimo = punto(ev);
            canvas.setPointerCapture(ev.pointerId);
            ctx.beginPath();
            ctx.arc(ultimo.x, ultimo.y, ctx.lineWidth / 2, 0, Math.PI * 2);
            ctx.fill();
        };

        const mover = (ev) => {
            if (!raspando || terminado) return;
            const p = punto(ev);
            ctx.beginPath();
            ctx.moveTo(ultimo.x, ultimo.y);
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
            ultimo = p;
            if (++trazos % 10 === 0 && medir() > 0.6) {
                terminado = true;
                alTerminar();
            }
        };

        const subir = () => {
            raspando = false;
            if (!terminado && medir() > 0.6) {
                terminado = true;
                alTerminar();
            }
        };

        canvas.addEventListener('pointerdown', bajar);
        canvas.addEventListener('pointermove', mover);
        canvas.addEventListener('pointerup', subir);
        canvas.addEventListener('pointercancel', subir);

        return () => {
            canvas.removeEventListener('pointerdown', bajar);
            canvas.removeEventListener('pointermove', mover);
            canvas.removeEventListener('pointerup', subir);
            canvas.removeEventListener('pointercancel', subir);
        };
    }

    function estrella(ctx, cx, cy, r) {
        ctx.beginPath();
        for (let i = 0; i < 8; i++) {
            const radio = i % 2 === 0 ? r : r * 0.35;
            const ang = (Math.PI / 4) * i - Math.PI / 2;
            ctx.lineTo(cx + Math.cos(ang) * radio, cy + Math.sin(ang) * radio);
        }
        ctx.closePath();
        ctx.fill();
    }

    function copo(ctx, cx, cy, r) {
        ctx.beginPath();
        for (let i = 0; i < 3; i++) {
            const ang = (Math.PI / 3) * i;
            ctx.moveTo(cx - Math.cos(ang) * r, cy - Math.sin(ang) * r);
            ctx.lineTo(cx + Math.cos(ang) * r, cy + Math.sin(ang) * r);
        }
        ctx.stroke();
    }

    /* ---------- Nieve de fondo ---------- */

    function nevar() {
        const canvas = document.getElementById('nieve');
        if (!canvas || reducirMovimiento) return;
        const ctx = canvas.getContext('2d');
        let copos = [];
        let w = 0;
        let h = 0;

        const ajustar = () => {
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            w = window.innerWidth;
            h = window.innerHeight;
            canvas.width = Math.round(w * dpr);
            canvas.height = Math.round(h * dpr);
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            const cantidad = Math.round(Math.min(90, (w * h) / 14000));
            copos = Array.from({ length: cantidad }, () => ({
                x: Math.random() * w,
                y: Math.random() * h,
                r: 0.8 + Math.random() * 2.2,
                v: 0.25 + Math.random() * 0.7,
                fase: Math.random() * Math.PI * 2,
                a: 0.35 + Math.random() * 0.5,
            }));
        };

        let activo = false;
        const cuadro = () => {
            if (document.hidden) { activo = false; return; }
            activo = true;
            ctx.clearRect(0, 0, w, h);
            for (const c of copos) {
                c.y += c.v;
                c.fase += 0.01;
                c.x += Math.sin(c.fase) * 0.35;
                if (c.y > h + 5) { c.y = -5; c.x = Math.random() * w; }
                ctx.globalAlpha = c.a;
                ctx.fillStyle = '#FFFFFF';
                ctx.beginPath();
                ctx.arc(c.x, c.y, c.r, 0, Math.PI * 2);
                ctx.fill();
            }
            ctx.globalAlpha = 1;
            requestAnimationFrame(cuadro);
        };

        ajustar();
        window.addEventListener('resize', ajustar);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && !activo) requestAnimationFrame(cuadro);
        });
        requestAnimationFrame(cuadro);
    }

    /* ---------- Papelitos ---------- */

    function lanzarPapelitos() {
        if (reducirMovimiento) return;
        const caja = $premio.getBoundingClientRect();
        const ox = caja.left + caja.width / 2;
        const oy = caja.top + caja.height * 0.45;

        for (let i = 0; i < 46; i++) {
            const papel = document.createElement('span');
            papel.className = 'papelito';
            papel.style.background = PAPELES[i % PAPELES.length];
            $ventana.append(papel);

            const ang = Math.random() * Math.PI * 2;
            const fuerza = 120 + Math.random() * 200;
            const dx = Math.cos(ang) * fuerza;
            const dy = Math.sin(ang) * fuerza - 120;
            const giro = (Math.random() - 0.5) * 900;

            papel.animate([
                { transform: `translate(${ox}px, ${oy}px) rotate(0deg)`, opacity: 1 },
                { transform: `translate(${ox + dx}px, ${oy + dy}px) rotate(${giro / 2}deg)`, opacity: 1, offset: 0.55 },
                { transform: `translate(${ox + dx * 1.2}px, ${oy + dy + 260}px) rotate(${giro}deg)`, opacity: 0 },
            ], {
                duration: 1300 + Math.random() * 600,
                easing: 'cubic-bezier(0.15, 0.7, 0.35, 1)',
            }).onfinish = () => papel.remove();
        }
    }

    /* ---------- Organizador ---------- */

    // Solo existe en la página cuando se abre desde la computadora del organizador.
    const $organizador = document.getElementById('organizador');
    if ($organizador) {
        $organizador.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const $msj = document.getElementById('organizador-msj');
            if (!confirm('Se va a hacer un sorteo nuevo: todos los boletos quedan cerrados y las parejas cambian. ¿Continuar?')) return;
            const cuerpo = new FormData();
            cuerpo.append('accion', 'reiniciar');
            try {
                const r = await fetch(API, { method: 'POST', body: cuerpo });
                const datos = await r.json();
                if (!r.ok) { $msj.textContent = datos.mensaje; return; }
                localStorage.removeItem(CLAVE_VISTOS);
                $msj.textContent = 'Sorteo nuevo listo. Todos los boletos están cerrados.';
                cargar();
            } catch {
                $msj.textContent = 'No se pudo conectar con el servidor.';
            }
        });
    }

    /* ---------- Música de fondo ---------- */

    function musica() {
        const audio = document.getElementById('musica');
        const boton = document.getElementById('boton-musica');
        if (!audio || !boton) return;

        const CLAVE = 'amigoSecreto.musica';
        const apagadaPorUsuario = () => localStorage.getItem(CLAVE) === 'apagada';
        audio.volume = 0.45;

        const mostrar = (sonando) => {
            boton.setAttribute('aria-pressed', String(sonando));
            boton.querySelector('.musica-texto').textContent = sonando ? 'Música' : 'Música apagada';
        };

        const tocar = () => audio.play().then(() => mostrar(true)).catch(() => mostrar(false));

        boton.addEventListener('click', (ev) => {
            ev.stopPropagation();
            if (audio.paused) {
                localStorage.removeItem(CLAVE);
                tocar();
            } else {
                audio.pause();
                localStorage.setItem(CLAVE, 'apagada');
                mostrar(false);
            }
        });

        // Los celulares solo dejan sonar música después del primer toque.
        const primerToque = (ev) => {
            if (boton.contains(ev.target)) return;
            if (!apagadaPorUsuario() && audio.paused) tocar();
            window.removeEventListener('pointerdown', primerToque, true);
            window.removeEventListener('keydown', primerToque, true);
        };
        window.addEventListener('pointerdown', primerToque, true);
        window.addEventListener('keydown', primerToque, true);

        audio.addEventListener('error', () => { boton.hidden = true; });
        mostrar(false);
        if (!apagadaPorUsuario()) tocar(); // en computadora a veces se permite sin tocar
    }

    musica();
    nevar();
    cargar();
})();
