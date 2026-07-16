<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Services\BackupService;
use Illuminate\Http\Request;

class BackupController extends Controller
{
    public function __construct(private BackupService $backups) {}

    public function store()
    {
        try {
            $name = $this->backups->create();
            ActivityLog::record('created', "Database backup created: {$name}");

            return back()->with('success', __('messages.settings.backup_created').' '.$name);
        } catch (\Throwable $e) {
            return back()->with('error', __('messages.settings.backup_failed').' '.$e->getMessage());
        }
    }

    public function download(string $filename)
    {
        $path = $this->backups->path($filename);
        abort_unless($path, 404);

        return response()->download($path, basename($path));
    }

    public function destroy(string $filename)
    {
        $this->backups->delete($filename);
        ActivityLog::record('deleted', "Database backup deleted: {$filename}");

        return back()->with('success', __('messages.common.deleted'));
    }

    public function restore(Request $request)
    {
        $request->validate(['filename' => ['required', 'string']]);

        try {
            $this->backups->restore($request->input('filename'));
            ActivityLog::record('updated', "Database restored from backup: {$request->input('filename')}");

            return redirect()->route('settings.edit')->with('success', __('messages.settings.restore_done'));
        } catch (\Throwable $e) {
            return back()->with('error', __('messages.settings.restore_failed').' '.$e->getMessage());
        }
    }
}
