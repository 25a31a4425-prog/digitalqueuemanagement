(() => {
    const toastEl = document.getElementById('toast');
    let toastTimer = null;

    function showToast(msg) {
        if (!toastEl) return;
        toastEl.textContent = msg;
        toastEl.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('show'), 3200);
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }

    function buildWaMessage(token, timing) {
        return (
            'Dear Customer,\n\n' +
            `Your token number is ${token}.\n\n` +
            'Please wait. We will notify you when your turn arrives.\n\n' +
            'Thank you for choosing Royal Palace!\n\n' +
            `Time: ${timing}`
        );
    }

    // Page 1: Client-side validation
    const tokenForm = document.getElementById('tokenForm');
    if (tokenForm) {
        tokenForm.addEventListener('submit', (e) => {
            const nameInput = document.getElementById('customer_name');
            const nameError = document.getElementById('nameError');
            const name = nameInput.value.trim();

            if (name.length < 2) {
                e.preventDefault();
                nameError.textContent = 'Please enter your name (at least 2 characters).';
                nameInput.focus();
                return;
            }
            nameError.textContent = '';
        });
    }

    // Page 2: Admin Dashboard live sync + Call Next
    const adminSection = document.querySelector('[data-page="admin"]');
    if (adminSection) {
        const csrfToken = adminSection.dataset.csrf || '';
        const callNextBtn = document.getElementById('callNextBtn');

        function renderAdminState(data) {
            if (!data || !data.ok) return;
            const current = data.current;
            const tokenEl = document.getElementById('adminCurrentToken');
            const tokenLabelEl = document.getElementById('adminCurrentTokenLabel');
            const nameEl = document.getElementById('adminCurrentName');
            const waitingEl = document.getElementById('waitingCount');
            const servedEl = document.getElementById('servedCount');
            const tbody = document.getElementById('queueTableBody');

            if (tokenEl) tokenEl.textContent = current ? current.token_number : '—';
            if (tokenLabelEl) tokenLabelEl.textContent = current ? current.token_number : 'None';
            if (nameEl) nameEl.textContent = current ? current.customer_name : 'No Customer';
            if (waitingEl && data.stats) waitingEl.textContent = data.stats.waiting;
            if (servedEl && data.stats) servedEl.textContent = data.stats.served;

            if (tbody && Array.isArray(data.queue)) {
                if (data.queue.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="4" class="empty-cell">No customers in queue yet.</td></tr>';
                } else {
                    tbody.innerHTML = data.queue
                        .map((row) => {
                            const cls = (row.status || '').toLowerCase();
                            return `
                                <tr>
                                    <td class="token-cell">${escapeHtml(row.token_number)}</td>
                                    <td>${escapeHtml(row.customer_name)}</td>
                                    <td>${escapeHtml(row.timing)}</td>
                                    <td><span class="status-badge status-${escapeHtml(cls)}">${escapeHtml(row.status)}</span></td>
                                </tr>
                            `;
                        })
                        .join('');
                }
            }
        }

        async function refreshAdmin() {
            try {
                const res = await fetch('api/queue.php?action=state', { cache: 'no-store' });
                if (res.ok) {
                    const data = await res.json();
                    renderAdminState(data);
                }
            } catch {
                // Silent retry on next interval
            }
        }

        if (callNextBtn) {
            callNextBtn.addEventListener('click', async () => {
                callNextBtn.disabled = true;
                try {
                    const res = await fetch('api/queue.php?action=call_next', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ csrf_token: csrfToken }),
                    });
                    const data = await res.json();
                    if (res.ok && data.ok) {
                        renderAdminState(data);
                        showToast(data.message || 'Next customer called!');
                    } else {
                        showToast(data.error || 'Unable to call next customer.');
                    }
                } catch {
                    showToast('Network error while updating queue.');
                } finally {
                    callNextBtn.disabled = false;
                }
            });
        }

        setInterval(refreshAdmin, 6000);
    }

    // Page 3: Display Board live polling
    const displaySection = document.querySelector('[data-page="display"]');
    if (displaySection) {
        async function refreshDisplay() {
            try {
                const res = await fetch('api/queue.php?action=state', { cache: 'no-store' });
                if (!res.ok) return;
                const data = await res.json();
                if (!data.ok) return;

                const current = data.current;
                const tokenEl = document.getElementById('displayToken');
                const nameEl = document.getElementById('displayName');
                const metaEl = document.getElementById('displayService');
                const listEl = document.getElementById('upNextList');

                if (tokenEl) tokenEl.textContent = current ? current.token_number : '—';
                if (nameEl) nameEl.textContent = current ? current.customer_name.toUpperCase() : 'PLEASE WAIT';
                if (metaEl) {
                    metaEl.textContent = current
                        ? `${current.service_type} • ${current.timing}`
                        : 'Queue ready';
                }
                if (listEl && Array.isArray(data.up_next)) {
                    if (data.up_next.length === 0) {
                        listEl.innerHTML = '<li class="up-next-empty">No upcoming customers</li>';
                    } else {
                        listEl.innerHTML = data.up_next
                            .map((item, idx) => {
                                const cls = (item.status || '').toLowerCase();
                                return `
                                    <li class="up-next-item ${idx === 0 ? 'is-current' : ''}">
                                        <span class="up-rank">${idx + 1}.</span>
                                        <span class="up-info"><strong>${escapeHtml(item.token_number)}</strong> – ${escapeHtml(item.customer_name)}</span>
                                        <span class="status-badge status-${escapeHtml(cls)}">${escapeHtml(item.status)}</span>
                                    </li>
                                `;
                            })
                            .join('');
                    }
                }
            } catch {
                // Silent retry
            }
        }
        setInterval(refreshDisplay, 5000);
    }

    // Page 4: WhatsApp Alert Message
    const waSection = document.querySelector('[data-page="whatsapp"]');
    if (waSection) {
        const csrfToken = waSection.dataset.csrf || '';
        const selectEl = document.getElementById('wa_customer_select');
        const nameInput = document.getElementById('wa_name');
        const mobileInput = document.getElementById('wa_mobile');
        const tokenEl = document.getElementById('wa_token');
        const timingInput = document.getElementById('wa_timing');
        const previewEl = document.getElementById('waPreviewText');
        const mobileError = document.getElementById('mobileError');
        const waForm = document.getElementById('whatsappForm');
        const cloudBtn = document.getElementById('sendCloudApiBtn');

        function updatePreview() {
            const token = tokenEl ? tokenEl.textContent.trim() : 'A012';
            const timing = timingInput ? timingInput.value.trim() : '11:30 AM';
            if (previewEl) {
                previewEl.textContent = buildWaMessage(token, timing);
            }
        }

        if (selectEl) {
            selectEl.addEventListener('change', () => {
                const opt = selectEl.options[selectEl.selectedIndex];
                if (!opt) return;
                nameInput.value = opt.dataset.name || '';
                mobileInput.value = opt.dataset.mobile || '+91';
                tokenEl.textContent = opt.value;
                timingInput.value = opt.dataset.timing || '11:30 AM';
                updatePreview();
            });
        }

        function validateWa() {
            const digits = mobileInput.value.replace(/\D/g, '');
            if (nameInput.value.trim().length < 2) {
                showToast('Please enter the customer name.');
                nameInput.focus();
                return false;
            }
            if (digits.length < 10 || digits.length > 15) {
                mobileError.textContent = 'Enter a valid mobile number with country code (e.g., +919876543210).';
                mobileInput.focus();
                return false;
            }
            mobileError.textContent = '';
            return true;
        }

        async function dispatchWhatsApp(mode) {
            if (!validateWa()) return;
            const payload = {
                csrf_token: csrfToken,
                token_number: tokenEl.textContent.trim(),
                customer_name: nameInput.value.trim(),
                mobile_number: mobileInput.value.trim(),
                timing: timingInput.value.trim(),
                mode,
            };

            const digits = payload.mobile_number.replace(/\D/g, '');
            const message = buildWaMessage(payload.token_number, payload.timing);
            const fallbackUrl = `https://wa.me/${digits}?text=${encodeURIComponent(message)}`;

            try {
                const res = await fetch('api/send_whatsapp.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (mode === 'cloud_api') {
                    showToast(data.ok ? 'WhatsApp message sent via Cloud API!' : (data.error || 'Cloud API error.'));
                } else {
                    window.open(data.click_to_chat_url || fallbackUrl, '_blank', 'noopener');
                    showToast('Opening WhatsApp with pre-filled message...');
                }
            } catch {
                if (mode === 'click_to_chat') {
                    window.open(fallbackUrl, '_blank', 'noopener');
                    showToast('Opening WhatsApp Click-to-Chat...');
                } else {
                    showToast('Could not reach Cloud API backend.');
                }
            }
        }

        if (waForm) {
            waForm.addEventListener('submit', (e) => {
                e.preventDefault();
                dispatchWhatsApp('click_to_chat');
            });
        }

        if (cloudBtn) {
            cloudBtn.addEventListener('click', () => dispatchWhatsApp('cloud_api'));
        }
    }
})();
