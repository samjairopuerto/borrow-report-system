<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function __invoke(Request $request)
    {
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:60'],
            'target_type' => ['nullable', 'string', 'max:40'],
            'target_id' => ['nullable', 'integer'],
        ]);

        return view('audit.index', [
            'logs' => AuditLog::with('actor')
                ->when($filters['action'] ?? null, fn ($q, $v) => $q->where('action', $v))
                ->when($filters['target_type'] ?? null, fn ($q, $v) => $q->where('target_type', $v))
                ->when($filters['target_id'] ?? null, fn ($q, $v) => $q->where('target_id', $v))
                ->orderByDesc('id')->paginate(30)->withQueryString(),
            'actions' => AuditLog::distinct()->orderBy('action')->pluck('action'),
            'types' => AuditLog::distinct()->orderBy('target_type')->pluck('target_type'),
            'filters' => $filters,
        ]);
    }
}
