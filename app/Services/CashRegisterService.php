<?php
namespace App\Services;

use App\Models\CashMovement;
use App\Models\CashRegister;
use App\Models\PosOrder;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Flexible, session-based cash register.
 *
 * - Employees open a session (can be ₱0.00).
 * - Owner can add cash to an active session at any time.
 * - Cash sales auto-deposit; cash expenses auto-withdraw.
 * - Expected cash = opening + cash sales + additions − refunds − withdrawals − cash expenses.
 * - Movements are append-only; corrections create a new "correction" movement.
 */
class CashRegisterService
{
    public const TYPES = ['opening', 'cash_sale', 'addition', 'withdrawal', 'cash_expense', 'refund', 'closing', 'correction'];

    /** Get the user's currently open session (or null). */
    public function getCurrentSession(User $user): ?CashRegister
    {
        return CashRegister::where('user_id', $user->id)
            ->where('status', 'open')
            ->latest('id')
            ->first();
    }

    /** Get or auto-create an open session (₱0.00 default). */
    public function ensureSession(User $user): CashRegister
    {
        return $this->getCurrentSession($user) ?? $this->openSession($user, 0);
    }

    /** Open a new cashier session. If one is already open, return it. */
    public function openSession(User $user, float $openingCash = 0): CashRegister
    {
        $existing = $this->getCurrentSession($user);
        if ($existing) return $existing;

        $register = CashRegister::create([
            'user_id' => $user->id,
            'open_date' => now()->toDateString(),
            'opening_cash' => $openingCash,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        CashMovement::create([
            'cash_register_id' => $register->id,
            'user_id' => $user->id,
            'type' => 'opening',
            'amount' => $openingCash,
            'reason' => 'Opening cash float',
            'reference' => 'Register #' . $register->id,
            'provided_by' => $user->name,
            'previous_balance' => 0,
            'updated_balance' => $openingCash,
        ]);

        return $register;
    }

    /** Close the session with the actual cash count; compute shortage/overage. */
    public function closeSession(User $user, float $actualCash, ?string $reason = null): CashRegister
    {
        $register = $this->getCurrentSession($user);
        if (!$register) throw new \RuntimeException('No open cashier session.');

        $expected = $this->getExpectedCash($register);
        $difference = round($actualCash - $expected, 2);

        CashMovement::create([
            'cash_register_id' => $register->id,
            'user_id' => $user->id,
            'type' => 'closing',
            'amount' => $actualCash,
            'reason' => $reason ?: 'Closing cash count. Expected: ' . $expected . ' Difference: ' . $difference,
            'reference' => 'Register #' . $register->id,
            'provided_by' => $user->name,
            'previous_balance' => $expected,
            'updated_balance' => $actualCash,
        ]);

        $register->update([
            'status' => 'closed',
            'closing_cash' => $actualCash,
            'expected_cash' => $expected,
            'difference' => $difference,
            'closed_at' => now(),
        ]);

        return $register->fresh();
    }

    /** Expected physical cash for a session. */
    public function getExpectedCash(CashRegister $register): float
    {
        $movements = CashMovement::where('cash_register_id', $register->id)->get();
        $in = $movements->whereIn('type', ['opening', 'cash_sale', 'addition'])->sum('amount');
        $out = $movements->whereIn('type', ['withdrawal', 'cash_expense', 'refund', 'closing'])->sum('amount');
        return round($in - $out, 2);
    }

    /** Current expected cash for the user's open session (or null). */
    public function getCurrentExpectedCash(User $user): ?float
    {
        $s = $this->getCurrentSession($user);
        return $s ? $this->getExpectedCash($s) : null;
    }

    /** Global cash on hand = sum of expected cash across all open sessions. */
    public function getGlobalCashOnHand(): float
    {
        return CashRegister::where('status', 'open')
            ->get()
            ->sum(fn($r) => $this->getExpectedCash($r));
    }

    private function record(CashRegister $register, User $user, string $type, float $amount, array $attrs = []): CashMovement
    {
        $prev = $this->getExpectedCash($register);
        $delta = in_array($type, ['opening', 'cash_sale', 'addition']) ? $amount : -$amount;
        $updated = round($prev + $delta, 2);

        return CashMovement::create(array_merge([
            'cash_register_id' => $register->id,
            'user_id' => $user->id,
            'type' => $type,
            'amount' => $amount,
            'previous_balance' => $prev,
            'updated_balance' => $updated,
        ], $attrs));
    }

    /** Owner / authorized cash addition. category: owner|float|other */
    public function addCash(CashRegister $register, User $user, float $amount, string $providedBy, string $category, string $reason, ?string $remarks = null): CashMovement
    {
        return $this->record($register, $user, 'addition', $amount, [
            'provided_by' => $providedBy,
            'category' => $category,
            'reason' => $reason,
            'remarks' => $remarks,
            'reference' => 'Register #' . $register->id,
        ]);
    }

    /** Cash withdrawal (not automatically an expense). */
    public function withdrawCash(CashRegister $register, User $user, float $amount, string $providedBy, string $reason, ?string $remarks = null): CashMovement
    {
        return $this->record($register, $user, 'withdrawal', $amount, [
            'provided_by' => $providedBy,
            'reason' => $reason,
            'remarks' => $remarks,
            'reference' => 'Register #' . $register->id,
        ]);
    }

    /** Cash refund to a customer. */
    public function refund(CashRegister $register, User $user, float $amount, string $reason, ?string $reference = null): CashMovement
    {
        return $this->record($register, $user, 'refund', $amount, [
            'provided_by' => $user->name,
            'reason' => $reason,
            'reference' => $reference ?: 'Register #' . $register->id,
        ]);
    }

    /** Auto-deposit cash from a completed cash order. */
    public function recordCashSale(CashRegister $register, User $user, PosOrder $order): void
    {
        if ($order->payment_method !== 'cash') return;
        $this->record($register, $user, 'cash_sale', (float) $order->total, [
            'reason' => 'Cash sale',
            'reference' => 'Order #' . $order->order_number,
            'provided_by' => $user->name,
        ]);
    }

    /** Auto-withdraw cash for a cash expense. */
    public function recordCashExpense(CashRegister $register, User $user, Expense $expense): void
    {
        if ($expense->payment_method !== 'cash') return;
        $this->record($register, $user, 'cash_expense', (float) $expense->amount, [
            'reason' => $expense->description,
            'reference' => 'Expense #' . $expense->id,
            'provided_by' => $user->name,
        ]);
    }

    /** Reverse a cash expense movement (when expense is voided). */
    public function reverseCashExpense(Expense $expense): void
    {
        CashMovement::where('type', 'cash_expense')
            ->where('reference', 'Expense #' . $expense->id)
            ->delete();
    }

    /**
     * Correct an incorrect movement amount. Creates a new "correction" movement
     * for the difference; the original record is preserved.
     */
    public function correctMovement(CashRegister $register, User $user, int $movementId, float $newAmount, string $reason): CashMovement
    {
        $orig = CashMovement::where('cash_register_id', $register->id)->findOrFail($movementId);
        $diff = round($newAmount - (float) $orig->amount, 2);
        if ($diff == 0) throw new \InvalidArgumentException('New amount equals current amount.');

        return $this->record($register, $user, 'correction', abs($diff), [
            'reason' => 'Correction: ' . $reason . ' (original #' . $orig->id . ')',
            'reference' => 'Correction of #' . $orig->id,
            'provided_by' => $user->name,
            'correction_of_id' => $orig->id,
        ]);
    }

    /** Full financial summary for a session. */
    public function getSessionSummary(CashRegister $register): array
    {
        $movements = CashMovement::where('cash_register_id', $register->id)->get();

        $opening = (float) $movements->where('type', 'opening')->sum('amount');
        $cashSales = (float) $movements->where('type', 'cash_sale')->sum('amount');
        $additions = (float) $movements->where('type', 'addition')->sum('amount');
        $withdrawals = (float) $movements->where('type', 'withdrawal')->sum('amount');
        $cashExpenses = (float) $movements->where('type', 'cash_expense')->sum('amount');
        $refunds = (float) $movements->where('type', 'refund')->sum('amount');
        $expected = $this->getExpectedCash($register);

        // Sales from orders linked to this session
        $orders = PosOrder::where('cash_register_id', $register->id)
            ->where('status', 'completed')
            ->get();

        $totalSales = (float) $orders->sum('total');
        $gcashSales = (float) $orders->where('payment_method', 'gcash')->sum('total');
        $otherSales = (float) $orders->whereNotIn('payment_method', ['cash', 'gcash'])->sum('total');
        $transactionCount = $orders->count();

        return [
            'session' => $register,
            'opening_cash' => $opening,
            'cash_sales' => $cashSales,
            'gcash_sales' => $gcashSales,
            'other_sales' => $otherSales,
            'total_sales' => $totalSales,
            'transaction_count' => $transactionCount,
            'additions' => $additions,
            'withdrawals' => $withdrawals,
            'cash_expenses' => $cashExpenses,
            'refunds' => $refunds,
            'expected_cash' => $expected,
            'actual_cash' => $register->closing_cash,
            'difference' => $register->difference,
        ];
    }

    public function getSessionMovements(CashRegister $register, int $limit = 200)
    {
        return CashMovement::with('user:id,name')
            ->where('cash_register_id', $register->id)
            ->latest()
            ->limit($limit)
            ->get();
    }

    public function recentMovements(int $limit = 100)
    {
        return CashMovement::with(['user:id,name', 'register'])->latest()->limit($limit)->get();
    }
}
