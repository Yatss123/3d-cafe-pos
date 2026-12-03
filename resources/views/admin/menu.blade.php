@extends('layouts.admin')
@section('title', 'Menu')
@section('heading', 'Menu Management')
@section('content')
<div class="toolbar">
    <button class="btn btn-primary" onclick="showModal('catModal')">+ Category</button>
    <button class="btn btn-primary" onclick="showModal('prodModal')">+ Product</button>
</div>
<div class="two-col">
    <div class="panel">
        <div class="panel-head"><h3>Categories</h3></div>
        <div id="catList"></div>
    </div>
    <div class="panel">
        <div class="panel-head"><h3>Products</h3></div>
        <div class="table-wrap"><table class="data-table" id="prodTable"><thead><tr><th>Name</th><th>Category</th><th>Price</th><th>Available</th></tr></thead><tbody></tbody></table></div>
    </div>
</div>

<div class="modal" id="catModal"><div class="modal-card"><h3>Category</h3>
    <form onsubmit="saveCat(event)"><label>Name<input type="text" id="catName" required></label>
    <div class="modal-actions"><button type="button" class="btn" onclick="closeModal('catModal')">Cancel</button><button class="btn btn-primary">Save</button></div></form>
</div></div>

<div class="modal" id="prodModal"><div class="modal-card"><h3>Product</h3>
    <form onsubmit="saveProd(event)">
        <label>Name<input type="text" id="prodName" required></label>
        <label>Category<select id="prodCat"></select></label>
        <label>Price<input type="number" step="0.01" id="prodPrice" required></label>
        <label class="checkbox"><input type="checkbox" id="prodAvail" checked> Available</label>
        <div class="modal-actions"><button type="button" class="btn" onclick="closeModal('prodModal')">Cancel</button><button class="btn btn-primary">Save</button></div>
    </form>
</div></div>
@endsection
@section('scripts')
<script>
const csrf=document.querySelector('meta[name="csrf-token"]').content;
function loadCats(){fetch('/api/admin/categories').then(r=>r.json()).then(cats=>{
    document.getElementById('catList').innerHTML=cats.map(c=>`<div class="list-item"><span>${c.name}</span><span class="muted">sort ${c.is_active?'Active':'Inactive'}</span></div>`).join('');
    document.getElementById('prodCat').innerHTML=cats.map(c=>`<option value="${c.id}">${c.name}</option>`).join('');
});}
function loadProds(){fetch('/api/pos/bootstrap').then(r=>r.json()).then(d=>{
    const cats=Object.fromEntries(d.categories.map(c=>[c.id,c.name]));
    document.querySelector('#prodTable tbody').innerHTML=d.products.map(p=>`<tr><td>${p.name}</td><td>${cats[p.category_id]||'-'}</td><td>₱${p.price}</td><td>${p.is_available?'✓':'✗'}</td></tr>`).join('');
});}
function saveCat(e){e.preventDefault();fetch('/api/admin/categories',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({name:catName.value})}).then(()=>{closeModal('catModal');loadCats();});}
function saveProd(e){e.preventDefault();const body={name:prodName.value,category_id:prodCat.value,price:prodPrice.value,is_available:prodAvail.checked};fetch('/api/admin/products',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(body)}).then(()=>{closeModal('prodModal');loadProds();});}
loadCats();loadProds();
</script>
@endsection
