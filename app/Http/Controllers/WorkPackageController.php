<?php

namespace App\Http\Controllers;

use App\Models\Aircraft;
use App\Models\AtaChapter;
use App\Models\AuditLog;
use App\Models\JobCard;
use App\Models\WorkPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class WorkPackageController extends Controller
{
    public function index(): View
    {
        $workPackages = WorkPackage::with([
            'aircraft.aircraftType',
            'jobCards.ataChapter',
            'jobCards.completedBy',
            'jobCards.inspectedBy',
            'createdBy'
        ])->latest('id')->get();

        $aircrafts = Aircraft::with('aircraftType')->orderBy('registration_number')->get();
        $ataChapters = AtaChapter::orderBy('chapter_code')->get();

        return view('planning.work_packages', compact('workPackages', 'aircrafts', 'ataChapters'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'aircraft_id' => 'required|exists:aircrafts,id',
            'wp_number' => 'required|string|max:100|unique:work_packages,wp_number',
            'title' => 'required|string|max:255',
            'planned_start' => 'required|date',
            'planned_end' => 'required|date|after_or_equal:planned_start',
        ]);

        $validated['status'] = 'Open';
        $validated['created_by'] = Auth::id();

        $workPackage = WorkPackage::create($validated);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'CREATE_WORK_PACKAGE',
            'target_table' => 'work_packages',
            'target_id' => $workPackage->id,
            'description' => "Created Work Package {$workPackage->wp_number} ({$workPackage->title}) for aircraft #{$workPackage->aircraft_id}.",
            'created_at' => now(),
        ]);

        return redirect()->route('planning.work_packages')
            ->with('success', "Work Package {$workPackage->wp_number} berhasil dibuat.");
    }

    public function storeJobCard(Request $request, WorkPackage $workPackage): RedirectResponse
    {
        $validated = $request->validate([
            'jc_number' => 'required|string|max:100|unique:job_cards,jc_number',
            'ata_chapter_id' => 'required|exists:ata_chapters,id',
            'task_title' => 'required|string|max:255',
        ]);

        $jobCard = $workPackage->jobCards()->create([
            'jc_number' => $validated['jc_number'],
            'ata_chapter_id' => $validated['ata_chapter_id'],
            'task_title' => $validated['task_title'],
            'status' => 'Pending',
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'CREATE_JOB_CARD',
            'target_table' => 'job_cards',
            'target_id' => $jobCard->id,
            'description' => "Added Job Card {$jobCard->jc_number} to Work Package {$workPackage->wp_number}.",
            'created_at' => now(),
        ]);

        return redirect()->route('planning.work_packages')
            ->with('success', "Job Card {$jobCard->jc_number} berhasil ditambahkan ke {$workPackage->wp_number}.");
    }
}
