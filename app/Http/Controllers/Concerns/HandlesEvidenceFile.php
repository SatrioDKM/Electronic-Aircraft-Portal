<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait HandlesEvidenceFile
{
    protected function authorizeEngineeringManage(): void
    {
        $user = Auth::user();
        $canManage = $user && (
            $user->hasRole('Super Admin') ||
            $user->hasRole('Engineering') ||
            strcasecmp((string) $user->division, 'Engineering') === 0 ||
            $user->can('manage_engineering')
        );

        if (!$canManage) {
            abort(403, 'Akses ditolak: Hanya divisi Engineering atau Super Admin yang dapat mengelola data ini.');
        }
    }

    /**
     * Store uploaded evidence (PDF or image) and return [path, originalName].
     */
    protected function storeEvidenceFile(UploadedFile $file, string $subDir, string $prefix): array
    {
        $originalName = $file->getClientOriginalName();
        $ext = strtolower($file->getClientOriginalExtension() ?: 'pdf');
        $safeName = Str::slug($prefix) . '_' . time() . '_' . Str::random(5) . '.' . $ext;
        $path = $file->storeAs("documents/evidence/{$subDir}", $safeName, 'public');

        return [$path, $originalName];
    }

    protected function deleteEvidenceFile(?string $path): void
    {
        if ($path && $path !== 'documents/sample.pdf' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    protected function streamEvidenceResponse(?string $filePath, ?string $fileName = null)
    {
        if (!$filePath) {
            abort(404, 'Evidence belum diunggah.');
        }

        $fullPath = storage_path('app/public/' . $filePath);
        if (!file_exists($fullPath)) {
            $samplePath = storage_path('app/public/documents/sample.pdf');
            if (file_exists($samplePath)) {
                $fullPath = $samplePath;
            } else {
                abort(404, 'File evidence tidak ditemukan di server.');
            }
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $mimeType = match ($ext) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };

        $downloadName = $fileName ?: basename($fullPath);

        return response()->file($fullPath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . addslashes($downloadName) . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    protected function downloadEvidenceResponse(?string $filePath, ?string $fileName = null)
    {
        if (!$filePath) {
            abort(404, 'Evidence belum diunggah.');
        }

        $fullPath = storage_path('app/public/' . $filePath);
        if (!file_exists($fullPath)) {
            $samplePath = storage_path('app/public/documents/sample.pdf');
            if (file_exists($samplePath)) {
                $fullPath = $samplePath;
            } else {
                abort(404, 'File evidence tidak ditemukan di server.');
            }
        }

        return response()->download($fullPath, $fileName ?: basename($fullPath));
    }
}
