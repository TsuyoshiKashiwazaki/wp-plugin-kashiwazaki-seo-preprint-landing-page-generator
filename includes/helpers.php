<?php
/**
 * 入力画面・保存・公開ページ・一覧・サイトマップで共通に使う関数。
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * 公開ページを開くのに必要な項目（項目名 => 画面に出す名前）。
 * BibTeX キーは空でもよい（plpm_get_bibtex_key() が補う）。
 */
function plpm_get_required_fields() {
    return array(
        'author'    => __( '著者名', PLPM_TEXT_DOMAIN ),
        'pub_date'  => __( '公開日', PLPM_TEXT_DOMAIN ),
        'publisher' => __( '発行者', PLPM_TEXT_DOMAIN ),
        'keywords'  => __( 'キーワード', PLPM_TEXT_DOMAIN ),
        'abstract'  => __( '要旨', PLPM_TEXT_DOMAIN ),
        'pdf_url'   => __( 'PDF の URL', PLPM_TEXT_DOMAIN ),
    );
}

/**
 * 空のままの必須項目の名前を返す。空の配列なら、全部入っている。
 */
function plpm_get_missing_fields( $post_id ) {
    $missing = array();
    $post    = get_post( $post_id );
    if ( ! $post || trim( $post->post_title ) === '' ) {
        $missing['title'] = __( 'タイトル', PLPM_TEXT_DOMAIN );
    }
    foreach ( plpm_get_required_fields() as $field => $label ) {
        $value = $field === 'pdf_url' ? plpm_get_actual_pdf_url( $post_id ) : get_post_meta( $post_id, '_plpm_' . $field, true );
        if ( trim( (string) $value ) === '' ) {
            $missing[ $field ] = $label;
        }
    }
    return $missing;
}

/**
 * だれでも開ける論文か（公開済みで、必須項目がそろっている）。
 * パスワード付きは、開けるがパスワードの入力を求めるので、ここでは true のまま。
 */
function plpm_is_public_paper( $post ) {
    $post = get_post( $post );
    return $post && $post->post_type === 'preprint_page' && $post->post_status === 'publish' && ! plpm_get_missing_fields( $post->ID );
}

/**
 * 一覧とサイトマップに載せる論文。パスワード付きと、必須項目が足りないものは載せない。
 */
function plpm_get_listed_papers() {
    $query = new WP_Query( array(
        'post_type'              => 'preprint_page',
        'post_status'            => 'publish',
        'has_password'           => false,
        'posts_per_page'         => -1,
        'orderby'                => array( 'modified' => 'DESC', 'ID' => 'DESC' ),
        'no_found_rows'          => true,
        'ignore_sticky_posts'    => true,
        'update_post_term_cache' => false,
    ) );
    return array_values( array_filter( $query->posts, 'plpm_is_public_paper' ) );
}

/**
 * 公開済みでも、必須項目が足りないため、まだだれにも見せない論文の番号。
 */
function plpm_get_incomplete_paper_ids() {
    // 番号だけを取ると、項目を 1 件ずつ読みに行くことになるので、投稿ごと取る
    $papers = get_posts( array( 'post_type' => 'preprint_page', 'post_status' => 'publish', 'posts_per_page' => -1 ) );
    return array_values( array_filter( wp_list_pluck( $papers, 'ID' ), 'plpm_get_missing_fields' ) );
}

/**
 * 2 人目からの著者の項目（項目名 => array( 画面に出す名前, 種類 )）。
 * 1 人目の著者は、前からある欄（著者名・所属・所属の URL・著者の URL・Google Scholar の URL）に入れる。
 */
function plpm_get_coauthor_fields() {
    return array(
        'name'               => array( __( '著者名', PLPM_TEXT_DOMAIN ), 'text' ),
        'affiliation_name'   => array( __( '所属', PLPM_TEXT_DOMAIN ), 'text' ),
        'affiliation_url'    => array( __( '所属の URL', PLPM_TEXT_DOMAIN ), 'url' ),
        'author_url'         => array( __( '著者の URL', PLPM_TEXT_DOMAIN ), 'url' ),
        'google_scholar_url' => array( __( 'Google Scholar の URL', PLPM_TEXT_DOMAIN ), 'url' ),
    );
}

