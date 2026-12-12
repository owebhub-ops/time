<div class="calc-card-body">
    <form id="calc-loan" class="calc-form" autocomplete="off" novalidate
          toolname="calculate_loan"
          tooldescription="Calculate monthly loan payment (EMI) and total interest.">

        <!-- Loan amount -->
        <div class="form-row">
            <label class="form-label" for="loan-p">Loan amount</label>
            <div class="input-group">
                <span class="input-prefix" aria-hidden="true">$</span>
                <input
                    type="number"
                    min="0"
                    step="any"
                    id="loan-p"
                    name="principal"
                    class="form-input input-with-prefix"
                    value="100000"
                    inputmode="decimal"
                    aria-describedby="loan-p-hint"
                    toolparam="principal" toolparamtype="number" toolparamdescription="Loan amount (principal)"
                >
            </div>
            <span class="form-hint" id="loan-p-hint">Total amount borrowed before interest</span>
        </div>

        <!-- Interest rate -->
        <div class="form-row">
            <label class="form-label" for="loan-r">Annual interest rate</label>
            <div class="input-group">
                <input
                    type="number"
                    min="0"
                    step="0.01"
                    id="loan-r"
                    name="annualRate"
                    class="form-input input-with-suffix"
                    value="8"
                    inputmode="decimal"
                    toolparam="annualRate" toolparamtype="number" toolparamdescription="Annual interest rate (percentage, e.g., 8.5 for 8.5%)"
                >
                <span class="input-suffix" aria-hidden="true">% p.a.</span>
            </div>
        </div>

        <!-- Term with quick presets -->
        <div class="form-row">
            <label class="form-label" for="loan-n">Loan term</label>

            <div class="calc-presets" role="group" aria-label="Common loan terms">
                <button type="button" class="chip" data-term="12">1 yr</button>
                <button type="button" class="chip" data-term="36">3 yr</button>
                <button type="button" class="chip is-active" data-term="60">5 yr</button>
                <button type="button" class="chip" data-term="120">10 yr</button>
                <button type="button" class="chip" data-term="240">20 yr</button>
            </div>

            <div class="input-group">
                <input
                    type="number"
                    min="1"
                    step="1"
                    id="loan-n"
                    name="months"
                    class="form-input input-with-suffix"
                    value="60"
                    inputmode="numeric"
                >
                <span class="input-suffix" aria-hidden="true">months</span>
            </div>
            <span class="form-hint">Equates to <strong id="loan-years">5.0</strong> years</span>
        </div>

        <!-- Reset -->
        <button type="button" class="btn btn-ghost btn-sm calc-reset" id="loan-reset">
            ↺ Reset to defaults
        </button>
    </form>

    <!-- Result panel -->
    <div class="calc-result calc-result--rich" id="result-loan" aria-live="polite" aria-atomic="true">
        <div class="result-primary">
            <span class="result-label">Monthly payment</span>
            <span class="result-value" id="loan-emi">—</span>
        </div>

        <div class="result-breakdown" aria-hidden="true">
            <div class="breakdown-bar">
                <span class="bar-principal" id="loan-bar-p" style="width:0%"></span>
                <span class="bar-interest"  id="loan-bar-i" style="width:0%"></span>
            </div>
            <div class="breakdown-legend">
                <span class="legend-item legend-principal">
                    <span class="legend-dot"></span>
                    Principal <strong id="loan-total-p">—</strong>
                </span>
                <span class="legend-item legend-interest">
                    <span class="legend-dot"></span>
                    Interest <strong id="loan-total-i">—</strong>
                </span>
            </div>
        </div>

        <div class="result-meta">
            <div class="meta-row">
                <span>Total payable</span>
                <strong id="loan-total">—</strong>
            </div>
            <div class="meta-row">
                <span>Number of payments</span>
                <strong id="loan-payments">—</strong>
            </div>
        </div>
    </div>
</div>