<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VetAdmin – Iniciar Sesión</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
    <style>
        html {
            overflow: hidden;
        }

        body {
            height: 100vh;
            height: 100dvh;
            overflow: hidden;
            font-family: 'DM Sans', sans-serif;
        }

        .login-background {
            background-color: #c5cbc4;
            background-image: linear-gradient(90deg, rgba(233, 237, 232, .25), rgba(233, 237, 232, .08)),
                url("{{ asset('login-equine-clinic.png') }}");
            background-position: right center;
            background-size: cover;
            background-repeat: no-repeat;
        }

        .login-horse {
            display: none;
            position: fixed;
            top: 50%;
            right: calc(50% + 13.5rem);
            width: min(calc((100% - 27rem) / 2), 36rem);
            height: min(88vh, 44rem);
            height: min(88dvh, 44rem);
            object-fit: contain;
            object-position: right center;
            transform: translateY(-50%);
            pointer-events: none;
        }

        @media (min-width: 56rem) {
            .login-horse { display: block; }
        }

        .login-viewport {
            position: relative;
            height: 100%;
            overflow-y: auto;
            overscroll-behavior: contain;
        }

        .login-content {
            display: flex;
            min-height: 100%;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: max(1rem, env(safe-area-inset-top)) max(1rem, env(safe-area-inset-right))
                max(1rem, env(safe-area-inset-bottom)) max(1rem, env(safe-area-inset-left));
        }

        .login-card {
            flex: none;
            padding: 1.25rem clamp(1.25rem, 5vw, 2rem);
            padding: clamp(1.25rem, 4dvh, 2.5rem) clamp(1.25rem, 5vw, 2rem);
        }

        @media (max-height: 52rem) {
            .login-logo { margin-bottom: 1rem; }
            .login-logo-mark { width: 3.5rem; height: 3.5rem; }
            .login-subtitle { margin-bottom: 1.25rem; }
            .login-fields > :not([hidden]) ~ :not([hidden]) { margin-top: .75rem; }
            .login-divider { margin-block: 1rem; }
            .login-footer-nav { margin-top: .75rem; }
            .login-footer { margin-top: .5rem; }
        }

        /* Input focus ring */
        .vet-input:focus {
            outline: none;
            border-color: #1d2b4f;
            box-shadow: 0 0 0 3px rgba(29,43,79,.12);
        }

        /* Button hover lift */
        .btn-primary {
            transition: transform .18s ease, box-shadow .18s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(29,43,79,.35);
        }
        .btn-primary:active { transform: translateY(0); }
    </style>
