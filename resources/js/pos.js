document.documentElement.classList.remove('no-js');
document.documentElement.classList.add('js');

const productos = document.getElementById('pos-productos');
const paginacion = document.getElementById('pos-paginacion');
const ticket = document.getElementById('pos-ticket');
const busqueda = document.getElementById('pos-buscar');
const categoria = document.getElementById('pos-categoria');
const formularioBusqueda = busqueda?.form;
const estadoProductos = document.getElementById('pos-productos-estado');
const clienteInput = document.getElementById('pos-cliente');
const estadoCliente = document.getElementById('pos-cliente-estado');
const clienteForm = document.getElementById('pos-cliente-form');
const metodoForm = document.getElementById('pos-metodo-form');
const ventaForm = document.getElementById('pos-venta-form');
const stockOverlay = document.getElementById('pos-stock-overlay');
const saleReviewOverlay = document.getElementById('pos-sale-review-overlay');
const saleReviewContent = document.querySelector('[data-pos-sale-review-content]');
const saleReviewError = document.querySelector('[data-pos-sale-review-error]');
const saleReviewQrConfirmation = document.querySelector('[data-pos-review-qr-confirmation]');
const saleReviewQrCheckbox = document.querySelector('[data-pos-review-qr-confirmed]');
const pagoConfirmado = document.getElementById('pos-confirmar-pago');
const metodoSeleccionado = () => metodoForm?.querySelector('[name="metodo_pago"]:checked');

