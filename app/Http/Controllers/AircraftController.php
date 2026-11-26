<?php

namespace App\Http\Controllers;

use App\Models\Aircraft;
use App\Models\AircraftType;
use App\Models\AtaChapter;
use App\Models\AuditLog;
use App\Models\Manufacturer;
use App\Models\Part;
use App\Models\PartHistory;
use App\Models\TechnicalDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AircraftController extends Controller
{
    public function index(): View
    {
        $manufacturers = Manufacturer::with([
            'aircraftTypes.aircrafts.parts',
            'aircraftTypes.aircrafts.flightLogs' => function ($query) {
                $query->with('recordedBy')->orderByDesc('flight_date')->orderByDesc('id');
            },
        ])->get();
        $aircraftTypes = AircraftType::with('manufacturer')->orderBy('name')->get();

        return view('engineering.aircrafts', compact('manufacturers', 'aircraftTypes'));
    }

    public function show(Aircraft $aircraft): View
    {
        $aircraft->load(['aircraftType.manufacturer']);

        // Hierarki ATA Chapter: Parent dengan Children & Part count
        $parentChapters = AtaChapter::whereNull('parent_id')
            ->with(['children' => function ($q) use ($aircraft) {
                $q->withCount(['parts' => function ($pq) use ($aircraft) {
                    $pq->where('aircraft_id', $aircraft->id);
                }]);
            }])
            ->withCount(['parts' => function ($pq) use ($aircraft) {
                $pq->where('aircraft_id', $aircraft->id);
            }])
            ->orderBy('chapter_code')
            ->get();

        // Parts terdaftar pada unit pesawat ini
        $parts = Part::where('aircraft_id', $aircraft->id)
            ->with(['ataChapter.parent', 'technicalDocuments', 'histories.recordedBy'])
            ->orderBy('name')
            ->get();

        // Riwayat event maintenance / part histories pada unit pesawat ini
        $histories = PartHistory::where('aircraft_id', $aircraft->id)
            ->with(['part.ataChapter', 'recordedBy'])
            ->latest('event_date')
            ->latest('id')
            ->get();

        // Dokumen arsip & scan PDF teknis sub-chapter pada unit pesawat ini
        $chapterDocs = TechnicalDocument::where('aircraft_id', $aircraft->id)
            ->whereNotNull('ata_chapter_id')
            ->with(['ataChapter', 'uploadedBy'])
            ->latest()
            ->get();

        // Audit logs khusus sub-chapter pada unit pesawat ini
        $chapterLogs = AuditLog::where('target_table', 'ata_chapters')
            ->where('description', 'like', "%{$aircraft->registration_number}%")
            ->with('user')
            ->latest()
            ->get();

        return view('engineering.aircraft-detail', compact(
            'aircraft', 
            'parentChapters', 
            'parts', 
            'histories', 
            'chapterDocs', 
            'chapterLogs'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAircraftCrud();

        $validated = $request->validate([
            'aircraft_type_id' => 'required|exists:aircraft_types,id',
            'registration_number' => 'required|string|max:50|unique:aircrafts,registration_number',
            'msn' => 'required|string|max:100',
            'total_fh' => 'required|numeric|min:0',
            'total_fc' => 'required|integer|min:0',
            'status' => 'required|in:Serviceable,Under Maintenance,AOG',
        ]);

        $aircraft = Aircraft::create($validated);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'CREATE_AIRCRAFT',
            'target_table' => 'aircrafts',
            'target_id' => $aircraft->id,
            'description' => "Added new aircraft {$aircraft->registration_number} (MSN: {$aircraft->msn}) with status {$aircraft->status}.",
            'created_at' => now(),
        ]);

        return redirect()->route('engineering.aircrafts')
            ->with('success', "Pesawat {$aircraft->registration_number} berhasil didaftarkan ke dalam armada.");
    }

    public function update(Request $request, Aircraft $aircraft): RedirectResponse
    {
        $this->authorizeAircraftCrud();

        $validated = $request->validate([
            'aircraft_type_id' => 'required|exists:aircraft_types,id',
            'registration_number' => 'required|string|max:50|unique:aircrafts,registration_number,' . $aircraft->id,
            'msn' => 'required|string|max:100',
            'total_fh' => 'required|numeric|min:0',
            'total_fc' => 'required|integer|min:0',
            'status' => 'required|in:Serviceable,Under Maintenance,AOG',
        ]);

        $aircraft->update($validated);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'UPDATE_AIRCRAFT',
            'target_table' => 'aircrafts',
            'target_id' => $aircraft->id,
            'description' => "Updated aircraft {$aircraft->registration_number} (MSN: {$aircraft->msn}, FH: {$aircraft->total_fh}, FC: {$aircraft->total_fc}, Status: {$aircraft->status}).",
            'created_at' => now(),
        ]);

        return redirect()->route('engineering.aircrafts')
            ->with('success', "Data unit pesawat {$aircraft->registration_number} berhasil diperbarui.");
    }

    public function updateStatus(Request $request, Aircraft $aircraft): RedirectResponse
    {
        $this->authorizeAircraftCrud();

        $validated = $request->validate([
            'status' => 'required|in:Serviceable,Under Maintenance,AOG',
        ]);

        $oldStatus = $aircraft->status;
        $aircraft->update(['status' => $validated['status']]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'UPDATE_AIRCRAFT_STATUS',
            'target_table' => 'aircrafts',
            'target_id' => $aircraft->id,
            'description' => "Changed status of {$aircraft->registration_number} from {$oldStatus} to {$aircraft->status}.",
            'created_at' => now(),
        ]);

        return redirect()->route('engineering.aircrafts')
            ->with('success', "Status pesawat {$aircraft->registration_number} berhasil diperbarui menjadi {$aircraft->status}.");
    }

    public function destroy(Aircraft $aircraft): RedirectResponse
    {
        $this->authorizeAircraftCrud();

        $reg = $aircraft->registration_number;
        $aircraftId = $aircraft->id;
        $aircraft->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'DELETE_AIRCRAFT',
            'target_table' => 'aircrafts',
            'target_id' => $aircraftId,
            'description' => "Deleted aircraft unit {$reg} from Master Pesawat.",
            'created_at' => now(),
        ]);

        return redirect()->route('engineering.aircrafts')
            ->with('success', "Unit pesawat {$reg} berhasil dihapus dari armada.");
    }

    private function authorizeAircraftCrud(): void
    {
        $user = Auth::user();
        $canManage = $user && (
            $user->hasRole('Super Admin') ||
            $user->hasRole('Engineering') ||
            strcasecmp((string) $user->division, 'Engineering') === 0 ||
            $user->can('manage_engineering')
        );

        if (!$canManage) {
            abort(403, 'Akses ditolak: Hanya Super Admin atau Engineering yang memiliki hak CRUD unit pesawat.');
        }
    }

    public function updatePart(Request $request, Aircraft $aircraft, Part $part): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:Installed,Spare,Unserviceable',
            'action' => 'required|string|max:50',
            'remarks' => 'required|string',
            'event_date' => 'required|date',
            'pdf_file' => 'nullable|file|mimes:pdf|max:10240',
        ]);

        // 1. Update status part & reset FH/FC jika Overhauled
        $oldStatus = $part->status;
        $part->status = $validated['status'];

        if ($validated['action'] === 'Overhauled') {
            $part->tso_fh = 0.00;
            $part->cso_fc = 0;
        }

        $part->save();

        // 2. Upload file PDF jika ada
        if ($request->hasFile('pdf_file')) {
            $file = $request->file('pdf_file');
            $originalName = $file->getClientOriginalName();
            $fileName = time() . '_' . preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $originalName);
            $filePath = $file->storeAs('documents/part-certificates', $fileName, 'public');

            TechnicalDocument::create([
                'title' => "Part Certificate / Inspection - {$part->name} ({$part->part_number})",
                'doc_number' => "CERT-" . strtoupper(uniqid()),
                'category' => 'Part Certificate',
                'ata_chapter_id' => $part->ata_chapter_id,
                'aircraft_id' => $aircraft->id,
                'part_id' => $part->id,
                'compliance_status' => 'Approved',
                'file_path' => $filePath,
                'file_name' => $originalName,
                'version' => 1,
                'uploaded_by' => Auth::id(),
                'approved_by' => Auth::id(),
            ]);
        }

        // 3. Catat ke part_histories
        PartHistory::create([
            'part_id' => $part->id,
            'aircraft_id' => $aircraft->id,
            'action' => $validated['action'],
            'fh_at_event' => $aircraft->total_fh,
            'fc_at_event' => $aircraft->total_fc,
            'remarks' => $validated['remarks'],
            'event_date' => $validated['event_date'],
            'recorded_by' => Auth::id(),
        ]);

        // 4. Catat ke audit_logs
        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'UPDATE_PART_CONDITION',
            'target_table' => 'parts',
            'target_id' => $part->id,
            'description' => "Updated part {$part->name} (P/N: {$part->part_number}, S/N: {$part->serial_number}) on aircraft {$aircraft->registration_number}. Action: {$validated['action']}, Status: {$part->status} (was {$oldStatus}). Note: {$validated['remarks']}",
            'created_at' => now(),
        ]);

        return redirect()->route('engineering.aircrafts.show', $aircraft)
            ->with('success', "Kondisi part {$part->name} berhasil diperbarui.");
    }

    public function updateChapter(Request $request, Aircraft $aircraft, AtaChapter $chapter): RedirectResponse
    {
        $validated = $request->validate([
            'work_type' => 'required|in:Routine Inspection,Defect Rectification,Component Replacement,Overhaul,AD/SB Compliance',
            'doc_number' => 'required|string|max:100',
            'fh_at_event' => 'required|numeric|min:0',
            'fc_at_event' => 'required|integer|min:0',
            'event_date' => 'required|date',
            'remarks' => 'required|string',
            'pdf_files' => 'nullable|array',
            'pdf_files.*' => 'file|mimes:pdf|max:10240',
        ]);

        $uploadedCount = 0;
        if ($request->hasFile('pdf_files')) {
            foreach ($request->file('pdf_files') as $file) {
                $originalName = $file->getClientOriginalName();
                $cleanName = time() . '_' . uniqid() . '_' . preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $originalName);
                $filePath = $file->storeAs('documents/sub-chapters', $cleanName, 'public');

                TechnicalDocument::create([
                    'title' => "{$chapter->chapter_code} {$chapter->title} — {$validated['work_type']}",
                    'doc_number' => $validated['doc_number'],
                    'category' => 'Sub-Chapter Archive',
                    'ata_chapter_id' => $chapter->id,
                    'aircraft_id' => $aircraft->id,
                    'compliance_status' => 'Complied',
                    'file_path' => $filePath,
                    'file_name' => $originalName,
                    'version' => 1,
                    'uploaded_by' => Auth::id(),
                    'approved_by' => Auth::id(),
                ]);
                $uploadedCount++;
            }
        } else {
            TechnicalDocument::create([
                'title' => "{$chapter->chapter_code} {$chapter->title} — {$validated['work_type']}",
                'doc_number' => $validated['doc_number'],
                'category' => 'Sub-Chapter Archive',
                'ata_chapter_id' => $chapter->id,
                'aircraft_id' => $aircraft->id,
                'compliance_status' => 'Complied',
                'file_path' => '',
                'file_name' => '',
                'version' => 1,
                'uploaded_by' => Auth::id(),
                'approved_by' => Auth::id(),
            ]);
        }

        // Catat ke audit log lengkap
        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'SUB_CHAPTER_UPDATE',
            'target_table' => 'ata_chapters',
            'target_id' => $chapter->id,
            'description' => "Sub-Chapter {$chapter->chapter_code} ({$chapter->title}) updated on {$aircraft->registration_number}. Type: {$validated['work_type']}, Ref: {$validated['doc_number']}, Hours: {$validated['fh_at_event']} FH / {$validated['fc_at_event']} FC, Date: {$validated['event_date']}, Files: {$uploadedCount} PDF(s). Remarks: {$validated['remarks']}",
            'created_at' => now(),
        ]);

        return redirect()->route('engineering.aircrafts.show', $aircraft)
            ->with('success', "Update Sub-Chapter {$chapter->chapter_code} berhasil disimpan beserta {$uploadedCount} berkas PDF.");
    }
}
