// Opens the preferred method's tab, which is the one after General. An address
// that already names a tab (a link, or a reload) keeps that tab.
$(function () {
    if (location.hash) { return; }

    // After Winter has set up the tabs
    setTimeout(function () {
        $('a[href="#primarytab-general"]').closest('ul').children('li').eq(1).children('a').trigger('click');
    }, 0);
});
