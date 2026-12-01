<x-layouts.guest title="Connexion">
    <div class="w-full max-w-sm">
        <div class="mb-8 flex flex-col items-center text-center">
            <x-logo />
            <h1 class="mt-8 text-xl font-semibold tracking-tight text-ink">Bon retour</h1>
            <p class="mt-1.5 text-sm text-ink-muted">Connecte-toi pour accéder à ton espace créateur.</p>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="space-y-5 rounded-2xl border border-line bg-surface/80 p-6 shadow-2xl shadow-black/20 backdrop-blur-xl">
            @csrf

            <div class="space-y-1.5">
                <label for="email" class="text-[13px] font-medium text-ink-muted">Adresse email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                    @class([
                        'block w-full rounded-lg border bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-subtle transition-colors focus:outline-none focus:ring-2 focus:ring-accent/30',
                        'border-danger focus:border-danger' => $errors->has('email'),
                        'border-line focus:border-accent' => ! $errors->has('email'),
                    ])>
                @error('email')
                    <p class="text-[13px] text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="password" class="text-[13px] font-medium text-ink-muted">Mot de passe</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                    class="block w-full rounded-lg border border-line bg-canvas px-3.5 py-2.5 text-sm text-ink transition-colors focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/30">
                @error('password')
                    <p class="text-[13px] text-danger">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex items-center gap-2.5 text-sm text-ink-muted">
                <input type="checkbox" name="remember" value="1" class="size-4 rounded border-line-strong bg-canvas accent-accent">
                Rester connecté sur cet appareil
            </label>

            <button type="submit"
                class="flex w-full items-center justify-center gap-2 rounded-lg bg-accent px-4 py-2.5 text-sm font-semibold text-accent-ink transition hover:brightness-110 active:scale-[0.99]">
                Se connecter
            </button>
        </form>

        <p class="mt-6 flex items-center justify-center gap-1.5 text-xs text-ink-subtle">
            <x-icon name="lock" class="size-3.5" />
            Accès privé via Tailscale
        </p>
    </div>
</x-layouts.guest>
