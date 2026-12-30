/**
 * 論文のページの中に PDF を表示する。
 *
 * 方法は 3 つ。使えそうな順に並べ、最初のものを出す。
 *   - ブラウザの PDF 表示: ブラウザが対応していないときと、ダウンロード専用の設定（Content-Disposition: attachment）と
 *     分かったときは使わない。うまく出るか分からないとき（別のサイトの PDF など）は、最後に回す
 *   - PDF.js のビューアー
 *   - Google のビューアー
 * 下の 2 つは外のサービスが PDF を読むので、公開中の論文だけで使う。
 * 枠の中で PDF が出たかどうかは、このページからは分からない。そのため、案内の文とボタンはいつも枠の上に出しておき、
 * 「別の方法で表示」で、次の方法に切り替えられるようにする。
 */
(function () {
    'use strict';

    var PDFJS_ORIGIN = 'https://mozilla.github.io';

    function findViewers(url, external) {
        var pdfjs = PDFJS_ORIGIN + '/pdf.js/legacy/web/viewer.html?file=' + encodeURIComponent(url);
        var google = 'https://docs.google.com/gview?embedded=true&url=' + encodeURIComponent(url);
        var direct = navigator.pdfViewerEnabled === false ? [] : [url];
        var others = external ? [google, pdfjs] : [];

        // 別のサイトの PDF は、ダウンロード専用かどうかを、ここからは調べられない
        if (new URL(url, location.href).origin !== location.origin) {
            return Promise.resolve(others.concat(direct));
        }
        return fetch(url, { method: 'HEAD', credentials: 'same-origin' }).then(function (response) {
            if (response.status === 404 || response.status === 410) {
                return [];
            }
            // PDF.js は、読み込みを許す設定（CORS）があるときだけ PDF を開ける
            var allowed = response.headers.get('Access-Control-Allow-Origin');
            if (external && (allowed === '*' || allowed === PDFJS_ORIGIN)) {
                others = [pdfjs, google];
            }
            if (/attachment/i.test(response.headers.get('Content-Disposition') || '')) {
                return others;
            }
            return response.ok ? direct.concat(others) : others.concat(direct);
        }, function () {
            return others.concat(direct);
        });
    }

    function setup(box) {
        var iframe = box.querySelector('iframe');
        var loading = box.querySelector('.plpm-pdf-loading');
        var error = box.querySelector('.plpm-pdf-error');
        var reloadButton = box.querySelector('.plpm-reload-btn');
        var switchButton = box.querySelector('.plpm-switch-btn');
        var viewers = [];
        var index = 0;

        function show(element) {
            [iframe, loading, error].forEach(function (item) {
                item.hidden = item !== element;
            });
        }

        function open() {
            // 同じ URL でも読み込み直すように、枠を作り直す
            var fresh = iframe.cloneNode(false);
            fresh.src = viewers[index];
            iframe.replaceWith(fresh);
            iframe = fresh;
            show(iframe);
        }

        reloadButton.addEventListener('click', open);
        switchButton.addEventListener('click', function () {
            index = (index + 1) % viewers.length;
            open();
        });

        show(loading);
        findViewers(new URL(box.dataset.pdfUrl, location.href).href, box.dataset.external === '1').then(function (found) {
            viewers = found;
            reloadButton.hidden = !viewers.length;
            switchButton.hidden = viewers.length < 2;
            if (viewers.length) {
                open();
            } else {
                show(error);
            }
        });
    }

    document.querySelectorAll('.plpm-pdf-viewer-container').forEach(setup);
}());
