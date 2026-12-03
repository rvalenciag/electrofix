document.querySelectorAll('[data-cambios-listado]').forEach((listado) => {
    let temporizador = null;
    let secuencia = 0;

    const buscarFormulario = () => listado.querySelector('[data-cambios-listado-form]');
    const estado = () => document.querySelector('[data-cambios-estado]');
    const ocultarBoton = () => {
        const boton = listado.querySelector('[data-cambios-listado-submit]');
        if (boton instanceof HTMLButtonElement) boton.hidden = true;
    };

    const construirUrl = (formulario) => {
        const url = new URL(formulario.action, window.location.origin);
        new FormData(formulario).forEach((valor, clave) => {
            const texto = String(valor).trim();
            if (texto !== '') url.searchParams.set(clave, texto);
            else url.searchParams.delete(clave);
        });
        url.searchParams.delete('page');

        return url;
    };

    const actualizarListado = async (url, agregarHistorial = true) => {
        const version = ++secuencia;
        listado.setAttribute('aria-busy', 'true');
        const estadoActual = estado();
        if (estadoActual instanceof HTMLElement) {
            estadoActual.textContent = 'Actualizando compras…';
        }

        try {
            const respuesta = await fetch(url, {
                credentials: 'same-origin',
                headers: {
                    Accept: 'text/html',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!respuesta.ok) throw new Error('No se pudo actualizar el listado.');

            const documento = new DOMParser().parseFromString(
                await respuesta.text(),
                'text/html',
            );
            const nuevoListado = documento.querySelector('[data-cambios-listado]');
            if (!(nuevoListado instanceof HTMLElement) || version !== secuencia) {
                throw new Error('La respuesta no contiene el listado actualizado.');
            }

            const activo = document.activeElement;
            const idActivo = activo instanceof HTMLElement && listado.contains(activo)
                ? activo.id
                : '';
            const inicio = activo instanceof HTMLInputElement ? activo.selectionStart : null;
            const fin = activo instanceof HTMLInputElement ? activo.selectionEnd : null;

            listado.innerHTML = nuevoListado.innerHTML;
            ocultarBoton();
            if (agregarHistorial) window.history.pushState({}, '', url);

            if (idActivo) {
                const reemplazo = document.getElementById(idActivo);
                if (reemplazo instanceof HTMLElement) {
                    reemplazo.focus();
                    if (reemplazo instanceof HTMLInputElement && inicio !== null && fin !== null) {
                        reemplazo.setSelectionRange(inicio, fin);
                    }
                }
            }

            const estadoNuevo = estado();
            if (estadoNuevo instanceof HTMLElement) {
                estadoNuevo.textContent = 'Compras actualizadas.';
            }
        } catch {
            if (version === secuencia) {
                const estadoError = estado();
                if (estadoError instanceof HTMLElement) {
                    estadoError.classList.remove('sr-only');
                    estadoError.classList.add('mt-3', 'text-sm', 'text-red-700');
                    estadoError.textContent = 'No se pudieron actualizar las compras. Inténtalo de nuevo.';
                }
                const boton = listado.querySelector('[data-cambios-listado-submit]');
                if (boton instanceof HTMLElement) boton.hidden = false;
            }
        } finally {
            if (version === secuencia) listado.removeAttribute('aria-busy');
        }
    };

    const aplicarFiltros = () => {
        window.clearTimeout(temporizador);
        const formulario = buscarFormulario();
        if (formulario instanceof HTMLFormElement) {
            actualizarListado(construirUrl(formulario));
        }
    };

    ocultarBoton();

    listado.addEventListener('input', (evento) => {
        if (!(evento.target instanceof HTMLInputElement)
            || evento.target.name !== 'buscar') return;

        window.clearTimeout(temporizador);
        secuencia += 1;
        temporizador = window.setTimeout(aplicarFiltros, 450);
    });

    listado.addEventListener('change', (evento) => {
        if (!(evento.target instanceof HTMLSelectElement)) return;

        if (evento.target.matches('[data-cambios-por-pagina]')) {
            const formularioPaginacion = evento.target.closest(
                'form[data-cambios-paginacion]',
            );
            if (formularioPaginacion instanceof HTMLFormElement) {
                formularioPaginacion.requestSubmit();
            }

            return;
        }

        aplicarFiltros();
    });

    listado.addEventListener('submit', (evento) => {
        const formulario = evento.target;
        if (!(formulario instanceof HTMLFormElement)
            || (formulario !== buscarFormulario()
                && !formulario.matches('[data-cambios-paginacion]'))) return;

        evento.preventDefault();
        if (formulario.matches('[data-cambios-paginacion]')) {
            const filtros = buscarFormulario();
            if (filtros instanceof HTMLFormElement) {
                const valorPorPagina = formulario.elements.namedItem('por_pagina');
                const filtroPorPagina = filtros.elements.namedItem('por_pagina');
                if (valorPorPagina instanceof HTMLSelectElement
                    && filtroPorPagina instanceof HTMLInputElement) {
                    filtroPorPagina.value = valorPorPagina.value;
                }

                actualizarListado(construirUrl(filtros));

                return;
            }
        }
        actualizarListado(construirUrl(formulario));
    });

    listado.addEventListener('click', (evento) => {
        if (!(evento.target instanceof Element)) return;
        const enlace = evento.target.closest('[data-cambios-paginacion] a');
        if (!(enlace instanceof HTMLAnchorElement)
            || evento.button !== 0
            || evento.metaKey
            || evento.ctrlKey
            || evento.shiftKey
            || evento.altKey) return;

        const url = new URL(enlace.href, window.location.origin);
        if (url.origin !== window.location.origin
            || url.pathname !== window.location.pathname) return;

        evento.preventDefault();
        window.clearTimeout(temporizador);
        actualizarListado(url);
    });

    window.addEventListener('popstate', () => {
        const formulario = buscarFormulario();
        if (!(formulario instanceof HTMLFormElement)) return;

        window.clearTimeout(temporizador);
        actualizarListado(new URL(window.location.href), false);
    });
});

document.querySelectorAll('[data-cambios]').forEach((pantalla) => {
    const formularioPaginacion = pantalla.querySelector('[data-cambios-paginacion]');
    if (formularioPaginacion instanceof HTMLFormElement) {
        const selector = formularioPaginacion.querySelector('[data-cambios-por-pagina]');
        const botonAplicar = formularioPaginacion.querySelector('[data-cambios-paginacion-submit]');

        if (botonAplicar instanceof HTMLButtonElement) botonAplicar.hidden = true;
        if (!formularioPaginacion.closest('[data-cambios-listado]')) {
            selector?.addEventListener('change', () => formularioPaginacion.requestSubmit());
        }
    }

    const formulario = pantalla.querySelector('[data-cambios-configurar]');
    if (!(formulario instanceof HTMLFormElement)) return;

    let temporizador = null;
    let enviando = false;
    const solicitudes = new WeakMap();

    pantalla.querySelectorAll('[data-cambios-buscar-submit]').forEach((boton) => {
        if (boton instanceof HTMLButtonElement) boton.hidden = true;
    });
    pantalla.querySelectorAll('[data-cambios-actualizar]').forEach((boton) => {
        if (boton instanceof HTMLButtonElement) boton.hidden = true;
    });

    const mostrarEstadoResultados = (resultados, mensaje) => {
        const estado = resultados.querySelector('[data-cambios-resultados-estado]');
        if (estado instanceof HTMLElement) estado.textContent = mensaje;
    };

    const crearOpcion = (campo, variante) => {
        const etiqueta = document.createElement('label');
        etiqueta.className = variante.puede_seleccionar
            ? 'flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 p-2 hover:border-blue-400 hover:bg-blue-50/50'
            : 'flex cursor-not-allowed items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 p-2 opacity-75';

        const radio = document.createElement('input');
        radio.type = 'radio';
        radio.name = `reemplazos[${campo.dataset.cambiosDetalle}][${campo.dataset.cambiosUnidad}]`;
        radio.value = String(variante.id);
        radio.dataset.cambiosProductoNombre = variante.producto_nombre || '';
        radio.dataset.cambiosNombreVariante = variante.nombre || '';
        radio.disabled = !variante.puede_seleccionar;
        radio.dataset.cambiosSeleccionar = '';
        radio.className = 'size-4 shrink-0 accent-blue-600';

        const datos = document.createElement('span');
        datos.className = 'min-w-0 flex-1';

        const producto = document.createElement('span');
        producto.className = 'block text-xs font-semibold leading-5 text-slate-900';
        producto.textContent = variante.producto_nombre
            ? `${variante.producto_nombre} — ${variante.nombre}`
            : variante.nombre;

        const detalles = document.createElement('span');
        detalles.className = 'mt-1 block text-[10px] leading-4 text-slate-500';
        detalles.textContent = [
            variante.calidad ? `Calidad: ${variante.calidad}` : null,
            variante.modelo ? `Modelo: ${variante.modelo}` : null,
            `Código: ${variante.codigo}`,
        ].filter(Boolean).join(' · ');

        datos.append(producto, detalles);

        const resumen = document.createElement('span');
        resumen.className = 'shrink-0 text-right';

        const precio = document.createElement('span');
        precio.className = 'block text-xs font-semibold text-slate-900';
        precio.textContent = `Bs ${Number(variante.precio).toFixed(2).replace('.', ',')}`;

        const stock = document.createElement('span');
        stock.className = 'mt-1 block text-[10px] text-emerald-700';
        stock.textContent = `${variante.stock_disponible} disponibles`;

        resumen.append(precio, stock);
        if (!variante.puede_seleccionar) {
            const avisoPrecio = document.createElement('span');
            avisoPrecio.className = 'mt-1 block max-w-44 text-[10px] leading-4 text-amber-700';
            avisoPrecio.textContent = 'No disponible: precio inferior al producto original';
            resumen.append(avisoPrecio);
        }

        etiqueta.append(radio, datos, resumen);

        return etiqueta;
    };

    const buscar = (campo) => {
        if (!(campo instanceof HTMLInputElement) || enviando) return;

        const contenedor = campo.closest('[data-cambios-busqueda]');
        const resultados = contenedor?.querySelector('[data-cambios-resultados]');
        const lista = resultados?.querySelector('[data-cambios-resultados-lista]');
        if (!(resultados instanceof HTMLElement) || !(lista instanceof HTMLElement)) return;

        window.clearTimeout(temporizador);
        const termino = campo.value.trim();
        resultados.hidden = true;
        campo.setAttribute('aria-expanded', 'false');

        if (termino.length < 2) return;

        temporizador = window.setTimeout(async () => {
            const anterior = solicitudes.get(campo);
            anterior?.abort();
            const solicitud = new AbortController();
            solicitudes.set(campo, solicitud);

            resultados.hidden = false;
            lista.replaceChildren();
            mostrarEstadoResultados(resultados, 'Buscando productos…');
            campo.setAttribute('aria-expanded', 'true');

            const parametros = new URLSearchParams({
                codigo_compra: campo.dataset.cambiosCodigoCompra || '',
                id_detalle_compra: campo.dataset.cambiosDetalle || '',
                buscar: termino,
            });

            try {
                const respuesta = await fetch(`${campo.dataset.cambiosUrl}?${parametros}`, {
                    headers: { Accept: 'application/json' },
                    signal: solicitud.signal,
                });
                if (!respuesta.ok) throw new Error('No se pudieron cargar los productos.');

                const variantes = await respuesta.json();
                if (campo.value.trim() !== termino) return;

                if (!Array.isArray(variantes) || variantes.length === 0) {
                    mostrarEstadoResultados(resultados, 'No hay productos activos y disponibles con ese nombre.');
                    return;
                }

                mostrarEstadoResultados(resultados, `${variantes.length} opciones disponibles`);
                variantes.forEach((variante) => lista.append(crearOpcion(campo, variante)));
            } catch (error) {
                if (error.name === 'AbortError') return;
                mostrarEstadoResultados(resultados, 'Ocurrió un error al buscar. Intenta nuevamente.');
            }
        }, 250);
    };

    formulario.addEventListener('input', (evento) => {
        const campo = evento.target;
        if (campo instanceof HTMLInputElement && campo.matches('[data-cambios-buscar]')) {
            const contenedor = campo.closest('[data-cambios-busqueda]');
            const resultados = contenedor?.querySelector('[data-cambios-resultados]');
            if (resultados instanceof HTMLElement) {
                resultados.querySelector('[data-cambios-resultados-lista]')?.replaceChildren();
            }
            buscar(campo);
        }
    });

    formulario.addEventListener('submit', (evento) => {
        if (evento.submitter instanceof HTMLButtonElement
            && evento.submitter.matches('[data-cambios-buscar-submit]')) {
            evento.preventDefault();
            const campo = evento.submitter.closest('[data-cambios-busqueda]')?.querySelector('[data-cambios-buscar]');
            if (campo instanceof HTMLInputElement) buscar(campo);
            return;
        }

        enviando = true;
        const estado = pantalla.querySelector('[data-cambios-estado]');
        if (estado instanceof HTMLElement) estado.textContent = 'Actualizando los cambios…';
    });

    formulario.addEventListener('change', (evento) => {
        const campo = evento.target;
        if (campo instanceof HTMLInputElement
            && (campo.matches('[data-cambios-cantidad]')
                || (campo.type === 'radio' && campo.matches('[data-cambios-seleccionar]')))) {
            window.clearTimeout(temporizador);

            if (campo.type === 'radio') {
                const busqueda = campo.closest('[data-cambios-busqueda]');
                const entrada = busqueda?.querySelector('[data-cambios-buscar]');
                const resultados = busqueda?.querySelector('[data-cambios-resultados]');
                const nombreProducto = campo.dataset.cambiosProductoNombre || '';
                const nombreVariante = campo.dataset.cambiosNombreVariante || '';

                if (entrada instanceof HTMLInputElement) {
                    entrada.value = nombreProducto
                        ? `${nombreProducto} — ${nombreVariante}`
                        : nombreVariante;
                    entrada.setAttribute('aria-expanded', 'false');
                }
                if (resultados instanceof HTMLElement) resultados.hidden = true;
            }

            formulario.requestSubmit();
        }
    });

    formulario.addEventListener('keydown', (evento) => {
        if (evento.key === 'Enter'
            && evento.target instanceof HTMLInputElement
            && evento.target.matches('[data-cambios-buscar]')) {
            evento.preventDefault();
        }
    });

    document.addEventListener('click', (evento) => {
        if (!(evento.target instanceof Element)) return;

        pantalla.querySelectorAll('[data-cambios-resultados]:not([hidden])').forEach((resultados) => {
            const contenedor = resultados.closest('[data-cambios-busqueda]');
            if (contenedor?.contains(evento.target)) return;

            resultados.hidden = true;
            contenedor?.querySelector('[data-cambios-buscar]')?.setAttribute('aria-expanded', 'false');
        });
    });

    pantalla.addEventListener('click', (evento) => {
        if (!(evento.target instanceof Element)) return;
        const boton = evento.target.closest('[data-cambios-restar], [data-cambios-sumar]');
        if (!(boton instanceof HTMLButtonElement)) return;

        const fila = boton.closest('tr');
        const cantidad = fila?.querySelector('[data-cambios-cantidad]');
        if (!(cantidad instanceof HTMLInputElement)) return;

        const paso = boton.matches('[data-cambios-sumar]') ? 1 : -1;
        const siguiente = Number(cantidad.value) + paso;
        if (siguiente < Number(cantidad.min) || siguiente > Number(cantidad.max)) return;

        evento.preventDefault();
        cantidad.value = String(siguiente);
        formulario.requestSubmit();
    });

    document.querySelectorAll('[data-cambios-confirmar]').forEach((form) => {
        if (!(form instanceof HTMLFormElement)) return;

        form.addEventListener('submit', (evento) => {
            const monto = form.querySelector('[name="monto_recibido"]');
            const boton = evento.submitter;
            if (boton instanceof HTMLButtonElement) {
                boton.disabled = true;
                boton.textContent = 'Registrando cambios…';
            }
            if (monto instanceof HTMLInputElement) monto.readOnly = true;
        });
    });

    pantalla.querySelector('[data-cambios-revisar]')?.addEventListener('click', () => {
        pantalla.querySelector('[data-cambios-buscar]')?.focus();
    });
});
