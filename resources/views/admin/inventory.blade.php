@extends('layouts.admin')
@section('title', 'Inventory')
@section('heading', 'Inventory Management')
@section('content')
<div class="toolbar">
    <button class="btn btn-primary" onclick="showModal('ingModal')">+ Ingredient</button>
    <button class="btn btn-primary" onclick="showModal('supModal')">+ Supply</button>
    <button class="btn" onclick="showModal('adjModal')">Stock Adjustment</button>
    <button class="btn" onclick="showModal('recipeModal')">Assign Recipe</button>
</div>
<div id="lowStockAlert"></div>
<div class="two-col">
    <div class="panel"><div class="panel-head"><h3>Ingredients</h3></div>
        <div class="table-wrap"><table class="data-table" id="ingTable"><thead><tr><th>Name</th><th>Stock</th><th>Unit</th><th>Low Threshold</th></tr></thead><tbody></tbody></table></div>
    </div>
    <div class="panel"><div class="panel-head"><h3>Supplies</h3></div>
        <div class="table-wrap"><table class="data-table" id="supTable"><thead><tr><th>Name</th><th>Stock</th><th>Unit</th><th>Low Threshold</th></tr></thead><tbody></tbody></table></div>
    </div>
</div>
<div class="panel"><div class="panel-head"><h3>Recipes</h3></div>
    <div class="table-wrap"><table class="data-table" id="recipeTable"><thead><tr><th>Product</th><th>Ingredient</th><th>Quantity</th><th>Unit</th></tr></thead><tbody></tbody></table></div>
</div>

<div class="modal" id="ingModal"><div class="modal-card"><h3>Ingredient</h3>
<form onsubmit="saveIng(event)"><label>Name<input type="text" id="ingName" required></label>
<label>Unit<input type="text" id="ingUnit" value="g"></label>
<label>Stock Qty<input type="number" step="0.001" id="ingStock" value="0"></label>
<label>Low Stock Threshold<input type="number" step="0.001" id="ingLow" value="0"></label>
<div class="modal-actions"><button type="button" class="btn" onclick="closeModal('ingModal')">Cancel</button><button class="btn btn-primary">Save</button></div></form></div></div>

<div class="modal" id="supModal"><div class="modal-card"><h3>Supply</h3>
<form onsubmit="saveSup(event)"><label>Name<input type="text" id="supName" required></label>
<label>Unit<input type="text" id="supUnit" value="pcs"></label>
<label>Stock Qty<input type="number" step="0.001" id="supStock" value="0"></label>
<label>Low Stock Threshold<input type="number" step="0.001" id="supLow" value="0"></label>
<div class="modal-actions"><button type="button" class="btn" onclick="closeModal('supModal')">Cancel</button><button class="btn btn-primary">Save</button></div></form></div></div>

<div class="modal" id="adjModal"><div class="modal-card"><h3>Stock Adjustment</h3>
<form onsubmit="saveAdj(event)">
<label>Item Type<select id="adjType" onchange="loadAdjItems()"><option value="ingredient">Ingredient</option><option value="supply">Supply</option></select></label>
<label>Item<select id="adjItem"></select></label>
<label>Type<select id="adjOp"><option value="in">Stock In (+)</option><option value="out">Stock Out (−)</option><option value="adjust">Set Exact</option></select></label>
<label>Quantity<input type="number" step="0.001" id="adjQty" required></label>
<label>Reason<input type="text" id="adjReason"></label>
<div class="modal-actions"><button type="button" class="btn" onclick="closeModal('adjModal')">Cancel</button><button class="btn btn-primary">Save</button></div></form></div></div>

