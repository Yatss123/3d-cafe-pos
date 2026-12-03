<?php
namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Services\CashRegisterService;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

class CashRegisterController extends Controller
{
    public function __construct(
        private CashRegisterService $cashService,
        private AuditService $audit,
    ) {
    }

    /** Current open session + financial summary for the logged-in user. */
    public function session(Request $request)
    {
        $register = $this->cashService->getCurrentSession($request->user());
        if (!$register) {
            return response()->json(['session' => null, 'summary' => null, 'movements' => []]);
        }
        return response()->json([
            'session' => $register,
            'summary' => $this->cashService->getSessionSummary($register),
            'movements' => $this->cashService->getSessionMovements($register),
        ]);
    }

    /** Open a new cashier session (₱0.00 allowed). */
    public function open(Request $request)
    {
        $d = $request->validate([
            'opening_cash' => 'nullable|numeric|min:0',
        ]);
        $opening = (float) ($d['opening_cash'] ?? 0);
        $register = $this->cashService->openSession($request->user(), $opening);
        $this->audit->log(
            'cash_register_open',
            $register,
            [],
            ['opening_cash' => $opening, 'cash_register_id' => $register->id],
            'Register #' . $register->id,
        );
        return response()->json([
            'session' => $register,
            'summary' => $this->cashService->getSessionSummary($register),
        ], 201);
    }

    /** Close session with actual cash count. */
    public function close(Request $request)
    {
        $d = $request->validate([
            'actual_cash' => 'required|numeric|min:0',
            'reason' => 'nullable|string|max:200',
        ]);
        $register = $this->cashService->closeSession($request->user(), (float) $d['actual_cash'], $d['reason'] ?? null);
        $this->audit->log(
            'cash_register_close',
            $register,
            [],
            ['actual_cash' => $d['actual_cash'], 'expected_cash' => $register->expected_cash, 'difference' => $register->difference],
            'Register #' . $register->id,
        );
        return response()->json([
            'session' => $register,
            'summary' => $this->cashService->getSessionSummary($register),
        ]);
    }

    /** Add cash to an active session. Admin can target any session. */
    public function add(Request $request)
    {
        $d = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'provided_by' => 'required|string|max:100',
            'category' => ['required', Rule::in(['owner', 'float', 'other'])],
            'reason' => 'required|string|max:200',
            'remarks' => 'nullable|string|max:500',
            'cash_register_id' => 'nullable|integer|exists:cash_registers,id',
        ]);

        $register = $this->resolveTargetRegister($request, $d['cash_register_id'] ?? null);
        $movement = $this->cashService->addCash(
            $register, $request->user(),
            (float) $d['amount'], $d['provided_by'], $d['category'], $d['reason'], $d['remarks'] ?? null,
        );
        $this->audit->log('cash_addition', $movement, [], [
            'amount' => $d['amount'], 'provided_by' => $d['provided_by'],
            'category' => $d['category'], 'reason' => $d['reason'],
            'previous_balance' => $movement->previous_balance,
            'updated_balance' => $movement->updated_balance,
        ]);
        return response()->json([
            'movement' => $movement,
            'summary' => $this->cashService->getSessionSummary($register),
        ], 201);
    }

    public function withdraw(Request $request)
    {
        $d = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'provided_by' => 'required|string|max:100',
            'reason' => 'required|string|max:200',
            'remarks' => 'nullable|string|max:500',
            'cash_register_id' => 'nullable|integer|exists:cash_registers,id',
        ]);
        $register = $this->resolveTargetRegister($request, $d['cash_register_id'] ?? null);
        $movement = $this->cashService->withdrawCash(
            $register, $request->user(),
            (float) $d['amount'], $d['provided_by'], $d['reason'], $d['remarks'] ?? null,
        );
        $this->audit->log('cash_withdrawal', $movement, [], [
            'amount' => $d['amount'], 'provided_by' => $d['provided_by'], 'reason' => $d['reason'],
            'previous_balance' => $movement->previous_balance,
            'updated_balance' => $movement->updated_balance,
        ]);
        return response()->json([
            'movement' => $movement,
            'summary' => $this->cashService->getSessionSummary($register),
        ], 201);
    }

    public function refund(Request $request)
    {
        $d = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string|max:200',
            'reference' => 'nullable|string|max:100',
        ]);
        $register = $this->cashService->ensureSession($request->user());
        $movement = $this->cashService->refund($register, $request->user(), (float) $d['amount'], $d['reason'], $d['reference'] ?? null);
        $this->audit->log('cash_refund', $movement, [], [
            'amount' => $d['amount'], 'reason' => $d['reason'],
            'previous_balance' => $movement->previous_balance,
            'updated_balance' => $movement->updated_balance,
        ]);
        return response()->json([
            'movement' => $movement,
            'summary' => $this->cashService->getSessionSummary($register),
        ], 201);
    }

    /** Correct a movement amount (append-only correction). */
    public function correct(Request $request)
    {
        $d = $request->validate([
            'movement_id' => 'required|integer|exists:cash_movements,id',
            'new_amount' => 'required|numeric|min:0',
            'reason' => 'required|string|max:200',
        ]);
        $register = $this->cashService->ensureSession($request->user());
        $movement = $this->cashService->correctMovement(
            $register, $request->user(), (int) $d['movement_id'], (float) $d['new_amount'], $d['reason'],
        );
        $this->audit->log('cash_correction', $movement, [], [
            'movement_id' => $d['movement_id'], 'new_amount' => $d['new_amount'], 'reason' => $d['reason'],
        ]);
        return response()->json([
            'movement' => $movement,
            'summary' => $this->cashService->getSessionSummary($register),
        ], 201);
    }

    /** All movement history (admin all; employees own). */
    public function index(Request $request)
    {
        $q = CashRegister::with('user:id,name')->latest('opened_at');
        if ($request->filled('start')) $q->whereDate('opened_at', '>=', $request->start);
        if ($request->filled('end')) $q->whereDate('opened_at', '<=', $request->end);
        if ($request->filled('user_id')) $q->where('user_id', $request->user_id);
        if ($request->user()->isEmployee()) $q->where('user_id', $request->user()->id);
        return response()->json(['registers' => $q->paginate(50)]);
    }

    /** Full movement history with optional filters. */
    public function movements(Request $request)
    {
        $q = \App\Models\CashMovement::with(['user:id,name', 'register'])->latest();
        if ($request->filled('start')) $q->whereDate('created_at', '>=', $request->start);
        if ($request->filled('end')) $q->whereDate('created_at', '<=', $request->end);
        if ($request->filled('user_id')) $q->where('user_id', $request->user_id);
        if ($request->filled('type')) $q->where('type', $request->type);
        if ($request->filled('cash_register_id')) $q->where('cash_register_id', $request->cash_register_id);
        if ($request->user()->isEmployee()) $q->where('user_id', $request->user()->id);
        return response()->json(['movements' => $q->paginate(100)]);
    }

    /** Resolve the target register for add/withdraw: explicit id (admin) or own open session. */
    private function resolveTargetRegister(Request $request, ?int $registerId): CashRegister
    {
        if ($registerId) {
            if (!$request->user()->isAdmin()) {
                abort(403, 'Only admins can target another cashier\'s register.');
            }
            $register = CashRegister::find($registerId);
            if (!$register || $register->status !== 'open') {
                abort(404, 'Active register not found.');
            }
            return $register;
        }
        return $this->cashService->ensureSession($request->user());
    }
}
