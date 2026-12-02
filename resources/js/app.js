import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;

Alpine.data('trainingCountdown', (startAt) => ({
    seconds: Math.max(0, Math.floor((new Date(startAt).getTime() - Date.now()) / 1000)),
    label: '',
    timer: null,
    init() {
        const update = () => {
            const days = Math.floor(this.seconds / 86400);
            const hours = Math.floor((this.seconds % 86400) / 3600);
            const minutes = Math.floor((this.seconds % 3600) / 60);
            const seconds = this.seconds % 60;
            this.label = this.seconds > 0
                ? `Mulai dalam ${days} hari ${hours} jam ${minutes} menit ${seconds} detik`
                : 'Pelatihan dimulai';
            if (this.seconds > 0) this.seconds--;
        };

        update();
        this.timer = window.setInterval(update, 1000);
    },
    destroy() {
        if (this.timer) window.clearInterval(this.timer);
    },
}));

const POPULAR_EMAIL_DOMAINS = [
    'gmail.com',
    'yahoo.com',
    'yahoo.co.id',
    'hotmail.com',
    'outlook.com',
    'icloud.com',
    'live.com',
    'ymail.com',
    'proton.me',
    'protonmail.com',
];

function damerauLevenshtein(source, target) {
    const sLen = source.length;
    const tLen = target.length;
    if (sLen === 0) return tLen;
    if (tLen === 0) return sLen;

    const matrix = Array.from({ length: sLen + 1 }, () => Array(tLen + 1).fill(0));
    for (let i = 0; i <= sLen; i++) matrix[i][0] = i;
    for (let j = 0; j <= tLen; j++) matrix[0][j] = j;

    for (let i = 1; i <= sLen; i++) {
        for (let j = 1; j <= tLen; j++) {
            const cost = source[i - 1] === target[j - 1] ? 0 : 1;
            matrix[i][j] = Math.min(
                matrix[i - 1][j] + 1,
                matrix[i][j - 1] + 1,
                matrix[i - 1][j - 1] + cost,
            );

            if (i > 1 && j > 1 && source[i - 1] === target[j - 2] && source[i - 2] === target[j - 1]) {
                matrix[i][j] = Math.min(matrix[i][j], matrix[i - 2][j - 2] + cost);
            }
        }
    }

    return matrix[sLen][tLen];
}

function suggestEmailDomain(email) {
    if (typeof email !== 'string') return '';
    const normalized = email.trim().toLowerCase();
    const parts = normalized.split('@');
    if (parts.length !== 2 || !parts[0] || !parts[1]) return '';

    const [local, domain] = parts;
    if (POPULAR_EMAIL_DOMAINS.includes(domain)) return '';

    for (const popularDomain of POPULAR_EMAIL_DOMAINS) {
        if (damerauLevenshtein(domain, popularDomain) <= 1) {
            return `${local}@${popularDomain}`;
        }
    }

    return '';
}

Alpine.data('emailDomainHint', (initialEmail = '', serverSuggestion = '') => ({
    email: initialEmail,
    suggestion: serverSuggestion || '',
    confirming: false,
    init() {
        if (this.email && !this.suggestion) {
            this.checkDomain();
        }
    },
    checkDomain() {
        this.suggestion = suggestEmailDomain(this.email);
        this.confirming = false;
    },
    applySuggestion() {
        if (!this.suggestion) return;
        this.email = this.suggestion;
        this.suggestion = '';
    },
    requestConfirm(form) {
        if (form && typeof form.reportValidity === 'function' && !form.reportValidity()) {
            return;
        }
        this.confirming = true;
    },
}));

Alpine.data('resendCooldown', (initialSeconds = 0, userId = 'guest') => ({
    seconds: 0,
    timer: null,
    storageKey: `cu_verify_cooldown_${userId}`,
    init() {
        const now = Math.floor(Date.now() / 1000);
        if (initialSeconds > 0) {
            const until = now + initialSeconds;
            try {
                window.localStorage.setItem(this.storageKey, String(until));
            } catch {}
            this.seconds = initialSeconds;
        } else {
            try {
                const storedUntil = Number.parseInt(window.localStorage.getItem(this.storageKey) || '0', 10);
                if (storedUntil > now) {
                    this.seconds = storedUntil - now;
                }
            } catch {}
        }

        if (this.seconds > 0) {
            this.startTimer();
        }
    },
    startTimer() {
        if (this.timer) window.clearInterval(this.timer);
        this.timer = window.setInterval(() => {
            if (this.seconds > 0) {
                this.seconds--;
            } else {
                window.clearInterval(this.timer);
                this.timer = null;
                try {
                    window.localStorage.removeItem(this.storageKey);
                } catch {}
            }
        }, 1000);
    },
    destroy() {
        if (this.timer) window.clearInterval(this.timer);
    },
}));

Alpine.start();

const applicantChart = document.getElementById('applicant-chart');

if (applicantChart) {
    const chartValues = JSON.parse(applicantChart.dataset.values);
    const maximumValue = Math.max(0, ...chartValues);

    new Chart(applicantChart, {
        type: 'line',
        data: {
            labels: JSON.parse(applicantChart.dataset.labels),
            datasets: [{
                label: 'Pelamar',
                data: chartValues,
                borderColor: '#124143',
                backgroundColor: 'rgba(18, 65, 67, 0.1)',
                fill: true,
                tension: 0.3,
                pointRadius: 0,
                pointHoverRadius: 4,
                clip: 0,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
            },
            scales: {
                x: {
                    ticks: {
                        autoSkip: true,
                        maxTicksLimit: 8,
                        maxRotation: 0,
                    },
                    grid: { display: false },
                },
                y: {
                    beginAtZero: true,
                    min: 0,
                    suggestedMax: maximumValue + 1,
                    ticks: {
                        precision: 0,
                        stepSize: 1,
                    },
                    grid: {
                        color: 'rgba(18, 65, 67, 0.08)',
                        drawBorder: false,
                    },
                },
            },
        },
    });
    document.getElementById('applicant-chart-skeleton')?.remove();
}

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.dataset.submitting === 'true') {
        if (form instanceof HTMLFormElement) event.preventDefault();
        return;
    }

    if (form.method.toLowerCase() === 'get') return;

    const submitter = event.submitter;
    if (submitter instanceof HTMLButtonElement && submitter.name) {
        const hiddenValue = document.createElement('input');
        hiddenValue.type = 'hidden';
        hiddenValue.name = submitter.name;
        hiddenValue.value = submitter.value;
        form.append(hiddenValue);
    }

    form.dataset.submitting = 'true';
    form.setAttribute('aria-busy', 'true');

    if (submitter instanceof HTMLButtonElement) {
        submitter.disabled = true;
        submitter.classList.add('is-loading');
        submitter.setAttribute('aria-busy', 'true');
    }
});
