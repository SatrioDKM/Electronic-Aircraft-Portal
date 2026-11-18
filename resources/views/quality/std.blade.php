<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold text-white tracking-tight flex items-center gap-2">
                <svg class="w-6 h-6 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
                Standardization & Quality Standards (Quality-Std)
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">SOP Perawatan, Regulasi DGCA/FAA/EASA, dan Manual Standarisasi Mutu</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        <div class="bg-slate-900/90 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
            <div class="p-5 border-b border-slate-800 flex items-center justify-between">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200">
                    Standar Operasional Prosedur & Regulasi Teknis ({{ $documents->count() }} Records)
                </h2>
                <span class="px-2.5 py-0.5 rounded text-[11px] font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                    Quality Standard
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-950/80 text-slate-400 uppercase tracking-wider border-b border-slate-800 text-[10px]">
                        <tr>
                            <th class="py-3 px-4">Standard Code</th>
                            <th class="py-3 px-4">Title</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Revision</th>
                            <th class="py-3 px-4">Effective Expiry</th>
                            <th class="py-3 px-4">Approved Authority</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($documents as $doc)
                            <tr class="hover:bg-slate-800/50 transition">
                                <td class="py-3 px-4 font-mono font-bold text-sky-400 whitespace-nowrap">
                                    {{ $doc->doc_number }}
                                </td>
                                <td class="py-3 px-4 text-slate-200 font-medium">
                                    {{ $doc->title }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                                        {{ $doc->compliance_status }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-400">
                                    Rev {{ $doc->version }}
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-300 whitespace-nowrap">
                                    {{ $doc->expiry_date ? $doc->expiry_date->format('d M Y') : 'Permanent Standard' }}
                                </td>
                                <td class="py-3 px-4 text-slate-300">
                                    {{ $doc->approvedBy->name ?? 'Chief Quality Officer' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400 text-xs">
                                    Belum ada standar mutu terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
