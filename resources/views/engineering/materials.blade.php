<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold text-white tracking-tight flex items-center gap-2">
                <svg class="w-6 h-6 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
                Monitoring Material & Spare Stock
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">Inventori Komponen Rotable, Consumable & Aviasi Tools</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        <div class="bg-slate-900/90 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
            <div class="p-5 border-b border-slate-800 flex items-center justify-between">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200">
                    Daftar Stok Material Aviasi ({{ $materials->count() }} Items)
                </h2>
                <span class="px-2.5 py-0.5 rounded text-[11px] font-semibold bg-sky-500/10 text-sky-400 border border-sky-500/20">
                    Store & Logistics
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-950/80 text-slate-400 uppercase tracking-wider border-b border-slate-800 text-[10px]">
                        <tr>
                            <th class="py-3 px-4">Part Number</th>
                            <th class="py-3 px-4">Description Name</th>
                            <th class="py-3 px-4">Category</th>
                            <th class="py-3 px-4">Current Stock</th>
                            <th class="py-3 px-4">Min. Stock</th>
                            <th class="py-3 px-4">Stock Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($materials as $item)
                            <tr class="hover:bg-slate-800/50 transition font-mono">
                                <td class="py-3 px-4 font-bold text-sky-400 whitespace-nowrap">
                                    {{ $item->part_number }}
                                </td>
                                <td class="py-3 px-4 font-sans text-slate-200 font-medium">
                                    {{ $item->name }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold
                                        @if($item->category === 'Rotable') bg-purple-500/15 text-purple-400 border border-purple-500/30
                                        @elseif($item->category === 'Consumable') bg-sky-500/15 text-sky-400 border border-sky-500/30
                                        @else bg-amber-500/15 text-amber-400 border border-amber-500/30 @endif">
                                        {{ $item->category }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 font-bold text-slate-100 whitespace-nowrap">
                                    {{ $item->stock_qty }} <span class="text-slate-500 text-[10px] font-sans">{{ $item->unit }}</span>
                                </td>
                                <td class="py-3 px-4 text-slate-400 whitespace-nowrap">
                                    {{ $item->min_stock }} <span class="text-slate-500 text-[10px] font-sans">{{ $item->unit }}</span>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap font-sans">
                                    @if ($item->stock_qty <= $item->min_stock)
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-500/15 text-rose-400 border border-rose-500/30">
                                            Re-Order Needed
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                                            Sufficient
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400 font-sans text-xs">
                                    Belum ada data material stok terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
