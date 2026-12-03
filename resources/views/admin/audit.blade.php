@extends('layouts.admin')
@section('title', 'Audit Trail')
@section('heading', 'Audit Trail')
@section('content')
<div class="toolbar">
    <select id="actFilter" onchange="loadAudit()"><option value="">All Actions</option>
        <option value="login">Login</option><option value="logout">Logout</option>
        <option value="order_create">Order Created</option><option value="product_create">Product Created</option>
        <option value="product_update">Product Updated</option><option value="expense_create">Expense Created</option>
        <option value="expense_void">Expense Voided</option><option value="cash_register_open">Register Opened</option>
        <option value="cash_register_close">Register Closed</option><option value="cash_addition">Cash Added</option>
        <option value="cash_withdrawal">Cash Withdrawn</option><option value="employee_create">Employee Created</option>
        <option value="employee_update">Employee Updated</option><option value="stock_adjustment">Stock Adjustment</option>
    </select>
    <input type="date" id="auditStart" onchange="loadAudit()">
    <input type="date" id="auditEnd" onchange="loadAudit()">
</div>
<div class="panel"><div class="table-wrap"><table class="data-table" id="auditTable"><thead><tr><th>Time</th><th>User</th><th>Action</th><th>Reference</th><th>Reason</th></tr></thead><tbody></tbody></table></div></div>
<div id="auditPages" class="pagination"></div>
@endsection
@section('scripts')
<script>
let auditPage=1;
function loadAudit(page=1){
    auditPage=page;
    const params=new URLSearchParams({page});
    if(actFilter.value)params.set('action',actFilter.value);
    if(auditStart.value)params.set('start',auditStart.value);
    if(auditEnd.value)params.set('end',auditEnd.value);
    fetch('/api/admin/audit?'+params.toString()).then(r=>r.json()).then(d=>{
        document.querySelector('#auditTable tbody').innerHTML=d.logs.data.map(l=>`<tr>
            <td>${l.created_at?new Date(l.created_at).toLocaleString():'-'}</td>
            <td>${l.user_name||'-'} <small>(${l.user_role||'-'})</small></td>
            <td>${l.action.replace(/_/g,' ')}</td>
            <td>${l.reference||'-'}</td>
            <td>${l.reason||'-'}</td></tr>`).join('');
        const p=d.logs; let nav='';
        if(p.current_page>1)nav+=`<button class="btn btn-sm" onclick="loadAudit(${p.current_page-1})">Prev</button>`;
        nav+=` <span>Page ${p.current_page} of ${p.last_page}</span> `;
        if(p.current_page<p.last_page)nav+=`<button class="btn btn-sm" onclick="loadAudit(${p.current_page+1})">Next</button>`;
        document.getElementById('auditPages').innerHTML=nav;
    });
}
loadAudit();
</script>
@endsection
