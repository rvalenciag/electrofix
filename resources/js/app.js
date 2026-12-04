document.querySelectorAll('[data-dialog-open]').forEach((button) => {
    button.addEventListener('click', () => {
        const dialogId = button.dataset.dialogOpen;
        const dialog = document.getElementById(dialogId);

        if (dialog instanceof HTMLDialogElement) {
            dialog.showModal();
        }
    });
});

document.querySelectorAll('[data-mi-cuenta]').forEach((contenedor) => {
    const boton = contenedor.querySelector('[data-mi-cuenta-toggle]');
    const menu = contenedor.querySelector('[data-mi-cuenta-menu]');

    if (!(boton instanceof HTMLButtonElement) || !(menu instanceof HTMLElement)) return;

    const cerrarMenu = (devolverFoco = false) => {
        menu.hidden = true;
        boton.setAttribute('aria-expanded', 'false');

        if (devolverFoco) boton.focus();
    };

    boton.addEventListener('click', () => {
        const abrir = menu.hidden;
        menu.hidden = !abrir;
        boton.setAttribute('aria-expanded', String(abrir));
    });

    document.addEventListener('click', (evento) => {
        if (evento.target instanceof Node && !contenedor.contains(evento.target)) {
            cerrarMenu();
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && !menu.hidden) {
            cerrarMenu(true);
        }
    });
});

document.querySelectorAll('[data-checkout-form]').forEach((form) => {
    if (!(form instanceof HTMLFormElement)) return;

    const totalCentavos = Number(form.dataset.totalCentavos || 0);
    const modalidadCompra = form.querySelectorAll('input[name="modalidad_compra"]');
    const modalidadEntrega = form.querySelectorAll('input[name="modalidad_entrega"]');
    const direccion = form.querySelector('[data-direccion]');
    const campoDireccion = direccion?.querySelector('textarea');
    const montoLabel = document.querySelector('[data-checkout-monto-label]');
    const monto = document.querySelector('[data-checkout-monto]');
    const envio = form.querySelector('input[value="ENVIO"]');
    const retiro = form.querySelector('input[value="RETIRO"]');

    const actualizarCheckout = () => {
        const esReserva = form.querySelector('input[name="modalidad_compra"]:checked')?.value === 'RESERVA';
        const esEnvio = form.querySelector('input[name="modalidad_entrega"]:checked')?.value === 'ENVIO';
        if (!(envio instanceof HTMLInputElement)
            || !(retiro instanceof HTMLInputElement)
            || !(campoDireccion instanceof HTMLTextAreaElement)) return;

        if (esReserva && esEnvio) retiro.checked = true;
        envio.disabled = esReserva;
        const mostrarDireccion = !esReserva
            && form.querySelector('input[name="modalidad_entrega"]:checked')?.value === 'ENVIO';
        direccion?.classList.toggle('hidden', !mostrarDireccion);
        campoDireccion.required = mostrarDireccion;

        const pagoCentavos = esReserva
            ? Math.floor(totalCentavos / 2 + 0.5)
            : totalCentavos;
        if (montoLabel instanceof HTMLElement) {
            montoLabel.textContent = esReserva ? 'Anticipo ahora (50 %)' : 'Pago ahora (100 %)';
        }
        if (monto instanceof HTMLElement) {
            monto.textContent = `Bs ${formatearBolivianos(pagoCentavos / 100)}`;
        }
    };

    form.addEventListener('change', actualizarCheckout);
    modalidadCompra.forEach((control) => control.addEventListener('change', actualizarCheckout));
    modalidadEntrega.forEach((control) => control.addEventListener('change', actualizarCheckout));
    actualizarCheckout();
});

