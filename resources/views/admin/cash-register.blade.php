@extends('layouts.admin')
@section('title', 'Cash Register')
@section('heading', 'Cash Register Report')
@section('content')
<div class="panel">
    <div class="row g-2 align-items-end mb-3">
        <div class="col-md-2">
            <label class="form-label small">Start date</label>
            <input type="date" id="fStart" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small">End date</label>
            <input type="date" id="fEnd" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small">Employee</label>
            <select id="fUser" class="form-select form-select-sm">
                <option value="">All employees</option>
                @foreach($employees as $e)
                <option value="{{ $e->id }}">{{ $e->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small">Movement type</label>
            <select id="fType" class="form-select form-select-sm">
                <option value="">All types</option>
                <option value="opening">Opening</option>
                <option value="cash_sale">Cash sale</option>
                <option value="addition">Addition</option>
                <option value="withdrawal">Withdrawal</option>
                <option value="cash_expense">Cash expense</option>
                <option value="refund">Refund</option>
                <option value="closing">Closing</option>
                <option value="correction">Correction</option>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-primary btn-sm w-100" onclick="loadReport()"><i class="bi bi-funnel me-1"></i>Apply</button>
        </div>
        <div class="col-md-2">
            <button class="btn btn-outline-secondary btn-sm w-100" onclick="resetFilters()">Reset</button>
        </div>
    </div>

    <div class="kpi-grid" style="grid-template-columns:repeat(4,1fr)" id="reportKpis">
        <div class="kpi-card"><div class="kpi-label">Total Cash Sales</div><div class="kpi-value" id="kCashSales">₱0.00</div></div>
        <div class="kpi-card"><div class="kpi-label">Owner / Float Added</div><div class="kpi-value" id="kAdditions">₱0.00</div></div>
        <div class="kpi-card"><div class="kpi-label">Cash Expenses</div><div class="kpi-value text-danger" id="kExpenses">₱0.00</div></div>
        <div class="kpi-card"><div class="kpi-label">Withdrawals</div><div class="kpi-value text-danger" id="kWithdrawals">₱0.00</div></div>
    </div>
</div>

<div class="panel">
    <h3>Cashier Sessions</h3>
    <div class="table-wrap">
        <table class="data-table" id="sessionTable">
            <thead><tr><th>Session</th><th>Cashier</th><th>Opened</th><th>Opening</th><th>Expected</th><th>Actual</th><th>Diff</th><th>Status</th></tr></thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<div class="panel">
    <h3>Cash Movement History</h3>
    <div class="table-wrap">
        <table class="data-table" id="moveTable">
            <thead><tr><th>Type</th><th>Amount</th><th>Provider</th><th>Category</th><th>Reason</th><th>Reference</th><th>Employee</th><th>Prev→Updated</th><th>Time</th></tr></thead>
            <tbody></tbody>
        </table>
    </div>
</div>
@endsection
@section('scripts')
<script>
const csrf = document.querySelector('meta[name="csrf-token"]').content;
const money = n => '₱' + Number(n || 0).toFixed(2);
const badge = { opening:'bg-info', cash_sale:'bg-success', addition:'bg-success', withdrawal:'bg-danger', cash_expense:'bg-danger', refund:'bg-danger', closing:'bg-secondary', correction:'bg-warning text-dark' };

function filters(){ return new URLSearchParams({
    start: document.getElementById('fStart').value,
    end: document.getElementById('fEnd').value,
    user_id: document.getElementById('fUser').value,
    type: document.getElementById('fType').value,
}).toString(); }

function resetFilters(){ document.getElementById('fStart').value=''; document.getElementById('fEnd').value=''; document.getElementById('fUser').value=''; document.getElementById('fType').value=''; loadReport(); }

async function loadReport(){
    const q = filters();
    const [m, s] = await Promise.all([
        fetch('/api/cash-register/movements?' + q).then(r => r.json()),
        fetch('/api/cash-register?' + q).then(r => r.json()),
    ]);
    const moves = (m.movements?.data || m.movements || []);
    document.getElementById('kCashSales').textContent = money(moves.filter(x => x.type === 'cash_sale').reduce((a, b) => a + Number(b.amount), 0));
    document.getElementById('kAdditions').textContent = money(moves.filter(x => x.type === 'addition').reduce((a, b) => a + Number(b.amount), 0));
    document.getElementById('kExpenses').textContent = money(moves.filter(x => x.type === 'cash_expense').reduce((a, b) => a + Number(b.amount), 0));
    document.getElementById('kWithdrawals').textContent = money(moves.filter(x => x.type === 'withdrawal').reduce((a, b) => a + Number(b.amount), 0));

    const sessions = (s.registers?.data || s.registers || []);
    document.querySelector('#sessionTable tbody').innerHTML = sessions.map(r => {
        const diff = Number(r.difference);
        const diffCls = diff > 0 ? 'text-warning' : (diff < 0 ? 'text-danger' : 'text-success');
        return `<tr>
            <td>#${r.id}</td><td>${r.user?.name || '-'}</td>
            <td>${r.opened_at ? new Date(r.opened_at).toLocaleString() : '-'}</td>
            <td>${money(r.opening_cash)}</td>
            <td>${r.expected_cash != null ? money(r.expected_cash) : '-'}</td>
            <td>${r.closing_cash != null ? money(r.closing_cash) : '-'}</td>
            <td class="${diffCls}">${r.difference != null ? money(diff) : '-'}</td>
            <td><span class="badge ${r.status === 'open' ? 'bg-success' : 'bg-secondary'}">${r.status}</span></td>
        </tr>`;
    }).join('') || '<tr><td colspan="8" class="muted">No sessions.</td></tr>';

    document.querySelector('#moveTable tbody').innerHTML = moves.map(m => {
        const inflow = ['opening', 'cash_sale', 'addition'].includes(m.type);
        return `<tr>
            <td><span class="badge ${badge[m.type] || 'bg-secondary'}">${m.type.replace(/_/g, ' ')}</span></td>
            <td class="${inflow ? 'text-success' : 'text-danger'}">${inflow ? '+' : '-'}${money(m.amount)}</td>
            <td>${m.provided_by || '-'}</td>
            <td>${m.category || '-'}</td>
            <td>${m.reason || '-'}</td>
            <td>${m.reference || '-'}</td>
            <td>${m.user?.name || '-'}</td>
            <td><small>${money(m.previous_balance)} → ${money(m.updated_balance)}</small></td>
            <td>${new Date(m.created_at).toLocaleString()}</td>
        </tr>`;
    }).join('') || '<tr><td colspan="9" class="muted">No movements.</td></tr>';
}
loadReport();
</script>
@endsection
