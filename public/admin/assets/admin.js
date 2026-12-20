// Loopix Client Admin — lightweight progressive enhancement (no dependencies).
(function () {
    'use strict';

    function $(sel, root) { return (root || document).querySelector(sel); }
    function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

    // ------------------------------------------------------------ toast
    var toastEl = null;
    var toastTimer = null;
    function toast(msg) {
        if (!toastEl) {
            toastEl = document.createElement('div');
            toastEl.className = 'toast';
            toastEl.setAttribute('role', 'status');
            document.body.appendChild(toastEl);
        }
        toastEl.textContent = msg;
        toastEl.classList.add('show');
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toastEl.classList.remove('show'); }, 1700);
    }

    // ------------------------------------------------------------ theme (light default / dark toggle)
    function applyThemeButton() {
        var btn = $('#themeToggle');
        if (!btn) return;
        var dark = document.documentElement.getAttribute('data-theme') === 'dark';
        btn.setAttribute('aria-pressed', dark ? 'true' : 'false');
        btn.title = dark ? 'Switch to light theme' : 'Switch to dark theme';
    }
    var themeBtn = $('#themeToggle');
    if (themeBtn) {
        themeBtn.addEventListener('click', function () {
            var root = document.documentElement;
            var dark = root.getAttribute('data-theme') === 'dark';
            if (dark) root.removeAttribute('data-theme');
            else root.setAttribute('data-theme', 'dark');
            try { localStorage.setItem('loopix_theme', dark ? 'light' : 'dark'); } catch (e) {}
            applyThemeButton();
        });
        applyThemeButton();
    }

    // ------------------------------------------------------------ mobile sidebar
    var sidebar = $('#sidebar');
    var overlay = $('#sidebarOverlay');
    var menuBtn = $('#menuBtn');
    function closeSidebar() {
        if (!sidebar) return;
        sidebar.classList.remove('open');
        if (overlay) overlay.classList.remove('show');
        if (menuBtn) menuBtn.setAttribute('aria-expanded', 'false');
    }
    if (sidebar && overlay && menuBtn) {
        menuBtn.addEventListener('click', function () {
            var open = !sidebar.classList.contains('open');
            sidebar.classList.toggle('open', open);
            overlay.classList.toggle('show', open);
            menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        overlay.addEventListener('click', closeSidebar);
        $$('.nav-link', sidebar).forEach(function (a) { a.addEventListener('click', closeSidebar); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeSidebar(); });
        window.addEventListener('resize', function () { if (window.innerWidth > 1024) closeSidebar(); });
    }

    // ------------------------------------------------------------ flash messages
    $$('.flash').forEach(function (fl) {
        var close = $('[data-dismiss]', fl);
        if (close) close.addEventListener('click', function () {
            fl.classList.add('hide');
            setTimeout(function () { if (fl.parentNode) fl.parentNode.removeChild(fl); }, 260);
        });
        setTimeout(function () {
            fl.classList.add('hide');
            setTimeout(function () { if (fl.parentNode) fl.parentNode.removeChild(fl); }, 260);
        }, 9000);
    });

    // ------------------------------------------------------------ copy to clipboard
    function fallbackCopy(text) {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        var ok = false;
        try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
        document.body.removeChild(ta);
        return ok;
    }
    document.addEventListener('click', function (e) {
        var btn = e.target && e.target.closest ? e.target.closest('[data-copy]') : null;
        if (!btn) return;
        e.preventDefault();
        var text = btn.getAttribute('data-copy') || '';
        function done(ok) {
            toast(ok ? (text.indexOf('\n') >= 0 ? 'Copied all keys' : 'Copied to clipboard') : 'Copy failed — select and copy manually');
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function () { done(true); }, function () { done(fallbackCopy(text)); });
        } else {
            done(fallbackCopy(text));
        }
    });

    // ------------------------------------------------------------ confirm forms
    $$('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var msg = form.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(msg)) e.preventDefault();
        });
    });

    // ------------------------------------------------------------ key duration -> custom days
    var durSel = $('select[name="duration"]');
    if (durSel) {
        var form = durSel.closest('form') || document;
        var customWrap = $('.custom-days', form);
        var customInput = $('#genCustom', form);
        function syncDur() {
            if (!customWrap) return;
            var isCustom = durSel.value === 'custom';
            customWrap.hidden = !isCustom;
            if (customInput) {
                if (isCustom) customInput.setAttribute('required', 'required');
                else customInput.removeAttribute('required');
            }
        }
        durSel.addEventListener('change', syncDur);
        syncDur();
    }

    // ------------------------------------------------------------ social links editor
    var socialForm = $('#socialForm');
    var socialRows = $('#socialRows');
    var socialTpl = $('#socialRowTpl');
    var addSocialBtn = $('#addSocial');
    if (socialForm && socialRows && socialTpl) {
        var MAX_SOCIALS = parseInt(socialRows.getAttribute('data-max') || '12', 10);
        var previewEl = $('#socialPreview');
        var emptyEl = $('#socialEmpty');

        function rows() { return $$('.srow', socialRows); }

        function syncPreview() {
            var labels = [];
            rows().forEach(function (row) {
                var en = $('.js-en', row);
                if (en && en.checked) {
                    var lbl = $('input[name="s_label[]"]', row);
                    var text = lbl && lbl.value.trim() ? lbl.value.trim() : 'Untitled';
                    if (labels.indexOf(text) === -1) labels.push(text);
                }
            });
            if (previewEl) previewEl.textContent = labels.length ? labels.slice(0, 3).join(' · ') : 'none';
            if (emptyEl) emptyEl.hidden = rows().length > 0;
        }

        function bindRow(row) {
            var en = $('.js-en', row);
            var hidden = $('.sctrl input[type="hidden"]', row);
            if (en && hidden) {
                hidden.value = en.checked ? '1' : '0';
                en.addEventListener('change', function () {
                    hidden.value = en.checked ? '1' : '0';
                    syncPreview();
                });
            }
            var labelInput = $('input[name="s_label[]"]', row);
            if (labelInput) labelInput.addEventListener('input', syncPreview);
        }

        rows().forEach(bindRow);

        if (addSocialBtn) {
            addSocialBtn.addEventListener('click', function () {
                if (rows().length >= MAX_SOCIALS) {
                    toast('Maximum ' + MAX_SOCIALS + ' social links');
                    return;
                }
                var frag = socialTpl.content.cloneNode(true);
                var row = frag.querySelector('.srow');
                socialRows.appendChild(frag);
                bindRow(row);
                syncPreview();
                var first = $('input[name="s_label[]"]', row);
                if (first) first.focus();
            });
        }

        socialRows.addEventListener('click', function (e) {
            var btn = e.target && e.target.closest ? e.target.closest('button') : null;
            if (!btn) return;
            var row = btn.closest('.srow');
            if (!row) return;
            if (btn.hasAttribute('data-remove')) {
                socialRows.removeChild(row);
                syncPreview();
                return;
            }
            var dir = parseInt(btn.getAttribute('data-move') || '0', 10);
            if (dir < 0 && row.previousElementSibling) {
                socialRows.insertBefore(row, row.previousElementSibling);
            } else if (dir > 0 && row.nextElementSibling) {
                socialRows.insertBefore(row.nextElementSibling, row);
            }
            syncPreview();
        });

        socialForm.addEventListener('submit', function () {
            // Keep hidden enabled flags in sync even if change events were missed.
            rows().forEach(function (row) {
                var en = $('.js-en', row);
                var hidden = $('.sctrl input[type="hidden"]', row);
                if (en && hidden) hidden.value = en.checked ? '1' : '0';
            });
        });

        syncPreview();
    }

    // ------------------------------------------------------------ dialogs (release manager etc.)
    document.addEventListener('click', function (e) {
        var t = e.target;
        if (!t || !t.closest) return;
        var opener = t.closest('[data-open-dialog]');
        if (opener) {
            var dlg = document.getElementById(opener.getAttribute('data-open-dialog') || '');
            if (dlg) {
                if (dlg.open) return;
                if (typeof dlg.showModal === 'function') dlg.showModal();
                else dlg.setAttribute('open', '');
            }
            return;
        }
        var closer = t.closest('[data-close-dialog]');
        if (closer) {
            var d = closer.closest('dialog');
            if (d) {
                if (typeof d.close === 'function') d.close();
                else d.removeAttribute('open');
            }
        }
    });
    $$('dialog.modal').forEach(function (d) {
        d.addEventListener('click', function (e) {
            if (e.target === d && typeof d.close === 'function') d.close();
        });
    });

    // ------------------------------------------------------------ form double-submit guard
    $$('form').forEach(function (form) {
        if (form.method && form.method.toLowerCase() === 'post' && form.id !== 'socialForm') {
            form.addEventListener('submit', function (e) {
                if (e.defaultPrevented) return;
                var btns = $$('button[type="submit"]', form);
                setTimeout(function () {
                    btns.forEach(function (b) { b.disabled = true; });
                }, 0);
            });
        }
    });
})();