/**
 * 保存してある 2 人目からの著者（保存したときの形のまま）。入れた順に並ぶ。
 */
function plpm_get_coauthors( $post_id ) {
    $saved = get_post_meta( $post_id, '_plpm_coauthors', true );
    $rows  = array();
    foreach ( is_array( $saved ) ? $saved : array() as $row ) {
        if ( ! is_array( $row ) ) {
            continue;
        }
        $clean = array();
        foreach ( plpm_get_coauthor_fields() as $field => $def ) {
            $clean[ $field ] = isset( $row[ $field ] ) && is_scalar( $row[ $field ] ) ? (string) $row[ $field ] : '';
        }
        $rows[] = $clean;
    }
    return $rows;
}

/**
 * 著者の名前を、書き方ごとの決まりでつなぐ。1 人なら、その名前のまま。
 * 文の終わりの「.」は、引用文を作る側が付ける。
 */
function plpm_join_author_names( array $names, $style = 'list' ) {
    $names = array_values( $names );
    $count = count( $names );
    if ( $count < 2 ) {
        return $count ? $names[0] : '';
    }
    $last = $names[ $count - 1 ];
    $head = implode( ', ', array_slice( $names, 0, -1 ) );
    switch ( $style ) {
        case 'apa':
            // 20 人までは全員。21 人からは、はじめの 19 人と最後の 1 人
            return $count > 20 ? implode( ', ', array_slice( $names, 0, 19 ) ) . ', . . . ' . $last : $head . ', & ' . $last;
        case 'mla':
            return $count === 2 ? $head . ', and ' . $last : $names[0] . ', et al';
        case 'chicago':
            if ( $count > 6 ) {
                return implode( ', ', array_slice( $names, 0, 3 ) ) . ', et al';
            }
            return $count === 2 ? $head . ' and ' . $last : $head . ', and ' . $last;
        case 'ieee':
            if ( $count > 6 ) {
                return $names[0] . ' et al.';
            }
            return $count === 2 ? $head . ' and ' . $last : $head . ', and ' . $last;
    }
    return $head . ', ' . $last;
}

/**
 * 引用のキー。空なら「paper と投稿 ID」を使う。
 */
function plpm_get_bibtex_key( $post_id ) {
    $key = get_post_meta( $post_id, '_plpm_bibtex_key', true );
    return $key ? $key : 'paper' . $post_id;
}

/**
 * 保存用に整える。入れた文字は消さず、「<」を「&lt;」にする。plpm_plain() で、入れたとおりの文字に戻る。
 * 「&lt;」のような形で入れた文字も同じ形に戻せるように、その「&」は「&amp;」にしておく。
 */
function plpm_sanitize_plain( $value, $multiline = false ) {
    if ( ! is_scalar( $value ) ) {
        return '';
    }
    $value = wp_check_invalid_utf8( (string) $value );
    if ( ! $multiline ) {
        $value = preg_replace( '/[\r\n\t ]+/', ' ', $value );
    }
    $value = preg_replace( '/&(?=#?[a-z0-9]+;)/i', '&amp;', trim( $value ) );
    return plpm_encode_4byte( str_replace( '<', '&lt;', $value ) );
}

/**
 * 題名の文字。WordPress の題名に使える飾りのタグ（<em>〜</em> など、閉じてあるもの）だけを外す。
 */
function plpm_get_plain_title( $post ) {
    $title = preg_replace( '#<br\s*/?>#i', ' ', $post->post_title );
    do {
        $title = preg_replace( '#<(em|i|strong|b|sub|sup|span|small|mark|code|cite|u|s)(?:\s[^<>]*)?>(.*?)</\1>#is', '$2', $title, -1, $count );
    } while ( $count );
    return plpm_plain( trim( preg_replace( '/[\r\n\t ]+/', ' ', $title ) ) );
}

/**
 * 絵文字や「𠮷」などの 4 バイトの文字を、保存できないデータベース（utf8mb3）では「&#x20bb7;」の形にする。
 */
