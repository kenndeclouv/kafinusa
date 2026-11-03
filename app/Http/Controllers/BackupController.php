<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use App\Services\BackupService;
use Illuminate\Support\Facades\File;

class BackupController extends Controller
{
    public function download(string $filename, BackupService $backupService): BinaryFileResponse
    {
        abort_unless(
            auth()->check() && (auth()->user()->can('backups:read') || auth()->user()->hasRole('superadmin')),
            403,
            'Unauthorized'
        );

        $safeFilename = basename($filename);
        $filePath = $backupService->getBackupDirectory() . '/' . $safeFilename;

        abort_unless(
            File::exists($filePath) && in_array(strtolower(pathinfo($filePath, PATHINFO_EXTENSION)), ['zip', 'sql']),
            404,
            'File backup tidak ditemukan.'
        );

        return response()->download($filePath, $safeFilename);
    }
}

