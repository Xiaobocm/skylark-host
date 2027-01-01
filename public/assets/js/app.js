(function () {
    'use strict';

    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

    /* ------------------------------- Theme ------------------------------- */
    const root = document.documentElement;
    function updateThemeIcons() {
        const isDark = root.getAttribute('data-theme') === 'dark';
        $$('[data-theme-toggle]').forEach((btn) => {
            btn.classList.toggle('is-dark', isDark);
            btn.setAttribute('aria-label', isDark ? '切换浅色模式' : '切换深色模式');
        });
    }
    updateThemeIcons();
    if (window.SkyTheme) {
        document.addEventListener('skylark:themechange', () => {
            updateThemeIcons();
            renderCharts();
        });
        $$('[data-theme-toggle]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const state = window.SkyTheme.getState();
                window.SkyTheme.setMode(state.resolved === 'dark' ? 'light' : 'dark');
            });
        });
        document.addEventListener('click', (event) => {
            const uiChoice = event.target.closest('[data-ui-choice]');
            if (uiChoice) {
                window.SkyTheme.setUi(uiChoice.getAttribute('data-ui-choice'));
                return;
            }
            const accentChoice = event.target.closest('[data-accent-choice]');
            if (accentChoice) {
                window.SkyTheme.setAccent(accentChoice.getAttribute('data-accent-choice'));
                return;
            }
            const themeChoice = event.target.closest('[data-theme-choice]');
            if (themeChoice) {
                window.SkyTheme.setMode(themeChoice.getAttribute('data-theme-choice'));
                return;
            }
            const resetBtn = event.target.closest('[data-appearance-reset]');
            if (resetBtn) {
                window.SkyTheme.reset();
            }
        });
        let accentTimer = 0;
        document.addEventListener('input', (event) => {
            const accentInput = event.target.closest('[data-accent-input]');
            if (!accentInput) return;
            clearTimeout(accentTimer);
            accentTimer = setTimeout(() => window.SkyTheme.setAccent(accentInput.value), 70);
        });
        document.addEventListener('change', (event) => {
            const accentInput = event.target.closest('[data-accent-input]');
            if (!accentInput) return;
            clearTimeout(accentTimer);
            window.SkyTheme.setAccent(accentInput.value);
        });
    }
    // Sync server default accent picker display
    const adminAccentInput = $('#default_accent');
    const adminAccentText = $('#default_accent_text');
    if (adminAccentInput && adminAccentText) {
        adminAccentInput.addEventListener('input', () => { adminAccentText.value = adminAccentInput.value.toUpperCase(); });
    }

    /* ------------------------------- Toasts ------------------------------ */
    function toast(message, type = 'info') {
        let stack = $('.toast-stack');
        if (!stack) {
            stack = document.createElement('div');
            stack.className = 'toast-stack';
            document.body.appendChild(stack);
        }
        const icons = {
            success: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 6.5"/></svg>',
            error: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="m6 6 12 12M18 6 6 18"/></svg>',
            warning: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 8v5M12 17h.01"/></svg>',
            info: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 11v6M12 7.5h.01"/></svg>',
        };
        const el = document.createElement('div');
        el.className = `toast toast-${type}`;
        el.innerHTML = `<span class="toast-icon">${icons[type] || icons.info}</span><div class="toast-body"></div><button class="toast-close" aria-label="关闭">×</button>`;
        el.querySelector('.toast-body').textContent = message;
        stack.appendChild(el);
        const remove = () => {
            el.classList.add('is-leaving');
            setTimeout(() => el.remove(), 220);
        };
        el.querySelector('.toast-close').addEventListener('click', remove);
        setTimeout(remove, 4600);
    }
    window.SkyToast = toast;

    $$('.toast').forEach((el) => {
        const close = el.querySelector('.toast-close');
        const remove = () => {
            el.classList.add('is-leaving');
            setTimeout(() => el.remove(), 220);
        };
        if (close) close.addEventListener('click', remove);
        setTimeout(remove, 5200);
    });

    /* ------------------------------- Sidebar ----------------------------- */
    $$('[data-sidebar-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => document.body.classList.toggle('sidebar-open'));
    });
    const overlay = $('.sidebar-overlay');
    if (overlay) overlay.addEventListener('click', () => document.body.classList.remove('sidebar-open'));

    /* ------------------------------ Dropdowns ---------------------------- */
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-dropdown]');
        if (trigger) {
            event.preventDefault();
            const parent = trigger.closest('.dropdown');
            const wasOpen = parent.classList.contains('is-open');
            $$('.dropdown.is-open').forEach((d) => d.classList.remove('is-open'));
            if (!wasOpen) parent.classList.add('is-open');
            return;
        }
        if (!event.target.closest('.dropdown-menu')) {
            $$('.dropdown.is-open').forEach((d) => d.classList.remove('is-open'));
        }
    });

    /* -------------------------------- Modals ----------------------------- */
    function openModal(id) {
        const modal = typeof id === 'string' ? $(id) : id;
        if (!modal) return;
        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        const focusable = modal.querySelector('input, select, textarea, button');
        if (focusable) setTimeout(() => focusable.focus(), 80);
    }
    function closeModal(modal) {
        if (!modal) return;
        modal.classList.remove('is-open');
        if (!$('.modal.is-open')) document.body.style.overflow = '';
    }
    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-modal-open]');
        if (opener) {
            event.preventDefault();
            openModal(opener.getAttribute('data-modal-open'));
            return;
        }
        const closer = event.target.closest('[data-modal-close]');
        if (closer) {
            event.preventDefault();
            closeModal(closer.closest('.modal'));
            return;
        }
        if (event.target.classList.contains('modal-backdrop')) {
            closeModal(event.target.closest('.modal'));
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            $$('.modal.is-open').forEach(closeModal);
            document.body.classList.remove('sidebar-open');
        }
    });
    window.SkyModal = { open: openModal, close: closeModal };

    /* -------------------------------- Confirm ----------------------------- */
    let pendingForm = null;
    const confirmModal = $('#confirm-modal');
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === '1') {
            return;
        }
        event.preventDefault();
        pendingForm = form;
        if (confirmModal) {
            const message = confirmModal.querySelector('[data-confirm-message]');
            const title = confirmModal.querySelector('[data-confirm-title]');
            const button = confirmModal.querySelector('[data-confirm-submit]');
            if (message) message.textContent = form.dataset.confirm;
            if (title) title.textContent = form.dataset.confirmTitle || '确认操作';
            if (button) {
                button.textContent = form.dataset.confirmButton || '确认';
                button.className = 'btn ' + (form.dataset.confirmStyle === 'primary' ? 'btn-primary' : 'btn-danger');
            }
            openModal(confirmModal);
        } else if (window.confirm(form.dataset.confirm)) {
            form.dataset.confirmed = '1';
            form.submit();
        }
    });
    if (confirmModal) {
        const confirmButton = confirmModal.querySelector('[data-confirm-submit]');
        if (confirmButton) {
            confirmButton.addEventListener('click', () => {
                if (!pendingForm) return;
                pendingForm.dataset.confirmed = '1';
                closeModal(confirmModal);
                pendingForm.submit();
                pendingForm = null;
            });
        }
    }

    /* --------------------------------- Copy ------------------------------- */
    async function copyText(text) {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch (error) {
            const area = document.createElement('textarea');
            area.value = text;
            area.style.position = 'fixed';
            area.style.opacity = '0';
            document.body.appendChild(area);
            area.select();
            let ok = false;
            try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
            area.remove();
            return ok;
        }
    }
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-copy]');
        if (!button) return;
        event.preventDefault();
        let text = button.getAttribute('data-copy');
        if (text === '' || text === null) {
            const target = button.getAttribute('data-copy-target');
            const input = target ? $(target) : null;
            text = input ? input.value : '';
        }
        if (await copyText(text)) {
            toast('已复制到剪贴板', 'success');
        } else {
            toast('复制失败，请手动选择复制', 'error');
        }
    });

    /* ---------------------------- Password reveal ------------------------- */
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-toggle-password]');
        if (!button) return;
        event.preventDefault();
        const input = $(button.getAttribute('data-toggle-password'));
        if (!input) return;
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        button.classList.toggle('is-revealed', isPassword);
    });

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-generate-password]');
        if (!button) return;
        event.preventDefault();
        const target = $(button.getAttribute('data-generate-password'));
        if (!target) return;
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%';
        let value = '';
        const array = new Uint32Array(16);
        (window.crypto || window.msCrypto).getRandomValues(array);
        array.forEach((n) => { value += chars[n % chars.length]; });
        target.value = value;
        target.dispatchEvent(new Event('input', { bubbles: true }));
        toast('已生成随机密码', 'info');
    });

    /* ------------------------------- Dropzone ----------------------------- */
    $$('.dropzone').forEach((zone) => {
        const input = zone.querySelector('input[type="file"]');
        if (!input) return;
        const label = zone.querySelector('[data-file-label]');
        zone.addEventListener('click', (event) => {
            if (event.target !== input) input.click();
        });
        input.addEventListener('change', () => {
            if (label && input.files.length) label.textContent = input.files[0].name;
        });
        ['dragenter', 'dragover'].forEach((name) => zone.addEventListener(name, (event) => {
            event.preventDefault();
            zone.classList.add('is-drag');
        }));
        ['dragleave', 'drop'].forEach((name) => zone.addEventListener(name, (event) => {
            event.preventDefault();
            zone.classList.remove('is-drag');
        }));
        zone.addEventListener('drop', (event) => {
            if (event.dataTransfer.files.length) {
                input.files = event.dataTransfer.files;
                if (label) label.textContent = event.dataTransfer.files[0].name;
            }
        });
    });

    /* ---------------------------- Form loading ---------------------------- */
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.dataset.confirm) return;
        const submit = form.querySelector('[type="submit"]');
        if (submit && form.dataset.loading !== 'false') {
            setTimeout(() => {
                submit.classList.add('is-loading');
                submit.dataset.originalText = submit.innerHTML;
                submit.innerHTML = '<span class="spinner"></span> 处理中…';
                submit.disabled = true;
            }, 10);
        }
    });

    /* -------------------------------- Charts ------------------------------ */
    function niceMax(value) {
        if (value <= 0) return 4;
        const exponent = Math.floor(Math.log10(value));
        const base = Math.pow(10, exponent);
        const normalized = value / base;
        let step = 1;
        if (normalized > 5) step = 10;
        else if (normalized > 2) step = 5;
        else if (normalized > 1) step = 2;
        return step * base;
    }

    function integerSteps(maxValue, count) {
        const max = Math.max(1, Math.round(maxValue));
        if (max <= count) {
            return Array.from({ length: max + 1 }, (_, i) => i).sort((a, b) => b - a);
        }
        const rows = [];
        for (let i = count; i >= 0; i--) {
            rows.push(Math.round((max * i) / count));
        }
        return Array.from(new Set(rows)).sort((a, b) => b - a);
    }

    let chartTop = 0;
    let chartBottom = 0;

    function smoothPath(points) {
        if (points.length < 2) return '';
        let d = `M ${points[0][0]} ${points[0][1]}`;
        for (let i = 0; i < points.length - 1; i++) {
            const p0 = points[i === 0 ? 0 : i - 1];
            const p1 = points[i];
            const p2 = points[i + 1];
            const p3 = points[i + 2] || p2;
            const topLimit = chartTop;
            const bottomLimit = chartBottom;
            let cp1y = p1[1] + (p2[1] - p0[1]) / 6;
            let cp2y = p2[1] - (p3[1] - p1[1]) / 6;
            cp1y = Math.min(bottomLimit, Math.max(topLimit, cp1y));
            cp2y = Math.min(bottomLimit, Math.max(topLimit, cp2y));
            const cp1x = p1[0] + (p2[0] - p0[0]) / 6;
            const cp2x = p2[0] - (p3[0] - p1[0]) / 6;
            d += ` C ${cp1x} ${cp1y}, ${cp2x} ${cp2y}, ${p2[0]} ${p2[1]}`;
        }
        return d;
    }

    function renderChart(container) {
        let data;
        try {
            data = JSON.parse(container.getAttribute('data-chart'));
        } catch (error) {
            return;
        }
        if (container.querySelector('svg')) {
            container.innerHTML = ''; // re-render fresh (theme switch)
        }
        const labels = data.labels || [];
        const values = (data.values || []).map(Number);
        const type = data.type || 'area';
        if (!labels.length || !values.length) {
            container.innerHTML = '<div class="chart-empty">暂无数据</div>';
            return;
        }
        const width = 620;
        const height = 250;
        const padding = { top: 18, right: 12, bottom: 30, left: 42 };
        const chartWidth = width - padding.left - padding.right;
        const chartHeight = height - padding.top - padding.bottom;
        const maxValue = niceMax(Math.max(...values));
        const steps = 4;
        const ySteps = integerSteps(maxValue, steps);
        const id = 'chart-' + Math.random().toString(36).slice(2, 8);
        const isDark = root.getAttribute('data-theme') === 'dark';
        const css = getComputedStyle(root);
        const lineColor = (css.getPropertyValue('--primary') || '').trim() || (isDark ? '#8fa0ff' : '#5b6cff');
        const lineColor2 = (css.getPropertyValue('--tertiary') || '').trim() || (isDark ? '#b794ff' : '#8b5cf6');
        const gridColor = isDark ? 'rgba(255,255,255,.07)' : 'rgba(16,24,40,.07)';
        const labelColor = isDark ? '#8b98b1' : '#98a2b3';
        const axisText = isDark ? '#8b98b1' : '#667085';

        const points = values.map((value, index) => {
            const x = padding.left + (values.length === 1 ? chartWidth / 2 : (chartWidth * index) / (values.length - 1));
            const y = padding.top + chartHeight - (value / maxValue) * chartHeight;
            return [x, y];
        });

        let grid = '';
        const stepCount = Math.max(1, ySteps.length - 1);
        const yMax = ySteps[0];
        const yMin = ySteps[ySteps.length - 1];
        ySteps.forEach((value) => {
            const ratio = (value - yMin) / Math.max(1, yMax - yMin);
            const y = padding.top + chartHeight - ratio * chartHeight;
            const isBottom = value === yMin;
            grid += `<line x1="${padding.left}" y1="${y}" x2="${width - padding.right}" y2="${y}" stroke="${gridColor}" stroke-dasharray="${isBottom ? '0' : '3 5'}"/>`;
            grid += `<text x="${padding.left - 10}" y="${y + 4}" text-anchor="end" fill="${axisText}" font-size="10">${value}</text>`;
        });
        let xLabels = '';
        const labelStep = Math.ceil(labels.length / 6);
        let lastDrawnX = -Infinity;
        labels.forEach((label, index) => {
            const isLast = index === labels.length - 1;
            if (index % labelStep !== 0 && !isLast) return;
            const x = points[index][0];
            if (x - lastDrawnX < 34 && !isLast) return;
            lastDrawnX = x;
            xLabels += `<text x="${x}" y="${height - 8}" text-anchor="middle" fill="${labelColor}" font-size="10">${label}</text>`;
        });

        let marks = '';
        if (type === 'bar') {
            const barWidth = Math.max(8, Math.min(34, chartWidth / values.length - 10));
            values.forEach((value, index) => {
                const x = points[index][0] - barWidth / 2;
                const y = padding.top + chartHeight - (value / maxValue) * chartHeight;
                const barHeight = padding.top + chartHeight - y;
                marks += `<rect x="${x}" y="${y}" width="${barWidth}" height="${Math.max(barHeight, 1)}" rx="5" fill="url(#${id}-bar)"><title>${labels[index]}：${value}</title></rect>`;
            });
        } else if (points.length === 1) {
            const [px, py] = points[0];
            marks += `<circle cx="${px}" cy="${py}" r="5" fill="${lineColor}"/>`;
            marks += `<circle cx="${px}" cy="${py}" r="10" fill="${lineColor}" opacity=".18"/>`;
        } else {
            chartTop = padding.top;
            chartBottom = padding.top + chartHeight;
            const line = smoothPath(points);
            const area = `${line} L ${points[points.length - 1][0]} ${padding.top + chartHeight} L ${points[0][0]} ${padding.top + chartHeight} Z`;
            marks += `<path d="${area}" fill="url(#${id}-area)"/>`;
            marks += `<path d="${line}" fill="none" stroke="url(#${id}-line)" stroke-width="2.6" stroke-linecap="round"/>`;
            points.forEach((point, index) => {
                marks += `<circle cx="${point[0]}" cy="${point[1]}" r="3.4" fill="${isDark ? '#101a2e' : '#fff'}" stroke="${lineColor}" stroke-width="2"><title>${labels[index]}：${values[index]}</title></circle>`;
            });
        }

        container.innerHTML = `
            <svg viewBox="0 0 ${width} ${height}" preserveAspectRatio="xMidYMid meet" role="img">
                <defs>
                    <linearGradient id="${id}-area" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="${lineColor}" stop-opacity=".26"/>
                        <stop offset="100%" stop-color="${lineColor}" stop-opacity="0"/>
                    </linearGradient>
                    <linearGradient id="${id}-line" x1="0" y1="0" x2="1" y2="0">
                        <stop offset="0%" stop-color="${lineColor}"/>
                        <stop offset="100%" stop-color="${lineColor2}"/>
                    </linearGradient>
                    <linearGradient id="${id}-bar" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="${lineColor}"/>
                        <stop offset="100%" stop-color="${lineColor2}"/>
                    </linearGradient>
                </defs>
                ${grid}
                ${marks}
                ${xLabels}
            </svg>`;
    }
    let chartRafId = 0;
    function renderCharts() {
        if (chartRafId) cancelAnimationFrame(chartRafId);
        chartRafId = requestAnimationFrame(() => {
            chartRafId = 0;
            $$('[data-chart]').forEach(renderChart);
        });
    }
    renderCharts();
    let resizeTimer = 0;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(renderCharts, 200);
    }, { passive: true });

    /* ----------------------------- Auto filter ---------------------------- */
    $$('[data-auto-submit]').forEach((el) => {
        el.addEventListener('change', () => el.form && el.form.submit());
    });

    /* -------------------------------- Tabs -------------------------------- */
    $$('[data-tabs]').forEach((tabs) => {
        const buttons = $$('[data-tab-target]', tabs);
        buttons.forEach((button) => {
            button.addEventListener('click', (event) => {
                event.preventDefault();
                const target = $(button.getAttribute('data-tab-target'));
                if (!target) return;
                buttons.forEach((b) => b.classList.remove('is-active'));
                button.classList.add('is-active');
                const scope = tabs.parentElement || document;
                $$('[data-tab-panel]', scope).forEach((panel) => panel.classList.add('hidden'));
                target.classList.remove('hidden');
            });
        });
    });


    /* -------------------- M3 floating label enhancement -------------------- */
    function enhanceFloatingFields() {
        $$('label.label[for]').forEach((labelEl) => {
            const targetId = labelEl.getAttribute('for');
            if (!targetId) return;
            const field = document.getElementById(targetId);
            if (!field) return;
            if (field.tagName !== 'INPUT' || field.type === 'checkbox' || field.type === 'radio' || field.type === 'file') return;
            if (field.type === 'hidden' || field.disabled) return;
            if (field.closest('.float-field')) return;
            if (field.hasAttribute('data-no-float')) return;
            const parent = field.parentElement;
            if (!parent) return;

            const wrapper = document.createElement('div');
            wrapper.className = 'float-field';
            labelEl.style.display = 'none'; // replaced by floating label
            // Floating label takes over placeholder duty (M3): keep hint via aria-label
            if (field.placeholder) {
                field.setAttribute('aria-label', field.getAttribute('aria-label') || field.placeholder);
                field.removeAttribute('placeholder');
            }
            field.parentNode.insertBefore(wrapper, field);

            const floatLabel = document.createElement('label');
            floatLabel.className = 'float-label';
            floatLabel.setAttribute('for', targetId);
            floatLabel.innerHTML = labelEl.innerHTML;
            wrapper.appendChild(floatLabel);
            wrapper.appendChild(field);

            const sync = () => wrapper.classList.toggle('is-floated', field.value !== '' || document.activeElement === field || field.type === 'date' || field.type === 'number');
            field.addEventListener('focus', sync);
            field.addEventListener('blur', sync);
            field.addEventListener('input', sync);
            sync();
        });
    }
    enhanceFloatingFields();

    /* -------------------- Render charts when visible ----------------------- */
    if ('IntersectionObserver' in window) {
        const chartObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting && !entry.target.dataset.chartDone) {
                    entry.target.dataset.chartDone = '1';
                    renderChart(entry.target);
                }
            });
        }, { rootMargin: '100px' });
        $$('[data-chart]').forEach((c) => chartObserver.observe(c));
    }

    /* ------------------------- Material ripple (M3) ------------------------ */
    document.addEventListener('pointerdown', (event) => {
        const target = event.target.closest('.btn, .nav-link, .dropdown-item, .page-btn, .icon-btn');
        if (!target || target.disabled) return;
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const rect = target.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height) * 2;
        const el = document.createElement('span');
        el.className = 'm3-ripple';
        el.style.width = el.style.height = size + 'px';
        el.style.left = (event.clientX - rect.left - size / 2) + 'px';
        el.style.top = (event.clientY - rect.top - size / 2) + 'px';
        target.appendChild(el);
        el.addEventListener('animationend', () => el.remove());
    }, { passive: true });

    /* ---------------------------- Copy link rows -------------------------- */
    $$('[data-click-copy]').forEach((el) => {
        el.addEventListener('click', async () => {
            if (await copyText(el.getAttribute('data-click-copy'))) toast('已复制', 'success');
        });
    });

    /* ----------------------------- Command palette ------------------------ */
    const palette = document.createElement('div');
    palette.className = 'sky-palette';
    palette.innerHTML = `
        <div class="sky-palette-panel" role="dialog" aria-modal="true">
            <div class="sky-palette-input">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="text" autocomplete="off" spellcheck="false">
                <span class="sky-palette-hint"><kbd>↑↓</kbd><kbd>Enter</kbd><kbd>Esc</kbd></span>
            </div>
            <div class="sky-palette-list"></div>
        </div>`;
    document.body.appendChild(palette);
    const paletteInput = palette.querySelector('input');
    const paletteList = palette.querySelector('.sky-palette-list');
    let paletteItems = [];
    let paletteActive = 0;

    function collectPaletteEntries() {
        const entries = [];
        const seen = new Set();
        const push = (label, href, group, iconHtml) => {
            if (!href || seen.has(href + '|' + label)) return;
            seen.add(href + '|' + label);
            entries.push({ label: label.trim(), href, group, icon: iconHtml || '' });
        };
        $$('.sidebar .nav-link').forEach((link) => {
            const iconEl = link.querySelector('svg');
            const label = link.querySelector('span')?.textContent || link.textContent || '';
            const group = link.closest('.nav-group')?.querySelector('.nav-label')?.textContent || '';
            push(label, link.getAttribute('href'), group, iconEl ? iconEl.outerHTML : '');
        });
        $$('.topbar a.btn, .page-actions a.btn, .sidebar-user').forEach((link) => {
            const label = (link.textContent || '').trim();
            if (label) push(label, link.getAttribute('href'), '快捷操作', '');
        });
        push('外观设置 / Appearance', '#appearance', '快捷操作', '');
        return entries;
    }
    function renderPalette(query) {
        const q = (query || '').trim().toLowerCase();
        paletteItems = collectPaletteEntries().filter((item) => !q || item.label.toLowerCase().includes(q) || item.group.toLowerCase().includes(q));
        paletteActive = 0;
        if (!paletteItems.length) {
            paletteList.innerHTML = '<div class="sky-palette-empty">没有匹配的页面</div>';
            return;
        }
        let html = '';
        let lastGroup = '';
        paletteItems.forEach((item, index) => {
            if (item.group !== lastGroup) {
                lastGroup = item.group;
                html += `<div class="sky-palette-group">${lastGroup.replace(/</g, '&lt;')}</div>`;
            }
            html += `<button type="button" class="sky-palette-item${index === 0 ? ' is-active' : ''}" data-palette-index="${index}">${item.icon}<span>${item.label.replace(/</g, '&lt;')}</span><span class="path">${item.href.replace(/</g, '&lt;')}</span></button>`;
        });
        paletteList.innerHTML = html;
    }
    function openPalette() {
        if (!$('.app-shell')) return;
        palette.classList.add('is-open');
        paletteInput.value = '';
        renderPalette('');
        setTimeout(() => paletteInput.focus(), 40);
        document.body.style.overflow = 'hidden';
    }
    function closePalette() {
        palette.classList.remove('is-open');
        if (!$('.modal.is-open')) document.body.style.overflow = '';
    }
    function setPaletteActive(next) {
        if (!paletteItems.length) return;
        paletteActive = (next + paletteItems.length) % paletteItems.length;
        $$('.sky-palette-item', paletteList).forEach((el, index) => el.classList.toggle('is-active', index === paletteActive));
        const active = paletteList.querySelector('.sky-palette-item.is-active');
        if (active) active.scrollIntoView({ block: 'nearest' });
    }
    function activatePalette(index) {
        const item = paletteItems[index];
        if (!item) return;
        if (item.href === '#appearance') {
            closePalette();
            const modal = $('#appearance-modal');
            if (modal) openModal(modal);
            return;
        }
        window.location.href = item.href;
    }
    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-command-open]')) {
            event.preventDefault();
            openPalette();
            return;
        }
        const item = event.target.closest('[data-palette-index]');
        if (item) {
            activatePalette(parseInt(item.getAttribute('data-palette-index'), 10));
            return;
        }
        if (event.target === palette) closePalette();
    });
    paletteInput.addEventListener('input', () => renderPalette(paletteInput.value));
    paletteList.addEventListener('mousemove', (event) => {
        const item = event.target.closest('[data-palette-index]');
        if (item) setPaletteActive(parseInt(item.getAttribute('data-palette-index'), 10));
    });
    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k' && $('.app-shell')) {
            event.preventDefault();
            if (palette.classList.contains('is-open')) closePalette(); else openPalette();
            return;
        }
        if (!palette.classList.contains('is-open')) return;
        if (event.key === 'Escape') { event.preventDefault(); closePalette(); }
        else if (event.key === 'ArrowDown') { event.preventDefault(); setPaletteActive(paletteActive + 1); }
        else if (event.key === 'ArrowUp') { event.preventDefault(); setPaletteActive(paletteActive - 1); }
        else if (event.key === 'Enter') { event.preventDefault(); activatePalette(paletteActive); }
    });

    /* --------------------------- Session check ---------------------------- */
    // Gracefully ignore missing elements; charts re-render on device pixel ratio changes.
})();

/* ------------------------- Masked value reveal (top-level) ------------------------- */
document.addEventListener('click', (event) => {
    const button = event.target.closest('#pw-reveal');
    if (!button) return;
    const code = document.getElementById('hosting-password');
    if (!code) return;
    const real = code.getAttribute('data-real');
    if (!real) return;
    const mask = (v) => v.length <= 3 ? v : v.slice(0, 3) + '•'.repeat(Math.max(4, Math.min(12, v.length - 3)));
    if (code.getAttribute('data-shown') === '1') {
        code.textContent = mask(real);
        code.setAttribute('data-shown', '0');
    } else {
        code.textContent = real;
        code.setAttribute('data-shown', '1');
    }
});
