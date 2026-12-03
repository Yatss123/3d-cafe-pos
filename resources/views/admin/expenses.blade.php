@extends('layouts.admin')
@section('title', 'Expenses')
@section('heading', 'Expense Management')
@section('content')
<div class="toolbar">
    <button class="btn btn-primary" onclick="showModal('expModal')">+ Add Expense</button>
    <input type="date" id="expStart" onchange="loadExp()">
    <input type="date" id="expEnd" onchange="loadExp()">
    <a class="btn" href="#" onclick="exportExp(event)">⬇ Export CSV</a>
</div>
<div id="expSummary"></div>
<div class="panel"><div class="table-wrap"><table class="data-table" id="expTable"><thead><tr><th>Date</th><th>Description</th><th>Category</th><th>Amount</th><th>Payment</th><th>By</th><th>Actions</th></tr></thead><tbody></tbody></table></div></div>

<div class="modal" id="expModal"><div class="modal-card"><h3>Expense</h3>
<form onsubmit="saveExp(event)">
    <label>Description<input type="text" id="expDesc" required></label>
    <label>Category<input type="text" id="expCat" list="catList"></label>
    <datalist id="catList"></datalist>
    <label>Amount<input type="number" step="0.01" id="expAmt" required></label>
    <label>Date<input type="date" id="expDate" required></label>
    <label>Payment<select id="expPay"><option value="cash">Cash</option><option value="gcash">GCash</option><option value="card">Card</option><option value="other">Other</option></select></label>
    <div class="modal-actions"><button type="button" class="btn" onclick="closeModal('expModal')">Cancel</button><button class="btn btn-primary">Save</button></div>
</form></div></div>
@endsection
@section('scripts')
<script>
const csrf=document.querySelector('meta[name="csrf-token"]').content;
function loadExp(){
    let url='/api/admin/expenses';
    const params=new URLSearchParams();
    if(expStart.value)params.set('start',expStart.value);
    if(expEnd.value)params.set('end',expEnd.value);
    if(params.toString())url+='?'+params.toString();
    fetch(url).then(r=>r.json()).then(d=>{
        const total=d.expenses.data.reduce((s,e)=>s+Number(e.amount),0);
        document.getElementById('expSummary').innerHTML=`<div class="kpi-card" style="max-width:300px"><div class="kpi-label">Total Expenses</div><div class="kpi-value">₱${total.toFixed(2)}</div></div>`;
        document.querySelector('#expTable tbody').innerHTML=d.expenses.data.map(e=>`<tr>
            <td>${e.spent_at}</td><td>${e.description}</td><td>${e.category||'-'}</td>
            <td>₱${Number(e.amount).toFixed(2)}</td><td>${e.payment_method}</td><td>${e.user?.name||'-'}</td>
            <td><button class="btn btn-sm" onclick="voidExp(${e.id})">Void</button></td></tr>`).join('');
    });
}
function saveExp(e){e.preventDefault();const body={description:expDesc.value,category:expCat.value||null,amount:expAmt.value,spent_at:expDate.value,payment_method:expPay.value};
    fetch('/api/admin/expenses',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(body)}).then(()=>{closeModal('expModal');loadExp();});}
function voidExp(id){const r=prompt('Void reason:');if(!r)return;fetch(`/api/admin/expenses/${id}/void`,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({reason:r})}).then(()=>loadExp());}
function exportExp(e){e.preventDefault();let url='/api/reports/export/expenses?period=custom';if(expStart.value)url+='&start='+expStart.value;if(expEnd.value)url+='&end='+expEnd.value;window.open(url,'_blank');}
fetch('/api/admin/expense-categories').then(r=>r.json()).then(d=>{document.getElementById('catList').innerHTML=d.categories.map(c=>`<option value="${c}">`).join('');});
loadExp();
</script>
@endsection
