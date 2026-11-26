<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-900">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'EAP — Electronic Aircraft Portal') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- In-Browser PDF.js Library (Client-Side Rendering) -->
    <script src="{{ asset('vendor/pdfjs/pdf.min.js') }}"></script>
    <script>
        if (window.pdfjsLib) {
            window.pdfjsLib.GlobalWorkerOptions.workerSrc = "{{ asset('vendor/pdfjs/pdf.worker.min.js') }}";
        }
    </script>
</head>
<body class="h-full font-sans antialiased bg-slate-950 text-slate-100" x-data="{ sidebarOpen: false }">
    <div class="min-h-full flex flex-col lg:flex-row">

        <!-- Mobile Sidebar Backdrop -->
        <div x-show="sidebarOpen"
             x-transition:enter="transition-opacity ease-linear duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-linear duration-300"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="sidebarOpen = false"
             class="fixed inset-0 bg-slate-950/80 z-40 lg:hidden backdrop-blur-sm"
             style="display: none;"></div>

        <!-- Left Sidebar -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="print:hidden fixed inset-y-0 left-0 z-50 w-72 bg-slate-900/95 border-r border-slate-800 flex flex-col transition-transform duration-300 ease-in-out lg:static lg:translate-x-0 shrink-0">

            <!-- Sidebar Header -->
            <div class="h-16 flex items-center justify-between px-6 border-b border-slate-800 bg-slate-900">
                <a href="{{ route('dashboard') }}" class="flex items-center space-x-3 group">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-sky-500 to-blue-600 flex items-center justify-center shadow-lg shadow-sky-500/20 ring-1 ring-sky-400/30 group-hover:scale-105 transition">
                        <svg class="w-6 h-6 text-white transform -rotate-45" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                        </svg>
                    </div>
                    <div>
                        <span class="text-lg font-bold text-white tracking-wide block leading-none">EAP</span>
                        <span class="text-[10px] font-semibold text-sky-400 tracking-wider uppercase">Aircraft Portal</span>
                    </div>
                </a>
                <button @click="sidebarOpen = false" class="text-slate-400 hover:text-white lg:hidden">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- User Status Card in Sidebar -->
            <div class="px-5 py-4 border-b border-slate-800/80 bg-slate-950/40">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-sky-600 to-indigo-600 flex items-center justify-center text-white font-bold text-sm shadow">
                        {{ substr(Auth::user()->name ?? 'U', 0, 1) }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-slate-100 truncate">
                            {{ Auth::user()->name }}
                        </p>
                        <div class="flex items-center gap-1.5 mt-0.5">
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-sky-500/20 text-sky-300 border border-sky-500/30">
                                {{ Auth::user()->roles->first()?->name ?? 'User' }}
                            </span>
                            <!-- <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-slate-800 text-slate-400">
                                {{ Auth::user()->division }}
                            </span> -->
                        </div>
                    </div>
                </div>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 overflow-y-auto px-4 py-4 space-y-6 text-sm">
                <!-- General Section -->
                <div class="space-y-1">
                    <a href="{{ route('dashboard') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('dashboard') ? 'bg-sky-600 text-white shadow-lg shadow-sky-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-5 h-5 text-sky-400 {{ request()->routeIs('dashboard') ? 'text-white' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        <span>Dashboard</span>
                    </a>

                    <a href="{{ route('engineering.aircrafts') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('engineering.aircrafts*') ? 'bg-sky-600 text-white shadow-lg shadow-sky-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-5 h-5 text-sky-400 {{ request()->routeIs('engineering.aircrafts*') ? 'text-white' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                        <span>Master Pesawat</span>
                    </a>
                </div>

                @php
                    $userDivKey = strtolower(trim((string) (Auth::user()->division ?: Auth::user()->roles->first()?->name)));
                    $defaultPillars = ['quality', 'engineering', 'planning', 'mtc'];
                    $pillarOrder = in_array($userDivKey, $defaultPillars, true)
                        ? array_values(array_unique(array_merge([$userDivKey], $defaultPillars)))
                        : $defaultPillars;
                @endphp

                @foreach ($pillarOrder as $pillar)
                    @if ($pillar === 'quality')
                        <!-- PILAR QUALITY -->
                        @can('view_quality')
                        <div>
                            <div class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-emerald-400/90 flex items-center justify-between">
                                <span>Pilar Quality</span>
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            </div>
                            <div class="space-y-1">
                                <a href="{{ route('quality.control') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('quality.control') ? 'bg-emerald-600/20 text-emerald-300 border border-emerald-500/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-200' }}">
                                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Quality Control</span>
                                </a>
                                <a href="{{ route('quality.std') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('quality.std') ? 'bg-emerald-600/20 text-emerald-300 border border-emerald-500/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-200' }}">
                                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                    </svg>
                                    <span>Standardization (Std)</span>
                                </a>
                                <a href="{{ route('quality.audit') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('quality.audit') ? 'bg-emerald-600/20 text-emerald-300 border border-emerald-500/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-200' }}">
                                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                    <span>Audit Trail</span>
                                </a>
                            </div>
                        </div>
                        @endcan
                    @elseif ($pillar === 'engineering')
                        <!-- PILAR ENGINEERING -->
                        @can('view_engineering')
                        <div>
                            <div class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-sky-400/90 flex items-center justify-between">
                                <span>Pilar Engineering</span>
                                <span class="w-1.5 h-1.5 rounded-full bg-sky-400"></span>
                            </div>
                            <div class="space-y-1">
                                <a href="{{ route('engineering.components') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('engineering.components*') ? 'bg-sky-600/20 text-sky-300 border border-sky-500/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-200' }}">
                                    <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>Component Status</span>
                                </a>
                                <a href="{{ route('engineering.modifications') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('engineering.modifications') ? 'bg-sky-600/20 text-sky-300 border border-sky-500/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-200' }}">
                                    <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                    <span>Modifikasi</span>
                                </a>
                                <a href="{{ route('engineering.ad_sb') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('engineering.ad_sb') ? 'bg-sky-600/20 text-sky-300 border border-sky-500/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-200' }}">
                                    <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    <span>AD - SB</span>
                                </a>
                                <a href="{{ route('engineering.ad_list') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('engineering.ad_list*') ? 'bg-sky-600/20 text-sky-300 border border-sky-500/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-200' }}">
                                    <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>AD List</span>
                                </a>
                                <a href="{{ route('engineering.sb_list') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('engineering.sb_list*') ? 'bg-sky-600/20 text-sky-300 border border-sky-500/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-200' }}">
                                    <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                    <span>SB List</span>
                                </a>
                                <a href="{{ route('engineering.component_status_list') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('engineering.component_status_list*') ? 'bg-sky-600/20 text-sky-300 border border-sky-500/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-200' }}">
                                    <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4" />
                                    </svg>
                                    <span>Component Status List</span>
                                </a>
                                <a href="{{ route('engineering.materials') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('engineering.materials') ? 'bg-sky-600/20 text-sky-300 border border-sky-500/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-200' }}">
                                    <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                    </svg>
                                    <span>Monitoring Material</span>
                                </a>
                            </div>
                        </div>
                        @endcan
                    @elseif ($pillar === 'planning')
                        <!-- PILAR PLANNING -->
                        @can('view_planning')
                        <div>
                            <div class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-amber-400/90 flex items-center justify-between">
                                <span>Pilar Planning</span>
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                            </div>
                            <div class="space-y-1">
                                <a href="{{ route('planning.work_packages') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('planning.work_packages') ? 'bg-amber-600/20 text-amber-300 border border-amber-500/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-200' }}">
                                    <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <span>Work Package & Schedule</span>
                                </a>
                                @php
                                    $defaultPlanningAc = \App\Models\Aircraft::where('registration_number', 'PK-NYU')->first() ?? \App\Models\Aircraft::first();
                                @endphp
                                @if ($defaultPlanningAc)
                                    <a href="{{ route('engineering.aircrafts.planning', $defaultPlanningAc) }}"
                                       class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('engineering.aircrafts.planning*') ? 'bg-amber-600/20 text-amber-300 border border-amber-500/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-200' }}">
                                        <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2" />
                                        </svg>
                                        <span>Workspace Planning</span>
                                    </a>
                                @endif
                                <a href="{{ route('mtc.routine') }}"
                                   class="flex items-center justify-between px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('mtc.routine') ? 'bg-amber-600/20 text-amber-300 border border-amber-500/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-200' }}">
                                    <span class="flex items-center gap-3">
                                        <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z" />
                                        </svg>
                                        <span>MTC Rutin Execution</span>
                                    </span>
                                    <span class="text-[9px] px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-300 border border-amber-500/30 uppercase font-bold">Planning</span>
                                </a>
                            </div>
                        </div>
                        @endcan
                    @elseif ($pillar === 'mtc')
                        <!-- PILAR MTC -->
                        @can('view_mtc')
                        <div>
                            <div class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-rose-400/90 flex items-center justify-between">
                                <span>Pilar MTC</span>
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-400"></span>
                            </div>
                            <div class="space-y-1">
                                <a href="{{ route('mtc.dmi') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('mtc.dmi*') ? 'bg-rose-600/20 text-rose-300 border border-rose-500/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-200' }}">
                                    <svg class="w-4 h-4 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                                    </svg>
                                    <span>Summary DMI</span>
                                </a>
                                <a href="{{ route('mtc.flight_logs') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('mtc.flight_logs*') ? 'bg-rose-600/20 text-rose-300 border border-rose-500/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-200' }}">
                                    <svg class="w-4 h-4 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Flight Log Input</span>
                                </a>
                            </div>
                        </div>
                        @endcan
                    @endif
                @endforeach

                <!-- SYSTEM ACCESS -->
                @can('manage_roles')
                <div>
                    <div class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-purple-400/90 flex items-center justify-between">
                        <span>System Access</span>
                        <span class="w-1.5 h-1.5 rounded-full bg-purple-400"></span>
                    </div>
                    <div class="space-y-1">
                        <a href="{{ route('settings.roles') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('settings.roles') ? 'bg-purple-600/20 text-purple-300 border border-purple-500/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-200' }}">
                            <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                            <span>Role & Permission Matrix</span>
                        </a>
                    </div>
                </div>
                @endcan
            </nav>

            <!-- Sidebar Footer -->
            <div class="p-4 border-t border-slate-800">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold text-rose-400 hover:bg-rose-500/10 hover:text-rose-300 border border-rose-500/20 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span>Sign Out</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content Wrapper -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">

            <!-- Topbar -->
            <header class="print:hidden min-h-16 py-2.5 bg-slate-900/80 border-b border-slate-800 backdrop-blur-md flex flex-wrap sm:flex-nowrap items-center justify-between gap-2.5 px-4 sm:px-6 z-20 shrink-0">
                <div class="flex items-center gap-3 min-w-0 flex-1">
                    <button @click="sidebarOpen = true" class="p-2 text-slate-400 hover:text-white rounded-lg lg:hidden shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    @isset($header)
                        <div class="min-w-0 flex-1">{{ $header }}</div>
                    @else
                        <h2 class="text-base sm:text-lg font-semibold text-white truncate">EAP Electronic Aviation Portal</h2>
                    @endisset
                </div>

                <div class="flex items-center gap-2 sm:gap-3 shrink-0 ml-auto">
                    <!-- Division Badge -->
                    <div class="hidden md:flex items-center gap-2 px-3 py-1 rounded-lg bg-slate-800/80 border border-slate-700/60 text-xs">
                        <span class="text-slate-400">Division:</span>
                        <span class="font-semibold text-sky-400">{{ Auth::user()->division }}</span>
                    </div>

                    <!-- Role Badge -->
                    <div class="hidden sm:flex items-center gap-2 px-3 py-1 rounded-lg bg-sky-500/10 border border-sky-500/30 text-xs text-sky-300 font-semibold">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span>{{ Auth::user()->roles->first()?->name ?? 'User' }}</span>
                    </div>

                    <!-- User Dropdown -->
                    <div x-data="{ open: false }" class="relative">
                        <button @click="open = !open" class="flex items-center space-x-2 p-1.5 rounded-xl hover:bg-slate-800 text-slate-300 hover:text-white transition">
                            <div class="w-8 h-8 rounded-lg bg-slate-800 border border-slate-700 flex items-center justify-center font-bold text-xs text-sky-400">
                                {{ substr(Auth::user()->name ?? 'U', 0, 2) }}
                            </div>
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open"
                             @click.outside="open = false"
                             class="absolute right-0 mt-2 w-48 rounded-xl bg-slate-900 border border-slate-800 shadow-2xl py-1 text-sm z-50"
                             style="display: none;">
                            <div class="px-4 py-2 border-b border-slate-800 text-xs text-slate-400">
                                Signed in as <span class="font-bold text-white block truncate">{{ Auth::user()->email }}</span>
                            </div>
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-slate-300 hover:bg-slate-800 hover:text-white transition">
                                Profile Settings
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-rose-400 hover:bg-rose-500/10 hover:text-rose-300 transition">
                                    Sign Out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Main Scrollable Content -->
            <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 bg-slate-950">
                <!-- Alerts / Flash Messages -->
                @if (session('success'))
                    <div class="mb-6 p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <svg class="w-5 h-5 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span class="text-sm font-medium">{{ session('success') }}</span>
                        </div>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-6 p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <svg class="w-5 h-5 text-rose-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span class="text-sm font-medium">{{ session('error') }}</span>
                        </div>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    <!-- Universal In-Browser PDF Viewer Modal (Prevents IDM Download Interception) -->
    <x-pdf-viewer-modal />
    <x-evidence-preview-modal />
</body>
</html>
