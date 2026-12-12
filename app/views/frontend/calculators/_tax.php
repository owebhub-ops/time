<div class="calc-card-body">
    <form id="calc-tax" class="calc-form" autocomplete="off">
        <div class="form-row">
            <label class="form-label" for="tax-mode">Mode</label>
            <select id="tax-mode" name="mode" class="form-input">
                <option value="add">Add tax (price + tax)</option>
                <option value="remove">Remove tax (price includes tax)</option>
            </select>
        </div>
        <div class="form-row"><label class="form-label" for="tax-a">Amount</label>
            <input type="number" step="any" id="tax-a" name="amount" class="form-input" value="1000"></div>
        <div class="form-row"><label class="form-label" for="tax-r">Tax rate (%)</label>
            <input type="number" step="any" id="tax-r" name="rate" class="form-input" value="18"></div>
    </form>
    <div class="calc-result" id="result-tax" aria-live="polite"></div>
</div>