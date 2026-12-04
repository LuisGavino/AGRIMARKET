{{--
    Confirmation dialog used instead of window.confirm(). Any form with data-confirm="…" opens it
    before submitting. Optional: data-confirm-title, data-confirm-button (button label).
    Without JavaScript the form simply submits; the server still checks authorization.
--}}
<div class="modal" id="confirm-modal" role="dialog" aria-modal="true" aria-labelledby="confirm-modal-title" aria-describedby="confirm-modal-text" hidden>
    <div class="modal__box">
        <div class="modal__icon"><x-icon name="trash" :size="22" /></div>
        <h2 class="modal__title" id="confirm-modal-title">Are you sure?</h2>
        <p class="modal__text" id="confirm-modal-text"></p>
        <div class="modal__actions">
            <button type="button" class="btn btn--secondary" data-confirm-cancel>Cancel</button>
            <button type="button" class="btn btn--danger" data-confirm-ok>Delete</button>
        </div>
    </div>
</div>
