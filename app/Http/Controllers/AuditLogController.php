<?php
namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $query = AuditLog::with('user:id,name')->latest('created_at');
        if ($request->filled('action')) $query->where('action', $request->action);
        if ($request->filled('user_id')) $query->where('user_id', $request->user_id);
        if ($request->filled('start')) $query->whereDate('created_at', '>=', $request->start);
        if ($request->filled('end')) $query->whereDate('created_at', '<=', $request->end);
        return response()->json(['logs' => $query->paginate(100)]);
    }
}
