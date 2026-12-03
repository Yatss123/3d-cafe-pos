@extends('layouts.admin')
@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('content')
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">Gross Sales (Today)</div>
        <div class="kpi-value">₱{{ number_format($grossSales, 2) }}</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Discounts</div>
        <div class="kpi-value">₱{{ number_format($discounts, 2) }}</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Net Sales</div>
        <div class="kpi-value">₱{{ number_format($netSales, 2) }}</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Expenses (Today)</div>
        <div class="kpi-value">₱{{ number_format($expenses, 2) }}</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Operating Result</div>
        <div class="kpi-value {{ $operatingResult >= 0 ? 'pos' : 'neg' }}">₱{{ number_format($operatingResult, 2) }}</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Cash on Hand</div>
        <div class="kpi-value">₱{{ number_format($cashOnHand, 2) }}</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Cash Sales</div>
        <div class="kpi-value">₱{{ number_format($cashSales, 2) }}</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Transactions</div>
        <div class="kpi-value">{{ $transactionCount }}</div>
    </div>
</div>

<div class="two-col">
    <div class="panel">
        <div class="panel-head"><h3>Recent Orders</h3></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Order #</th><th>Employee</th><th>Items</th><th>Total</th><th>Time</th></tr></thead>
                <tbody>
                @forelse($recentOrders as $o)
                    <tr>
                        <td>{{ $o->order_number }}</td>
                        <td>{{ $o->user?->name }}</td>
                        <td>{{ $o->items->count() }}</td>
                        <td>₱{{ number_format($o->total, 2) }}</td>
                        <td>{{ $o->ordered_at?->format('H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">No orders yet today.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head"><h3>Recent Activity</h3></div>
        <div class="activity-list">
            @forelse($recentActivity as $a)
                <div class="activity-item">
                    <span class="act-user">{{ $a->user_name ?: 'System' }}</span>
                    <span class="act-action">{{ str_replace('_', ' ', $a->action) }}</span>
                    <span class="act-ref">{{ $a->reference }}</span>
                    <span class="act-time">{{ $a->created_at?->diffForHumans() }}</span>
                </div>
            @empty
                <div class="muted">No activity recorded.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