document.querySelectorAll('[data-pago-pendiente]').forEach((seccion) => {
    const mensaje = seccion.querySelector('[data-pago-tiempo]');
    const textoMensaje = seccion.querySelector('[data-pago-mensaje]');
    const titulo = seccion.querySelector('[data-pago-titulo]');
    const subtitulo = seccion.querySelector('[data-pago-subtitulo]');
    const importeLabel = seccion.querySelector('[data-pago-importe-label]');
    const qr = seccion.querySelector('[data-pago-qr]');
    const qrCaption = seccion.querySelector('[data-pago-qr-caption]');
    const esperaVisual = seccion.querySelector('[data-pago-espera]');
    const esperaTiempo = seccion.querySelector('[data-pago-espera-tiempo]');
    const instrucciones = seccion.querySelector('[data-pago-instrucciones]');
    const estadoVisual = seccion.querySelector('[data-pago-estado]');
    const estadoTexto = seccion.querySelector('[data-pago-tiempo]');
    const ayuda = seccion.querySelector('[data-pago-ayuda]');
    const cancelar = seccion.querySelector('[data-pago-cancelar]');
    const cancelarAyuda = seccion.querySelector('[data-pago-cancelar-ayuda]');
    const vencimiento = Date.parse(seccion.dataset.vencimiento);
    let diferenciaServidor = Date.parse(seccion.dataset.servidor) - Date.now();
    let terminado = false;
    let consultando = false;

    if (!mensaje || !Number.isFinite(vencimiento) || !Number.isFinite(diferenciaServidor)) return;

    const actualizarVistaEspera = (espera) => {
        if (cancelar) cancelar.disabled = espera;
        if (cancelarAyuda) cancelarAyuda.hidden = !espera;
        if (qr) qr.hidden = espera;
        if (qrCaption) qrCaption.hidden = espera;
        if (esperaVisual) esperaVisual.hidden = !espera;
        if (instrucciones) instrucciones.hidden = espera;
        if (titulo) {
            titulo.textContent = espera
                ? 'Esperando confirmación del pago'
                : 'Código QR de prueba';
        }
        if (subtitulo) {
            subtitulo.textContent = espera
                ? 'El QR venció. Se conserva una espera adicional de 2 minutos; la confirmación es simulada.'
                : seccion.dataset.reserva === 'true'
                    ? 'Este QR de prueba corresponde al anticipo de tu reserva.'
                    : 'Este QR de prueba corresponde al pago de tu compra.';
        }
        if (importeLabel) {
            importeLabel.textContent = espera
                ? 'Importe del intento de pago'
                : 'Importe a pagar ahora';
        }
        if (estadoVisual) {
            estadoVisual.classList.toggle('bg-blue-50', !espera);
            estadoVisual.classList.toggle('bg-amber-50', espera);
        }
        if (estadoTexto) {
            estadoTexto.classList.toggle('text-blue-600', !espera);
            estadoTexto.classList.toggle('text-amber-700', espera);
        }
        if (ayuda) {
            ayuda.textContent = espera
                ? 'La espera adicional se controla localmente; no hay confirmación bancaria.'
                : 'Usa «Confirmar simulación» para completar esta demostración.';
        }
    };

    const mostrarTiempo = () => {
        if (terminado) return;
        const ahora = Date.now() + diferenciaServidor;
        const espera = ahora >= vencimiento;
        const limite = vencimiento + (espera ? 120000 : 0);
        const segundos = Math.max(0, Math.ceil((limite - ahora) / 1000));
        const tiempo = `${String(Math.floor(segundos / 60)).padStart(2, '0')}:${String(segundos % 60).padStart(2, '0')}`;

        actualizarVistaEspera(espera);
        if (textoMensaje) {
            textoMensaje.textContent = segundos === 0
                ? 'Verificando el estado final del pago'
                : espera
                    ? `Esperando confirmación · hasta ${tiempo}`
                    : `Pago pendiente · ${tiempo} para pagar`;
        }
        if (esperaTiempo) esperaTiempo.textContent = tiempo;
    };

    const consultarEstado = async () => {
        if (terminado || consultando) return;
        consultando = true;
        try {
            const respuesta = await fetch(seccion.dataset.estadoUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            if (!respuesta.ok) return;
            const estado = await respuesta.json();
            const horaServidor = Date.parse(estado.servidor);
            if (Number.isFinite(horaServidor)) diferenciaServidor = horaServidor - Date.now();
            if (estado.compra !== 'PENDIENTE_PAGO' || estado.pago !== 'PENDIENTE') {
                terminado = true;
                window.location.reload();
            }
        } catch {
            // La página conserva el enlace para consultar el estado manualmente.
        } finally {
            consultando = false;
        }
    };

    mostrarTiempo();
    window.setInterval(mostrarTiempo, 1000);
    window.setInterval(consultarEstado, 5000);
});

document.querySelectorAll('[data-dialog-close]').forEach((button) => {
    button.addEventListener('click', () => {
        const dialog = button.closest('dialog');

        if (dialog instanceof HTMLDialogElement) {
            dialog.close();
        }
    });
});

document.querySelectorAll('[data-print-receipt]').forEach((button) => {
    button.addEventListener('click', () => window.print());
});

document.querySelectorAll('dialog[data-open-on-load="true"]').forEach((dialog) => {
    if (dialog instanceof HTMLDialogElement) {
        if (dialog.open) {
            dialog.close();
        }

        dialog.showModal();
    }
});

document.querySelectorAll('form[data-confirm-change]').forEach((form) => {
    if (!(form instanceof HTMLFormElement)) return;

    form.addEventListener('submit', (event) => {
        const campo = form.querySelector(
            'input[name="plazo_vigencia_reserva"], input[name="stock_minimo"]',
        );
        if (!(campo instanceof HTMLInputElement)) return;

        const nombre = form.dataset.confirmLabel || 'configuración';
        const anterior = form.dataset.confirmCurrent || '';
        const nuevo = campo.value;

        if (!window.confirm(`¿Confirmas cambiar ${nombre} de ${anterior} a ${nuevo}?`)) {
            event.preventDefault();
        }
    });
});

document.querySelectorAll('[data-catalogo-listado]').forEach((listado) => {
    const formulario = listado.querySelector('[data-catalogo-filtros]');
    let temporizador = null;
    let secuencia = 0;

    if (!(formulario instanceof HTMLFormElement)) return;

    const ocultarBotonAplicar = () => {
        const boton = document.querySelector('[data-catalogo-submit]');
        if (boton instanceof HTMLElement) boton.classList.add('hidden');
    };

    ocultarBotonAplicar();

    const urlDesdeFiltros = () => {
        const formularioActual = listado.querySelector('[data-catalogo-filtros]');
        if (!(formularioActual instanceof HTMLFormElement)) return new URL(window.location.href);

        const url = new URL(formularioActual.action, window.location.origin);
        new FormData(formularioActual).forEach((valor, clave) => {
            const texto = String(valor).trim();
            if (texto !== '') url.searchParams.set(clave, texto);
            else url.searchParams.delete(clave);
        });
        url.searchParams.delete('page');
        return url;
    };

    const actualizarListado = async (url, agregarHistorial = true, conservarFoco = false) => {
        const version = ++secuencia;
        const elementoActivo = conservarFoco ? document.activeElement : null;
        const idActivo = elementoActivo instanceof HTMLElement ? elementoActivo.id : '';
        const posicionInicio = elementoActivo instanceof HTMLInputElement
            ? elementoActivo.selectionStart
            : null;

        listado.setAttribute('aria-busy', 'true');
        const estado = listado.querySelector('[data-catalogo-estado]');
        if (estado instanceof HTMLElement) estado.textContent = 'Actualizando catálogo…';

        try {
            const respuesta = await fetch(url, {
                credentials: 'same-origin',
                headers: {
                    Accept: 'text/html',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!respuesta.ok) throw new Error('No se pudo actualizar el catálogo.');

            const documento = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
            const nuevoListado = documento.querySelector('[data-catalogo-listado]');
            if (!(nuevoListado instanceof HTMLElement) || version !== secuencia) return;

            const nuevaBusqueda = documento.querySelector('[data-catalogo-buscar]');
            const busquedaActual = document.querySelector('[data-catalogo-buscar]');
            if (nuevaBusqueda instanceof HTMLInputElement && busquedaActual instanceof HTMLInputElement) {
                busquedaActual.value = nuevaBusqueda.value;
            }

            listado.innerHTML = nuevoListado.innerHTML;
            ocultarBotonAplicar();
            if (agregarHistorial) window.history.pushState({}, '', url);

            if (conservarFoco && idActivo) {
                const reemplazo = document.getElementById(idActivo);
                if (reemplazo instanceof HTMLElement) {
                    reemplazo.focus();
                    if (reemplazo instanceof HTMLInputElement && posicionInicio !== null) {
                        reemplazo.setSelectionRange(posicionInicio, posicionInicio);
                    }
                }
            }

            const nuevoEstado = listado.querySelector('[data-catalogo-estado]');
            if (nuevoEstado instanceof HTMLElement) {
                nuevoEstado.textContent = 'Catálogo actualizado.';
            }
        } catch {
            if (version === secuencia) {
                const estadoActual = listado.querySelector('[data-catalogo-estado]');
                if (estadoActual instanceof HTMLElement) {
                    estadoActual.textContent = 'No se pudo actualizar el catálogo. Inténtalo de nuevo.';
                }
            }
        } finally {
            if (version === secuencia) listado.removeAttribute('aria-busy');
        }
    };

    listado.addEventListener('input', (event) => {
        if (!(event.target instanceof HTMLInputElement) || event.target.name !== 'buscar') return;

        window.clearTimeout(temporizador);
        secuencia += 1;
        temporizador = window.setTimeout(() => {
            actualizarListado(urlDesdeFiltros(), true, true);
        }, 500);
    });

    const busquedaCabecera = document.querySelector('[data-catalogo-buscar]');
    if (busquedaCabecera instanceof HTMLInputElement) {
        busquedaCabecera.addEventListener('input', () => {
            window.clearTimeout(temporizador);
            secuencia += 1;
            temporizador = window.setTimeout(() => {
                actualizarListado(urlDesdeFiltros(), true, true);
            }, 500);
        });
    }

    listado.addEventListener('change', (event) => {
        if (!(event.target instanceof HTMLSelectElement)
            && !(event.target instanceof HTMLInputElement
                && ['checkbox', 'number', 'range'].includes(event.target.type))) return;
        window.clearTimeout(temporizador);
        actualizarListado(urlDesdeFiltros(), true, true);
    });

    listado.addEventListener('submit', (event) => {
        if (event.target !== listado.querySelector('[data-catalogo-filtros]')) return;
        event.preventDefault();
        window.clearTimeout(temporizador);
        actualizarListado(urlDesdeFiltros(), true, true);
    });

    listado.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;
        const enlace = event.target.closest('[data-catalogo-paginacion] a');
        if (!(enlace instanceof HTMLAnchorElement)) return;

        const url = new URL(enlace.href, window.location.origin);
        if (url.origin !== window.location.origin || url.pathname !== window.location.pathname) return;

        event.preventDefault();
        window.clearTimeout(temporizador);
        actualizarListado(url);
    });

    window.addEventListener('popstate', () => {
        window.clearTimeout(temporizador);
        actualizarListado(new URL(window.location.href), false);
    });
});

document.querySelectorAll('[data-pedidos-listado]').forEach((listado) => {
    let temporizador = null;
    let secuencia = 0;

    const ocultarBoton = () => {
        const boton = listado.querySelector('[data-pedidos-submit]');
        if (boton instanceof HTMLElement) boton.hidden = true;
    };

    const urlDesdeFormulario = () => {
        const formulario = listado.querySelector('[data-pedidos-formulario]');
        if (!(formulario instanceof HTMLFormElement)) return null;

        const url = new URL(formulario.action, window.location.origin);
        new FormData(formulario).forEach((valor, clave) => {
            const texto = String(valor).trim();
            if (texto !== '') url.searchParams.set(clave, texto);
        });

        return url;
    };

    const actualizarListado = async (url, agregarHistorial = true) => {
        const version = ++secuencia;
        listado.setAttribute('aria-busy', 'true');
        const estado = listado.querySelector('[data-pedidos-estado]');
        if (estado instanceof HTMLElement) estado.textContent = 'Actualizando pedidos…';

        try {
            const respuesta = await fetch(url, {
                credentials: 'same-origin',
                headers: {
                    Accept: 'text/html',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!respuesta.ok) throw new Error('No se pudo actualizar el listado.');

            const documento = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
            const nuevoListado = documento.querySelector('[data-pedidos-listado]');
            if (!(nuevoListado instanceof HTMLElement)) throw new Error('Respuesta incompleta.');
            if (version !== secuencia) return;

            const activo = document.activeElement;
            const idActivo = activo instanceof HTMLElement && listado.contains(activo) ? activo.id : '';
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

            const nuevoEstado = listado.querySelector('[data-pedidos-estado]');
            if (nuevoEstado instanceof HTMLElement) nuevoEstado.textContent = 'Pedidos actualizados.';
        } catch {
            if (version === secuencia) {
                const estadoActual = listado.querySelector('[data-pedidos-estado]');
                if (estadoActual instanceof HTMLElement) {
                    estadoActual.textContent = 'No se pudieron actualizar los pedidos. Inténtalo de nuevo.';
                    estadoActual.classList.remove('sr-only');
                    estadoActual.classList.add('mt-3', 'text-sm', 'text-red-700');
                }
                const boton = listado.querySelector('[data-pedidos-submit]');
                if (boton instanceof HTMLElement) boton.hidden = false;
            }
        } finally {
            if (version === secuencia) listado.removeAttribute('aria-busy');
        }
    };

    if (!(listado.querySelector('[data-pedidos-formulario]') instanceof HTMLFormElement)) return;
    ocultarBoton();

    listado.addEventListener('input', (evento) => {
        if (!(evento.target instanceof HTMLInputElement) || evento.target.name !== 'buscar') return;

        window.clearTimeout(temporizador);
        secuencia += 1;
        temporizador = window.setTimeout(() => {
            const url = urlDesdeFormulario();
            if (url) actualizarListado(url);
        }, 500);
    });

    listado.addEventListener('change', (evento) => {
        if (!(evento.target instanceof HTMLSelectElement) || evento.target.name !== 'orden') return;

        window.clearTimeout(temporizador);
        const url = urlDesdeFormulario();
        if (url) actualizarListado(url);
    });

    listado.addEventListener('submit', (evento) => {
        if (evento.target !== listado.querySelector('[data-pedidos-formulario]')) return;

        evento.preventDefault();
        window.clearTimeout(temporizador);
        const url = urlDesdeFormulario();
        if (url) actualizarListado(url);
    });

    listado.addEventListener('click', (evento) => {
        if (!(evento.target instanceof Element)) return;
        const enlace = evento.target.closest('[data-pedidos-filtro], [data-pedidos-paginacion] a');
        if (!(enlace instanceof HTMLAnchorElement)
            || evento.button !== 0 || evento.metaKey || evento.ctrlKey || evento.shiftKey || evento.altKey) return;

        const urlEnlace = new URL(enlace.href, window.location.origin);
        if (urlEnlace.origin !== window.location.origin || urlEnlace.pathname !== window.location.pathname) return;

        const url = urlDesdeFormulario();
        if (!url) return;
        if (enlace.hasAttribute('data-pedidos-filtro')) {
            url.searchParams.set('filtro', enlace.dataset.pedidosFiltro);
            const filtroActual = listado.querySelector('[data-pedidos-formulario] input[name="filtro"]');
            if (filtroActual instanceof HTMLInputElement) filtroActual.value = enlace.dataset.pedidosFiltro;
        } else if (urlEnlace.searchParams.has('page')) {
            url.searchParams.set('page', urlEnlace.searchParams.get('page'));
        }

        evento.preventDefault();
        window.clearTimeout(temporizador);
        actualizarListado(url);
    });

    window.addEventListener('popstate', () => {
        window.clearTimeout(temporizador);
        actualizarListado(new URL(window.location.href), false);
    });
});

document.querySelectorAll('[data-gestion-pedidos-listado]').forEach((listado) => {
    let temporizador = null;
    let secuencia = 0;

    const formulario = () => listado.querySelector('[data-gestion-pedidos-form]');
    const construirUrl = () => {
        const form = formulario();
        if (!(form instanceof HTMLFormElement)) return null;

        const url = new URL(form.action, window.location.origin);
        new FormData(form).forEach((valor, clave) => {
            const texto = String(valor).trim();
            if (texto !== '') url.searchParams.set(clave, texto);
        });
        return url;
    };
    const actualizar = async (url, historial = true) => {
        const version = ++secuencia;
        listado.setAttribute('aria-busy', 'true');
        const estado = listado.querySelector('[data-gestion-pedidos-status]');
        if (estado instanceof HTMLElement) estado.textContent = 'Actualizando pedidos…';

        try {
            const respuesta = await fetch(url, {
                credentials: 'same-origin',
                headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!respuesta.ok) throw new Error('No se pudo actualizar el listado.');

            const documento = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
            const nuevo = documento.querySelector('[data-gestion-pedidos-listado]');
            if (!(nuevo instanceof HTMLElement) || version !== secuencia) return;
            const activo = document.activeElement;
            const idActivo = activo instanceof HTMLElement && listado.contains(activo) ? activo.id : '';
            listado.innerHTML = nuevo.innerHTML;
            const nuevoBoton = listado.querySelector('[data-gestion-pedidos-submit]');
            if (nuevoBoton instanceof HTMLElement) nuevoBoton.hidden = true;
            if (historial) window.history.pushState({}, '', url);
            if (idActivo) document.getElementById(idActivo)?.focus();
            const nuevoEstado = listado.querySelector('[data-gestion-pedidos-status]');
            if (nuevoEstado instanceof HTMLElement) nuevoEstado.textContent = 'Pedidos actualizados.';
        } catch {
            if (version === secuencia && estado instanceof HTMLElement) {
                estado.classList.remove('sr-only');
                estado.classList.add('mt-3', 'text-sm', 'text-red-700');
                estado.textContent = 'No se pudieron actualizar los pedidos. Inténtalo de nuevo.';
                const boton = listado.querySelector('[data-gestion-pedidos-submit]');
                if (boton instanceof HTMLElement) boton.hidden = false;
            }
        } finally {
            if (version === secuencia) listado.removeAttribute('aria-busy');
        }
    };

    const aplicarFiltros = () => {
        window.clearTimeout(temporizador);
        const url = construirUrl();
        if (url) actualizar(url);
    };

    const form = formulario();
    if (!(form instanceof HTMLFormElement)) return;
    const boton = listado.querySelector('[data-gestion-pedidos-submit]');
    if (boton instanceof HTMLElement) boton.hidden = true;

    listado.addEventListener('input', (evento) => {
        if (!(evento.target instanceof HTMLInputElement) || evento.target.name !== 'buscar') return;
        window.clearTimeout(temporizador);
        secuencia += 1;
        temporizador = window.setTimeout(aplicarFiltros, 500);
    });
    listado.addEventListener('change', (evento) => {
        if (!(evento.target instanceof HTMLSelectElement)) return;
        aplicarFiltros();
    });
    listado.addEventListener('submit', (evento) => {
        evento.preventDefault();
        aplicarFiltros();
    });
    listado.addEventListener('click', (evento) => {
        if (!(evento.target instanceof Element)) return;
        const filtro = evento.target.closest('[data-gestion-pedidos-filtro]');
        if (filtro instanceof HTMLAnchorElement && evento.button === 0
            && !evento.metaKey && !evento.ctrlKey && !evento.shiftKey && !evento.altKey) {
            const formActual = formulario();
            const control = formActual instanceof HTMLFormElement ? formActual.elements.namedItem('filtro') : null;
            if (control instanceof HTMLInputElement) {
                evento.preventDefault();
                control.value = filtro.dataset.gestionPedidosFiltro;
                aplicarFiltros();
            }
            return;
        }
        const enlace = evento.target.closest('[data-gestion-pedidos-paginacion] a');
        if (!(enlace instanceof HTMLAnchorElement) || evento.button !== 0
            || evento.metaKey || evento.ctrlKey || evento.shiftKey || evento.altKey) return;
        const url = new URL(enlace.href, window.location.origin);
        if (url.origin !== window.location.origin || url.pathname !== window.location.pathname) return;
        evento.preventDefault();
        actualizar(url);
    });
    window.addEventListener('popstate', () => {
        const url = new URL(window.location.href);
        const formActual = formulario();
        if (!(formActual instanceof HTMLFormElement)) return;
        ['buscar', 'estado', 'modalidad', 'orden', 'filtro'].forEach((nombre) => {
            const control = formActual.elements.namedItem(nombre);
            if (control instanceof HTMLInputElement || control instanceof HTMLSelectElement) {
                control.value = url.searchParams.get(nombre) ?? '';
            }
        });
        actualizar(url, false);
    });
});

document.addEventListener('click', (evento) => {
    if (!(evento.target instanceof Element)) return;

    const abrir = evento.target.closest('[data-abrir-dialogo]');
    if (abrir instanceof HTMLElement) {
        const dialogo = document.getElementById(abrir.dataset.abrirDialogo ?? '');
        if (dialogo instanceof HTMLDialogElement) dialogo.showModal();
        return;
    }

    const cerrar = evento.target.closest('[data-cerrar-dialogo]');
    if (cerrar instanceof HTMLElement) {
        const dialogo = cerrar.closest('dialog');
        if (dialogo instanceof HTMLDialogElement) dialogo.close();
    }
});

document.querySelectorAll('[data-detalle-producto]').forEach((detalle) => {
    let secuenciaDetalle = 0;
    const formularioCarrito = document.getElementById('agregar-carrito-form');

    const sincronizarVarianteCarrito = (variante) => {
        if (!(formularioCarrito instanceof HTMLFormElement)
            || !(variante instanceof HTMLInputElement)) return;

        const campoVariante = formularioCarrito.querySelector('[data-carrito-variante]');
        if (!(campoVariante instanceof HTMLInputElement)) return;

        campoVariante.value = variante.value;
        campoVariante.dataset.disponibles = variante.dataset.disponibles || '0';
        campoVariante.dataset.revision = variante.dataset.revision || 'false';
    };

    const habilitarBotonesAgregar = (deshabilitados) => {
        document.querySelectorAll(
            'button[type="submit"][form="agregar-carrito-form"]',
        ).forEach((boton) => {
            if (boton instanceof HTMLButtonElement) boton.disabled = deshabilitados;
        });
    };

    const actualizarDetalle = async (url, agregarHistorial = true) => {
        const version = ++secuenciaDetalle;
        detalle.setAttribute('aria-busy', 'true');
        habilitarBotonesAgregar(true);
        const estado = detalle.querySelector('[data-detalle-estado]');
        if (estado instanceof HTMLElement) estado.textContent = 'Actualizando variante…';

        try {
            const respuesta = await fetch(url, {
                credentials: 'same-origin',
                headers: {
                    Accept: 'text/html',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!respuesta.ok) throw new Error('No se pudo actualizar la variante.');

            const documento = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
            const nuevoDetalle = documento.querySelector('[data-detalle-producto]');
            if (!(nuevoDetalle instanceof HTMLElement) || version !== secuenciaDetalle) return;

            detalle.innerHTML = nuevoDetalle.innerHTML;
            const varianteActual = detalle.querySelector('[data-seleccionar-variante]:checked');
            if (varianteActual instanceof HTMLInputElement) {
                detalle.dataset.varianteSeleccionada = varianteActual.value;
                sincronizarVarianteCarrito(varianteActual);
            }
            if (agregarHistorial) window.history.pushState({}, '', url);
            const nuevoEstado = detalle.querySelector('[data-detalle-estado]');
            if (nuevoEstado instanceof HTMLElement) nuevoEstado.textContent = 'Variante actualizada.';
        } catch {
            if (version === secuenciaDetalle) {
                const varianteAnterior = detalle.dataset.varianteSeleccionada;
                const selectorAnterior = Array.from(
                    detalle.querySelectorAll('[data-seleccionar-variante]'),
                ).find((variante) => variante.value === varianteAnterior);

                if (selectorAnterior instanceof HTMLInputElement) {
                    selectorAnterior.checked = true;
                    sincronizarVarianteCarrito(selectorAnterior);
                }

                const estadoActual = detalle.querySelector('[data-detalle-estado]');
                if (estadoActual instanceof HTMLElement) {
                    estadoActual.textContent = 'No se pudo actualizar la variante. Inténtalo de nuevo.';
                }
            }
        } finally {
            if (version === secuenciaDetalle) {
                detalle.setAttribute('aria-busy', 'false');
                habilitarBotonesAgregar(false);
            }
        }
    };

    detalle.addEventListener('change', (event) => {
        const control = event.target;
        if (!(control instanceof HTMLInputElement) || !control.matches('[data-seleccionar-variante]')) return;

        sincronizarVarianteCarrito(control);
        actualizarDetalle(new URL(control.dataset.url, window.location.origin));
    });

    detalle.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;
        const control = event.target.closest('[data-detalle-cantidad-restar], [data-detalle-cantidad-sumar]');
        const cantidad = detalle.querySelector('[data-cantidad]');
        if (!(control instanceof HTMLButtonElement) || !(cantidad instanceof HTMLInputElement)) return;

        const paso = control.matches('[data-detalle-cantidad-sumar]') ? 1 : -1;
        const nuevoValor = Number(cantidad.value) + paso;
        if (nuevoValor < Number(cantidad.min) || nuevoValor > Number(cantidad.max)) return;

        event.preventDefault();
        cantidad.value = String(nuevoValor);
    });

    detalle.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;
        const miniatura = event.target.closest('[data-miniatura]');
        if (!(miniatura instanceof HTMLButtonElement)) return;
        const imagen = detalle.querySelector('[data-imagen-principal]');
        if (!(imagen instanceof HTMLImageElement)) return;

        imagen.src = miniatura.dataset.src || '';
        imagen.alt = miniatura.dataset.alt || '';
        detalle.querySelectorAll('[data-miniatura]').forEach((boton) => {
            if (!(boton instanceof HTMLButtonElement)) return;
            const seleccionada = boton === miniatura;
            boton.setAttribute('aria-pressed', String(seleccionada));
            boton.classList.toggle('border-2', seleccionada);
            boton.classList.toggle('border-blue-600', seleccionada);
            boton.classList.toggle('border-slate-200', !seleccionada);
        });
    });

    window.addEventListener('popstate', () => {
        if (window.location.pathname.includes('/catalogo/')) {
            actualizarDetalle(new URL(window.location.href), false);
        }
    });
});

document.querySelectorAll('[data-carrito-agregar]').forEach((form) => {
    if (!(form instanceof HTMLFormElement)) return;
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        enviarCambioCarrito(form);
    });
});

