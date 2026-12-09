{{-- Shared confirmation dialog. Put data-confirm="message" on any button (inside a form) or link:
     data-confirm-title, data-confirm-yes (button text) and data-confirm-type (danger|warning|success|info) are optional. --}}
<div class="modal fade" id="actionConfirm" tabindex="-1" role="dialog" aria-labelledby="acTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="acTitle">Please confirm</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body"><p id="acMessage" class="mb-0"></p></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="acYes">Yes, continue</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(function () {
        var pending = null;
        var $modal = $('#actionConfirm');
        var $yes = $('#acYes');

        // Capture phase so the click never reaches the form or link before the person has confirmed.
        document.addEventListener('click', function (e) {
            var el = e.target.closest('[data-confirm]');
            if (!el) { return; }
            e.preventDefault();
            e.stopPropagation();

            pending = el;
            $('#acTitle').text(el.getAttribute('data-confirm-title') || 'Please confirm');
            $('#acMessage').text(el.getAttribute('data-confirm'));
            $yes.text(el.getAttribute('data-confirm-yes') || 'Yes, continue')
                .removeClass('btn-primary btn-danger btn-warning btn-success btn-info')
                .addClass('btn-' + (el.getAttribute('data-confirm-type') || 'primary'))
                .prop('disabled', false);
            $modal.modal('show');
        }, true);

        $yes.on('click', function () {
            if (!pending) { return; }
            var el = pending;
            pending = null;
            $yes.prop('disabled', true);        // no double submits
            $modal.modal('hide');

            if (el.tagName === 'A') {
                window.location.href = el.href;
            } else if (el.form) {
                el.form.submit();               // submit() skips the click handler above
            }
        });

        $modal.on('hidden.bs.modal', function () { pending = null; });
    });
</script>
