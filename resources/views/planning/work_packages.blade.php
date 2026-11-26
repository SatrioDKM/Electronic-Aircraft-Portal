<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-white tracking-tight flex items-center gap-2">
                    <svg class="w-6 h-6 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    Work Package & Schedule Planning
                </h1>
                <p class="text-xs text-slate-400 mt-0.5">Perencanaan Paket Perawatan, Penjadwalan, dan Penugasan Job Cards Armada</p>
            </div>

            <!-- Create WP Button -->
            <button @click="$dispatch('open-create-wp-modal')"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-amber-600 to-orange-600 hover:from-amber-500 hover:to-orange-500 text-white text-xs font-semibold rounded-xl shadow-lg shadow-amber-600/30 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Buat Work Package Baru</span>
            </button>
        </div>
    </x-slot>

    <div x-data="{
        createWpModal: false,
        addJcModal: false,
        activeWpId: null,
        activeWpNumber: '',
        openAddJc(wpId, wpNum) {
            this.activeWpId = wpId;
            this.activeWpNumber = wpNum;
            this.addJcModal = true;
        }
    }"
    @open-create-wp-modal.window="createWpModal = true"
    class="space-y-6">

        <!-- Work Package Cards List -->
        <div class="space-y-6">
            @forelse ($workPackages as $wp)
                <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-6 shadow-xl space-y-4">
                    <!-- WP Top Info -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-800">
                        <div class="flex items-start sm:items-center gap-3">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-amber-500/10 text-amber-300 border border-amber-500/30">
                                {{ $wp->wp_number }}
                            </span>
                            <div>
                                <h2 class="text-base font-bold text-white">{{ $wp->title }}</h2>
                                <p class="text-xs text-slate-400 mt-0.5">
                                    Pesawat: <strong class="text-sky-400 font-mono">{{ $wp->aircraft->registration_number ?? '-' }}</strong>
                                    ({{ $wp->aircraft->aircraftType->name ?? '' }}) &bull;
                                    Jadwal: <span class="font-mono text-slate-300">{{ $wp->planned_start->format('d M Y') }} &mdash; {{ $wp->planned_end->format('d M Y') }}</span> &bull;
                                    Planner: <span class="text-slate-300">{{ $wp->createdBy->name ?? 'Planning' }}</span>
                                </p>
                            </div>
                        </div>

                        <!-- Progress Value & Execution Button -->
                        <div class="flex items-center gap-4">
                            <div class="text-right">
                                <span class="text-[10px] text-slate-400 uppercase tracking-wider block">Penyelesaian</span>
                                <span class="text-2xl font-black text-amber-400 font-mono">{{ $wp->progress_percentage }}%</span>
                            </div>

                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold
                                @if($wp->status === 'Completed') bg-emerald-500/15 text-emerald-400 border border-emerald-500/30
                                @elseif($wp->status === 'In Progress') bg-amber-500/15 text-amber-400 border border-amber-500/30
                                @elseif($wp->status === 'Open') bg-sky-500/15 text-sky-400 border border-sky-500/30
                                @else bg-slate-800 text-slate-400 border border-slate-700 @endif">
                                {{ $wp->status }}
                            </span>

                            <a href="{{ route('mtc.routine', ['wp_id' => $wp->id]) }}"
                               class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-rose-600 hover:bg-rose-500 text-white transition shadow-md shadow-rose-600/20 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z" />
                                </svg>
                                <span>Eksekusi di MTC</span>
                            </a>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div>
                        <div class="w-full h-2.5 rounded-full bg-slate-950 border border-slate-800 overflow-hidden p-0.5">
                            <div class="h-full rounded-full bg-gradient-to-r from-amber-500 to-emerald-500 transition-all duration-300"
                                 style="width: {{ $wp->progress_percentage }}%;"></div>
                        </div>
                    </div>

                    <!-- Job Cards Header & Add JC Trigger -->
                    <div class="pt-2">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-300">
                                Daftar Job Cards ({{ $wp->jobCards->count() }} Tasks)
                            </span>

                            <button type="button"
                                    @click="openAddJc({{ $wp->id }}, '{{ $wp->wp_number }}')"
                                    class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-slate-800 hover:bg-slate-700 text-sky-400 hover:text-sky-300 border border-slate-700 transition flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                <span>+ Tambah Job Card</span>
                            </button>
                        </div>

                        <!-- Job Cards Table -->
                        <div class="overflow-x-auto rounded-xl border border-slate-800/80">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-950/80 text-slate-400 uppercase tracking-wider border-b border-slate-800 text-[10px]">
                                    <tr>
                                        <th class="py-2.5 px-3">JC Number</th>
                                        <th class="py-2.5 px-3">ATA Chapter</th>
                                        <th class="py-2.5 px-3">Task Description</th>
                                        <th class="py-2.5 px-3">Status</th>
                                        <th class="py-2.5 px-3">Teknisi / Inspektur</th>
                                        <th class="py-2.5 px-3">Completed At</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-800/80 font-mono">
                                    @forelse ($wp->jobCards as $jc)
                                        <tr class="hover:bg-slate-800/40 transition">
                                            <td class="py-2.5 px-3 text-sky-400 font-bold whitespace-nowrap">{{ $jc->jc_number }}</td>
                                            <td class="py-2.5 px-3 text-slate-400 whitespace-nowrap">ATA {{ $jc->ataChapter->chapter_code ?? '-' }}</td>
                                            <td class="py-2.5 px-3 font-sans text-slate-200">{{ $jc->task_title }}</td>
                                            <td class="py-2.5 px-3 whitespace-nowrap font-sans">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold
                                                    @if($jc->status === 'Completed' || $jc->status === 'Inspected') bg-emerald-500/15 text-emerald-400 border border-emerald-500/30
                                                    @elseif($jc->status === 'In Progress') bg-sky-500/15 text-sky-400 border border-sky-500/30
                                                    @else bg-slate-800 text-slate-400 border border-slate-700 @endif">
                                                    {{ $jc->status }}
                                                </span>
                                            </td>
                                            <td class="py-2.5 px-3 font-sans text-slate-300 text-[11px] whitespace-nowrap">
                                                {{ $jc->completedBy->name ?? 'Belum ditugaskan' }}
                                                @if ($jc->inspectedBy)
                                                    <span class="text-emerald-400 text-[10px] block font-mono">&check; {{ $jc->inspectedBy->name }}</span>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3 text-slate-400 text-[11px] whitespace-nowrap">
                                                {{ $jc->completed_at ? $jc->completed_at->format('Y-m-d H:i') : '-' }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="py-4 text-center font-sans text-slate-500 text-xs">
                                                Belum ada Job Card untuk paket kerja ini. Klik "+ Tambah Job Card" di atas.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-8 rounded-2xl bg-slate-900 border border-slate-800 text-center text-slate-400 text-xs">
                    Belum ada Work Package terdaftar. Klik tombol "Buat Work Package Baru" di sudut kanan atas.
                </div>
            @endforelse
        </div>

        <!-- MODAL: Buat Work Package Baru -->
        <div x-show="createWpModal"
             class="fixed inset-0 z-50 overflow-y-auto"
             style="display: none;">
            <div class="min-h-screen px-4 flex items-center justify-center">
                <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm"
                     @click="createWpModal = false"></div>

                <div class="relative bg-slate-900 border border-slate-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl z-10">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                        <h3 class="text-base font-bold text-white flex items-center gap-2">
                            <svg class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Buat Work Package Perawatan Baru
                        </h3>
                        <button @click="createWpModal = false" class="text-slate-400 hover:text-white">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('planning.work_packages.store') }}" class="mt-4 space-y-4">
                        @csrf

                        <!-- Aircraft -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                Target Pesawat
                            </label>
                            <select name="aircraft_id" required class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs font-mono focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                <option value="">-- Pilih Pesawat --</option>
                                @foreach ($aircrafts as $ac)
                                    <option value="{{ $ac->id }}">
                                        {{ $ac->registration_number }} - {{ $ac->aircraftType->name ?? '' }} (Status: {{ $ac->status }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- WP Number -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                Nomor Work Package (WP Number)
                            </label>
                            <input type="text" name="wp_number" required placeholder="misal: WP-2026-002"
                                   class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs font-mono uppercase focus:ring-2 focus:ring-amber-500 focus:outline-none" />
                        </div>

                        <!-- Title -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                Judul / Jenis Paket Perawatan
                            </label>
                            <input type="text" name="title" required placeholder="misal: C-Check PK-EAP01 48-Month Inspection"
                                   class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none" />
                        </div>

                        <!-- Schedule Dates -->
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                    Planned Start
                                </label>
                                <input type="date" name="planned_start" required value="{{ date('Y-m-d') }}"
                                       class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs font-sans focus:ring-2 focus:ring-amber-500 focus:outline-none" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                    Planned End
                                </label>
                                <input type="date" name="planned_end" required value="{{ date('Y-m-d', strtotime('+10 days')) }}"
                                       class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs font-sans focus:ring-2 focus:ring-amber-500 focus:outline-none" />
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-800 flex items-center justify-end gap-2">
                            <button type="button" @click="createWpModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white bg-slate-800">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-amber-600 hover:bg-amber-500 shadow-lg shadow-amber-600/30">
                                Buat Work Package
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- MODAL: Tambah Job Card ke Work Package -->
        <div x-show="addJcModal"
             class="fixed inset-0 z-50 overflow-y-auto"
             style="display: none;">
            <div class="min-h-screen px-4 flex items-center justify-center">
                <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm"
                     @click="addJcModal = false"></div>

                <div class="relative bg-slate-900 border border-slate-800 rounded-2xl max-w-md w-full p-6 shadow-2xl z-10">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                        <div>
                            <h3 class="text-base font-bold text-white flex items-center gap-2">
                                <svg class="w-5 h-5 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                Tambah Job Card Baru
                            </h3>
                            <p class="text-xs text-slate-400 mt-0.5">Ke dalam Work Package: <span class="text-amber-400 font-mono font-bold" x-text="activeWpNumber"></span></p>
                        </div>
                        <button @click="addJcModal = false" class="text-slate-400 hover:text-white">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form :action="'{{ url('/planning/work-packages') }}/' + activeWpId + '/job-cards'" method="POST" class="mt-4 space-y-4">
                        @csrf

                        <!-- JC Number -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                Nomor Job Card (JC Number)
                            </label>
                            <input type="text" name="jc_number" required placeholder="misal: JC-2026-001-06"
                                   class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs font-mono uppercase focus:ring-2 focus:ring-sky-500 focus:outline-none" />
                        </div>

                        <!-- ATA Chapter -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                ATA Chapter
                            </label>
                            <select name="ata_chapter_id" required class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-none">
                                <option value="">-- Pilih ATA Chapter --</option>
                                @foreach ($ataChapters as $ata)
                                    <option value="{{ $ata->id }}">ATA {{ $ata->chapter_code }} - {{ $ata->title }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Task Title -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                Deskripsi Tugas (Task Title)
                            </label>
                            <textarea name="task_title" required rows="3" placeholder="Deskripsikan inspeksi atau perawatan yang harus dilakukan teknisi..."
                                      class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-none"></textarea>
                        </div>

                        <div class="pt-4 border-t border-slate-800 flex items-center justify-end gap-2">
                            <button type="button" @click="addJcModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white bg-slate-800">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-sky-600 hover:bg-sky-500 shadow-lg shadow-sky-600/30">
                                Tambahkan Job Card
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
