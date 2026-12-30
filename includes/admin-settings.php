<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * 管理画面にプラグイン設定ページを追加
 */
function plpm_add_admin_menu() {
    add_submenu_page(
        'edit.php?post_type=preprint_page',
        __( '基本設定', PLPM_TEXT_DOMAIN ),
        __( '基本設定', PLPM_TEXT_DOMAIN ),
        'manage_options',
        'plpm-basic-settings',
        'plpm_basic_settings_page'
    );
}
add_action( 'admin_menu', 'plpm_add_admin_menu' );

/**
 * 設定を保存する。形の合わない RePEc のシリーズだけは保存せず、false を返す
 */
function plpm_save_basic_settings() {
    check_admin_referer( 'plpm_settings_action', 'plpm_settings_nonce' );

    if ( isset( $_POST['list_page_title'] ) && is_string( $_POST['list_page_title'] ) ) {
        update_option( 'plpm_list_page_title', plpm_sanitize_plain( wp_unslash( $_POST['list_page_title'] ) ) );
    }
    update_option( 'plpm_show_author_info', isset( $_POST['show_author_info'] ) ? 1 : 0 );
    update_option( 'plpm_enable_sitemap', isset( $_POST['enable_sitemap'] ) ? 1 : 0 );

    $formats = isset( $_POST['citation_formats'] ) ? (array) wp_unslash( $_POST['citation_formats'] ) : array();
    update_option( 'plpm_citation_formats', array_values( array_intersect( array_keys( plpm_get_citation_format_labels() ), $formats ) ) );

    $theme = isset( $_POST['design_theme'] ) && is_string( $_POST['design_theme'] ) ? sanitize_key( $_POST['design_theme'] ) : '';
    if ( array_key_exists( $theme, plpm_get_design_themes() ) ) {
        update_option( 'plpm_design_theme', $theme );
    }

    if ( isset( $_POST['repec_series'] ) && is_string( $_POST['repec_series'] ) ) {
        // 機関のコード（英字 3 文字）と、シリーズ（英数字 6 文字）。頭の「RePEc:」はあってもよい
        $series = strtolower( trim( wp_unslash( $_POST['repec_series'] ) ) );
        if ( $series !== '' && ! preg_match( '/^(?:repec:)?([a-z]{3}:[a-z0-9]{6})$/D', $series, $m ) ) {
            return false;
        }
        update_option( 'plpm_repec_series', $series === '' ? '' : $m[1] );
    }
    return true;
}

/**
 * 基本設定ページの表示
 */
