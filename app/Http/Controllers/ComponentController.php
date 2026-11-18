<?php

namespace App\Http\Controllers;

use App\Models\Aircraft;
use App\Models\AtaChapter;
use App\Models\AuditLog;
use App\Models\Part;
use App\Models\PartHistory;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ComponentController extends Controller
{
    public function index(Request $request): View
    {
        $query = Part::with(['aircraft', 'ataChapter', 'histories.recordedBy', 'histories.aircraft']);

        if ($request->filled('aircraft_id')) {
            if ($request->aircraft_id === 'unassigned') {
                $query->whereNull('aircraft_id');
            } else {
                $query->where('aircraft_id', $request->aircraft_id);
            }
        }

        if ($request->filled('ata_chapter_id')) {
            $query->where('ata_chapter_id', $request->ata_chapter_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $now = Carbon::now();
        $parts = $query->orderBy('name')->get()->map(function ($part) use ($now) {
            $remainingFh = $part->limit_fh !== null ? round(max(0, $part->limit_fh - $part->tso_fh), 2) : null;
            $remainingFc = $part->limit_fc !== null ? max(0, $part->limit_fc - $part->cso_fc) : null;
            $remainingDays = $part->expiry_date !== null ? (int) $now->diffInDays(Carbon::parse($part->expiry_date), false) : null;

            $condition = 'Normal';
            if (($remainingFh !== null && $remainingFh <= 10) ||
                ($remainingFc !== null && $remainingFc <= 5) ||
                ($remainingDays !== null && $remainingDays <= 7)) {
                $condition = 'Critical';
            } elseif (($remainingFh !== null && $remainingFh <= 50) ||
                      ($remainingFc !== null && $remainingFc <= 20) ||
                      ($remainingDays !== null && $remainingDays <= 30)) {
                $condition = 'Warning';
            }

            $part->remaining_fh = $remainingFh;
            $part->remaining_fc = $remainingFc;
            $part->remaining_days = $remainingDays;
            $part->condition = $condition;

            return $part;
        });

        $aircrafts = Aircraft::orderBy('registration_number')->get();
        $ataChapters = AtaChapter::orderBy('chapter_code')->get();

        return view('engineering.components', compact('parts', 'aircrafts', 'ataChapters'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'part_number' => 'required|string|max:100',
            'serial_number' => 'required|string|max:100',
            'name' => 'required|string|max:255',
            'ata_chapter_id' => 'required|exists:ata_chapters,id',
            'aircraft_id' => 'nullable|exists:aircrafts,id',
            'status' => 'required|in:Installed,Spare,Unserviceable',
            'tsn_fh' => 'required|numeric|min:0',
            'csn_fc' => 'required|integer|min:0',
            'tso_fh' => 'required|numeric|min:0',
            'cso_fc' => 'required|integer|min:0',
            'limit_fh' => 'nullable|numeric|min:0',
            'limit_fc' => 'nullable|integer|min:0',
            'expiry_date' => 'nullable|date',
        ]);

        DB::transaction(function () use ($validated) {
            $part = Part::create($validated);

            if ($part->aircraft_id && $part->status === 'Installed') {
                PartHistory::create([
                    'part_id' => $part->id,
                    'aircraft_id' => $part->aircraft_id,
                    'action' => 'Installed',
                    'fh_at_event' => $part->tsn_fh,
                    'fc_at_event' => $part->csn_fc,
                    'remarks' => 'Initial component installation onto aircraft.',
                    'event_date' => now()->toDateString(),
                    'recorded_by' => Auth::id(),
                ]);
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'CREATE_PART',
                'target_table' => 'parts',
                'target_id' => $part->id,
                'description' => "Registered component {$part->part_number} (SN: {$part->serial_number}) - {$part->name}.",
                'created_at' => now(),
            ]);
        });

        return redirect()->route('engineering.components')
            ->with('success', "Komponen {$validated['part_number']} ({$validated['name']}) berhasil ditambahkan.");
    }
}
