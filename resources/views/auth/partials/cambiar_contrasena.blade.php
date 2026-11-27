<dialog
    id="cambiar-contrasena"
    data-open-on-load="{{ $errors->hasAny(['contrasena_actual', 'contrasena']) ? 'true' : 'false' }}"
    @if ($errors->hasAny(['contrasena_actual', 'contrasena'])) open @endif
    aria-labelledby="cambiar-contrasena-titulo"
    class="w-[calc(100%-2rem)] max-w-[440px] rounded-xl border-0 bg-white p-0 text-slate-900 shadow-[0_8px_30px_rgba(15,23,42,0.18)] backdrop:bg-slate-900/30"
>
    <form
        method="POST"
        action="{{ route('perfil.contrasena.update') }}"
        class="p-5 sm:p-6"
    >
        @csrf
        @method('PUT')

        <h2 id="cambiar-contrasena-titulo" class="text-lg font-bold">
            Cambiar contraseña
        </h2>

        <div class="mt-3 space-y-3">
            <div>
                <label for="contrasena_actual" class="mb-1.5 block text-[11px] font-semibold">
                    Contraseña actual
                </label>
                <input
                    id="contrasena_actual"
                    name="contrasena_actual"
                    type="password"
                    autocomplete="current-password"
                    required
                    aria-invalid="{{ $errors->has('contrasena_actual') ? 'true' : 'false' }}"
                    class="h-9 w-full rounded-[7px] border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                >
                @error('contrasena_actual')
                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="contrasena" class="mb-1.5 block text-[11px] font-semibold">
                    Nueva contraseña
                </label>
                <input
                    id="contrasena"
                    name="contrasena"
                    type="password"
                    autocomplete="new-password"
                    minlength="8"
                    required
                    aria-invalid="{{ $errors->has('contrasena') ? 'true' : 'false' }}"
                    class="h-9 w-full rounded-[7px] border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                >
                @error('contrasena')
                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="contrasena_confirmation" class="mb-1.5 block text-[11px] font-semibold">
                    Confirmar nueva contraseña
                </label>
                <input
                    id="contrasena_confirmation"
                    name="contrasena_confirmation"
                    type="password"
                    autocomplete="new-password"
                    minlength="8"
                    required
                    aria-invalid="{{ $errors->has('contrasena') ? 'true' : 'false' }}"
                    class="h-9 w-full rounded-[7px] border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                >
            </div>
        </div>

        <div class="mt-4 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button
                type="button"
                data-dialog-close
                class="min-h-9 rounded-lg border border-slate-200 px-4 text-xs font-semibold text-slate-900 hover:bg-slate-50 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
            >
                Cancelar
            </button>
            <button
                type="submit"
                class="min-h-9 rounded-lg bg-blue-600 px-4 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
            >
                Actualizar contraseña
            </button>
        </div>
    </form>
</dialog>
