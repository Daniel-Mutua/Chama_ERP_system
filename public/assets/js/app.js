document.addEventListener('DOMContentLoaded', () => {
    initTheme();
    initAppShell();
    bootPageInteractions(document);
    initLiveSync();
});

const loadedScripts = new Map();
const desktopSidebarMediaQuery = window.matchMedia('(min-width: 992px)');
const SIDEBAR_COLLAPSE_STORAGE_KEY = 'chama.sidebar.collapsed';
const THEME_STORAGE_KEY = 'chama.theme';
const LIVE_SYNC_QUERY_PARAM = '__live';
const appCharts = new Set();
let lockedScrollY = 0;
let chartResizeObserver = null;
let chartResizeListenerBound = false;
const liveSyncState = {
    timer: null,
    inFlight: false,
    pausedUntil: 0,
};
const appAssetBase = typeof window.__appAssetBase === 'string'
    ? window.__appAssetBase.replace(/\/+$/, '')
    : '';

function initTheme() {
    const root = document.documentElement;
    const initialTheme = root.dataset.theme === 'dark' ? 'dark' : 'light';
    const toggleButtons = document.querySelectorAll('[data-theme-toggle]');

    const applyTheme = (theme, { persist = false } = {}) => {
        const nextTheme = theme === 'dark' ? 'dark' : 'light';

        root.dataset.theme = nextTheme;
        root.dataset.bsTheme = nextTheme;

        if (persist) {
            try {
                window.localStorage.setItem(THEME_STORAGE_KEY, nextTheme);
            } catch (error) {
                // Keep the selected theme for the current page when storage is unavailable.
            }
        }

        toggleButtons.forEach((button) => {
            const isDark = nextTheme === 'dark';
            const nextModeLabel = isDark ? 'Light mode' : 'Dark mode';
            const symbol = button.querySelector('[data-theme-symbol]');
            const label = button.querySelector('[data-theme-label]');

            button.setAttribute('aria-label', `Switch to ${nextModeLabel.toLowerCase()}`);
            button.setAttribute('title', `Switch to ${nextModeLabel.toLowerCase()}`);
            button.setAttribute('aria-pressed', String(isDark));

            if (symbol) {
                symbol.textContent = isDark ? '☀' : '☾';
            }

            if (label) {
                label.textContent = nextModeLabel;
            }
        });
    };

    toggleButtons.forEach((button) => {
        button.addEventListener('click', () => {
            applyTheme(root.dataset.theme === 'dark' ? 'light' : 'dark', { persist: true });
        });
    });

    applyTheme(initialTheme);
}

function bootPageInteractions(root = document) {
    initToasts(root);
    initReportExports(root);
    initAccountingBookExports(root);
    initMemberStatementExportModal(root);
    initAutoSubmitForms(root);
    initConfirmableForms(root);
    initSingleSubmitForms(root);
    initLoanApprovalModal(root);
    initAsyncLiveForms(root);
    initFormDirtyTracking(root);
    initCharts(root);
}

function initAppShell() {
    const shellSidebar = document.querySelector('[data-app-sidebar]');

    if (!shellSidebar) {
        return;
    }

    const body = document.body;
    const toggleButtons = document.querySelectorAll('[data-sidebar-toggle]');
    const closeButtons = document.querySelectorAll('[data-sidebar-close], [data-sidebar-backdrop]');
    const navLinks = document.querySelectorAll('[data-sidebar-link]');
    const notificationButton = document.querySelector('[data-notification-placeholder]');

    const syncDesktopPreference = () => {
        if (!desktopSidebarMediaQuery.matches) {
            setDrawerState(false);
            return;
        }

        const isCollapsed = readSidebarPreference();
        body.classList.toggle('is-sidebar-collapsed', isCollapsed);
        setDrawerState(false);
    };

    toggleButtons.forEach((button) => {
        button.addEventListener('click', () => {
            if (desktopSidebarMediaQuery.matches) {
                const nextValue = !body.classList.contains('is-sidebar-collapsed');
                body.classList.toggle('is-sidebar-collapsed', nextValue);
                persistSidebarPreference(nextValue);
                return;
            }

            setDrawerState(!body.classList.contains('is-drawer-open'));
        });
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', () => {
            setDrawerState(false);
        });
    });

    navLinks.forEach((link) => {
        link.addEventListener('click', () => {
            if (!desktopSidebarMediaQuery.matches) {
                setDrawerState(false);
            }
        });
    });

    if (notificationButton) {
        notificationButton.addEventListener('click', () => {
            showToast({
                variant: 'warning',
                title: 'Notifications',
                body: 'Contribution reminders and other alerts will appear here as the notification module grows.',
            });
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setDrawerState(false);
        }
    });

    if (typeof desktopSidebarMediaQuery.addEventListener === 'function') {
        desktopSidebarMediaQuery.addEventListener('change', syncDesktopPreference);
    } else if (typeof desktopSidebarMediaQuery.addListener === 'function') {
        desktopSidebarMediaQuery.addListener(syncDesktopPreference);
    }

    syncDesktopPreference();
}

function initToasts(root = document) {
    root.querySelectorAll('[data-app-toast]:not([data-toast-bound])').forEach((toast, index) => {
        toast.dataset.toastBound = 'true';

        window.setTimeout(() => {
            toast.classList.add('is-visible');
        }, 120 * index);

        const closeButton = toast.querySelector('[data-dismiss-toast]');
        if (closeButton) {
            closeButton.addEventListener('click', () => dismissToast(toast));
        }

        window.setTimeout(() => dismissToast(toast), 6000 + (index * 300));
    });
}

function dismissToast(toast) {
    if (!toast || toast.classList.contains('is-hidden')) {
        return;
    }

    toast.classList.remove('is-visible');
    toast.classList.add('is-hidden');

    window.setTimeout(() => {
        const stack = toast.closest('[data-toast-stack]');
        toast.remove();

        if (stack && !stack.querySelector('[data-app-toast]')) {
            stack.remove();
        }
    }, 220);
}

function showToast({ variant = 'success', title = 'Notice', body = '' }) {
    let stack = document.querySelector('[data-toast-stack-runtime]');

    if (!stack) {
        stack = document.createElement('div');
        stack.className = 'app-toast-stack';
        stack.setAttribute('data-toast-stack', '');
        stack.setAttribute('data-toast-stack-runtime', 'true');
        document.body.appendChild(stack);
    }

    const toast = document.createElement('div');
    toast.className = `app-toast app-toast--${variant}`;
    toast.setAttribute('data-app-toast', '');
    toast.innerHTML = `
        <button class="app-toast__close" type="button" data-dismiss-toast aria-label="Close">&times;</button>
        <div class="app-toast__eyebrow">${escapeHtml(title)}</div>
        <div class="app-toast__body">${escapeHtml(body)}</div>
    `;
    stack.appendChild(toast);

    const closeButton = toast.querySelector('[data-dismiss-toast]');
    if (closeButton) {
        closeButton.addEventListener('click', () => dismissToast(toast));
    }

    window.setTimeout(() => toast.classList.add('is-visible'), 30);
    window.setTimeout(() => dismissToast(toast), 6500);
}

function initConfirmableForms(root = document) {
    const modal = document.querySelector('[data-app-modal="confirm-action"]');

    if (!modal) {
        return;
    }

    bindConfirmModal(modal);

    root.querySelectorAll('form[data-confirm-message]:not([data-confirm-bound])').forEach((form) => {
        form.dataset.confirmBound = 'true';

        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmAccepted === 'true') {
                delete form.dataset.confirmAccepted;
                return;
            }

            event.preventDefault();
            event.stopImmediatePropagation();

            showConfirmModal(modal, {
                title: form.dataset.confirmTitle || 'Confirm action',
                message: form.dataset.confirmMessage || 'Please confirm that you want to continue.',
                confirmLabel: form.dataset.confirmLabel || 'Continue',
                cancelLabel: form.dataset.confirmCancelLabel || 'Cancel',
                variant: form.dataset.confirmVariant || 'danger',
            }).then((confirmed) => {
                if (!confirmed || !form.isConnected) {
                    return;
                }

                form.dataset.confirmAccepted = 'true';

                if (typeof form.requestSubmit === 'function') {
                    const submitter = event.submitter instanceof HTMLElement && form.contains(event.submitter)
                        ? event.submitter
                        : null;
                    form.requestSubmit(submitter || undefined);
                    return;
                }

                form.submit();
            });
        });
    });
}

function bindConfirmModal(modal) {
    if (modal.dataset.confirmModalBound === 'true') {
        return;
    }

    modal.dataset.confirmModalBound = 'true';
    modal.__confirmState = { resolve: null, lastActiveElement: null };

    const cancel = () => settleConfirmModal(modal, false);
    const confirm = () => settleConfirmModal(modal, true);

    modal.querySelectorAll('[data-close-modal], [data-confirm-cancel]').forEach((button) => {
        button.addEventListener('click', cancel);
    });

    modal.querySelector('[data-confirm-submit]')?.addEventListener('click', confirm);

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            cancel();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) {
            cancel();
        }
    });
}

function showConfirmModal(modal, options = {}) {
    const title = modal.querySelector('[data-confirm-title]');
    const message = modal.querySelector('[data-confirm-message]');
    const confirmButton = modal.querySelector('[data-confirm-submit]');
    const cancelButton = modal.querySelector('[data-confirm-cancel]');

    if (title) {
        title.textContent = options.title;
    }

    if (message) {
        message.textContent = options.message;
    }

    if (cancelButton) {
        cancelButton.textContent = options.cancelLabel;
    }

    if (confirmButton) {
        confirmButton.textContent = options.confirmLabel;
        confirmButton.classList.toggle('btn-danger', options.variant === 'danger');
        confirmButton.classList.toggle('btn-primary', options.variant !== 'danger');
    }

    if (modal.__confirmState?.resolve) {
        modal.__confirmState.resolve(false);
    }

    modal.__confirmState = {
        resolve: null,
        lastActiveElement: document.activeElement instanceof HTMLElement ? document.activeElement : null,
    };

    return new Promise((resolve) => {
        modal.__confirmState.resolve = resolve;
        openModal(modal);
        window.setTimeout(() => confirmButton?.focus(), 120);
    });
}

function settleConfirmModal(modal, confirmed) {
    const state = modal.__confirmState || {};
    const resolve = state.resolve;

    modal.__confirmState = { resolve: null, lastActiveElement: null };
    closeModal(modal);

    if (typeof resolve === 'function') {
        resolve(Boolean(confirmed));
    }

    window.setTimeout(() => {
        if (state.lastActiveElement?.isConnected) {
            state.lastActiveElement.focus();
        }
    }, 220);
}

