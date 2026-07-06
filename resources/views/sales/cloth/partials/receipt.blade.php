<div id="cloth-pos-receipt" class="d-none">
    <div style="font-family: monospace; font-size: 12px; padding: 8px;">
        <div style="text-align: center; margin-bottom: 8px;">
            <strong id="receipt-business-name">{{ business_configuration()?->business_name ?? config('erp.brand') }}</strong><br>
            <span id="receipt-date"></span>
        </div>
        <div id="receipt-customer" style="margin-bottom: 8px;"></div>
        <hr>
        <div id="receipt-lines"></div>
        <hr>
        <div id="receipt-totals"></div>
        <div style="text-align: center; margin-top: 12px; font-size: 10px;">Thank you for shopping with us</div>
    </div>
</div>
