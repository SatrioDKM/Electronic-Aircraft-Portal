<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold text-white tracking-tight flex items-center gap-2">
                <svg class="w-6 h-6 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                Airworthiness Directives & Service Bulletins (AD - SB)
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">Pemantauan Kepatuhan Mandatori AD Otoritas Penerbangan & Buletin Layanan Manufaktur</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        <div class="bg-slate-900/90 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
            <div class="p-5 border-b border-slate-800 flex items-center justify-between">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200">
                    AD / SB Compliance Tracking List ({{ $documents->count() }} Records)
                </h2>
                <span class="px-2.5 py-0.5 rounded text-[11px] font-semibold bg-sky-500/10 text-sky-400 border border-sky-500/20">
                    Mandatory Airworthiness
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-950/80 text-slate-400 uppercase tracking-wider border-b border-slate-800 text-[10px]">
                        <tr>
                            <th class="py-3 px-4">AD/SB Directive No</th>
                            <th class="py-3 px-4">Subject Description</th>
                            <th class="py-3 px-4">Applicable Unit</th>
                            <th class="py-3 px-4">Associated Part</th>
                            <th class="py-3 px-4">Compliance Status</th>
                            <th class="py-3 px-4">Engineered By</th>
                            <th class="py-3 px-4">QA Sign-Off</th>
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
                                <td class="py-3 px-4 whitespace-nowrap font-mono font-bold text-sky-300">
                                    {{ $doc->aircraft->registration_number ?? 'Fleet Wide' }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap font-mono text-slate-400">
                                    {{ $doc->part->part_number ?? '-' }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold
                                        @if($doc->compliance_status === 'Complied' || $doc->compliance_status === 'Approved') bg-emerald-500/15 text-emerald-400 border border-emerald-500/30
                                        @elseif($doc->compliance_status === 'In Progress') bg-amber-500/15 text-amber-400 border border-amber-500/30
                                        @else bg-slate-800 text-slate-400 border border-slate-700 @endif">
                                        {{ $doc->compliance_status }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-slate-300">
                                    {{ $doc->uploadedBy->name ?? 'Engineering' }}
                                </td>
                                <td class="py-3 px-4 text-slate-300">
                                    {{ $doc->approvedBy->name ?? 'Pending Review' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-400 text-xs">
                                    Belum ada data AD-SB terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
