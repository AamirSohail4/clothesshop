<div id="bakery-pos-receipt" class="d-none">
    <div style="font-family: monospace; font-size: 12px; padding: 8px;">
        <div style="text-align: center; margin-bottom: 8px;">
            <strong>{{ business_configuration()?->business_name ?? config('erp.brand') }}</strong><br>
            <span id="bakery-receipt-date"></span>
        </div>
        <div id="bakery-receipt-lines"></div>
        <hr>
        <div id="bakery-receipt-totals"></div>
        <div style="text-align: center; margin-top: 12px; font-size: 10px;">Thank you — enjoy!</div>
    </div>
</div>
