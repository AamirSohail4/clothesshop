<div class="offcanvas offcanvas-end" tabindex="-1" id="cloth-pos-hold-drawer" aria-labelledby="cloth-pos-hold-drawer-label">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="cloth-pos-hold-drawer-label">Held Orders</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-0">
        <div class="p-3 border-bottom">
            <label class="form-label small mb-1">Hold current cart as</label>
            <div class="input-group input-group-sm">
                <input type="text" id="cloth-pos-hold-label" class="form-control" placeholder="e.g. Counter 2, Ahmed">
                <button type="button" class="btn btn-warning" id="cloth-pos-hold-save-btn">
                    <i class="bi bi-pause-circle"></i> Hold
                </button>
            </div>
        </div>
        <div id="cloth-pos-held-list" class="list-group list-group-flush"></div>
        <div class="text-center text-muted py-5 d-none" id="cloth-pos-held-empty">
            <i class="bi bi-inbox display-6 d-block mb-2 opacity-50"></i>
            No held orders
        </div>
    </div>
</div>
