@extends('layouts.admin')
@section('title', 'Sales Reports')
@section('heading', 'Sales Reports')
@section('content')
<div class="toolbar">
    <select id="period" onchange="loadSales()">
        <option value="daily">Today</option>
        <option value="weekly">This Week</option>
        <option value="monthly">This Month</option>
        <option value="custom">Custom</option>
    </select>
    <input type="date" id="startDate">
    <input type="date" id="endDate">
    <button class="btn" onclick="loadSales()">Apply</button>
    <a class="btn" href="#" onclick="exportSales(event)">⬇ Export CSV</a>
</div>
<div class="kpi-grid" id="salesKpis"></div>
<div class="two-col">
    <div class="panel"><div class="panel-head"><h3>Best Selling Products</h3></div>
        <div class="table-wrap"><table class="data-table" id="bestSelling"><thead><tr><th>Product</th><th>Qty</th><th>Revenue</th></tr></thead><tbody></tbody></table></div>
    </div>
    <div class="panel"><div class="panel-head"><h3>Sales by Employee</h3></div>
        <div class="table-wrap"><table class="data-table" id="byEmp"><thead><tr><th>Employee</th><th>Orders</th><th>Total</th></tr></thead><tbody></tbody></table></div>
    </div>
</div>
@endsection
@section('scripts')
<script>
function loadSales(){
    const p=document.getElementById('period').value;
    let url='/api/reports/sales?period='+p;
    if(p==='custom'){ url+='&start='+startDate.value+'&end='+endDate.value; }
    fetch(url).then(r=>r.json()).then(d=>{
        document.getElementById('salesKpis').innerHTML=`
            <div class="kpi-card"><div class="kpi-label">Gross Sales</div><div class="kpi-value">₱${d.gross_sales.toLocaleString()}</div></div>
            <div class="kpi-card"><div class="kpi-label">Discounts</div><div class="kpi-value">₱${d.discounts.toLocaleString()}</div></div>
            <div class="kpi-card"><div class="kpi-label">Net Sales</div><div class="kpi-value">₱${d.net_sales.toLocaleString()}</div></div>
            <div class="kpi-card"><div class="kpi-label">Transactions</div><div class="kpi-value">${d.transaction_count}</div></div>
            <div class="kpi-card"><div class="kpi-label">Cash</div><div class="kpi-value">₱${d.by_payment.cash.toLocaleString()}</div></div>
            <div class="kpi-card"><div class="kpi-label">GCash</div><div class="kpi-value">₱${d.by_payment.gcash.toLocaleString()}</div></div>`;
        document.querySelector('#bestSelling tbody').innerHTML=(d.best_selling||[]).map(x=>`<tr><td>${x.product_name}</td><td>${x.qty}</td><td>₱${Number(x.revenue).toFixed(2)}</td></tr>`).join('');
        document.querySelector('#byEmp tbody').innerHTML=(d.by_employee||[]).map(x=>`<tr><td>${x.name}</td><td>${x.orders}</td><td>₱${Number(x.total).toFixed(2)}</td></tr>`).join('');
    });
}
function exportSales(e){e.preventDefault();const p=document.getElementById('period').value;let url='/api/reports/export/sales?period='+p;if(p==='custom')url+='&start='+startDate.value+'&end='+endDate.value;window.open(url,'_blank');}
loadSales();
</script>
@endsection
