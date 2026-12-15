<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\LikeSearch;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $r)
    {
        $logs = AuditLog::with(['user', 'sale'])
            ->when($r->filled('user_id'), fn ($q) => $q->where('user_id', $r->user_id))
            ->when($r->filled('module'), fn ($q) => $q->where('module', $r->module))
            ->when($r->filled('action'), fn ($q) => $q->where('action', $r->action))
            ->when($r->filled('q'), fn ($q) => LikeSearch::whereAny($q, $r->q, ['description', 'reason']))
            ->when($r->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $r->from))
            ->when($r->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $r->to))
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $modules = AuditLog::distinct()->orderBy('module')->pluck('module');
        $actions = AuditLog::distinct()->orderBy('action')->pluck('action');
        $users = User::withTrashed()->orderBy('name')->get(['id', 'name']);

        return view('audit-logs.index', compact('logs', 'modules', 'actions', 'users'));
    }
}
