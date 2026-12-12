(function () {
    'use strict';

    /* ============================================================
       Shared helpers
       ============================================================ */
    const $ = (sel, ctx = document) => ctx.querySelector(sel);
    const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

    const num = (v, fallback = 0) => {
        const n = parseFloat(String(v).replace(/,/g, ''));
        return Number.isFinite(n) ? n : fallback;
    };

    const fmt = (n, digits = 2) => {
        if (!Number.isFinite(n)) return '—';
        return n.toLocaleString('en-US', {
            minimumFractionDigits: digits,
            maximumFractionDigits: digits,
        });
    };

    const setResult = (target, html) => {
        const el = typeof target === 'string' ? $(target) : target;
        if (el) el.innerHTML = html;
    };

    const bind = (formSel, handler) => {
        const form = $(formSel);
        if (!form) return;
        const run = () => handler(form);
        form.addEventListener('input', run);
        form.addEventListener('change', run);
        form.addEventListener('submit', (e) => { e.preventDefault(); run(); });
        run();
    };

    /* ============================================================
       Keypad engine — powers basic + scientific calculators
       ============================================================ */
    const Keypad = (function () {

        /** Format a numeric result for display. */
        function formatNum(n) {
            if (!Number.isFinite(n)) return 'Error';
            if (Math.abs(n) >= 1e12 || (Math.abs(n) < 1e-9 && n !== 0)) {
                return n.toExponential(6);
            }
            // Trim trailing zeros after rounding
            return Number(n.toFixed(10)).toString();
        }

        /**
         * Safely evaluate a calculator expression.
         * Only digits, operators, parentheses, and the whitelisted
         * functions/constants can appear — everything else is stripped
         * before evaluation.
         */
        function evaluate(raw, angleMode = 'deg') {
            if (!raw || raw === '0') return 0;

            // Normalize display symbols → tokens
            let s = String(raw)
                .replace(/×/g, '*')
                .replace(/÷/g, '/')
                .replace(/−/g, '-')
                .replace(/π/g, 'PI')
                .replace(/%/g, '/100')
                .replace(/(?<![A-Za-z0-9_])e(?![A-Za-z0-9_])/g, 'E');

            // Strip anything that isn't a known-safe character
            // (defence-in-depth: prevents function injection)
            s = s.replace(/[^0-9+\-*/()._\sA-Za-z]/g, '');

            // Translate function names to internal helpers
            s = s
                .replace(/\bsin\s*\(/g, '__sin(')
                .replace(/\bcos\s*\(/g, '__cos(')
                .replace(/\btan\s*\(/g, '__tan(')
                .replace(/\blog\s*\(/g, '__log(')
                .replace(/\bln\s*\(/g, '__ln(')
                .replace(/\bsqrt\s*\(/g, '__sqrt(');

            // Implicit multiplication: 2(3+4), (1+2)(3+4), 2PI
            s = s
                .replace(/(\d)(\()/g, '$1*(')
                .replace(/(\))(\d)/g, ')*$1'.replace('$1', ''))
                .replace(/\)(\d)/g, ')*$1')
                .replace(/(\))(\()/g, ')*(')
                .replace(/(PI|E)(\d|\()/g, '$1*$2');

            // Constants
            s = s
                .replace(/\bPI\b/g, '(' + Math.PI + ')')
                .replace(/\bE\b/g, '(' + Math.E + ')');

            // Helper functions for trig (respect angle mode)
            const angleExpr = angleMode === 'rad' ? 'x' : 'x*Math.PI/180';
            const helper = `
                const __sin  = (x) => Math.sin(${angleExpr});
                const __cos  = (x) => Math.cos(${angleExpr});
                const __tan  = (x) => Math.tan(${angleExpr});
                const __log  = (x) => Math.log10(x);
                const __ln   = (x) => Math.log(x);
                const __sqrt = (x) => Math.sqrt(x);
            `;

            try {
                // eslint-disable-next-line no-new-func
                const fn = new Function(helper + 'return (' + (s || '0') + ');');
                const result = fn();
                return Number.isFinite(result) ? result : NaN;
            } catch {
                return NaN;
            }
        }

        /**
         * Attach keypad behaviour.
         * @param {string}      rootId     id of the grid container
         * @param {HTMLElement} displayEl  display wrapper (.calc-display)
         */
        function bindKeypad(rootId, displayEl) {
            const root = document.getElementById(rootId);
            if (!root || !displayEl) return;

            const exprEl = displayEl.querySelector('.calc-display-expr');
            const mainEl = displayEl.querySelector('.calc-display-main');
            if (!exprEl || !mainEl) return;

            let expr = '';

            const render = () => {
                exprEl.textContent = expr || '\u00a0'; // nbsp keeps height
                const angle = displayEl.dataset.angle || 'deg';
                const preview = expr ? evaluate(expr, angle) : 0;
                mainEl.textContent = Number.isFinite(preview)
                    ? formatNum(preview)
                    : (expr ? '…' : '0');
            };

            const press = (key) => {
                switch (key) {
                    case 'AC':
                        expr = '';
                        break;

                    case 'DEL':
                        expr = expr.slice(0, -1);
                        break;

                    case '=': {
                        const angle = displayEl.dataset.angle || 'deg';
                        const r = evaluate(expr, angle);
                        if (Number.isFinite(r)) {
                            expr = formatNum(r);
                        }
                        break;
                    }

                    case 'sin': case 'cos': case 'tan':
                    case 'log': case 'ln': case 'sqrt':
                        expr += key + '(';
                        break;

                    case 'pow2':
                        expr = expr ? `(${expr})**2` : '';
                        break;

                    case 'inv':
                        expr = expr ? `1/(${expr})` : '';
                        break;

                    case 'pi':
                        expr += 'π';
                        break;

                    case 'e':
                        expr += 'e';
                        break;

                    default:
                        expr += key;
                }
                render();
            };

            root.addEventListener('click', (e) => {
                const btn = e.target.closest('[data-key]');
                if (btn) press(btn.dataset.key);
            });

            // Keyboard shortcuts (only while this keypad is the only one on the page)
            document.addEventListener('keydown', (e) => {
                // Skip if user is typing in a form field elsewhere
                if (e.target.matches('input, textarea, select')) return;
                // Skip if another keypad caught the key first
                if (root.dataset.kbBound === '1') return;

                const map = {
                    'Enter': '=',
                    '=': '=',
                    'Backspace': 'DEL',
                    'Escape': 'AC',
                    'Delete': 'AC',
                    '+': '+', '-': '-', '*': '*', '/': '/',
                    '.': '.', '%': '%', '(': '(', ')': ')',
                };

                if (/^\d$/.test(e.key)) { press(e.key); e.preventDefault(); }
                else if (map[e.key]) { press(map[e.key]); e.preventDefault(); }
                else if (e.key.toLowerCase() === 'p') { press('pi'); e.preventDefault(); }
            });

            render();
        }

        return { bindKeypad, evaluate };
    })();

    // Attach keypads (only run if the elements exist on this page)
    Keypad.bindKeypad('calc-basic', document.getElementById('basic-display'));
    Keypad.bindKeypad('calc-scientific', document.getElementById('sci-display'));

    /* ============================================================
       Form-based calculators (unchanged — 10 calculators)
       ============================================================ */

    /* ---------- 3. Percentage ---------- */
    bind('#calc-percentage', (form) => {
        const mode = $('[name="mode"]', form).value;
        const a = num($('[name="a"]', form).value);
        const b = num($('[name="b"]', form).value);
        let out = '';
        if (mode === 'of') out = `${fmt(a)}% of ${fmt(b)} = <strong>${fmt(a / 100 * b)}</strong>`;
        if (mode === 'is') out = b === 0 ? 'Cannot divide by zero' : `<strong>${fmt(a / b * 100)}%</strong>`;
        if (mode === 'inc') out = `<strong>${fmt(b * (1 + a / 100))}</strong> (${fmt(a)}% increase)`;
        if (mode === 'dec') out = `<strong>${fmt(b * (1 - a / 100))}</strong> (${fmt(a)}% decrease)`;
        if (mode === 'diff') {
            const base = (a + b) / 2;
            out = base === 0 ? '—' : `<strong>${fmt(Math.abs(a - b) / base * 100)}%</strong> difference`;
        }
        setResult('#result-percentage', out);
    });

    /* ---------- 4. Loan / EMI ---------- */
    /* ---------- 4. Loan / EMI (enhanced) ---------- */
    bind('#calc-loan', (form) => {
        const P = num($('[name="principal"]', form).value);
        const annual = num($('[name="rate"]', form).value);
        const n = Math.max(1, Math.floor(num($('[name="months"]', form).value, 1)));

        // Update the "X years" hint regardless of validity
        const yearsEl = $('#loan-years');
        if (yearsEl) yearsEl.textContent = (n / 12).toFixed(1);

        // Sync active preset chip
        const chips = $$('.chip[data-term]', form.closest('.calc-card-body'));
        chips.forEach((c) => {
            c.classList.toggle('is-active', Number(c.dataset.term) === n);
        });

        // Validate
        const resultEl = $('#result-loan');
        if (!resultEl) return;

        if (P <= 0 || annual < 0 || n <= 0) {
            resultEl.classList.add('is-empty');
            setResult('#loan-emi', '—');
            setResult('#loan-total', '—');
            setResult('#loan-total-p', '—');
            setResult('#loan-total-i', '—');
            setResult('#loan-payments', '—');
            $('#loan-bar-p').style.width = '0%';
            $('#loan-bar-i').style.width = '0%';
            return;
        }
        resultEl.classList.remove('is-empty');

        const r = annual / 12 / 100;
        const emi = r === 0
            ? P / n
            : (P * r * Math.pow(1 + r, n)) / (Math.pow(1 + r, n) - 1);
        const total = emi * n;
        const interest = total - P;

        const pctP = (P / total) * 100;
        const pctI = (interest / total) * 100;

        setResult('#loan-emi', fmt(emi));
        setResult('#loan-total', fmt(total));
        setResult('#loan-total-p', fmt(P));
        setResult('#loan-total-i', fmt(interest));
        setResult('#loan-payments', n.toLocaleString());

        $('#loan-bar-p').style.width = pctP.toFixed(2) + '%';
        $('#loan-bar-i').style.width = pctI.toFixed(2) + '%';
    });

    /* ---------- Loan: preset chips + reset ---------- */
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('calc-loan');
        if (!form) return;

        form.closest('.calc-card-body')
            ?.querySelectorAll('.chip[data-term]')
            .forEach((chip) => {
                chip.addEventListener('click', () => {
                    const months = form.querySelector('[name="months"]');
                    if (!months) return;
                    months.value = chip.dataset.term;
                    months.dispatchEvent(new Event('input', { bubbles: true }));
                });
            });

        document.getElementById('loan-reset')?.addEventListener('click', () => {
            form.querySelector('[name="principal"]').value = 100000;
            form.querySelector('[name="rate"]').value = 8;
            form.querySelector('[name="months"]').value = 60;
            form.querySelector('[name="principal"]').dispatchEvent(new Event('input', { bubbles: true }));
        });
    });

    /* ---------- 5. BMI ---------- */
    bind('#calc-bmi', (form) => {
        const unit = $('[name="unit"]', form).value;
        const h = num($('[name="height"]', form).value);
        const w = num($('[name="weight"]', form).value);
        if (h <= 0 || w <= 0) { setResult('#result-bmi', 'Enter height and weight.'); return; }
        const bmi = unit === 'metric' ? w / Math.pow(h / 100, 2) : (w / Math.pow(h, 2)) * 703;
        let cat = 'Normal';
        if (bmi < 18.5) cat = 'Underweight';
        else if (bmi < 25) cat = 'Normal';
        else if (bmi < 30) cat = 'Overweight';
        else cat = 'Obese';
        setResult('#result-bmi', `BMI: <strong>${fmt(bmi, 1)}</strong><br>Category: <strong>${cat}</strong>`);
    });

    /* ---------- 6. Age ---------- */
    bind('#calc-age', (form) => {
        const dob = $('[name="dob"]', form).value;
        if (!dob) { setResult('#result-age', 'Enter your birth date.'); return; }
        const b = new Date(dob);
        const t = new Date();
        if (b > t) { setResult('#result-age', 'Birth date is in the future.'); return; }
        let y = t.getFullYear() - b.getFullYear();
        let m = t.getMonth() - b.getMonth();
        let d = t.getDate() - b.getDate();
        if (d < 0) { m--; d += new Date(t.getFullYear(), t.getMonth(), 0).getDate(); }
        if (m < 0) { y--; m += 12; }
        const days = Math.floor((t - b) / 86400000);
        setResult('#result-age', `<strong>${y}y ${m}m ${d}d</strong><br>Total: <strong>${days.toLocaleString()}</strong> days`);
    });

    /* ---------- 7. Unit Converter ---------- */
    const UNIT_FACTORS = {
        length: { m: 1, km: 1000, cm: 0.01, mm: 0.001, mi: 1609.344, ft: 0.3048, in: 0.0254 },
        weight: { kg: 1, g: 0.001, mg: 0.000001, lb: 0.45359237, oz: 0.0283495231 },
        temperature: { C: 'C', F: 'F', K: 'K' },
    };
    bind('#calc-unit', (form) => {
        const cat = $('[name="category"]', form).value;
        const val = num($('[name="value"]', form).value);
        const from = $('[name="from"]', form).value;
        const to = $('[name="to"]', form).value;
        let out;
        if (cat === 'temperature') {
            let c = val;
            if (from === 'F') c = (val - 32) * 5 / 9;
            if (from === 'K') c = val - 273.15;
            if (to === 'C') out = c;
            else if (to === 'F') out = c * 9 / 5 + 32;
            else out = c + 273.15;
        } else {
            const f = UNIT_FACTORS[cat];
            out = (val * f[from]) / f[to];
        }
        setResult('#result-unit', `<strong>${fmt(out, 4)}</strong> ${to}`);
    });

    /* ---------- 8. Currency (mock rates) ---------- */
    const RATES = { USD: 1, EUR: 0.92, GBP: 0.79, INR: 83.2, JPY: 149.5, AUD: 1.52, CAD: 1.36 };
    bind('#calc-currency', (form) => {
        const amt = num($('[name="amount"]', form).value);
        const from = $('[name="from"]', form).value;
        const to = $('[name="to"]', form).value;
        const out = amt * (RATES[to] / RATES[from]);
        setResult('#result-currency', `<strong>${fmt(out, 2)}</strong> ${to}`);
    });

    /* ---------- 9. Date Difference ---------- */
    bind('#calc-date-diff', (form) => {
        const d1 = new Date($('[name="date1"]', form).value);
        const d2 = new Date($('[name="date2"]', form).value);
        if (isNaN(d1) || isNaN(d2)) { setResult('#result-date-diff', 'Enter both dates.'); return; }
        const ms = Math.abs(d2 - d1);
        const days = Math.floor(ms / 86400000);
        const weeks = Math.floor(days / 7);
        const months = Math.floor(days / 30.4375);
        setResult('#result-date-diff', `
            <strong>${days.toLocaleString()}</strong> days<br>
            ≈ ${weeks.toLocaleString()} weeks / ${months.toLocaleString()} months
        `);
    });

    /* ---------- 10. Tax ---------- */
    bind('#calc-tax', (form) => {
        const amount = num($('[name="amount"]', form).value);
        const rate = num($('[name="rate"]', form).value);
        const mode = $('[name="mode"]', form).value;
        let tax, total;
        if (mode === 'add') { tax = amount * rate / 100; total = amount + tax; }
        else { tax = amount - amount / (1 + rate / 100); total = amount; }
        setResult('#result-tax', `
            Tax: <strong>${fmt(tax)}</strong><br>
            ${mode === 'add' ? 'Total' : 'Net before tax'}: <strong>${fmt(mode === 'add' ? total : amount - tax)}</strong>
        `);
    });

    /* ---------- 11. Tip Splitter ---------- */
    bind('#calc-tip', (form) => {
        const bill = num($('[name="bill"]', form).value);
        const tip = num($('[name="tip"]', form).value);
        const people = Math.max(1, Math.floor(num($('[name="people"]', form).value, 1)));
        const tipAmt = bill * tip / 100;
        const total = bill + tipAmt;
        setResult('#result-tip', `
            Tip: <strong>${fmt(tipAmt)}</strong><br>
            Total: <strong>${fmt(total)}</strong><br>
            Per person: <strong>${fmt(total / people)}</strong>
        `);
    });

    /* ---------- 12. GPA ---------- */
    const GRADE_POINTS = {
        'A+': 4.0, 'A': 4.0, 'A-': 3.7, 'B+': 3.3, 'B': 3.0, 'B-': 2.7,
        'C+': 2.3, 'C': 2.0, 'C-': 1.7, 'D+': 1.3, 'D': 1.0, 'D-': 0.7, 'F': 0.0,
    };
    const gpaInit = () => {
        const body = $('#gpa-rows');
        if (!body) return;

        const gpaCalc = () => {
            const rows = $$('#gpa-rows tr');
            let pts = 0, creds = 0;
            rows.forEach(r => {
                const g = r.querySelector('.gpa-grade').value;
                const c = num(r.querySelector('.gpa-credits').value);
                pts += (GRADE_POINTS[g] ?? 0) * c;
                creds += c;
            });
            setResult('#result-gpa', creds === 0
                ? 'Enter at least one course.'
                : `GPA: <strong>${fmt(pts / creds, 2)}</strong> over ${creds} credits`);
        };

        const addRow = (grade = 'A', credits = 3) => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><select class="form-input gpa-grade">
                    ${Object.keys(GRADE_POINTS).map(g => `<option ${g === grade ? 'selected' : ''}>${g}</option>`).join('')}
                </select></td>
                <td><input type="number" min="0" step="0.5" class="form-input gpa-credits" value="${credits}"></td>
                <td><button type="button" class="btn btn-sm gpa-remove" aria-label="Remove row">×</button></td>`;
            body.appendChild(tr);

            tr.querySelector('.gpa-remove').addEventListener('click', () => {
                if (body.children.length > 1) tr.remove();
                gpaCalc();
            });
            tr.addEventListener('input', gpaCalc);
        };

        $('#gpa-add').addEventListener('click', () => addRow());
        addRow(); addRow(); addRow();
        gpaCalc();
    };
    gpaInit();
})();