document.querySelectorAll('[data-carrito-actualizar]').forEach((form) => {
    if (!(form instanceof HTMLFormElement)) return;
    form.querySelector('[data-carrito-submit]')?.classList.add('sr-only');
    form.addEventListener('change', (event) => {
        if (event.target instanceof HTMLInputElement && event.target.matches('[data-cantidad]')) {
            enviarCambioCarrito(form);
        }
    });
    form.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;
        const control = event.target.closest('[data-cantidad-restar], [data-cantidad-sumar]');
        const cantidad = form.querySelector('[data-cantidad]');
        if (!(control instanceof HTMLButtonElement) || !(cantidad instanceof HTMLInputElement)) return;

        const paso = control.matches('[data-cantidad-sumar]') ? 1 : -1;
        const nuevoValor = Number(cantidad.value) + paso;
        if (nuevoValor < Number(cantidad.min) || nuevoValor > Number(cantidad.max)) return;

        event.preventDefault();
        cantidad.value = String(nuevoValor);
        enviarCambioCarrito(form);
    });
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        enviarCambioCarrito(form);
    });
});

document.querySelectorAll('[data-carrito-eliminar]').forEach((form) => {
    if (!(form instanceof HTMLFormElement)) return;
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        enviarCambioCarrito(form);
    });
});

