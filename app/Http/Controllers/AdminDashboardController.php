<?php
namespace App\Http\Controllers;

use App\Models\PosOrder;
use App\Models\Expense;
use App\Models\AuditLog;
use App\Services\CashRegisterService;
use Illuminate\Routing\Controller;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function __construct(private CashRegisterService $cashService)
    {
    }

    public function index()
    {
        $today = today();
        $start = $today->copy()->startOfDay();
        $end = $today->copy()->endOfDay();

        $sales = PosOrder::where('status', 'completed')->whereBetween('ordered_at', [$start, $end]);
        $grossSales = (clone $sales)->sum('total');
        $discounts = (clone $sales)->sum('discount');
        $cashSales = (clone $sales)->where('payment_method', 'cash')->sum('total');
        $transactionCount = (clone $sales)->count();

        $expenses = Expense::active()->whereDate('spent_at', $today)->sum('amount');
        $netSales = $grossSales - $discounts;
        $operatingResult = $netSales - $expenses;

        // Current cash on hand (sum of expected cash across all open sessions)
        $cashOnHand = $this->cashService->getGlobalCashOnHand();

        $recentOrders = PosOrder::with('user:id,name', 'items')
            ->latest('ordered_at')
            ->limit(10)
            ->get();

        $recentActivity = AuditLog::with('user:id,name')
            ->latest('created_at')
            ->limit(15)
            ->get();

        return view('admin.dashboard', compact(
            'grossSales', 'discounts', 'cashSales', 'transactionCount',
            'expenses', 'netSales', 'operatingResult', 'cashOnHand',
            'recentOrders', 'recentActivity'
        ));
    }
}
