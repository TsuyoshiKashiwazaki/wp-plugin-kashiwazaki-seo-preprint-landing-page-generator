<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function plpm_add_meta_boxes() {
    add_meta_box(
        'plpm_preprint_details',
        __( '論文の情報', PLPM_TEXT_DOMAIN ),
        'plpm_details_meta_box_html',
        'preprint_page',
        'normal',
        'high'
    );
}

/**
 * 入力欄の一覧。並びと区切りは、そのまま入力画面の並びになる。
 */
function plpm_get_meta_box_sections() {
    return array(
        array(
            'title'  => __( '必須の項目', PLPM_TEXT_DOMAIN ),
            'desc'   => __( '上のタイトルと、次の 6 つが入ると、論文のページが開けるようになります。', PLPM_TEXT_DOMAIN ),
            'fields' => array(
                'author'    => array( __( '著者名', PLPM_TEXT_DOMAIN ), 'text', __( '1 人だけ入れます。著者が 2 人以上のときは、2 人目からを、下の「著者の情報」の「著者を追加」で足します。', PLPM_TEXT_DOMAIN ) ),
                'pub_date'  => array( __( '公開日', PLPM_TEXT_DOMAIN ), 'date', '' ),
                'publisher' => array( __( '発行者', PLPM_TEXT_DOMAIN ), 'text', __( '論文を公開している組織または個人。SNS で共有されたときのサイト名にも使います。', PLPM_TEXT_DOMAIN ) ),
                'keywords'  => array( __( 'キーワード', PLPM_TEXT_DOMAIN ), 'large', __( '半角カンマ（,）で区切ります。', PLPM_TEXT_DOMAIN ) ),
                'abstract'  => array( __( '要旨', PLPM_TEXT_DOMAIN ), 'textarea', __( 'ページの本文と、検索結果の説明文に使います。', PLPM_TEXT_DOMAIN ) ),
                'pdf_url'   => array( __( 'PDF の URL', PLPM_TEXT_DOMAIN ), 'pdf', __( 'ボタンでメディアから選ぶか、URL を入力します。最後に入れたほうが使われます。', PLPM_TEXT_DOMAIN ) ),
            ),
        ),
        array(
            'title'  => __( '論文の種類と版', PLPM_TEXT_DOMAIN ),
            'fields' => array(
                'is_preprint'   => array( __( 'プレプリント', PLPM_TEXT_DOMAIN ), 'checkbox', __( '査読前の論文（プレプリント）として表示する', PLPM_TEXT_DOMAIN ) ),
                'doi'           => array( __( 'DOI', PLPM_TEXT_DOMAIN ), 'text', __( '例: 10.1234/abc.xyz（https://doi.org/ から始まる形でも入れられます）', PLPM_TEXT_DOMAIN ), 'pattern="\s*(https?:\/\/(dx\.)?doi\.org\/|doi:\s*)?10\.[0-9]{4,9}\/\S+\s*" title="' . esc_attr__( '10.1234/abc.xyz の形で入力してください。', PLPM_TEXT_DOMAIN ) . '"' ),
                'bibtex_key'    => array( __( '引用のキー（BibTeX）', PLPM_TEXT_DOMAIN ), 'text', __( '例: Kashiwazaki2025SEO。半角の英数字と - : _ / が使えます。空なら「paper と投稿 ID」になります。', PLPM_TEXT_DOMAIN ), 'pattern="[a-zA-Z0-9\-:_\/]+" title="' . esc_attr__( '半角の英数字と - : _ / だけが使えます。', PLPM_TEXT_DOMAIN ) . '"' ),
                'version'       => array( __( '版', PLPM_TEXT_DOMAIN ), 'short', '' ),
                'modified_date' => array( __( '改訂日', PLPM_TEXT_DOMAIN ), 'date', __( '改訂したときだけ入れます。', PLPM_TEXT_DOMAIN ) ),
                'language'      => array( __( '言語コード', PLPM_TEXT_DOMAIN ), 'short', __( '論文の言語。日本語は ja、英語は en。', PLPM_TEXT_DOMAIN ) ),
                'references'    => array( __( '参考文献', PLPM_TEXT_DOMAIN ), 'textarea', __( '1 行に 1 件ずつ。検索エンジン向けの情報（citation_reference）として出力します。ページの本文には表示しません。', PLPM_TEXT_DOMAIN ) ),
                'license'       => array( __( 'ライセンス名', PLPM_TEXT_DOMAIN ), 'text', '' ),
                'license_url'   => array( __( 'ライセンスの URL', PLPM_TEXT_DOMAIN ), 'url', '' ),
            ),
        ),
        array(
            'title'  => __( '著者の情報', PLPM_TEXT_DOMAIN ),
            'desc'   => __( '次の 5 つは、上の「著者名」に入れた 1 人目の著者の情報です。', PLPM_TEXT_DOMAIN ),
            'id'     => 'authors',
            'fields' => array(
                'email'              => array( __( '連絡先メールアドレス', PLPM_TEXT_DOMAIN ), 'email', __( '入れると、論文のページに公開されます。', PLPM_TEXT_DOMAIN ) ),
                'affiliation_name'   => array( __( '所属', PLPM_TEXT_DOMAIN ), 'text', '' ),
                'affiliation_url'    => array( __( '所属の URL', PLPM_TEXT_DOMAIN ), 'url', '' ),
                'author_url'         => array( __( '著者の URL', PLPM_TEXT_DOMAIN ), 'url', __( '検索エンジン向けの情報（構造化データ）に使います。', PLPM_TEXT_DOMAIN ) ),
                'google_scholar_url' => array( __( 'Google Scholar の URL', PLPM_TEXT_DOMAIN ), 'url', __( '入れると、著者名がこの URL へのリンクになります。', PLPM_TEXT_DOMAIN ) ),
            ),
        ),
        array(
            'title'  => __( 'SNS と構造化データ', PLPM_TEXT_DOMAIN ),
            'fields' => array(
                'og_image_url'    => array( __( '共有用の画像の URL', PLPM_TEXT_DOMAIN ), 'url', __( 'SNS で共有されたときに出る画像。', PLPM_TEXT_DOMAIN ) ),
                'twitter_site'    => array( __( 'X（Twitter）のサイトのアカウント', PLPM_TEXT_DOMAIN ), 'text', __( '例: @example', PLPM_TEXT_DOMAIN ) ),
                'twitter_creator' => array( __( 'X（Twitter）の著者のアカウント', PLPM_TEXT_DOMAIN ), 'text', __( '例: @example', PLPM_TEXT_DOMAIN ) ),
                'site_logo_url'   => array( __( '発行者のロゴの URL', PLPM_TEXT_DOMAIN ), 'url', __( '構造化データに使います。', PLPM_TEXT_DOMAIN ) ),
                'schema_type'     => array( __( '構造化データの種類', PLPM_TEXT_DOMAIN ), 'schema', __( '論文なら ScholarlyArticle のままで構いません。', PLPM_TEXT_DOMAIN ) ),
            ),
        ),
    );
}

