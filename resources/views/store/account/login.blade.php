<x-layouts.store title="Ingresar">
    <div class="wrap py-8">
        <div class="mx-auto max-w-sm">
            <h1 class="text-4xl">Ingresa</h1>
            <p class="mt-1 text-sm text-muted">Usa el correo de tu cuenta o tu usuario de Dirección.</p>
            <x-flash class="mt-4" />

            <form method="POST" action="{{ route('store.login.store') }}" data-once class="mt-6 space-y-4">
                @csrf
                <x-field name="login" label="Correo o usuario" required maxlength="150" autocomplete="username" autocapitalize="none" spellcheck="false" />
                <x-field name="password" label="Contraseña" type="password" required autocomplete="current-password" />
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="size-4 accent-brand">
                    Mantener mi sesión iniciada
                </label>
                <button type="submit" class="btn-primary w-full">Ingresar</button>
            </form>

            <p class="mt-3 text-sm"><a href="{{ route('store.password.request') }}" class="text-accent underline">Olvidé mi contraseña</a></p>

            <div class="mt-6 border-t-2 border-ink pt-4">
                <p class="text-sm">¿Primera vez en Traigo?</p>
                <a href="{{ route('store.register.create') }}" class="btn-dark mt-3 w-full">Crear cuenta</a>
            </div>
        </div>
    </div>
</x-layouts.store>
