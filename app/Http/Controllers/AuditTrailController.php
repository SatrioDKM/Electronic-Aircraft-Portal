<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditTrailController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::with('user');

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('table')) {
            $query->where('target_table', $request->table);
        }

        $search = $request->input('search', $request->input('q'));
        if (!empty($search)) {
            $query->where(function ($sub) use ($search) {
                $sub->where('description', 'like', "%{$search}%")
                    ->orWhere('target_table', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($u) use ($search) {
                        $u->where('name', 'like', "%{$search}%")
                          ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $auditLogs = $query->latest('id')->paginate(25)->withQueryString();

        $actions = AuditLog::select('action')->distinct()->orderBy('action')->pluck('action');
        $targetTables = AuditLog::select('target_table')->distinct()->orderBy('target_table')->pluck('target_table');

        return view('quality.audit', compact('auditLogs', 'actions', 'targetTables'));
    }
}
