<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = ActivityLog::query()
            ->with('user:id,name,role')
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->input('action')))
            ->latest('id')
            ->paginate(30)->withQueryString();

        $actions = ActivityLog::query()->select('action')->distinct()->orderBy('action')->pluck('action');

        return view('activity.index', [
            'logs' => $logs,
            'actions' => $actions,
            'filters' => $request->only('action'),
        ]);
    }
}
