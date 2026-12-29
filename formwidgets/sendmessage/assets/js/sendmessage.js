// Shows only the fields of the chosen method
(function () {
    function update(form) {
        var method = form.querySelector('[name="send_channel"]').value;

        form.querySelectorAll('[data-send-for]').forEach(function (field) {
            field.style.display = field.getAttribute('data-send-for').split(' ').indexOf(method) < 0 ? 'none' : '';
        });

        // Single devices do not matter when all are chosen
        var all = form.querySelector('[name="send_all"]');
        var list = form.querySelector('[data-send-devices]');
        if (all && list) { list.style.display = all.checked ? 'none' : ''; }
    }

    $(document).on('change', '[name="send_channel"], [name="send_all"]', function () {
        update(this.closest('[data-send-message]'));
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
