<x-guest-layout>
    <div x-data="{
        email: '{{ old('email', '') }}',
        password: '',
        setDemo(demoEmail) {
            this.email = demoEmail;
            this.password = 'password';
        }
    }" class="space-y-6">

        <!-- Header / Logo -->
        <div class="text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-tr from-sky-600 to-indigo-600 shadow-lg shadow-sky-500/20 mb-4 ring-1 ring-sky-400/30">
                <svg class="w-9 h-9 text-white transform -rotate-45" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                </svg>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white">
                EAP — Electronic Aircraft Portal
            </h1>
            <p class="text-xs text-sky-400 font-medium uppercase tracking-wider mt-1">
                Aviation Engineering & Fleet Management System
            </p>
        </div>

        <!-- Main Card -->
        <div class="bg-slate-900/80 backdrop-blur-xl border border-slate-800 shadow-2xl rounded-2xl p-6 sm:p-8">
            <!-- Session Status -->
            <x-auth-session-status class="mb-4 text-emerald-400 text-sm" :status="session('status')" />

            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf

                <!-- Email Address -->
                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                        Email Address
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" />
                            </svg>
                        </div>
                        <input id="email"
                               type="email"
                               name="email"
                               x-model="email"
                               required
                               autofocus
                               autocomplete="username"
                               placeholder="user@eap.test"
                               class="w-full pl-11 pr-4 py-2.5 bg-slate-950/60 border border-slate-700 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition duration-150 text-sm" />
                    </div>
                    <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-rose-400 text-xs" />
                </div>

                <!-- Password -->
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="password" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider">
                            Password
                        </label>
                        @if (Route::has('password.request'))
                            <a class="text-xs text-sky-400 hover:text-sky-300 transition" href="{{ route('password.request') }}">
                                Forgot?
                            </a>
                        @endif
                    </div>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </div>
                        <input id="password"
                               type="password"
                               name="password"
                               x-model="password"
                               required
                               autocomplete="current-password"
                               placeholder="••••••••"
                               class="w-full pl-11 pr-4 py-2.5 bg-slate-950/60 border border-slate-700 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition duration-150 text-sm" />
                    </div>
                    <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-rose-400 text-xs" />
                </div>

                <!-- Remember Me -->
                <div class="flex items-center justify-between pt-1">
                    <label for="remember_me" class="inline-flex items-center cursor-pointer">
                        <input id="remember_me" type="checkbox" name="remember" class="w-4 h-4 rounded bg-slate-950 border-slate-700 text-sky-600 focus:ring-sky-500/40 focus:ring-offset-slate-900">
                        <span class="ms-2 text-xs text-slate-400">Remember credentials</span>
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="submit"
                        class="w-full mt-2 py-2.5 px-4 bg-gradient-to-r from-sky-600 to-blue-600 hover:from-sky-500 hover:to-blue-500 text-white font-semibold rounded-xl text-sm shadow-lg shadow-sky-600/30 transition duration-200 transform hover:-translate-y-0.5 active:translate-y-0 flex items-center justify-center space-x-2">
                    <span>Sign In to EAP Portal</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </button>
            </form>

            <!-- Quick Demo Login Section -->
            <div class="mt-6 pt-5 border-t border-slate-800">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                        Quick Demo Login
                    </span>
                    <span class="text-[10px] text-slate-500">1-Click Auto Fill</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <!-- Super Admin -->
                    <button type="button"
                            @click="setDemo('admin@eap.test')"
                            class="col-span-full text-left p-2.5 rounded-lg bg-slate-950/70 border border-slate-800 hover:border-sky-500/50 hover:bg-slate-800/60 transition group flex items-center justify-between">
                        <div>
                            <div class="text-xs font-semibold text-slate-200 group-hover:text-sky-300">Super Admin</div>
                            <div class="text-[11px] text-slate-400 font-mono">admin@eap.test</div>
                        </div>
                        <span class="px-2 py-0.5 text-[10px] font-medium rounded-full bg-purple-500/10 text-purple-400 border border-purple-500/20">Full Access</span>
                    </button>

                    <!-- Quality -->
                    <button type="button"
                            @click="setDemo('quality@eap.test')"
                            class="text-left p-2.5 rounded-lg bg-slate-950/70 border border-slate-800 hover:border-sky-500/50 hover:bg-slate-800/60 transition group flex items-center justify-between">
                        <div>
                            <div class="text-xs font-semibold text-slate-200 group-hover:text-sky-300">Quality</div>
                            <div class="text-[10px] text-slate-400 font-mono">quality@eap.test</div>
                        </div>
                        <span class="px-1.5 py-0.5 text-[9px] font-medium rounded bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">QA/QC</span>
                    </button>

                    <!-- Engineering -->
                    <button type="button"
                            @click="setDemo('engineering@eap.test')"
                            class="text-left p-2.5 rounded-lg bg-slate-950/70 border border-slate-800 hover:border-sky-500/50 hover:bg-slate-800/60 transition group flex items-center justify-between">
                        <div>
                            <div class="text-xs font-semibold text-slate-200 group-hover:text-sky-300">Engineering</div>
                            <div class="text-[10px] text-slate-400 font-mono">engineering@eap.test</div>
                        </div>
                        <span class="px-1.5 py-0.5 text-[9px] font-medium rounded bg-sky-500/10 text-sky-400 border border-sky-500/20">Eng</span>
                    </button>

                    <!-- Planning -->
                    <button type="button"
                            @click="setDemo('planning@eap.test')"
                            class="text-left p-2.5 rounded-lg bg-slate-950/70 border border-slate-800 hover:border-sky-500/50 hover:bg-slate-800/60 transition group flex items-center justify-between">
                        <div>
                            <div class="text-xs font-semibold text-slate-200 group-hover:text-sky-300">Planning</div>
                            <div class="text-[10px] text-slate-400 font-mono">planning@eap.test</div>
                        </div>
                        <span class="px-1.5 py-0.5 text-[9px] font-medium rounded bg-amber-500/10 text-amber-400 border border-amber-500/20">Planning</span>
                    </button>

                    <!-- MTC -->
                    <button type="button"
                            @click="setDemo('mtc@eap.test')"
                            class="text-left p-2.5 rounded-lg bg-slate-950/70 border border-slate-800 hover:border-sky-500/50 hover:bg-slate-800/60 transition group flex items-center justify-between">
                        <div>
                            <div class="text-xs font-semibold text-slate-200 group-hover:text-sky-300">MTC (Technician)</div>
                            <div class="text-[10px] text-slate-400 font-mono">mtc@eap.test</div>
                        </div>
                        <span class="px-1.5 py-0.5 text-[9px] font-medium rounded bg-rose-500/10 text-rose-400 border border-rose-500/20">MTC</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="text-center text-xs text-slate-500">
            &copy; {{ date('Y') }} Electronic Aircraft Portal &bull; Airworthiness & Engineering Standard
        </div>
    </div>
</x-guest-layout>
