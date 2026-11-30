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
});
