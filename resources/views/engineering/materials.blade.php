<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h2 class="font-bold text-xl text-white tracking-tight flex items-center gap-2">
                    <svg class="w-6 h-6 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    Engineering — Material & Spare Inventory Monitoring
                </h2>
                <p class="text-xs text-slate-300 mt-1">
                    Pemantauan inventaris material suku cadang (Consumable, Rotable, Tools) dan level stok minimum.
                </p>
            </div>
            @can('manage_engineering')
            <button @click="$dispatch('open-modal', 'add-material-modal')" 
                    class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Tambah Material Baru
            </button>
            @endcan
        </div>
    </x-slot>

    <div class="py-6" x-data="{ 
        stockModal: false, 
        selectedMaterial: null, 
        stockAction: 'in', 
        stockQty: 1, 
        stockNotes: '',
        openStock(material, action) {
            this.selectedMaterial = material;
            this.stockAction = action;
            this.stockQty = 1;
            this.stockNotes = '';
            this.stockModal = true;
        }
    }">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Alerts / Session Messages -->
            @if(session('success'))
                <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 text-sm rounded shadow-sm flex items-center gap-2">
                    <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div class="p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 text-sm rounded shadow-sm flex items-center gap-2">
                    <svg class="w-5 h-5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <!-- Summary KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Item</p>
                    <p class="text-2xl font-black text-slate-800 mt-1">{{ $materials->count() }}</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Part number terdaftar</p>
                </div>
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                    <p class="text-xs font-semibold text-rose-600 uppercase tracking-wider">Low Stock Alert</p>
                    <p class="text-2xl font-black text-rose-600 mt-1">
                        {{ $materials->filter(fn($m) => $m->stock_qty <= $m->min_stock)->count() }}
                    </p>
                    <p class="text-[11px] text-rose-500 mt-0.5">Stok &le; Min Stock</p>
                </div>
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                    <p class="text-xs font-semibold text-blue-600 uppercase tracking-wider">Consumables</p>
                    <p class="text-2xl font-black text-blue-700 mt-1">
                        {{ $materials->where('category', 'Consumable')->count() }}
                    </p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Oils, Seals, Filters, dll</p>
                </div>
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                    <p class="text-xs font-semibold text-purple-600 uppercase tracking-wider">Rotables & Tools</p>
                    <p class="text-2xl font-black text-purple-700 mt-1">
                        {{ $materials->whereIn('category', ['Rotable', 'Tools'])->count() }}
                    </p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Komponen putar & GSE</p>
                </div>
            </div>

            <!-- Filter & Search Bar -->
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                <form action="{{ route('engineering.materials') }}" method="GET" class="flex flex-col sm:flex-row gap-3 items-center justify-between">
                    <div class="flex flex-1 gap-3 w-full">
                        <div class="relative flex-1">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari Part Number atau Nama Material..." 
                                   class="w-full pl-9 pr-4 py-2 text-xs font-semibold text-slate-900 bg-white border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 placeholder:text-slate-500">
                        </div>
                        <select name="category" class="text-xs font-semibold text-slate-900 bg-white border border-slate-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
                            <option value="" class="text-slate-900 bg-white font-semibold">Semua Kategori</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat }}" class="text-slate-900 bg-white" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="px-4 py-2 bg-slate-800 text-white text-xs font-semibold rounded-lg hover:bg-slate-700">Filter</button>
                        @if(request()->hasAny(['search', 'category']))
                            <a href="{{ route('engineering.materials') }}" class="px-3 py-2 bg-slate-100 text-slate-600 text-xs font-medium rounded-lg hover:bg-slate-200">Reset</a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Materials Table -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="py-3 px-4">Part Number</th>
                                <th class="py-3 px-4">Nama Material</th>
                                <th class="py-3 px-4">Kategori</th>
                                <th class="py-3 px-4 text-center">Stok Saat Ini</th>
                                <th class="py-3 px-4 text-center">Min. Stok</th>
                                <th class="py-3 px-4 text-center">Status Stok</th>
                                @can('manage_engineering')
                                <th class="py-3 px-4 text-right">Aksi Cepat</th>
                                @endcan
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse($materials as $material)
                                @php
                                    $isLowStock = $material->stock_qty <= $material->min_stock;
                                @endphp
                                <tr class="hover:bg-slate-50 transition {{ $isLowStock ? 'bg-rose-50/40' : '' }}">
                                    <td class="py-3 px-4 font-mono font-bold text-slate-900">{{ $material->part_number }}</td>
                                    <td class="py-3 px-4 font-medium">{{ $material->name }}</td>
                                    <td class="py-3 px-4">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold
                                            {{ $material->category === 'Consumable' ? 'bg-blue-100 text-blue-700' : '' }}
                                            {{ $material->category === 'Rotable' ? 'bg-purple-100 text-purple-700' : '' }}
                                            {{ $material->category === 'Tools' ? 'bg-emerald-100 text-emerald-700' : '' }}">
                                            {{ $material->category }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="font-bold text-sm {{ $isLowStock ? 'text-rose-600' : 'text-slate-800' }}">
                                            {{ $material->stock_qty }}
                                        </span>
                                        <span class="text-slate-400 text-[11px] ml-0.5">{{ $material->unit }}</span>
                                    </td>
                                    <td class="py-3 px-4 text-center font-medium text-slate-500">
                                        {{ $material->min_stock }} {{ $material->unit }}
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        @if($isLowStock)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 animate-pulse">
                                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                                CRITICAL LOW STOCK
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-700">
                                                Adequate
                                            </span>
                                        @endif
                                    </td>
                                    @can('manage_engineering')
                                    <td class="py-3 px-4 text-right">
                                        <div class="inline-flex items-center gap-1">
                                            <button @click="openStock({{ $material }}, 'in')" 
                                                    title="Stock In / Terima Barang"
                                                    class="px-2 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded text-xs font-semibold flex items-center gap-1 transition">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                                In
                                            </button>
                                            <button @click="openStock({{ $material }}, 'out')" 
                                                    title="Stock Out / Pengeluaran"
                                                    class="px-2 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded text-xs font-semibold flex items-center gap-1 transition">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/></svg>
                                                Out
                                            </button>
                                        </div>
                                    </td>
                                    @endcan
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-8 text-center text-slate-400">
                                        Tidak ada material yang cocok dengan filter atau belum ada data.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <!-- MODAL STOCK IN / OUT -->
        <div x-show="stockModal" style="display: none;" 
             class="fixed inset-0 z-50 overflow-y-auto" 
             aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="stockModal" x-transition.opacity class="fixed inset-0 bg-slate-900 bg-opacity-60 backdrop-blur-sm transition-opacity" @click="stockModal = false"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="stockModal" x-transition class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full border border-slate-100">
                    <form :action="'{{ url('/engineering/materials') }}/' + (selectedMaterial ? selectedMaterial.id : '') + '/stock'" method="POST">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="action" :value="stockAction">

                        <div class="p-6">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center"
                                         :class="stockAction === 'in' ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600'">
                                        <template x-if="stockAction === 'in'">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                        </template>
                                        <template x-if="stockAction === 'out'">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/></svg>
                                        </template>
                                    </div>
                                    <div>
                                        <h3 class="font-bold text-slate-800 text-base" x-text="stockAction === 'in' ? 'Penerimaan Stok (Stock In)' : 'Pengeluaran Stok (Stock Out)'"></h3>
                                        <p class="text-xs text-slate-500" x-text="selectedMaterial ? selectedMaterial.part_number + ' - ' + selectedMaterial.name : ''"></p>
                                    </div>
                                </div>
                                <button type="button" @click="stockModal = false" class="text-slate-400 hover:text-slate-600">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>

                            <div class="mt-4 space-y-4">
                                <div class="bg-slate-50 p-3 rounded-lg text-xs flex justify-between items-center text-slate-600">
                                    <span>Stok Saat Ini:</span>
                                    <span class="font-bold text-slate-800 text-sm" x-text="(selectedMaterial ? selectedMaterial.stock_qty : 0) + ' ' + (selectedMaterial ? selectedMaterial.unit : '')"></span>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                                        Jumlah <span x-text="stockAction === 'in' ? 'Masuk' : 'Keluar'"></span> *
                                    </label>
                                    <div class="relative">
                                        <input type="number" name="quantity" min="1" x-model="stockQty" required
                                               class="w-full text-sm font-bold text-slate-900 bg-white border border-slate-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan / Keterangan (Opsional)</label>
                                    <textarea name="notes" rows="2" x-model="stockNotes" placeholder="Nomor PO / Surat Jalan / Task JC..."
                                              class="w-full text-xs font-medium text-slate-900 bg-white border border-slate-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-500 placeholder:text-slate-500"></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="bg-slate-50 px-6 py-3 flex items-center justify-end gap-2 border-t border-slate-100">
                            <button type="button" @click="stockModal = false" 
                                    class="px-4 py-2 text-xs font-medium text-slate-600 hover:bg-slate-200 rounded-lg transition">Batal</button>
                            <button type="submit" 
                                    :class="stockAction === 'in' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700'"
                                    class="px-5 py-2 text-xs font-semibold text-white rounded-lg transition">
                                Simpan Perubahan Stok
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- MODAL TAMBAH MATERIAL BARU -->
        <x-modal name="add-material-modal" focusable>
            <form action="{{ route('engineering.materials.store') }}" method="POST" class="p-6">
                @csrf
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="font-bold text-slate-800 text-base">Registrasi Material / Suku Cadang Baru</h3>
                    <button type="button" @click="$dispatch('close')" class="text-slate-400 hover:text-slate-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="mt-4 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Part Number *</label>
                            <input type="text" name="part_number" required placeholder="Contoh: MS20470AD4-4" 
                                   class="w-full text-xs font-bold text-slate-900 bg-white border border-slate-300 rounded-lg px-3 py-2 font-mono uppercase focus:ring-2 focus:ring-blue-500 placeholder:text-slate-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori *</label>
                            <select name="category" required class="w-full text-xs font-semibold text-slate-900 bg-white border border-slate-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
                                <option value="Consumable" class="text-slate-900 bg-white">Consumable (Habis Pakai)</option>
                                <option value="Rotable" class="text-slate-900 bg-white">Rotable (Komponen Putar)</option>
                                <option value="Tools" class="text-slate-900 bg-white">Tools (Peralatan GSE)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Material / Deskripsi *</label>
                        <input type="text" name="name" required placeholder="Contoh: Solid Rivet Aluminum Universal Head" 
                               class="w-full text-xs font-medium text-slate-900 bg-white border border-slate-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 placeholder:text-slate-500">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Stok Awal *</label>
                            <input type="number" name="stock_qty" min="0" value="0" required 
                                   class="w-full text-xs font-bold text-slate-900 bg-white border border-slate-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Satuan (Unit) *</label>
                            <input type="text" name="unit" required placeholder="EA / QTS / LBS / SET" value="EA" 
                                   class="w-full text-xs font-bold text-slate-900 bg-white border border-slate-300 rounded-lg px-3 py-2 uppercase focus:ring-2 focus:ring-blue-500 placeholder:text-slate-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Min. Stok *</label>
                            <input type="number" name="min_stock" min="0" value="5" required 
                                   class="w-full text-xs font-bold text-slate-900 bg-white border border-slate-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div> 
                                   class="w-full text-xs border border-slate-300 rounded-lg px-3 py-2 uppercase focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Min. Stok *</label>
                            <input type="number" name="min_stock" min="0" value="5" required 
                                   class="w-full text-xs border border-slate-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-2 border-t border-slate-100 pt-4">
                    <button type="button" @click="$dispatch('close')" 
                            class="px-4 py-2 text-xs font-medium text-slate-600 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" 
                            class="px-5 py-2 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm">
                        Simpan Material
                    </button>
                </div>
            </form>
        </x-modal>
    </div>
</x-app-layout>
