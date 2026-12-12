<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAudit;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $model = $request->query('model');
        $daftar = LogAudit::with('user')
            ->when($model, fn ($q) => $q->where('model', $model))
            ->when($request->query('id'), fn ($q, $id) => $q->where('model_id', $id))
            ->orderByDesc('id')
            ->paginate(50)->withQueryString();

        return view('admin.audit.index', compact('daftar', 'model'));
    }
}
