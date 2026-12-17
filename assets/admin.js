/* WPack Registre des actes – choix du PDF dans la médiathèque. */
(function ($) {
    'use strict';
    var frame;
    $(function () {
        var $id = $('#wpack_actes_pdf_id'), $name = $('#wpack_actes_pdf_name'), $remove = $('#wpack_actes_pdf_remove');
        $('#wpack_actes_pdf_choose').on('click', function (e) {
            e.preventDefault();
            if (!frame) {
                frame = wp.media({
                    title: wpackActes.frameTitle,
                    button: { text: wpackActes.frameButton },
                    library: { type: 'application/pdf' },
                    multiple: false
                });
                frame.on('select', function () {
                    var file = frame.state().get('selection').first().toJSON();
                    if (file.mime !== 'application/pdf') {
                        window.alert(wpackActes.notPdf);
                        return;
                    }
                    $id.val(file.id);
                    $name.text(file.filename || file.title);
                    $remove.prop('hidden', false);
                });
            }
            frame.open();
        });
        $remove.on('click', function (e) {
            e.preventDefault();
            $id.val('');
            $name.text('—');
            $remove.prop('hidden', true);
        });
    });
}(jQuery));