document.querySelectorAll('[data-carrito-error-dialog]').forEach((dialog) => {
    if (!(dialog instanceof HTMLDialogElement)) return;
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
});

window.mostrarModalDisponibilidad = (conflictos) => {
    const dialogo = document.querySelector('[data-disponibilidad-conflicto]');
    const lista = dialogo?.querySelector('[data-disponibilidad-conflicto-lista]');
    const plantilla = dialogo?.querySelector('[data-disponibilidad-conflicto-plantilla]');

    if (!(dialogo instanceof HTMLDialogElement)
        || !(lista instanceof HTMLElement)
        || !(plantilla instanceof HTMLTemplateElement)) return;

    lista.replaceChildren();
    conflictos.forEach((conflicto) => {
        const fragmento = plantilla.content.cloneNode(true);
        const producto = fragmento.querySelector('[data-conflicto-producto]');
        const solicitadas = fragmento.querySelector('[data-conflicto-solicitadas]');

        if (producto instanceof HTMLElement) {
            producto.textContent = `${conflicto.producto} — ${conflicto.variante}`;
        }
        if (solicitadas instanceof HTMLElement) {
            solicitadas.textContent = String(conflicto.solicitadas);
        }
        lista.append(fragmento);
    });

    if (!dialogo.open) dialogo.showModal();
};

document.querySelectorAll('[data-disponibilidad-conflicto]').forEach((dialogo) => {
    if (!(dialogo instanceof HTMLDialogElement)) return;

    dialogo.addEventListener('click', (event) => {
        if (event.target === dialogo) dialogo.close();

        if (event.target instanceof Element
            && event.target.closest('[data-disponibilidad-conflicto-cerrar]')) {
            dialogo.close();
        }
    });

    try {
        const conflictos = JSON.parse(dialogo.dataset.conflictosIniciales || '[]');
        if (Array.isArray(conflictos) && conflictos.length > 0) {
            window.mostrarModalDisponibilidad(conflictos);
        }
    } catch {
        // Una carga de conflicto inválida no debe bloquear la página.
    }
});

let colaCambiosCarrito = Promise.resolve();
let temporizadorConfirmacionCarrito = null;

function enviarCambioCarrito(form) {
    colaCambiosCarrito = colaCambiosCarrito
        .catch(() => {})
        .then(() => procesarCambioCarrito(form));

    return colaCambiosCarrito;
}

