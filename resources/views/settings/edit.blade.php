<x-layouts.app title="Configurações">
    <x-page-header title="Configurações" />
    @if (auth()->user()->must_change_password)
        <div class="mb-6 max-w-4xl rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert" data-testid="must-change-password">
            <strong>Primeiro acesso:</strong> sua senha foi criada pelo administrador. Defina uma senha só sua abaixo para começar a usar o sistema.
        </div>
    @endif
    <div class="grid max-w-4xl gap-6 md:grid-cols-2">
        <form method="POST" action="{{ route('settings.profile') }}" class="card space-y-4 p-5">
            @csrf @method('PUT')
            <h2 class="font-semibold">Perfil</h2>
            <div>
                <label for="name" class="label">Nome</label>
                <input id="name" name="name" value="{{ old('name', auth()->user()->name) }}" required autocomplete="name" class="input">
                @error('name')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="username" class="label">Usuário de login</label>
                <input id="username" value="{{ auth()->user()->username }}" readonly class="input bg-slate-50 text-slate-500" aria-describedby="username-help">
                <p id="username-help" class="mt-1 text-xs text-slate-500">Só o administrador altera o usuário.@if (auth()->user()->google_id) Google vinculado: pode entrar com “Entrar com Google”.@endif</p>
            </div>
            <div>
                <label for="email" class="label">E-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email', auth()->user()->email) }}" required autocomplete="email" spellcheck="false" class="input">
                @error('email')<p class="error">{{ $message }}</p>@enderror
            </div>
            <button class="btn-primary">Salvar perfil</button>
        </form>
        <form method="POST" action="{{ route('settings.password') }}" class="card space-y-4 p-5">
            @csrf @method('PUT')
            <h2 class="font-semibold">Senha</h2>
            @if (auth()->user()->password)
                <div>
                    <label for="current_password" class="label">Senha atual</label>
                    <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="input">
                    @error('current_password')<p class="error">{{ $message }}</p>@enderror
                </div>
            @else
                <p class="text-sm text-slate-500">Sua conta ainda não tem senha (você entra pelo Google). Defina uma para entrar também com usuário ou e-mail.</p>
            @endif
            <div>
                <label for="password" class="label">Nova senha (mín. 8 caracteres)</label>
                <input id="password" name="password" type="password" required autocomplete="new-password" class="input">
                @error('password')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="label">Confirmar nova senha</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
            </div>
            <button class="btn-primary">Alterar senha</button>
        </form>
        <form method="POST" action="{{ route('settings.theme') }}" class="card space-y-3 p-5 md:col-span-2">
            @csrf @method('PUT')
            <h2 class="font-semibold">Aparência</h2>
            <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Tema">
                @foreach (\App\Models\User::THEMES as $value => $label)
                    <label class="cursor-pointer">
                        <input type="radio" name="theme" value="{{ $value }}" class="peer sr-only" @checked(auth()->user()->themePreference() === $value) onchange="this.form.submit()" data-testid="theme-{{ $value }}">
                        <span class="chip px-3 py-1.5 text-sm ring-1 ring-slate-300 ring-inset peer-checked:bg-indigo-600 peer-checked:text-on-accent peer-checked:ring-indigo-600 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            <noscript><button class="btn-secondary">Salvar tema</button></noscript>
            <p class="text-xs text-slate-500">Vale só para a sua conta. PDF e Word continuam com fundo branco para imprimir.</p>
        </form>
    </div>
</x-layouts.app>
