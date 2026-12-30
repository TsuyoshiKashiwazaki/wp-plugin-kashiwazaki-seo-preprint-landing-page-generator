jQuery(function ($) {
    var $url = $('#plpm_pdf_url');
    var $id = $('#plpm_pdf_attachment_id');
    var $select = $('.plpm_upload_pdf_button');
    var $clear = $('<button type="button" class="button plpm_clear_pdf_button"></button>').text(plpm_media_vars.clearButton).insertAfter($select).before(' ');
    var frame;

    function refresh() {
        $clear.toggle($url.val() !== '');
    }

    $select.on('click', function () {
        if (!frame) {
            frame = wp.media({
                title: plpm_media_vars.modalTitle,
                button: { text: plpm_media_vars.modalButton },
                multiple: false,
                library: { type: 'application/pdf' }
            });
            frame.on('select', function () {
                var attachment = frame.state().get('selection').first().toJSON();
                $url.val(attachment.url);
                $id.val(attachment.id);
                refresh();
            });
            frame.on('open', function () {
                if ($id.val()) {
                    var attachment = wp.media.attachment($id.val());
                    attachment.fetch();
                    frame.state().get('selection').reset([attachment]);
                }
            });
        }
        frame.open();
    });

    // URL を手で書き換えたら、メディアの PDF との結び付きを外す
    $url.on('input', function () {
        $id.val('');
        refresh();
    });

    $clear.on('click', function () {
        $url.val('').trigger('input').trigger('focus');
    });

    refresh();
});
