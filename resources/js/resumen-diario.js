document.documentElement.classList.remove('no-js');
document.documentElement.classList.add('js');

document.querySelectorAll('[data-resumen-autosubmit]').forEach((formulario) => {
    if (!(formulario instanceof HTMLFormElement)) return;

    formulario.querySelectorAll('[data-resumen-fecha], [data-resumen-pagina]').forEach((control) => {
        control.addEventListener('change', () => formulario.requestSubmit());
    });
});
