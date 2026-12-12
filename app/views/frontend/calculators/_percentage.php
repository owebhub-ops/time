<div class="calc-card-body">
    <form id="calc-percentage" class="calc-form" autocomplete="off"
          toolname="calculate_percentage"
          tooldescription="Calculate percentages, increases, decreases, and differences.">
        <div class="form-row">
            <label class="form-label" for="pct-mode">Mode</label>
            <select id="pct-mode" name="mode" class="form-input"
                    toolparam="type" toolparamtype="string" toolparamdescription="Type of percentage calculation">
                <option value="percent_of">A % of B</option>
                <option value="is">A is what % of B</option>
                <option value="increase">Increase B by A %</option>
                <option value="decrease">Decrease B by A %</option>
                <option value="difference">% difference between A and B</option>
            </select>
        </div>
        <div class="form-row"><label class="form-label" for="pct-a">A</label>
            <input type="number" step="any" id="pct-a" name="a" class="form-input" value="0"
                   toolparam="value" toolparamtype="number" toolparamdescription="Base value"></div>
        <div class="form-row"><label class="form-label" for="pct-b">B</label>
            <input type="number" step="any" id="pct-b" name="b" class="form-input" value="0"
                   toolparam="percent" toolparamtype="number" toolparamdescription="Percentage value (or second value for difference)"></div>
    </form>
    <div class="calc-result" id="result-percentage" aria-live="polite"></div>
</div>