<?php
namespace App\Http\Controllers;

use App\Models\PosOrder;
use App\Models\PosOrderItem;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    private function range(Request $request): array
    {
        $period = $request->input('period', 'daily');
        if ($period === 'daily') {
            return [today()->startOfDay(), today()->endOfDay()];
        }
        if ($period === 'weekly') {
            return [now()->startOfWeek(), now()->endOfWeek()];
        }
        if ($period === 'monthly') {
            return [now()->startOfMonth(), now()->endOfMonth()];
        }
        // custom
        $start = $request->input('start') ? \Carbon\Carbon::parse($request->start)->startOfDay() : now()->startOfDay();
        $end = $request->input('end') ? \Carbon\Carbon::parse($request->end)->endOfDay() : now()->endOfDay();
        return [$start, $end];
    }

    public function sales(Request $request)
    {
        [$start, $end] = $this->range($request);

        $base = PosOrder::where('status', 'completed')->whereBetween('ordered_at', [$start, $end]);
        $gross = (clone $base)->sum('total');
        $discounts = (clone $base)->sum('discount');
        // refunds: none implemented yet; reserved
        $refunds = 0;
        $netSales = $gross - $discounts - $refunds;

        $cash = (clone $base)->where('payment_method', 'cash')->sum('total');
        $gcash = (clone $base)->where('payment_method', 'gcash')->sum('total');
        $card = (clone $base)->where('payment_method', 'card')->sum('total');
        $other = (clone $base)->where('payment_method', 'other')->sum('total');

        $count = (clone $base)->count();

        // Best-selling products
        $bestSelling = PosOrderItem::join('pos_orders', 'pos_order_items.order_id', '=', 'pos_orders.id')
            ->where('pos_orders.status', 'completed')
            ->whereBetween('pos_orders.ordered_at', [$start, $end])
            ->select('pos_order_items.product_name', DB::raw('SUM(pos_order_items.quantity) as qty'), DB::raw('SUM(pos_order_items.line_total) as revenue'))
            ->groupBy('pos_order_items.product_name')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get();

        // Sales by employee
        $byEmployee = PosOrder::where('status', 'completed')
            ->whereBetween('ordered_at', [$start, $end])
            ->join('users', 'pos_orders.user_id', '=', 'users.id')
            ->select('users.id', 'users.name', DB::raw('COUNT(pos_orders.id) as orders'), DB::raw('SUM(pos_orders.total) as total'))
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('total')
            ->get();

        return response()->json([
            'range' => ['start' => $start->toIso8601String(), 'end' => $end->toIso8601String()],
            'gross_sales' => round($gross, 2),
            'discounts' => round($discounts, 2),
            'refunds' => $refunds,
            'net_sales' => round($netSales, 2),
            'by_payment' => ['cash' => round($cash, 2), 'gcash' => round($gcash, 2), 'card' => round($card, 2), 'other' => round($other, 2)],
            'transaction_count' => $count,
            'best_selling' => $bestSelling,
            'by_employee' => $byEmployee,
        ]);
    }

    public function expenses(Request $request)
    {
        [$start, $end] = $this->range($request);
        $expenses = Expense::active()->whereBetween('spent_at', [$start, $end])
            ->with('user:id,name')
            ->latest('spent_at')
            ->get();

        $total = $expenses->sum('amount');
        $byCategory = $expenses->groupBy('category')->map(fn ($g) => $g->sum('amount'));
        $byPayment = $expenses->groupBy('payment_method')->map(fn ($g) => $g->sum('amount'));

        return response()->json([
            'range' => ['start' => $start->toIso8601String(), 'end' => $end->toIso8601String()],
            'total' => round($total, 2),
            'by_category' => $byCategory,
            'by_payment' => $byPayment,
            'expenses' => $expenses,
        ]);
    }

    public function summary(Request $request)
    {
        [$start, $end] = $this->range($request);
        $sales = PosOrder::where('status', 'completed')->whereBetween('ordered_at', [$start, $end]);
        $gross = $sales->sum('total');
        $discounts = $sales->sum('discount');
        $netSales = $gross - $discounts;
        $expenses = Expense::active()->whereBetween('spent_at', [$start, $end])->sum('amount');
        $operatingResult = $netSales - $expenses;

        return response()->json([
            'range' => ['start' => $start->toIso8601String(), 'end' => $end->toIso8601String()],
            'gross_sales' => round($gross, 2),
            'discounts' => round($discounts, 2),
            'net_sales' => round($netSales, 2),
            'total_expenses' => round($expenses, 2),
            'operating_result' => round($operatingResult, 2),
        ]);
    }

    public function exportSales(Request $request)
    {
        [$start, $end] = $this->range($request);
        $orders = PosOrder::where('status', 'completed')
            ->whereBetween('ordered_at', [$start, $end])
            ->with('user:id,name', 'items')
            ->orderBy('ordered_at')
            ->get();

        $filename = 'sales_' . $start->format('Ymd') . '_' . $end->format('Ymd') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($orders) {
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['Order #', 'Date', 'Employee', 'Subtotal', 'Discount', 'Total', 'Payment', 'Items']);
            foreach ($orders as $o) {
                $items = $o->items->pluck('product_name')->implode(', ');
                fputcsv($fh, [
                    $o->order_number,
                    $o->ordered_at->format('Y-m-d H:i'),
                    $o->user?->name,
                    $o->subtotal,
                    $o->discount,
                    $o->total,
                    $o->payment_method,
                    $items,
                ]);
            }
            fclose($fh);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportExpenses(Request $request)
    {
        [$start, $end] = $this->range($request);
        $expenses = Expense::active()->whereBetween('spent_at', [$start, $end])
            ->with('user:id,name')
            ->orderBy('spent_at')
            ->get();

        $filename = 'expenses_' . $start->format('Ymd') . '_' . $end->format('Ymd') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($expenses) {
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['Date', 'Description', 'Category', 'Amount', 'Payment', 'Recorded By']);
            foreach ($expenses as $e) {
                fputcsv($fh, [
                    $e->spent_at->format('Y-m-d'),
                    $e->description,
                    $e->category,
                    $e->amount,
                    $e->payment_method,
                    $e->user?->name,
                ]);
            }
            fclose($fh);
        };

        return response()->stream($callback, 200, $headers);
    }
}
