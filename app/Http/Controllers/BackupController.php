<?php

namespace App\Http\Controllers;

use App\Services\DatabaseBackupService;
use App\Services\SettingService;
use Illuminate\Http\Response;
use Illuminate\View\View;

class BackupController extends Controller
{
    public function index(DatabaseBackupService $backup, SettingService $settings): View
    {
        return view('backup.index', [
            'counts' => $backup->tableCounts(),
            'labels' => DatabaseBackupService::TABLES,
            'lastBackup' => $settings->get('last_backup'),
            'driver' => config('database.default'),
        ]);
    }

    public function download(DatabaseBackupService $backup): Response
    {
        $sql = $backup->generateSqlDump();
        $filename = 'dimpos_backup_' . now()->format('Ymd_His') . '.sql';

        return response($sql, 200, [
            'Content-Type' => 'application/sql; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
