import * as Turbo from '@hotwired/turbo';

// Show the Saudi green progress bar quickly if a navigation takes longer than 60ms
Turbo.config.drive.progressBarDelay = 60;

// Start Turbo prefetch on touchstart for mobile taps (~150ms head start)
document.addEventListener('touchstart', (event) => {
    const link = event.target?.closest?.('a[href]');
    if (!link || link.target || link.hasAttribute('download')) return;
    if (link.dataset.turbo === 'false' || link.dataset.turboMethod || link.dataset.turboPrefetch === 'false') return;
    const href = link.getAttribute('href') || '';
    if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:')) return;
    if (link.origin !== window.location.origin) return;
    link.dispatchEvent(new MouseEvent('mouseenter', { bubbles: false, cancelable: true }));
}, { passive: true });

// Preserve sidebar expanded/collapsed state seamlessly before Turbo swaps the DOM
const applySidebarState = (root = document) => {
    const sidebar = root.getElementById ? root.getElementById('platform-sidebar') : root.querySelector('#platform-sidebar');
    if (!sidebar) return;
    const expanded = localStorage.getItem('platform_sidebar_expanded') !== 'false';
    sidebar.dataset.expanded = expanded ? 'true' : 'false';
    sidebar.querySelectorAll('[data-sidebar-toggle]').forEach((btn) => {
        btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    });
};

document.addEventListener('turbo:before-render', (event) => {
    applySidebarState(event.detail.newBody);
});

// Close any open modal before Turbo caches the page snapshot
document.addEventListener('turbo:before-cache', () => {
    const dialog = document.getElementById('confirm-delete');
    if (dialog?.open) dialog.close();
});

