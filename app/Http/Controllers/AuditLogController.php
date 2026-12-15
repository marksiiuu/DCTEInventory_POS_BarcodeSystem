<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Support\LikeSearch;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $r)
    {
        $logs = AuditLog::with('user')
            ->when($r->filled('module'), fn ($q) => $q->where('module', $r->module))
            ->when($r->filled('action'), fn ($q) => $q->where('action', $r->action))
            ->when($r->filled('q'), fn ($q) => LikeSearch::where($q, 'description', (string) $r->q))
            ->when($r->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $r->from))
            ->when($r->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $r->to))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $modules = AuditLog::distinct()->orderBy('module')->pluck('module');
        $actions = AuditLog::distinct()->orderBy('action')->pluck('action');

        return view('audit-logs.index', compact('logs', 'modules', 'actions'));
    }
}
