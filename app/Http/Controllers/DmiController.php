<?php

namespace App\Http\Controllers;

use App\Models\Aircraft;
use App\Models\AuditLog;
use App\Models\DeferredMaintenanceItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DmiController extends Controller
{
    public function index(Request $request): View
    {
        $data = $this->buildFilteredData($request);

        return view('mtc.dmi', $data);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeMtcManage();

        $validated = $this->validateDmi($request);
        $aircraft = Aircraft::findOrFail($validated['aircraft_id']);

        $item = DeferredMaintenanceItem::create(array_merge($validated, [
            'ac_reg' => $aircraft->registration_number,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]));

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'CREATE_DMI',
            'target_table' => 'deferred_maintenance_items',
            'target_id' => $item->id,
            'description' => "[{$item->ac_reg}] Added DMI {$item->dmi_no} ({$item->status}, Cat {$item->category}): {$item->discrepancies}",
            'created_at' => now(),
        ]);

        return redirect()
            ->route('mtc.dmi', ['aircraft_id' => $aircraft->id])
            ->with('success', "DMI {$item->dmi_no} untuk {$item->ac_reg} berhasil disimpan.");
    }

    public function update(Request $request, DeferredMaintenanceItem $dmi): RedirectResponse
    {
        $this->authorizeMtcManage();

        $validated = $this->validateDmi($request);
        $aircraft = Aircraft::findOrFail($validated['aircraft_id']);

        $dmi->update(array_merge($validated, [
            'ac_reg' => $aircraft->registration_number,
            'updated_by' => Auth::id(),
        ]));

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'UPDATE_DMI',
            'target_table' => 'deferred_maintenance_items',
            'target_id' => $dmi->id,
            'description' => "[{$dmi->ac_reg}] Updated DMI {$dmi->dmi_no} (Status: {$dmi->status}).",
            'created_at' => now(),
        ]);

        return redirect()
            ->route('mtc.dmi', ['aircraft_id' => $aircraft->id])
            ->with('success', "DMI {$dmi->dmi_no} berhasil diperbarui.");
    }

    public function destroy(DeferredMaintenanceItem $dmi): RedirectResponse
    {
        $this->authorizeMtcManage();

        $dmiNo = $dmi->dmi_no;
        $acReg = $dmi->ac_reg;
        $aircraftId = $dmi->aircraft_id;
        $dmiId = $dmi->id;

        $dmi->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'DELETE_DMI',
            'target_table' => 'deferred_maintenance_items',
            'target_id' => $dmiId,
            'description' => "[{$acReg}] Deleted DMI {$dmiNo}.",
            'created_at' => now(),
        ]);

        return redirect()
            ->route('mtc.dmi', ['aircraft_id' => $aircraftId])
            ->with('success', "DMI {$dmiNo} berhasil dihapus.");
    }

    public function exportPdf(Request $request)
    {
        $data = $this->buildFilteredData($request);
        $regLabel = $data['selectedAircraft']?->registration_number ?? 'ALL_FLEET';
        $filename = 'Summary_DMI_' . $regLabel . '_' . date('Ymd_His') . '.pdf';

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('mtc.dmi-pdf', $data)
                ->setPaper('a4', 'landscape');

            return $pdf->download($filename);
        }

        return view('mtc.dmi-pdf', array_merge($data, ['autoPrint' => true]));
    }

    private function buildFilteredData(Request $request): array
    {
        $aircrafts = Aircraft::with('aircraftType.manufacturer')
            ->orderBy('registration_number')
            ->get();

        $selectedAircraftId = $request->input('aircraft_id');
        if ($selectedAircraftId === null) {
            $defaultAircraft = $aircrafts->firstWhere('registration_number', 'PK-NYU') ?? $aircrafts->first();
            $selectedAircraftId = $defaultAircraft?->id ? (string) $defaultAircraft->id : 'all';
        }

        $selectedAircraft = ($selectedAircraftId && $selectedAircraftId !== 'all')
            ? $aircrafts->firstWhere('id', (int) $selectedAircraftId)
            : null;

        $query = DeferredMaintenanceItem::with(['aircraft.aircraftType', 'createdBy', 'updatedBy']);

        if ($selectedAircraft) {
            $query->where('aircraft_id', $selectedAircraft->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('dmi_no', 'like', "%{$q}%")
                    ->orWhere('aml_open_dmi_no', 'like', "%{$q}%")
                    ->orWhere('discrepancies', 'like', "%{$q}%")
                    ->orWhere('mel_reff', 'like', "%{$q}%")
                    ->orWhere('rectification_troubleshooting', 'like', "%{$q}%");
            });
        }

        $items = $query->orderByDesc('open_date_dmi')
            ->orderByDesc('id')
            ->get();

        $openCount = $items->where('status', 'OPEN')->count();
        $closedCount = $items->where('status', 'CLOSED')->count();
        $totalCount = $items->count();

        return compact(
            'items',
            'aircrafts',
            'selectedAircraft',
            'selectedAircraftId',
            'openCount',
            'closedCount',
            'totalCount'
        );
    }

    private function validateDmi(Request $request): array
    {
        $validated = $request->validate([
            'aircraft_id' => 'required|exists:aircrafts,id',
            'aml_open_dmi_no' => 'nullable|string|max:100',
            'dmi_no' => 'required|string|max:100',
            'discrepancies' => 'required|string',
            'open_date_dmi' => 'nullable|date',
            'otr_no_open' => 'nullable|string|max:100',
            'sta_open_dmi' => 'nullable|string|max:50',
            'mel_reff' => 'nullable|string|max:100',
            'category' => 'nullable|string|max:20',
            'closed_date_dmi' => 'nullable|date',
            'otr_no_closed' => 'nullable|string|max:100',
            'sta_closed_dmi' => 'nullable|string|max:50',
            'status' => 'required|in:OPEN,CLOSED',
            'rectification_troubleshooting' => 'nullable|string',
        ]);

        if ($validated['status'] === 'OPEN') {
            $validated['closed_date_dmi'] = null;
            $validated['otr_no_closed'] = null;
            $validated['sta_closed_dmi'] = null;
        }

        return $validated;
    }

    private function authorizeMtcManage(): void
    {
        $user = Auth::user();
        if (!$user || (!$user->hasRole('Super Admin') && !$user->can('manage_mtc') && !$user->hasRole('MTC'))) {
            abort(403, 'Akses ditolak: Hanya divisi MTC atau Super Admin yang dapat mengelola data Summary DMI.');
        }
    }
}
