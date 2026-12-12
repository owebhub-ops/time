<div class="calc-card-body">
    <form id="calc-gpa" class="calc-form" autocomplete="off" onsubmit="return false;">
        <table class="gpa-table" aria-label="Courses">
            <thead>
                <tr><th>Grade</th><th>Credits</th><th></th></tr>
            </thead>
            <tbody id="gpa-rows"></tbody>
        </table>
        <button type="button" id="gpa-add" class="btn btn-sm gpa-add-btn">+ Add course</button>
    </form>
    <div class="calc-result" id="result-gpa" aria-live="polite"></div>
</div>