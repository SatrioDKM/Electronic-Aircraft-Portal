<?php

namespace App\Http\Controllers;

use App\Models\Aircraft;
use App\Models\AuditLog;
use App\Models\TechnicalDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TechnicalDocumentController extends Controller
{
    /**
     * Display a listing of documents for a given category.
     */
    public function showCategory(Request $request, string $categoryKey): View
    {
        $categoryMap = [
            'modifications' => ['category' => 'Modifikasi', 'view' => 'engineering.modifications', 'title' => 'Modifikasi & Engineering Orders (EO)'],
            'ad-sb' => ['category' => 'AD-SB', 'view' => 'engineering.ad_sb', 'title' => 'Airworthiness Directives & Service Bulletins (AD - SB)'],
            'control' => ['category' => 'Quality-Control', 'view' => 'quality.control', 'title' => 'Quality Control (QC) & Surveillance Audit'],
            'std' => ['category' => 'Quality-Std', 'view' => 'quality.std', 'title' => 'Standardization & Quality Standards (Quality-Std)'],
        ];

        $config = $categoryMap[$categoryKey] ?? abort(404);
        $category = $config['category'];

        $query = TechnicalDocument::with(['aircraft.aircraftType', 'uploadedBy', 'approvedBy'])
            ->where('category', $category);

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('doc_number', 'like', "%{$q}%");
            });
        }

        if ($request->filled('aircraft_id')) {
            if ($request->aircraft_id === 'fleet_wide') {
                $query->whereNull('aircraft_id');
            } else {
                $query->where('aircraft_id', $request->aircraft_id);
            }
        }

        if ($request->filled('compliance_status')) {
            $query->where('compliance_status', $request->compliance_status);
        }

        $documents = $query->latest('id')->get();
        $aircrafts = Aircraft::orderBy('registration_number')->get();
        $pageTitle = $config['title'];

        return view($config['view'], compact('documents', 'aircrafts', 'category', 'categoryKey', 'pageTitle'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => 'required|in:Modifikasi,AD-SB,Quality-Control,Quality-Std,Job Card,Part Certificate',
            'title' => 'required|string|max:255',
            'doc_number' => 'required|string|max:100',
            'aircraft_id' => 'nullable|exists:aircrafts,id',
            'expiry_date' => 'nullable|date',
            'pdf_file' => 'required|file|mimes:pdf|max:10240',
        ]);

        $folder = Str::slug($validated['category']);
        $file = $request->file('pdf_file');
        $fileName = Str::slug($validated['doc_number']) . '_' . time() . '.pdf';
        $filePath = $file->storeAs("documents/{$folder}", $fileName, 'public');

        $doc = TechnicalDocument::create([
            'title' => $validated['title'],
            'doc_number' => $validated['doc_number'],
            'category' => $validated['category'],
            'aircraft_id' => $validated['aircraft_id'] ?? null,
            'compliance_status' => 'Open',
            'file_path' => $filePath,
            'file_name' => $file->getClientOriginalName(),
            'version' => 1,
            'expiry_date' => $validated['expiry_date'] ?? null,
            'uploaded_by' => Auth::id(),
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'UPLOAD_DOCUMENT',
            'target_table' => 'technical_documents',
            'target_id' => $doc->id,
            'description' => "Uploaded {$doc->category} document {$doc->doc_number}: '{$doc->title}' (v1).",
            'created_at' => now(),
        ]);

        return back()->with('success', "Dokumen {$doc->doc_number} ({$doc->title}) berhasil di-upload.");
    }

    public function update(Request $request, TechnicalDocument $document): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'doc_number' => 'required|string|max:100',
            'aircraft_id' => 'nullable|exists:aircrafts,id',
            'expiry_date' => 'nullable|date',
            'pdf_file' => 'nullable|file|mimes:pdf|max:10240',
        ]);

        $newVersion = $document->version;

        if ($request->hasFile('pdf_file')) {
            $folder = Str::slug($document->category);
            $file = $request->file('pdf_file');
            $fileName = Str::slug($validated['doc_number']) . '_' . time() . '.pdf';
            $filePath = $file->storeAs("documents/{$folder}", $fileName, 'public');

            // Delete old file
            if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
                Storage::disk('public')->delete($document->file_path);
            }

            $document->file_path = $filePath;
            $document->file_name = $file->getClientOriginalName();
            $newVersion = $document->version + 1; // Increment version automatically
        }

        $document->title = $validated['title'];
        $document->doc_number = $validated['doc_number'];
        $document->aircraft_id = $validated['aircraft_id'] ?? null;
        $document->expiry_date = $validated['expiry_date'] ?? null;
        $document->version = $newVersion;
        $document->save();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'REVISE_DOCUMENT',
            'target_table' => 'technical_documents',
            'target_id' => $document->id,
            'description' => "Revised {$document->category} document {$document->doc_number} to version v{$document->version}.",
            'created_at' => now(),
        ]);

        return back()->with('success', "Dokumen {$document->doc_number} berhasil diperbarui (Versi saat ini: v{$document->version}).");
    }

    public function approve(TechnicalDocument $document): RedirectResponse
    {
        if (!Auth::user()->can('approve_documents')) {
            return back()->with('error', 'Akses ditolak: Hanya personil Quality / otoritas berizin "approve_documents" yang dapat melakukan pengesahan dokumen.');
        }

        $document->compliance_status = 'Approved';
        $document->approved_by = Auth::id();
        $document->save();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'APPROVE_DOCUMENT',
            'target_table' => 'technical_documents',
            'target_id' => $document->id,
            'description' => "Approved and certified {$document->category} document {$document->doc_number} (v{$document->version}).",
            'created_at' => now(),
        ]);

        return back()->with('success', "Dokumen {$document->doc_number} berhasil disahkan (Approved) oleh Quality Assurance.");
    }

    public function destroy(TechnicalDocument $document): RedirectResponse
    {
        $docNumber = $document->doc_number;
        $category = $document->category;

        // Delete physical file
        if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }

        $docId = $document->id;
        $document->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'DELETE_DOCUMENT',
            'target_table' => 'technical_documents',
            'target_id' => $docId,
            'description' => "Deleted {$category} document {$docNumber}.",
            'created_at' => now(),
        ]);

        return back()->with('success', "Dokumen {$docNumber} beserta file fisiknya berhasil dihapus.");
    }

    /**
     * Stream a document inline for in-browser PDF preview (avoids IDM auto-download).
     */
    public function stream(TechnicalDocument $document)
    {
        $this->authorizeDocumentView($document);

        $filePath = $document->file_path;
        $path = storage_path('app/public/' . $filePath);

        if (!$filePath || !file_exists($path)) {
            $samplePath = storage_path('app/public/documents/sample.pdf');
            if (file_exists($samplePath)) {
                $path = $samplePath;
            } else {
                abort(404, 'File PDF tidak ditemukan di server.');
            }
        }

        $fileName = $document->file_name ?? basename($path);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . addslashes($fileName) . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Direct download of a document.
     */
    public function download(TechnicalDocument $document)
    {
        $this->authorizeDocumentView($document);

        $filePath = $document->file_path;
        $path = storage_path('app/public/' . $filePath);

        if (!$filePath || !file_exists($path)) {
            $samplePath = storage_path('app/public/documents/sample.pdf');
            if (file_exists($samplePath)) {
                $path = $samplePath;
            } else {
                abort(404, 'File PDF tidak ditemukan di server.');
            }
        }

        $fileName = $document->file_name ?? basename($path);
        return response()->download($path, $fileName);
    }

    private function authorizeDocumentView(TechnicalDocument $document): void
    {
        if ($document->aircraft_document_folder_id) {
            $folder = $document->aircraftDocumentFolder;
            if ($folder && !$folder->canView(Auth::user())) {
                abort(403, "Akses ditolak: Anda tidak memiliki hak akses divisi untuk melihat dokumen di folder {$folder->code}.");
            }
        }
    }

    /**
     * Stream an arbitrary storage file (like certificates or general uploads).
     */
    public function streamFile(Request $request)
    {
        $rawPath = $request->query('path');
        if (!$rawPath) {
            abort(400, 'Parameter path diperlukan.');
        }

        $cleanPath = str_replace(['../', '..\\'], '', $rawPath);
        $cleanPath = ltrim($cleanPath, '/\\');
        if (str_starts_with($cleanPath, 'storage/')) {
            $cleanPath = substr($cleanPath, 8);
        }

        $path = storage_path('app/public/' . $cleanPath);

        if (!file_exists($path) || is_dir($path)) {
            $samplePath = storage_path('app/public/documents/sample.pdf');
            if (file_exists($samplePath)) {
                $path = $samplePath;
            } else {
                abort(404, 'File PDF tidak ditemukan di server.');
            }
        }

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Download an arbitrary storage file.
     */
    public function downloadFile(Request $request)
    {
        $rawPath = $request->query('path');
        if (!$rawPath) {
            abort(400, 'Parameter path diperlukan.');
        }

        $cleanPath = str_replace(['../', '..\\'], '', $rawPath);
        $cleanPath = ltrim($cleanPath, '/\\');
        if (str_starts_with($cleanPath, 'storage/')) {
            $cleanPath = substr($cleanPath, 8);
        }

        $path = storage_path('app/public/' . $cleanPath);
        if (!file_exists($path) || is_dir($path)) {
            abort(404, 'File tidak ditemukan.');
        }

        return response()->download($path, basename($path));
    }
}
