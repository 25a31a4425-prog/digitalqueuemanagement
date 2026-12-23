(() => {
    const STORAGE_KEY = 'royal_palace_queue_v1';
    const SESSION_KEY = 'royal_palace_customer_session_v1';

    const DEFAULT_STATE = {
        nextNum: 16,
        waitingOffset: 20,
        servedOffset: 45,
        customers: [
            { token: 'A012', name: 'Likitha', service: 'Restaurant', time: '11:30 AM', status: 'Serving', mobile: '+91' },
            { token: 'A013', name: 'Usha', service: 'Room Service', time: '11:35 AM', status: 'Waiting', mobile: '+91' },
            { token: 'A014', name: 'Maggi', service: 'Banquet Hall', time: '11:40 AM', status: 'Waiting', mobile: '+91' },
            { token: 'A015', name: 'Jyostna', service: 'Restaurant', time: '11:45 AM', status: 'Waiting', mobile: '+91' }
        ]
    };

    function loadState() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (!raw) return structuredClone(DEFAULT_STATE);
            const parsed = JSON.parse(raw);
            if (!Array.isArray(parsed.customers) || parsed.customers.length === 0) {
                return structuredClone(DEFAULT_STATE);
            }
            return parsed;
        } catch {
            return structuredClone(DEFAULT_STATE);
        }
    }

    function saveState() {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
        } catch {
            // ignore storage errors
        }
    }

    function loadSession() {
        try {
            const raw = sessionStorage.getItem(SESSION_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch {
            return null;
        }
    }

    function saveSession(data) {
        try {
            if (data) {
                sessionStorage.setItem(SESSION_KEY, JSON.stringify(data));
            } else {
                sessionStorage.removeItem(SESSION_KEY);
            }
        } catch {
            // ignore
        }
    }

    let state = loadState();
    let customerSession = loadSession();
    let toastTimer = null;

    function showToast(msg) {
        const el = document.getElementById('toast');
        if (!el) return;
        el.textContent = msg;
        el.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => el.classList.remove('show'), 3200);
    }

    function formatToken(num) {
        return 'A' + String(num).padStart(3, '0');
    }

    function formatNow() {
        return new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });
    }

    function escapeHtml(s) {
        const d = document.createElement('div');
        d.textContent = s ?? '';
        return d.innerHTML;
    }

    function getCurrent() {
        return state.customers.find(c => c.status === 'Serving') || state.customers[0];
    }

    function buildWaMessage(token, time) {
        return (
            'Dear Customer,\n\n' +
            `Your token number is ${token}.\n\n` +
            'Please wait. We will notify you when your turn arrives.\n\n' +
            'Thank you for choosing Royal Palace!\n\n' +
            `Time: ${time}`
        );
    }

    function applySessionUI() {
        const nav = document.getElementById('mainNav');
        const welcomeEl = document.getElementById('welcomeUserText');
        const nameInput = document.getElementById('customerName');

        if (customerSession) {
            nav.style.display = 'flex';
            if (welcomeEl) {
                welcomeEl.textContent = `Logged in as ${customerSession.name} (${customerSession.mobile})`;
            }
            if (nameInput && !nameInput.value.trim()) {
                nameInput.value = customerSession.name;
            }
        } else {
            nav.style.display = 'none';
            showPage('loginPage', false);
        }
    }

    function renderAll() {
        const nextTok = formatToken(state.nextNum);
        const current = getCurrent();
        const waitingRows = state.customers.filter(c => c.status === 'Waiting').length;
        const completedRows = state.customers.filter(c => c.status === 'Completed').length;
        const waitingTotal = state.waitingOffset + waitingRows;
        const servedTotal = state.servedOffset + completedRows;

        // Page 1
        document.getElementById('tokenNumber').textContent = nextTok;
        document.getElementById('previewTokenInline').textContent = nextTok;

        // Page 2
        document.getElementById('adminToken').textContent = current ? current.token : '—';
        document.getElementById('adminTokenSub').textContent = current ? current.token : 'None';
        document.getElementById('adminName').textContent = current ? current.name : 'No Customer';
        document.getElementById('waitingCount').textContent = waitingTotal;
        document.getElementById('servedCount').textContent = servedTotal;

        const ordered = [...state.customers].sort((a, b) => {
            const rank = { Serving: 1, Waiting: 2, Completed: 3 };
            return (rank[a.status] || 4) - (rank[b.status] || 4);
        });

        document.getElementById('queueTable').innerHTML = ordered.map(c => `
            <tr>
                <td class="token-cell">${escapeHtml(c.token)}</td>
                <td>${escapeHtml(c.name)}</td>
                <td>${escapeHtml(c.time)}</td>
                <td><span class="status-badge status-${escapeHtml(c.status.toLowerCase())}">${escapeHtml(c.status)}</span></td>
            </tr>
        `).join('');

        // Page 3
        document.getElementById('displayToken').textContent = current ? current.token : '—';
        document.getElementById('displayName').textContent = current ? current.name.toUpperCase() : 'PLEASE WAIT';
        document.getElementById('displayMeta').textContent = current ? `${current.service} • ${current.time}` : 'Queue ready';

        const upNext = state.customers.filter(c => c.status === 'Serving' || c.status === 'Waiting').slice(0, 4);
        document.getElementById('nextList').innerHTML = upNext.length
            ? upNext.map((c, idx) => `
                <li class="up-next-item ${idx === 0 ? 'is-current' : ''}">
                    <span class="up-rank">${idx + 1}.</span>
                    <span class="up-info"><strong>${escapeHtml(c.token)}</strong> – ${escapeHtml(c.name)}</span>
                    <span class="status-badge status-${escapeHtml(c.status.toLowerCase())}">${escapeHtml(c.status)}</span>
                </li>
            `).join('')
            : '<li class="up-next-empty">No upcoming customers</li>';

        // Page 4 dropdown
        const sel = document.getElementById('waCustomerSelect');
        const prevSelected = sel.value;
        sel.innerHTML = ordered.map(c => `
            <option value="${escapeHtml(c.token)}" data-name="${escapeHtml(c.name)}" data-time="${escapeHtml(c.time)}" data-mobile="${escapeHtml(c.mobile || (customerSession ? customerSession.mobile : '+91'))}">
                ${escapeHtml(c.token)} – ${escapeHtml(c.name)} (${escapeHtml(c.status)})
            </option>
        `).join('');
        if (prevSelected && ordered.some(c => c.token === prevSelected)) {
            sel.value = prevSelected;
        } else if (current) {
            sel.value = current.token;
        }
        syncWaFields();
    }

    function syncWaFields() {
        const sel = document.getElementById('waCustomerSelect');
        const opt = sel.options[sel.selectedIndex];
        if (!opt) return;
        document.getElementById('waToken').textContent = opt.value;
        document.getElementById('waName').value = opt.dataset.name || '';
        const storedMobile = opt.dataset.mobile && opt.dataset.mobile !== '+91'
            ? opt.dataset.mobile
            : (customerSession ? customerSession.mobile : '+91');
        document.getElementById('waMobile').value = storedMobile;
        const time = opt.dataset.time || '11:30 AM';
        document.getElementById('waPreviewText').textContent = buildWaMessage(opt.value, time);
        document.getElementById('waMetaTime').innerHTML = `${escapeHtml(time)} &#10003;&#10003;`;
    }

    function showPage(pageId, enforceAuth = true) {
        if (enforceAuth && !customerSession && pageId !== 'loginPage') {
            pageId = 'loginPage';
        }
        document.querySelectorAll('.spa-page').forEach(p => p.classList.remove('active'));
        document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
        const target = document.getElementById(pageId);
        if (target) target.classList.add('active');
        const navLink = document.querySelector(`.nav-link[data-nav="${pageId}"]`);
        if (navLink) navLink.classList.add('active');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    document.querySelectorAll('[data-nav]').forEach(el => {
        el.addEventListener('click', (e) => {
            e.preventDefault();
            showPage(el.dataset.nav);
        });
    });

    document.getElementById('brandLink').addEventListener('click', (e) => {
        e.preventDefault();
        showPage(customerSession ? 'page1' : 'loginPage');
    });

    // Customer Login (Shown First)
    document.getElementById('customerLoginForm').addEventListener('submit', (e) => {
        e.preventDefault();
        const nameInput = document.getElementById('loginName');
        const mobileInput = document.getElementById('loginMobile');
        const nameErr = document.getElementById('loginNameError');
        const mobileErr = document.getElementById('loginMobileError');

        const name = nameInput.value.trim();
        const mobile = mobileInput.value.trim();
        const digits = mobile.replace(/\D/g, '');

        let valid = true;
        if (name.length < 2) {
            nameErr.textContent = 'Please enter your name (at least 2 characters).';
            valid = false;
        } else {
            nameErr.textContent = '';
        }

        if (digits.length < 10 || digits.length > 15) {
            mobileErr.textContent = 'Enter a valid mobile number with country code (e.g., +919876543210).';
            valid = false;
        } else {
            mobileErr.textContent = '';
        }

        if (!valid) return;

        customerSession = {
            name,
            mobile: mobile.startsWith('+') ? mobile : (digits.length === 10 ? '+91' + digits : '+' + digits)
        };
        saveSession(customerSession);
        applySessionUI();
        renderAll();
        showToast(`Welcome, ${name}! Access unlocked.`);
        showPage('page1');
    });

    // Logout -> Back to Customer Login
    document.getElementById('logoutBtn').addEventListener('click', () => {
        customerSession = null;
        saveSession(null);
        document.getElementById('customerName').value = '';
        applySessionUI();
        showToast('Logged out successfully.');
    });

    // Add Token (Page 1 -> Page 2)
    document.getElementById('spaTokenForm').addEventListener('submit', (e) => {
        e.preventDefault();
        const nameInput = document.getElementById('customerName');
        const errEl = document.getElementById('spaNameError');
        const name = nameInput.value.trim();
        const service = document.getElementById('serviceSelect').value;

        if (name.length < 2) {
            errEl.textContent = 'Please enter your name (at least 2 characters).';
            nameInput.focus();
            return;
        }
        errEl.textContent = '';

        const token = formatToken(state.nextNum++);
        const time = formatNow();
        const hasServing = state.customers.some(c => c.status === 'Serving');
        state.customers.push({
            token,
            name,
            service,
            time,
            status: hasServing ? 'Waiting' : 'Serving',
            mobile: customerSession ? customerSession.mobile : '+91'
        });
        saveState();
        renderAll();
        showToast(`Token ${token} generated for ${name}!`);
        showPage('page2');
    });

    // Call Next Customer (Page 2)
    document.getElementById('callNextBtn').addEventListener('click', () => {
        const serving = state.customers.find(c => c.status === 'Serving');
        if (serving) serving.status = 'Completed';
        const next = state.customers.find(c => c.status === 'Waiting');
        if (next) {
            next.status = 'Serving';
            showToast(`Now serving ${next.token} – ${next.name}!`);
        } else {
            showToast('No waiting customers left in queue.');
        }
        saveState();
        renderAll();
    });

    // WhatsApp selection change
    document.getElementById('waCustomerSelect').addEventListener('change', syncWaFields);

    // Send WhatsApp Click-to-Chat (Page 4)
    document.getElementById('spaWaForm').addEventListener('submit', (e) => {
        e.preventDefault();
        const name = document.getElementById('waName').value.trim();
        const mobile = document.getElementById('waMobile').value.trim();
        const token = document.getElementById('waToken').textContent.trim();
        const errEl = document.getElementById('spaMobileError');
        const digits = mobile.replace(/\D/g, '');

        if (name.length < 2) {
            showToast('Please enter the customer name.');
            return;
        }
        if (digits.length < 10 || digits.length > 15) {
            errEl.textContent = 'Enter a valid mobile number with country code (e.g., +919876543210).';
            return;
        }
        errEl.textContent = '';

        const match = state.customers.find(c => c.token === token);
        const time = match ? match.time : '11:30 AM';
        if (match) {
            match.mobile = mobile;
            saveState();
        }
        const msg = buildWaMessage(token, time);
        const url = `https://wa.me/${digits}?text=${encodeURIComponent(msg)}`;
        window.open(url, '_blank', 'noopener');
        showToast('Opening WhatsApp with pre-filled message...');
    });

    renderAll();
    applySessionUI();
    if (customerSession) {
        showPage('page1');
    } else {
        showPage('loginPage', false);
    }
})();
