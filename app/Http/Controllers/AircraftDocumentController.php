<?php

namespace App\Http\Controllers;

use App\Models\Aircraft;
use App\Models\AircraftDocumentFolder;
use App\Models\AuditLog;
use App\Models\TechnicalDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AircraftDocumentController extends Controller
{
    /**
     * Display the division-scoped Aircraft Document Archive split-pane page.
     */
    public function index(Aircraft $aircraft): View
    {
        $aircraft->load(['aircraftType.manufacturer']);
        $user = Auth::user();

        $allFolders = AircraftDocumentFolder::where('aircraft_id', $aircraft->id)
            ->with(['documents.uploadedBy'])
            ->orderBy('code')
            ->get();

        $visibleFolders = $allFolders
            ->filter(fn (AircraftDocumentFolder $folder) => $folder->canView($user))
            ->values();

        $visibleFolderIds = $visibleFolders->pluck('id');

        $folderLogs = AuditLog::where('target_table', 'aircraft_document_folders')
            ->whereIn('target_id', $visibleFolderIds)
            ->with('user')
            ->latest('id')
            ->get();

        return view('engineering.aircraft-documents', compact(
            'aircraft',
            'visibleFolders',
            'folderLogs'
        ));
    }

    /**
     * Upload one or more PDF files into an aircraft document folder.
     */
    public function upload(Request $request, Aircraft $aircraft, AircraftDocumentFolder $folder): RedirectResponse
    {
        $this->ensureFolderBelongsToAircraft($aircraft, $folder);
        $this->authorizeFolderEdit($folder);

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'doc_number' => 'nullable|string|max:100',
            'pdf_files' => 'required|array|min:1',
            'pdf_files.*' => 'required|file|mimes:pdf|max:10240',
        ]);

        $uploadedCount = 0;
        $uploadedNames = [];
        $wasMissing = $folder->is_missing;

        foreach ($request->file('pdf_files') as $index => $file) {
            $originalName = $file->getClientOriginalName();
            $baseName = pathinfo($originalName, PATHINFO_FILENAME);
            $safeFileName = time() . '_' . Str::random(5) . '_' . Str::slug($baseName) . '.pdf';
            $storageDir = "documents/aircraft-archives/{$aircraft->registration_number}/{$folder->code}";
            $filePath = $file->storeAs($storageDir, $safeFileName, 'public');

            $docTitle = !empty($validated['title'])
                ? (count($request->file('pdf_files')) > 1 ? "{$validated['title']} (" . ($index + 1) . ")" : $validated['title'])
                : $baseName;

            $docNumber = !empty($validated['doc_number'])
                ? $validated['doc_number']
                : "{$folder->code}-" . date('Ymd');

            TechnicalDocument::create([
                'title' => $docTitle,
                'doc_number' => $docNumber,
                'category' => 'Aircraft Archive',
                'aircraft_id' => $aircraft->id,
                'aircraft_document_folder_id' => $folder->id,
                'compliance_status' => 'Complied',
                'file_path' => $filePath,
                'file_name' => $originalName,
                'version' => 1,
                'uploaded_by' => Auth::id(),
            ]);

            $uploadedNames[] = $originalName;
            $uploadedCount++;
        }

        if ($wasMissing && $uploadedCount > 0) {
            $folder->update(['is_missing' => false]);
        }

        $missingNote = $wasMissing ? ' (Status folder diperbarui dari Missing menjadi Active)' : '';

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'UPLOAD_ARCHIVE_PDF',
            'target_table' => 'aircraft_document_folders',
            'target_id' => $folder->id,
            'description' => "[{$aircraft->registration_number}] Folder {$folder->name}: Mengunggah {$uploadedCount} file PDF (" . implode(', ', $uploadedNames) . ").{$missingNote}",
            'created_at' => now(),
        ]);

        return back()->with('success', "{$uploadedCount} berkas PDF berhasil diunggah ke folder {$folder->code}.");
    }

    /**
     * Revise / update metadata or replace PDF file inside an aircraft document folder.
     */
    public function updateDocument(
        Request $request,
        Aircraft $aircraft,
        AircraftDocumentFolder $folder,
        TechnicalDocument $document
    ): RedirectResponse {
        $this->ensureFolderBelongsToAircraft($aircraft, $folder);
        $this->ensureDocumentBelongsToFolder($folder, $document);
        $this->authorizeFolderEdit($folder);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'doc_number' => 'required|string|max:100',
            'pdf_file' => 'nullable|file|mimes:pdf|max:10240',
        ]);

        $newVersion = $document->version;

        if ($request->hasFile('pdf_file')) {
            $file = $request->file('pdf_file');
            $originalName = $file->getClientOriginalName();
            $baseName = pathinfo($originalName, PATHINFO_FILENAME);
            $safeFileName = time() . '_v' . ($document->version + 1) . '_' . Str::slug($baseName) . '.pdf';
            $storageDir = "documents/aircraft-archives/{$aircraft->registration_number}/{$folder->code}";
            $filePath = $file->storeAs($storageDir, $safeFileName, 'public');

            if (
                $document->file_path &&
                $document->file_path !== 'documents/sample.pdf' &&
                Storage::disk('public')->exists($document->file_path)
            ) {
                Storage::disk('public')->delete($document->file_path);
            }

            $document->file_path = $filePath;
            $document->file_name = $originalName;
            $newVersion++;
        }

        $document->title = $validated['title'];
        $document->doc_number = $validated['doc_number'];
        $document->version = $newVersion;
        $document->save();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'UPDATE_ARCHIVE_PDF',
            'target_table' => 'aircraft_document_folders',
            'target_id' => $folder->id,
            'description' => "[{$aircraft->registration_number}] Folder {$folder->name}: Memperbarui dokumen '{$document->title}' ({$document->doc_number}) ke v{$newVersion}.",
            'created_at' => now(),
        ]);

        return back()->with('success', "Dokumen '{$document->title}' berhasil diperbarui (v{$newVersion}).");
    }

    /**
     * Delete a PDF document from an aircraft document folder.
     */
    public function destroyDocument(
        Aircraft $aircraft,
        AircraftDocumentFolder $folder,
        TechnicalDocument $document
    ): RedirectResponse {
        $this->ensureFolderBelongsToAircraft($aircraft, $folder);
        $this->ensureDocumentBelongsToFolder($folder, $document);
        $this->authorizeFolderEdit($folder);

        $title = $document->title;
        $docNumber = $document->doc_number;

        if (
            $document->file_path &&
            $document->file_path !== 'documents/sample.pdf' &&
            Storage::disk('public')->exists($document->file_path)
        ) {
            Storage::disk('public')->delete($document->file_path);
        }

        $document->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'DELETE_ARCHIVE_PDF',
            'target_table' => 'aircraft_document_folders',
            'target_id' => $folder->id,
            'description' => "[{$aircraft->registration_number}] Folder {$folder->name}: Menghapus dokumen '{$title}' ({$docNumber}).",
            'created_at' => now(),
        ]);

        return back()->with('success', "Dokumen '{$title}' berhasil dihapus dari folder {$folder->code}.");
    }

    private function ensureFolderBelongsToAircraft(Aircraft $aircraft, AircraftDocumentFolder $folder): void
    {
        if ((int) $folder->aircraft_id !== (int) $aircraft->id) {
            abort(404, 'Folder arsip tidak ditemukan untuk unit pesawat ini.');
        }
    }

    private function ensureDocumentBelongsToFolder(AircraftDocumentFolder $folder, TechnicalDocument $document): void
    {
        if ((int) $document->aircraft_document_folder_id !== (int) $folder->id) {
            abort(404, 'Dokumen tidak ditemukan di folder arsip ini.');
        }
    }

    private function authorizeFolderEdit(AircraftDocumentFolder $folder): void
    {
        if (!$folder->canEdit(Auth::user())) {
            abort(403, "Akses ditolak: Hanya divisi {$folder->owner_division} atau Super Admin yang dapat mengelola folder {$folder->code}.");
        }
    }
}
