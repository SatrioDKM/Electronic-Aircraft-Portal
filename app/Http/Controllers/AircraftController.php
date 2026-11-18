<?php

namespace App\Http\Controllers;

use App\Models\Aircraft;
use App\Models\AircraftType;
use App\Models\AuditLog;
use App\Models\Manufacturer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AircraftController extends Controller
{
    public function index(): View
    {
        $manufacturers = Manufacturer::with(['aircraftTypes.aircrafts.parts'])->get();
        $aircraftTypes = AircraftType::with('manufacturer')->orderBy('name')->get();

        return view('engineering.aircrafts', compact('manufacturers', 'aircraftTypes'));
    }

    public function store(Request $request): RedirectResponse
    {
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

    public function updateStatus(Request $request, Aircraft $aircraft): RedirectResponse
    {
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
}
