(function () {
  'use strict';

  /* ============================================================
   * 1. Toast
   * ============================================================ */
  window.Toast = {
    show(msg, type = 'info') {
      if (window.Swal) {
        Swal.fire({
          toast: true,
          position: 'top-end',
          icon: type,
          title: msg,
          showConfirmButton: false,
          timer: 3000,
          timerProgressBar: true,
        });
      } else {
        const el = document.createElement('div');
        el.className = 'toast-fallback toast-' + type;
        el.textContent = msg;
        document.body.appendChild(el);
        requestAnimationFrame(() => el.classList.add('show'));
        setTimeout(() => {
          el.classList.remove('show');
          setTimeout(() => el.remove(), 300);
        }, 3000);
      }
    },
    success(m) { this.show(m, 'success'); },
    error(m) { this.show(m, 'error'); },
    warning(m) { this.show(m, 'warning'); },
    info(m) { this.show(m, 'info'); },
  };

  /* ============================================================
   * 2. DOM-ready wiring
   * ============================================================ */
  document.addEventListener('DOMContentLoaded', () => {

    /* ---- 2a. Mobile nav ---- */
    const navToggle = document.getElementById('nav-toggle');
    const siteNav = document.getElementById('site-nav');

    if (navToggle && siteNav) {
      const burger = document.querySelector('.nav-burger');
      const syncAria = () => {
        if (burger) burger.setAttribute('aria-expanded', navToggle.checked ? 'true' : 'false');
      };
      navToggle.addEventListener('change', syncAria);
      syncAria();

      // Close menu when a nav link is tapped
      siteNav.querySelectorAll('a').forEach(a => {
        a.addEventListener('click', () => {
          navToggle.checked = false;
          syncAria();
        });
      });

      // Close on Escape
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && navToggle.checked) {
          navToggle.checked = false;
          syncAria();
        }
      });

      // Close on viewport resize to desktop
      const mq = window.matchMedia('(min-width: 900px)');
      const onMq = (ev) => {
        if (ev.matches && navToggle.checked) {
          navToggle.checked = false;
          syncAria();
        }
      };
      mq.addEventListener ? mq.addEventListener('change', onMq) : mq.addListener(onMq);
    }

    /* ---- 2b. Auto-dismiss alerts ---- */
    document.querySelectorAll('.alert-dismissible').forEach(el => {
      setTimeout(() => {
        el.style.transition = 'opacity .3s, transform .3s';
        el.style.opacity = '0';
        el.style.transform = 'translateY(-6px)';
        setTimeout(() => el.remove(), 300);
      }, 5000);
    });

    /* ---- 2c. Confirm destructive actions ---- */
    document.querySelectorAll('[data-confirm]').forEach(el => {
      el.addEventListener('click', (e) => {
        const msg = el.dataset.confirm || 'Are you sure?';
        if (window.Swal) {
          e.preventDefault();
          Swal.fire({
            title: msg,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#1d4ed8',
            cancelButtonColor: '#475569',
          }).then(result => {
            if (result.isConfirmed) {
              el.removeAttribute('data-confirm');
              el.click();
            }
          });
        } else {
          if (!confirm(msg)) e.preventDefault();
        }
      });
    });

    /* ---- 2d. Theme switcher ---- */
    const root = document.documentElement;

    const applyTheme = (theme) => {
      root.setAttribute('data-bs-theme', theme);
      root.setAttribute('data-theme', theme);
    };

    const saved = localStorage.getItem('theme');
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    applyTheme(saved || (prefersDark ? 'dark' : 'light'));

    document.querySelectorAll('[data-theme-toggle]').forEach(btn => {
      btn.addEventListener('click', () => {
        const cur = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        applyTheme(cur);
        localStorage.setItem('theme', cur);
      });
    });

    /* ---- 2e. Calculator search ---- */
    const searchInput = document.getElementById('calc-search');
    const calcGrid = document.getElementById('calc-grid');
    const noResults = document.getElementById('no-results');

    if (searchInput && calcGrid) {
      const cards = Array.from(calcGrid.querySelectorAll('.calc-card'));

      const filter = () => {
        const q = searchInput.value.trim().toLowerCase();
        let visible = 0;
        cards.forEach(card => {
          const haystack =
            (card.dataset.keywords || '') + ' ' +
            card.textContent.toLowerCase();
          const match = q === '' || haystack.includes(q);
          card.hidden = !match;
          if (match) visible++;
        });
        if (noResults) noResults.hidden = visible !== 0;
      };

      searchInput.addEventListener('input', filter);

      document.addEventListener('keydown', (e) => {
        if (e.key === '/' &&
          document.activeElement.tagName !== 'INPUT' &&
          document.activeElement.tagName !== 'TEXTAREA') {
          e.preventDefault();
          searchInput.focus();
        }
      });
    }


    /* ---- 2f. Contact form client-side hints (does not replace server validation) ---- */
    const contactForm = document.querySelector('.contact-form');
    if (contactForm) {
      contactForm.addEventListener('submit', (e) => {
        const name = contactForm.querySelector('#name');
        const email = contactForm.querySelector('#email');
        const message = contactForm.querySelector('#message');
        const problems = [];

        if (name && !name.value.trim()) problems.push('Name is required.');
        if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
          problems.push('Please enter a valid email address.');
        }
        if (message && !message.value.trim()) problems.push('Message is required.');

        if (problems.length) {
          e.preventDefault();
          if (window.Toast) {
            Toast.error(problems[0]);
          } else {
            alert(problems.join('\n'));
          }
          const firstBad = name && !name.value.trim() ? name
            : email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value) ? email
              : message;
          if (firstBad) firstBad.focus();
        }
      });
    }

    /* ---- 2g. WebMCP tools registration (for in-browser agents) ---- */
    if (typeof navigator !== 'undefined' && navigator.modelContext) {
      try {
        // Calculator tool - performs basic arithmetic
        navigator.modelContext.registerTool('calculate', {
          description: 'Perform a basic arithmetic calculation (add, subtract, multiply, divide).',
          inputSchema: {
            type: 'object',
            properties: {
              expression: {
                type: 'string',
                description: 'Arithmetic expression to evaluate (e.g., "2 + 3 * 4")',
              },
            },
            required: ['expression'],
          },
          execute: async ({ expression }) => {
            try {
              // Safe evaluation using Function constructor (limited to arithmetic)
              const sanitized = expression.replace(/[^0-9+\-*/().\s]/g, '');
              const result = Function('"use strict"; return (' + sanitized + ')')();
              return { result, expression: sanitized };
            } catch (e) {
              return { error: 'Invalid expression', message: e.message };
            }
          },
        });

        // BMI calculator tool
        navigator.modelContext.registerTool('calculate_bmi', {
          description: 'Calculate Body Mass Index (BMI) from height and weight.',
          inputSchema: {
            type: 'object',
            properties: {
              height: {
                type: 'number',
                description: 'Height in centimeters',
              },
              weight: {
                type: 'number',
                description: 'Weight in kilograms',
              },
            },
            required: ['height', 'weight'],
          },
          execute: async ({ height, weight }) => {
            if (height <= 0 || weight <= 0) {
              return { error: 'Height and weight must be positive numbers' };
            }
            const heightM = height / 100;
            const bmi = weight / (heightM * heightM);
            let category = '';
            if (bmi < 18.5) category = 'Underweight';
            else if (bmi < 25) category = 'Normal weight';
            else if (bmi < 30) category = 'Overweight';
            else category = 'Obese';
            return { bmi: Math.round(bmi * 10) / 10, category };
          },
        });

        // Loan/EMI calculator tool
        navigator.modelContext.registerTool('calculate_loan', {
          description: 'Calculate monthly loan payment (EMI) and total interest.',
          inputSchema: {
            type: 'object',
            properties: {
              principal: {
                type: 'number',
                description: 'Loan amount (principal)',
              },
              annualRate: {
                type: 'number',
                description: 'Annual interest rate (percentage, e.g., 8.5 for 8.5%)',
              },
              years: {
                type: 'number',
                description: 'Loan term in years',
              },
            },
            required: ['principal', 'annualRate', 'years'],
          },
          execute: async ({ principal, annualRate, years }) => {
            if (principal <= 0 || annualRate < 0 || years <= 0) {
              return { error: 'Invalid input values' };
            }
            const monthlyRate = annualRate / 100 / 12;
            const months = years * 12;
            let emi;
            if (monthlyRate === 0) {
              emi = principal / months;
            } else {
              emi = principal * monthlyRate * Math.pow(1 + monthlyRate, months) / (Math.pow(1 + monthlyRate, months) - 1);
            }
            const totalPayment = emi * months;
            const totalInterest = totalPayment - principal;
            return {
              emi: Math.round(emi * 100) / 100,
              totalPayment: Math.round(totalPayment * 100) / 100,
              totalInterest: Math.round(totalInterest * 100) / 100,
            };
          },
        });

        // Percentage calculator tool
        navigator.modelContext.registerTool('calculate_percentage', {
          description: 'Calculate percentages, increases, decreases, and differences.',
          inputSchema: {
            type: 'object',
            properties: {
              type: {
                type: 'string',
                enum: ['percent_of', 'increase', 'decrease', 'difference'],
                description: 'Type of percentage calculation',
              },
              value: {
                type: 'number',
                description: 'Base value',
              },
              percent: {
                type: 'number',
                description: 'Percentage value',
              },
              value2: {
                type: 'number',
                description: 'Second value (for difference calculation)',
              },
            },
            required: ['type', 'value'],
          },
          execute: async ({ type, value, percent, value2 }) => {
            switch (type) {
              case 'percent_of':
                if (percent === undefined) return { error: 'percent required' };
                return { result: Math.round((value * percent / 100) * 100) / 100 };
              case 'increase':
                if (percent === undefined) return { error: 'percent required' };
                return { result: Math.round((value * (1 + percent / 100)) * 100) / 100 };
              case 'decrease':
                if (percent === undefined) return { error: 'percent required' };
                return { result: Math.round((value * (1 - percent / 100)) * 100) / 100 };
              case 'difference':
                if (value2 === undefined) return { error: 'value2 required' };
                const diff = value2 - value;
                const pct = value !== 0 ? (diff / Math.abs(value)) * 100 : 0;
                return { difference: Math.round(diff * 100) / 100, percent: Math.round(pct * 100) / 100 };
              default:
                return { error: 'Unknown calculation type' };
            }
          },
        });
      } catch (e) {
        // WebMCP registration failed (e.g., CSP, API not fully supported)
        console.debug('WebMCP tool registration failed:', e.message);
      }
    }

    
  });
})();


