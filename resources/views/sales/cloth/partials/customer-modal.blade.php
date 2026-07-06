<div class="modal fade" id="cloth-pos-customer-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Add Customer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="cloth-pos-add-customer-form">
                <div class="modal-body">
                    <div class="alert alert-danger d-none" id="cloth-pos-add-customer-error"></div>
                    <div class="mb-3">
                        <label class="form-label" for="cloth-pos-new-customer-name">Name <span class="text-danger">*</span></label>
                        <input type="text" id="cloth-pos-new-customer-name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="cloth-pos-new-customer-phone">Phone</label>
                        <input type="text" id="cloth-pos-new-customer-phone" class="form-control" placeholder="03xx-xxxxxxx">
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="cloth-pos-new-customer-address">Address</label>
                        <textarea id="cloth-pos-new-customer-address" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="cloth-pos-add-customer-submit">Save Customer</button>
                </div>
            </form>
        </div>
    </div>
</div>
