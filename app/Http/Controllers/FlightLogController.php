<?php

namespace App\Http\Controllers;

use App\Models\Aircraft;
use App\Models\AuditLog;
use App\Models\FlightLog;
use App\Models\Part;
use App\Models\PlanningCpcpItem;
use App\Models\PlanningLlpComponent;
use App\Models\PlanningPartTimeComponent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FlightLogController extends Controller
{
    public function index(): View
    {
        $flightLogs = FlightLog::with(['aircraft.aircraftType', 'recordedBy'])
            ->orderBy('flight_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $aircrafts = Aircraft::with('aircraftType')
            ->orderBy('registration_number')
            ->get();

        return view('mtc.flight_logs', compact('flightLogs', 'aircrafts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'aircraft_id' => 'required|exists:aircrafts,id',
            'flight_date' => 'required|date',
            'log_number' => 'required|string|max:100',
            'added_fh' => 'required|numeric|min:0.01',
            'added_fc' => 'required|integer|min:1',
        ]);

        $affectedPartsCount = 0;
        $aircraftReg = '';

        DB::transaction(function () use ($validated, &$affectedPartsCount, &$aircraftReg) {
            // 1. Simpan ke flight_logs
            $flightLog = FlightLog::create([
                'aircraft_id' => $validated['aircraft_id'],
                'flight_date' => $validated['flight_date'],
                'log_number' => $validated['log_number'],
                'added_fh' => $validated['added_fh'],
                'added_fc' => $validated['added_fc'],
                'recorded_by' => Auth::id(),
            ]);

            // 2. Akumulasi total_fh & total_fc pada pesawat terkait
            $aircraft = Aircraft::lockForUpdate()->findOrFail($validated['aircraft_id']);
            $aircraft->total_fh = round($aircraft->total_fh + $validated['added_fh'], 2);
            $aircraft->total_fc = $aircraft->total_fc + $validated['added_fc'];
            $aircraft->save();
            $aircraftReg = $aircraft->registration_number;

            // 3. Akumulasi tsn_fh, tso_fh, csn_fc, cso_fc pada seluruh part Installed
            $installedParts = Part::where('aircraft_id', $aircraft->id)
                ->where('status', 'Installed')
                ->lockForUpdate()
                ->get();

            $affectedPartsCount = $installedParts->count();

            foreach ($installedParts as $part) {
                $part->tsn_fh = round($part->tsn_fh + $validated['added_fh'], 2);
                $part->tso_fh = round($part->tso_fh + $validated['added_fh'], 2);
                $part->csn_fc = $part->csn_fc + $validated['added_fc'];
                $part->cso_fc = $part->cso_fc + $validated['added_fc'];
                $part->save();
            }

            // 3b. Sinkronisasi kalkulasi Workspace Planning (Part Time, CPCP, & LLP)
            $ptItems = PlanningPartTimeComponent::where('aircraft_id', $aircraft->id)->lockForUpdate()->get();
            foreach ($ptItems as $pt) {
                $pt->asset_tsn = round($aircraft->total_fh, 2);
                $pt->asset_csn = $aircraft->total_fc;
                $pt->running_hours = round((float) $pt->running_hours + $validated['added_fh'], 2);
                $pt->running_cycles = (int) $pt->running_cycles + (int) $validated['added_fc'];
                $pt->tso_hours = round((float) $pt->tso_hours + $validated['added_fh'], 2);
                $pt->cso_cycles = (int) $pt->cso_cycles + (int) $validated['added_fc'];
                $pt->recalculateRemaining();
                $pt->save();
            }

            $cpcpItems = PlanningCpcpItem::where('aircraft_id', $aircraft->id)->lockForUpdate()->get();
            foreach ($cpcpItems as $cp) {
                $cp->recalculateRemaining((float) $aircraft->total_fh, (int) $aircraft->total_fc);
                $cp->save();
            }

            $llpItems = PlanningLlpComponent::where('aircraft_id', $aircraft->id)->lockForUpdate()->get();
            foreach ($llpItems as $llp) {
                $llp->current_tsn = round((float) $llp->current_tsn + $validated['added_fh'], 2);
                $llp->current_csn = (int) $llp->current_csn + (int) $validated['added_fc'];
                $llp->recalculateRemaining();
                $llp->save();
            }

            // 4. Catat ke audit_logs
            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'FLIGHT_LOG_ACCUMULATION',
                'target_table' => 'flight_logs',
                'target_id' => $flightLog->id,
                'description' => "Recorded Flight Log {$flightLog->log_number} for {$aircraftReg}: added {$validated['added_fh']} FH and {$validated['added_fc']} FC. Auto-accumulated {$affectedPartsCount} installed components.",
                'created_at' => now(),
            ]);
        });

        return redirect()->route('mtc.flight_logs')
            ->with('success', "Flight Log {$validated['log_number']} berhasil disimpan. Total FH/FC pesawat {$aircraftReg} dan {$affectedPartsCount} part terpasang berhasil diakumulasi secara otomatis.");
    }
}
