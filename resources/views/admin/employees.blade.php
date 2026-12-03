@extends('layouts.admin')
@section('title', 'Employees')
@section('heading', 'Employee Management')
@section('content')
<div class="toolbar">
    <button class="btn btn-primary" onclick="openEmpModal()">+ Add Employee</button>
</div>
<div class="panel">
    <div class="table-wrap">
        <table class="data-table" id="empTable">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last Login</th><th>Actions</th></tr></thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<div class="modal" id="empModal">
    <div class="modal-card">
        <h3 id="empModalTitle">Add Employee</h3>
        <form id="empForm" onsubmit="saveEmp(event)">
            <input type="hidden" id="empId">
            <label>Name<input type="text" id="empName" required></label>
            <label>Email<input type="email" id="empEmail" required></label>
            <label>Password<input type="text" id="empPassword" placeholder="min 6 chars"></label>
            <label>Role
                <select id="empRole"><option value="cashier">Employee</option><option value="admin">Admin</option></select>
            </label>
            <label class="checkbox"><input type="checkbox" id="empActive" checked> Active</label>
            <div class="modal-actions">
                <button type="button" class="btn" onclick="closeModal('empModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>
@endsection
@section('scripts')
<script>
const csrf = document.querySelector('meta[name="csrf-token"]').content;
function loadEmployees(){
    fetch('/api/admin/employees').then(r=>r.json()).then(d=>{
        const tb=document.querySelector('#empTable tbody');
        tb.innerHTML=d.users.map(u=>`<tr>
            <td>${u.name}</td><td>${u.email}</td><td>${u.role}</td>
            <td><span class="badge ${u.is_active?'badge-online':'badge-off'}">${u.is_active?'Active':'Inactive'}</span></td>
            <td>${u.last_login_at?new Date(u.last_login_at).toLocaleString():'-'}</td>
            <td>
                <button class="btn btn-sm" onclick="editEmp(${u.id},'${u.name}','${u.email}','${u.role}',${u.is_active})">Edit</button>
                <button class="btn btn-sm" onclick="resetPw(${u.id})">Reset PW</button>
                <button class="btn btn-sm" onclick="toggleEmp(${u.id})">${u.is_active?'Deactivate':'Activate'}</button>
            </td></tr>`).join('');
    });
}
function openEmpModal(){ document.getElementById('empForm').reset(); document.getElementById('empId').value=''; document.getElementById('empModalTitle').textContent='Add Employee'; showModal('empModal'); }
function editEmp(id,name,email,role,active){ document.getElementById('empId').value=id; document.getElementById('empName').value=name; document.getElementById('empEmail').value=email; document.getElementById('empRole').value=role; document.getElementById('empActive').checked=active; document.getElementById('empModalTitle').textContent='Edit Employee'; showModal('empModal'); }
function saveEmp(e){ e.preventDefault();
    const id=document.getElementById('empId').value;
    const body={name:empName.value,email:empEmail.value,role:empRole.value,is_active:empActive.checked};
    if(!id) body.password=empPassword.value||undefined; else if(!empPassword.value) delete body.password;
    if(!id) delete body.password;
    const url=id?`/api/admin/employees/${id}`:'/api/admin/employees';
    const method=id?'PUT':'POST';
    fetch(url,{method,headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(body)}).then(r=>r.json()).then(()=>{closeModal('empModal');loadEmployees();});
}
function resetPw(id){ const pw=prompt('New password (min 6):'); if(!pw) return; fetch(`/api/admin/employees/${id}/reset-password`,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({password:pw})}).then(()=>alert('Password reset')); }
function toggleEmp(id){ fetch(`/api/admin/employees/${id}/toggle`,{method:'POST',headers:{'X-CSRF-TOKEN':csrf}}).then(()=>loadEmployees()); }
loadEmployees();
</script>
@endsection
