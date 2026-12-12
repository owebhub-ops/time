<div class="calc-card-body">
    <form id="calc-tip" class="calc-form" autocomplete="off">
        <div class="form-row"><label class="form-label" for="tip-b">Bill amount</label>
            <input type="number" step="any" id="tip-b" name="bill" class="form-input" value="100"></div>
        <div class="form-row"><label class="form-label" for="tip-p">Tip (%)</label>
            <input type="number" step="any" id="tip-p" name="tip" class="form-input" value="10"></div>
        <div class="form-row"><label class="form-label" for="tip-pp">Number of people</label>
            <input type="number" min="1" step="1" id="tip-pp" name="people" class="form-input" value="2"></div>
    </form>
    <div class="calc-result" id="result-tip" aria-live="polite"></div>
</div>