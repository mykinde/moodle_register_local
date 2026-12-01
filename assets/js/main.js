/**
 * Custom Moodle Registration Client Interactions (Light Theme Edition)
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Password Visibility Toggle
    document.querySelectorAll('.toggle-password-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-target');
            const input = document.getElementById(targetId);
            if (!input) return;

            const isPassword = input.getAttribute('type') === 'password';
            input.setAttribute('type', isPassword ? 'text' : 'password');

            // Toggle SVG icon
            btn.innerHTML = isPassword ? `
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                    <line x1="1" y1="1" x2="23" y2="23"></line>
                </svg>
            ` : `
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                </svg>
            `;
        });
    });

    // 2. Client-side Matric / ID Number Match Feedback
    const idInput = document.getElementById('idnumber');
    const idConfirmInput = document.getElementById('idnumber_confirm');
    const idMatchHint = document.getElementById('idnumber_match_hint');

    if (idInput && idConfirmInput && idMatchHint) {
        const checkIdMatch = () => {
            const val1 = idInput.value.trim();
            const val2 = idConfirmInput.value.trim();

            if (!val2) {
                idMatchHint.textContent = '';
                return;
            }
            if (val1 === val2) {
                idMatchHint.textContent = '✓ Matric / ID numbers match';
                idMatchHint.style.color = '#059669';
            } else {
                idMatchHint.textContent = '✕ Numbers do not match';
                idMatchHint.style.color = '#dc2626';
            }
        };

        idInput.addEventListener('input', checkIdMatch);
        idConfirmInput.addEventListener('input', checkIdMatch);
    }

    // 3. Password Strength Meter
    const passwordInput = document.getElementById('password');
    const meterBars = document.querySelectorAll('.meter-bar');
    const meterLabel = document.getElementById('meter_label');

    if (passwordInput && meterBars.length && meterLabel) {
        passwordInput.addEventListener('input', () => {
            const val = passwordInput.value;
            let score = 0;

            if (val.length >= 8) score++;
            if (/[a-z]/.test(val) && /[A-Z]/.test(val)) score++;
            if (/\d/.test(val)) score++;
            if (/[^a-zA-Z0-9]/.test(val)) score++;

            // Reset classes
            meterBars.forEach(bar => {
                bar.className = 'meter-bar';
            });

            if (val.length === 0) {
                meterLabel.textContent = 'Minimum 8 characters';
                return;
            }

            if (score <= 1) {
                meterBars[0].classList.add('active-weak');
                meterLabel.textContent = 'Weak password';
            } else if (score === 2) {
                meterBars[0].classList.add('active-fair');
                meterBars[1].classList.add('active-fair');
                meterLabel.textContent = 'Fair password';
            } else if (score === 3) {
                meterBars[0].classList.add('active-good');
                meterBars[1].classList.add('active-good');
                meterBars[2].classList.add('active-good');
                meterLabel.textContent = 'Good password';
            } else {
                meterBars.forEach(bar => bar.classList.add('active-strong'));
                meterLabel.textContent = 'Strong password';
            }
        });
    }

    // 4. Client-side Password Match Feedback
    const confirmInput = document.getElementById('password_confirm');
    const matchHint = document.getElementById('match_hint');

    if (passwordInput && confirmInput && matchHint) {
        const checkMatch = () => {
            if (!confirmInput.value) {
                matchHint.textContent = '';
                return;
            }
            if (passwordInput.value === confirmInput.value) {
                matchHint.textContent = '✓ Passwords match';
                matchHint.style.color = '#059669';
            } else {
                matchHint.textContent = '✕ Passwords do not match';
                matchHint.style.color = '#dc2626';
            }
        };

        passwordInput.addEventListener('input', checkMatch);
        confirmInput.addEventListener('input', checkMatch);
    }

    // 5. Directory Search & Filter (on directory.php)
    const tableSearch = document.getElementById('table_search');
    const userTable = document.getElementById('user_table');

    if (tableSearch && userTable) {
        tableSearch.addEventListener('input', () => {
            const query = tableSearch.value.toLowerCase().trim();
            const rows = userTable.querySelectorAll('tbody tr');

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(query) ? '' : 'none';
            });
        });
    }
});
