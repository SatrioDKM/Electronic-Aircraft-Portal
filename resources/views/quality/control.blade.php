<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold text-white tracking-tight flex items-center gap-2">
                <svg class="w-6 h-6 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Quality Assurance & Quality Control (QC)
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">Surveilans Mutu, Pengawasan Kelaikan Udara, dan Catatan Inspeksi Mutu</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        <div class="bg-slate-900/90 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
            <div class="p-5 border-b border-slate-800 flex items-center justify-between">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200">
                    Dokumen & Laporan Quality Control ({{ $documents->count() }} Records)
                </h2>
                <span class="px-2.5 py-0.5 rounded text-[11px] font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                    Pilar Quality
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-950/80 text-slate-400 uppercase tracking-wider border-b border-slate-800 text-[10px]">
                        <tr>
                            <th class="py-3 px-4">Doc Number</th>
                            <th class="py-3 px-4">Title & Subject</th>
                            <th class="py-3 px-4">Compliance Status</th>
                            <th class="py-3 px-4">Version</th>
                            <th class="py-3 px-4">Expiry Date</th>
                            <th class="py-3 px-4">Uploaded By</th>
                            <th class="py-3 px-4">Approved By</th>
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
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold
                                        @if($doc->compliance_status === 'Approved' || $doc->compliance_status === 'Complied') bg-emerald-500/15 text-emerald-400 border border-emerald-500/30
                                        @elseif($doc->compliance_status === 'In Progress') bg-amber-500/15 text-amber-400 border border-amber-500/30
                                        @else bg-slate-800 text-slate-400 border border-slate-700 @endif">
                                        {{ $doc->compliance_status }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-400">
                                    v{{ $doc->version }}
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-300 whitespace-nowrap">
                                    {{ $doc->expiry_date ? $doc->expiry_date->format('d M Y') : '-' }}
                                </td>
                                <td class="py-3 px-4 text-slate-300">
                                    {{ $doc->uploadedBy->name ?? 'QA Officer' }}
                                </td>
                                <td class="py-3 px-4 text-slate-300">
                                    {{ $doc->approvedBy->name ?? 'Pending Review' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-400 text-xs">
                                    Belum ada dokumen Quality Control terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