async function procesarCambioCarrito(form) {
    const contenedor = document.querySelector('[data-carrito]');
    const detalle = document.querySelector('[data-detalle-producto]');
    const estado = contenedor?.querySelector('[data-carrito-estado]')
        || detalle?.querySelector('[data-detalle-estado]');
    const boton = form.querySelector('button[type="submit"]');
    const botones = Array.from(form.querySelectorAll('button'));
    if (form.id) {
        botones.push(...document.querySelectorAll(`button[form="${form.id}"]`));
    }

    if (!(contenedor instanceof HTMLElement) && !(form.matches('[data-carrito-agregar]'))) return;
    if (detalle instanceof HTMLElement && detalle.getAttribute('aria-busy') === 'true') {
        if (estado instanceof HTMLElement) {
            estado.textContent = 'Espera a que termine de actualizarse la variante.';
        }

        return;
    }

    botones.forEach((elemento) => { elemento.disabled = true; });
    contenedor?.setAttribute('aria-busy', 'true');
    if (estado instanceof HTMLElement) estado.textContent = 'Actualizando carrito…';

    try {
        const respuesta = await fetch(form.action, {
            method: form.method,
            body: new FormData(form),
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.carrito) {
            const mensaje = Object.values(resultado.errors || {}).flat()[0]
                || resultado.message
                || 'No se pudo actualizar el carrito.';
            throw new Error(mensaje);
        }

        aplicarCarrito(resultado.carrito);
        if (form.matches('[data-carrito-agregar]')) {
            const cantidad = detalle?.querySelector('[data-cantidad]');
            if (cantidad instanceof HTMLInputElement) cantidad.value = '1';
        }
        if (estado instanceof HTMLElement) estado.textContent = resultado.mensaje;
        mostrarConfirmacionCarrito(form, resultado.mensaje);
    } catch (error) {
        const mensaje = error instanceof Error
            ? error.message
            : 'No se pudo actualizar el carrito. Inténtalo nuevamente.';
        mostrarErrorCarrito(form, mensaje);
        if (estado instanceof HTMLElement) {
            estado.textContent = mensaje;
        }
    } finally {
        botones.forEach((elemento) => { elemento.disabled = false; });
        contenedor?.setAttribute('aria-busy', 'false');
    }
}

function mostrarConfirmacionCarrito(form, mensaje) {
    if (!form.matches('[data-carrito-agregar]')) return;

    const confirmacion = document.querySelector('[data-carrito-confirmacion]');
    if (!(confirmacion instanceof HTMLElement)) return;

    if (temporizadorConfirmacionCarrito !== null) {
        window.clearTimeout(temporizadorConfirmacionCarrito);
    }

    confirmacion.textContent = mensaje || 'Producto agregado al carrito.';
    confirmacion.hidden = false;
    temporizadorConfirmacionCarrito = window.setTimeout(() => {
        confirmacion.hidden = true;
        confirmacion.textContent = '';
        temporizadorConfirmacionCarrito = null;
    }, 3200);
}

function mostrarErrorCarrito(form, mensaje) {
    const dialog = document.querySelector('[data-carrito-error-dialog]');
    if (!(dialog instanceof HTMLDialogElement)) return;

    const fila = form.closest('[data-carrito-item]');
    const detalle = document.querySelector('[data-detalle-producto]');
    const nombre = fila?.querySelector('[data-producto-nombre]')?.textContent?.trim()
        || detalle?.querySelector('h1')?.textContent?.trim()
        || 'Producto seleccionado';
    const cantidad = form.querySelector('[data-cantidad], input[name="cantidad"]');
    const cantidadSolicitada = cantidad instanceof HTMLInputElement ? cantidad.value : '1';
    const varianteSeleccionada = detalle?.querySelector('[data-seleccionar-variante]:checked');
    const disponibilidadEnMensaje = mensaje.match(/(\d+)\s+unidades?\s+disponibles/i)?.[1];
    const disponibles = disponibilidadEnMensaje
        || fila?.dataset.disponibles
        || (varianteSeleccionada instanceof HTMLInputElement
            ? varianteSeleccionada.dataset.disponibles
            : null)
        || 'No confirmada';
    const problemaDisponibilidad = /disponib|agotad|revisi[oó]n|alcanza/i.test(mensaje);

    const titulo = dialog.querySelector('#carrito-error-titulo');
    const descripcion = dialog.querySelector('#carrito-error-descripcion');
    const producto = dialog.querySelector('[data-carrito-error-producto]');
    const solicitadas = dialog.querySelector('[data-carrito-error-solicitadas]');
    const existencias = dialog.querySelector('[data-carrito-error-disponibles]');
    const revisar = dialog.querySelector('[data-carrito-error-revisar]');

    if (titulo instanceof HTMLElement) {
        titulo.textContent = problemaDisponibilidad
            ? 'Disponibilidad insuficiente'
            : 'No se pudo actualizar el carrito';
    }
    if (descripcion instanceof HTMLElement) descripcion.textContent = mensaje;
    if (producto instanceof HTMLElement) producto.textContent = nombre;
    if (solicitadas instanceof HTMLElement) solicitadas.textContent = cantidadSolicitada;
    if (existencias instanceof HTMLElement) existencias.textContent = disponibles;
    if (revisar instanceof HTMLAnchorElement && detalle?.dataset.producto) {
        revisar.href = `/catalogo/${detalle.dataset.producto}`;
    }

    if (!dialog.open) dialog.showModal();
}

function aplicarCarrito(carrito) {
    const contador = document.querySelector('[data-carrito-contador]');
    const numeroContador = contador?.querySelector('span');
    if (numeroContador instanceof HTMLElement) numeroContador.textContent = String(carrito.cantidad);

    const total = document.querySelector('[data-carrito-total]');
    if (total instanceof HTMLElement) total.textContent = formatearBolivianos(carrito.total);
    const subtotalCarrito = document.querySelector('[data-carrito-subtotal]');
    if (subtotalCarrito instanceof HTMLElement) {
        subtotalCarrito.textContent = formatearBolivianos(carrito.total);
    }
    const totalUnidades = document.querySelector('[data-carrito-unidades]');
    if (totalUnidades instanceof HTMLElement) totalUnidades.textContent = String(carrito.cantidad);
    const distintos = document.querySelector('[data-carrito-distintos]');
    if (distintos instanceof HTMLElement) distintos.textContent = String(carrito.items.length);
    const encabezado = document.querySelector('[data-carrito-productos]');
    if (encabezado instanceof HTMLElement) {
        encabezado.textContent = `Productos (${carrito.items.length})`;
    }

    const listado = document.querySelector('[data-carrito-items]');
    if (listado instanceof HTMLElement) {
        const lineasPorId = new Map(carrito.items.map((linea) => [linea.id, linea]));
        listado.querySelectorAll('[data-carrito-item]').forEach((item) => {
            const linea = lineasPorId.get(Number(item.dataset.carritoItem));
            if (!linea) {
                item.remove();
                return;
            }

            item.dataset.estado = linea.estado;
            item.dataset.disponibles = String(linea.disponibles);
            const cantidad = item.querySelector('[data-cantidad]');
            if (cantidad instanceof HTMLInputElement) cantidad.value = String(linea.cantidad);
            const precio = item.querySelector('[data-precio]');
            if (precio instanceof HTMLElement) precio.textContent = formatearBolivianos(linea.precio);
            const subtotal = item.querySelector('[data-subtotal]');
            if (subtotal instanceof HTMLElement) {
                subtotal.textContent = formatearBolivianos(linea.subtotal);
            }

            const disponibilidad = item.querySelector('[data-linea-mensaje]');
            if (disponibilidad instanceof HTMLElement) {
                disponibilidad.textContent = linea.estado === 'disponible'
                    ? `●  ${linea.disponibles} en total`
                    : 'Sin existencias';
                disponibilidad.classList.toggle('bg-emerald-100', linea.estado === 'disponible');
                disponibilidad.classList.toggle('text-emerald-800', linea.estado === 'disponible');
                disponibilidad.classList.toggle('bg-red-100', linea.estado === 'agotado' || linea.estado === 'inactiva');
                disponibilidad.classList.toggle('text-red-800', linea.estado === 'agotado' || linea.estado === 'inactiva');
            }

            const detalle = item.querySelector('[data-linea-detalle]');
            if (detalle instanceof HTMLElement) {
                detalle.textContent = linea.mensaje;
                detalle.hidden = linea.mensaje === '';
            }
        });

        if (carrito.items.length === 0) {
            const plantilla = document.querySelector('[data-carrito-vacio-template]');
            if (plantilla instanceof HTMLTemplateElement) {
                document.querySelector('[data-carrito-layout]')?.remove();
                document.querySelector('[data-carrito-recomendaciones]')?.remove();
                document.querySelector('[data-carrito]')?.append(plantilla.content.cloneNode(true));
            }
        }
    }
}

function formatearBolivianos(valor) {
    return new Intl.NumberFormat('es-BO', { minimumFractionDigits: 0, maximumFractionDigits: 2 })
        .format(Number(valor));
}

document.querySelectorAll('[data-catalogo-form]').forEach((form) => {
    const modo = form.dataset.modo;
    const nombre = form.querySelector('[data-producto-nombre]');
    const sugerencias = form.querySelector('[data-producto-sugerencias]');
    const seleccionado = form.querySelector('[data-producto-seleccionado]');
    const categoria = form.querySelector('[data-producto-categoria]');
    const modelo = form.querySelector('[data-producto-modelo]');
    const descripcion = form.querySelector('[data-producto-descripcion]');
    const idExistente = form.querySelector('[data-producto-existente-id]');
    const especificaciones = form.querySelector('[data-especificaciones]');
    const equipos = form.querySelector('[data-compatibilidad]');
    const compatibilidadExistente = form.querySelector('[data-compatibilidad-existente]');
    const plantilla = form.querySelector('[data-campos-por-categoria]');
    let temporizador = null;
    let secuencia = 0;
    let productoSeleccionado = null;

    const mostrarSugerencias = (mostrar) => {
        if (!(sugerencias instanceof HTMLElement)) return;
        sugerencias.classList.toggle('hidden', !mostrar);
        nombre?.setAttribute('aria-expanded', String(mostrar));
    };
    const mostrarProductoSeleccionado = (mostrar) => {
        if (seleccionado instanceof HTMLElement) {
            seleccionado.classList.toggle('hidden', !mostrar);
        }
    };

    const vistaNombre = form.querySelector('[data-preview-nombre]');
    const vistaDetalle = form.querySelector('[data-preview-detalle]');
    const vistaPrecio = form.querySelector('[data-preview-precio]');

    const actualizarVistaArticulo = () => {
        const nombreProducto = (nombre instanceof HTMLInputElement ? nombre.value.trim() : '')
            || form.querySelector('#producto-nombre-lectura')?.value
            || '';
        const nombreVariante = form.querySelector('[name="nombre"]')?.value.trim() || '';
        const calidad = form.querySelector('[name="calidad"]')?.value.trim() || 'Calidad';
        const codigo = form.querySelector('[name="codigo"]')?.value.trim() || 'Código';
        const precio = Number(form.querySelector('[name="precio"]')?.value || 0);

        if (vistaNombre instanceof HTMLElement) {
            vistaNombre.textContent = nombreProducto && nombreVariante
                ? `${nombreProducto} — ${nombreVariante}`
                : nombreProducto || nombreVariante || 'Nombre del artículo';
        }
        if (vistaDetalle instanceof HTMLElement) {
            vistaDetalle.textContent = `${calidad} · ${codigo}`;
        }
        if (vistaPrecio instanceof HTMLElement) {
            vistaPrecio.textContent = `Bs ${precio.toLocaleString('es-BO', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            })}`;
        }
    };

    if (modo !== 'crear' || !(nombre instanceof HTMLInputElement)) {
        form.querySelectorAll('[name="nombre"], [name="calidad"], [name="codigo"], [name="precio"]')
            .forEach((campo) => {
                campo.addEventListener('input', actualizarVistaArticulo);
            });
        actualizarVistaArticulo();

        return;
    }

    const camposPorCategoria = plantilla
        ? JSON.parse(plantilla.content.textContent || '{}')
        : {};
    const valoresIniciales = JSON.parse(
        form.querySelector('[data-valores-especificacion-inicial]')?.content.textContent || '{}',
    );
    const productoInicial = JSON.parse(
        form.querySelector('[data-producto-inicial]')?.content.textContent || 'null',
    );

    const renderizarEspecificaciones = (categoriaId, valores = {}) => {
        if (!(especificaciones instanceof HTMLElement)) {
            return;
        }

        especificaciones.replaceChildren();
        const campos = camposPorCategoria[categoriaId] || [];

        if (campos.length === 0) {
            const vacio = document.createElement('p');
            vacio.className = 'text-xs text-slate-500';
            vacio.textContent = categoriaId
                ? 'Esta categoría no tiene especificaciones configuradas.'
                : 'Selecciona una categoría para mostrar sus campos.';
            especificaciones.append(vacio);
            return;
        }

        campos.forEach((campo) => {
            const contenedor = document.createElement('div');
            const etiqueta = document.createElement('label');
            const id = `especificacion-${campo.id}`;
            etiqueta.htmlFor = id;
            etiqueta.className = 'mb-2 block text-xs font-semibold';
            etiqueta.textContent = `${campo.nombre}${campo.unidad ? ` (${campo.unidad})` : ''}${campo.obligatorio ? ' (obligatorio)' : ''}`;

            let entrada;
            if (campo.tipo_dato === 'BOOLEANO') {
                entrada = document.createElement('select');
                [['', 'Sin especificar'], ['true', 'Sí'], ['false', 'No']].forEach(([valor, texto]) => {
                    const opcion = document.createElement('option');
                    opcion.value = valor;
                    opcion.textContent = texto;
                    entrada.append(opcion);
                });
            } else {
                entrada = document.createElement('input');
                entrada.type = {
                    ENTERO: 'number',
                    DECIMAL: 'number',
                    FECHA: 'date',
                }[campo.tipo_dato] || 'text';
                if (campo.tipo_dato === 'ENTERO') entrada.step = '1';
                if (campo.tipo_dato === 'DECIMAL') entrada.step = 'any';
            }

            entrada.id = id;
            entrada.name = `especificaciones[${campo.id}]`;
            entrada.value = valores[campo.id] || '';
            entrada.className = 'h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20';
            contenedor.append(etiqueta, entrada);
            especificaciones.append(contenedor);
        });
    };

    const habilitarModoNuevo = () => {
        productoSeleccionado = null;
        idExistente.value = '';
        form.action = form.dataset.createAction;
        nombre.name = 'producto[nombre]';

        if (categoria instanceof HTMLSelectElement) {
            categoria.name = 'producto[id_categoria_producto]';
            categoria.required = true;
            categoria.disabled = false;
        }
        if (modelo instanceof HTMLInputElement) {
            modelo.name = 'producto[modelo]';
            modelo.readOnly = false;
        }
        if (descripcion instanceof HTMLTextAreaElement) {
            descripcion.name = 'producto[descripcion]';
            descripcion.readOnly = false;
        }
        if (equipos instanceof HTMLFieldSetElement) {
            equipos.hidden = false;
            equipos.querySelectorAll('input').forEach((checkbox) => {
                checkbox.disabled = false;
            });
        }
        if (compatibilidadExistente instanceof HTMLElement) compatibilidadExistente.hidden = true;
        if (seleccionado instanceof HTMLElement) {
            mostrarProductoSeleccionado(false);
            seleccionado.textContent = '';
        }
        nombre.readOnly = false;
        renderizarEspecificaciones(categoria?.value || '');
    };

    const elegirProducto = (producto, valores = {}) => {
        productoSeleccionado = producto;
        idExistente.value = String(producto.id);
        form.action = form.dataset.existingActionTemplate.replace('__PRODUCTO__', producto.id);
        nombre.value = producto.nombre;
        nombre.readOnly = false;
        nombre.removeAttribute('name');

        if (categoria instanceof HTMLSelectElement) {
            categoria.value = String(producto.id_categoria_producto);
            categoria.removeAttribute('name');
            categoria.required = false;
            categoria.disabled = true;
        }
        if (modelo instanceof HTMLInputElement) {
            modelo.value = producto.modelo || '';
            modelo.removeAttribute('name');
            modelo.readOnly = true;
        }
        if (descripcion instanceof HTMLTextAreaElement) {
            descripcion.value = producto.descripcion || '';
            descripcion.removeAttribute('name');
            descripcion.readOnly = true;
        }
        if (equipos instanceof HTMLFieldSetElement) {
            equipos.hidden = true;
            equipos.querySelectorAll('input').forEach((checkbox) => {
                checkbox.disabled = true;
            });
        }
        if (compatibilidadExistente instanceof HTMLElement) {
            compatibilidadExistente.hidden = false;
        }
        if (seleccionado instanceof HTMLElement) {
            seleccionado.textContent = `Se agregará una variante a «${producto.nombre}». Los datos compartidos y compatibilidades no cambiarán.`;
            mostrarProductoSeleccionado(true);
        }
        mostrarSugerencias(false);
        renderizarEspecificaciones(String(producto.id_categoria_producto), valores);
        actualizarVistaArticulo();
    };

    categoria?.addEventListener('change', () => {
        renderizarEspecificaciones(categoria.value, valoresIniciales);
    });

    if (productoInicial) {
        elegirProducto(productoInicial, valoresIniciales);
    } else {
        renderizarEspecificaciones(categoria?.value || '', valoresIniciales);
    }

    nombre.addEventListener('input', () => {
        const texto = nombre.value.trim();
        const version = ++secuencia;
        window.clearTimeout(temporizador);
        habilitarModoNuevo();

        if (sugerencias instanceof HTMLElement) {
            sugerencias.replaceChildren();
            mostrarSugerencias(false);
        }

        if (texto.length < 2) return;

        temporizador = window.setTimeout(async () => {
            try {
                const url = new URL(form.dataset.sugerenciasUrl, window.location.origin);
                url.searchParams.set('nombre', texto);
                const respuesta = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!respuesta.ok) return;
                const productos = await respuesta.json();
                if (version !== secuencia || nombre.value.trim() !== texto) return;

                sugerencias.replaceChildren();
                if (productos.length > 0) {
                    const titulo = document.createElement('li');
                    titulo.className = 'px-3 pb-1 pt-2 text-[10px] font-semibold uppercase tracking-wide text-slate-500';
                    titulo.textContent = 'Coincidencias existentes';
                    sugerencias.append(titulo);
                }
                productos.forEach((producto) => {
                    const opcion = document.createElement('li');
                    const boton = document.createElement('button');
                    boton.type = 'button';
                    boton.role = 'option';
                    boton.className = 'w-full rounded-md px-3 py-2 text-left hover:bg-blue-50 focus:bg-blue-50 focus:outline-none';

                    const nombreProducto = document.createElement('span');
                    nombreProducto.className = 'block text-xs font-semibold text-slate-900';
                    nombreProducto.textContent = producto.nombre;

                    const detalleProducto = document.createElement('span');
                    detalleProducto.className = 'mt-1 block text-[11px] text-slate-500';
                    detalleProducto.textContent = [
                        producto.modelo ? `Modelo ${producto.modelo}` : null,
                        `Categoría ${producto.categoria}`,
                    ].filter(Boolean).join(' · ');

                    const seleccionarTexto = document.createElement('span');
                    seleccionarTexto.className = 'mt-2 block text-xs font-semibold text-blue-700';
                    seleccionarTexto.textContent = 'Seleccionar producto →';
                    boton.append(nombreProducto, detalleProducto, seleccionarTexto);
                    boton.addEventListener('click', () => elegirProducto(producto));
                    opcion.append(boton);
                    sugerencias.append(opcion);
                });
                mostrarSugerencias(productos.length > 0);
            } catch {
                if (version === secuencia) {
                    mostrarSugerencias(false);
                }
            }
        }, 500);
    });

    document.addEventListener('click', (event) => {
        if (sugerencias instanceof HTMLElement
            && !sugerencias.contains(event.target)
            && event.target !== nombre) {
            mostrarSugerencias(false);
        }
    });

    form.addEventListener('submit', (event) => {
        if (productoSeleccionado) {
            if (categoria instanceof HTMLSelectElement) categoria.disabled = false;
        }
        const input = form.querySelector('[data-imagenes-input]');
        const existentes = Number(form.querySelector('[data-imagenes-conteo]')?.textContent.match(/\d+/)?.[0] || 0);
        if (input instanceof HTMLInputElement && input.files && existentes + input.files.length > 5) {
            event.preventDefault();
            window.alert('Cada variante puede tener como máximo cinco fotografías.');
        }
    });

    form.querySelectorAll('[name="nombre"], [name="calidad"], [name="codigo"], [name="precio"]')
        .forEach((campo) => {
            campo.addEventListener('input', actualizarVistaArticulo);
        });

    nombre.addEventListener('input', actualizarVistaArticulo);
    actualizarVistaArticulo();

    if (equipos instanceof HTMLFieldSetElement) {
        const buscarEquipo = equipos.querySelector('[data-equipo-buscar]');
        const listaEquipos = equipos.querySelector('[data-equipo-lista]');
        const chips = equipos.querySelector('[data-equipo-seleccionados]');

        const actualizarEquipos = () => {
            if (!(chips instanceof HTMLElement)) return;
            chips.replaceChildren();

            equipos.querySelectorAll('input[name="compatibilidad[]"]:checked').forEach((checkbox) => {
                const etiqueta = checkbox.closest('label');
                const nombreEquipo = etiqueta?.querySelector('[data-equipo-nombre]')?.textContent?.trim();
                if (!nombreEquipo) return;

                const chip = document.createElement('span');
                chip.className = 'inline-flex items-center gap-2 rounded-full bg-blue-50 px-3 py-2 text-[11px] text-blue-700';
                const texto = document.createElement('span');
                texto.textContent = nombreEquipo;
                const quitar = document.createElement('button');
                quitar.type = 'button';
                quitar.className = 'font-bold focus:outline-2 focus:outline-offset-2 focus:outline-blue-600';
                quitar.setAttribute('aria-label', `Quitar ${nombreEquipo}`);
                quitar.textContent = '×';
                quitar.addEventListener('click', () => {
                    checkbox.checked = false;
                    checkbox.dispatchEvent(new Event('change', { bubbles: true }));
                });
                chip.append(texto, quitar);
                chips.append(chip);
            });
        };

        buscarEquipo?.addEventListener('input', () => {
            const texto = buscarEquipo.value.trim().toLocaleLowerCase();
            listaEquipos?.querySelectorAll('[data-equipo-opcion]').forEach((opcion) => {
                opcion.hidden = !opcion.textContent.toLocaleLowerCase().includes(texto);
            });
        });
        equipos.querySelectorAll('input[name="compatibilidad[]"]').forEach((checkbox) => {
            checkbox.addEventListener('change', actualizarEquipos);
        });
        actualizarEquipos();
    }
});

