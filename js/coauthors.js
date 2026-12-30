jQuery(function ($) {
    var $list = $('#plpm-coauthors');
    var template = $('#tmpl-plpm-coauthor').html();
    var next = parseInt($list.data('next'), 10) || 0;

    // 「何人目か」の番号と、上へ・下へのボタンを、いまの並びに合わせる
    function refresh() {
        var $blocks = $list.children('.plpm-coauthor');
        $blocks.each(function (i) {
            $(this).find('.plpm-coauthor-title').text(plpm_coauthor_vars.title.replace('%s', i + 2));
            $(this).find('.plpm-coauthor-up').prop('disabled', i === 0);
            $(this).find('.plpm-coauthor-down').prop('disabled', i === $blocks.length - 1);
        });
    }

    $('#plpm-add-coauthor').on('click', function () {
        var $block = $(template.replace(/__i__/g, 'n' + next).replace(/__n__/g, ''));
        next++;
        $list.append($block);
        refresh();
        $block.find('input[type="text"]').first().trigger('focus');
    });

    $list.on('click', '.plpm-coauthor-remove', function () {
        var $block = $(this).closest('.plpm-coauthor');
        var filled = $block.find('input[type="text"]').filter(function () {
            return $.trim(this.value) !== '';
        }).length > 0;
        if (filled && !window.confirm(plpm_coauthor_vars.confirmRemove)) {
            return;
        }
        $block.remove();
        refresh();
        $('#plpm-add-coauthor').trigger('focus');
    });

    $list.on('click', '.plpm-coauthor-up, .plpm-coauthor-down', function () {
        var $block = $(this).closest('.plpm-coauthor');
        var up = $(this).hasClass('plpm-coauthor-up');
        var $other = up ? $block.prev('.plpm-coauthor') : $block.next('.plpm-coauthor');
        if (!$other.length) {
            return;
        }
        if (up) {
            $block.insertBefore($other);
        } else {
            $block.insertAfter($other);
        }
        refresh();
        // 動かした先でも続けて押せるように、押せるほうのボタンに戻す
        var $button = $block.find(up ? '.plpm-coauthor-up' : '.plpm-coauthor-down');
        if ($button.prop('disabled')) {
            $button = $block.find(up ? '.plpm-coauthor-down' : '.plpm-coauthor-up');
        }
        $button.trigger('focus');
    });

    // 保存のときは、著者の欄を 1 つの項目にまとめて送る（著者が多くても、サーバーで受け取れる項目の数を超えない）
    $('#post').on('submit', function () {
        var rows = [];
        $list.children('.plpm-coauthor').each(function () {
            var row = {};
            $(this).find('input').each(function () {
                var field = $(this).data('field');
                if (!field) {
                    var match = /\[([a-z_]+)\]$/.exec(this.name || '');
                    if (!match) {
                        return;
                    }
                    field = match[1];
                    $(this).data('field', field);
                }
                row[field] = this.value;
                this.removeAttribute('name');
            });
            rows.push(row);
        });
        $('#plpm-coauthors-json').val(JSON.stringify(rows));
    });

    refresh();
});