function plpm_basic_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $saved    = isset( $_POST['plpm_settings_nonce'] );
    $repec_ok = ! $saved || plpm_save_basic_settings();

    $formats       = plpm_get_enabled_citation_formats();
    $themes        = plpm_get_design_themes();
    $current_theme = plpm_get_option( 'design_theme', 'default' );
    if ( ! isset( $themes[ $current_theme ] ) ) {
        $current_theme = 'default';
    }
    $tabs = array(
        'general'  => __( '一般', PLPM_TEXT_DOMAIN ),
        'citation' => __( '引用の形式', PLPM_TEXT_DOMAIN ),
        'design'   => __( 'デザイン', PLPM_TEXT_DOMAIN ),
        'status'   => __( '公開ページの確認', PLPM_TEXT_DOMAIN ),
    );
    ?>
    <style>
        .plpm-panel { max-width: 900px; margin: 16px 0; padding: 4px 20px 16px; background: #fff; border: 1px solid #c3c4c7; }
        .plpm-panel .form-table th { width: 200px; }
        .plpm-panel fieldset > label { display: block; margin: 0 0 8px; }
        .plpm-themes { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 12px; }
        .plpm-panel .plpm-themes > label { margin: 0; padding: 12px; border: 1px solid #c3c4c7; }
        .plpm-panel .plpm-themes > label:has(input:checked) { border-color: #2271b1; box-shadow: 0 0 0 1px #2271b1; }
        .plpm-swatches { display: flex; gap: 4px; margin-top: 10px; }
        .plpm-swatches span { width: 24px; height: 24px; border: 1px solid #8c8f94; }
        .plpm-panel td code { overflow-wrap: anywhere; }
    </style>
    <div class="wrap">
        <h1><?php esc_html_e( 'Kashiwazaki SEO Preprint Landing Page Generator の基本設定', PLPM_TEXT_DOMAIN ); ?></h1>
        <?php if ( $saved ) : ?>
            <div class="notice notice-success is-dismissible"><p><?php esc_html_e( '設定を保存しました。', PLPM_TEXT_DOMAIN ); ?></p></div>
        <?php endif; ?>
        <?php if ( ! $repec_ok ) : ?>
            <div class="notice notice-error"><p><?php esc_html_e( '「RePEc のシリーズ」だけは保存していません。「機関のコード（英字 3 文字）:シリーズ（英数字 6 文字）」の形で入れてください（例: aaa:wpaper）。', PLPM_TEXT_DOMAIN ); ?></p></div>
        <?php endif; ?>

        <nav class="nav-tab-wrapper" id="plpm-tabs" hidden>
            <?php foreach ( $tabs as $key => $label ) : ?>
                <a href="#plpm-<?php echo esc_attr( $key ); ?>" class="nav-tab"><?php echo esc_html( $label ); ?></a>
            <?php endforeach; ?>
        </nav>

        <form method="post" action="">
            <?php wp_nonce_field( 'plpm_settings_action', 'plpm_settings_nonce' ); ?>

            <div class="plpm-panel" id="plpm-general">
                <h2><?php echo esc_html( $tabs['general'] ); ?></h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="list_page_title"><?php esc_html_e( '一覧ページの題名', PLPM_TEXT_DOMAIN ); ?></label></th>
                        <td>
                            <input type="text" id="list_page_title" name="list_page_title" value="<?php echo plpm_esc( plpm_get_list_page_title() ); ?>" class="regular-text" aria-describedby="list_page_title_desc">
                            <p class="description" id="list_page_title_desc"><?php esc_html_e( '/paper/ のページの見出しとブラウザの題名に出ます。例: 投稿論文一覧、Publications', PLPM_TEXT_DOMAIN ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e( '著者情報', PLPM_TEXT_DOMAIN ); ?></th>
                        <td>
                            <label><input type="checkbox" name="show_author_info" <?php checked( plpm_get_option( 'show_author_info', 1 ), 1 ); ?>> <?php esc_html_e( '一覧の著者名と、論文のページの著者情報の枠を表示する', PLPM_TEXT_DOMAIN ); ?></label>
                            <p class="description"><?php esc_html_e( '外しても、検索エンジン向けの情報（meta タグ・構造化データ）には著者名と所属が入ります。連絡先は入りません。', PLPM_TEXT_DOMAIN ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'サイトマップ', PLPM_TEXT_DOMAIN ); ?></th>
                        <td>
                            <label><input type="checkbox" name="enable_sitemap" <?php checked( plpm_get_option( 'enable_sitemap', 1 ), 1 ); ?>> <?php esc_html_e( '論文のページをサイトマップに載せる', PLPM_TEXT_DOMAIN ); ?></label>
                            <p class="description"><?php esc_html_e( '専用のサイトマップ（/paper/paper-sitemap.xml）と、WordPress 標準のサイトマップ（/wp-sitemap.xml）に載ります。', PLPM_TEXT_DOMAIN ); ?></p>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="plpm-panel" id="plpm-citation">
                <h2><?php echo esc_html( $tabs['citation'] ); ?></h2>
                <p><?php esc_html_e( '論文のページの「Citation Export」に出す形式を選びます。全部外すと、この欄ごと出なくなります。', PLPM_TEXT_DOMAIN ); ?></p>
                <fieldset>
                    <legend class="screen-reader-text"><?php echo esc_html( $tabs['citation'] ); ?></legend>
                    <?php foreach ( plpm_get_citation_format_labels() as $key => $label ) : ?>
                        <label><input type="checkbox" name="citation_formats[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $formats, true ) ); ?>> <?php echo esc_html( $label ); ?></label>
                    <?php endforeach; ?>
                </fieldset>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="repec_series"><?php esc_html_e( 'RePEc のシリーズ', PLPM_TEXT_DOMAIN ); ?></label></th>
                        <td>
                            <input type="text" id="repec_series" name="repec_series" value="<?php echo esc_attr( plpm_get_option( 'repec_series', '' ) ); ?>" class="regular-text" placeholder="aaa:wpaper" aria-describedby="repec_series_desc">
                            <p class="description" id="repec_series_desc"><?php esc_html_e( 'RePEc に登録している機関だけ入れます。空のときは、上で選んでいても ReDIF は論文のページに出ません。論文の番号（Handle）に投稿 ID を使うので、このサイトの論文だけに使うシリーズにします。', PLPM_TEXT_DOMAIN ); ?></p>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="plpm-panel" id="plpm-design">
                <h2><?php echo esc_html( $tabs['design'] ); ?></h2>
                <p><?php esc_html_e( '一覧と論文のページの色を選びます。', PLPM_TEXT_DOMAIN ); ?></p>
                <fieldset class="plpm-themes">
                    <legend class="screen-reader-text"><?php echo esc_html( $tabs['design'] ); ?></legend>
                    <?php foreach ( $themes as $key => $theme ) : ?>
                        <label>
                            <input type="radio" name="design_theme" value="<?php echo esc_attr( $key ); ?>" <?php checked( $current_theme, $key ); ?>>
                            <strong><?php echo esc_html( $theme['name'] ); ?></strong><br>
                            <?php echo esc_html( $theme['description'] ); ?>
                            <span class="plpm-swatches" aria-hidden="true">
                                <?php foreach ( array_slice( $theme['colors'], 0, 6 ) as $color ) : ?>
                                    <span style="background-color:<?php echo esc_attr( $color ); ?>"></span>
                                <?php endforeach; ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
            </div>

            <?php submit_button( __( '設定を保存', PLPM_TEXT_DOMAIN ) ); ?>
        </form>

        <div class="plpm-panel" id="plpm-status">
            <h2><?php echo esc_html( $tabs['status'] ); ?></h2>
            <?php plpm_render_status_table(); ?>
        </div>
    </div>
    <script>
    (function () {
        var nav = document.getElementById('plpm-tabs');
        var tabs = Array.prototype.slice.call(nav.querySelectorAll('a'));
        var submit = document.querySelector('.wrap form .submit');
        var form = document.querySelector('.wrap form');

        function open(hash) {
            var active = tabs.filter(function (tab) { return tab.hash === hash; })[0] || tabs[0];
            tabs.forEach(function (tab) {
                var on = tab === active;
                tab.classList.toggle('nav-tab-active', on);
                on ? tab.setAttribute('aria-current', 'page') : tab.removeAttribute('aria-current');
                document.querySelector(tab.hash).hidden = !on;
            });
            submit.hidden = active.hash === '#plpm-status';
            // 保存した後も、同じタブを開く
            form.action = location.pathname + location.search + active.hash;
        }

        nav.hidden = false;
        nav.addEventListener('click', function (event) {
            var tab = event.target.closest('a');
            if (tab) {
                event.preventDefault();
                history.replaceState(null, '', tab.hash);
                open(tab.hash);
            }
        });
        window.addEventListener('hashchange', function () { open(location.hash); });
        open(location.hash);
    }());
    </script>
    <?php
}

/**
 * 公開ページの確認
 */
function plpm_render_status_table() {
    $link = function ( $url ) {
        return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $url ) . '</a>';
    };
    $listed    = count( plpm_get_listed_papers() );
    $published = (int) wp_count_posts( 'preprint_page' )->publish;
    $hidden    = max( 0, $published - $listed );
    $list_url  = admin_url( 'edit.php?post_type=preprint_page&post_status=publish' );
    ?>
    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><?php esc_html_e( '一覧ページ', PLPM_TEXT_DOMAIN ); ?></th>
            <td><?php echo $link( home_url( '/paper/' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e( '一覧に載っている論文', PLPM_TEXT_DOMAIN ); ?></th>
            <td>
                <?php
                /* translators: %d: 件数 */
                echo esc_html( sprintf( __( '%d 件', PLPM_TEXT_DOMAIN ), $listed ) );
                if ( $hidden ) {
                    /* translators: %d: 件数 */
                    echo '<p class="description">' . esc_html( sprintf( __( '公開済みのうち %d 件は、必須の項目が足りないか、パスワード付きのため、一覧に載っていません。', PLPM_TEXT_DOMAIN ), $hidden ) ) . ' <a href="' . esc_url( $list_url ) . '">' . esc_html__( '論文の一覧で確かめる', PLPM_TEXT_DOMAIN ) . '</a></p>';
                }
                ?>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e( 'サイトマップ', PLPM_TEXT_DOMAIN ); ?></th>
            <td>
                <?php
                if ( plpm_get_option( 'enable_sitemap', 1 ) ) {
                    echo $link( home_url( '/paper/' . PLPM_SITEMAP_FILENAME ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    echo '<p class="description">' . esc_html__( '開くたびに、そのときの内容で作られます。', PLPM_TEXT_DOMAIN ) . '</p>';
                } else {
                    esc_html_e( '「一般」のタブで切ってあります。', PLPM_TEXT_DOMAIN );
                }
                ?>
            </td>
        </tr>
        <?php if ( is_dir( PLPM_PAPER_DIR ) ) : ?>
            <tr>
                <th scope="row"><?php esc_html_e( '直したほうがよい点', PLPM_TEXT_DOMAIN ); ?></th>
                <td>
                    <?php
                    /* translators: %s: フォルダの場所 */
                    echo esc_html( sprintf( __( 'サーバーに %s のフォルダがあります。このフォルダがあると、一覧ページが開けないことがあります。中を確かめて、使っていなければ名前を変えてください。', PLPM_TEXT_DOMAIN ), PLPM_PAPER_DIR ) );
                    ?>
                </td>
            </tr>
        <?php endif; ?>
        <?php if ( get_page_by_path( 'paper' ) ) : ?>
            <tr>
                <th scope="row"><?php esc_html_e( '同じ URL の固定ページ', PLPM_TEXT_DOMAIN ); ?></th>
                <td><?php esc_html_e( '/paper/ の固定ページがありますが、論文の一覧が優先して表示されます。固定ページも見せたいときは、固定ページの URL を変えてください。', PLPM_TEXT_DOMAIN ); ?></td>
            </tr>
        <?php endif; ?>
    </table>
    <?php
}
