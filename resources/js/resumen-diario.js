document.documentElement.classList.remove('no-js');
document.documentElement.classList.add('js');

const operacionesIniciales = document.querySelector('[data-resumen-operaciones]');

if (operacionesIniciales) {
    let temporizadorBusqueda;
    let secuenciaConsulta = 0;
    let solicitudActual = null;
    let secuenciaDetalle = 0;
    let solicitudDetalle = null;
    let focoAnterior = null;
    let overflowAnterior = '';

    const cerrarDetalle = (restaurarFoco = true) => {
        secuenciaDetalle += 1;
        solicitudDetalle?.abort();
        solicitudDetalle = null;
        document.querySelector('[data-resumen-overlay]')?.remove();
        document.body.style.overflow = overflowAnterior;

        if (restaurarFoco && focoAnterior instanceof HTMLElement && focoAnterior.isConnected) {
            focoAnterior.focus();
        }

        focoAnterior = null;
    };

    const consultar = async (url, { historial = 'push', enfocarBusqueda = false } = {}) => {
        const secuencia = ++secuenciaConsulta;
        solicitudActual?.abort();
        solicitudActual = new AbortController();

        const operaciones = document.querySelector('[data-resumen-operaciones]');
        if (!(operaciones instanceof HTMLElement)) return;

        const busqueda = operaciones.querySelector('[data-resumen-buscar]');
        const selectionStart = busqueda instanceof HTMLInputElement ? busqueda.selectionStart : null;
        const selectionEnd = busqueda instanceof HTMLInputElement ? busqueda.selectionEnd : null;
        const tabla = operaciones.querySelector('[data-resumen-tabla]');
        if (tabla instanceof HTMLElement) tabla.setAttribute('aria-busy', 'true');
        const estado = document.querySelector('[data-resumen-estado]');
        if (estado instanceof HTMLElement) estado.textContent = 'Actualizando operaciones…';

        try {
            const respuesta = await fetch(url, {
                headers: {
                    Accept: 'text/html',
                    'X-Resumen-Partial': '1',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: solicitudActual.signal,
            });

            if (!respuesta.ok) throw new Error('No se pudo actualizar el resumen.');

            const html = await respuesta.text();
            if (secuencia !== secuenciaConsulta) return;

            const documento = new DOMParser().parseFromString(html, 'text/html');
            const nuevasOperaciones = documento.querySelector('[data-resumen-operaciones]');
            if (!(nuevasOperaciones instanceof HTMLElement)) {
                throw new Error('La respuesta del resumen no tiene el formato esperado.');
            }

            operaciones.replaceWith(nuevasOperaciones);

            const direccion = new URL(url, window.location.origin);
            const selectorFecha = document.querySelector('[data-resumen-fecha]');
            if (selectorFecha instanceof HTMLInputElement && direccion.searchParams.has('fecha')) {
                selectorFecha.value = direccion.searchParams.get('fecha');
            }

            const porPagina = direccion.searchParams.get('por_pagina');
            const campoFilasPorPagina = selectorFecha?.form?.querySelector(
                'input[name="por_pagina"]',
            );
            if (campoFilasPorPagina instanceof HTMLInputElement && porPagina) {
                campoFilasPorPagina.value = porPagina;
            }

            if (historial === 'replace') {
                window.history.replaceState({}, '', direccion);
            } else if (historial === 'push') {
                window.history.pushState({}, '', direccion);
            }
            if (estado instanceof HTMLElement) estado.textContent = '';

            const nuevaBusqueda = nuevasOperaciones.querySelector('[data-resumen-buscar]');
            if (enfocarBusqueda && nuevaBusqueda instanceof HTMLInputElement) {
                nuevaBusqueda.focus();
                if (selectionStart !== null && selectionEnd !== null) {
                    nuevaBusqueda.setSelectionRange(selectionStart, selectionEnd);
                }
            }
        } catch (error) {
            if (error.name === 'AbortError' || secuencia !== secuenciaConsulta) return;

            if (estado instanceof HTMLElement) {
                estado.textContent = 'No se pudo actualizar la tabla. Inténtalo de nuevo.';
            }

            const tablaActual = document.querySelector('[data-resumen-tabla]');
            if (tablaActual instanceof HTMLElement) tablaActual.setAttribute('aria-busy', 'false');
        } finally {
            if (secuencia === secuenciaConsulta) solicitudActual = null;
        }
    };

    const urlConParametros = (parametros, reiniciarPagina = false) => {
        const url = new URL(window.location.href);

        for (const [nombre, valor] of Object.entries(parametros)) {
            if (valor === '') {
                url.searchParams.delete(nombre);
            } else {
                url.searchParams.set(nombre, valor);
            }
        }

        if (reiniciarPagina) url.searchParams.delete('page');

        return url;
    };

    document.addEventListener('input', (event) => {
        const control = event.target;
        if (!(control instanceof HTMLInputElement) || !control.matches('[data-resumen-buscar]')) return;

        window.clearTimeout(temporizadorBusqueda);
        temporizadorBusqueda = window.setTimeout(() => {
            cerrarDetalle(false);
            const url = urlConParametros({
                buscar: control.value.trim(),
            }, true);
            consultar(url, {
                historial: 'replace',
                enfocarBusqueda: true,
            });
        }, 500);
    });

    document.addEventListener('change', (event) => {
        const control = event.target;
        if (!(control instanceof HTMLInputElement) && !(control instanceof HTMLSelectElement)) return;

        if (control.matches('[data-resumen-fecha]')) {
            window.clearTimeout(temporizadorBusqueda);
            cerrarDetalle(false);
            consultar(urlConParametros({
                fecha: control.value,
            }, true));
        }

        if (control.matches('[data-resumen-pagina]')) {
            window.clearTimeout(temporizadorBusqueda);
            cerrarDetalle(false);
            consultar(urlConParametros({
                por_pagina: control.value,
            }, true));
        }
    });

    document.addEventListener('click', (event) => {
        const elemento = event.target;
        if (!(elemento instanceof Element)) return;

        const enlaceDetalle = elemento.closest('[data-resumen-detalle-url]');
        if (enlaceDetalle instanceof HTMLAnchorElement) {
            event.preventDefault();
            focoAnterior = enlaceDetalle;
            const secuencia = ++secuenciaDetalle;
            solicitudDetalle?.abort();
            solicitudDetalle = new AbortController();
            const estado = document.querySelector('[data-resumen-estado]');
            if (estado instanceof HTMLElement) estado.textContent = 'Cargando detalle de la venta…';

            fetch(enlaceDetalle.dataset.resumenDetalleUrl, {
                headers: {
                    Accept: 'text/html',
                    'X-Resumen-Detalle': '1',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: solicitudDetalle.signal,
            })
                .then((respuesta) => {
                    if (!respuesta.ok) throw new Error('No se pudo cargar el detalle de la venta.');

                    return respuesta.text();
                })
                .then((html) => {
                    if (secuencia !== secuenciaDetalle) return;

                    const documento = new DOMParser().parseFromString(html, 'text/html');
                    const detalle = documento.querySelector('[data-resumen-overlay]');
                    if (!(detalle instanceof HTMLElement)) {
                        throw new Error('La respuesta del detalle no tiene el formato esperado.');
                    }

                    const elementoParaRestaurar = focoAnterior;
                    cerrarDetalle(false);
                    focoAnterior = elementoParaRestaurar;
                    overflowAnterior = document.body.style.overflow;
                    document.body.append(detalle);
                    document.body.style.overflow = 'hidden';
                    detalle.querySelector('[role="dialog"]')?.focus();
                    solicitudDetalle = null;
                    if (estado instanceof HTMLElement) estado.textContent = '';
                })
                .catch((error) => {
                    if (error.name === 'AbortError' || secuencia !== secuenciaDetalle) return;

                    solicitudDetalle = null;
                    if (estado instanceof HTMLElement) {
                        estado.textContent = 'No se pudo cargar el detalle de la venta.';
                    }
                });

            return;
        }

        if (elemento.closest('[data-resumen-cerrar]')) {
            cerrarDetalle();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && document.querySelector('[data-resumen-overlay]')) {
            cerrarDetalle();
        }
    });

    document.addEventListener('click', (event) => {
        const elemento = event.target;
        if (!(elemento instanceof Element)) return;

        const enlacePagina = elemento.closest(
            '[aria-label="Paginación de operaciones POS"] a[href]',
        );
        if (!(enlacePagina instanceof HTMLAnchorElement)) return;

        event.preventDefault();
        cerrarDetalle(false);
        consultar(enlacePagina.href);
    });

    document.querySelectorAll('[data-resumen-autosubmit]').forEach((formulario) => {
        if (!(formulario instanceof HTMLFormElement)) return;

        formulario.addEventListener('submit', (event) => {
            event.preventDefault();
            window.clearTimeout(temporizadorBusqueda);
            cerrarDetalle(false);

            const url = new URL(formulario.action, window.location.origin);
            new FormData(formulario).forEach((valor, nombre) => {
                if (typeof valor === 'string' && valor !== '') {
                    url.searchParams.set(nombre, valor);
                }
            });
            url.searchParams.delete('page');
            consultar(url);
        });
    });

    window.addEventListener('popstate', () => {
        cerrarDetalle(false);
        consultar(window.location.href, { historial: 'none' });
    });
}

if (document.querySelector('[data-comprobante-autoimpresion]')) {
    window.addEventListener('load', () => window.print(), { once: true });
}
