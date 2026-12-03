<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#1e293b">
<link rel="manifest" href="/manifest.webmanifest">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="/css/pos.css">
<title>3D Café POS</title>
</head>
<body class="bg-light">

@if(auth()->user()->isAdmin())
<div id="adminSidebarBackdrop" class="admin-sidebar-backdrop hidden"></div>
<nav id="adminSidebar" class="admin-sidebar hidden">
  <div class="admin-sidebar-head">
    <strong><i class="bi bi-cup-hot me-1"></i> 3D Café Admin</strong>
    <button id="adminSidebarClose" class="sidebar-close" aria-label="Close"><i class="bi bi-x-lg"></i></button>
  </div>
  <div class="admin-nav">
    <a href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
    <a href="{{ route('admin.sales') }}"><i class="bi bi-cash-coin me-2"></i>Sales</a>
    <a href="{{ route('admin.expenses') }}"><i class="bi bi-receipt me-2"></i>Expenses</a>
    <a href="{{ route('admin.cash-register') }}"><i class="bi bi-cash-stack me-2"></i>Cash Register</a>
    <a href="{{ route('admin.menu') }}"><i class="bi bi-journal-text me-2"></i>Menu</a>
    <a href="{{ route('admin.inventory') }}"><i class="bi bi-box-seam me-2"></i>Inventory</a>
    <a href="{{ route('admin.employees') }}"><i class="bi bi-people me-2"></i>Employees</a>
    <a href="{{ route('admin.audit') }}"><i class="bi bi-clipboard-check me-2"></i>Audit Trail</a>
    <a href="{{ route('pos') }}" class="active"><i class="bi bi-cash-register me-2"></i>Cashier POS</a>
  </div>
  <div class="admin-sidebar-foot">
    <div class="user-chip"><span>{{ auth()->user()->name }}</span><small>{{ auth()->user()->role }}</small></div>
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button type="submit" class="btn-logout"><i class="bi bi-box-arrow-right me-1"></i>Logout</button>
    </form>
  </div>
</nav>
@endif

<header class="pos-header">
  <div class="brand-wrap">
    @if(auth()->user()->isAdmin())
    <button id="btnAdminMenu" class="btn btn-outline-light btn-sm admin-menu-btn" aria-label="Admin menu"><i class="bi bi-list me-1"></i>Menu</button>
    @endif
    <div class="brand-text">
      <strong><i class="bi bi-cup-hot me-1"></i>3D CAFÉ</strong>
      <small>Point of Sale</small>
    </div>
  </div>
  <div class="status">
    <span class="net-indicator"><i class="bi bi-cash-stack me-1"></i><span id="cashOnHand">₱0.00</span></span>
    <span class="net-indicator"><span id="netDot" class="dot"></span><span id="netText">Checking…</span></span>
    <span id="pendingCount" class="badge text-bg-warning">0 pending</span>
    <button id="btnSync" class="btn btn-outline-light btn-sm"><i class="bi bi-arrow-repeat me-1"></i>Sync</button>
    <button id="btnHistory" class="btn btn-outline-light btn-sm"><i class="bi bi-clock-history me-1"></i>History</button>
    <button id="btnPrinter" class="btn btn-outline-light btn-sm"><i class="bi bi-printer me-1"></i>Printer</button>
    <form method="POST" action="{{ route('logout') }}" class="d-inline">
      @csrf
      <button type="submit" class="btn btn-outline-light btn-sm" title="Logout"><i class="bi bi-box-arrow-right me-1"></i>Logout</button>
    </form>
  </div>
</header>