const initSidebar = () => {
    const sidebar = document.getElementById('platform-sidebar');
    if (!sidebar) return;
    applySidebarState(document);

    sidebar.querySelectorAll('[data-sidebar-toggle]').forEach((btn) => {
        if (btn.dataset.bound === '1') return;
        btn.dataset.bound = '1';
        btn.addEventListener('click', () => {
            const next = sidebar.dataset.expanded !== 'true';
            localStorage.setItem('platform_sidebar_expanded', next ? 'true' : 'false');
            applySidebarState(document);
        });
    });

    const groups = [...sidebar.querySelectorAll('[data-nav-group]')];
    groups.forEach((group) => {
        const toggle = group.querySelector('[data-nav-group-toggle]');
        if (!toggle || toggle.dataset.bound === '1') return;
        toggle.dataset.bound = '1';
        toggle.addEventListener('click', () => {
            const willOpen = group.dataset.open !== 'true';
            groups.forEach((other) => {
                const open = other === group ? willOpen : false;
                other.dataset.open = open ? 'true' : 'false';
                const btn = other.querySelector('[data-nav-group-toggle]');
                if (btn) btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        });
    });
};

const initConfirmDelete = () => {
    const dialog = document.getElementById('confirm-delete');
    if (!dialog) return;

    document.querySelectorAll('[data-delete]').forEach((button) => {
        if (button.dataset.bound === '1') return;
        button.dataset.bound = '1';
        button.addEventListener('click', () => {
            dialog.querySelector('[data-target]').textContent = button.dataset.name;
            dialog.querySelector('form').action = button.dataset.delete;
            dialog.showModal();
        });
    });
};

const initPlanFilters = () => {
    const buttons = document.querySelectorAll('[data-plan-filter]');
    const search = document.querySelector('[data-plan-search]');
    const cards = document.querySelectorAll('[data-plan-card]');
    if (!buttons.length && !search) return;

    let currentFilter = 'all';
    const apply = () => {
        const q = (search?.value || '').trim().toLowerCase();
        cards.forEach((card) => {
            const matchState = currentFilter === 'all' || card.dataset.state === currentFilter;
            const matchQuery = !q || (card.dataset.search || '').includes(q);
            card.classList.toggle('hidden', !(matchState && matchQuery));
        });
    };

    buttons.forEach((btn) => {
        if (btn.dataset.bound === '1') return;
        btn.dataset.bound = '1';
        btn.addEventListener('click', () => {
            currentFilter = btn.dataset.planFilter;
            buttons.forEach((b) => {
                const active = b === btn;
                b.setAttribute('aria-pressed', active ? 'true' : 'false');
                b.classList.toggle('bg-brand-saudi', active);
                b.classList.toggle('border-brand-saudi', active);
                b.classList.toggle('text-white', active);
                b.classList.toggle('bg-surface', !active);
                b.classList.toggle('border-line', !active);
                b.classList.toggle('text-ink-secondary', !active);
            });
            apply();
        });
    });

    if (search && search.dataset.bound !== '1') {
        search.dataset.bound = '1';
        search.addEventListener('input', apply);
    }
};

const initPlanFormPreview = () => {
    const defaults = {
        name: 'اسم الباقة يظهر هنا',
        description: 'الوصف المختصر للباقة يظهر هنا للمعلمين.',
        price: '0.00',
        days: '30',
        devices: '4',
    };

    Object.entries(defaults).forEach(([key, fallback]) => {
        const input = document.querySelector(`[data-preview-input="${key}"]`);
        const target = document.querySelector(`[data-preview-target="${key}"]`);
        if (!input || !target || input.dataset.bound === '1') return;
        input.dataset.bound = '1';
        input.addEventListener('input', () => {
            target.textContent = input.value.trim() || fallback;
        });
    });

    const offeringSearch = document.querySelector('[data-offering-search]');
    const offeringItems = document.querySelectorAll('[data-offering-item]');
    if (offeringSearch && offeringSearch.dataset.bound !== '1') {
        offeringSearch.dataset.bound = '1';
        offeringSearch.addEventListener('input', () => {
            const q = offeringSearch.value.trim().toLowerCase();
            offeringItems.forEach((item) => {
                item.classList.toggle('hidden', q !== '' && !item.dataset.offeringItem.includes(q));
            });
        });
    }
};

const initConnectionTests = () => {
    document.querySelectorAll('[data-test-url]').forEach((button) => {
        if (button.dataset.bound === '1') return;
        button.dataset.bound = '1';

        const form = button.form;
        const result = document.getElementById(button.getAttribute('aria-controls'));
        const idleLabel = button.textContent;
        const delivery = button.dataset.sendTest;
        const inputs = delivery ? [...form.querySelectorAll('input:not([type=hidden]),button[type=submit]')] : [];
        let pending;

        const show = (state, message) => {
            result.dataset.state = state;
            result.hidden = false;
            result.textContent = message;
        };

        const resetButton = () => {
            pending = null;
            inputs.forEach((input) => { input.disabled = false; });
            button.disabled = false;
            button.textContent = idleLabel;
        };

        form.addEventListener('input', (event) => {
            if (event.target.name === 'enabled') return;
            pending?.abort();
            resetButton();
            result.hidden = true;
            result.textContent = '';
        });

        button.addEventListener('click', async () => {
            let payload;
            if (delivery) {
                const fields = ['sender_name', 'secret', 'recipient'];
                if (delivery === 'brevo') fields.push('login', 'sender_email');
                payload = Object.fromEntries(fields.map((field) => [field, form.elements.namedItem(field).value.trim()]));
                inputs.forEach((input) => { input.disabled = true; });
            } else {
                const mode = form.elements.namedItem('mode').value;
                if (!mode) {
                    show('error', 'اختر وضع الدفع أولًا.');
                    return;
                }
                const field = mode + '_secret';
                payload = { mode, [field]: form.elements.namedItem(field).value.trim() };
            }
            const check = new AbortController();
            pending = check;
            button.disabled = true;
            button.textContent = delivery ? 'جارٍ الإرسال…' : 'جارٍ الاختبار…';
            show('pending', delivery ? 'جارٍ إرسال رسالة الاختبار…' : 'جارٍ التحقق من المفتاح لدى البوابة…');
            const timer = setTimeout(() => check.abort(), delivery ? 30000 : 15000);

            try {
                const response = await fetch(button.dataset.testUrl, {
                    method: 'POST',
                    mode: 'same-origin',
                    redirect: 'error',
                    signal: check.signal,
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': form.elements.namedItem('_token').value,
                    },
                    body: JSON.stringify(payload),
                });
                const data = await response.json().catch(() => null);
                if (pending !== check) return;

                if (response.ok && typeof data?.ok === 'boolean') {
                    show(data.ok ? 'success' : 'error', [data.mode, data.source, data.message].filter(Boolean).join(' · '));
                } else if (response.status === 422 && data?.errors) {
                    show('error', Object.values(data.errors).flat().join(' '));
                } else if (response.status === 429) {
                    show('error', 'طلبات كثيرة. انتظر دقيقة ثم أعد الاختبار.');
                } else if ([401, 403, 419].includes(response.status)) {
                    show('error', 'تحقق من تسجيل الدخول بحساب المالك ثم حدّث الصفحة.');
                } else {
                    show('error', 'تعذّر إكمال الاختبار. أعد المحاولة لاحقًا.');
                }
            } catch {
                if (pending === check) {
                    show('error', delivery
                        ? 'تعذّر تأكيد الإرسال. تحقق من وصول الرسالة قبل إعادة المحاولة.'
                        : 'تعذّر الوصول إلى الخادم. تحقق من الاتصال وأعد المحاولة.');
                }
            } finally {
                clearTimeout(timer);
                if (pending === check) resetButton();
            }
        });
    });
};

document.addEventListener('change', (event) => {
    const field = event.target;
    if (field.matches('[data-all-presets]')) {
        field.form.querySelectorAll('input[name="names[]"]').forEach((option) => { option.checked = field.checked; });
    }
    if (field.matches('[data-library-filters] select')) {
        const names = ['stage', 'grade', 'course', 'category', 'region'];
        if (['stage', 'grade', 'course'].includes(field.name)) {
            names.slice(names.indexOf(field.name) + 1).forEach((name) => { field.form.elements[name].value = ''; });
        }
        field.form.requestSubmit();
    }
});

const initCourseOrder = () => {
    document.querySelectorAll('[data-course-order]').forEach((list) => {
        if (list.dataset.bound === '1') return;
        list.dataset.bound = '1';

        const form = list.closest('form');
        const status = form.querySelector('[data-position-status]');
        let pending = false;
        let saving = false;
        const saveOrder = async () => {
            if (!list.hasAttribute('data-autosave')) return;
            pending = true;
            if (saving) return;
            saving = true;
            const buttons = form.closest('section').querySelectorAll('button[type="submit"]');
            buttons.forEach((button) => { button.disabled = true; });
            try {
                while (pending) {
                    pending = false;
                    status.textContent = 'جارٍ الحفظ…';
                    const response = await fetch(form.action, {
                        method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' },
                    });
                    if (!response.ok || !(await response.json()).saved) throw new Error();
                }
                status.textContent = 'تم حفظ ترتيب الأقسام';
            } catch {
                status.textContent = 'تعذر الحفظ التلقائي. جرّب زر حفظ والعودة.';
            } finally {
                saving = false;
                buttons.forEach((button) => { button.disabled = false; });
            }
        };
        list.addEventListener('change', saveOrder);
        let dragged;

        const update = (moved) => {
            const rows = [...list.querySelectorAll('li[draggable]')];
            rows.forEach((row, index) => {
                row.querySelector('[data-move="up"]').disabled = index === 0;
                row.querySelector('[data-move="down"]').disabled = index === rows.length - 1;
            });
            if (moved) {
                status.textContent = moved.querySelector('h2').textContent + ' في الموضع ' + (rows.indexOf(moved) + 1);
                saveOrder();
            }
        };
        update();

        list.addEventListener('click', (event) => {
            const button = event.target.closest('[data-move]');
            if (!button) return;
            const row = button.closest('li');
            if (button.dataset.move === 'up') row.previousElementSibling?.before(row);
            else row.nextElementSibling?.after(row);
            update(row);
            (button.disabled ? row.querySelector('[data-move]:enabled') : button)?.focus();
        });

        list.addEventListener('dragstart', (event) => {
            dragged = event.target.closest('li[draggable]');
            if (!dragged) return;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', dragged.querySelector('h2').textContent);
            dragged.dataset.dragging = 'true';
        });
        list.addEventListener('dragover', (event) => {
            if (!dragged) return;
            event.preventDefault();
            const target = event.target.closest('li');
            if (!target || target === dragged) return;
            const { top, height } = target.getBoundingClientRect();
            if (event.clientY < top + height / 2) target.before(dragged);
            else target.after(dragged);
        });
        const finish = (event) => {
            if (!dragged) return;
            event.preventDefault();
            delete dragged.dataset.dragging;
            update(dragged);
            dragged = null;
        };
        list.addEventListener('drop', finish);
        list.addEventListener('dragend', finish);
    });
};

const initPage = () => {
    initSidebar();
    initConfirmDelete();
    initPlanFilters();
    initPlanFormPreview();
    initConnectionTests();
    initCourseOrder();
};

document.addEventListener('turbo:load', initPage);

// Delegate events so cached Turbo pages keep working after navigation.
const refreshTeacherTools = () => {
    const form = document.querySelector('[data-question-form]');
    form?.querySelectorAll('[data-kind]').forEach((section) => {
        section.hidden = section.disabled = section.dataset.kind !== form.elements.kind.value;
    });
    const picker = document.querySelector('[data-exam-picker]');
    if (picker) {
        const selected = [...picker.querySelectorAll('[data-points]:checked')];
        const total = selected.reduce((sum, input) => sum + Number(input.dataset.points), 0);
        picker.querySelector('[data-score]').textContent = 'الأسئلة ' + selected.length + ' · الدرجات ' + total;
    }
};

document.addEventListener('turbo:load', refreshTeacherTools);
document.addEventListener('change', (event) => {
    if (event.target.matches('[data-question-form] select, [data-points]')) refreshTeacherTools();
});
document.addEventListener('input', (event) => {
    if (!event.target.matches('[data-question-filter]')) return;
    const search = event.target.value.trim().toLowerCase();
    event.target.closest('[data-exam-picker]').querySelectorAll('[data-option]').forEach((row) => {
        row.hidden = !row.textContent.toLowerCase().includes(search);
    });
});
document.addEventListener('click', (event) => {
    const move = event.target.closest('[data-shift]');
    if (move) {
        const row = move.closest('[data-option]');
        const up = move.dataset.shift === 'up';
        let target = up ? row.previousElementSibling : row.nextElementSibling;
        while (target?.hidden) target = up ? target.previousElementSibling : target.nextElementSibling;
        if (target) {
            if (up) target.before(row);
            else target.after(row);
            move.focus();
        }
        return;
    }
    const control = event.target.closest('[data-add-row], [data-remove-row]');
    if (!control) return;
    const section = control.closest('[data-register]');
    const list = section.querySelector('[data-rows]');
    if (control.hasAttribute('data-add-row')) {
        if (list.children.length >= 100) return;
        const clone = list.firstElementChild.cloneNode(true);
        clone.querySelectorAll('input').forEach(input => { input.value = ''; input.defaultValue = ''; });
        list.append(clone);
    } else if (list.children.length > 1) {
        control.closest('[data-row]').remove();
    } else {
        list.querySelectorAll('input').forEach(input => { input.value = ''; });
    }
    [...list.children].forEach((row, index) => {
        row.querySelectorAll('input').forEach((input) => {
            input.name = input.name.replace(/^rows\[[^\]]+\]/, 'rows[' + index + ']');
            const label = input.parentElement.querySelector('label');
            input.id = 'entry-' + index + '-' + input.name.split('[').pop().replace(']', '');
            label.htmlFor = input.id;
        });
    });
    section.querySelector('[data-add-row]').disabled = list.children.length >= 100;
    if (control.hasAttribute('data-add-row')) list.lastElementChild.querySelector('input').focus();
});

const initDocumentTemplate = () => {
    const form = document.querySelector('[data-template-form]');
    const frame = document.querySelector('[data-template-preview]');
    if (!form || !frame || form.dataset.previewReady) return;
    form.dataset.previewReady = 'true';
    const refresh = () => {
        const paper = frame.contentDocument;
        const heading = paper?.querySelector('[data-heading]');
        if (!heading) return;
        const field = name => form.elements.namedItem(name).value;
        const accent = field('accent');
        const style = paper.documentElement.style;
        style.setProperty('--ink', accent);
        style.setProperty('--gold', field('decoration'));
        style.setProperty('--font', '"' + field('font') + '"');
        paper.body.className = field('layout');
        heading.textContent = field('heading').trim() || heading.dataset.default || '';
        paper.querySelector('footer').textContent = field('footer').trim();
        const [r, g, b] = accent.slice(1).match(/../g).map(hex => parseInt(hex, 16));
        document.querySelector('[data-contrast-note]').hidden = (r * 299 + g * 587 + b * 114) < 145000;
    };
    frame.addEventListener('load', refresh);
    form.addEventListener('input', refresh);
    refresh();
};

document.addEventListener('turbo:load', initDocumentTemplate);
