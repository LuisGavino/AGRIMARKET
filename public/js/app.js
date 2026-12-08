// Small front-end behaviours: search overlay and filters, password toggle, upload previews.
document.addEventListener('DOMContentLoaded', function () {
    // Search overlay
    var overlay = document.getElementById('search-overlay');
    document.querySelectorAll('[data-search-open]').forEach(function (el) {
        el.addEventListener('click', function () { overlay && overlay.classList.add('is-open'); });
    });
    document.querySelectorAll('[data-search-close]').forEach(function (el) {
        el.addEventListener('click', function (e) { e.preventDefault(); overlay && overlay.classList.remove('is-open'); });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && overlay) overlay.classList.remove('is-open');
    });

    // Show / hide password
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = btn.parentElement.querySelector('input');
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
        });
    });

    // Search filter pills: a selected pill is sent as service_type[]
    document.querySelectorAll('[data-pill]').forEach(function (pill) {
        pill.addEventListener('click', function () {
            var on = pill.classList.toggle('is-selected');
            if (on) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'service_type[]';
                input.value = pill.dataset.pill;
                pill.after(input);
            } else if (pill.nextElementSibling && pill.nextElementSibling.type === 'hidden') {
                pill.nextElementSibling.remove();
            }
        });
    });

    // Search location list and "Reset all"
    var place = document.querySelector('[data-location-input]');
    var placeLabel = document.querySelector('[data-location-label]');
    document.querySelectorAll('[data-location]').forEach(function (option) {
        function choose() {
            place.value = option.dataset.location;
            placeLabel.textContent = option.dataset.location;
        }
        option.addEventListener('click', choose);
        option.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); choose(); }
        });
    });
    document.querySelectorAll('[data-search-reset]').forEach(function (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            link.closest('form').reset();
            if (place) { place.value = ''; placeLabel.textContent = 'Any area'; }
            document.querySelectorAll('[data-pill].is-selected').forEach(function (pill) { pill.click(); });
        });
    });

    // Preview a chosen photo inside its upload box
    document.querySelectorAll('[data-preview]').forEach(function (input) {
        input.addEventListener('change', function () {
            var file = input.files[0];
            var box = input.closest('label');
            box.style.backgroundImage = file ? 'url("' + URL.createObjectURL(file) + '")' : '';
            box.style.backgroundSize = 'cover';
            box.style.backgroundPosition = 'center';
        });
    });

    // Profile picture: the button opens the file picker, choosing a file uploads it
    document.querySelectorAll('[data-pick-file]').forEach(function (btn) {
        var input = document.getElementById(btn.dataset.pickFile);
        btn.addEventListener('click', function (e) { e.preventDefault(); input.click(); });
        input.addEventListener('change', function () { if (input.files.length) input.form.submit(); });
    });

    // Payment method highlight on checkout
    document.querySelectorAll('.pay-option input').forEach(function (radio) {
        radio.addEventListener('change', function () {
            document.querySelectorAll('.pay-option').forEach(function (label) {
                label.classList.toggle('is-selected', label.contains(radio));
            });
        });
    });

    // Confirmation modal: forms with data-confirm="message" ask before they submit
    var modal = document.getElementById('confirm-modal');
    var pendingForm = null;
    var lastFocus = null;
    function closeModal() {
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.hidden = true;
        pendingForm = null;
        if (lastFocus) lastFocus.focus();
    }
    if (modal) {
        var okBtn = modal.querySelector('[data-confirm-ok]');
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form.matches || !form.matches('form[data-confirm]') || form.dataset.confirmed === '1') return;
            e.preventDefault();
            e.stopPropagation(); // don't start loading states until the user confirms
            pendingForm = form;
            lastFocus = document.activeElement;
            modal.querySelector('#confirm-modal-title').textContent = form.dataset.confirmTitle || 'Are you sure?';
            // A <select> option can carry its own message (e.g. admin transaction status changes)
            var option = form.querySelector('select option:checked[data-confirm]');
            modal.querySelector('#confirm-modal-text').textContent = option ? option.dataset.confirm : form.dataset.confirm;
            okBtn.textContent = form.dataset.confirmButton || 'Delete';
            modal.hidden = false;
            modal.classList.add('is-open');
            okBtn.focus();
        }, true);
        okBtn.addEventListener('click', function () {
            if (!pendingForm) return;
            var form = pendingForm;
            form.dataset.confirmed = '1';
            okBtn.disabled = true;
            if (form.requestSubmit) { form.requestSubmit(); } else { form.submit(); }
        });
        modal.querySelector('[data-confirm-cancel]').addEventListener('click', closeModal);
        modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && modal.classList.contains('is-open')) closeModal(); });
    }

    // Loading state: forms with data-loading disable their submit button and show "Processing…".
    // The server also refuses duplicate checkouts (see CheckoutController), so this is only a convenience.
    document.querySelectorAll('form[data-loading]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.submitting === '1') { e.preventDefault(); return; }
            if (form.checkValidity && !form.checkValidity()) return;
            form.dataset.submitting = '1';
            var btn = form.querySelector('[type=submit]') || document.querySelector('[type=submit][form="' + form.id + '"]');
            if (btn) {
                btn.dataset.originalHtml = btn.innerHTML;
                btn.disabled = true;
                btn.setAttribute('aria-busy', 'true');
                btn.innerHTML = '<span class="btn__spinner" aria-hidden="true"></span> ' + (form.dataset.loading || 'Processing...');
            }
        });
    });
    // Restore buttons when the page comes back from the browser cache (Back button)
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('form[data-loading]').forEach(function (form) {
            form.dataset.submitting = '';
            var btn = form.querySelector('[aria-busy=true]');
            if (btn && btn.dataset.originalHtml) {
                btn.innerHTML = btn.dataset.originalHtml;
                btn.disabled = false;
                btn.removeAttribute('aria-busy');
            }
        });
    });

    // Quantity stepper (product page): keeps the value between 1 and the available stock
    document.querySelectorAll('[data-qty]').forEach(function (box) {
        var input = box.querySelector('input');
        var min = parseInt(input.min, 10) || 1;
        var max = parseInt(input.max, 10) || min;
        function set(v) {
            v = isNaN(v) ? min : Math.max(min, Math.min(max, v));
            input.value = v;
            box.querySelector('[data-qty-dec]').disabled = v <= min;
            box.querySelector('[data-qty-inc]').disabled = v >= max;
        }
        box.querySelector('[data-qty-dec]').addEventListener('click', function () { set(parseInt(input.value, 10) - 1); });
        box.querySelector('[data-qty-inc]').addEventListener('click', function () { set(parseInt(input.value, 10) + 1); });
        input.addEventListener('change', function () { set(parseInt(input.value, 10)); });
        set(parseInt(input.value, 10));
    });

    // Share a listing: native share sheet where available, otherwise copy the link
    document.querySelectorAll('[data-share]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var url = btn.dataset.share;
            var label = btn.querySelector('[data-share-label]') || btn;
            function done(text) {
                var original = label.textContent;
                label.textContent = text;
                setTimeout(function () { label.textContent = original; }, 2000);
            }
            if (navigator.share) {
                navigator.share({ title: btn.dataset.shareTitle || document.title, url: url }).catch(function () {});
            } else if (navigator.clipboard) {
                navigator.clipboard.writeText(url).then(function () { done('Link copied'); }, function () { window.prompt('Copy this link:', url); });
            } else {
                window.prompt('Copy this link:', url);
            }
        });
    });

    // "Change Address" on checkout: jump to the address field
    document.querySelectorAll('[data-focus-field]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var field = document.getElementById(btn.dataset.focusField);
            if (field) { field.focus(); field.select(); }
        });
    });

    // Show / hide password fields
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var f = btn.previousElementSibling;
            f.type = f.type === 'password' ? 'text' : 'password';
        });
    });

    // Print buttons (receipts)
    document.querySelectorAll('[data-print]').forEach(function (btn) {
        btn.addEventListener('click', function () { window.print(); });
    });

    // Features that are not available yet: never silently do nothing
    document.querySelectorAll('[data-unavailable]').forEach(function (el) {
        el.addEventListener('click', function (e) { e.preventDefault(); });
    });

    // "Edit" unlocks a read-only block of fields
    document.querySelectorAll('[data-unlock]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var form = document.getElementById(btn.dataset.unlock);
            form.querySelectorAll('[disabled]').forEach(function (el) { el.disabled = false; el.classList.remove('ro'); });
            form.querySelectorAll('[hidden]').forEach(function (el) { el.hidden = false; });
            var first = form.querySelector('input:not([type=hidden])');
            if (first) first.focus();
        });
    });

    // Messages: start at the newest, send with Enter, and check for replies every few seconds
    var chat = document.querySelector('[data-chat]');
    if (chat) {
        var toBottom = function () { chat.scrollTop = chat.scrollHeight; };
        toBottom();

        var box = document.querySelector('[data-chat-input]');
        if (box) {
            box.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
                    e.preventDefault();
                    if (box.value.trim()) box.form.requestSubmit();
                }
            });
        }

        var addBubble = function (m) {
            var bubble = document.createElement('div');
            bubble.className = 'bubble';
            var text = document.createElement('p');
            text.textContent = m.body; // never innerHTML: this is another user's text
            var time = document.createElement('time');
            time.textContent = m.time;
            bubble.append(text, time);
            chat.append(bubble);
        };

        var poll = function () {
            var next = function () { setTimeout(poll, 5000); };
            if (document.hidden) { next(); return; }
            fetch(chat.dataset.chat + '?after=' + chat.dataset.lastId, { headers: { Accept: 'application/json' } })
                .then(function (r) { return r.ok ? r.json() : { messages: [] }; })
                .then(function (data) {
                    if (!data.messages.length) return;
                    var atBottom = chat.scrollHeight - chat.scrollTop - chat.clientHeight < 80;
                    var empty = chat.querySelector('[data-chat-empty]');
                    if (empty) empty.remove();
                    data.messages.forEach(function (m) { addBubble(m); chat.dataset.lastId = m.id; });
                    if (atBottom) toBottom();
                })
                .catch(function () {})
                .then(next);
        };
        setTimeout(poll, 5000);
    }
});