function initLoanApprovalModal(root = document) {
    const modal = document.querySelector('[data-app-modal="loan-approval"]');

    if (!modal) {
        return;
    }

    const state = modal.__loanApprovalState || { form: null };
    modal.__loanApprovalState = state;

    if (modal.dataset.modalBound !== 'true') {
        modal.dataset.modalBound = 'true';

        const passwordInput = modal.querySelector('#loan_approval_password');
        const summary = modal.querySelector('[data-loan-approval-summary]');
        const confirmButton = modal.querySelector('[data-confirm-loan-approval]');

        const resetModal = () => {
            state.form = null;

            if (summary) {
                summary.innerHTML = '';
            }

            if (passwordInput) {
                passwordInput.value = '';
            }

            if (confirmButton) {
                confirmButton.disabled = false;
                confirmButton.textContent = 'Approve and disburse';
            }
        };

        modal.querySelectorAll('[data-close-modal]').forEach((button) => {
            button.addEventListener('click', () => {
                resetModal();
                closeModal(modal);
            });
        });

        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                resetModal();
                closeModal(modal);
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && modal.classList.contains('is-open')) {
                resetModal();
                closeModal(modal);
            }
        });

        confirmButton?.addEventListener('click', () => {
            if (!state.form || !passwordInput) {
                return;
            }

            if (passwordInput.value.trim() === '') {
                passwordInput.reportValidity();
                passwordInput.focus();
                return;
            }

            const passwordTarget = state.form.querySelector('[data-loan-approval-password-target]');

            if (passwordTarget) {
                passwordTarget.value = passwordInput.value;
            }

            confirmButton.disabled = true;
            confirmButton.textContent = 'Approving...';

            closeModal(modal);
            state.form.requestSubmit(state.form.querySelector('[data-loan-approval-submit-proxy]') || undefined);
            window.setTimeout(resetModal, 250);
        });
    }

    root.querySelectorAll('[data-open-loan-approval-modal]:not([data-loan-approval-bound])').forEach((button) => {
        button.dataset.loanApprovalBound = 'true';

        button.addEventListener('click', () => {
            const form = button.closest('form[data-loan-approval-form]');
            const summary = modal.querySelector('[data-loan-approval-summary]');
            const passwordInput = modal.querySelector('#loan_approval_password');

            if (!form || !summary) {
                return;
            }

            summary.innerHTML = buildLoanApprovalSummary(form, button);
            state.form = form;
            const passwordTarget = form.querySelector('[data-loan-approval-password-target]');

            if (passwordTarget) {
                passwordTarget.value = '';
            }

            modal.querySelector('[data-confirm-loan-approval]').disabled = false;
            modal.querySelector('[data-confirm-loan-approval]').textContent = 'Approve and disburse';
            openModal(modal);
            window.setTimeout(() => passwordInput?.focus(), 120);
        });
    });
}

function buildLoanApprovalSummary(form, triggerButton) {
    const amountApproved = form.querySelector('[name="amount_approved"]')?.value || '0';
    const interestRate = form.querySelector('[name="interest_rate"]')?.value || '0';
    const transactionCost = form.querySelector('[name="transaction_cost"]')?.value || '0';
    const approvalDate = form.querySelector('[name="approval_date"]')?.value || '';
    const dueDate = form.querySelector('[name="due_date"]')?.value || '';
    const decisionNote = form.querySelector('[name="decision_note"]')?.value || '';
    const memberName = triggerButton.dataset.memberName || 'Member';
    const requestedAmount = triggerButton.dataset.requestedAmount || '0';
    const requestNote = triggerButton.dataset.requestNote || '';

    const fields = [
        ['Member', memberName],
        ['Requested amount', formatLoanApprovalMoney(requestedAmount)],
        ['Approved amount', formatLoanApprovalMoney(amountApproved)],
        ['Interest rate', `${Number(interestRate || 0).toFixed(2)}%`],
        ['Transaction cost', formatLoanApprovalMoney(transactionCost)],
        ['Approval date', formatLoanApprovalDate(approvalDate)],
        ['Due date', dueDate !== '' ? formatLoanApprovalDate(dueDate) : 'Not set'],
    ];

    const grid = fields.map(([label, value]) => `
        <div class="loan-approval-summary-item">
            <strong>${escapeHtml(label)}</strong>
            <span>${escapeHtml(value)}</span>
        </div>
    `).join('');

    const requestNoteBlock = `
        <div class="loan-approval-summary-note">
            <strong>Member request note</strong>
            <span>${escapeHtml(requestNote.trim() !== '' ? requestNote : 'No request note provided.')}</span>
        </div>
    `;

    const decisionNoteBlock = `
        <div class="loan-approval-summary-note">
            <strong>Admin decision note</strong>
            <span>${escapeHtml(decisionNote.trim() !== '' ? decisionNote : 'No admin note provided.')}</span>
        </div>
    `;

    return `<div class="loan-approval-summary-grid">${grid}</div>${requestNoteBlock}${decisionNoteBlock}`;
}

function formatLoanApprovalMoney(value) {
    return `KES ${Number(value || 0).toLocaleString('en-KE', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })}`;
}

function formatLoanApprovalDate(value) {
    if (!value) {
        return 'Not set';
    }

    const date = new Date(`${value}T00:00:00`);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return new Intl.DateTimeFormat('en-KE', {
        timeZone: 'Africa/Nairobi',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(date);
}

function openModal(modal) {
    modal.hidden = false;
    document.body.classList.add('modal-open');
    window.requestAnimationFrame(() => modal.classList.add('is-open'));
}

function closeModal(modal) {
    modal.classList.remove('is-open');
    document.body.classList.remove('modal-open');
    window.setTimeout(() => {
        modal.hidden = true;
    }, 180);
}

function initReportExports(root = document) {
    root.querySelectorAll('[data-report-export]:not([data-export-bound])').forEach((button) => {
        button.dataset.exportBound = 'true';

        button.addEventListener('click', async () => {
            const targetId = button.dataset.exportTarget;
            const format = button.dataset.exportFormat || 'png';
            const filename = button.dataset.exportName || `report-${Date.now()}`;
            const element = document.getElementById(targetId);

            if (!element) {
                showToast({
                    variant: 'danger',
                    title: 'Export failed',
                    body: 'The visual report section could not be found.',
                });
                return;
            }

            const originalLabel = button.textContent;
            const cleanupExportSurface = prepareReportExportSurface(element);
            button.disabled = true;
            button.textContent = 'Preparing export...';

            try {
                await nextAnimationFrame();

                if (format === 'pdf') {
                    await exportElementAsPdf(element, filename);
                    showToast({
                        variant: 'success',
                        title: 'PDF ready',
                        body: 'The member summary PDF has been downloaded.',
                    });
                } else {
                    await exportElementAsPng(element, filename);
                    showToast({
                        variant: 'success',
                        title: 'PNG ready',
                        body: 'The member summary PNG has been downloaded.',
                    });
                }
            } catch (error) {
                showToast({
                    variant: 'danger',
                    title: 'Export failed',
                    body: error instanceof Error ? error.message : 'The export could not be completed.',
                });
            } finally {
                cleanupExportSurface();
                button.disabled = false;
                button.textContent = originalLabel;
            }
        });
    });
}

function initAccountingBookExports(root = document) {
    root.querySelectorAll('[data-accounting-pdf-export]:not([data-accounting-pdf-bound])').forEach((button) => {
        button.dataset.accountingPdfBound = 'true';

        button.addEventListener('click', async () => {
            const payloadId = button.dataset.exportPayloadId || '';
            const filename = button.dataset.exportName || `accounting-report-${Date.now()}`;
            const verificationEndpoint = button.dataset.verificationEndpoint || '';
            const payloadElement = payloadId !== '' ? document.getElementById(payloadId) : null;
            const payload = parseJsonAttribute(payloadElement?.textContent || '');

            if (!payloadElement || !payload || typeof payload !== 'object' || Array.isArray(payload) || verificationEndpoint === '') {
                showToast({
                    variant: 'danger',
                    title: 'Export failed',
                    body: 'The accounting report data could not be prepared.',
                });
                return;
            }

            const originalLabel = button.textContent;
            button.disabled = true;
            button.textContent = 'Preparing PDF...';

            try {
                const verification = await issueDocumentVerification(verificationEndpoint, payload);
                await exportAccountingBookPdf({
                    ...payload,
                    verification,
                }, filename);
                showToast({
                    variant: 'success',
                    title: 'PDF ready',
                    body: `${String(payload.title || 'The accounting report')} PDF has been downloaded.`,
                });
            } catch (error) {
                showToast({
                    variant: 'danger',
                    title: 'Export failed',
                    body: error instanceof Error ? error.message : 'The PDF export could not be completed.',
                });
            } finally {
                button.disabled = false;
                button.textContent = originalLabel;
            }
        });
    });
}

function initMemberStatementExportModal(root = document) {
    const modal = document.querySelector('[data-app-modal="member-statement-export"]');

    if (!modal) {
        return;
    }

    const state = modal.__memberStatementExportState || {
        endpoint: '',
        verificationEndpoint: '',
        exportName: '',
    };
    modal.__memberStatementExportState = state;

    const form = modal.querySelector('[data-member-statement-export-form]');
    const summary = modal.querySelector('[data-member-statement-export-summary]');
    const fromInput = modal.querySelector('#member_statement_date_from');
    const toInput = modal.querySelector('#member_statement_date_to');
    const allTimeInput = modal.querySelector('#member_statement_all_time');
    const submitButton = modal.querySelector('[data-member-statement-export-submit]');

    const syncDateInputState = () => {
        const disabled = allTimeInput?.checked === true;

        if (fromInput) {
            fromInput.disabled = disabled;
        }

        if (toInput) {
            toInput.disabled = disabled;
        }
    };

    if (modal.dataset.modalBound !== 'true') {
        modal.dataset.modalBound = 'true';

        allTimeInput?.addEventListener('change', syncDateInputState);

        modal.querySelectorAll('[data-close-modal]').forEach((button) => {
            button.addEventListener('click', () => closeModal(modal));
        });

        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeModal(modal);
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && modal.classList.contains('is-open')) {
                closeModal(modal);
            }
        });

        submitButton?.addEventListener('click', async () => {
            if (!state.endpoint || !state.verificationEndpoint) {
                showToast({
                    variant: 'danger',
                    title: 'Export failed',
                    body: 'The member statement export endpoint is not available.',
                });
                return;
            }

            if (allTimeInput?.checked !== true) {
                if (!fromInput?.value || !toInput?.value) {
                    showToast({
                        variant: 'warning',
                        title: 'Select period',
                        body: 'Choose both the from and to dates, or switch to all time.',
                    });
                    return;
                }

                if (toInput.value < fromInput.value) {
                    showToast({
                        variant: 'warning',
                        title: 'Invalid period',
                        body: 'The end date cannot be earlier than the start date.',
                    });
                    return;
                }
            }

            const originalLabel = submitButton.textContent;
            submitButton.disabled = true;
            submitButton.textContent = 'Preparing PDF...';

            try {
                const payload = await fetchMemberStatementExportPayload(state.endpoint, {
                    allTime: allTimeInput?.checked === true,
                    dateFrom: fromInput?.value || '',
                    dateTo: toInput?.value || '',
                });
                const verification = await issueDocumentVerification(state.verificationEndpoint, payload);
                const filename = payload?.export_name || state.exportName || `member-statement-${Date.now()}`;

                await exportAccountingBookPdf({
                    ...payload,
                    verification,
                }, filename);

                closeModal(modal);
                showToast({
                    variant: 'success',
                    title: 'PDF ready',
                    body: `${String(payload.title || 'Member statement')} PDF has been downloaded.`,
                });
            } catch (error) {
                showToast({
                    variant: 'danger',
                    title: 'Export failed',
                    body: error instanceof Error ? error.message : 'The member statement PDF could not be prepared.',
                });
            } finally {
                submitButton.disabled = false;
                submitButton.textContent = originalLabel;
            }
        });
    }

    root.querySelectorAll('[data-open-member-statement-modal]:not([data-member-statement-bound])').forEach((button) => {
        button.dataset.memberStatementBound = 'true';

        button.addEventListener('click', () => {
            state.endpoint = button.dataset.statementEndpoint || '';
            state.verificationEndpoint = button.dataset.verificationEndpoint || '';
            state.exportName = button.dataset.exportName || '';

            if (summary) {
                summary.innerHTML = `
                    <strong>${escapeHtml(button.dataset.memberName || 'Member')}</strong>
                    <span>${escapeHtml(button.dataset.memberStatus || 'Active member')}</span>
                `;
            }

            if (fromInput) {
                fromInput.value = button.dataset.statementDefaultFrom || button.dataset.statementDefaultTo || '';
            }

            if (toInput) {
                toInput.value = button.dataset.statementDefaultTo || '';
            }

            if (allTimeInput) {
                allTimeInput.checked = true;
            }

            syncDateInputState();
            openModal(modal);
            window.setTimeout(() => {
                if (allTimeInput?.checked === true) {
                    allTimeInput.focus();
                    return;
                }

                fromInput?.focus();
            }, 120);
        });
    });
}

