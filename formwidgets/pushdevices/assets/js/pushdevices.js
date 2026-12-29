// Emptied keys are made anew while saving: reload, so the form shows them
$(document).on('ajaxSuccess', 'form', function (event, context) {
    if (!context || context.handler !== 'onSave') { return; }

    var empty = $(this).find('[name="Settings[webpush_public_key]"], [name="Settings[webpush_private_key]"]')
        .filter(function () { return !this.value; });

    if (empty.length) { window.location.reload(); }
});

$(document).on('click', '[data-mm-copy]', function () {
    var button = this;
    var input = button.parentNode.querySelector('input');

    navigator.clipboard.writeText(input.value).then(function () {
        button.textContent = button.getAttribute('data-mm-copy');
    }, function () {
        input.select();
    });
});
