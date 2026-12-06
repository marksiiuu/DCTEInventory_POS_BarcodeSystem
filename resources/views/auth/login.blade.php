<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Sign In — {{ config('app.name', 'DCTE Inventory') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 antialiased bg-white">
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
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/15 backdrop-blur-md ring-1 ring-white/30 shadow-lg">
                        <!-- DCTE Prism / Play Mark -->
                        <svg class="h-7 w-7 text-white" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M7 6.5C7 5.1 8.5 4.2 9.7 4.9L29.5 16.4C30.7 17.1 30.7 18.9 29.5 19.6L9.7 31.1C8.5 31.8 7 30.9 7 29.5V6.5Z" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round"/>
                            <path d="M11.5 12.5L22.5 18L11.5 23.5V12.5Z" fill="currentColor" fill-opacity="0.9"/>
                        </svg>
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
                        Manage stock levels, scan product barcodes, track serial numbers, and monitor daily movements from one unified workspace.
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
                                <p class="text-sm font-semibold">Instant Barcode &amp; Serial Lookup</p>
                                <p class="text-xs text-white/75">Scan items in seconds for stock-in, stock-out, and counts.</p>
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
                    <span class="font-medium text-white/90">Authorized Staff Access</span>
                </div>
            </div>

            <!-- Right Panel: Login Form -->
            <div class="flex-1 flex flex-col justify-center px-6 py-12 sm:px-12 lg:px-16 xl:px-24 bg-slate-50/60">
                <div class="mx-auto w-full max-w-md">
                    <div class="rounded-3xl bg-white p-8 sm:p-10 shadow-xl shadow-slate-200/70 ring-1 ring-slate-100">
                        <!-- Header -->
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#D82197]">
                                Staff Sign In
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

                            <!-- Email Address -->
                            <div>
                                <label for="email" class="block text-sm font-semibold text-slate-700">
                                    {{ __('Email Address') }}
                                </label>
                                <div class="relative mt-1.5">
                                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                        </svg>
                                    </div>
                                    <input
                                        id="email"
                                        type="email"
                                        name="email"
                                        value="{{ old('email') }}"
                                        required
                                        autofocus
                                        autocomplete="username"
                                        placeholder="you@dcte.com"
                                        class="block w-full rounded-xl border-slate-200 bg-slate-50/70 pl-11 pr-4 py-3 text-sm text-slate-900 placeholder-slate-400 transition focus:border-[#D82197] focus:bg-white focus:ring-2 focus:ring-[#D82197]/20"
                                    />
                                </div>
                                <x-input-error :messages="$errors->get('email')" class="mt-2" />
                            </div>

                            <!-- Password -->
                            <div x-data="{ show: false }">
                                <div class="flex items-center justify-between">
                                    <label for="password" class="block text-sm font-semibold text-slate-700">
                                        {{ __('Password') }}
                                    </label>
                                    @if (Route::has('password.request'))
                                        <a
                                            href="{{ route('password.request') }}"
                                            class="text-xs font-semibold text-[#9D2BBD] hover:text-[#D82197] transition"
                                        >
                                            {{ __('Forgot password?') }}
                                        </a>
                                    @endif
                                </div>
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

                            <!-- Remember Me -->
                            <div class="flex items-center justify-between pt-1">
                                <label for="remember_me" class="inline-flex items-center cursor-pointer">
                                    <input
                                        id="remember_me"
                                        type="checkbox"
                                        name="remember"
                                        class="h-4 w-4 rounded border-slate-300 text-[#D82197] focus:ring-[#D82197]/30"
                                    />
                                    <span class="ms-2.5 text-sm text-slate-600">{{ __('Remember me') }}</span>
                                </label>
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
    </body>
</html>