if (productos && paginacion && ticket && busqueda && categoria) {
    const filtroFallback = document.querySelector('[data-pos-search-submit]');
    filtroFallback?.setAttribute('hidden', '');
    metodoForm?.querySelector('.pos-method-submit')?.setAttribute('hidden', '');
    pagoConfirmado?.setAttribute('disabled', '');

    let temporizadorBusqueda;
    let secuenciaBusqueda = 0;
    let paginaActual = Number(new URLSearchParams(window.location.search).get('page') || 1);
    let temporizadorCliente;
    let secuenciaCliente = 0;
    let restaurarFocoModal = null;
    let confirmacionVentaEnCurso = false;
    let envioVentaEnCurso = false;

    const parametros = () => {
        const query = new URLSearchParams();
        if (busqueda.value.trim()) query.set('buscar', busqueda.value.trim());
        if (categoria.value) query.set('categoria', categoria.value);
        if (paginaActual > 1) query.set('page', String(paginaActual));
        return query;
    };

    const actualizarUrlBusqueda = (query) => {
        const url = new URL(window.location.href);
        url.search = query.toString();
        window.history.replaceState({}, '', url);
    };

    const cargarProductos = async () => {
        const version = ++secuenciaBusqueda;
        const query = parametros();
        productos.setAttribute('aria-busy', 'true');
        if (estadoProductos) estadoProductos.textContent = 'Buscando productos…';

        try {
            const respuesta = await fetch(`/vendedor/pos/productos?${query}`, {
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const resultado = await respuesta.json();
            if (!respuesta.ok || version !== secuenciaBusqueda) {
                throw new Error(resultado.message || 'No se pudo completar la búsqueda.');
            }
            productos.innerHTML = resultado.html;
            paginacion.innerHTML = resultado.pagination;
            actualizarUrlBusqueda(query);
            if (estadoProductos) {
                estadoProductos.textContent = resultado.cantidad
                    ? `${resultado.total} productos encontrados. Página ${resultado.pagina} de ${resultado.ultimaPagina}.`
                    : 'No se encontraron productos.';
            }
        } catch (error) {
            if (version === secuenciaBusqueda && estadoProductos) {
                estadoProductos.textContent = error instanceof Error
                    ? error.message
                    : 'No se pudo actualizar la búsqueda. Inténtalo nuevamente.';
            }
        } finally {
            if (version === secuenciaBusqueda) productos.removeAttribute('aria-busy');
        }
    };

    const programarBusqueda = () => {
        window.clearTimeout(temporizadorBusqueda);
        paginaActual = 1;
        temporizadorBusqueda = window.setTimeout(cargarProductos, 500);
    };

    const abrirModal = (modal) => {
        if (!(modal instanceof HTMLElement)) return;
        restaurarFocoModal = document.activeElement instanceof HTMLElement
            ? document.activeElement
            : null;
        modal.hidden = false;
        modal.querySelector('button, input')?.focus();
    };

    const cerrarModal = (modal) => {
        if (!(modal instanceof HTMLElement)) return;
        modal.hidden = true;
        restaurarFocoModal?.focus();
        restaurarFocoModal = null;
    };

    const mostrarDisponibilidadInsuficiente = (mensaje, formulario = null) => {
        const tarjeta = formulario?.closest('.pos-product-card');
        const linea = formulario?.closest('.pos-ticket-line');
        const nombre = tarjeta?.querySelector('h3')?.textContent?.trim()
            || linea?.querySelector('.pos-ticket-name')?.textContent?.trim()
            || 'Artículo del ticket';
        const detalle = tarjeta?.querySelector('.pos-product-detail')?.textContent?.trim()
            || linea?.querySelector('.pos-ticket-detail')?.textContent?.trim();
        const solicitud = formulario?.querySelector('[name="cantidad"]')?.value || '1';
        const disponible = mensaje.match(/(?:quedan|disponibles?\s*:?)\s*(\d+)/i)?.[1]
            || mensaje.match(/hay\s*(\d+)\s*disponibles?/i)?.[1]
            || 'Verificar';
        const nombreProducto = document.getElementById('pos-stock-product');
        const cantidades = document.getElementById('pos-stock-quantities');
        const descripcion = document.getElementById('pos-stock-description');

        if (nombreProducto) nombreProducto.textContent = detalle
            ? `${nombre} — ${detalle}`
            : nombre;
        if (cantidades) cantidades.textContent = `Solicitadas: ${solicitud} · Disponibles: ${disponible}`;
        if (descripcion) {
            descripcion.textContent = mensaje || 'No hay unidades disponibles para completar el ticket.';
        }
        abrirModal(stockOverlay);
    };

    const manejarErrorTicket = (mensaje, formulario) => {
        if (/stock|disponib|conciliar|revisi[oó]n/i.test(mensaje)) {
            mostrarDisponibilidadInsuficiente(mensaje, formulario);
            return;
        }
        if (formulario === clienteForm && estadoCliente) {
            estadoCliente.textContent = mensaje;
            estadoCliente.classList.add('pos-client-status--error');
        } else if (estadoProductos) {
            estadoProductos.textContent = mensaje;
        }
    };

    const enviarFormularioTicket = async (formulario) => {
        const boton = formulario.querySelector('button[type="submit"]');
        if (boton) boton.disabled = true;
        ticket.setAttribute('aria-busy', 'true');

        try {
            const respuesta = await fetch(formulario.action, {
                method: 'POST',
                body: new FormData(formulario),
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const resultado = await respuesta.json();
            if (!respuesta.ok || !resultado.ticket) {
                const mensaje = Object.values(resultado.errors || {}).flat()[0]
                    || resultado.message
                    || 'No se pudo actualizar el ticket.';
                throw new Error(mensaje);
            }

            ticket.innerHTML = resultado.ticket;
            if (saleReviewContent && resultado.revisionVenta) {
                saleReviewContent.innerHTML = resultado.revisionVenta;
            }
            const revision = ventaForm?.querySelector('[name="revision"]');
            const nonce = ventaForm?.querySelector('[name="nonce"]');
            const total = document.querySelector('[data-pos-total]');
            const submitVenta = ventaForm?.querySelector('button[type="submit"]');
            if (revision instanceof HTMLInputElement) revision.value = resultado.revision;
            if (nonce instanceof HTMLInputElement) nonce.value = resultado.nonce;
            if (total instanceof HTMLElement) total.textContent = resultado.total;
            if (submitVenta instanceof HTMLButtonElement) {
                submitVenta.disabled = !ticket.querySelector('.pos-ticket-line');
            }
            if (formulario === clienteForm && estadoCliente) {
                mostrarClienteAsociado(resultado.clienteNombre || '');
                estadoCliente.classList.remove('pos-client-status--error');
            }
        } catch (error) {
            const mensaje = error instanceof Error
                ? error.message
                : 'No se pudo actualizar el ticket.';
            manejarErrorTicket(mensaje, formulario);
        } finally {
            if (boton) boton.disabled = false;
            ticket.removeAttribute('aria-busy');
        }
    };

    const mostrarClienteAsociado = (nombre) => {
        if (!estadoCliente) return;
        estadoCliente.replaceChildren();
        if (!nombre) return;
        estadoCliente.append(document.createTextNode(`${nombre} `));
        const quitar = document.createElement('button');
        quitar.type = 'button';
        quitar.dataset.posRemoveClient = '';
        quitar.className = 'pos-remove-client';
        quitar.textContent = '· Quitar';
        estadoCliente.append(quitar);
    };

    const codigoClienteCompleto = (valor) => {
        const sufijo = valor.trim().replace(/^CLI-/i, '');

        return sufijo ? `CLI-${sufijo}` : '';
    };

    const abrirRevisionVenta = () => {
        if (!(saleReviewOverlay instanceof HTMLElement)) return;
        if (saleReviewQrConfirmation instanceof HTMLElement) {
            saleReviewQrConfirmation.hidden = metodoSeleccionado()?.value !== 'QR';
        }
        if (saleReviewQrCheckbox instanceof HTMLInputElement) {
            saleReviewQrCheckbox.checked = false;
        }
        if (saleReviewError instanceof HTMLElement) {
            saleReviewError.textContent = '';
            saleReviewError.hidden = true;
        }
        abrirModal(saleReviewOverlay);
        saleReviewOverlay.querySelector('[data-pos-sale-review-focus]')?.focus();
    };

    busqueda.addEventListener('input', programarBusqueda);
    categoria.addEventListener('change', () => {
        window.clearTimeout(temporizadorBusqueda);
        paginaActual = 1;
        cargarProductos();
    });
    formularioBusqueda?.addEventListener('submit', (event) => {
        event.preventDefault();
        window.clearTimeout(temporizadorBusqueda);
        paginaActual = 1;
        cargarProductos();
    });

    document.querySelectorAll('[data-pos-category]').forEach((chip) => {
        chip.addEventListener('click', (event) => {
            event.preventDefault();
            const control = chip;
            if (!(control instanceof HTMLAnchorElement)) return;
            categoria.value = control.dataset.posCategory || '';
            paginaActual = 1;
            document.querySelectorAll('[data-pos-category]').forEach((item) => {
                item.classList.toggle('pos-category-chip--active', item === control);
            });
            cargarProductos();
        });
    });

    clienteInput?.addEventListener('input', () => {
        window.clearTimeout(temporizadorCliente);
        clienteInput.value = clienteInput.value.replace(/^CLI-/i, '');
        const codigo = codigoClienteCompleto(clienteInput.value);
        const version = ++secuenciaCliente;
        if (!estadoCliente) return;
        if (!codigo) {
            estadoCliente.textContent = '';
            return;
        }
        estadoCliente.textContent = 'Buscando cliente…';
        temporizadorCliente = window.setTimeout(async () => {
            try {
                const url = new URL('/vendedor/pos/cliente', window.location.origin);
                url.searchParams.set('codigo', codigo);
                const respuesta = await fetch(url, {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                });
                const resultado = await respuesta.json();
                if (version !== secuenciaCliente) return;
                estadoCliente.textContent = resultado.valido
                    ? resultado.nombre
                    : resultado.mensaje;
                estadoCliente.classList.toggle('pos-client-status--error', !resultado.valido);
            } catch {
                if (version === secuenciaCliente) {
                    estadoCliente.textContent = 'No se pudo buscar el cliente. Inténtalo nuevamente.';
                    estadoCliente.classList.add('pos-client-status--error');
                }
            }
        }, 500);
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)
            || !form.action.includes('/vendedor/pos/ticket')) return;
        event.preventDefault();
        enviarFormularioTicket(form);
    });

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;
        const enlacePagina = event.target.closest('[data-pos-page]');
        if (enlacePagina instanceof HTMLAnchorElement) {
            event.preventDefault();
            paginaActual = Number(enlacePagina.dataset.posPage || 1);
            cargarProductos();
            return;
        }
        const botonPaso = event.target.closest('[data-pos-quantity-step]');
        if (botonPaso instanceof HTMLButtonElement) {
            const formulario = botonPaso.closest('form');
            const cantidad = formulario?.querySelector('[data-pos-quantity-value]');
            const salida = formulario?.querySelector('.pos-ticket-quantity output');
            if (!(cantidad instanceof HTMLInputElement) || !formulario) return;
            const siguiente = Number(cantidad.value) + Number(botonPaso.dataset.posQuantityStep);
            if (siguiente < 1) return;
            cantidad.value = String(siguiente);
            if (salida) salida.textContent = String(siguiente);
            formulario.requestSubmit();
            return;
        }

        if (event.target.closest('[data-pos-remove-client]')) {
            if (clienteInput && clienteForm) {
                clienteInput.value = '';
                clienteForm.requestSubmit();
            }
            return;
        }

        if (event.target.closest('[data-pos-stock-close]')) {
            cerrarModal(stockOverlay);
            return;
        }
        if (event.target.closest('[data-pos-stock-refresh]')) {
            cerrarModal(stockOverlay);
            cargarProductos();
            return;
        }
        if (event.target.closest('[data-pos-sale-review-close]')) {
            cerrarModal(saleReviewOverlay);
            return;
        }
        if (event.target.closest('[data-pos-sale-confirm]')) {
            if (metodoSeleccionado()?.value === 'QR'
                && (!(saleReviewQrCheckbox instanceof HTMLInputElement) || !saleReviewQrCheckbox.checked)) {
                if (saleReviewError instanceof HTMLElement) {
                    saleReviewError.textContent = 'Confirma que recibiste el pago QR presencial antes de registrar la venta.';
                    saleReviewError.hidden = false;
                }
                saleReviewQrCheckbox?.focus();
                return;
            }
            if (saleReviewError instanceof HTMLElement) {
                saleReviewError.textContent = '';
                saleReviewError.hidden = true;
            }
            confirmacionVentaEnCurso = true;
            if (pagoConfirmado instanceof HTMLInputElement) {
                pagoConfirmado.checked = true;
                pagoConfirmado.removeAttribute('disabled');
            }
            cerrarModal(saleReviewOverlay);
            ventaForm?.requestSubmit();
            return;
        }
    });

    document.addEventListener('change', (event) => {
        const control = event.target;
        if (control instanceof HTMLInputElement
            && control.name === 'metodo_pago'
            && control.form === metodoForm
            && metodoForm instanceof HTMLFormElement) {
            const metodoPago = ventaForm?.querySelector('[name="metodo_pago"]');
            if (metodoPago instanceof HTMLInputElement) metodoPago.value = control.value;
            metodoForm.requestSubmit();
            return;
        }
        if (!(control instanceof HTMLInputElement)
            || control.name !== 'cantidad'
            || !control.form?.action.includes('/vendedor/pos/ticket')) return;
        control.form.requestSubmit();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        if (stockOverlay && !stockOverlay.hidden) cerrarModal(stockOverlay);
        if (saleReviewOverlay && !saleReviewOverlay.hidden) cerrarModal(saleReviewOverlay);
    });

    ventaForm?.addEventListener('submit', async (event) => {
        if (envioVentaEnCurso) {
            event.preventDefault();
            return;
        }
        if (!confirmacionVentaEnCurso) {
            event.preventDefault();
            abrirRevisionVenta();
            return;
        }
        confirmacionVentaEnCurso = false;

        if (!(pagoConfirmado instanceof HTMLInputElement)) return;
        event.preventDefault();
        pagoConfirmado.checked = true;
        pagoConfirmado.removeAttribute('disabled');
        envioVentaEnCurso = true;
        const boton = ventaForm.querySelector('button[type="submit"]');
        if (boton instanceof HTMLButtonElement) {
            boton.disabled = true;
            boton.textContent = 'Confirmando venta…';
        }

        try {
            const respuesta = await fetch(ventaForm.action, {
                method: 'POST',
                body: new FormData(ventaForm),
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const resultado = await respuesta.json();
            if (!respuesta.ok || !resultado.ok) {
                const mensaje = Object.values(resultado.errors || {}).flat()[0]
                    || resultado.message
                    || 'No se pudo confirmar la venta.';
                if (/stock|disponib|conciliar|revisi[oó]n/i.test(mensaje)) {
                    mostrarDisponibilidadInsuficiente(mensaje);
                } else if (saleReviewError instanceof HTMLElement) {
                    abrirRevisionVenta();
                    saleReviewError.textContent = mensaje;
                    saleReviewError.hidden = false;
                }
                envioVentaEnCurso = false;
                if (pagoConfirmado instanceof HTMLInputElement) {
                    pagoConfirmado.checked = false;
                }
                if (boton instanceof HTMLButtonElement) {
                    boton.disabled = false;
                    boton.textContent = 'Registrar venta';
                }
                return;
            }
            window.location.assign(resultado.redirect);
        } catch {
            if (estadoProductos) {
                estadoProductos.textContent = 'No se pudo confirmar el resultado. Recarga el POS y comprueba la venta antes de intentarlo otra vez.';
                estadoProductos.classList.remove('sr-only');
            }
            if (boton instanceof HTMLButtonElement) {
                boton.disabled = true;
                boton.textContent = 'Comprueba el resultado';
            }
        }
    });
}