<!-- Cashier dashboard -->
<section id="cashierDashboard" class="pos-dashboard">
  <div class="card shadow-sm border-0">
    <div class="card-body p-3">
      <div class="d-flex flex-wrap align-items-center gap-3">
        <div class="session-badge" id="sessionBadge">
          <span class="badge text-bg-secondary" id="sessionStatus">No active session</span>
          <small class="text-muted d-block" id="sessionTime">Open cashier to start</small>
        </div>
        <div class="dash-metric">
          <small class="text-muted d-block">Total Sales</small>
          <b id="dashTotalSales">₱0.00</b>
          <small class="text-muted d-block" id="dashSalesBreakdown">Cash ₱0.00 · GCash ₱0.00 · Other ₱0.00</small>
        </div>
        <div class="dash-metric">
          <small class="text-muted d-block">Transactions</small>
          <b id="dashTxCount">0</b>
        </div>
        <div class="dash-metric text-success">
          <small class="text-muted d-block">Cash in Register</small>
          <b id="dashCashExpected">₱0.00</b>
          <small class="text-muted d-block" id="dashCashBreakdown">Opening ₱0.00 + Sales ₱0.00 + Additions ₱0.00 − Expenses ₱0.00</small>
        </div>
        <div class="ms-auto d-flex flex-wrap gap-2 dash-actions">
          <button id="btnOpenSession" class="btn btn-primary btn-sm"><i class="bi bi-box-seam me-1"></i>Open Cashier</button>
          <button id="btnAddCash" class="btn btn-success btn-sm" disabled><i class="bi bi-plus-circle me-1"></i>Add Cash</button>
          <button id="btnWithdraw" class="btn btn-warning btn-sm text-white" disabled><i class="bi bi-dash-circle me-1"></i>Withdraw</button>
          <button id="btnRefund" class="btn btn-danger btn-sm" disabled><i class="bi bi-arrow-return-left me-1"></i>Refund</button>
          <button id="btnCloseSession" class="btn btn-secondary btn-sm" disabled><i class="bi bi-lock me-1"></i>Close Cashier</button>
        </div>
      </div>
    </div>
  </div>
</section>

<main class="container-fluid py-3">
  <div class="row g-3">
    <section class="col-lg-8">
      <div class="card h-100">
        <div class="card-body">
          <div class="toolbar mb-3">
            <div class="input-group mb-2">
              <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
              <input id="search" class="form-control" placeholder="Search menu…" autocomplete="off">
            </div>
            <div id="categories" class="chips d-flex flex-wrap gap-2"></div>
          </div>
          <div id="products" class="products row g-2"><p class="text-muted text-center w-100 py-4">Loading menu…</p></div>
        </div>
      </div>
    </section>

    <aside class="col-lg-4">
      <div class="card cart-card h-100">
        <div class="card-body d-flex flex-column h-100">
          <div class="cart-head d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 mb-0">Current order</h2>
            <button id="clearCart" class="btn btn-link btn-sm text-decoration-none p-0">Clear</button>
          </div>
          <div id="cartItems" class="cart-items flex-grow-1 mb-3"><p class="text-muted text-center py-4">No items yet</p></div>
          <label class="form-label mb-1">Order note</label>
          <input id="orderNote" class="form-control form-control-sm mb-3" type="text" placeholder="e.g. for here, less ice…" maxlength="200">
          <div class="totals border-top pt-3 mb-3">
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Subtotal</span><b id="subtotal">₱0.00</b></div>
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="text-muted">Discount (₱)</span>
              <input id="discount" class="form-control form-control-sm" type="number" min="0" step="0.01" value="0" style="width:120px">
            </div>
            <div class="d-flex justify-content-between grand fs-5 border-top pt-2 mt-2"><span>Total</span><strong id="total" class="text-primary">₱0.00</strong></div>
          </div>
          <label class="form-label mb-1">Payment method</label>
          <select id="payment" class="form-select form-select-sm mb-2">
            <option value="cash">Cash</option>
            <option value="gcash">GCash</option>
            <option value="other">Other</option>
          </select>
          <label class="form-label mb-1">Cash received</label>
          <input id="tendered" class="form-control form-control-sm mb-2" type="number" min="0" step="0.01" placeholder="0.00">
          <div class="change bg-light p-2 rounded d-flex justify-content-between mb-3"><span class="text-muted">Change</span><b id="change">₱0.00</b></div>
          <button id="charge" class="btn btn-primary btn-lg charge" disabled>CHARGE &amp; SAVE</button>
          <p id="printStatus" class="notice small text-muted mt-2 mb-1"></p>
          <p id="notice" role="status" class="notice small mb-0"></p>
        </div>
      </div>
    </aside>
  </div>
