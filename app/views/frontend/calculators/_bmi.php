<div class="calc-card-body">
    <form id="calc-bmi" class="calc-form" autocomplete="off"
          toolname="calculate_bmi"
          tooldescription="Calculate Body Mass Index (BMI) from height and weight.">
        <div class="form-row">
            <label class="form-label" for="bmi-unit">Unit system</label>
            <select id="bmi-unit" name="unit" class="form-input">
                <option value="metric">Metric (cm, kg)</option>
                <option value="imperial">Imperial (in, lb)</option>
            </select>
        </div>
        <div class="form-row"><label class="form-label" for="bmi-h">Height</label>
            <input type="number" step="any" id="bmi-h" name="height" class="form-input" value="170"
                   toolparam="height" toolparamtype="number" toolparamdescription="Height in centimeters"></div>
        <div class="form-row"><label class="form-label" for="bmi-w">Weight</label>
            <input type="number" step="any" id="bmi-w" name="weight" class="form-input" value="65"
                   toolparam="weight" toolparamtype="number" toolparamdescription="Weight in kilograms"></div>
    </form>
    <div class="calc-result" id="result-bmi" aria-live="polite"></div>
</div>