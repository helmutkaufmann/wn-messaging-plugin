// Shows only the recipient fields of the chosen methods; devices are always listed
(function () {
    function update(form) {
        var methods = Array.from(form.querySelectorAll('[name="send_channels[]"]:checked'), function (box) { return box.value; });

        form.querySelectorAll('[data-send-for]').forEach(function (field) {
            field.style.display = methods.indexOf(field.getAttribute('data-send-for')) < 0 ? 'none' : '';
        });

        // Single devices do not matter when all are chosen
        var all = form.querySelector('[name="send_all"]');
        var list = form.querySelector('[data-send-devices]');
        if (all && list) { list.style.display = all.checked ? 'none' : ''; }
    }

    $(document).on('change', '[name="send_channels[]"], [name="send_all"], [name="send_devices[]"]', function () {
        var form = this.closest('[data-send-message]');
        var push = form.querySelector('[name="send_channels[]"][value="webpush"]');

        if (this.name !== 'send_channels[]') {
            // Ticking a device means: by Web Push
            if (this.checked) { push.checked = true; }
        } else if (this === push && !push.checked) {
            form.querySelectorAll('[name="send_all"], [name="send_devices[]"]').forEach(function (box) { box.checked = false; });
        }

        update(form);
    });

    // Reload the devices whenever the tab is opened
    $(document).on('shown.bs.tab', function () {
        document.querySelectorAll('[data-send-message]').forEach(function (form) {
            if (!form.offsetParent) { return; }

            $(form).request(form.getAttribute('data-send-refresh')).done(function () { update(form); });
        });
    });

    $(document).render(function () {
        document.querySelectorAll('[data-send-message]').forEach(update);
    });
})();