</main>

<!-- Customization modal -->
<div id="customModal" class="modal fade hidden" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h3 id="customTitle" class="modal-title h5">Customize</h3><button type="button" class="btn-close" id="customCancel" aria-label="Close"></button></div>
      <div class="modal-body">
        <div id="customSizes" class="opt-group mb-3"></div>
        <div id="customAddons" class="opt-group mb-3"></div>
        <div class="input-group mb-2"><span class="input-group-text" style="width:90px">Sugar</span><select id="customSugar" class="form-select"><option value="">Normal</option><option>Less Sugar</option><option>Half Sugar</option><option>No Sugar</option></select></div>
        <div class="input-group mb-2"><span class="input-group-text" style="width:90px">Ice</span><select id="customIce" class="form-select"><option value="">Normal</option><option>Less Ice</option><option>No Ice</option></select></div>
        <div class="input-group"><span class="input-group-text" style="width:90px">Special</span><input id="customNotes" class="form-control" type="text" placeholder="e.g. extra hot"></div>
      </div>
      <div class="modal-footer">
        <button id="customCancelBtn" class="btn btn-secondary">Cancel</button>
        <button id="customAdd" class="btn btn-primary">Add to cart</button>
      </div>
    </div>
  </div>
</div>

<!-- Printer modal -->
<div id="printerModal" class="modal fade hidden" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h3 class="modal-title h5"><i class="bi bi-printer me-1"></i>Bluetooth Printer</h3><button type="button" class="btn-close" id="printerClose" aria-label="Close"></button></div>
      <div class="modal-body">
        <p id="printerInfo" class="text-muted">No printer selected.</p>
        <p id="printerMsg" class="notice small mb-0"></p>
      </div>
      <div class="modal-footer">
        <button id="printerSelect" class="btn btn-primary">Select printer</button>
        <button id="printerTest" class="btn btn-outline-secondary">Test print</button>
      </div>
    </div>
  </div>
</div>

<!-- History modal -->
<div id="historyModal" class="modal fade hidden" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h3 class="modal-title h5"><i class="bi bi-clock-history me-1"></i>Today's orders</h3><button type="button" class="btn-close" id="historyClose" aria-label="Close"></button></div>
      <div class="modal-body">
        <div id="historyList" class="history-list"><p class="text-muted text-center">No orders yet.</p></div>
      </div>
    </div>
  </div>
</div>

<!-- Open Cashier modal -->
<div id="openSessionModal" class="modal fade hidden" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h3 class="modal-title h5"><i class="bi bi-box-seam me-1"></i>Open Cashier</h3><button type="button" class="btn-close" data-close="openSessionModal" aria-label="Close"></button></div>
      <div class="modal-body">
        <label class="form-label">Opening cash (can be ₱0.00)</label>
        <input id="openingCash" class="form-control form-control-lg" type="number" min="0" step="0.01" value="0">
        <p class="text-muted small mt-2 mb-0">You can start operating even with zero cash. The owner can add cash later.</p>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-close="openSessionModal">Cancel</button>
        <button id="confirmOpenSession" class="btn btn-primary">Open Cashier</button>
      </div>
    </div>
  </div>
</div>

<!-- Add Cash modal -->
<div id="addCashModal" class="modal fade hidden" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h3 class="modal-title h5"><i class="bi bi-plus-circle me-1"></i>Add Cash to Register</h3><button type="button" class="btn-close" data-close="addCashModal" aria-label="Close"></button></div>
      <div class="modal-body">
        <div class="mb-2"><label class="form-label">Amount added</label><input id="addCashAmount" class="form-control" type="number" min="0.01" step="0.01"></div>
        <div class="mb-2"><label class="form-label">Person who provided the cash</label><input id="addCashProvided" class="form-control" type="text" placeholder="e.g. Owner"></div>
        <div class="mb-2"><label class="form-label">Cash source / type</label>
          <select id="addCashCategory" class="form-select">
            <option value="owner">Owner-provided cash</option>
            <option value="float">Additional cash float</option>
            <option value="other">Other authorized cash addition</option>
          </select>
        </div>
        <div class="mb-2"><label class="form-label">Reason for adding cash *</label><input id="addCashReason" class="form-control" type="text" placeholder="Required"></div>
        <div class="mb-2"><label class="form-label">Date &amp; time</label><input id="addCashWhen" class="form-control" type="datetime-local" disabled></div>
        <div><label class="form-label">Optional remarks</label><textarea id="addCashRemarks" class="form-control" rows="2"></textarea></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-close="addCashModal">Cancel</button>
        <button id="confirmAddCash" class="btn btn-success">Confirm Addition</button>
      </div>
    </div>
  </div>