async function issueDocumentVerification(endpoint, payload) {
    const response = await fetch(endpoint, {
        method: 'POST',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(buildDocumentVerificationRequestPayload(payload)),
    });

    const responseJson = await safeParseJsonResponse(response);

    if (!response.ok) {
        throw new Error(String(responseJson?.message || `Verification request failed with status ${response.status}.`));
    }

    const issued = responseJson?.data;

    if (!issued?.verification_url || !issued?.verification_code) {
        throw new Error('The verification record was created, but the response was incomplete.');
    }

    return {
        ...issued,
        qr_data_url: await renderVerificationQrCode(issued.verification_url),
    };
}

async function fetchMemberStatementExportPayload(endpoint, { allTime = false, dateFrom = '', dateTo = '' } = {}) {
    const requestUrl = new URL(endpoint, window.location.href);

    if (allTime) {
        requestUrl.searchParams.set('all_time', '1');
    } else {
        requestUrl.searchParams.set('all_time', '0');
        requestUrl.searchParams.set('date_from', dateFrom);
        requestUrl.searchParams.set('date_to', dateTo);
    }

    const response = await fetch(requestUrl.toString(), {
        method: 'GET',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });

    const responseJson = await safeParseJsonResponse(response);

    if (!response.ok) {
        throw new Error(String(responseJson?.message || `Statement request failed with status ${response.status}.`));
    }

    if (!responseJson?.data || typeof responseJson.data !== 'object') {
        throw new Error('The member statement data was not returned by the server.');
    }

    return responseJson.data;
}

function buildDocumentVerificationRequestPayload(payload) {
    return {
        report_type: payload?.report_type || '',
        title: payload?.title || '',
        subtitle: payload?.subtitle || '',
        generated_on: payload?.generated_on || '',
        as_at: payload?.as_at || '',
        period_from: payload?.period_from || '',
        period_to: payload?.period_to || '',
        all_time: payload?.all_time ? 1 : 0,
        status: payload?.status || '',
        chama_name: payload?.chama_name || '',
        member_name: payload?.member_name || '',
        filters: payload?.filters || {},
        summary: payload?.summary || {},
    };
}

async function safeParseJsonResponse(response) {
    try {
        return await response.json();
    } catch (error) {
        return null;
    }
}

async function renderVerificationQrCode(value) {
    await loadScript(appAssetUrl('js/vendor/qrcode.bundle.js'));

    if (typeof window.QRCode?.toDataURL !== 'function') {
        throw new Error('The QR code library could not be loaded.');
    }

    return window.QRCode.toDataURL(value, {
        margin: 1,
        width: 180,
        color: {
            dark: '#0f172a',
            light: '#FFFFFFFF',
        },
    });
}

function prepareReportExportSurface(element) {
    if (!element) {
        return () => {};
    }

    const exportDateNodes = Array.from(element.querySelectorAll('[data-export-date]'));

    if (!exportDateNodes.length) {
        return () => {};
    }

    const formatter = new Intl.DateTimeFormat('en-KE', {
        timeZone: 'Africa/Nairobi',
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    });
    const label = formatter.format(new Date());
    const previousValues = exportDateNodes.map((node) => node.textContent);

    exportDateNodes.forEach((node) => {
        node.textContent = label;
    });

    return () => {
        exportDateNodes.forEach((node, index) => {
            node.textContent = previousValues[index] ?? '';
        });
    };
}

function nextAnimationFrame() {
    return new Promise((resolve) => window.requestAnimationFrame(() => resolve()));
}

function initAutoSubmitForms(root = document) {
    root.querySelectorAll('[data-auto-submit-form]:not([data-auto-submit-bound])').forEach((form) => {
        form.dataset.autoSubmitBound = 'true';
        let inputTimer = null;
        const controls = form.querySelectorAll('select, input[data-auto-submit], textarea[data-auto-submit]');

        controls.forEach((control) => {
            const tagName = control.tagName.toLowerCase();
            const type = (control.getAttribute('type') || '').toLowerCase();
            const shouldDebounce = tagName === 'input' && ['search', 'text'].includes(type);

            control.addEventListener('change', () => {
                if (inputTimer) {
                    window.clearTimeout(inputTimer);
                    inputTimer = null;
                }

                submitAutoSubmitForm(form);
            });

            if (shouldDebounce) {
                control.addEventListener('input', () => {
                    if (inputTimer) {
                        window.clearTimeout(inputTimer);
                    }

                    inputTimer = window.setTimeout(() => {
                        submitAutoSubmitForm(form);
                    }, 350);
                });
            }
        });
    });
}

function initSingleSubmitForms(root = document) {
    root.querySelectorAll('form:not([data-submit-once-bound])').forEach((form) => {
        const method = (form.getAttribute('method') || 'GET').toUpperCase();

        if (method === 'GET') {
            return;
        }

        form.dataset.submitOnceBound = 'true';

        form.addEventListener('submit', (event) => {
            if (form.dataset.submitLocked === 'true') {
                event.preventDefault();
                return;
            }

            form.dataset.submitLocked = 'true';
            setFormSubmitLock(form, true, event.submitter instanceof HTMLElement ? event.submitter : null);
        });
    });
}

function initAsyncLiveForms(root = document) {
    root.querySelectorAll('[data-async-live-form]:not([data-async-live-bound])').forEach((form) => {
        form.dataset.asyncLiveBound = 'true';

        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            const submitButton = event.submitter instanceof HTMLButtonElement
                ? event.submitter
                : form.querySelector('button[type="submit"]');
            setFormSubmitLock(form, true, submitButton);

            try {
                const ok = await submitAsyncLiveForm(form);

                if (!ok) {
                    form.submit();
                }
            } finally {
                if (form.isConnected) {
                    form.dataset.submitLocked = 'false';
                    setFormSubmitLock(form, false);
                }
            }
        });
    });
}

function setFormSubmitLock(form, locked, activeSubmitter = null) {
    const submitButtons = form.querySelectorAll('button[type="submit"], input[type="submit"]');

    submitButtons.forEach((button) => {
        const isInputSubmit = button.tagName === 'INPUT';

        if (!button.dataset.originalLabel) {
            button.dataset.originalLabel = isInputSubmit ? (button.value || '') : (button.textContent || '');
        }

        if (locked) {
            button.disabled = true;

            if (activeSubmitter && button === activeSubmitter) {
                const loadingLabel = button.dataset.loadingLabel || 'Working...';

                if (isInputSubmit) {
                    button.value = loadingLabel;
                } else {
                    button.textContent = loadingLabel;
                }
            }

            return;
        }

        button.disabled = false;
        const originalLabel = button.dataset.originalLabel || '';

        if (isInputSubmit) {
            button.value = originalLabel;
        } else {
            button.textContent = originalLabel;
        }
    });
}

function submitAutoSubmitForm(form) {
    const method = (form.getAttribute('method') || 'GET').toUpperCase();

    if (method !== 'GET') {
        form.requestSubmit();
        return;
    }

    const region = document.querySelector('[data-live-sync-region]');

    if (!region) {
        form.requestSubmit();
        return;
    }

    const action = form.getAttribute('action') || window.location.href;
    const targetUrl = new URL(action, window.location.href);
    const formData = new FormData(form);

    targetUrl.search = '';

    for (const [key, value] of formData.entries()) {
        if (String(value).trim() === '') {
            continue;
        }

        targetUrl.searchParams.set(key, String(value));
    }

    pauseLiveSync(1500);
    loadPageIntoLiveRegion(targetUrl.toString(), {
        updateHistory: true,
        includeAlerts: false,
        liveRequest: false,
    }).catch(() => {
        window.location.href = targetUrl.toString();
    });
}

function initFormDirtyTracking(root = document) {
    root.querySelectorAll('form:not([data-live-track-bound])').forEach((form) => {
        form.dataset.liveTrackBound = 'true';
        form.dataset.liveDirty = 'false';

        const markDirty = () => {
            form.dataset.liveDirty = 'true';
        };

        form.querySelectorAll('input, textarea, select').forEach((control) => {
            control.addEventListener('input', markDirty);
            control.addEventListener('change', markDirty);
        });

        form.addEventListener('reset', () => {
            window.setTimeout(() => {
                form.dataset.liveDirty = 'false';
            }, 0);
        });

        form.addEventListener('submit', () => {
            form.dataset.liveDirty = 'false';
            pauseLiveSync(5000);
        });
    });
}

function initLiveSync() {
    const region = document.querySelector('[data-live-sync-region]');

    if (!region || region.dataset.liveSyncBound === 'true') {
        return;
    }

    region.dataset.liveSyncBound = 'true';
    const interval = Math.max(2000, Number(region.dataset.liveSyncInterval || '4000'));

    liveSyncState.timer = window.setInterval(() => {
        performLiveSync(region);
    }, interval);

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            performLiveSync(region);
        }
    });

    window.addEventListener('focus', () => {
        performLiveSync(region);
    });

    setLiveSyncIndicator('live', 'Live');
}

