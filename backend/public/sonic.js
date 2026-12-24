(() => {
    'use strict';
    const ar = document.documentElement.lang.startsWith('ar');
    const dialog = document.querySelector('#confirm-action');
    const confirmed = new WeakSet();
    document.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || form.method === 'dialog') return;
        if (form.getAttribute('aria-busy') === 'true') {
            event.preventDefault();
            return;
        }
        if (form.dataset.confirm && !confirmed.delete(form)) {
            const label = event.submitter?.name === 'decision'
                ? event.submitter.textContent.trim()
                : (ar ? 'تأكيد الحذف' : 'Confirm deletion');
            if (dialog?.showModal && form.requestSubmit) {
                event.preventDefault();
                if (dialog.open) return;
                dialog.querySelector('p').textContent = form.dataset.confirm;
                dialog.querySelector('[value="confirm"]').textContent = label;
                dialog.returnValue = 'cancel';
                const opener = event.submitter || document.activeElement;
                const trapFocus = e => {
                    if (e.key !== 'Tab') return;
                    const focusables = Array.from(dialog.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'));
                    if (!focusables.length) return;
                    const first = focusables[0];
                    const last = focusables[focusables.length - 1];
                    if (e.shiftKey && document.activeElement === first) {
                        e.preventDefault();
                        last.focus();
                    } else if (!e.shiftKey && document.activeElement === last) {
                        e.preventDefault();
                        first.focus();
                    }
                };
                dialog.addEventListener('keydown', trapFocus);
                dialog.addEventListener('close', () => {
                    dialog.removeEventListener('keydown', trapFocus);
                    if (dialog.returnValue !== 'confirm') {
                        if (opener && typeof opener.focus === 'function') opener.focus();
                        return;
                    }
                    confirmed.add(form);
                    form.requestSubmit(event.submitter || undefined);
                    confirmed.delete(form);
                }, { once: true });
                dialog.showModal();
                return;
            }
            event.preventDefault();
            const retry = control(label, () => {
                confirmed.add(form);
                form.requestSubmit(event.submitter || undefined);
            });
            form.querySelector('[data-retry]')?.remove();
            retry.dataset.retry = '1';
            form.append(retry);
            retry.focus();
            return;
        }
        if (form.method === 'post' && !form.target && !form.action.includes('/excel/export')) {
            form.setAttribute('aria-busy', 'true');
            window.setTimeout(() => form.removeAttribute('aria-busy'), 15000);
        }
    });
    window.addEventListener('pageshow', () => document.querySelectorAll('form[aria-busy]').forEach(f => f.removeAttribute('aria-busy')));

    // Keep existing results visible on fast searches. Restore them on history navigation.
    const clearPending = () => document.querySelectorAll('.table-wrap[aria-busy]')
        .forEach(wrap => wrap.removeAttribute('aria-busy'));
    window.addEventListener('pageshow', clearPending);
    document.addEventListener('submit', event => {
        if (!event.target.matches('[data-server-filters]') || event.defaultPrevented) return;
        const wrap = event.target.closest('.panel')?.querySelector('.table-wrap');
        if (!wrap) return;
        const timer = setTimeout(() => wrap.setAttribute('aria-busy', 'true'), 200);
        window.addEventListener('pagehide', () => clearTimeout(timer), { once: true });
        setTimeout(clearPending, 10000);
    });

    const digits = value => value.replace(/[٠-٩۰-۹]/g, n => String(n.charCodeAt(0) & 15)).replace(/٫/g, '.');
    document.addEventListener('input', event => {
        const field = event.target;
        if (field.matches('[data-number], input[type="tel"]')) {
            const normalized = digits(field.value);
            if (normalized !== field.value) {
                const pos = field.selectionStart;
                field.value = normalized;
                field.setSelectionRange(pos, pos);
            }
        }
    });
    const syncSelection = table => {
        const all = table.querySelector('[data-select-all]');
        if (!all) return;
        const boxes = Array.from(table.querySelectorAll('tbody tr:not([hidden]) [data-select-row]:enabled'));
        const count = boxes.filter(box => box.checked).length;
        all.checked = count > 0 && count === boxes.length;
        all.indeterminate = count > 0 && count < boxes.length;
        all.disabled = !boxes.length;
    };
    document.addEventListener('change', event => {
        const box = event.target;
        if (!box.matches('[data-select-all],[data-select-row]')) return;
        const table = box.closest('table');
        if (box.matches('[data-select-all]')) {
            table.querySelectorAll('tbody tr:not([hidden]) [data-select-row]:enabled')
                .forEach(input => { input.checked = box.checked; });
        }
        syncSelection(table);
    });
    document.addEventListener('paste', event => {
        const field = event.target;
        if (!field.matches('input[type="number"],input[type="tel"],input[inputmode="decimal"]')) return;
        const text = event.clipboardData?.getData('text');
        if (!text || text === digits(text) || !/^\+?\d+(?:\.\d+)?$/.test(digits(text))) return;
        event.preventDefault();
        const converted = digits(text);
        if (typeof field.setRangeText === 'function' && field.selectionStart !== null && field.selectionEnd !== null) {
            field.setRangeText(converted, field.selectionStart, field.selectionEnd, 'end');
        } else {
            field.value = converted;
        }
        field.dispatchEvent(new Event('input', { bubbles: true }));
    });

    const control = (label, action) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn';
        button.textContent = label;
        button.addEventListener('click', action);
        return button;
    };
    document.querySelectorAll('[data-server-filters]').forEach(form => {
        const search = form.elements.q;
        const key = 'sonic-search:' + location.pathname;
        let timer;
        if (sessionStorage.getItem(key) === search.value) {
            sessionStorage.removeItem(key);
            search.focus({preventScroll: true});
            search.setSelectionRange(search.value.length, search.value.length);
        }
        search.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                sessionStorage.setItem(key, search.value);
                form.requestSubmit();
            }, 350);
        });
        form.addEventListener('submit', () => clearTimeout(timer));
    });
    // Keep search in reach while allowing less frequent filters to collapse.
    document.querySelectorAll('[data-server-filters]').forEach((form, index) => {
        const field = form.querySelector('label:has([name=q])');
        if (!field) return;
        const options = document.createElement('div');
        options.id = 'filter-options-' + index;
        options.className = 'filter-options';
        for (const item of [...form.children]) {
            if (item !== field && item.type !== 'hidden') options.append(item);
        }
        const toggle = control(ar ? 'الفلاتر' : 'Filters', () => {
            toggle.setAttribute('aria-expanded', String(toggle.getAttribute('aria-expanded') !== 'true'));
        });
        toggle.classList.add('filter-toggle');
        toggle.setAttribute('aria-controls', options.id);
        const applied = [...options.querySelectorAll('input, select')].some(input =>
            input.name === 'per_page' ? input.value !== '25' : Boolean(input.value));
        toggle.setAttribute('aria-expanded', String(applied));
        form.append(toggle, options);
    });

    // One semantic table for both layouts. Retain the original sorting controls.
    document.querySelectorAll('.data-table').forEach(table => {
        const heads = table.tHead?.rows[0]?.cells;
        if (!heads || !table.tBodies[0] || table.querySelector('[rowspan], [colspan]')) return;
        const rows = [...table.tBodies[0].rows];
        if (!rows.length || rows.some(row => row.cells.length !== heads.length)) return;
        table.classList.add('record-table');
        for (const row of rows) {
            [...row.cells].forEach((cell, i) => {
                cell.dataset.label = heads[i].textContent.trim() || (ar ? 'تحديد' : 'Select');
            });
        }
    });

    const compare = new Intl.Collator(document.documentElement.lang, { numeric: true, sensitivity: 'base' });
    document.querySelectorAll('.table-wrap > table.data-table').forEach(table => {
        const wrap = table.parentElement;
        wrap.tabIndex = 0;
        wrap.setAttribute('role', 'region');
        wrap.setAttribute('aria-label', table.caption?.textContent.trim() || (ar ? 'جدول البيانات' : 'Data table'));
        const hint = document.createElement('p');
        hint.className = 'scroll-hint';
        hint.textContent = ar ? 'مرّر أفقيًا لعرض بقية الأعمدة' : 'Scroll horizontally for more columns';
        wrap.before(hint);
        const updateHint = () => { hint.hidden = wrap.scrollWidth <= wrap.clientWidth + 1; };
        updateHint();
        const observer = new ResizeObserver(updateHint);
        observer.observe(wrap);
        observer.observe(table);
        if (wrap.hasAttribute('data-server-page')) return;
        const body = table.tBodies[0];
        if (!body || !table.tHead || table.closest('form') || body.rows.length < 2 || body.querySelector('[rowspan],[colspan]')) return;
        const rows = Array.from(body.rows);
        const tools = document.createElement('div');
        tools.className = 'table-tools';
        const search = document.createElement('input');
        search.type = 'search';
        search.className = 'input';
        search.placeholder = ar ? 'بحث في الجدول' : 'Search table';
        search.setAttribute('aria-label', search.placeholder);
        let page = 0;
        const size = 15;
        const previous = control(ar ? 'السابق' : 'Previous', () => { page--; render(); });
        const next = control(ar ? 'التالي' : 'Next', () => { page++; render(); });
        const count = document.createElement('output');
        count.setAttribute('aria-live', 'polite');
        const render = () => {
            const query = digits(search.value.trim().toLocaleLowerCase());

            let found = 0;
            for (const row of rows) {
                const matches = digits((row.dataset.search ?? row.textContent).toLocaleLowerCase()).includes(query);
                row.hidden = !matches || Math.floor(found / size) !== page;
                const box = row.querySelector('[data-select-row]');
                if (box && row.hidden) box.checked = false;
                if (matches) found++;
            }
            syncSelection(table);
            previous.disabled = page === 0;
            next.disabled = (page + 1) * size >= found;
            previous.hidden = next.hidden = found <= size;
            count.textContent = found ? ['\u2066', page * size + 1, '–', Math.min(found, (page + 1) * size), '\u2069', ar ? ' من ' : ' of ', found].join('') : (ar ? 'لا توجد نتائج' : 'No results');
        };
        search.addEventListener('input', () => { page = 0; render(); });
        tools.append(search, previous, count, next);
        wrap.before(tools);
        const headers = Array.from(table.tHead.rows[0].cells);
        headers.forEach((header, i) => {
            if (header.children.length || !header.textContent.trim() || rows.some(row => !row.cells[i] || row.cells[i].querySelector('form,button,input'))) return;
            header.replaceChildren(control(header.textContent.trim(), () => {
                const ascending = header.getAttribute('aria-sort') !== 'ascending';
                headers.forEach(h => h.removeAttribute('aria-sort'));
                header.setAttribute('aria-sort', ascending ? 'ascending' : 'descending');
                rows.sort((a, b) => (ascending ? 1 : -1) * compare.compare(a.cells[i].textContent.trim(), b.cells[i].textContent.trim()));
                body.append(...rows);
                page = 0;
                render();
            }));
        });
        if (table.classList.contains('record-table') && table.tHead.querySelector('button')) {
            const sort = control(ar ? 'ترتيب حسب' : 'Sort by', () => {
                const open = table.classList.toggle('show-sort');
                sort.setAttribute('aria-expanded', String(open));
            });
            sort.classList.add('sort-toggle');
            sort.setAttribute('aria-expanded', 'false');
            tools.append(sort);
        }
        render();
    });

    document.addEventListener('change', event => {
        const input = event.target;
        if (!input.matches('input[type="file"][data-image-preview]')) return;
        const target = document.getElementById(input.dataset.imagePreview);
        if (!target) return;
        const file = input.files && input.files[0];
        if (target.dataset.objectUrl) {
            URL.revokeObjectURL(target.dataset.objectUrl);
        }
        if (!file) {
            target.hidden = true;
            target.removeAttribute('src');
            return;
        }
        const url = URL.createObjectURL(file);
        target.dataset.objectUrl = url;
        target.src = url;
        target.hidden = false;
    });

    const navToggle = document.querySelector('[data-nav-toggle]');
    const sideNav = document.getElementById('side-nav');
    if (navToggle && sideNav) {
        const showActiveLink = () => {
            const active = sideNav.querySelector('[aria-current=page]');
            if (!active) return;
            const offset = active.getBoundingClientRect().bottom - sideNav.getBoundingClientRect().bottom;
            if (offset > 0) sideNav.scrollTop += offset + 24;
        };
        showActiveLink();
        const closeNav = (returnFocus = false) => {
            sideNav.classList.remove('is-open');
            navToggle.setAttribute('aria-expanded', 'false');
            if (returnFocus) navToggle.focus();
        };
        document.addEventListener('focusin', e => {
            if (!e.target.closest('.sidebar')) closeNav();
        });
        document.addEventListener('click', e => {
            if (!e.target.closest('.sidebar')) closeNav();
        });
        navToggle.addEventListener('click', () => {
            const opening = !sideNav.classList.contains('is-open');
            sideNav.classList.toggle('is-open', opening);
            navToggle.setAttribute('aria-expanded', String(opening));
            if (opening) showActiveLink();
        });
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape' && sideNav.classList.contains('is-open')) {
                closeNav(true);
            }
        });
    }

    // Sound mute toggle + gentle Web Audio chime
    const soundBtn = document.querySelector('[data-sound-toggle]');
    const isMuted = () => { try { return localStorage.getItem('sonic-muted') === '1'; } catch (_) { return false; } };
    const syncSoundBtn = () => {
        if (!soundBtn) return;
        const muted = isMuted();
        soundBtn.setAttribute('aria-pressed', String(muted));
    };
    syncSoundBtn();
    soundBtn?.addEventListener('click', () => {
        try { localStorage.setItem('sonic-muted', isMuted() ? '0' : '1'); } catch (_) {}
        syncSoundBtn();
    });
    const chime = kind => {
        if (isMuted()) return;
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            const ctx = new Ctx();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.value = kind === 'error' ? 280 : 660;
            gain.gain.setValueAtTime(0.06, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.18);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.18);
        } catch (_) {}
    };

    // Toast auto-dismiss (5s with hover pause)
    document.querySelectorAll('[data-toast]').forEach(toast => {
        chime(toast.dataset.sound || 'success');
        let remaining = 5000;
        let started = Date.now();
        let timer = setTimeout(() => toast.remove(), remaining);
        toast.querySelector('[data-toast-close]')?.addEventListener('click', () => {
            clearTimeout(timer);
            toast.remove();
        });
        toast.addEventListener('mouseenter', () => {
            clearTimeout(timer);
            remaining = Math.max(0, remaining - (Date.now() - started));
        });
        toast.addEventListener('mouseleave', () => {
            started = Date.now();
            timer = setTimeout(() => toast.remove(), remaining);
        });
    });

    // Quick Inventory +/- steppers and dirty-row counter
    const invForm = document.querySelector('[data-inventory-form]');
    if (invForm) {
        const counter = document.querySelector('[data-inventory-count]');
        const updateDirty = () => {
            let changed = 0;
            invForm.querySelectorAll('tr[data-inventory-row]').forEach(row => {
                const inputs = row.querySelectorAll('.qty-input, .price-input');
                let isDirty = false;
                inputs.forEach(input => {
                    if (input.value.trim() !== String(input.dataset.initial ?? '')) {
                        isDirty = true;
                    }
                });
                row.classList.toggle('is-dirty', isDirty);
                if (isDirty) changed++;
            });
            if (counter) {
                counter.textContent = changed
                    ? (ar ? `عدد الصفوف المعدّلة: ${changed}` : `Modified rows: ${changed}`)
                    : (ar ? 'غيّر الأسعار أو الكميات المطلوبة ثم اضغط حفظ.' : 'Edit any prices or quantities then click save.');
            }
        };
        invForm.addEventListener('click', e => {
            const btn = e.target.closest('[data-qty-step]');
            if (!btn) return;
            const input = btn.closest('.qty-stepper')?.querySelector('.qty-input');
            if (!input) return;
            const cur = parseInt(digits(input.value) || '0', 10);
            const next = Math.max(0, cur + parseInt(btn.dataset.qtyStep, 10));
            input.value = String(next);
            updateDirty();
        });
        invForm.addEventListener('input', updateDirty);
    }

    // Inline product variations row builder
    const addVariantBtn = document.querySelector('[data-add-variant]');
    const variantList = document.querySelector('[data-variant-list]');
    if (addVariantBtn && variantList) {
        let vIdx = 0;
        addVariantBtn.addEventListener('click', () => {
            const row = document.createElement('div');
            row.className = 'variant-row';
            row.innerHTML = `
                <label>${ar ? 'السعر' : 'Price'}<input class="input" type="text" inputmode="decimal" data-number name="variants[${vIdx}][price]" placeholder="12.50" required></label>
                <label>${ar ? 'الكمية' : 'Quantity'}<input class="input" type="text" inputmode="numeric" data-number name="variants[${vIdx}][quantity]" placeholder="10" value="0" required></label>
                <button type="button" class="btn" data-remove-variant>${ar ? 'حذف' : 'Remove'}</button>
            `;
            variantList.append(row);
            vIdx++;
        });
        variantList.addEventListener('click', e => {
            const rm = e.target.closest('[data-remove-variant]');
            if (rm) rm.closest('.variant-row')?.remove();
        });
    }

    // Permission batch builder (Module x multiple Actions)
    const permMod = document.querySelector('[data-perm-module]');
    const permModLabel = document.querySelector('[data-perm-module-label]');
    const permName = document.getElementById('name');
    const permLabel = document.getElementById('label');
    if (permMod) {
        const actionBoxes = () => Array.from(document.querySelectorAll('[data-perm-action-box]'));
        const syncPermBatch = () => {
            const m = permMod.value;
            const mLbl = permMod.options[permMod.selectedIndex]?.dataset.label || m;
            if (permModLabel) permModLabel.value = m ? mLbl : '';

            const checked = actionBoxes().filter(b => b.checked);
            if (permName) {
                if (m && checked.length > 0) {
                    permName.required = false;
                    if (checked.length === 1) {
                        const a = checked[0].value;
                        const aLbl = checked[0].dataset.label || a;
                        permName.value = `${m}.${a}`;
                        if (permLabel && !permLabel.value) permLabel.value = `${mLbl} — ${aLbl}`;
                    }
                } else {
                    permName.required = !permMod.closest('[data-perm-batch]');
                }
            }
        };
        permMod.addEventListener('change', syncPermBatch);
        document.addEventListener('change', e => {
            if (e.target.matches?.('[data-perm-action-box], [data-select-all="perm_actions"]')) {
                syncPermBatch();
            }
        });
        syncPermBatch();
    }

    // Multi-row Variations batch builder
    const varBatch = document.querySelector('[data-variation-batch]');
    if (varBatch) {
        const tbody = varBatch.querySelector('[data-variation-rows]');
        const tpl = varBatch.querySelector('[data-variation-row-template]');
        const addBtn = varBatch.querySelector('[data-add-variation-row]');
        let nextIdx = parseInt(varBatch.dataset.nextIndex || '0', 10);
        addBtn?.addEventListener('click', () => {
            if (!tbody || !tpl) return;
            const html = tpl.innerHTML.replace(/__INDEX__/g, String(nextIdx));
            tbody.insertAdjacentHTML('beforeend', html);
            nextIdx++;
        });
        tbody?.addEventListener('click', e => {
            const rm = e.target.closest('[data-remove-variation-row]');
            if (!rm) return;
            const rows = tbody.querySelectorAll('[data-variation-row]');
            if (rows.length <= 1) return;
            rm.closest('[data-variation-row]')?.remove();
        });
    }

    // Generic Select All checkbox + live counter
    document.querySelectorAll('[data-select-all]').forEach(master => {
        const group = master.dataset.selectAll;
        const boxes = () => Array.from(document.querySelectorAll(`input[type="checkbox"][data-select-group="${group}"]`));
        const counter = document.querySelector(`[data-select-count="${group}"]`);
        const sync = () => {
            const list = boxes();
            const checked = list.filter(b => b.checked).length;
            master.checked = list.length > 0 && checked === list.length;
            master.indeterminate = checked > 0 && checked < list.length;
            if (counter) {
                counter.textContent = ar
                    ? `${checked} من ${list.length} محدد`
                    : `${checked} of ${list.length} selected`;
            }
        };
        master.addEventListener('change', () => {
            boxes().forEach(b => { b.checked = master.checked; });
            sync();
        });
        document.addEventListener('change', e => {
            if (e.target.matches?.(`input[type="checkbox"][data-select-group="${group}"]`)) {
                sync();
            }
        });
        sync();
    });
})();
