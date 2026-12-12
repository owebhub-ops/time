<div class="calc-card-body">
    <form id="calc-unit" class="calc-form" autocomplete="off">
        <div class="form-row">
            <label class="form-label" for="unit-cat">Category</label>
            <select id="unit-cat" name="category" class="form-input">
                <option value="length">Length</option>
                <option value="weight">Weight</option>
                <option value="temperature">Temperature</option>
            </select>
        </div>
        <div class="form-row"><label class="form-label" for="unit-v">Value</label>
            <input type="number" step="any" id="unit-v" name="value" class="form-input" value="1"></div>
        <div class="form-row">
            <label class="form-label" for="unit-from">From</label>
            <select id="unit-from" name="from" class="form-input">
                <option value="m">m</option><option value="km">km</option><option value="cm">cm</option>
                <option value="mm">mm</option><option value="mi">mi</option><option value="ft">ft</option><option value="in">in</option>
                <option value="kg">kg</option><option value="g">g</option><option value="lb">lb</option>
                <option value="oz">oz</option><option value="C">°C</option><option value="F">°F</option><option value="K">K</option>
            </select>
        </div>
        <div class="form-row">
            <label class="form-label" for="unit-to">To</label>
            <select id="unit-to" name="to" class="form-input">
                <option value="m">m</option><option value="km">km</option><option value="cm">cm</option>
                <option value="mm">mm</option><option value="mi">mi</option><option value="ft">ft</option><option value="in">in</option>
                <option value="kg">kg</option><option value="g">g</option><option value="lb">lb</option>
                <option value="oz">oz</option><option value="C">°C</option><option value="F">°F</option><option value="K">K</option>
            </select>
        </div>
    </form>
    <div class="calc-result" id="result-unit" aria-live="polite"></div>
</div>