<div class="modal" id="recipeModal"><div class="modal-card"><h3>Recipe</h3>
<form onsubmit="saveRecipe(event)">
<label>Product<select id="recProduct"></select></label>
<label>Ingredient<select id="recIng"></select></label>
<label>Quantity<input type="number" step="0.001" id="recQty" required></label>
<label>Unit<input type="text" id="recUnit"></label>
<div class="modal-actions"><button type="button" class="btn" onclick="closeModal('recipeModal')">Cancel</button><button class="btn btn-primary">Save</button></div></form></div></div>
@endsection
@section('scripts')
<script>
const csrf=document.querySelector('meta[name="csrf-token"]').content;
function loadIng(){fetch('/api/inventory/ingredients').then(r=>r.json()).then(d=>{document.querySelector('#ingTable tbody').innerHTML=d.ingredients.map(i=>`<tr><td>${i.name}</td><td class="${i.stock_qty<=i.low_stock_threshold?'neg':''}">${i.stock_qty}</td><td>${i.unit}</td><td>${i.low_stock_threshold}</td></tr>`).join('');});}
function loadSup(){fetch('/api/inventory/supplies').then(r=>r.json()).then(d=>{document.querySelector('#supTable tbody').innerHTML=d.supplies.map(s=>`<tr><td>${s.name}</td><td class="${s.stock_qty<=s.low_stock_threshold?'neg':''}">${s.stock_qty}</td><td>${s.unit}</td><td>${s.low_stock_threshold}</td></tr>`).join('');});}
function loadRecipes(){fetch('/api/inventory/recipes').then(r=>r.json()).then(d=>{document.querySelector('#recipeTable tbody').innerHTML=d.recipes.map(r=>`<tr><td>${r.product?.name||'-'}</td><td>${r.ingredient?.name||'-'}</td><td>${r.quantity}</td><td>${r.unit||r.ingredient?.unit||'-'}</td></tr>`).join('');});}
function loadLow(){fetch('/api/inventory/low-stock').then(r=>r.json()).then(d=>{const items=[...d.ingredients.map(i=>i.name+' (Ingredient)'),...d.supplies.map(s=>s.name+' (Supply)')];if(items.length)document.getElementById('lowStockAlert').innerHTML=`<div class="alert alert-warn">⚠ Low stock: ${items.join(', ')}</div>`;});}
function saveIng(e){e.preventDefault();fetch('/api/inventory/ingredients',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({name:ingName.value,unit:ingUnit.value,stock_qty:ingStock.value,low_stock_threshold:ingLow.value})}).then(()=>{closeModal('ingModal');loadIng();loadLow();});}
function saveSup(e){e.preventDefault();fetch('/api/inventory/supplies',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({name:supName.value,unit:supUnit.value,stock_qty:supStock.value,low_stock_threshold:supLow.value})}).then(()=>{closeModal('supModal');loadSup();loadLow();});}
function loadAdjItems(){const t=document.getElementById('adjType').value;fetch('/api/inventory/'+(t==='ingredient'?'ingredients':'supplies')).then(r=>r.json()).then(d=>{const arr=d.ingredients||d.supplies;document.getElementById('adjItem').innerHTML=arr.map(x=>`<option value="${x.id}">${x.name}</option>`).join('');});}
function saveAdj(e){e.preventDefault();fetch('/api/inventory/adjust',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({item_type:adjType.value,item_id:adjItem.value,type:adjOp.value,quantity:adjQty.value,reason:adjReason.value})}).then(()=>{closeModal('adjModal');loadIng();loadSup();loadLow();});}
function saveRecipe(e){e.preventDefault();fetch('/api/inventory/recipes',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({product_id:recProduct.value,ingredient_id:recIng.value,quantity:recQty.value,unit:recUnit.value||null})}).then(()=>{closeModal('recipeModal');loadRecipes();});}
fetch('/api/pos/bootstrap').then(r=>r.json()).then(d=>{document.getElementById('recProduct').innerHTML=d.products.map(p=>`<option value="${p.id}">${p.name}</option>`).join('');});
fetch('/api/inventory/ingredients').then(r=>r.json()).then(d=>{document.getElementById('recIng').innerHTML=d.ingredients.map(i=>`<option value="${i.id}">${i.name}</option>`).join('');});
loadIng();loadSup();loadRecipes();loadLow();loadAdjItems();
</script>
@endsection