function plpm_encode_4byte( $value ) {
    global $wpdb;
    if ( ! in_array( $wpdb->get_col_charset( $wpdb->postmeta, 'meta_value' ), array( 'utf8', 'utf8mb3' ), true ) ) {
        return $value;
    }
    return preg_replace_callback( '/[\x{10000}-\x{10FFFF}]/u', function ( $m ) {
        return '&#x' . dechex( mb_ord( $m[0], 'UTF-8' ) ) . ';';
    }, $value );
}

/**
 * 保存した値を、画面・ファイルに書く前の文字に戻す（「&lt;」→「<」、「&#x20bb7;」→「𠮷」）。
 */
function plpm_plain( $value ) {
    $value = preg_replace_callback( '/&#x([2-9a-f][0-9a-f]{3}|[1-9a-f][0-9a-f]{4}|10[0-9a-f]{4});/i', function ( $m ) {
        $char = mb_chr( hexdec( $m[1] ), 'UTF-8' );
        return $char === false ? $m[0] : $char;
    }, (string) $value );
    return wp_specialchars_decode( $value, ENT_QUOTES );
}

/**
 * 論文の値を HTML に出すときのエスケープ。esc_html() は、「&lt;」の形で入れた文字をそのまま通し、「<」に見せてしまうので、こちらを使う。
 */