document.querySelectorAll('[data-imagenes-input]').forEach((input) => {
    if (!(input instanceof HTMLInputElement)) return;

    const preview = input.form?.querySelector('[data-imagenes-preview]');
    const contador = input.form?.querySelector('[data-imagenes-conteo]');
    const imagenPrincipal = input.form?.querySelector('[data-imagen-principal]');
    let urlsPreview = [];

    const actualizarContador = () => {
        if (!(contador instanceof HTMLElement)) return;
        const existentes = Number(contador.dataset.imagenesExistentes || 0);
        const eliminadas = input.form?.querySelectorAll('[name="imagenes_eliminar[]"]:checked').length || 0;
        const agregadas = input.files?.length || 0;
        contador.textContent = `${existentes - eliminadas + agregadas} de 5 fotografías`;
    };

    input.addEventListener('change', () => {
        if (!(preview instanceof HTMLElement)) return;
        preview.replaceChildren();
        urlsPreview.forEach((url) => URL.revokeObjectURL(url));
        urlsPreview = Array.from(input.files || []).map((archivo) => URL.createObjectURL(archivo));

        if (imagenPrincipal instanceof HTMLElement) {
            imagenPrincipal.replaceChildren();
            const archivoPrincipal = input.files?.[0];

            if (archivoPrincipal && urlsPreview[0]) {
                const imagen = document.createElement('img');
                imagen.src = urlsPreview[0];
                imagen.alt = `Vista previa: ${archivoPrincipal.name}`;
                imagen.className = 'size-full object-contain';
                imagenPrincipal.append(imagen);
            } else {
                const placeholder = document.createElement('span');
                placeholder.className = 'text-xs text-slate-400';
                placeholder.textContent = 'Vista previa de la fotografía';
                imagenPrincipal.append(placeholder);
            }
        }

        Array.from(input.files || []).forEach((archivo, indice) => {
            if (!archivo.type.startsWith('image/')) return;
            const imagen = document.createElement('img');
            imagen.src = urlsPreview[indice];
            imagen.alt = `Vista previa: ${archivo.name}`;
            imagen.className = 'aspect-square w-full rounded-lg border border-slate-200 object-contain';
            preview.append(imagen);
        });
        actualizarContador();
    });

    input.form?.querySelectorAll('[name="imagenes_eliminar[]"]').forEach((checkbox) => {
        checkbox.addEventListener('change', actualizarContador);
    });

    actualizarContador();
});

