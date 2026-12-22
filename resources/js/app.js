document.querySelectorAll('[data-test-url]').forEach((button) => {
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
            if (pending === check) show('error', delivery
                ? 'تعذّر تأكيد الإرسال. تحقق من وصول الرسالة قبل إعادة المحاولة.'
                : 'تعذّر الوصول إلى الخادم. تحقق من الاتصال وأعد المحاولة.');
        } finally {
            clearTimeout(timer);
            if (pending === check) resetButton();
        }
    });
});

document.querySelectorAll('[data-course-order]').forEach((list) => {
    const status = list.closest('form').querySelector('[data-position-status]');
    let dragged;

    const update = (moved) => {
        const rows = [...list.querySelectorAll('li[draggable]')];
        rows.forEach((row, index) => {
            row.querySelector('[data-move="up"]').disabled = index === 0;
            row.querySelector('[data-move="down"]').disabled = index === rows.length - 1;
        });
        if (moved) {
            status.textContent = moved.querySelector('h2').textContent + ' في الموضع ' + (rows.indexOf(moved) + 1);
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