</div>

<!-- Withdraw modal -->
<div id="withdrawModal" class="modal fade hidden" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h3 class="modal-title h5"><i class="bi bi-dash-circle me-1"></i>Cash Withdrawal</h3><button type="button" class="btn-close" data-close="withdrawModal" aria-label="Close"></button></div>
      <div class="modal-body">
        <div class="mb-2"><label class="form-label">Amount</label><input id="wdAmount" class="form-control" type="number" min="0.01" step="0.01"></div>
        <div class="mb-2"><label class="form-label">Person who received the cash</label><input id="wdProvided" class="form-control" type="text" placeholder="e.g. Owner"></div>
        <div class="mb-2"><label class="form-label">Reason *</label><input id="wdReason" class="form-control" type="text" placeholder="Required"></div>
        <div><label class="form-label">Optional remarks</label><textarea id="wdRemarks" class="form-control" rows="2"></textarea></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-close="withdrawModal">Cancel</button>
        <button id="confirmWithdraw" class="btn btn-warning text-white">Confirm Withdrawal</button>
      </div>
    </div>
  </div>
</div>

<!-- Refund modal -->
<div id="refundModal" class="modal fade hidden" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h3 class="modal-title h5"><i class="bi bi-arrow-return-left me-1"></i>Cash Refund</h3><button type="button" class="btn-close" data-close="refundModal" aria-label="Close"></button></div>
      <div class="modal-body">
        <div class="mb-2"><label class="form-label">Amount</label><input id="refundAmount" class="form-control" type="number" min="0.01" step="0.01"></div>
        <div class="mb-2"><label class="form-label">Reason *</label><input id="refundReason" class="form-control" type="text" placeholder="Required"></div>
        <div><label class="form-label">Reference (optional)</label><input id="refundRef" class="form-control" type="text" placeholder="Order # or note"></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-close="refundModal">Cancel</button>
        <button id="confirmRefund" class="btn btn-danger">Confirm Refund</button>
      </div>
    </div>
  </div>
</div>

<!-- Close Cashier modal -->
<div id="closeSessionModal" class="modal fade hidden" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h3 class="modal-title h5"><i class="bi bi-lock me-1"></i>Close Cashier</h3><button type="button" class="btn-close" data-close="closeSessionModal" aria-label="Close"></button></div>
      <div class="modal-body">
        <div class="alert alert-info mb-3">
          Expected cash in register: <b id="closeExpected">₱0.00</b>
        </div>
        <label class="form-label">Actual cash counted in register</label>
        <input id="closeActual" class="form-control form-control-lg" type="number" min="0" step="0.01" value="0">
        <div id="closeDiff" class="mt-2"></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-close="closeSessionModal">Cancel</button>
        <button id="confirmCloseSession" class="btn btn-primary">Close Cashier</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="/js/printer.js" defer></script>
<script src="/js/pos.js" defer></script>
<script>
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => { navigator.serviceWorker.register('/service-worker.js').catch(() => {}); });
}
(function(){
  const sb = document.getElementById('adminSidebar');
  const bd = document.getElementById('adminSidebarBackdrop');
  const btn = document.getElementById('btnAdminMenu');
  if (!sb || !bd || !btn) return;
  const open = () => { sb.classList.remove('hidden'); bd.classList.remove('hidden'); };
  const close = () => { sb.classList.add('hidden'); bd.classList.add('hidden'); };
  btn.addEventListener('click', open);
  document.getElementById('adminSidebarClose').addEventListener('click', close);
  bd.addEventListener('click', close);
})();
</script>
</body>
</html>
