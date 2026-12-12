<div class="calc-card-body">
    <form id="calc-currency" class="calc-form" autocomplete="off">
        <div class="form-row"><label class="form-label" for="cur-a">Amount</label>
            <input type="number" step="any" id="cur-a" name="amount" class="form-input" value="100"></div>
        <div class="form-row">
            <label class="form-label" for="cur-f">From</label>
            <select id="cur-f" name="from" class="form-input">
                <option>USD</option><option>EUR</option><option>GBP</option><option>INR</option>
                <option>JPY</option><option>AUD</option><option>CAD</option>
            </select>
        </div>
        <div class="form-row">
            <label class="form-label" for="cur-t">To</label>
            <select id="cur-t" name="to" class="form-input">
                <option>USD</option><option>EUR</option><option>GBP</option><option>INR</option>
                <option>JPY</option><option>AUD</option><option>CAD</option>
            </select>
        </div>
    </form>
    <div class="calc-result" id="result-currency" aria-live="polite"></div>
</div>