<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesEvidenceFile;
use App\Models\Aircraft;
use App\Models\AircraftSb;
use App\Models\AuditLog;
use App\Models\JobCard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AircraftSbController extends Controller
{
    use HandlesEvidenceFile;

    public function index(Request $request): View
    {
        $data = $this->buildFilteredData($request);

        return view('engineering.sb-list', $data);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeEngineeringManage();

        $validated = $this->validateSb($request);
        $aircraft = Aircraft::findOrFail($validated['aircraft_id']);

        $evidencePath = null;
        $evidenceName = null;
        if ($request->hasFile('evidence_file')) {
            [$evidencePath, $evidenceName] = $this->storeEvidenceFile(
                $request->file('evidence_file'),
                "sb/{$aircraft->registration_number}",
                $validated['sb_no']
            );
        }

        unset($validated['evidence_file']);

        $sb = AircraftSb::create(array_merge($validated, [
            'ac_reg' => $aircraft->registration_number,
            'evidence_path' => $evidencePath,
            'evidence_name' => $evidenceName,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]));

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'CREATE_SB_LIST',
            'target_table' => 'aircraft_sbs',
            'target_id' => $sb->id,
            'description' => "[{$sb->ac_reg}] Added SB {$sb->sb_no} (ATA {$sb->ata}): {$sb->description}",
            'created_at' => now(),
        ]);

        return redirect()
            ->route('engineering.sb_list', ['aircraft_id' => $aircraft->id])
            ->with('success', "SB {$sb->sb_no} untuk {$sb->ac_reg} berhasil ditambahkan.");
    }

    public function update(Request $request, AircraftSb $sb): RedirectResponse
    {
        $this->authorizeEngineeringManage();

        $validated = $this->validateSb($request);
        $aircraft = Aircraft::findOrFail($validated['aircraft_id']);

        if ($request->hasFile('evidence_file')) {
            $this->deleteEvidenceFile($sb->evidence_path);
            [$evidencePath, $evidenceName] = $this->storeEvidenceFile(
                $request->file('evidence_file'),
                "sb/{$aircraft->registration_number}",
                $validated['sb_no']
            );
            $sb->evidence_path = $evidencePath;
            $sb->evidence_name = $evidenceName;
        }

        unset($validated['evidence_file']);

        $sb->fill(array_merge($validated, [
            'ac_reg' => $aircraft->registration_number,
            'updated_by' => Auth::id(),
        ]));
        $sb->save();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'UPDATE_SB_LIST',
            'target_table' => 'aircraft_sbs',
            'target_id' => $sb->id,
            'description' => "[{$sb->ac_reg}] Updated SB {$sb->sb_no} (ATA {$sb->ata}).",
            'created_at' => now(),
        ]);

        return redirect()
            ->route('engineering.sb_list', ['aircraft_id' => $aircraft->id])
            ->with('success', "SB {$sb->sb_no} berhasil diperbarui.");
    }

    public function destroy(AircraftSb $sb): RedirectResponse
    {
        $this->authorizeEngineeringManage();

        $sbNo = $sb->sb_no;
        $acReg = $sb->ac_reg;
        $aircraftId = $sb->aircraft_id;
        $sbId = $sb->id;

        $this->deleteEvidenceFile($sb->evidence_path);
        $sb->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'DELETE_SB_LIST',
            'target_table' => 'aircraft_sbs',
            'target_id' => $sbId,
            'description' => "[{$acReg}] Deleted SB {$sbNo}.",
            'created_at' => now(),
        ]);

        return redirect()
            ->route('engineering.sb_list', ['aircraft_id' => $aircraftId])
            ->with('success', "SB {$sbNo} berhasil dihapus.");
    }

    public function exportPdf(Request $request)
    {
        $data = $this->buildFilteredData($request);
        $regLabel = $data['selectedAircraft']?->registration_number ?? 'ALL_FLEET';
        $filename = 'SB_List_' . $regLabel . '_' . date('Ymd_His') . '.pdf';

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('engineering.sb-list-pdf', $data)
                ->setPaper('a4', 'landscape');

            return $pdf->download($filename);
        }

        return view('engineering.sb-list-pdf', array_merge($data, ['autoPrint' => true]));
    }

    public function streamEvidence(AircraftSb $sb)
    {
        return $this->streamEvidenceResponse($sb->evidence_path, $sb->evidence_name);
    }

    public function downloadEvidence(AircraftSb $sb)
    {
        return $this->downloadEvidenceResponse($sb->evidence_path, $sb->evidence_name);
    }

    private function buildFilteredData(Request $request): array
    {
        $aircrafts = Aircraft::with('aircraftType.manufacturer')->orderBy('registration_number')->get();

        $selectedAircraftId = $request->input('aircraft_id');
        if ($selectedAircraftId === null) {
            $defaultAircraft = $aircrafts->firstWhere('registration_number', 'PK-NYU') ?? $aircrafts->first();
            $selectedAircraftId = $defaultAircraft?->id ? (string) $defaultAircraft->id : 'all';
        }

        $selectedAircraft = ($selectedAircraftId && $selectedAircraftId !== 'all')
            ? $aircrafts->firstWhere('id', (int) $selectedAircraftId)
            : null;

        $query = AircraftSb::with(['aircraft.aircraftType', 'jobCard.workPackage']);

        if ($selectedAircraft) {
            $query->where('aircraft_id', $selectedAircraft->id);
        }

        if ($request->filled('ata')) {
            $query->where('ata', 'like', '%' . trim((string) $request->input('ata')) . '%');
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('sb_no', 'like', "%{$q}%")
                    ->orWhere('related_ad_no', 'like', "%{$q}%")
                    ->orWhere('ata', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhere('embodied_doc', 'like', "%{$q}%")
                    ->orWhere('remarks', 'like', "%{$q}%");
            });
        }

        $items = $query->orderBy('ata')->orderByDesc('id')->get();
        $jobCards = JobCard::with('workPackage.aircraft')->orderBy('jc_number')->get();

        return compact(
            'items',
            'aircrafts',
            'selectedAircraft',
            'selectedAircraftId',
            'jobCards'
        );
    }

    private function validateSb(Request $request): array
    {
        return $request->validate([
            'aircraft_id' => 'required|exists:aircrafts,id',
            'ata' => 'required|string|max:50',
            'sb_no' => 'required|string|max:100',
            'related_ad_no' => 'nullable|string|max:100',
            'description' => 'required|string',
            'embodied_doc' => 'nullable|string|max:150',
            'remarks' => 'nullable|string',
            'jobcard_id' => 'nullable|exists:job_cards,id',
            'evidence_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
        ]);
    }
}