function pauseLiveSync(durationMs = 4000) {
    liveSyncState.pausedUntil = Date.now() + Math.max(0, durationMs);
}

async function performLiveSync(region) {
    if (!region || !region.isConnected || liveSyncState.inFlight) {
        return;
    }

    if (document.hidden) {
        setLiveSyncIndicator('paused', 'Paused');
        return;
    }

    if (Date.now() < liveSyncState.pausedUntil || hasBlockingUi(region)) {
        setLiveSyncIndicator('paused', 'Paused');
        return;
    }

    await loadPageIntoLiveRegion(window.location.href, {
        updateHistory: false,
        includeAlerts: false,
        liveRequest: true,
    });
}

function hasBlockingUi(region) {
    if (document.body.classList.contains('modal-open') || document.querySelector('.app-modal.is-open')) {
        return true;
    }

    if (document.querySelector('.dropdown-menu.show')) {
        return true;
    }

    if (region.querySelector('.collapse.show')) {
        return true;
    }

    const activeElement = document.activeElement;

    if (activeElement && region.contains(activeElement) && (
        activeElement.matches('input, textarea, select, [contenteditable="true"]')
        || activeElement.closest('form')
    )) {
        return true;
    }

    return Boolean(region.querySelector('form[data-live-dirty="true"]'));
}

function captureFocusSnapshot(region) {
    const activeElement = document.activeElement;

    if (!activeElement || !region.contains(activeElement) || !activeElement.id) {
        return null;
    }

    return {
        id: activeElement.id,
        selectionStart: typeof activeElement.selectionStart === 'number' ? activeElement.selectionStart : null,
        selectionEnd: typeof activeElement.selectionEnd === 'number' ? activeElement.selectionEnd : null,
    };
}

function restoreFocusSnapshot(region, snapshot) {
    if (!snapshot || !snapshot.id) {
        return;
    }

    const nextElement = region.querySelector(`#${CSS.escape(snapshot.id)}`);

    if (!nextElement) {
        return;
    }

    nextElement.focus({ preventScroll: true });

    if (typeof snapshot.selectionStart === 'number' && typeof nextElement.setSelectionRange === 'function') {
        nextElement.setSelectionRange(snapshot.selectionStart, snapshot.selectionEnd ?? snapshot.selectionStart);
    }
}

function captureUiStateSnapshot(region) {
    return {
        windowScrollX: window.scrollX || window.pageXOffset || 0,
        windowScrollY: window.scrollY || window.pageYOffset || 0,
        tableScrollPositions: Array.from(region.querySelectorAll('.table-responsive')).map((element, index) => ({
            index,
            left: element.scrollLeft,
            top: element.scrollTop,
        })),
        openCollapseIds: Array.from(region.querySelectorAll('.collapse.show[id]')).map((element) => element.id),
    };
}

function restoreUiStateSnapshot(region, snapshot) {
    if (!snapshot) {
        return;
    }

    restoreOpenCollapses(region, snapshot.openCollapseIds || []);
    restoreTableScrollPositions(region, snapshot.tableScrollPositions || []);

    if (typeof snapshot.windowScrollX === 'number' && typeof snapshot.windowScrollY === 'number') {
        window.scrollTo(snapshot.windowScrollX, snapshot.windowScrollY);
    }

    window.requestAnimationFrame(() => {
        restoreTableScrollPositions(region, snapshot.tableScrollPositions || []);

        if (typeof snapshot.windowScrollX === 'number' && typeof snapshot.windowScrollY === 'number') {
            window.scrollTo(snapshot.windowScrollX, snapshot.windowScrollY);
        }
    });
}

function restoreTableScrollPositions(region, positions) {
    if (!Array.isArray(positions) || positions.length === 0) {
        return;
    }

    const containers = region.querySelectorAll('.table-responsive');

    positions.forEach((position) => {
        const container = containers[position.index];

        if (!container) {
            return;
        }

        container.scrollLeft = position.left || 0;
        container.scrollTop = position.top || 0;
    });
}

function restoreOpenCollapses(region, collapseIds) {
    if (!Array.isArray(collapseIds) || collapseIds.length === 0) {
        return;
    }

    collapseIds.forEach((id) => {
        if (!id) {
            return;
        }

        const collapseElement = region.querySelector(`#${CSS.escape(id)}.collapse`);

        if (!collapseElement) {
            return;
        }

        if (window.bootstrap?.Collapse?.getOrCreateInstance) {
            window.bootstrap.Collapse.getOrCreateInstance(collapseElement, { toggle: false }).show();
        } else {
            collapseElement.classList.add('show');
        }

        region.querySelectorAll('[data-bs-toggle="collapse"]').forEach((toggle) => {
            const target = toggle.getAttribute('data-bs-target') || toggle.getAttribute('href') || '';

            if (target !== `#${id}`) {
                return;
            }

            toggle.classList.remove('collapsed');
            toggle.setAttribute('aria-expanded', 'true');
        });
    });
}

