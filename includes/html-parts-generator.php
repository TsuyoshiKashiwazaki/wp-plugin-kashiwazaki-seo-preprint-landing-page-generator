<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * 著者情報の枠
 */
function plpm_generate_author_info_html_for_single_page( array $data ) {
    $link = function ( $url, $text ) {
        return $url ? '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . plpm_esc( $text ) . '</a>' : plpm_esc( $text );
    };
    // 著者は、名前を 1 人ずつ、その人の Google Scholar のページへのリンクにする
    $names       = array();
    $has_scholar = false;
    // 所属 => その所属の著者の名前
    $affiliations = array();
    foreach ( $data['authors'] as $author ) {
        if ( $author['name'] === '' ) {
            continue;
        }
        $names[]     = $link( $author['google_scholar_url'], $author['name'] );
        $has_scholar = $has_scholar || $author['google_scholar_url'] !== '';
        if ( $author['affiliation_name'] !== '' ) {
            $key = $author['affiliation_name'] . "\n" . $author['affiliation_url'];
            if ( ! isset( $affiliations[ $key ] ) ) {
                $affiliations[ $key ] = array( 'html' => $link( $author['affiliation_url'], $author['affiliation_name'] ), 'names' => array() );
            }
            $affiliations[ $key ]['names'][] = $author['name'];
        }
    }
    // 全員が同じ所属なら所属だけ。違う所属があるときは、だれの所属かを後ろに添える
    $shared = count( $affiliations ) === 1 && count( reset( $affiliations )['names'] ) === count( $names );
    $lines  = array();
    foreach ( $affiliations as $affiliation ) {
        $lines[] = $affiliation['html'] . ( $shared ? '' : ' <span class="plpm-affiliation-authors">(' . plpm_esc( implode( ', ', $affiliation['names'] ) ) . ')</span>' );
    }
    // 名前がまだ無いとき（公開前の確認）は、1 人目の欄の所属をそのまま出す
    if ( ! $names && $data['affiliation_name'] ) {
        $lines = array( $link( $data['affiliation_url'], $data['affiliation_name'] ) );
    }

    // 値が空の行は出さない。array( 見出し, 値の HTML, 説明 )
    $columns = array(
        array(
            array( __( 'Type:', PLPM_TEXT_DOMAIN ), $data['is_preprint'] ? 'Preprint' : '', __( 'プレプリントは、正式な査読前に公開された研究論文です。研究の早期共有を目的としています。', PLPM_TEXT_DOMAIN ) ),
            array( count( $names ) > 1 ? __( 'Authors:', PLPM_TEXT_DOMAIN ) : __( 'Author:', PLPM_TEXT_DOMAIN ), implode( ', ', $names ), $has_scholar ? __( '名前のリンクは、著者の Google Scholar のページです。', PLPM_TEXT_DOMAIN ) : __( '論文の著者です。', PLPM_TEXT_DOMAIN ) ),
            array( __( 'Contact:', PLPM_TEXT_DOMAIN ), $data['email'] ? antispambot( $data['email'] ) : '', __( '著者の連絡先です。', PLPM_TEXT_DOMAIN ) ),
            array( __( 'Affiliation:', PLPM_TEXT_DOMAIN ), implode( '<br>', $lines ), __( '著者の所属機関です。', PLPM_TEXT_DOMAIN ) ),
            array( __( 'DOI:', PLPM_TEXT_DOMAIN ), $data['doi'] ? $link( plpm_get_doi_url( $data['doi'] ), $data['doi'] ) : '', __( 'Digital Object Identifier - 論文の永続的な識別子です。このリンクから論文の公式ページにアクセスできます。', PLPM_TEXT_DOMAIN ) ),
        ),
        array(
            array( __( 'Published:', PLPM_TEXT_DOMAIN ), plpm_esc( $data['pub_date_raw'] ), __( '論文の初回公開日です。', PLPM_TEXT_DOMAIN ) ),
            array( __( 'Modified:', PLPM_TEXT_DOMAIN ), plpm_esc( $data['modified_date_raw'] ), __( '論文の最終更新日です。内容の修正や追加があった場合に更新されます。', PLPM_TEXT_DOMAIN ) ),
            array( __( 'Publisher:', PLPM_TEXT_DOMAIN ), plpm_esc( $data['publisher'] ), __( '論文を公開している組織または個人です。', PLPM_TEXT_DOMAIN ) ),
            array( __( 'License:', PLPM_TEXT_DOMAIN ), $data['license_name'] ? $link( $data['license_url'], $data['license_name'] ) : '', __( '論文の利用ライセンスです。利用できる条件は、ライセンスごとに決まっています。', PLPM_TEXT_DOMAIN ) ),
            array( __( 'Version:', PLPM_TEXT_DOMAIN ), plpm_esc( $data['version'] ), __( '論文のバージョン番号です。改訂があるたびに更新されます。', PLPM_TEXT_DOMAIN ) ),
        ),
    );

    $html = '<div class="plpm-author-info-box"><div class="plpm-author-info-grid">';
    foreach ( $columns as $rows ) {
        $html .= '<div class="plpm-info-column">';
        foreach ( $rows as list( $label, $value, $help ) ) {
            if ( $value === '' ) {
                continue;
            }
            $html .= '<div class="plpm-info-item"><span class="plpm-info-label">' . esc_html( $label )
                . ' <span class="plpm-tooltip" tabindex="0" role="img" aria-label="' . esc_attr( $help ) . '" data-tooltip="' . esc_attr( $help ) . '">i</span></span>'
                . '<span class="plpm-info-value">' . $value . '</span></div>';
        }
        $html .= '</div>';
    }
    return $html . '</div></div>';
}

