<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesEvidenceFile;
use App\Models\Aircraft;
use App\Models\AircraftComponentStatus;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ComponentStatusListController extends Controller
{
    use HandlesEvidenceFile;

    public function index(Request $request): View
    {
        $data = $this->buildFilteredData($request);

        return view('engineering.component-status-list', $data);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeEngineeringManage();

        $validated = $this->validateComponent($request);
        $aircraft = Aircraft::findOrFail($validated['aircraft_id']);

        $evidencePath = null;
        $evidenceName = null;
        if ($request->hasFile('evidence_file')) {
            [$evidencePath, $evidenceName] = $this->storeEvidenceFile(
                $request->file('evidence_file'),
                "component-status/{$aircraft->registration_number}",
                $validated['part_no']
            );
        }

        unset($validated['evidence_file']);

        $item = AircraftComponentStatus::create(array_merge($validated, [
            'ac_reg' => $aircraft->registration_number,
            'evidence_path' => $evidencePath,
            'evidence_name' => $evidenceName,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]));

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'CREATE_COMPONENT_STATUS',
            'target_table' => 'aircraft_component_statuses',
            'target_id' => $item->id,
            'description' => "[{$item->ac_reg}] Added Component P/N {$item->part_no} (ATA {$item->ata}): {$item->description}",
            'created_at' => now(),
        ]);

        return redirect()
            ->route('engineering.component_status_list', ['aircraft_id' => $aircraft->id])
            ->with('success', "Component P/N {$item->part_no} untuk {$item->ac_reg} berhasil ditambahkan.");
    }

    public function update(Request $request, AircraftComponentStatus $componentStatus): RedirectResponse
    {
        $this->authorizeEngineeringManage();

        $validated = $this->validateComponent($request);
        $aircraft = Aircraft::findOrFail($validated['aircraft_id']);

        if ($request->hasFile('evidence_file')) {
            $this->deleteEvidenceFile($componentStatus->evidence_path);
            [$evidencePath, $evidenceName] = $this->storeEvidenceFile(
                $request->file('evidence_file'),
                "component-status/{$aircraft->registration_number}",
                $validated['part_no']
            );
            $componentStatus->evidence_path = $evidencePath;
            $componentStatus->evidence_name = $evidenceName;
        }

        unset($validated['evidence_file']);

        $componentStatus->fill(array_merge($validated, [
            'ac_reg' => $aircraft->registration_number,
            'updated_by' => Auth::id(),
        ]));
        $componentStatus->save();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'UPDATE_COMPONENT_STATUS',
            'target_table' => 'aircraft_component_statuses',
            'target_id' => $componentStatus->id,
            'description' => "[{$componentStatus->ac_reg}] Updated Component P/N {$componentStatus->part_no} (ATA {$componentStatus->ata}).",
            'created_at' => now(),
        ]);

        return redirect()
            ->route('engineering.component_status_list', ['aircraft_id' => $aircraft->id])
            ->with('success', "Component P/N {$componentStatus->part_no} berhasil diperbarui.");
    }

    public function destroy(AircraftComponentStatus $componentStatus): RedirectResponse
    {
        $this->authorizeEngineeringManage();

        $partNo = $componentStatus->part_no;
        $acReg = $componentStatus->ac_reg;
        $aircraftId = $componentStatus->aircraft_id;
        $itemId = $componentStatus->id;

        $this->deleteEvidenceFile($componentStatus->evidence_path);
        $componentStatus->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'DELETE_COMPONENT_STATUS',
            'target_table' => 'aircraft_component_statuses',
            'target_id' => $itemId,
            'description' => "[{$acReg}] Deleted Component P/N {$partNo}.",
            'created_at' => now(),
        ]);

        return redirect()
            ->route('engineering.component_status_list', ['aircraft_id' => $aircraftId])
            ->with('success', "Component P/N {$partNo} berhasil dihapus.");
    }

    public function exportPdf(Request $request)
    {
        $data = $this->buildFilteredData($request);
        $regLabel = $data['selectedAircraft']?->registration_number ?? 'ALL_FLEET';
        $filename = 'Component_Status_List_' . $regLabel . '_' . date('Ymd_His') . '.pdf';

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('engineering.component-status-list-pdf', $data)
                ->setPaper('a4', 'landscape');

            return $pdf->download($filename);
        }

        return view('engineering.component-status-list-pdf', array_merge($data, ['autoPrint' => true]));
    }

    public function streamEvidence(AircraftComponentStatus $componentStatus)
    {
        return $this->streamEvidenceResponse($componentStatus->evidence_path, $componentStatus->evidence_name);
    }

    public function downloadEvidence(AircraftComponentStatus $componentStatus)
    {
        return $this->downloadEvidenceResponse($componentStatus->evidence_path, $componentStatus->evidence_name);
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

        $query = AircraftComponentStatus::with(['aircraft.aircraftType']);

        if ($selectedAircraft) {
            $query->where('aircraft_id', $selectedAircraft->id);
        }

        if ($request->filled('ata')) {
            $query->where('ata', 'like', '%' . trim((string) $request->input('ata')) . '%');
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('part_no', 'like', "%{$q}%")
                    ->orWhere('serial_no', 'like', "%{$q}%")
                    ->orWhere('ata', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhere('position', 'like', "%{$q}%");
            });
        }

        $items = $query->orderBy('ata')->orderBy('part_no')->get();

        return compact(
            'items',
            'aircrafts',
            'selectedAircraft',
            'selectedAircraftId'
        );
    }

    private function validateComponent(Request $request): array
    {
        return $request->validate([
            'aircraft_id' => 'required|exists:aircrafts,id',
            'ata' => 'required|string|max:50',
            'part_no' => 'required|string|max:100',
            'description' => 'required|string',
            'serial_no' => 'nullable|string|max:100',
            'position' => 'nullable|string|max:100',
            'date_installed' => 'nullable|date',
            'evidence_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
        ]);
    }
}