function plpm_esc( $text ) {
    return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

/**
 * DOI を整える。「https://doi.org/」や「doi:」が付いていれば外す。
 */
function plpm_sanitize_doi( $value ) {
    $value = preg_replace( '/\s+/u', '', plpm_sanitize_plain( $value ) );
    return (string) preg_replace( '#^(?:https?://(?:dx\.)?doi\.org/|doi:)#i', '', $value );
}

/**
 * http・https の URL だけを受け付ける。日本語を含むファイル名もそのまま使える。
 * 整えると別の URL に変わってしまうもの（打ち間違い）は、受け付けない。
 */
function plpm_sanitize_http_url( $value ) {
    $value = is_scalar( $value ) ? trim( (string) $value ) : '';
    // ホスト名は、文字・数字・ハイフンを「.」でつないだ形（日本語のドメインも通す）か、[ ] で囲んだ IPv6
    $label = '[\p{L}\p{N}](?:[\p{L}\p{M}\p{N}_-]*[\p{L}\p{M}\p{N}])?';
    if ( ! preg_match( '#^(https?://(' . $label . '(?:\.' . $label . ')*\.?|\[([0-9a-f:.]+)\])(?::(\d+))?)([/?\#].*)?$#iu', $value, $m ) ) {
        return '';
    }
    $m += array_fill( 0, 6, '' );
    if ( $m[4] !== '' && (int) $m[4] > 65535 ) {
        return '';
    }
    // 数字で終わるホスト名は、IP アドレスとして正しいものだけ
    if ( $m[3] !== '' ? ! filter_var( $m[3], FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) : preg_match( '/(?:^|\.)\d+\.?$/', $m[2] ) && ! filter_var( $m[2], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
        return '';
    }
    // WordPress が消してしまう文字（空白・{ }・" など）は、先に「%7B」の形にする
    $path = preg_replace_callback( '/[^a-z0-9\-~+_.?#=!&;,\/:%@$|*\'()\x80-\xff]/i', function ( $c ) {
        return rawurlencode( $c[0] );
    }, $m[5] );
    $url  = esc_url_raw( $m[1] . $path, array( 'http', 'https' ) );
    return rawurldecode( $url ) === rawurldecode( $value ) ? $url : '';
}

/**
 * 引用形式の一覧（保存する値 => 画面に出す名前）。
 */
function plpm_get_citation_format_labels() {
    return array(
        'bibtex'         => 'BibTeX',
        'ris'            => 'RIS',
        'redif'          => 'ReDIF',
        'html_basic'     => 'HTML',
        'html_abstract'  => 'HTML + Abstract',
        'plain_basic'    => 'Plain Text',
        'plain_abstract' => 'Plain Text + Abstract',
        'json'           => 'JSON',
        'apa'            => 'APA Style',
        'mla'            => 'MLA Style',
        'chicago'        => 'Chicago Style',
        'ieee'           => 'IEEE Style',
    );
}

/**
 * 表示する引用形式。設定が無ければ全部。
 */
function plpm_get_enabled_citation_formats() {
    $all     = array_keys( plpm_get_citation_format_labels() );
    $enabled = plpm_get_option( 'citation_formats', $all );
    return is_array( $enabled ) ? array_values( array_intersect( $all, $enabled ) ) : $all;
}

/**
 * 一覧ページの題名。空なら既定の名前。
 */
function plpm_get_list_page_title() {
    $title = trim( plpm_plain( plpm_get_option( 'list_page_title', '' ) ) );
    return $title === '' ? __( '投稿論文一覧', PLPM_TEXT_DOMAIN ) : $title;
}

/**
 * デザインテーマの一覧。
 */
function plpm_get_design_themes() {
    return array(
        'default' => array(
            'name'        => __( 'デフォルト（ブルー）', PLPM_TEXT_DOMAIN ),
            'description' => __( '清潔感のあるブルー系テーマ', PLPM_TEXT_DOMAIN ),
            'colors'      => array( 'primary_color' => '#007cba', 'secondary_color' => '#f8f9fa', 'border_color' => '#ddd', 'bg_color' => '#ffffff', 'text_color' => '#333333', 'accent_color' => '#0073aa', 'link_color' => '#0073aa', 'on_link_color' => '#ffffff' ),
        ),
        'orange'  => array(
            'name'        => __( 'オレンジテーマ', PLPM_TEXT_DOMAIN ),
            'description' => __( '暖かみのあるオレンジ系テーマ', PLPM_TEXT_DOMAIN ),
            'colors'      => array( 'primary_color' => '#ff6600', 'secondary_color' => '#fff7f0', 'border_color' => '#ffcc99', 'bg_color' => '#ffffff', 'text_color' => '#333333', 'accent_color' => '#e55a00', 'link_color' => '#b84300', 'on_link_color' => '#ffffff' ),
        ),
        'green'   => array(
            'name'        => __( 'グリーンテーマ', PLPM_TEXT_DOMAIN ),
            'description' => __( '自然をイメージしたグリーン系テーマ', PLPM_TEXT_DOMAIN ),
            'colors'      => array( 'primary_color' => '#28a745', 'secondary_color' => '#f8fff8', 'border_color' => '#c3e6cb', 'bg_color' => '#ffffff', 'text_color' => '#333333', 'accent_color' => '#1e7e34', 'link_color' => '#1e7e34', 'on_link_color' => '#ffffff' ),
        ),
        'purple'  => array(
            'name'        => __( 'パープルテーマ', PLPM_TEXT_DOMAIN ),
            'description' => __( '上品で知的なパープル系テーマ', PLPM_TEXT_DOMAIN ),
            'colors'      => array( 'primary_color' => '#6f42c1', 'secondary_color' => '#f8f6ff', 'border_color' => '#d1c4e9', 'bg_color' => '#ffffff', 'text_color' => '#333333', 'accent_color' => '#5a32a3', 'link_color' => '#6f42c1', 'on_link_color' => '#ffffff' ),
        ),
        'dark'    => array(
            'name'        => __( 'ダークテーマ', PLPM_TEXT_DOMAIN ),
            'description' => __( 'モダンなダーク系テーマ（高コントラスト）', PLPM_TEXT_DOMAIN ),
            'colors'      => array( 'primary_color' => '#66d9ff', 'secondary_color' => '#2d3748', 'border_color' => '#4a5568', 'bg_color' => '#1a202c', 'text_color' => '#ffffff', 'accent_color' => '#ffd700', 'link_color' => '#66d9ff', 'on_link_color' => '#1a202c' ),
        ),
    );
}

/**
 * テーマの色。無い名前なら既定のテーマの色。
 */
function plpm_get_theme_colors( $theme_key ) {
    $themes = plpm_get_design_themes();
    return isset( $themes[ $theme_key ] ) ? $themes[ $theme_key ]['colors'] : $themes['default']['colors'];
}