/**
 * PDF の表示。中身は js/pdf-viewer.js が、サイトとブラウザに合う方法で読み込む。
 */
function plpm_generate_pdf_viewer_html_for_single_page( array $data ) {
    if ( ! $data['pdf_url'] ) {
        return '<p>' . esc_html__( 'PDF がまだ設定されていません。', PLPM_TEXT_DOMAIN ) . '</p>';
    }
    $id        = (int) $data['post_id'];
    $is_public = plpm_is_public_paper( $id ) && get_post( $id )->post_password === '';
    $src       = add_query_arg( '_', get_post_modified_time( 'U', true, $id ), $data['actual_pdf_url'] );

    ob_start();
    ?>
    <div class="plpm-pdf-viewer-container" data-pdf-url="<?php echo esc_url( $src ); ?>" data-external="<?php echo $is_public ? '1' : '0'; ?>">
        <div class="plpm-pdf-title">📄 <?php echo esc_html( __( 'PDF文書', PLPM_TEXT_DOMAIN ) . ' - ' . $data['title'] ); ?></div>
        <div class="plpm-pdf-controls">
            <p><?php esc_html_e( 'PDF が出ないときや、読み込みが終わらないときは、次のボタンを使ってください。', PLPM_TEXT_DOMAIN ); ?></p>
            <button type="button" class="plpm-pdf-btn plpm-reload-btn" hidden><?php esc_html_e( 'PDFを再読み込み', PLPM_TEXT_DOMAIN ); ?></button>
            <button type="button" class="plpm-pdf-btn plpm-switch-btn" hidden><?php esc_html_e( '別の方法で表示', PLPM_TEXT_DOMAIN ); ?></button>
            <a href="<?php echo esc_url( $data['pdf_url'] ); ?>" download="<?php echo plpm_esc( $id . '-' . $data['title'] . '.pdf' ); ?>" target="_blank" rel="noopener noreferrer" class="plpm-pdf-btn plpm-download-btn"><?php esc_html_e( 'PDFをダウンロード', PLPM_TEXT_DOMAIN ); ?></a>
        </div>
        <div class="plpm-pdf-frame">
            <div class="plpm-pdf-message plpm-pdf-loading" hidden>
                <div class="plpm-spinner-circle"></div>
                <div role="status"><?php esc_html_e( 'PDFを読み込んでいます...', PLPM_TEXT_DOMAIN ); ?></div>
            </div>
            <p class="plpm-pdf-message plpm-pdf-error"><?php esc_html_e( 'このページの中には PDF を表示できません。「PDFをダウンロード」から開いてください。', PLPM_TEXT_DOMAIN ); ?></p>
            <iframe title="<?php echo esc_attr( __( 'PDF文書', PLPM_TEXT_DOMAIN ) . ' - ' . $data['title'] ); ?>" allowfullscreen hidden></iframe>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

function plpm_generate_back_button_html( string $list_page_url ) {
    /* translators: %s: 一覧ページの題名 */
    return '<p><a href="' . esc_url( $list_page_url ) . '" class="back-button">' . esc_html( sprintf( __( '← %sに戻る', PLPM_TEXT_DOMAIN ), plpm_get_list_page_title() ) ) . '</a></p>';
}
