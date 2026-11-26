<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\JobCard;
use App\Models\TechnicalDocument;
use App\Models\WorkPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RoutineMtcController extends Controller
{
    public function index(Request $request): View
    {
        $workPackages = WorkPackage::with(['aircraft', 'jobCards'])->latest('id')->get();

        $activeWpId = $request->get('wp_id');
        if ($activeWpId) {
            $activeWorkPackage = WorkPackage::with([
                'aircraft.aircraftType.manufacturer',
                'jobCards.ataChapter',
                'jobCards.completedBy',
                'jobCards.inspectedBy',
                'jobCards.technicalDocument',
                'createdBy'
            ])->find($activeWpId);
        } else {
            $activeWorkPackage = WorkPackage::with([
                'aircraft.aircraftType.manufacturer',
                'jobCards.ataChapter',
                'jobCards.completedBy',
                'jobCards.inspectedBy',
                'jobCards.technicalDocument',
                'createdBy'
            ])->where('wp_number', 'WP-2026-001')->first()
               ?? $workPackages->first();
        }

        return view('mtc.routine', compact('workPackages', 'activeWorkPackage'));
    }

    public function updateJobCardStatus(Request $request, JobCard $jobCard): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:Pending,In Progress,Completed,Inspected',
        ]);

        $newStatus = $validated['status'];
        $oldStatus = $jobCard->status;

        if ($newStatus === 'Inspected') {
            if (!Auth::user()->can('approve_documents')) {
                return back()->with('error', 'Akses ditolak: Hanya personil Quality / otoritas berizin "approve_documents" yang dapat memverifikasi status Inspected.');
            }
            $jobCard->inspected_by = Auth::id();
        } elseif ($newStatus === 'Completed') {
            $jobCard->completed_by = Auth::id();
            $jobCard->completed_at = now();
        } elseif (in_array($newStatus, ['Pending', 'In Progress'])) {
            $jobCard->completed_at = null;
            $jobCard->inspected_by = null;
        }

        $jobCard->status = $newStatus;
        $jobCard->save();

        // Update WorkPackage status according to progress
        $wp = $jobCard->workPackage;
        $wp->load('jobCards');
        if ($wp->progress_percentage >= 100.0) {
            $wp->status = 'Completed';
        } elseif ($wp->progress_percentage > 0) {
            $wp->status = 'In Progress';
        }
        $wp->save();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'UPDATE_JOB_CARD_STATUS',
            'target_table' => 'job_cards',
            'target_id' => $jobCard->id,
            'description' => "Changed Job Card {$jobCard->jc_number} status from {$oldStatus} to {$newStatus} (WP {$wp->wp_number} progress: {$wp->progress_percentage}%).",
            'created_at' => now(),
        ]);

        return back()->with('success', "Status Job Card {$jobCard->jc_number} berhasil diperbarui menjadi {$newStatus}. Progres Work Package saat ini: {$wp->progress_percentage}%.");
    }

    public function uploadJobCardPdf(Request $request, JobCard $jobCard): RedirectResponse
    {
        $request->validate([
            'pdf_file' => 'required|file|mimes:pdf|max:10240',
        ]);

        $file = $request->file('pdf_file');
        $fileName = 'JC_' . $jobCard->jc_number . '_' . time() . '.pdf';
        $filePath = $file->storeAs('documents/job_cards', $fileName, 'public');

        $doc = TechnicalDocument::where('job_card_id', $jobCard->id)->first();

        if ($doc) {
            // Delete old file if present
            if ($doc->file_path && Storage::disk('public')->exists($doc->file_path)) {
                Storage::disk('public')->delete($doc->file_path);
            }

            $doc->file_path = $filePath;
            $doc->file_name = $file->getClientOriginalName();
            $doc->version = $doc->version + 1;
            $doc->uploaded_by = Auth::id();
            $doc->compliance_status = ($jobCard->status === 'Inspected') ? 'Approved' : (($jobCard->status === 'Completed') ? 'Complied' : 'In Progress');
            $doc->save();

            $action = 'REVISE_JOB_CARD_PDF';
            $msg = "Dokumen PDF Job Card {$jobCard->jc_number} berhasil diperbarui (Revisi v{$doc->version}).";
        } else {
            $doc = TechnicalDocument::create([
                'title' => "Signed Job Card: {$jobCard->task_title}",
                'doc_number' => $jobCard->jc_number,
                'category' => 'Job Card',
                'aircraft_id' => $jobCard->workPackage->aircraft_id,
                'job_card_id' => $jobCard->id,
                'compliance_status' => ($jobCard->status === 'Inspected') ? 'Approved' : (($jobCard->status === 'Completed') ? 'Complied' : 'In Progress'),
                'file_path' => $filePath,
                'file_name' => $file->getClientOriginalName(),
                'version' => 1,
                'uploaded_by' => Auth::id(),
            ]);

            $action = 'UPLOAD_JOB_CARD_PDF';
            $msg = "Dokumen PDF Job Card {$jobCard->jc_number} berhasil di-upload.";
        }

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'target_table' => 'technical_documents',
            'target_id' => $doc->id,
            'description' => "Uploaded PDF file for Job Card {$jobCard->jc_number} (v{$doc->version}).",
            'created_at' => now(),
        ]);

        return back()->with('success', $msg);
    }
}