function plpm_get_schema_types() {
    return array( 'ScholarlyArticle', 'TechArticle', 'Report', 'Article', 'WebPage' );
}

function plpm_details_meta_box_html( $post ) {
    wp_nonce_field( 'plpm_save_meta_box_data', 'plpm_meta_box_nonce' );
    $defaults = array(
        // 新しい論文は、サイトの言語を初期値にする
        'language'    => $post->post_status === 'auto-draft' ? strtok( get_bloginfo( 'language' ), '-' ) : 'en',
        'version'     => '1.0',
        'license'     => 'CC BY 4.0',
        'license_url' => 'https://creativecommons.org/licenses/by/4.0/',
        'schema_type' => 'ScholarlyArticle',
    );
    $required = plpm_get_required_fields();
    $page_url = home_url( '/paper/' . $post->ID . '/' );
    ?>
    <style>
        .plpm-required { display: inline-block; margin-left: 6px; padding: 0 6px; background: #b32d2e; color: #fff; font-size: 11px; line-height: 18px; font-weight: 600; }
        .plpm-meta-section { margin: 24px 0 0; padding-top: 16px; border-top: 1px solid #dcdcde; }
        #poststuff #plpm_preprint_details h3.plpm-meta-section { font-size: 14px; }
        #plpm_preprint_details .form-table td input.regular-text { width: 100%; max-width: 40em; }
        .plpm-coauthor { margin: 16px 0 0; padding-top: 12px; border-top: 1px solid #dcdcde; }
        #poststuff #plpm_preprint_details .plpm-coauthor h4 { margin: 0; font-size: 13px; }
        .plpm-coauthor-tools { margin-left: 4px; font-weight: 400; }
        #plpm_preprint_details .plpm-coauthor-tools button { margin-left: 12px; }
        #plpm_preprint_details .plpm-coauthor-tools button:disabled { color: #a7aaad; text-decoration: none; cursor: default; }
        .plpm-coauthor-add { margin: 16px 0 0; padding-top: 12px; border-top: 1px solid #dcdcde; }
        .plpm-coauthor-add .description { margin-left: 8px; }
    </style>
    <?php if ( $post->post_status !== 'auto-draft' ) : ?>
        <p>
            <?php if ( plpm_is_public_paper( $post ) ) : ?>
                <?php esc_html_e( '論文のページ:', PLPM_TEXT_DOMAIN ); ?>
                <a href="<?php echo esc_url( $page_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $page_url ); ?></a>
            <?php else : ?>
                <a href="<?php echo esc_url( $page_url ); ?>" class="button" target="_blank" rel="noopener"><?php esc_html_e( '保存した内容をページの形で確かめる', PLPM_TEXT_DOMAIN ); ?></a>
                <span class="description"><?php esc_html_e( 'まだ、ほかの人には見えません。', PLPM_TEXT_DOMAIN ); ?></span>
            <?php endif; ?>
        </p>
    <?php endif; ?>
    <?php
    foreach ( plpm_get_meta_box_sections() as $section ) {
        echo '<h3 class="plpm-meta-section">' . esc_html( $section['title'] ) . '</h3>';
        if ( ! empty( $section['desc'] ) ) {
            echo '<p class="description">' . esc_html( $section['desc'] ) . '</p>';
        }
        echo '<table class="form-table" role="presentation">';
        foreach ( $section['fields'] as $field => $def ) {
            list( $label, $type, $desc ) = $def;
            $attr  = isset( $def[3] ) ? ' ' . $def[3] : '';
            $id    = 'plpm_' . $field;
            $value = $field === 'pdf_url' ? plpm_get_actual_pdf_url( $post->ID ) : get_post_meta( $post->ID, '_plpm_' . $field, true );
            // ライセンスは、空にして保存したら空のまま
            $keep_empty = in_array( $field, array( 'license', 'license_url' ), true ) && metadata_exists( 'post', $post->ID, '_plpm_' . $field );
            if ( (string) $value === '' && isset( $defaults[ $field ] ) && ! $keep_empty ) {
                $value = $defaults[ $field ];
            }
            $value = plpm_plain( $value );
            if ( $desc !== '' && $type !== 'checkbox' ) {
                $attr .= ' aria-describedby="' . esc_attr( $id ) . '_desc"';
            }

            echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
            if ( isset( $required[ $field ] ) ) {
                echo '<span class="plpm-required">' . esc_html__( '必須', PLPM_TEXT_DOMAIN ) . '</span>';
            }
            echo '</th><td>';
            $name = 'id="' . esc_attr( $id ) . '" name="' . esc_attr( $id ) . '"' . $attr;
            // $attr は、上の一覧に書いた決まった文字だけ。
            // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
            switch ( $type ) {
                case 'textarea':
                    echo '<textarea ' . $name . ' rows="10" class="large-text">' . esc_textarea( $value ) . '</textarea>';
                    break;
                case 'checkbox':
                    echo '<label><input type="checkbox" ' . $name . ' value="1"' . checked( $value, '1', false ) . '> ' . esc_html( $desc ) . '</label>';
                    break;
                case 'schema':
                    echo '<select ' . $name . '>';
                    foreach ( plpm_get_schema_types() as $schema ) {
                        echo '<option' . selected( $value, $schema, false ) . '>' . esc_html( $schema ) . '</option>';
                    }
                    echo '</select>';
                    break;
                case 'pdf':
                    echo '<input type="text" inputmode="url" ' . $name . ' value="' . plpm_esc( $value ) . '" class="regular-text plpm_pdf_url_field">';
                    echo '<input type="hidden" id="plpm_pdf_attachment_id" name="plpm_pdf_attachment_id" value="' . esc_attr( get_post_meta( $post->ID, '_plpm_pdf_attachment_id', true ) ) . '" class="plpm_pdf_attachment_id_field"> ';
                    echo '<button type="button" class="button plpm_upload_pdf_button">' . esc_html__( 'メディアから PDF を選ぶ', PLPM_TEXT_DOMAIN ) . '</button>';
                    break;
                default:
                    // URL の欄を type="url" にすると、打ち間違えたときに更新のボタンが効かなくなる。形は、保存するときに確かめる
                    $class = array( 'large' => 'large-text', 'short' => 'small-text', 'date' => '' );
                    echo '<input type="' . esc_attr( in_array( $type, array( 'email', 'date' ), true ) ? $type : 'text' ) . '" ' . ( $type === 'url' ? 'inputmode="url" ' : '' ) . $name . ' value="' . plpm_esc( $value ) . '" class="' . esc_attr( isset( $class[ $type ] ) ? $class[ $type ] : 'regular-text' ) . '">';
            }
            // phpcs:enable
            if ( $desc !== '' && $type !== 'checkbox' ) {
                echo '<p class="description" id="' . esc_attr( $id ) . '_desc">' . esc_html( $desc ) . '</p>';
            }
            echo '</td></tr>';
        }
        echo '</table>';
        if ( isset( $section['id'] ) && $section['id'] === 'authors' ) {
            plpm_coauthors_html( $post );
        }
    }
}

/**
 * 2 人目からの著者 1 人分の入力欄。$index は欄の名前に使う番号、$number は「何人目か」。
 */
function plpm_coauthor_block_html( $index, $number, array $row, $original = '' ) {
    $id = 'plpm_coauthors_' . $index;
    echo '<div class="plpm-coauthor">';
    /* translators: %s: 何人目の著者か */
    echo '<h4><span class="plpm-coauthor-title">' . esc_html( sprintf( __( '%s 人目の著者', PLPM_TEXT_DOMAIN ), $number ) ) . '</span>';
    echo '<span class="plpm-coauthor-tools">';
    echo '<button type="button" class="button-link plpm-coauthor-up">' . esc_html__( '上へ', PLPM_TEXT_DOMAIN ) . '</button>';
    echo '<button type="button" class="button-link plpm-coauthor-down">' . esc_html__( '下へ', PLPM_TEXT_DOMAIN ) . '</button>';
    echo '<button type="button" class="button-link button-link-delete plpm-coauthor-remove">' . esc_html__( 'この著者を削除', PLPM_TEXT_DOMAIN ) . '</button>';
    echo '</span></h4>';
    // 保存してあった著者の番号。URL の形が正しくないときに、前の値を残すのに使う
    echo '<input type="hidden" name="plpm_coauthors[' . esc_attr( $index ) . '][original]" value="' . esc_attr( $original ) . '">';
    echo '<table class="form-table" role="presentation">';
    foreach ( plpm_get_coauthor_fields() as $field => $def ) {
        echo '<tr><th scope="row"><label for="' . esc_attr( $id . '_' . $field ) . '">' . esc_html( $def[0] ) . '</label></th><td>';
        echo '<input type="text" ' . ( $def[1] === 'url' ? 'inputmode="url" ' : '' ) . 'id="' . esc_attr( $id . '_' . $field ) . '" name="plpm_coauthors[' . esc_attr( $index ) . '][' . esc_attr( $field ) . ']" value="' . plpm_esc( plpm_plain( isset( $row[ $field ] ) ? $row[ $field ] : '' ) ) . '" class="regular-text">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '</td></tr>';
    }
    echo '</table></div>';
}

/**
 * 2 人目からの著者の入力欄と、「著者を追加」のボタン。
 */
function plpm_coauthors_html( $post ) {
    $rows = plpm_get_coauthors( $post->ID );
    echo '<div id="plpm-coauthors" data-next="' . esc_attr( count( $rows ) ) . '">';
    foreach ( $rows as $index => $row ) {
        plpm_coauthor_block_html( $index, $index + 2, $row, $index );
    }
    echo '</div>';
    echo '<p class="plpm-coauthor-add"><button type="button" class="button" id="plpm-add-coauthor">' . esc_html__( '著者を追加', PLPM_TEXT_DOMAIN ) . '</button> ';
    echo '<span class="description">' . esc_html__( '2 人目からの著者を、1 人ずつ足します。並べた順に、ページと引用に出ます。', PLPM_TEXT_DOMAIN ) . '</span></p>';
    // この印が届いたときだけ、2 人目からの著者を保存する（送れる項目の数の上限で途中が切れたときは、前の値を残す）
    echo '<input type="hidden" name="plpm_coauthors_sent" value="1">';
    // 保存のときに、画面の側で著者の欄を 1 つにまとめて入れる。空なら、欄ごとに送られた値を使う
    echo '<input type="hidden" id="plpm-coauthors-json" name="plpm_coauthors_json" value="">';
    echo '<script type="text/html" id="tmpl-plpm-coauthor">';
    plpm_coauthor_block_html( '__i__', '__n__', array() );
    echo '</script>';
}

/**
 * 形の正しくない URL は保存せず、前の値を残す。どの欄かを、次に開く編集画面で知らせる。
 */
function plpm_report_bad_url( $field ) {
    static $fields = array();
    $fields[] = $field;
    if ( count( $fields ) === 1 ) {
        add_filter( 'redirect_post_location', function ( $location ) use ( &$fields ) {
            return add_query_arg( 'plpm_bad_url', implode( ',', $fields ), $location );
        } );
    }
}

/**
 * 保存した PDF。画面で選んだ添付ファイルか、手で入れた URL の、どちらか一方。
 */
function plpm_save_pdf_field( $post_id ) {
    if ( ! isset( $_POST['plpm_pdf_url'] ) ) {
        return;
    }
    $raw = is_string( $_POST['plpm_pdf_url'] ) ? trim( wp_unslash( $_POST['plpm_pdf_url'] ) ) : '';
    $url = plpm_sanitize_http_url( $raw );
    if ( $raw !== '' && $url === '' ) {
        plpm_report_bad_url( 'pdf_url' );
        return;
    }
    if ( $url === home_url( '/paper/' . $post_id . '.pdf' ) ) {
        return; // このページ自身の短い URL。前に入れた PDF をそのまま使う
    }
    $attachment_id = isset( $_POST['plpm_pdf_attachment_id'] ) ? absint( $_POST['plpm_pdf_attachment_id'] ) : 0;
    // URL が添付ファイルのものと違えば、手で書き換えたもの。添付ファイルとの結び付きを外す。
    if ( $attachment_id && ( $url === '' || esc_url_raw( (string) wp_get_attachment_url( $attachment_id ) ) !== $url ) ) {
        $attachment_id = 0;
    }
    update_post_meta( $post_id, '_plpm_pdf_url', wp_slash( $url ) );
    update_post_meta( $post_id, '_plpm_pdf_attachment_id', $attachment_id ? $attachment_id : '' );
}

/**
 * 2 人目からの著者を保存する。全部の欄が空の著者は保存しない。
 */
function plpm_save_coauthors( $post_id ) {
    if ( empty( $_POST['plpm_coauthors_sent'] ) ) {
        // 送れる項目の数の上限で途中が切れたときは、前の内容を残して知らせる
        if ( isset( $_POST['plpm_coauthors'] ) ) {
            plpm_report_bad_url( 'coauthors_cut' );
        }
        return;
    }
    $before = plpm_get_coauthors( $post_id );
    $posted = isset( $_POST['plpm_coauthors'] ) && is_array( $_POST['plpm_coauthors'] ) ? wp_unslash( $_POST['plpm_coauthors'] ) : array();
    // 画面の側で 1 つにまとめて送られてきたときは、そちらを使う
    if ( isset( $_POST['plpm_coauthors_json'] ) && is_string( $_POST['plpm_coauthors_json'] ) && $_POST['plpm_coauthors_json'] !== '' ) {
        $packed = json_decode( wp_unslash( $_POST['plpm_coauthors_json'] ), true );
        if ( ! is_array( $packed ) ) {
            // 読み取れない形で届いたときは、前の内容を残して知らせる
            plpm_report_bad_url( 'coauthors_cut' );
            return;
        }
        $posted = $packed;
    }
    $rows   = array();
    foreach ( $posted as $row ) {
        if ( ! is_array( $row ) ) {
            continue;
        }
        $original = isset( $row['original'] ) && is_string( $row['original'] ) && ctype_digit( $row['original'] ) && isset( $before[ (int) $row['original'] ] ) ? $before[ (int) $row['original'] ] : array();
        $clean    = array();
        foreach ( plpm_get_coauthor_fields() as $field => $def ) {
            $raw = isset( $row[ $field ] ) && is_string( $row[ $field ] ) ? $row[ $field ] : '';
            if ( $def[1] !== 'url' ) {
                $clean[ $field ] = plpm_sanitize_plain( $raw );
                continue;
            }
            $clean[ $field ] = plpm_sanitize_http_url( $raw );
            if ( $clean[ $field ] === '' && trim( $raw ) !== '' ) {
                // 形の正しくない URL は保存せず、前の値を残す
                $clean[ $field ] = isset( $original[ $field ] ) ? $original[ $field ] : '';
                plpm_report_bad_url( 'coauthor_' . ( count( $rows ) + 2 ) . '_' . $field );
            }
        }
        if ( implode( '', $clean ) !== '' ) {
            $rows[] = $clean;
        }
    }
    if ( $rows ) {
        update_post_meta( $post_id, '_plpm_coauthors', wp_slash( $rows ) );
    } else {
        delete_post_meta( $post_id, '_plpm_coauthors' );
    }
}

function plpm_save_meta_box_data( $post_id ) {
    static $saving = false;
    if ( $saving ) {
        return;
    }
    if ( ! isset( $_POST['plpm_meta_box_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['plpm_meta_box_nonce'] ) ), 'plpm_save_meta_box_data' ) ) {
        return;
    }
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) || get_post_type( $post_id ) !== 'preprint_page' ) {
        return;
    }

    plpm_save_pdf_field( $post_id );

    foreach ( plpm_get_meta_box_sections() as $section ) {
        foreach ( $section['fields'] as $field => $def ) {
            $name = 'plpm_' . $field;
            $key  = '_' . $name;
            if ( $field === 'pdf_url' ) {
                continue;
            }
            if ( $field === 'is_preprint' ) {
                empty( $_POST[ $name ] ) ? delete_post_meta( $post_id, $key ) : update_post_meta( $post_id, $key, '1' );
                continue;
            }
            // 送られてこなかった欄（送れる項目の数の上限で切れたときなど）は、前の値を残す。
            if ( ! isset( $_POST[ $name ] ) || ! is_string( $_POST[ $name ] ) ) {
                continue;
            }
            $raw = wp_unslash( $_POST[ $name ] );
            switch ( $def[1] ) {
                case 'email':
                    $value = sanitize_email( $raw );
                    break;
                case 'url':
                    $value = plpm_sanitize_http_url( $raw );
                    if ( $value === '' && trim( $raw ) !== '' ) {
                        plpm_report_bad_url( $field );
                        continue 2;
                    }
                    break;
                case 'date':
                    $value = preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', trim( $raw ), $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $m[0] : '';
                    break;
                case 'textarea':
                    $value = plpm_sanitize_plain( $raw, true );
                    break;
                case 'schema':
                    $value = in_array( $raw, plpm_get_schema_types(), true ) ? $raw : 'ScholarlyArticle';
                    break;
                default:
                    $value = plpm_sanitize_plain( $raw );
            }
            if ( $field === 'doi' ) {
                $value = plpm_sanitize_doi( $raw );
            } elseif ( $field === 'bibtex_key' ) {
                $value = preg_replace( '/[^a-zA-Z0-9\-:_\/]/', '', $raw );
            }
            if ( $value === '' && $field === 'modified_date' ) {
                delete_post_meta( $post_id, $key );
            } else {
                update_post_meta( $post_id, $key, wp_slash( $value ) );
            }
        }
    }

    plpm_save_coauthors( $post_id );

    // 要旨を、投稿の抜粋にも写す（検索結果やほかのプラグインが使う）。
    if ( isset( $_POST['plpm_abstract'] ) && is_string( $_POST['plpm_abstract'] ) ) {
        $excerpt = plpm_sanitize_plain( wp_unslash( $_POST['plpm_abstract'] ), true );
        if ( $excerpt !== get_post( $post_id )->post_excerpt ) {
            $saving = true;
            wp_update_post( wp_slash( array( 'ID' => $post_id, 'post_excerpt' => $excerpt ) ) );
            $saving = false;
        }
    }
}

/**
 * 編集画面で、足りない必須項目を知らせる。
 */
function plpm_missing_fields_notice() {
    $screen = get_current_screen();
    if ( ! $screen || $screen->id !== 'preprint_page' ) {
        return;
    }
    $post = get_post();
    if ( ! $post || in_array( $post->post_status, array( 'auto-draft', 'trash' ), true ) ) {
        return;
    }
    if ( isset( $_GET['plpm_bad_url'] ) && is_string( $_GET['plpm_bad_url'] ) ) {
        $names = array();
        foreach ( plpm_get_meta_box_sections() as $section ) {
            foreach ( array_intersect_key( $section['fields'], array_flip( explode( ',', sanitize_text_field( wp_unslash( $_GET['plpm_bad_url'] ) ) ) ) ) as $def ) {
                $names[] = $def[0];
            }
        }
        $coauthor_fields = plpm_get_coauthor_fields();
        foreach ( explode( ',', sanitize_text_field( wp_unslash( $_GET['plpm_bad_url'] ) ) ) as $key ) {
            if ( preg_match( '/^coauthor_(\d+)_([a-z_]+)$/', $key, $m ) && isset( $coauthor_fields[ $m[2] ] ) ) {
                /* translators: 1: 何人目の著者か 2: 欄の名前 */
                $names[] = sprintf( __( '%1$s 人目の著者の%2$s', PLPM_TEXT_DOMAIN ), (int) $m[1], $coauthor_fields[ $m[2] ][0] );
            }
        }
        if ( in_array( 'coauthors_cut', explode( ',', sanitize_text_field( wp_unslash( $_GET['plpm_bad_url'] ) ) ), true ) ) {
            echo '<div class="notice notice-error"><p>' . esc_html__( '「著者を追加」で足した著者を、サーバーで受け取れなかったため、保存していません（前の内容のままです）。もう一度保存してください。著者がとても多いときは、数を減らしてください。', PLPM_TEXT_DOMAIN ) . '</p></div>';
        }
        if ( $names ) {
            /* translators: %s: 欄の名前 */
            echo '<div class="notice notice-error"><p>' . esc_html( sprintf( __( 'URL の形が正しくないため、次の欄は前の値のままです: %s。https:// から始まる URL を入れてください。', PLPM_TEXT_DOMAIN ), implode( '、', $names ) ) ) . '</p></div>';
        }
    }
    $nameless = array();
    foreach ( plpm_get_coauthors( $post->ID ) as $index => $row ) {
        if ( trim( plpm_plain( $row['name'] ) ) === '' ) {
            $nameless[] = $index + 2;
        }
    }
    if ( $nameless ) {
        /* translators: %s: 何人目の著者か */
        echo '<div class="notice notice-warning"><p>' . esc_html( sprintf( __( '著者名が空の著者がいます（%s 人目）。著者名を入れるまで、その著者はページにも引用にも出ません。', PLPM_TEXT_DOMAIN ), implode( '、', $nameless ) ) ) . '</p></div>';
    }
    $missing = plpm_get_missing_fields( $post->ID );
    if ( ! $missing ) {
        return;
    }
    $text = $post->post_status === 'publish'
        /* translators: %s: 足りない項目の名前 */
        ? __( '必須の項目が足りないため、論文のページはまだ開けません。一覧にも載りません。足りない項目: %s', PLPM_TEXT_DOMAIN )
        /* translators: %s: 足りない項目の名前 */
        : __( '公開するには、次の項目が要ります: %s', PLPM_TEXT_DOMAIN );
    echo '<div class="notice notice-' . ( $post->post_status === 'publish' ? 'error' : 'warning' ) . '"><p>' . esc_html( sprintf( $text, implode( '、', $missing ) ) ) . '</p></div>';
}
add_action( 'admin_notices', 'plpm_missing_fields_notice' );
