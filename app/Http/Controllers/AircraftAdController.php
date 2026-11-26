<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesEvidenceFile;
use App\Models\Aircraft;
use App\Models\AircraftAd;
use App\Models\AuditLog;
use App\Models\JobCard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AircraftAdController extends Controller
{
    use HandlesEvidenceFile;

    public function index(Request $request): View
    {
        $data = $this->buildFilteredData($request);

        return view('engineering.ad-list', $data);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeEngineeringManage();

        $validated = $this->validateAd($request);
        $aircraft = Aircraft::findOrFail($validated['aircraft_id']);

        $evidencePath = null;
        $evidenceName = null;
        if ($request->hasFile('evidence_file')) {
            [$evidencePath, $evidenceName] = $this->storeEvidenceFile(
                $request->file('evidence_file'),
                "ad/{$aircraft->registration_number}",
                $validated['ad_no']
            );
        }

        unset($validated['evidence_file']);

        $ad = AircraftAd::create(array_merge($validated, [
            'ac_reg' => $aircraft->registration_number,
            'evidence_path' => $evidencePath,
            'evidence_name' => $evidenceName,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]));

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'CREATE_AD_LIST',
            'target_table' => 'aircraft_ads',
            'target_id' => $ad->id,
            'description' => "[{$ad->ac_reg}] Added AD {$ad->ad_no} ({$ad->status}): {$ad->description}",
            'created_at' => now(),
        ]);

        return redirect()
            ->route('engineering.ad_list', ['aircraft_id' => $aircraft->id])
            ->with('success', "AD {$ad->ad_no} untuk {$ad->ac_reg} berhasil ditambahkan.");
    }

    public function update(Request $request, AircraftAd $ad): RedirectResponse
    {
        $this->authorizeEngineeringManage();

        $validated = $this->validateAd($request);
        $aircraft = Aircraft::findOrFail($validated['aircraft_id']);

        if ($request->hasFile('evidence_file')) {
            $this->deleteEvidenceFile($ad->evidence_path);
            [$evidencePath, $evidenceName] = $this->storeEvidenceFile(
                $request->file('evidence_file'),
                "ad/{$aircraft->registration_number}",
                $validated['ad_no']
            );
            $ad->evidence_path = $evidencePath;
            $ad->evidence_name = $evidenceName;
        }

        unset($validated['evidence_file']);

        $ad->fill(array_merge($validated, [
            'ac_reg' => $aircraft->registration_number,
            'updated_by' => Auth::id(),
        ]));
        $ad->save();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'UPDATE_AD_LIST',
            'target_table' => 'aircraft_ads',
            'target_id' => $ad->id,
            'description' => "[{$ad->ac_reg}] Updated AD {$ad->ad_no} ({$ad->status}).",
            'created_at' => now(),
        ]);

        return redirect()
            ->route('engineering.ad_list', ['aircraft_id' => $aircraft->id])
            ->with('success', "AD {$ad->ad_no} berhasil diperbarui.");
    }

    public function destroy(AircraftAd $ad): RedirectResponse
    {
        $this->authorizeEngineeringManage();

        $adNo = $ad->ad_no;
        $acReg = $ad->ac_reg;
        $aircraftId = $ad->aircraft_id;
        $adId = $ad->id;

        $this->deleteEvidenceFile($ad->evidence_path);
        $ad->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'DELETE_AD_LIST',
            'target_table' => 'aircraft_ads',
            'target_id' => $adId,
            'description' => "[{$acReg}] Deleted AD {$adNo}.",
            'created_at' => now(),
        ]);

        return redirect()
            ->route('engineering.ad_list', ['aircraft_id' => $aircraftId])
            ->with('success', "AD {$adNo} berhasil dihapus.");
    }

    public function exportPdf(Request $request)
    {
        $data = $this->buildFilteredData($request);
        $regLabel = $data['selectedAircraft']?->registration_number ?? 'ALL_FLEET';
        $filename = 'AD_List_' . $regLabel . '_' . date('Ymd_His') . '.pdf';

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('engineering.ad-list-pdf', $data)
                ->setPaper('a4', 'landscape');

            return $pdf->download($filename);
        }

        return view('engineering.ad-list-pdf', array_merge($data, ['autoPrint' => true]));
    }

    public function streamEvidence(AircraftAd $ad)
    {
        return $this->streamEvidenceResponse($ad->evidence_path, $ad->evidence_name);
    }

    public function downloadEvidence(AircraftAd $ad)
    {
        return $this->downloadEvidenceResponse($ad->evidence_path, $ad->evidence_name);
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

        $query = AircraftAd::with(['aircraft.aircraftType', 'jobCard.workPackage']);

        if ($selectedAircraft) {
            $query->where('aircraft_id', $selectedAircraft->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('ad_no', 'like', "%{$q}%")
                    ->orWhere('daao', 'like', "%{$q}%")
                    ->orWhere('asb_sb_ref', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhere('remarks', 'like', "%{$q}%");
            });
        }

        $items = $query->orderByDesc('effective_date')->orderByDesc('id')->get();
        $jobCards = JobCard::with('workPackage.aircraft')->orderBy('jc_number')->get();

        return compact(
            'items',
            'aircrafts',
            'selectedAircraft',
            'selectedAircraftId',
            'jobCards'
        );
    }

    private function validateAd(Request $request): array
    {
        return $request->validate([
            'aircraft_id' => 'required|exists:aircrafts,id',
            'ad_no' => 'required|string|max:100',
            'daao' => 'nullable|string|max:100',
            'effective_date' => 'nullable|date',
            'asb_sb_ref' => 'nullable|string|max:150',
            'description' => 'required|string',
            'last_compliance_hrs' => 'nullable|string|max:50',
            'last_compliance_cyc' => 'nullable|string|max:50',
            'last_compliance_date' => 'nullable|date',
            'repeat_interval' => 'nullable|string|max:150',
            'next_due' => 'nullable|string|max:150',
            'remaining' => 'nullable|string|max:150',
            'status' => 'required|string|max:30',
            'remarks' => 'nullable|string',
            'jobcard_id' => 'nullable|exists:job_cards,id',
            'evidence_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
        ]);
    }
}