</head>
<body class="login-background">

    {{--
    <img class="login-horse" src="{{ asset('login-horse-gallop.png') }}" alt="" aria-hidden="true" width="1024" height="1536">
    --}}

    <main class="login-viewport">
        <div class="login-content">
            {{-- ── LOGIN CARD ── --}}
            <div class="login-card bg-white rounded-3xl shadow-xl w-full max-w-sm">

                {{-- Logo --}}
                <div class="login-logo flex justify-center mb-7">
                    <div class="login-logo-mark w-20 h-20 rounded-2xl bg-slate-100 flex items-center justify-center">
                        {{-- Cross / paw icon --}}
                        <svg width="44" height="44" viewBox="0 0 44 44" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <!-- vertical bar -->
                            <rect x="19" y="6" width="6" height="32" rx="3" fill="#1d2b4f"/>
                            <!-- horizontal bar -->
                            <rect x="6" y="19" width="32" height="6" rx="3" fill="#1d2b4f"/>
                            <!-- accent dots -->
                            <circle cx="11" cy="11" r="3.5" fill="#3b82f6"/>
                            <circle cx="33" cy="11" r="3.5" fill="#3b82f6"/>
                        </svg>
                    </div>
                </div>

                {{-- Heading --}}
                <h1 class="text-[1.65rem] font-bold text-slate-900 text-center leading-tight mb-1">
                    Bienvenido a VetAdmin
                </h1>
                <p class="login-subtitle text-sm text-slate-500 text-center mb-8">
                    Inicia sesión para gestionar tu clínica
                </p>

                {{-- Session / validation errors --}}
                @if ($errors->any())
                    <div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                @if (session('status'))
                    <div class="mb-5 rounded-xl bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-700">
                        {{ session('status') }}
                    </div>
                @endif

                {{-- Form --}}
                <div class="login-fields space-y-5">
                    @csrf

                    {{-- Email --}}
                    <div>
                        <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">
                            Correo Electrónico
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-4 flex items-center text-slate-400 pointer-events-none">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25H4.5a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5H4.5a2.25 2.25 0 0 0-2.25 2.25m19.5 0-9.75 6.75L2.25 6.75"/>
                                </svg>
                            </span>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                autocomplete="email"
                                required
                                value="{{ old('email') }}"
                                placeholder="ejemplo@clinica.com"
                                class="vet-input w-full rounded-xl border border-slate-200 bg-slate-50 pl-11 pr-4 py-3 text-sm text-slate-800 placeholder-slate-400 transition-all duration-200"
                            >
                        </div>
                    </div>

                    {{-- Password --}}
                    <div x-data="{ show: false }">
                        <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">
                            Contraseña
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-4 flex items-center text-slate-400 pointer-events-none">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/>
                                </svg>
                            </span>
                            <input
                                id="password"
                                name="password"
                                :type="show ? 'text' : 'password'"
                                autocomplete="current-password"
                                required
                                placeholder="••••••••"
                                class="vet-input w-full rounded-xl border border-slate-200 bg-slate-50 pl-11 pr-12 py-3 text-sm text-slate-800 placeholder-slate-400 transition-all duration-200"
                            >
                            <button type="button" @click="show = !show" class="absolute inset-y-0 right-4 flex items-center text-slate-400 hover:text-slate-600 transition-colors">
                                <svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.644C3.399 8.049 7.21 5 12 5c4.79 0 8.601 3.049 9.964 6.678.131.348.131.732 0 1.08C20.601 16.35 16.79 19.4 12 19.4s-8.601-3.05-9.964-6.678Z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                                </svg>
                                <svg x-show="show" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12c1.363 3.678 5.174 6.723 9.963 6.723 1.288 0 2.508-.22 3.633-.623m4.433-4.433c.852-1.258 1.41-2.677 1.637-4.167-.13-.348-.13-.732 0-1.08C20.24 8.049 16.429 5 11.64 5c-1.288 0-2.508.22-3.633.623m11.833 11.833L3.98 8.223M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    {{-- Remember me + Forgot password --}}
                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2 cursor-pointer select-none">
                            <input
                                type="checkbox"
                                name="remember"
                                class="w-4 h-4 rounded border-slate-300 text-slate-800 focus:ring-slate-500"
                            >
                            <span class="text-sm text-slate-600">Recordarme</span>
                        </label>

                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}"
                               class="text-sm font-semibold text-slate-800 hover:text-blue-600 transition-colors">
                                ¿Olvidaste tu contraseña?
                            </a>
                        @endif
                    </div>

                    {{-- Submit --}}
                    <button
                        type="submit"
                        onclick="this.closest('div.space-y-5').closest('div').querySelector('form') ? this.closest('form').submit() : submitLogin()"
                        id="submit-btn"
                        class="btn-primary w-full flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 py-3.5 text-sm font-bold text-white"
                    >
                        Iniciar Sesión
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/>
                        </svg>
                    </button>
                </div>

                {{-- Divider --}}
                <div class="login-divider my-7 border-t border-slate-100"></div>

                {{-- Contact sales --}}
                <div class="space-y-2 text-center text-sm text-slate-500">
                    <p>
                        Tienes un codigo de activacion?
                        <a href="{{ route('activation.show') }}" class="font-bold text-slate-800 hover:text-blue-600 transition-colors">
                            Activa tu cuenta
                        </a>
                    </p>
                    <p>
                        No tienes una cuenta?
                        <a href="#" class="font-bold text-slate-800 hover:text-blue-600 transition-colors">
                            Contacta a ventas
                        </a>
                    </p>
                </div>
            </div>

            {{-- ── FOOTER NAV ── --}}
            <nav class="login-footer-nav mt-8 flex items-center gap-3 text-sm text-slate-500">
                <a href="#" class="hover:text-slate-800 transition-colors">Privacidad</a>
                <span class="text-slate-300">•</span>
                <a href="#" class="hover:text-slate-800 transition-colors">Soporte</a>
                <span class="text-slate-300">•</span>
                <span class="flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0 0c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 18c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3M3.5 9h17m-17 6h17"/>
                    </svg>
                    Español
                </span>
            </nav>

            {{-- ── COPYRIGHT ── --}}
            <footer class="login-footer mt-6 text-center text-xs text-slate-400 space-y-2">
                <p>© 2024 VetAdmin SaaS. Professional Clinical Care.</p>
                <div class="flex items-center justify-center gap-4">
                    <a href="#" class="hover:text-slate-600 transition-colors">Privacy Policy</a>
                    <a href="#" class="hover:text-slate-600 transition-colors">Terms of Service</a>
                    <a href="#" class="hover:text-slate-600 transition-colors">Support</a>
                </div>
            </footer>
        </div>
    </main>

    {{-- Wrap the inputs in a real form for POST --}}
    <script>
        // Wrap the button click into a proper form submission
        document.getElementById('submit-btn').addEventListener('click', function () {
            const card = this.closest('.card-animate');
            const email = card.querySelector('#email').value;
            const password = card.querySelector('#password').value;
            const remember = card.querySelector('[name="remember"]').checked;
            const csrf = card.querySelector('[name="_token"]').value;

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route("login.store") }}';

            const addInput = (n, v) => {
                const i = document.createElement('input');
                i.type = 'hidden'; i.name = n; i.value = v;
                form.appendChild(i);
            };

            addInput('_token', csrf);
            addInput('email', email);
            addInput('password', password);
            if (remember) addInput('remember', '1');

            document.body.appendChild(form);
            form.submit();
        });
    </script>
</body>
</html>
