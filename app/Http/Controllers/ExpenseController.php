<?php
namespace App\Http\Controllers;

use App\Models\Expense;
use App\Services\AuditService;
use App\Services\CashRegisterService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    public function __construct(private AuditService $audit, private CashRegisterService $cashService)
    {
    }

    public function index(Request $request)
    {
        $query = Expense::with('user:id,name')->where('status', 'active');
        if ($request->filled('start')) $query->whereDate('spent_at', '>=', $request->start);
        if ($request->filled('end')) $query->whereDate('spent_at', '<=', $request->end);
        if ($request->filled('category')) $query->where('category', $request->category);
        return response()->json(['expenses' => $query->latest('spent_at')->paginate(50)]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'description' => 'required|string|max:180',
            'category' => 'nullable|string|max:80',
            'amount' => 'required|numeric|min:0.01',
            'spent_at' => 'required|date',
            'payment_method' => ['nullable', Rule::in(['cash', 'gcash', 'card', 'other'])],
        ]);
        $d['user_id'] = $request->user()->id;
        $d['status'] = 'active';
        $expense = Expense::create($d);
        $this->audit->log('expense_create', $expense, [], $expense->toArray(), 'Expense #' . $expense->id);
        $session = $this->cashService->ensureSession($request->user());
        $this->cashService->recordCashExpense($session, $request->user(), $expense);
        return response()->json($expense, 201);
    }

    public function update(Request $request, Expense $expense)
    {
        $d = $request->validate([
            'description' => 'sometimes|required|string|max:180',
            'category' => 'sometimes|nullable|string|max:80',
            'amount' => 'sometimes|required|numeric|min:0.01',
            'spent_at' => 'sometimes|required|date',
            'payment_method' => ['sometimes', 'nullable', Rule::in(['cash', 'gcash', 'card', 'other'])],
        ]);
        $old = $expense->toArray();
        $expense->update($d);
        $this->audit->log('expense_update', $expense, $old, $expense->toArray(), 'Expense #' . $expense->id);
        return response()->json($expense);
    }

    public function void(Request $request, Expense $expense)
    {
        $d = $request->validate(['reason' => 'required|string|max:200']);
        $old = $expense->toArray();
        $expense->update([
            'status' => 'voided',
            'voided_by' => $request->user()->id,
            'voided_at' => now(),
            'void_reason' => $d['reason'],
        ]);
        $this->audit->log('expense_void', $expense, $old, $expense->toArray(), 'Expense #' . $expense->id, $d['reason']);
        $this->cashService->reverseCashExpense($expense);
        return response()->json($expense);
    }

    public function categories()
    {
        return response()->json(['categories' => Expense::whereNotNull('category')->distinct()->pluck('category')->filter()->values()]);
    }
}
