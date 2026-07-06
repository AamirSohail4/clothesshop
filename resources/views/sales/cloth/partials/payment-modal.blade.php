<div class="modal fade" id="cloth-pos-payment-modal" tabindex="-1" aria-labelledby="cloth-pos-payment-modal-label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content cloth-pos-modal">
            <div class="modal-header border-0 pb-0">
                <div>
                    <h5 class="modal-title fw-bold" id="cloth-pos-payment-modal-label">Complete Payment</h5>
                    <div class="small text-muted" id="cloth-pos-pay-customer-label">Walk-in customer</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-3">
                <div class="cloth-pos-pay-total text-center mb-4">
                    <div class="small text-uppercase text-muted mb-1" style="letter-spacing: 0.06em;">Amount Due</div>
                    <div class="cloth-pos-pay-total__amount" id="cloth-pos-pay-due">Rs 0</div>
                    <div class="small text-success d-none" id="cloth-pos-pay-advance-note"></div>
                </div>

                <div class="cloth-pos-pay-methods mb-3" id="cloth-pos-pay-methods">
                    <button type="button" class="cloth-pos-pay-method active" data-mode="cash">
                        <i class="bi bi-cash-stack"></i><span>Cash</span>
                    </button>
                    <button type="button" class="cloth-pos-pay-method" data-mode="bank" data-ref-label="Card auth / last 4 digits">
                        <i class="bi bi-credit-card"></i><span>Card</span>
                    </button>
                    <button type="button" class="cloth-pos-pay-method" data-mode="bank" data-ref-label="Bank transfer reference">
                        <i class="bi bi-bank"></i><span>Bank</span>
                    </button>
                    <button type="button" class="cloth-pos-pay-method d-none" data-mode="credit" id="cloth-pos-pay-credit-btn">
                        <i class="bi bi-journal-text"></i><span>Credit</span>
                    </button>
                </div>

                <div id="cloth-pos-pay-cash-panel">
                    <label class="form-label fw-semibold" for="cloth-pos-tender-input">Amount received</label>
                    <div class="input-group input-group-lg mb-2">
                        <span class="input-group-text">Rs</span>
                        <input type="number" id="cloth-pos-tender-input" class="form-control" min="0" step="1" inputmode="decimal">
                    </div>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <button type="button" class="btn btn-sm btn-outline-secondary cloth-pos-quick-tender" data-amount="exact">Exact</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary cloth-pos-quick-tender" data-amount="500">+500</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary cloth-pos-quick-tender" data-amount="1000">+1,000</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary cloth-pos-quick-tender" data-amount="2000">+2,000</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary cloth-pos-quick-tender" data-amount="5000">+5,000</button>
                    </div>
                </div>

                <div id="cloth-pos-pay-ref-panel" class="d-none">
                    <label class="form-label fw-semibold" for="cloth-pos-pay-ref-input" id="cloth-pos-pay-ref-label">Payment reference</label>
                    <input type="text" id="cloth-pos-pay-ref-input" class="form-control" placeholder="Transaction reference">
                </div>

                <div id="cloth-pos-pay-credit-panel" class="d-none">
                    <div class="alert alert-warning mb-0 py-2 small">
                        Full amount will be posted to the customer account. No payment collected now.
                    </div>
                </div>

                <div class="cloth-pos-pay-summary mt-4">
                    <div class="cloth-pos-pay-summary__row">
                        <span>Subtotal</span>
                        <span id="cloth-pos-pay-subtotal">Rs 0</span>
                    </div>
                    <div class="cloth-pos-pay-summary__row">
                        <span>Discount</span>
                        <span id="cloth-pos-pay-discount">Rs 0</span>
                    </div>
                    <div class="cloth-pos-pay-summary__row">
                        <span>Tax</span>
                        <span id="cloth-pos-pay-tax">Rs 0</span>
                    </div>
                    <div class="cloth-pos-pay-summary__row cloth-pos-pay-summary__row--highlight d-none" id="cloth-pos-change-row">
                        <span>Change</span>
                        <strong id="cloth-pos-change-due" class="text-success">Rs 0</strong>
                    </div>
                    <div class="cloth-pos-pay-summary__row cloth-pos-pay-summary__row--highlight d-none" id="cloth-pos-balance-row">
                        <span>Balance due</span>
                        <strong id="cloth-pos-balance-due" class="text-danger">Rs 0</strong>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0 flex-column align-items-stretch gap-2">
                <button type="button" class="btn btn-success btn-lg w-100" id="cloth-pos-complete-sale-btn">
                    <span class="complete-label"><i class="bi bi-check2-circle me-1"></i>Complete Sale</span>
                    <span class="complete-loading d-none">
                        <span class="spinner-border spinner-border-sm me-1"></span>Processing…
                    </span>
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary flex-fill" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-outline-dark flex-fill" id="cloth-pos-complete-print-btn">
                        <i class="bi bi-printer me-1"></i>Print &amp; Complete
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="cloth-pos-processing d-none" id="cloth-pos-processing">
    <div class="cloth-pos-processing__card">
        <div class="spinner-border text-light mb-3" role="status"></div>
        <div class="fw-semibold text-white">Processing payment…</div>
        <div class="small text-white-50">Please wait while the sale is saved.</div>
    </div>
</div>
