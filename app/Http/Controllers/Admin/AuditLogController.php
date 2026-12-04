<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::query()->with('user')->orderByDesc('created_at');

        $filters = [
            'module'  => $request->query('module'),
            'action'  => trim((string) $request->query('action')),
            'user_id' => $request->query('user_id'),
            'from'    => $request->query('from'),
            'to'      => $request->query('to'),
        ];

        if ($filters['module']) {
            $query->where('module', $filters['module']);
        }

        if ($filters['action'] !== '') {
            $query->where('action', 'like', "%{$filters['action']}%");
        }

        if ($filters['user_id']) {
            $query->where('user_id', $filters['user_id']);
        }

        if ($filters['from']) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }

        if ($filters['to']) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        return view('admin.audit.index', [
            'logs'     => $query->paginate(30)->withQueryString(),
            'users'    => User::orderBy('fullname')->get(['id', 'fullname']),
            'modules'  => AuditLog::query()->select('module')->distinct()->orderBy('module')->pluck('module'),
            'filters'  => $filters,
        ]);
    }
}