document.querySelectorAll('[data-admin-search-form]').forEach((form) => {
    if (!(form instanceof HTMLFormElement)) return;

    const input = form.querySelector('[data-admin-search-input]');
    const status = form.querySelector('[data-admin-search-status]');
    const tipo = form.dataset.adminSearchForm;
    const tipoResultado = {
        categorias: ['categoría', 'categorías'],
        campos: ['campo', 'campos'],
        equipos: ['equipo', 'equipos'],
        marcas: ['marca', 'marcas'],
        personal: ['cuenta de personal', 'cuentas de personal'],
        configuracion: ['variante', 'variantes'],
    }[tipo] || [tipo, tipo];
    let temporizador = null;
    let secuencia = 0;

    if (!(input instanceof HTMLInputElement) || !(status instanceof HTMLElement)) return;

    const submit = form.querySelector('[data-admin-search-submit]');
    if (submit instanceof HTMLElement) submit.classList.add('hidden');

    const actualizarUrl = (url = null) => {
        const destino = url || new URL(form.action, window.location.origin);

        if (!url) {
            destino.search = new URLSearchParams(new FormData(form)).toString();
        }

        const destinoHistorial = `${destino.pathname}${destino.search}${destino.hash}`;
        const urlActual = `${window.location.pathname}${window.location.search}${window.location.hash}`;

        if (destinoHistorial !== urlActual) {
            window.history.pushState({}, '', destinoHistorial);
        }
    };

    const buscar = async (version, urlDestino = null, actualizarHistorial = true) => {
        const selector = `[data-admin-search-results="${tipo}"]`;
        const resultadosActuales = document.querySelector(selector);
        const url = urlDestino || new URL(form.action, window.location.origin);

        if (!urlDestino) {
            url.search = new URLSearchParams(new FormData(form)).toString();
        }

        if (resultadosActuales instanceof HTMLElement) {
            resultadosActuales.setAttribute('aria-busy', 'true');
        }
        status.setAttribute('role', 'status');
        status.classList.remove('text-red-700');
        status.classList.add('text-slate-500');
        status.textContent = 'Buscando...';

        try {
            const respuesta = await fetch(url, {
                headers: {
                    Accept: 'text/html',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (!respuesta.ok) {
                throw new Error('La búsqueda no pudo completarse.');
            }

            const html = await respuesta.text();

            if (version !== secuencia) return;

            const documento = new DOMParser().parseFromString(html, 'text/html');
            const resultadosNuevos = documento.querySelector(selector);
            const resultadosVisibles = document.querySelector(selector);

            if (!(resultadosNuevos instanceof HTMLElement)
                || !(resultadosVisibles instanceof HTMLElement)) {
                throw new Error('La respuesta no contiene resultados de búsqueda.');
            }

            const cantidad = Number(resultadosNuevos.dataset.resultCount || 0);
            resultadosVisibles.removeAttribute('aria-busy');
            resultadosVisibles.replaceWith(resultadosNuevos);
            status.classList.remove('text-red-700');
            status.classList.add('text-slate-500');
            status.textContent = cantidad === 0
                ? `No se encontraron ${tipoResultado[1]}.`
                : `Se encontraron ${cantidad} ${cantidad === 1
                    ? tipoResultado[0]
                    : tipoResultado[1]}.`;

            if (actualizarHistorial) {
                actualizarUrl(url);
            }
        } catch {
            if (version !== secuencia) return;

            document.querySelector(selector)?.removeAttribute('aria-busy');
            status.setAttribute('role', 'alert');
            status.classList.remove('text-slate-500');
            status.classList.add('text-red-700');
            status.textContent = 'No se pudo actualizar la búsqueda. Intenta de nuevo.';
        }
    };

    const programarBusqueda = () => {
        window.clearTimeout(temporizador);
        secuencia += 1;
        status.setAttribute('role', 'status');
        status.classList.remove('text-red-700');
        status.classList.add('text-slate-500');
        status.textContent = 'La búsqueda se actualizará tras 0.5 segundos de inactividad.';

        const version = secuencia;
        temporizador = window.setTimeout(() => buscar(version), 500);
    };

    input.addEventListener('input', programarBusqueda);
    document.addEventListener('change', (evento) => {
        const filtro = evento.target;

        const filtroAdmitido = filtro instanceof HTMLSelectElement
            || (filtro instanceof HTMLInputElement && filtro.type === 'radio');

        if (!filtroAdmitido
            || filtro.form !== form
            || !filtro.matches('[data-admin-search-filter]')) {
            return;
        }

        window.clearTimeout(temporizador);
        secuencia += 1;
        buscar(secuencia);
    });

    document.addEventListener('click', (evento) => {
        if (!(evento.target instanceof Element)) return;

        const enlace = evento.target.closest(
            `[data-admin-search-results="${tipo}"] a[href]`,
        );

        if (!(enlace instanceof HTMLAnchorElement)) return;

        const url = new URL(enlace.href, window.location.origin);
        const accion = new URL(form.action, window.location.origin);

        if (url.origin !== window.location.origin
            || url.pathname !== accion.pathname
            || !url.searchParams.has('page')) {
            return;
        }

        evento.preventDefault();
        window.clearTimeout(temporizador);
        secuencia += 1;
        buscar(secuencia, url);
    });

    form.addEventListener('submit', (evento) => {
        evento.preventDefault();
        programarBusqueda();
    });

    window.addEventListener('popstate', () => {
        const url = new URL(window.location.href);
        const accion = new URL(form.action, window.location.origin);

        if (url.origin !== accion.origin || url.pathname !== accion.pathname) return;

        const pestana = Array.from(form.elements)
            .find((control) => control instanceof HTMLInputElement && control.name === 'tab');

        if (pestana instanceof HTMLInputElement
            && url.searchParams.get('tab') !== pestana.value) {
            window.location.reload();
            return;
        }

        Array.from(form.elements).forEach((control) => {
            if (!(control instanceof HTMLInputElement)
                && !(control instanceof HTMLSelectElement)) {
                return;
            }

            if (control.name === '') return;

            const valor = url.searchParams.get(control.name);

            if (control instanceof HTMLSelectElement) {
                control.value = valor ?? (control.name === 'por_pagina' ? '10' : 'todos');
                return;
            }

            if (control.type !== 'hidden') {
                control.value = valor ?? '';
            }
        });

        window.clearTimeout(temporizador);
        secuencia += 1;
        buscar(secuencia, url, false);
    });
});

document.querySelectorAll('[data-inventario-listado]').forEach((listado) => {
    const obtenerFormulario = () => listado.querySelector('[data-inventario-filtros]');
    const estado = document.querySelector('[data-inventario-estado]');
    let temporizador = null;
    let secuencia = 0;

    if (!(obtenerFormulario() instanceof HTMLFormElement)
        || !(estado instanceof HTMLElement)) {
        return;
    }

    const urlDesdeFiltros = () => {
        const formulario = obtenerFormulario();

        if (!(formulario instanceof HTMLFormElement)) {
            return new URL(window.location.href);
        }

        const url = new URL(formulario.action, window.location.origin);
        new FormData(formulario).forEach((valor, clave) => {
            const texto = String(valor).trim();

            if (texto !== '') {
                url.searchParams.set(clave, texto);
            } else {
                url.searchParams.delete(clave);
            }
        });
        url.searchParams.delete('page');

        return url;
    };

    const ocultarAplicarSinJavaScript = () => {
        const boton = listado.querySelector('[data-inventario-aplicar]');

        if (boton instanceof HTMLElement) {
            boton.classList.add('hidden');
        }
    };

    const actualizarListado = async (url, agregarHistorial = true, conservarFoco = false) => {
        const version = ++secuencia;
        const activo = conservarFoco ? document.activeElement : null;
        const idActivo = activo instanceof HTMLElement ? activo.id : '';
        const inicioSeleccion = activo instanceof HTMLInputElement
            ? activo.selectionStart
            : null;

        listado.setAttribute('aria-busy', 'true');
        estado.setAttribute('role', 'status');
        estado.textContent = 'Actualizando inventario…';

        try {
            const respuesta = await fetch(url, {
                credentials: 'same-origin',
                headers: {
                    Accept: 'text/html',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!respuesta.ok) {
                throw new Error('No se pudo actualizar el inventario.');
            }

            const documento = new DOMParser().parseFromString(
                await respuesta.text(),
                'text/html',
            );
            const nuevoListado = documento.querySelector('[data-inventario-listado]');

            if (!(nuevoListado instanceof HTMLElement) || version !== secuencia) {
                return;
            }

            listado.innerHTML = nuevoListado.innerHTML;
            ocultarAplicarSinJavaScript();

            if (agregarHistorial) {
                window.history.pushState({}, '', url);
            }

            estado.setAttribute('role', 'status');
            estado.textContent = 'Inventario actualizado.';

            if (conservarFoco && idActivo) {
                const reemplazo = document.getElementById(idActivo);

                if (reemplazo instanceof HTMLElement) {
                    reemplazo.focus();

                    if (reemplazo instanceof HTMLInputElement && inicioSeleccion !== null) {
                        reemplazo.setSelectionRange(inicioSeleccion, inicioSeleccion);
                    }
                }
            }
        } catch {
            if (version === secuencia) {
                estado.setAttribute('role', 'alert');
                estado.textContent = 'No se pudo actualizar el inventario. Intenta de nuevo.';
            }
        } finally {
            if (version === secuencia) {
                listado.removeAttribute('aria-busy');
            }
        }
    };

    ocultarAplicarSinJavaScript();

    listado.addEventListener('input', (evento) => {
        if (!(evento.target instanceof HTMLInputElement)
            || !evento.target.matches('[data-inventario-buscar]')) {
            return;
        }

        window.clearTimeout(temporizador);
        secuencia += 1;
        estado.setAttribute('role', 'status');
        estado.textContent = 'La búsqueda se actualizará tras 0.5 segundos de inactividad.';
        temporizador = window.setTimeout(() => {
            actualizarListado(urlDesdeFiltros(), true, true);
        }, 500);
    });

    listado.addEventListener('change', (evento) => {
        if (!(evento.target instanceof HTMLSelectElement)
            || (!evento.target.matches('[data-inventario-filtro]')
                && evento.target.name !== 'por_pagina')) {
            return;
        }

        window.clearTimeout(temporizador);
        actualizarListado(urlDesdeFiltros(), true, true);
    });

    listado.addEventListener('submit', (evento) => {
        if (evento.target !== obtenerFormulario()) return;

        evento.preventDefault();
        window.clearTimeout(temporizador);
        actualizarListado(urlDesdeFiltros(), true, true);
    });

    listado.addEventListener('click', (evento) => {
        if (!(evento.target instanceof Element)) return;

        const enlace = evento.target.closest('[data-inventario-paginacion] a[href]');

        if (!(enlace instanceof HTMLAnchorElement)) return;

        const destino = new URL(enlace.href, window.location.origin);

        if (destino.origin !== window.location.origin
            || destino.pathname !== window.location.pathname) {
            return;
        }

        evento.preventDefault();
        window.clearTimeout(temporizador);
        actualizarListado(destino);
    });

    window.addEventListener('popstate', () => {
        window.clearTimeout(temporizador);
        actualizarListado(new URL(window.location.href), false);
    });
});

document.querySelectorAll('[data-inventario-movimiento]').forEach((formulario) => {
    if (!(formulario instanceof HTMLFormElement)) return;

    const campos = [...formulario.querySelectorAll('[data-inventario-campo]')];
    const resultado = formulario.querySelector('[data-inventario-stock-resultante]');
    const resumen = formulario.querySelector('[data-inventario-resumen]');
    const ingresoVendible = formulario.querySelector('[data-inventario-ingreso-vendible]');
    const numeroMovimientos = formulario.querySelector('[data-inventario-numero-movimientos]');
    const validacion = formulario.querySelector('[data-inventario-validacion]');
    const boton = formulario.querySelector('[data-inventario-confirmar]');

    if (campos.length !== 4
        || !(resultado instanceof HTMLElement)
        || !(resumen instanceof HTMLElement)
        || !(ingresoVendible instanceof HTMLElement)
        || !(numeroMovimientos instanceof HTMLElement)
        || !(validacion instanceof HTMLElement)
        || !(boton instanceof HTMLButtonElement)) {
        return;
    }

    const actualizarPrevisualizacion = () => {
        const cantidades = Object.fromEntries(campos.map((campo) => [
            campo.dataset.inventarioCampo,
            campo.value === '' ? NaN : Number(campo.value),
        ]));
        const stock = Number(formulario.dataset.stockActual || 0);
        const disponible = Number(formulario.dataset.disponible || 0);
        const qrVencido = formulario.dataset.qrVencido === 'true';
        const { unidades_recibidas: recibidas, danadas_entrega: danadas, ajuste, merma_existente: merma } = cantidades;
        const enterosValidos = campos.every((campo) => campo.validity.valid)
            && Object.values(cantidades).every((valor) => Number.isSafeInteger(valor));
        const danadasValidas = enterosValidos && recibidas >= 0 && danadas >= 0 && danadas <= recibidas;
        const hayMovimiento = enterosValidos && Object.values(cantidades).some((valor) => valor !== 0);
        const disminucion = merma + Math.max(0, -ajuste);
        const stockResultante = stock + recibidas - danadas + ajuste - merma;
        const movimientos = [
            recibidas !== 0,
            danadas !== 0,
            ajuste !== 0,
            merma !== 0,
        ].filter(Boolean).length;
        const valido = enterosValidos
            && danadasValidas
            && hayMovimiento
            && stockResultante >= Number(formulario.dataset.qrPendiente || 0)
            && stockResultante <= 2147483647
            && disminucion <= disponible
            && (!qrVencido || disminucion === 0);
        const mensajeValidacion = !enterosValidos
            ? 'Completa cada campo con un número entero dentro del rango permitido.'
            : danadas > recibidas
                ? 'Las unidades dañadas no pueden superar las unidades recibidas.'
                : !hayMovimiento
                    ? 'Ingresa al menos un movimiento distinto de cero.'
                    : qrVencido && disminucion > 0
                        ? 'Hay un QR vencido pendiente de conciliación; no se permiten disminuciones.'
                        : disminucion > disponible
                            ? 'La merma y el ajuste negativo superan la disponibilidad anterior.'
                            : stockResultante < Number(formulario.dataset.qrPendiente || 0)
                                ? 'El resultado dejaría unidades comprometidas sin stock.'
                                : stockResultante > 2147483647
                                    ? 'El resultado supera el límite máximo de stock.'
                                    : '';

        ingresoVendible.textContent = `Ingreso vendible de esta entrega: ${
            enterosValidos && danadas <= recibidas ? recibidas - danadas : '—'
        } unidades`;
        resultado.textContent = valido ? `${stockResultante} unidades` : 'Revisa los valores ingresados';
        resumen.textContent = `${stock} + ${recibidas || 0} − ${danadas || 0} + ${ajuste || 0} − ${merma || 0} = ${
            valido ? stockResultante : '—'
        }`;
        numeroMovimientos.textContent = `${movimientos} movimiento${movimientos === 1 ? '' : 's'} se ${
            movimientos === 1 ? 'creará' : 'crearán'
        }.`;
        validacion.textContent = mensajeValidacion;
        boton.disabled = !valido;
    };

    campos.forEach((campo) => campo.addEventListener('input', actualizarPrevisualizacion));
    actualizarPrevisualizacion();

    formulario.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        if (boton.disabled) return;

        boton.disabled = true;
        boton.textContent = 'Guardando…';

        try {
            const respuesta = await fetch(formulario.action, {
                method: 'POST',
                body: new FormData(formulario),
                credentials: 'same-origin',
                headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const html = await respuesta.text();
            const documento = new DOMParser().parseFromString(html, 'text/html');
            const nuevoListado = documento.querySelector('[data-inventario-listado]');
            const formularioConErrores = documento.querySelector('#dialog-movimiento-inventario');
            const listado = document.querySelector('[data-inventario-listado]');
            const url = new URL(respuesta.url, window.location.origin);

            if (formularioConErrores) {
                const mensaje = formularioConErrores.querySelector('[role="alert"]')?.textContent?.trim();
                throw new Error(mensaje || 'Revisa los datos ingresados antes de guardar.');
            }

            if (!respuesta.ok || !nuevoListado || !listado) {
                const mensaje = documento.querySelector('[role="alert"]')?.textContent?.trim();
                throw new Error(mensaje || 'No se pudieron guardar los movimientos.');
            }

            listado.innerHTML = nuevoListado.innerHTML;
            window.history.pushState({}, '', url);
            const estado = document.querySelector('[data-inventario-estado]');
            if (estado instanceof HTMLElement) {
                estado.setAttribute('role', 'status');
                estado.textContent = 'Movimientos guardados correctamente. Inventario actualizado.';
            }
            document.querySelector('#dialog-movimiento-inventario')?.remove();
        } catch (error) {
            const estado = formulario.querySelector('[data-inventario-error]');
            if (estado instanceof HTMLElement) {
                estado.textContent = error instanceof Error
                    ? error.message
                    : 'No se pudieron guardar los movimientos.';
                estado.hidden = false;
            }
            boton.disabled = false;
            boton.textContent = 'Guardar movimientos';
        }
    });
});