async function submitAsyncLiveForm(form) {
    const action = form.getAttribute('action') || window.location.href;
    const method = (form.getAttribute('method') || 'POST').toUpperCase();
    const formData = new FormData(form);

    pauseLiveSync(2500);
    setLiveSyncIndicator('syncing', 'Syncing');

    const response = await fetch(action, {
        method,
        credentials: 'same-origin',
        cache: 'no-store',
        body: formData,
        headers: {
            'Accept': 'text/html',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });

    if (!response.ok && !response.redirected) {
        throw new Error(`Request failed with status ${response.status}.`);
    }

    const html = await response.text();
    const nextDocument = new DOMParser().parseFromString(html, 'text/html');

    const applied = applyLiveDocument(nextDocument, {
        updateHistory: false,
        includeAlerts: true,
    });

    setLiveSyncIndicator(applied ? 'live' : 'error', applied ? 'Live' : 'Retrying');

    return applied;
}

async function loadPageIntoLiveRegion(targetUrl, { updateHistory = false, includeAlerts = false, liveRequest = false } = {}) {
    if (liveSyncState.inFlight) {
        return false;
    }

    const requestUrl = new URL(targetUrl, window.location.href);

    if (liveRequest) {
        requestUrl.searchParams.set(LIVE_SYNC_QUERY_PARAM, String(Date.now()));
    } else {
        requestUrl.searchParams.delete(LIVE_SYNC_QUERY_PARAM);
    }

    liveSyncState.inFlight = true;
    setLiveSyncIndicator('syncing', 'Syncing');

    try {
        const response = await fetch(requestUrl.toString(), {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'Accept': 'text/html',
                'X-Live-Sync': liveRequest ? '1' : '0',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (response.redirected && response.url) {
            const redirectedDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
            const appliedRedirect = applyLiveDocument(redirectedDocument, {
                updateHistory,
                includeAlerts,
                responseUrl: response.url,
            });

            if (!appliedRedirect) {
                window.location.href = response.url;
            }

            setLiveSyncIndicator('live', 'Live');
            return appliedRedirect;
        }

        if (!response.ok) {
            throw new Error(`Live sync failed with status ${response.status}.`);
        }

        const html = await response.text();
        const nextDocument = new DOMParser().parseFromString(html, 'text/html');
        const applied = applyLiveDocument(nextDocument, {
            updateHistory,
            includeAlerts,
            responseUrl: response.url,
        });

        setLiveSyncIndicator('live', 'Live');
        return applied;
    } catch (error) {
        setLiveSyncIndicator('error', 'Retrying');
        throw error;
    } finally {
        liveSyncState.inFlight = false;
    }
}

function applyLiveDocument(nextDocument, { updateHistory = false, includeAlerts = false, responseUrl = '' } = {}) {
    const region = document.querySelector('[data-live-sync-region]');
    const nextRegion = nextDocument.querySelector('[data-live-sync-region]');

    if (!region || !nextRegion) {
        return false;
    }

    const focusSnapshot = captureFocusSnapshot(region);
    const uiStateSnapshot = captureUiStateSnapshot(region);

    if (nextRegion.innerHTML !== region.innerHTML) {
        region.innerHTML = nextRegion.innerHTML;
    }

    if (includeAlerts) {
        replaceAlertStack(nextDocument);
    }

    document.title = nextDocument.title || document.title;

    if (updateHistory && responseUrl !== '') {
        const nextUrl = new URL(responseUrl, window.location.href);
        nextUrl.searchParams.delete(LIVE_SYNC_QUERY_PARAM);
        window.history.replaceState({}, '', `${nextUrl.pathname}${nextUrl.search}${nextUrl.hash}`);
    }

    bootPageInteractions(document);
    restoreFocusSnapshot(region, focusSnapshot);
    restoreUiStateSnapshot(region, uiStateSnapshot);

    return true;
}

function replaceAlertStack(nextDocument) {
    const content = document.querySelector('.app-content');
    const region = document.querySelector('[data-live-sync-region]');

    if (!content || !region) {
        return;
    }

    content.querySelectorAll(':scope > [data-toast-stack]:not([data-toast-stack-runtime])').forEach((stack) => stack.remove());

    const nextStack = nextDocument.querySelector('.app-content > [data-toast-stack]');

    if (!nextStack) {
        return;
    }

    content.insertBefore(nextStack.cloneNode(true), region);
}

function setLiveSyncIndicator(state = 'live', label = 'Live') {
    return;
}

async function initCharts(root = document) {
    const chartNodes = root.querySelectorAll('[data-app-chart]:not([data-chart-bound])');

    cleanupDisconnectedCharts();

    if (!chartNodes.length) {
        return;
    }

    try {
        await loadScript('https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js');
    } catch (error) {
        showToast({
            variant: 'warning',
            title: 'Charts unavailable',
            body: 'The chart library could not be loaded, so the visual panels were skipped.',
        });
        return;
    }

    if (typeof window.echarts?.init !== 'function') {
        return;
    }

    ensureChartResizeHandling();

    chartNodes.forEach((node) => {
        const payload = parseJsonAttribute(node.dataset.chartPayload);
        const config = buildChartConfig(node.dataset.chartKind || '', payload);

        if (!config) {
            return;
        }

        const chart = window.echarts.getInstanceByDom(node) || window.echarts.init(node, null, { renderer: 'canvas' });
        node.dataset.chartBound = 'true';
        chart.setOption(config, true);
        chart.resize();
        appCharts.add(chart);

        if (chartResizeObserver) {
            chartResizeObserver.observe(node);
        }
    });
}

function ensureChartResizeHandling() {
    if (!chartResizeListenerBound) {
        window.addEventListener('resize', () => resizeAppCharts());
        chartResizeListenerBound = true;
    }

    if (!chartResizeObserver && typeof window.ResizeObserver === 'function') {
        chartResizeObserver = new window.ResizeObserver((entries) => {
            entries.forEach((entry) => {
                const chart = window.echarts?.getInstanceByDom(entry.target);

                if (chart) {
                    chart.resize();
                }
            });
        });
    }
}

function cleanupDisconnectedCharts() {
    appCharts.forEach((chart) => {
        const dom = typeof chart.getDom === 'function' ? chart.getDom() : null;

        if (dom && dom.isConnected) {
            return;
        }

        if (dom && chartResizeObserver) {
            try {
                chartResizeObserver.unobserve(dom);
            } catch (error) {
                // Ignore observer cleanup issues during DOM replacement.
            }
        }

        try {
            chart.dispose();
        } catch (error) {
            // Ignore disposal issues for already-destroyed charts.
        }

        appCharts.delete(chart);
    });
}

function resizeAppCharts() {
    cleanupDisconnectedCharts();

    appCharts.forEach((chart) => {
        try {
            chart.resize();
        } catch (error) {
            // Ignore resize issues on charts that are mid-refresh.
        }
    });
}

async function exportElementAsPng(element, filename) {
    const canvas = await renderElementToCanvas(element);
    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));

    if (!blob) {
        throw new Error('The PNG file could not be generated.');
    }

    downloadBlob(blob, `${filename}.png`);
}

async function exportElementAsPdf(element, filename) {
    await loadScript(appAssetUrl('js/vendor/jspdf.umd.min.js'));
    const canvas = await renderElementToCanvas(element);
    const imageData = canvas.toDataURL('image/png', 1);
    const { jsPDF } = window.jspdf || {};

    if (!jsPDF) {
        throw new Error('The PDF library could not be loaded.');
    }

    const orientation = canvas.width > canvas.height ? 'landscape' : 'portrait';
    const pdf = new jsPDF({
        orientation,
        unit: 'mm',
        format: 'a4',
    });

    const pageWidth = pdf.internal.pageSize.getWidth();
    const pageHeight = pdf.internal.pageSize.getHeight();
    const ratio = Math.min(pageWidth / canvas.width, pageHeight / canvas.height);
    const width = canvas.width * ratio;
    const height = canvas.height * ratio;
    const x = (pageWidth - width) / 2;
    const y = 10;

    pdf.setFillColor(255, 255, 255);
    pdf.rect(0, 0, pageWidth, pageHeight, 'F');
    pdf.addImage(imageData, 'PNG', x, y, width, height, undefined, 'FAST');
    pdf.save(`${filename}.pdf`);
}

async function exportAccountingBookPdf(payload, filename) {
    await loadScript(appAssetUrl('js/vendor/jspdf.umd.min.js'));
    await loadScript(appAssetUrl('js/vendor/jspdf.plugin.autotable.min.js'));

    const { jsPDF } = window.jspdf || {};

    if (!jsPDF) {
        throw new Error('The PDF library could not be loaded.');
    }

    const pdf = new jsPDF({
        orientation: inferAccountingPdfOrientation(payload),
        unit: 'mm',
        format: 'a4',
        compress: true,
    });

    if (typeof pdf.autoTable !== 'function') {
        throw new Error('The PDF table plugin could not be loaded.');
    }

    pdf.setProperties({
        title: normalizePdfText(payload?.title, 'Accounting report'),
        subject: normalizePdfText(payload?.subtitle, 'Accounting book export'),
        author: 'Chama Manager',
        creator: 'Chama Manager',
    });

    renderAccountingBookPdf(pdf, payload);
    appendAccountingPdfFooters(pdf, payload);
    pdf.save(`${filename}.pdf`);
}

function inferAccountingPdfOrientation(payload) {
    if (payload?.orientation === 'portrait' || payload?.orientation === 'landscape') {
        return payload.orientation;
    }

    return payload?.report_type === 'balance_sheet' ? 'portrait' : 'landscape';
}

function renderAccountingBookPdf(pdf, payload) {
    switch (payload?.report_type) {
        case 'balance_sheet':
            renderBalanceSheetPdf(pdf, payload);
            return;
        case 'ledger':
            renderLedgerPdf(pdf, payload);
            return;
        case 'cashbook':
            renderCashbookPdf(pdf, payload);
            return;
        case 'member_statement':
            renderMemberStatementPdf(pdf, payload);
            return;
        default:
            throw new Error('This accounting report format is not supported yet.');
    }
}

function renderBalanceSheetPdf(pdf, payload) {
    const totals = payload?.totals || {};
    let cursorY = renderAccountingPdfHeader(pdf, payload);

    cursorY = renderAccountingSectionTitle(pdf, 'Report Details', cursorY);
    cursorY = renderAccountingMetaTable(pdf, [
        ['Verification code', normalizePdfText(payload?.verification?.verification_code)],
        ['Prepared on', formatPdfDate(payload?.generated_on)],
        ['As at', formatPdfDate(payload?.as_at)],
        ['Policy cutover date', formatPdfDate(payload?.cutover_date)],
        ['Balance status', normalizePdfText(payload?.status)],
    ], cursorY);

    cursorY = renderAccountingStatementSection(
        pdf,
        'Assets',
        Array.isArray(payload?.assets) ? payload.assets : [],
        'Total assets',
        totals.assets ?? 0,
        cursorY
    );
    cursorY = renderAccountingStatementSection(
        pdf,
        'Liabilities',
        Array.isArray(payload?.liabilities) ? payload.liabilities : [],
        'Total liabilities',
        totals.liabilities ?? 0,
        cursorY
    );
    cursorY = renderAccountingStatementSection(
        pdf,
        'Equity',
        Array.isArray(payload?.equity) ? payload.equity : [],
        'Total equity',
        totals.equity ?? 0,
        cursorY
    );

    cursorY = renderAccountingSectionTitle(pdf, 'Balance Check', cursorY);
    cursorY = renderAccountingMetaTable(pdf, [
        ['Total assets', formatPdfMoney(totals.assets ?? 0)],
        ['Total liabilities and equity', formatPdfMoney(totals.liabilities_and_equity ?? 0)],
        ['Difference', formatPdfMoney(totals.difference ?? 0)],
    ], cursorY);

    if (Array.isArray(payload?.memorandum) && payload.memorandum.length) {
        renderAccountingStatementSection(
            pdf,
            'Memorandum Items',
            payload.memorandum,
            null,
            null,
            cursorY
        );
    }
}

function renderLedgerPdf(pdf, payload) {
    const summary = payload?.summary || {};
    let cursorY = renderAccountingPdfHeader(pdf, payload);

    cursorY = renderAccountingSectionTitle(pdf, 'Ledger Filters And Totals', cursorY);
    cursorY = renderAccountingMetaTable(pdf, [
        ['Verification code', normalizePdfText(payload?.verification?.verification_code)],
        ['Prepared on', formatPdfDate(payload?.generated_on)],
        ['Member filter', normalizePdfText(payload?.filters?.member, 'All members')],
        ['Transaction type filter', normalizePdfText(payload?.filters?.type, 'All transaction types')],
        ['Entries listed', formatPdfCount(summary.transaction_count ?? 0)],
        ['Balance before first listed entry', formatPdfMoney(summary.opening_balance ?? 0)],
        ['Total debits', formatPdfMoney(summary.total_debits ?? 0)],
        ['Total credits', formatPdfMoney(summary.total_credits ?? 0)],
        ['Transaction costs', formatPdfMoney(summary.total_transaction_cost ?? 0)],
        ['Balance after last listed entry', formatPdfMoney(summary.closing_balance ?? 0)],
    ], cursorY);

    cursorY = renderAccountingSectionTitle(pdf, 'Ledger Entries', cursorY);

    pdf.autoTable({
        startY: cursorY,
        margin: buildAccountingPdfMargins(),
        head: [[
            'Date',
            'Particulars',
            'Member',
            'Reference',
            'Debit (KES)',
            'Credit (KES)',
            'Cost (KES)',
            'Balance (KES)',
            'Type',
        ]],
        body: buildLedgerPdfBodyRows(payload),
        foot: (summary.transaction_count ?? 0) > 0
            ? [[
                '',
                'Totals',
                '',
                '',
                formatPdfAmount(summary.total_debits ?? 0),
                formatPdfAmount(summary.total_credits ?? 0),
                formatPdfAmount(summary.total_transaction_cost ?? 0),
                formatPdfAmount(summary.closing_balance ?? 0),
                '',
            ]]
            : undefined,
        theme: 'grid',
        styles: buildAccountingPdfTableStyles({
            fontSize: 8.1,
            cellPadding: 2.1,
        }),
        headStyles: buildAccountingPdfHeadStyles(),
        footStyles: buildAccountingPdfFootStyles(),
        bodyStyles: {
            valign: 'middle',
        },
        columnStyles: {
            0: { cellWidth: 20 },
            1: { cellWidth: 53 },
            2: { cellWidth: 33 },
            3: { cellWidth: 27 },
            4: { cellWidth: 22, halign: 'right' },
            5: { cellWidth: 22, halign: 'right' },
            6: { cellWidth: 18, halign: 'right' },
            7: { cellWidth: 24, halign: 'right' },
            8: { cellWidth: 28 },
        },
        rowPageBreak: 'avoid',
    });
}

function renderCashbookPdf(pdf, payload) {
    const summary = payload?.summary || {};
    let cursorY = renderAccountingPdfHeader(pdf, payload);

    cursorY = renderAccountingSectionTitle(pdf, 'Cash Book Scope And Totals', cursorY);
    cursorY = renderAccountingMetaTable(pdf, [
        ['Verification code', normalizePdfText(payload?.verification?.verification_code)],
        ['Prepared on', formatPdfDate(payload?.generated_on)],
        ['Period', `${formatPdfDate(payload?.period_from)} to ${formatPdfDate(payload?.period_to)}`],
        ['Member filter', normalizePdfText(payload?.filters?.member, 'All members')],
        ['Transaction type filter', normalizePdfText(payload?.filters?.type, 'All types')],
        ['Payment method filter', normalizePdfText(payload?.filters?.payment_method, 'All methods')],
        ['Entries in period', formatPdfCount(summary.transaction_count ?? 0)],
        ['Opening balance', formatPdfMoney(summary.opening_balance ?? 0)],
        ['Total receipts', formatPdfMoney(summary.total_receipts ?? 0)],
        ['Total payments', formatPdfMoney(summary.total_payments ?? 0)],
        ['Transaction costs', formatPdfMoney(summary.total_transaction_cost ?? 0)],
        ['Closing balance', formatPdfMoney(summary.closing_balance ?? 0)],
    ], cursorY);

    cursorY = renderAccountingSectionTitle(pdf, 'Cash Book Entries', cursorY);

    pdf.autoTable({
        startY: cursorY,
        margin: buildAccountingPdfMargins(),
        head: [[
            'Date',
            'Particulars',
            'Reference',
            'Receipt (KES)',
            'Payment (KES)',
            'Cost (KES)',
            'Balance (KES)',
            'Source',
        ]],
        body: buildCashbookPdfBodyRows(payload),
        foot: [[
            '',
            'Totals for selected period',
            '',
            formatPdfAmount(summary.total_receipts ?? 0),
            formatPdfAmount(summary.total_payments ?? 0),
            formatPdfAmount(summary.total_transaction_cost ?? 0),
            formatPdfAmount(summary.closing_balance ?? 0),
            '',
        ]],
        theme: 'grid',
        styles: buildAccountingPdfTableStyles({
            fontSize: 8.2,
            cellPadding: 2.2,
        }),
        headStyles: buildAccountingPdfHeadStyles(),
        footStyles: buildAccountingPdfFootStyles(),
        bodyStyles: {
            valign: 'middle',
        },
        columnStyles: {
            0: { cellWidth: 22 },
            1: { cellWidth: 67 },
            2: { cellWidth: 28 },
            3: { cellWidth: 22, halign: 'right' },
            4: { cellWidth: 22, halign: 'right' },
            5: { cellWidth: 18, halign: 'right' },
            6: { cellWidth: 24, halign: 'right' },
            7: { cellWidth: 28 },
        },
        rowPageBreak: 'avoid',
    });
}

function renderMemberStatementPdf(pdf, payload) {
    const summary = payload?.summary || {};
    let cursorY = renderAccountingPdfHeader(pdf, payload);

    cursorY = renderAccountingSectionTitle(pdf, 'Statement Scope And Snapshot', cursorY);
    cursorY = renderAccountingMetaTable(pdf, [
        ['Verification code', normalizePdfText(payload?.verification?.verification_code)],
        ['Prepared on', formatPdfDate(payload?.generated_on)],
        ['Member', normalizePdfText(payload?.member_name, 'Member')],
        ['Period', payload?.all_time
            ? 'All time'
            : `${formatPdfDate(payload?.period_from)} to ${formatPdfDate(payload?.period_to)}`],
        ['Member joined', formatPdfDate(payload?.member_joined_at)],
        ['Entries', formatPdfCount(summary.entries ?? 0)],
        ['Paid in', formatPdfMoney(summary.paid_in ?? 0)],
        ['Paid out', formatPdfMoney(summary.paid_out ?? 0)],
        ['Interest booked', formatPdfMoney(summary.interest ?? 0)],
        ['Savings balance', formatPdfMoney(summary.savings_balance ?? 0)],
        ['Amount due', formatPdfMoney(summary.due_outstanding_amount ?? 0)],
        ['Loan balance', formatPdfMoney(summary.loan_outstanding_amount ?? 0)],
        ['Net member position', formatPdfMoney(summary.net_member_position ?? 0)],
    ], cursorY);

    cursorY = renderAccountingSectionTitle(pdf, 'Statement Entries', cursorY);

    pdf.autoTable({
        startY: cursorY,
        margin: buildAccountingPdfMargins(),
        head: [[
            'Date',
            'Entry',
            'Reference',
            'Paid In (KES)',
            'Paid Out (KES)',
            'Interest (KES)',
            'Allocation',
            'Notes',
        ]],
        body: buildMemberStatementPdfBodyRows(payload),
        foot: (summary.entries ?? 0) > 0
            ? [[
                '',
                'Totals',
                '',
                formatPdfAmount(summary.paid_in ?? 0),
                formatPdfAmount(summary.paid_out ?? 0),
                formatPdfAmount(summary.interest ?? 0),
                '',
                '',
            ]]
            : undefined,
        theme: 'grid',
        styles: buildAccountingPdfTableStyles({
            fontSize: 8,
            cellPadding: 2.1,
        }),
        headStyles: buildAccountingPdfHeadStyles(),
        footStyles: buildAccountingPdfFootStyles(),
        bodyStyles: {
            valign: 'middle',
        },
        columnStyles: {
            0: { cellWidth: 22 },
            1: { cellWidth: 36 },
            2: { cellWidth: 24 },
            3: { cellWidth: 22, halign: 'right' },
            4: { cellWidth: 22, halign: 'right' },
            5: { cellWidth: 22, halign: 'right' },
            6: { cellWidth: 54 },
            7: { cellWidth: 56 },
        },
        rowPageBreak: 'avoid',
    });
}

function renderAccountingPdfHeader(pdf, payload) {
    const margin = buildAccountingPdfMargins();
    const pageWidth = pdf.internal.pageSize.getWidth();
    const title = normalizePdfText(payload?.title, 'Accounting report');
    const subtitle = normalizePdfText(payload?.subtitle, '');
    const rightLines = buildAccountingPdfHeaderRightLines(payload);
    const verificationPanelWidth = payload?.verification ? 56 : 0;

    pdf.setTextColor(15, 23, 42);
    pdf.setFont('helvetica', 'bold');
    pdf.setFontSize(18);
    pdf.text(title, margin.left, 16);

    pdf.setFontSize(11);
    pdf.text(normalizePdfText(payload?.chama_name, 'Chama'), margin.left, 22.5);

    pdf.setFont('helvetica', 'normal');
    pdf.setTextColor(71, 85, 105);
    pdf.setFontSize(9.5);

    const subtitleLines = subtitle !== ''
        ? pdf.splitTextToSize(subtitle, pageWidth - margin.left - margin.right - 60 - verificationPanelWidth)
        : [];

    if (subtitleLines.length) {
        pdf.text(subtitleLines, margin.left, 28);
    }

    const rightEdge = pageWidth - margin.right - verificationPanelWidth;
    let rightY = 16;
    rightLines.forEach((line) => {
        pdf.text(line, rightEdge, rightY, { align: 'right' });
        rightY += 5;
    });

    if (payload?.verification) {
        renderAccountingVerificationPanel(pdf, payload, pageWidth - margin.right - 46, 11.5);
    }

    const subtitleHeight = subtitleLines.length > 0 ? (subtitleLines.length - 1) * 4.5 : 0;
    const verificationPanelBottom = payload?.verification ? 39.5 : 0;
    const contentBottom = Math.max(28 + subtitleHeight, rightY - 1, 22.5, verificationPanelBottom);

    pdf.setDrawColor(203, 213, 225);
    pdf.setLineWidth(0.35);
    pdf.line(margin.left, contentBottom + 5, pageWidth - margin.right, contentBottom + 5);

    return contentBottom + 10;
}

function buildAccountingPdfHeaderRightLines(payload) {
    const lines = [`Prepared on ${formatPdfDate(payload?.generated_on)}`];

    if (payload?.report_type === 'balance_sheet' && payload?.as_at) {
        lines.push(`As at ${formatPdfDate(payload.as_at)}`);
    }

    if (payload?.report_type === 'cashbook' && payload?.period_from && payload?.period_to) {
        lines.push(`Period ${formatPdfDate(payload.period_from)} to ${formatPdfDate(payload.period_to)}`);
    }

    if (payload?.report_type === 'ledger') {
        lines.push(`${formatPdfCount(payload?.summary?.transaction_count ?? 0)} entr${Number(payload?.summary?.transaction_count ?? 0) === 1 ? 'y' : 'ies'} listed`);
    }

    if (payload?.report_type === 'member_statement') {
        lines.push(normalizePdfText(payload?.member_name, 'Member'));
        lines.push(payload?.all_time
            ? 'Period All time'
            : `Period ${formatPdfDate(payload?.period_from)} to ${formatPdfDate(payload?.period_to)}`);
    }

    if (payload?.verification?.verification_code) {
        lines.push(`Code ${payload.verification.verification_code}`);
    }

    return lines;
}

function renderAccountingVerificationPanel(pdf, payload, panelX, panelY) {
    const verification = payload?.verification || {};
    const code = normalizePdfText(verification.verification_code, 'Not issued');

    pdf.setDrawColor(203, 213, 225);
    pdf.setFillColor(255, 255, 255);
    pdf.roundedRect(panelX, panelY, 46, 28, 2.2, 2.2, 'FD');

    if (verification.qr_data_url) {
        pdf.addImage(verification.qr_data_url, 'PNG', panelX + 2, panelY + 2, 14, 14, undefined, 'FAST');
    }

    pdf.setFont('helvetica', 'bold');
    pdf.setFontSize(8.2);
    pdf.setTextColor(15, 23, 42);
    pdf.text('Scan to verify', panelX + 18, panelY + 6.4);

    pdf.setFont('helvetica', 'normal');
    pdf.setFontSize(7.2);
    pdf.setTextColor(71, 85, 105);
    pdf.text('Verification code', panelX + 18, panelY + 11.2);

    pdf.setFont('helvetica', 'bold');
    pdf.setFontSize(8.8);
    pdf.setTextColor(15, 23, 42);
    pdf.text(code, panelX + 18, panelY + 16.8);

    pdf.setFont('helvetica', 'normal');
    pdf.setFontSize(6.7);
    pdf.setTextColor(100, 116, 139);
    pdf.text('Open the QR or search this code', panelX + 18, panelY + 22.4);
}

function renderAccountingSectionTitle(pdf, title, startY) {
    const nextY = ensureAccountingPdfSpace(pdf, startY, 16);

    pdf.setFont('helvetica', 'bold');
    pdf.setFontSize(11.5);
    pdf.setTextColor(15, 23, 42);
    pdf.text(title, buildAccountingPdfMargins().left, nextY);

    return nextY + 2;
}

function renderAccountingMetaTable(pdf, rows, startY) {
    const filteredRows = rows.filter((row) => Array.isArray(row) && row.length >= 2);

    if (!filteredRows.length) {
        return startY;
    }

    pdf.autoTable({
        startY,
        margin: buildAccountingPdfMargins(),
        body: filteredRows.map(([label, value]) => [normalizePdfText(label), normalizePdfText(value)]),
        theme: 'grid',
        styles: buildAccountingPdfTableStyles({
            fontSize: 9,
            cellPadding: 2.6,
        }),
        bodyStyles: {
            textColor: [30, 41, 59],
        },
        columnStyles: {
            0: {
                cellWidth: 58,
                fontStyle: 'bold',
                fillColor: [248, 250, 252],
                textColor: [51, 65, 85],
            },
            1: {
                cellWidth: 'auto',
            },
        },
        rowPageBreak: 'avoid',
    });

    return pdf.lastAutoTable.finalY + 6;
}

function renderAccountingStatementSection(pdf, title, rows, totalLabel, totalAmount, startY) {
    const bodyRows = Array.isArray(rows) && rows.length
        ? rows.map((row) => [
            normalizePdfText(row?.label),
            formatPdfAmount(row?.amount ?? 0),
        ])
        : [['No entries available', '-']];

    const footRows = totalLabel !== null && totalAmount !== null
        ? [[normalizePdfText(totalLabel), formatPdfAmount(totalAmount)]]
        : undefined;
    const headingY = renderAccountingSectionTitle(pdf, title, startY);

    pdf.autoTable({
        startY: headingY,
        margin: buildAccountingPdfMargins(),
        head: [['Account', 'Amount (KES)']],
        body: bodyRows,
        foot: footRows,
        theme: 'grid',
        styles: buildAccountingPdfTableStyles(),
        headStyles: buildAccountingPdfHeadStyles(),
        footStyles: buildAccountingPdfFootStyles(),
        columnStyles: {
            0: { cellWidth: 'auto' },
            1: { cellWidth: 42, halign: 'right' },
        },
        rowPageBreak: 'avoid',
    });

    return pdf.lastAutoTable.finalY + 8;
}

function buildLedgerPdfBodyRows(payload) {
    const rows = Array.isArray(payload?.rows) ? payload.rows : [];

    if (!rows.length) {
        return [[
            '-',
            'No ledger entries are available for the selected filters.',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
        ]];
    }

    return rows.map((row) => [
        formatPdfDate(row?.date),
        normalizePdfText(row?.particulars),
        normalizePdfText(row?.member, 'Chama'),
        normalizePdfText(row?.reference),
        row?.debit !== null && row?.debit !== undefined ? formatPdfAmount(row.debit) : '',
        row?.credit !== null && row?.credit !== undefined ? formatPdfAmount(row.credit) : '',
        row?.transaction_cost !== null && row?.transaction_cost !== undefined ? formatPdfAmount(row.transaction_cost) : '',
        formatPdfAmount(row?.balance_after ?? 0),
        normalizePdfText(row?.type_label),
    ]);
}

function buildCashbookPdfBodyRows(payload) {
    const rows = Array.isArray(payload?.rows) ? payload.rows : [];

    if (!rows.length) {
        return [[
            '-',
            'No cash book entries are available for the selected period.',
            '',
            '',
            '',
            '',
            '',
            '',
        ]];
    }

    return rows.map((row) => {
        const particularsLines = [normalizePdfText(row?.particulars)];
        const detail = normalizePdfText(row?.detail, '');

        if (detail !== '') {
            particularsLines.push(detail);
        }

        return [
            formatPdfDate(row?.date),
            particularsLines.join('\n'),
            normalizePdfText(row?.reference),
            row?.receipt !== null && row?.receipt !== undefined ? formatPdfAmount(row.receipt) : '',
            row?.payment !== null && row?.payment !== undefined ? formatPdfAmount(row.payment) : '',
            row?.transaction_cost !== null && row?.transaction_cost !== undefined ? formatPdfAmount(row.transaction_cost) : '',
            formatPdfAmount(row?.running_balance ?? 0),
            normalizePdfText(row?.source_label),
        ];
    });
}

function buildMemberStatementPdfBodyRows(payload) {
    const rows = Array.isArray(payload?.rows) ? payload.rows : [];

    if (!rows.length) {
        return [[
            '-',
            'No statement entries are available for the selected period.',
            '',
            '',
            '',
            '',
            '',
            '',
        ]];
    }

    return rows.map((row) => {
        const entryLines = [normalizePdfText(row?.entry_type)];
        const scheduleType = normalizePdfText(row?.schedule_type, '');

        if (scheduleType !== '') {
            entryLines.push(scheduleType);
        }

        return [
            formatPdfDate(row?.date),
            entryLines.join('\n'),
            normalizePdfText(row?.reference),
            row?.paid_in !== null && row?.paid_in !== undefined ? formatPdfAmount(row.paid_in) : '',
            row?.paid_out !== null && row?.paid_out !== undefined ? formatPdfAmount(row.paid_out) : '',
            row?.interest !== null && row?.interest !== undefined ? formatPdfAmount(row.interest) : '',
            normalizePdfText(row?.allocation, ''),
            normalizePdfText(row?.notes, ''),
        ];
    });
}

function appendAccountingPdfFooters(pdf, payload) {
    const margin = buildAccountingPdfMargins();
    const totalPages = pdf.getNumberOfPages();
    const pageWidth = pdf.internal.pageSize.getWidth();
    const pageHeight = pdf.internal.pageSize.getHeight();
    const footerLabel = `${normalizePdfText(payload?.chama_name, 'Chama')} | ${normalizePdfText(payload?.title, 'Accounting report')}`;
    const verificationCode = normalizePdfText(payload?.verification?.verification_code, '');

    for (let pageNumber = 1; pageNumber <= totalPages; pageNumber += 1) {
        pdf.setPage(pageNumber);
        pdf.setDrawColor(203, 213, 225);
        pdf.setLineWidth(0.25);
        pdf.line(margin.left, pageHeight - 12, pageWidth - margin.right, pageHeight - 12);
        pdf.setFont('helvetica', 'normal');
        pdf.setFontSize(8.5);
        pdf.setTextColor(100, 116, 139);
        pdf.text(footerLabel, margin.left, pageHeight - 7);
        if (verificationCode !== '') {
            pdf.text(`Verification code ${verificationCode}`, pageWidth / 2, pageHeight - 7, { align: 'center' });
        }
        pdf.text(`Page ${pageNumber} of ${totalPages}`, pageWidth - margin.right, pageHeight - 7, { align: 'right' });
    }
}

function buildAccountingPdfMargins() {
    return {
        top: 16,
        right: 14,
        bottom: 18,
        left: 14,
    };
}

function buildAccountingPdfTableStyles({ fontSize = 8.8, cellPadding = 2.4 } = {}) {
    return {
        font: 'helvetica',
        fontSize,
        cellPadding,
        textColor: [30, 41, 59],
        lineColor: [203, 213, 225],
        lineWidth: 0.2,
        overflow: 'linebreak',
    };
}

function buildAccountingPdfHeadStyles() {
    return {
        fillColor: [43, 117, 148],
        textColor: [255, 255, 255],
        fontStyle: 'bold',
    };
}

function buildAccountingPdfFootStyles() {
    return {
        fillColor: [237, 247, 253],
        textColor: [15, 23, 42],
        fontStyle: 'bold',
    };
}

function ensureAccountingPdfSpace(pdf, startY, minimumRemainingHeight = 20) {
    const pageHeight = pdf.internal.pageSize.getHeight();

    if (startY <= pageHeight - minimumRemainingHeight) {
        return startY;
    }

    pdf.addPage();
    return 18;
}

function formatPdfDate(value) {
    const date = parsePdfDate(value);

    if (!date) {
        return '-';
    }

    return new Intl.DateTimeFormat('en-KE', {
        timeZone: 'Africa/Nairobi',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(date);
}

function parsePdfDate(value) {
    const normalized = String(value ?? '').trim();

    if (normalized === '') {
        return null;
    }

    if (/^\d{4}-\d{2}-\d{2}$/.test(normalized)) {
        const date = new Date(`${normalized}T00:00:00`);
        return Number.isNaN(date.getTime()) ? null : date;
    }

    if (/^\d{4}-\d{2}-\d{2} /.test(normalized)) {
        const date = new Date(normalized.replace(' ', 'T'));
        return Number.isNaN(date.getTime()) ? null : date;
    }

    const parsed = new Date(normalized);

    return Number.isNaN(parsed.getTime()) ? null : parsed;
}

function formatPdfAmount(value) {
    return Number(value || 0).toLocaleString('en-KE', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

function formatPdfMoney(value) {
    return `KES ${formatPdfAmount(value)}`;
}

function formatPdfCount(value) {
    return Number(value || 0).toLocaleString('en-KE');
}

function normalizePdfText(value, fallback = '-') {
    const normalized = String(value ?? '').trim();
    return normalized === '' ? fallback : normalized;
}

async function renderElementToCanvas(element) {
    await loadScript(appAssetUrl('js/vendor/html2canvas.min.js'));

    if (typeof window.html2canvas !== 'function') {
        throw new Error('The image renderer could not be loaded.');
    }

    return window.html2canvas(element, {
        backgroundColor: '#ffffff',
        scale: 2,
        useCORS: true,
        logging: false,
    });
}

function buildChartConfig(kind, payload) {
    const labels = Array.isArray(payload?.labels) ? payload.labels : [];
    const echartsGraphic = window.echarts?.graphic;

    switch (kind) {
        case 'balance-trend':
            return {
                animationDuration: 650,
                animationEasing: 'cubicOut',
                textStyle: buildChartTextStyle(),
                grid: buildChartGrid(),
                tooltip: buildAxisTooltip({
                    axisPointerType: 'cross',
                }),
                legend: {
                    show: false,
                },
                xAxis: buildCategoryAxis(labels, {
                    boundaryGap: false,
                }),
                yAxis: buildValueAxis(),
                series: [
                    {
                        name: 'Account balance',
                        type: 'line',
                        smooth: true,
                        symbol: 'circle',
                        symbolSize: 8,
                        showSymbol: true,
                        data: Array.isArray(payload?.values) ? payload.values : [],
                        lineStyle: {
                            color: '#0f766e',
                            width: 4,
                        },
                        itemStyle: {
                            color: '#0f766e',
                            borderColor: '#ffffff',
                            borderWidth: 2,
                        },
                        areaStyle: echartsGraphic
                            ? {
                                color: new echartsGraphic.LinearGradient(0, 0, 0, 1, [
                                    { offset: 0, color: 'rgba(15, 118, 110, 0.28)' },
                                    { offset: 1, color: 'rgba(15, 118, 110, 0.04)' },
                                ]),
                            }
                            : { color: 'rgba(15, 118, 110, 0.12)' },
                        emphasis: {
                            focus: 'series',
                        },
                    },
                ],
            };
        case 'monthly-contributions':
            return {
                animationDuration: 650,
                animationEasing: 'cubicOut',
                textStyle: buildChartTextStyle(),
                grid: buildChartGrid(),
                tooltip: buildAxisTooltip({
                    axisPointerType: 'cross',
                }),
                legend: {
                    show: false,
                },
                xAxis: buildCategoryAxis(labels, {
                    boundaryGap: false,
                }),
                yAxis: buildValueAxis(),
                series: [
                    {
                        name: 'Contributions',
                        type: 'line',
                        smooth: true,
                        symbol: 'circle',
                        symbolSize: 8,
                        showSymbol: true,
                        data: Array.isArray(payload?.values) ? payload.values : [],
                        lineStyle: {
                            color: '#0f766e',
                            width: 4,
                        },
                        itemStyle: {
                            color: '#2dd4bf',
                            borderColor: '#ffffff',
                            borderWidth: 2,
                        },
                        areaStyle: echartsGraphic
                            ? {
                                color: new echartsGraphic.LinearGradient(0, 0, 0, 1, [
                                    { offset: 0, color: 'rgba(45, 212, 191, 0.34)' },
                                    { offset: 1, color: 'rgba(45, 212, 191, 0.05)' },
                                ]),
                            }
                            : { color: 'rgba(45, 212, 191, 0.14)' },
                        emphasis: {
                            focus: 'series',
                        },
                    },
                ],
            };
        case 'monthly-flow':
            return {
                animationDuration: 700,
                animationEasing: 'cubicOut',
                textStyle: buildChartTextStyle(),
                grid: buildChartGrid(),
                tooltip: buildAxisTooltip({
                    axisPointerType: 'cross',
                }),
                legend: buildLegendConfig(),
                xAxis: buildCategoryAxis(labels, {
                    boundaryGap: false,
                }),
                yAxis: buildValueAxis(),
                series: [
                    {
                        name: 'Paid in',
                        type: 'line',
                        smooth: true,
                        symbol: 'circle',
                        symbolSize: 8,
                        showSymbol: true,
                        data: Array.isArray(payload?.paid_in) ? payload.paid_in : [],
                        lineStyle: {
                            color: '#0f766e',
                            width: 4,
                        },
                        itemStyle: {
                            color: '#2dd4bf',
                            borderColor: '#ffffff',
                            borderWidth: 2,
                        },
                        areaStyle: echartsGraphic
                            ? {
                                color: new echartsGraphic.LinearGradient(0, 0, 0, 1, [
                                    { offset: 0, color: 'rgba(15, 118, 110, 0.22)' },
                                    { offset: 1, color: 'rgba(15, 118, 110, 0.03)' },
                                ]),
                            }
                            : { color: 'rgba(15, 118, 110, 0.1)' },
                    },
                    {
                        name: 'Paid out',
                        type: 'line',
                        smooth: true,
                        symbol: 'circle',
                        symbolSize: 8,
                        showSymbol: true,
                        data: Array.isArray(payload?.paid_out) ? payload.paid_out : [],
                        lineStyle: {
                            color: '#d97706',
                            width: 4,
                        },
                        itemStyle: {
                            color: '#f59e0b',
                            borderColor: '#ffffff',
                            borderWidth: 2,
                        },
                        areaStyle: echartsGraphic
                            ? {
                                color: new echartsGraphic.LinearGradient(0, 0, 0, 1, [
                                    { offset: 0, color: 'rgba(217, 119, 6, 0.18)' },
                                    { offset: 1, color: 'rgba(217, 119, 6, 0.03)' },
                                ]),
                            }
                            : { color: 'rgba(217, 119, 6, 0.1)' },
                    },
                ],
            };
        case 'member-obligations':
            return {
                animationDuration: 650,
                animationEasing: 'cubicOut',
                textStyle: buildChartTextStyle(),
                grid: buildChartGrid({
                    left: 12,
                    right: 16,
                    top: 36,
                    bottom: 8,
                }),
                tooltip: buildAxisTooltip({
                    axisPointerType: 'shadow',
                }),
                legend: buildLegendConfig(),
                xAxis: buildValueAxis(),
                yAxis: buildHorizontalCategoryAxis(labels),
                series: [
                    {
                        name: 'Loan balance',
                        type: 'bar',
                        data: Array.isArray(payload?.loan_balances) ? payload.loan_balances : [],
                        barMaxWidth: 22,
                        itemStyle: {
                            color: '#c24141',
                            borderRadius: [0, 12, 12, 0],
                        },
                        emphasis: {
                            focus: 'series',
                        },
                    },
                    {
                        name: 'Due now',
                        type: 'bar',
                        data: Array.isArray(payload?.due_balances) ? payload.due_balances : [],
                        barMaxWidth: 22,
                        itemStyle: {
                            color: '#fbbf24',
                            borderRadius: [0, 12, 12, 0],
                        },
                        emphasis: {
                            focus: 'series',
                        },
                    },
                ],
            };
        default:
            return null;
    }
}

function buildChartTextStyle() {
    return {
        fontFamily: 'Manrope, sans-serif',
    };
}

function buildChartGrid({ left = 18, right = 18, top = 28, bottom = 12 } = {}) {
    return {
        left,
        right,
        top,
        bottom,
        containLabel: true,
    };
}

function buildLegendConfig() {
    return {
        top: 0,
        icon: 'circle',
        itemWidth: 10,
        itemHeight: 10,
        textStyle: {
            color: '#334155',
            fontFamily: 'Manrope, sans-serif',
            fontSize: 12,
            fontWeight: 600,
        },
    };
}

function buildCategoryAxis(labels, { boundaryGap = false } = {}) {
    return {
        type: 'category',
        data: labels,
        boundaryGap,
        axisLine: {
            lineStyle: {
                color: 'rgba(148, 163, 184, 0.4)',
            },
        },
        axisTick: {
            show: false,
        },
        axisLabel: {
            color: '#64748b',
            fontFamily: 'Manrope, sans-serif',
            fontSize: 11,
            fontWeight: 600,
            margin: 12,
        },
    };
}

function buildHorizontalCategoryAxis(labels) {
    return {
        type: 'category',
        data: labels,
        axisLine: {
            show: false,
        },
        axisTick: {
            show: false,
        },
        axisLabel: {
            color: '#64748b',
            fontFamily: 'Manrope, sans-serif',
            fontSize: 11,
            fontWeight: 700,
            width: 124,
            overflow: 'truncate',
            formatter(value) {
                return truncateChartLabel(value, 16);
            },
        },
    };
}

function buildValueAxis() {
    return {
        type: 'value',
        min: 0,
        axisLine: {
            show: false,
        },
        axisTick: {
            show: false,
        },
        splitLine: {
            lineStyle: {
                color: 'rgba(148, 163, 184, 0.18)',
            },
        },
        axisLabel: {
            color: '#64748b',
            fontFamily: 'Manrope, sans-serif',
            fontSize: 11,
            fontWeight: 600,
            formatter(value) {
                return formatCompactChartCurrency(value);
            },
        },
    };
}

function buildAxisTooltip({ axisPointerType = 'cross' } = {}) {
    return {
        trigger: 'axis',
        confine: true,
        transitionDuration: 0.12,
        backgroundColor: 'rgba(15, 23, 42, 0.92)',
        borderWidth: 0,
        padding: [10, 12],
        textStyle: {
            color: '#f8fafc',
            fontFamily: 'Manrope, sans-serif',
            fontSize: 12,
        },
        axisPointer: {
            type: axisPointerType,
            snap: true,
            label: {
                backgroundColor: '#0f172a',
            },
        },
        formatter(params) {
            return formatChartTooltip(params);
        },
    };
}

function formatChartTooltip(params) {
    const items = Array.isArray(params) ? params : [params];

    if (!items.length) {
        return '';
    }

    const title = escapeHtml(String(items[0]?.axisValueLabel ?? items[0]?.name ?? ''));
    const rows = items.map((item) => {
        const value = Array.isArray(item?.value) ? item.value[item.value.length - 1] : item?.value;
        const marker = `<span style="display:inline-block;width:10px;height:10px;border-radius:999px;background:${item.color};margin-right:8px;vertical-align:middle;"></span>`;

        return `<div style="margin-top:6px;">${marker}${escapeHtml(String(item.seriesName || 'Value'))}: <strong>${escapeHtml(formatChartCurrency(value))}</strong></div>`;
    }).join('');

    return `<div style="font-weight:800;margin-bottom:4px;">${title}</div>${rows}`;
}

function truncateChartLabel(value, maxLength = 18) {
    const normalized = String(value ?? '');

    if (normalized.length <= maxLength) {
        return normalized;
    }

    return `${normalized.slice(0, Math.max(0, maxLength - 1))}\u2026`;
}

function formatCompactChartCurrency(value) {
    const numericValue = Number(value || 0);
    const absoluteValue = Math.abs(numericValue);

    if (absoluteValue >= 1000000) {
        return `KES ${(numericValue / 1000000).toFixed(1).replace(/\.0$/, '')}M`;
    }

    if (absoluteValue >= 1000) {
        return `KES ${(numericValue / 1000).toFixed(1).replace(/\.0$/, '')}k`;
    }

    return `KES ${numericValue.toLocaleString('en-KE', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    })}`;
}

function formatChartCurrency(value) {
    return `KES ${Number(value || 0).toLocaleString('en-KE', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    })}`;
}

function parseJsonAttribute(value) {
    if (!value) {
        return {};
    }

    try {
        return JSON.parse(value);
    } catch (error) {
        return {};
    }
}

function downloadBlob(blob, filename) {
    const link = document.createElement('a');
    const objectUrl = URL.createObjectURL(blob);

    link.href = objectUrl;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();

    window.setTimeout(() => URL.revokeObjectURL(objectUrl), 500);
}

function loadScript(url) {
    if (loadedScripts.has(url)) {
        return loadedScripts.get(url);
    }

    const promise = new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = url;
        script.async = true;
        script.onload = resolve;
        script.onerror = () => reject(new Error(`Unable to load ${url}`));
        document.head.appendChild(script);
    });

    loadedScripts.set(url, promise);
    return promise;
}

function appAssetUrl(path) {
    const normalizedPath = String(path || '').replace(/^\/+/, '');

    if (appAssetBase !== '') {
        return `${appAssetBase}/${normalizedPath}`;
    }

    return normalizedPath;
}

function escapeHtml(value) {
    return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');
}

function persistSidebarPreference(isCollapsed) {
    try {
        window.localStorage.setItem(SIDEBAR_COLLAPSE_STORAGE_KEY, isCollapsed ? '1' : '0');
    } catch (error) {
        // Ignore storage issues and keep the in-memory state only.
    }
}

function readSidebarPreference() {
    try {
        return window.localStorage.getItem(SIDEBAR_COLLAPSE_STORAGE_KEY) === '1';
    } catch (error) {
        return false;
    }
}

function setDrawerState(isOpen) {
    const body = document.body;

    if (desktopSidebarMediaQuery.matches) {
        body.classList.remove('is-drawer-open');
        unlockBodyScroll();
        return;
    }

    body.classList.toggle('is-drawer-open', isOpen);

    if (isOpen) {
        lockBodyScroll();
        return;
    }

    unlockBodyScroll();
}

function lockBodyScroll() {
    if (document.body.dataset.scrollLocked === 'true') {
        return;
    }

    lockedScrollY = window.scrollY || window.pageYOffset || 0;
    document.body.dataset.scrollLocked = 'true';
    document.body.style.position = 'fixed';
    document.body.style.top = `-${lockedScrollY}px`;
    document.body.style.left = '0';
    document.body.style.right = '0';
    document.body.style.width = '100%';
}

function unlockBodyScroll() {
    if (document.body.dataset.scrollLocked !== 'true') {
        return;
    }

    document.body.dataset.scrollLocked = 'false';
    document.body.style.position = '';
    document.body.style.top = '';
    document.body.style.left = '';
    document.body.style.right = '';
    document.body.style.width = '';
    window.scrollTo(0, lockedScrollY);
}
