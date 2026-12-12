<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Sign In — {{ config('app.name', 'DCTE Inventory') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/dcte-logo.png') }}">
        <link rel="shortcut icon" href="{{ asset('images/dcte-logo.png') }}">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>[x-cloak] { display: none !important; }</style>
    </head>
    <body x-data="{ forgotModalOpen: false }" @keydown.escape.window="forgotModalOpen = false" class="font-sans text-slate-900 antialiased bg-white">
        <div class="min-h-screen flex flex-col lg:flex-row">
            <!-- Left Panel: DCTE Brand & Theme -->
            <div
                class="relative lg:w-1/2 flex flex-col justify-between overflow-hidden px-8 py-10 sm:px-12 lg:px-14 lg:py-12 text-white"
                style="background: linear-gradient(135deg, #D82197 0%, #9D2BBD 52%, #64A1E1 100%);"
            >
                <!-- Subtle decorative background glow & grid -->
                <div class="pointer-events-none absolute inset-0 opacity-20"
                     style="background-image: radial-gradient(circle at 1px 1px, rgba(255,255,255,0.45) 1px, transparent 0); background-size: 28px 28px;">
                </div>
                <div class="pointer-events-none absolute -top-24 -left-24 h-80 w-80 rounded-full bg-white/15 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-28 -right-20 h-96 w-96 rounded-full bg-[#64A1E1]/40 blur-3xl"></div>

                <!-- Top Brand Mark -->
                <div class="relative z-10 flex items-center gap-3.5">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white p-1.5 shadow-lg ring-1 ring-white/40">
                        <img src="{{ asset('images/dcte-logo.png') }}" alt="DCTE Logo" class="h-full w-full object-contain">
                    </div>
                    <div>
                        <span class="block text-2xl font-extrabold tracking-tight leading-none">DCTE</span>
                        <span class="block text-xs font-medium uppercase tracking-[0.2em] text-white/80 mt-1">
                            Inventory · POS · Barcode
                        </span>
                    </div>
                </div>

                <!-- Center Hero Copy (Desktop & Tablet) -->
                <div class="relative z-10 my-10 lg:my-auto max-w-lg">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3.5 py-1 text-xs font-semibold uppercase tracking-widest text-white backdrop-blur-sm ring-1 ring-white/25">
                        <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
                        Operations Portal
                    </span>

                    <h1 class="mt-5 text-3xl sm:text-4xl lg:text-[2.65rem] font-extrabold tracking-tight leading-[1.12]">
                        Inventory &amp; POS, built for speed.
                    </h1>

                    <p class="mt-4 text-sm sm:text-base text-white/85 leading-relaxed">
                        Manage stock levels, scan product barcodes, and monitor daily movements from one unified workspace.
                    </p>

                    <!-- Feature Highlights -->
                    <div class="mt-8 hidden sm:grid grid-cols-1 gap-3">
                        <div class="flex items-center gap-3.5 rounded-2xl bg-white/10 px-4 py-3 backdrop-blur-md ring-1 ring-white/20">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/20">
                                <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7V5a2 2 0 012-2h2m10 0h2a2 2 0 012 2v2m0 10v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2M7 8v8m4-8v8m4-8v8m3-8v8" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-semibold">Instant Barcode &amp; Product Lookup</p>
                                <p class="text-xs text-white/75">Scan items in seconds for POS, stock-in, stock-out, and counts.</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-3.5 rounded-2xl bg-white/10 px-4 py-3 backdrop-blur-md ring-1 ring-white/20">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/20">
                                <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-semibold">Real-Time Stock &amp; Audit Trail</p>
                                <p class="text-xs text-white/75">Every movement is logged with before and after balances.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bottom Footer -->
                <div class="relative z-10 hidden lg:flex items-center justify-between text-xs text-white/75">
                    <span>&copy; {{ date('Y') }} DCTE. All rights reserved.</span>
                </div>
            </div>

            <!-- Right Panel: Login Form -->
            <div class="flex-1 flex flex-col justify-center px-6 py-12 sm:px-12 lg:px-16 xl:px-24 bg-slate-50/60">
                <div class="mx-auto w-full max-w-md">
                    <div class="rounded-3xl bg-white p-8 sm:p-10 shadow-xl shadow-slate-200/70 ring-1 ring-slate-100">
                        <!-- Header -->
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#D82197]">
                                Sign In
                            </p>
                            <h2 class="mt-2 text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">
                                Welcome back
                            </h2>
                            <p class="mt-1.5 text-sm text-slate-500">
                                Enter your credentials to access the inventory &amp; POS dashboard.
                            </p>
                        </div>

                        <!-- Session Status -->
                        <x-auth-session-status class="mt-5" :status="session('status')" />

                        <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-5">
                            @csrf

                            <!-- Username -->
                            <div>
                                <label for="username" class="block text-sm font-semibold text-slate-700">
                                    {{ __('Username') }}
                                </label>
                                <div class="relative mt-1.5">
                                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                    </div>
                                    <input
                                        id="username"
                                        type="text"
                                        name="username"
                                        value="{{ old('username', $rememberedUsername ?? '') }}"
                                        required
                                        autofocus
                                        autocomplete="username"
                                        placeholder="Enter your username"
                                        class="block w-full rounded-xl border-slate-200 bg-slate-50/70 pl-11 pr-4 py-3 text-sm text-slate-900 placeholder-slate-400 transition focus:border-[#D82197] focus:bg-white focus:ring-2 focus:ring-[#D82197]/20"
                                    />
                                </div>
                                <x-input-error :messages="$errors->get('username')" class="mt-2" />
                            </div>

                            <!-- Password -->
                            <div x-data="{ show: false }">
                                <label for="password" class="block text-sm font-semibold text-slate-700">
                                    {{ __('Password') }}
                                </label>
                                <div class="relative mt-1.5">
                                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                        </svg>
                                    </div>
                                    <input
                                        id="password"
                                        :type="show ? 'text' : 'password'"
                                        name="password"
                                        required
                                        autocomplete="current-password"
                                        placeholder="••••••••"
                                        class="block w-full rounded-xl border-slate-200 bg-slate-50/70 pl-11 pr-11 py-3 text-sm text-slate-900 placeholder-slate-400 transition focus:border-[#D82197] focus:bg-white focus:ring-2 focus:ring-[#D82197]/20"
                                    />
                                    <button
                                        type="button"
                                        @click="show = !show"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 focus:outline-none"
                                        aria-label="Toggle password visibility"
                                    >
                                        <svg x-show="!show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <svg x-show="show" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                        </svg>
                                    </button>
                                </div>
                                <x-input-error :messages="$errors->get('password')" class="mt-2" />
                            </div>

                            <!-- Remember Me & Forgot Password -->
                            <div class="flex items-center justify-between pt-1">
                                <label for="remember_me" class="inline-flex items-center cursor-pointer">
                                    <input
                                        id="remember_me"
                                        type="checkbox"
                                        name="remember"
                                        value="1"
                                        @checked(old('remember') || filled($rememberedUsername ?? null))
                                        class="h-4 w-4 rounded border-slate-300 text-[#D82197] focus:ring-[#D82197]/30"
                                    />
                                    <span class="ms-2.5 text-sm text-slate-600">{{ __('Remember me') }}</span>
                                </label>
                                <button
                                    type="button"
                                    @click="forgotModalOpen = true"
                                    class="text-xs font-semibold text-[#9D2BBD] hover:text-[#D82197] transition focus:outline-none"
                                >
                                    {{ __('Forgot password?') }}
                                </button>
                            </div>

                            <!-- Submit Button -->
                            <button
                                type="submit"
                                class="w-full inline-flex items-center justify-center gap-2 rounded-xl px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-[#9D2BBD]/25 transition duration-150 hover:opacity-95 hover:shadow-xl hover:shadow-[#D82197]/30 focus:outline-none focus:ring-2 focus:ring-[#D82197] focus:ring-offset-2 active:scale-[0.99]"
                                style="background: linear-gradient(135deg, #D82197 0%, #9D2BBD 52%, #64A1E1 100%);"
                            >
                                <span>{{ __('Sign in') }}</span>
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </button>
                        </form>
                    </div>

                    <p class="mt-6 text-center text-xs text-slate-400 lg:hidden">
                        &copy; {{ date('Y') }} DCTE. All rights reserved.
                    </p>
                </div>
            </div>
        </div>

        <!-- Admin-only Password Reset Info Modal -->
        <div
            x-show="forgotModalOpen"
            x-cloak
            x-transition.opacity.duration.150ms
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="forgotModalTitle"
            @click.self="forgotModalOpen = false"
        >
            <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-200">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-fuchsia-50 text-[#9D2BBD]">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </div>
                        <h3 id="forgotModalTitle" class="text-base font-bold text-slate-900">
                            {{ __('Forgot Password?') }}
                        </h3>
                    </div>
                    <button
                        type="button"
                        @click="forgotModalOpen = false"
                        class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus:outline-none"
                        aria-label="Close"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <p class="mt-4 text-sm text-slate-600 leading-relaxed">
                    {{ __('Need a password reset? Contact an Admin.') }}
                </p>
                <p class="mt-1.5 text-xs text-slate-500 leading-relaxed">
                    {{ __('For security, only administrators can reset account passwords from User Management.') }}
                </p>

                <div class="mt-6 flex justify-end">
                    <button
                        type="button"
                        @click="forgotModalOpen = false"
                        class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold text-white shadow-sm hover:opacity-95 focus:outline-none focus:ring-2 focus:ring-[#D82197] focus:ring-offset-2"
                        style="background: linear-gradient(135deg, #D82197 0%, #9D2BBD 52%, #64A1E1 100%);"
                    >
                        {{ __('OK, Got it') }}
                    </button>
                </div>
            </div>
        </div>
    </body>
</html>
