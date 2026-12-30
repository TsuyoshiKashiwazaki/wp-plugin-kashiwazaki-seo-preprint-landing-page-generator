<?php
/**
 * /paper/ 以下の URL を、WordPress のリライトルールとテンプレート処理で表示する。
 * 実際のフォルダやファイルは作らない。
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * このプラグインの URL の決まり（正規表現 => 行き先）
 */
function plpm_get_rewrite_rules() {
    return array(
        '^paper/paper-sitemap\.xml$'  => 'index.php?plpm_page_type=sitemap',
        '^paper/([0-9]+)\.pdf/?$'     => 'index.php?plpm_page_type=pdf_redirect&plpm_post_id=$matches[1]',
        '^paper/([0-9]+)\.html/?$'    => 'index.php?plpm_page_type=legacy_redirect&plpm_post_id=$matches[1]',
        '^paper/([0-9]+)/?$'          => 'index.php?plpm_page_type=single&plpm_post_id=$matches[1]',
        '^paper/?$'                   => 'index.php?plpm_page_type=list',
    );
}

function plpm_add_dynamic_rewrite_rules() {
    foreach ( plpm_get_rewrite_rules() as $regex => $query ) {
        add_rewrite_rule( $regex, $query, 'top' );
    }
}

/**
 * カスタムクエリ変数を追加
 */
function plpm_add_query_vars( $vars ) {
    $vars[] = 'plpm_page_type';
    $vars[] = 'plpm_post_id';
    return $vars;
}

/**
 * いま見ている人が、この論文の中身を見てよいか。
 * 公開済みで必須項目がそろっていれば、だれでも見てよい。それ以外は、編集できる人だけ。
 */
function plpm_can_view_paper( $post ) {
    if ( ! $post || $post->post_type !== 'preprint_page' || in_array( $post->post_status, array( 'trash', 'auto-draft' ), true ) ) {
        return false;
    }
    return plpm_is_public_paper( $post ) || current_user_can( 'edit_post', $post->ID );
}

/**
 * ほかのプラグインの転送のフィルターを通さずに転送する
 */
function plpm_redirect( $url, $status ) {
    if ( $status === 301 ) {
        // PDF を差し替えたときに、前の転送先をブラウザが覚え続けないようにする
        header( 'Cache-Control: no-cache' );
    } else {
        nocache_headers();
    }
    header( 'Location: ' . wp_sanitize_redirect( $url ), true, $status );
    header( 'X-Redirect-By: PLPM' );
    exit;
}

/**
 * /paper/{ID}.pdf と /paper/{ID}.html の転送。転送できないものは、そのまま通して 404 にする。
 */
function plpm_handle_parse_request_redirects( $wp ) {
    $page_type = isset( $wp->query_vars['plpm_page_type'] ) ? $wp->query_vars['plpm_page_type'] : '';
    if ( ! in_array( $page_type, array( 'pdf_redirect', 'legacy_redirect' ), true ) || empty( $wp->query_vars['plpm_post_id'] ) ) {
        return;
    }
    $post = get_post( absint( $wp->query_vars['plpm_post_id'] ) );
    if ( ! plpm_can_view_paper( $post ) ) {
        return;
    }
    $page_url  = home_url( '/paper/' . $post->ID . '/' );
    $is_public = plpm_is_public_paper( $post );
    if ( $page_type === 'legacy_redirect' ) {
        plpm_redirect( $page_url, $is_public ? 301 : 302 );
    }
    $pdf_url = plpm_get_actual_pdf_url( $post->ID );
    if ( $pdf_url === '' || post_password_required( $post ) ) {
        plpm_redirect( $page_url, 302 );
    }
    plpm_redirect( $pdf_url, $is_public && $post->post_password === '' ? 301 : 302 );
}

/**
 * 見つからないページとして返す。表示は、テーマの 404 のページに任せる。
 */
function plpm_set_404() {
    global $wp_query;
    $wp_query->set_404();
    status_header( 404 );
    nocache_headers();
}

/**
 * サイトの検索とフィードに、必須項目が足りない論文を出さない。
 * テーマなどが決めた検索の範囲は変えず、そこから除くだけにする。
 */
function plpm_limit_search_and_feed( $query ) {
    if ( is_admin() || ! ( $query->is_search() || $query->is_feed() ) ) {
        return;
    }
    if ( $query->is_main_query() && isset( $_GET['post_type'] ) && $_GET['post_type'] === 'preprint_page' ) {
        // WordPress は、この投稿タイプの指定を捨てる。入れ直して、論文だけの検索にする
        $query->set( 'post_type', 'preprint_page' );
        $query->set( 'has_password', false );
    }
    $hidden = plpm_get_incomplete_paper_ids();
    $only   = $query->get( 'post__in' );
    if ( $only ) {
        // post__in があると、post__not_in は使われない
        $only = array_diff( (array) $only, $hidden );
        $query->set( 'post__in', $only ? $only : array( 0 ) );
    } else {
        $query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in' ), $hidden ) );
    }
}
add_action( 'pre_get_posts', 'plpm_limit_search_and_feed' );

/**
 * テンプレートリダイレクト処理
 */
function plpm_template_redirect() {
    // クエリ形式のアクセス（例: ?post_type=preprint_page&p=19836）を /paper/19836/ へ転送
    // 検索とフィードは、WordPress の表示に任せる（plpm_limit_search_and_feed）
    if ( isset( $_GET['post_type'] ) && $_GET['post_type'] === 'preprint_page' && ! isset( $_GET['s'] ) && ! is_feed() ) {
        $post_id = isset( $_GET['p'] ) ? absint( $_GET['p'] ) : 0;
        // アクセス解析の印など、ほかの指定は残す
        $rest = array_diff_key( wp_unslash( $_GET ), array_flip( array( 'post_type', 'p', 'plpm_page_type', 'plpm_post_id' ) ) );
        $rest = $rest ? '?' . http_build_query( $rest ) : '';
        if ( ! $post_id ) {
            wp_redirect( home_url( '/paper/' ) . $rest, 301 );
            exit;
        }
        $post = get_post( $post_id );
        if ( $post && $post->post_type === 'preprint_page' ) {
            wp_redirect( home_url( '/paper/' . $post_id . '/' ) . $rest, $post->post_status === 'publish' ? 301 : 302 );
            exit;
        }
        plpm_set_404();
        return;
    }

    switch ( get_query_var( 'plpm_page_type' ) ) {
        case 'list':
            plpm_display_list_page();
            exit;

        case 'single':
            $post = get_post( absint( get_query_var( 'plpm_post_id' ) ) );
            if ( ! plpm_can_view_paper( $post ) ) {
                plpm_set_404();
                return;
            }
            plpm_display_single_page( $post );
            exit;

        case 'sitemap':
            plpm_display_sitemap();
            exit;

        case 'pdf_redirect':
        case 'legacy_redirect':
            plpm_set_404();
            return;
    }

    // URL の決まりがまだ登録されていないときも、サイトマップだけは返す
    $path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
    if ( $path && $path === wp_parse_url( home_url( '/paper/' . PLPM_SITEMAP_FILENAME ), PHP_URL_PATH ) ) {
        plpm_display_sitemap();
        exit;
    }
}

/**
 * ブロックテーマのヘッダーかフッター。サイトエディターでテンプレートに選んだ部品を使う。
 */
function plpm_get_block_theme_part( $area ) {
    foreach ( array( 'page', 'singular', 'index' ) as $slug ) {
        $template = get_block_template( get_stylesheet() . '//' . $slug );
        if ( $template ) {
            $part = plpm_find_block_theme_part( parse_blocks( $template->content ), $area );
            if ( $part ) {
                return render_block( $part );
            }
            break;
        }
    }
    ob_start();
    $area === 'header' ? block_header_area() : block_footer_area();
    return sprintf( '<%1$s class="wp-block-template-part">%2$s</%1$s>', $area, ob_get_clean() );
}

function plpm_find_block_theme_part( array $blocks, $area ) {
    foreach ( $blocks as $block ) {
        if ( $block['blockName'] === 'core/template-part' && ! empty( $block['attrs']['slug'] ) ) {
            $theme = isset( $block['attrs']['theme'] ) ? $block['attrs']['theme'] : get_stylesheet();
            $part  = get_block_template( $theme . '//' . $block['attrs']['slug'], 'wp_template_part' );
            if ( $part && $part->area === $area ) {
                return $block;
            }
        }
        $found = plpm_find_block_theme_part( $block['innerBlocks'], $area );
        if ( $found ) {
            return $found;
        }
    }
    return null;
}

/**
 * テーマのヘッダー。ブロックテーマには header.php が無いので、テーマの「ヘッダー」の部品を使う。
 */
function plpm_get_header() {
    if ( ! function_exists( 'wp_is_block_theme' ) || ! wp_is_block_theme() ) {
        get_header();
        return;
    }
    // ブロックの CSS と JavaScript を head に出すため、部品を先に組み立てる
    $header = plpm_get_block_theme_part( 'header' );
    $GLOBALS['plpm_block_footer'] = plpm_get_block_theme_part( 'footer' );
    ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?php echo wp_get_document_title(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></title>
    <?php
    remove_action( 'wp_head', '_wp_render_title_tag', 1 ); // 題名は、すぐ上で出した
    wp_head();
    ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
<?php echo $header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

    <?php
}

/**
 * テーマのフッター
 */
function plpm_get_footer() {
    if ( ! isset( $GLOBALS['plpm_block_footer'] ) ) {
        get_footer();
        return;
    }
    echo $GLOBALS['plpm_block_footer'] . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    wp_footer();
    echo "\n</body>\n</html>";
}

/**
 * ほかの SEO プラグインの出力を止める（このページ専用の情報と重なるため）
 */
function plpm_disable_seo_plugins() {
    add_filter( 'wpseo_head', '__return_false', 999 );
    add_filter( 'rank_math/head', '__return_false', 999 );
    add_filter( 'aioseo_disable', '__return_true', 999 );
    add_filter( 'jetpack_enable_open_graph', '__return_false', 999 );
    // テーマが出す説明文とキーワード
    remove_action( 'wp_head', 'backbone_meta_description' );
    remove_action( 'wp_head', 'backbone_meta_keywords' );
}

/**
 * 構造化データを script タグにする
 */
function plpm_json_ld_script( array $data ) {
    return '<script type="application/ld+json">' . "\n"
        . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_PRETTY_PRINT )
        . "\n" . '</script>' . "\n";
}

/**
 * 説明文用に、改行を詰めて決まった長さで切る。切ったときだけ「...」を付ける。
 */
function plpm_shorten( $text, $length ) {
    $text = trim( preg_replace( '/\s+/u', ' ', $text ) );
    return mb_strlen( $text ) > $length ? mb_substr( $text, 0, $length ) . '...' : $text;
}

/**
 * 一覧ページを動的表示
 */
function plpm_display_list_page() {
    $title     = plpm_get_list_page_title();
    $set_query = function () use ( $title ) {
        global $wp_query;
        $post_type_obj               = get_post_type_object( 'preprint_page' );
        $post_type_obj->labels->name = $title; // パンくずリストのプラグインが使う名前
        $wp_query->is_404               = false;
        $wp_query->is_post_type_archive = true;
        $wp_query->is_archive           = true;
        $wp_query->is_home              = false;
        $wp_query->is_singular          = false;
        $wp_query->query_vars['post_type'] = 'preprint_page';
        $wp_query->queried_object       = $post_type_obj;
        $wp_query->queried_object_id    = null;
    };
    $set_query();
    status_header( 200 );
    add_action( 'wp_head', $set_query, -999 ); // パンくずリストプラグインより先に実行
    add_filter( 'wp_title', function () use ( $title ) {
        return $title;
    }, 999 );

    plpm_render_list_page_template();
}

/**
 * 個別ページを動的表示
 */
function plpm_display_single_page( $paper ) {
    global $wp_query, $post;

    $post = $paper;

    // グローバルクエリを個別ページとして設定（パンくずリスト対応）
    $wp_query->is_404            = false;
    $wp_query->is_singular       = true;
    $wp_query->is_single         = true;
    $wp_query->is_home           = false;
    $wp_query->is_archive        = false;
    $wp_query->queried_object    = $post;
    $wp_query->queried_object_id = $post->ID;
    $wp_query->post              = $post;
    $wp_query->posts             = array( $post );
    $wp_query->post_count        = 1;
    $wp_query->found_posts       = 1;
    status_header( 200 );

    setup_postdata( $post );

    $title = plpm_esc( plpm_get_plain_title( $post ) );
    foreach ( array( 'pre_get_document_title', 'wp_title' ) as $hook ) {
        add_filter( $hook, function () use ( $title ) {
            return $title;
        }, 999 );
    }

    if ( ! plpm_is_public_paper( $post ) || $post->post_password !== '' ) {
        // 下書きとパスワード付きは、検索結果にもキャッシュにも残さない
        nocache_headers();
        add_filter( 'wp_robots', 'wp_robots_no_robots' );
        if ( function_exists( 'wp_robots_sensitive_page' ) ) {
            add_filter( 'wp_robots', 'wp_robots_sensitive_page' );
        }
    }

    if ( post_password_required( $post ) ) {
        plpm_render_password_page( $post );
        return;
    }
    plpm_render_single_page_template( $post );
}

/**
 * パスワードの入力画面。論文の中身は出さない。
 */
function plpm_render_password_page( $post ) {
    plpm_disable_seo_plugins();
    remove_action( 'wp_head', 'rel_canonical' );
    add_action( 'wp_head', 'plpm_print_single_page_style', 999 );
    plpm_get_header();
    echo '<div class="plpm-single-page-container container"><main>';
    echo '<h1>' . plpm_esc( plpm_get_plain_title( $post ) ) . '</h1>';
    echo get_the_password_form( $post ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo '</main></div>';
    plpm_get_footer();
}

function plpm_print_single_page_style() {
    echo '<style>' . "\n" . plpm_get_dynamic_css() . "\n" . plpm_get_single_page_custom_css() . "\n" . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

function plpm_print_list_page_style() {
    echo '<style>' . "\n" . plpm_get_dynamic_css() . "\n" . plpm_get_list_page_custom_css() . "\n" . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * 一覧ページテンプレートをレンダリング（WordPressテーマ統合版）
 */
function plpm_render_list_page_template() {
    $list_url    = home_url( '/paper/' );
    $site_name   = get_bloginfo( 'name' );
    $title       = plpm_get_list_page_title();
    /* translators: 1: 一覧の題名 2: サイトの名前 */
    $description = sprintf( __( '%1$s - 公開された論文とプレプリント by %2$s.', PLPM_TEXT_DOMAIN ), $title, $site_name );
    $items_html  = '';
    $elements    = array();

    foreach ( plpm_get_listed_papers() as $index => $paper ) {
        $data = plpm_gather_preprint_data( $paper->ID );
        $url  = $data['output_file_url'];

        $items_html .= '<div class="preprint-item">';
        $items_html .= '<h2><a href="' . esc_url( $url ) . '">' . plpm_esc( $data['title'] ) . '</a></h2>';

        $line = array();
        if ( plpm_get_option( 'show_author_info', 1 ) ) {
            $line[] = '<strong>' . esc_html( count( $data['author_names'] ) > 1 ? __( 'Authors:', PLPM_TEXT_DOMAIN ) : __( 'Author:', PLPM_TEXT_DOMAIN ) ) . '</strong> ' . plpm_esc( plpm_join_author_names( $data['author_names'] ) );
        }
        if ( $data['doi'] ) {
            $line[] = '<strong>' . esc_html__( 'DOI:', PLPM_TEXT_DOMAIN ) . '</strong> <a href="' . esc_url( plpm_get_doi_url( $data['doi'] ) ) . '" target="_blank" rel="noopener noreferrer">' . plpm_esc( $data['doi'] ) . '</a>';
        }
        if ( $line ) {
            $items_html .= '<p class="author-info">' . implode( ' | ', $line ) . '</p>';
        }

        $line = array( '<strong>' . esc_html__( 'Published Date:', PLPM_TEXT_DOMAIN ) . '</strong> ' . plpm_esc( $data['pub_date_raw'] ) );
        if ( $data['modified_date_raw'] ) {
            $line[] = '<strong>' . esc_html__( 'Modified Date:', PLPM_TEXT_DOMAIN ) . '</strong> ' . plpm_esc( $data['modified_date_raw'] );
        }
        $line[]      = '<strong>' . esc_html__( 'Publisher:', PLPM_TEXT_DOMAIN ) . '</strong> ' . plpm_esc( $data['publisher'] );
        $line[]      = '<strong>' . esc_html__( 'Version:', PLPM_TEXT_DOMAIN ) . '</strong> ' . plpm_esc( $data['version'] );
        $items_html .= '<p class="pub-info">' . implode( ' | ', $line ) . '</p>';
        $items_html .= '<p class="abstract-excerpt">' . plpm_esc( plpm_shorten( $data['abstract'], 200 ) ) . '</p>';
        $items_html .= '<p class="links"><a href="' . esc_url( $url ) . '">' . esc_html__( 'View Landing Page', PLPM_TEXT_DOMAIN ) . '</a>';
        $items_html .= ' | <a href="' . esc_url( $data['pdf_url'] ) . '" download="' . plpm_esc( $paper->ID . '-' . $data['title'] . '.pdf' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Download PDF', PLPM_TEXT_DOMAIN ) . '</a></p>';
        $items_html .= '</div>';

        $elements[] = array(
            '@type'    => 'ListItem',
            'position' => $index + 1,
            'item'     => plpm_get_json_ld_for_paper( $data ),
        );
    }
    if ( ! $elements ) {
        $items_html = '<p>' . esc_html__( '公開中の論文はまだありません。', PLPM_TEXT_DOMAIN ) . '</p>';
    }

    $json_ld = array(
        '@context'    => 'https://schema.org',
        '@type'       => 'CollectionPage',
        'mainEntity'  => array(
            '@type'           => 'ItemList',
            'itemListElement' => $elements,
            'numberOfItems'   => count( $elements ),
        ),
        'name'        => $title . ' - ' . plpm_plain( $site_name ),
        'description' => plpm_plain( $description ),
        'url'         => $list_url,
        'publisher'   => array(
            '@type' => 'Organization',
            'name'  => plpm_plain( $site_name ),
            'url'   => home_url( '/' ),
        ),
    );

    plpm_disable_seo_plugins();
    add_action( 'wp_head', function () use ( $list_url, $description, $json_ld ) {
        echo '<meta name="description" content="' . plpm_esc( $description ) . '">' . "\n";
        echo '<link rel="canonical" href="' . esc_url( $list_url ) . '">' . "\n";
        echo plpm_json_ld_script( $json_ld ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        plpm_print_list_page_style();
    }, 1 );

    plpm_get_header();
    ?>

    <div class="plpm-list-page-container container">
        <header class="page-header">
            <?php
            // パンくずリストプラグインが有効な場合は表示
            if ( function_exists( 'kspb_display_breadcrumbs' ) ) {
                kspb_display_breadcrumbs();
            }
            ?>
            <h1><?php echo plpm_esc( $title ); ?></h1>
        </header>

        <main>
          <div class="paper-list">
            <?php echo $items_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
          </div>
        </main>
    </div>

    <?php
    plpm_get_footer();
}

/**
 * 言語コードを og:locale の形（ja_JP など）にする。地域が分からない言語は空。
 */
function plpm_get_og_locale( $language ) {
    if ( preg_match( '/^([a-z]{2,3})[-_]([a-z]{2})$/i', $language, $m ) ) {
        return strtolower( $m[1] ) . '_' . strtoupper( $m[2] );
    }
    $locales = array( 'ja' => 'ja_JP', 'en' => 'en_US' );
    $key     = strtolower( $language );
    return isset( $locales[ $key ] ) ? $locales[ $key ] : '';
}

/**
 * 論文ページの head に出す meta タグ
 */
function plpm_get_single_page_meta_tags( array $data ) {
    $summary = plpm_shorten( $data['abstract'], 100 );
    $page    = $data['output_file_url'];
    $authors = plpm_join_author_names( $data['author_names'] );
    // array( 属性, 名前, 値 )。値が空のものは出さない。
    $tags = array(
        array( 'name', 'description', plpm_shorten( $data['abstract'], 120 ) ),
        array( 'name', 'keywords', implode( ', ', array_filter( array( $data['keywords'], $authors, $data['publisher'], $data['is_preprint'] ? 'Preprint' : '' ) ) ) ),
        array( 'name', 'author', $authors . ', ' . $data['publisher'] ),
        array( 'name', 'citation_title', $data['title'] ),
    );
    // 著者は 1 人ごとに 1 つのタグ。所属は、その著者のすぐ後ろに置く
    foreach ( $data['authors'] as $author ) {
        if ( $author['name'] === '' && count( $data['authors'] ) > 1 ) {
            continue;
        }
        $tags[] = array( 'name', 'citation_author', $author['name'] );
        $tags[] = array( 'name', 'citation_author_institution', $author['affiliation_name'] );
    }
    $tags = array_merge( $tags, array(
        array( 'name', 'citation_publication_date', $data['pub_date_scholar'] ),
        array( 'name', 'citation_publisher', $data['publisher'] ),
        array( 'name', 'citation_language', $data['language'] ),
        array( 'name', 'citation_keywords', $data['keywords'] ),
        array( 'name', 'citation_abstract_html_url', $page . '#abstract' ),
        array( 'name', 'citation_fulltext_html_url', $page ),
        array( 'name', 'citation_pdf_url', $data['pdf_url'] ),
        array( 'name', 'citation_year', $data['pub_year'] ),
    ) );
    foreach ( preg_split( '/\R/u', $data['references'] ) as $reference ) {
        $tags[] = array( 'name', 'citation_reference', trim( $reference ) );
    }
    $tags[] = array( 'name', 'citation_doi', $data['doi'] );
    $tags[] = array( 'name', 'DC.title', $data['title'] );
    foreach ( $data['author_names'] as $name ) {
        $tags[] = array( 'name', 'DC.creator', $name );
    }
    $tags = array_merge( $tags, array(
        array( 'name', 'DC.date', $data['pub_date_ymd'] ),
        array( 'name', 'DC.date.modified', $data['modified_date_ymd'] ),
        array( 'name', 'DC.publisher', $data['publisher'] ),
        array( 'name', 'DC.language', $data['language'] ),
        array( 'name', 'DC.description', $summary ),
        array( 'name', 'DC.rights', $data['license_name'] ),
        array( 'name', 'DC.type', $data['dc_type'] ),
        array( 'name', 'DC.format', 'text/html' ),
        array( 'name', 'DC.identifier', $page ),
        array( 'name', 'DC.identifier" scheme="DOI', $data['doi'] ),
        array( 'name', 'DC.subject', $data['keywords'] ),
        array( 'property', 'og:title', $data['title'] ),
        array( 'property', 'og:type', 'article' ),
        array( 'property', 'og:url', $page ),
        array( 'property', 'og:description', $summary ),
        array( 'property', 'og:site_name', $data['publisher'] ),
        array( 'property', 'og:locale', plpm_get_og_locale( $data['language'] ) ),
        array( 'property', 'og:image', $data['og_image_url'] ),
        array( 'property', 'article:published_time', $data['pub_date_iso8601'] ),
        array( 'property', 'article:modified_time', $data['modified_date_iso8601'] ),
        array( 'name', 'twitter:card', $data['og_image_url'] ? 'summary_large_image' : 'summary' ),
        array( 'name', 'twitter:title', $data['title'] ),
        array( 'name', 'twitter:description', $summary ),
        array( 'name', 'twitter:image', $data['og_image_url'] ),
        array( 'name', 'twitter:site', $data['twitter_site'] ),
        array( 'name', 'twitter:creator', $data['twitter_creator'] ),
    ) );

    $html = '';
    foreach ( $tags as $tag ) {
        if ( (string) $tag[2] !== '' ) {
            $html .= '<meta ' . $tag[0] . '="' . $tag[1] . '" content="' . plpm_esc( $tag[2] ) . '">' . "\n";
        }
    }
    return $html;
}

/**
 * 個別ページテンプレートをレンダリング
 */
function plpm_render_single_page_template( $post ) {
    $data      = plpm_gather_preprint_data( $post->ID );
    $is_public = plpm_is_public_paper( $post );

    // このページ専用のものと重なる、WordPress とテーマの出力を止める
    remove_action( 'wp_head', 'wp_generator' );
    remove_action( 'wp_head', 'wlwmanifest_link' );
    remove_action( 'wp_head', 'rsd_link' );
    remove_action( 'wp_head', 'wp_shortlink_wp_head' );
    remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head' );
    remove_action( 'wp_head', 'rel_canonical' );
    remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
    plpm_disable_seo_plugins();

    add_action( 'wp_head', function () use ( $data, $is_public ) {
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '<link rel="canonical" href="' . esc_url( $data['output_file_url'] ) . '">' . "\n";
        echo plpm_get_single_page_meta_tags( $data );
        if ( $is_public ) {
            echo plpm_json_ld_script( plpm_get_json_ld_for_paper( $data ) );
        }
        // phpcs:enable
    } );
    add_action( 'wp_head', 'plpm_print_single_page_style', 999 );

    if ( $data['pdf_url'] ) {
        wp_enqueue_script( 'plpm-pdf-viewer', PLPM_PLUGIN_URL . 'js/pdf-viewer.js', array(), filemtime( PLPM_PLUGIN_DIR . 'js/pdf-viewer.js' ), true );
    }

    plpm_get_header();

    // パンくずリストプラグインが有効な場合は表示
    if ( function_exists( 'kspb_display_breadcrumbs' ) ) {
        kspb_display_breadcrumbs();
    }

    // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
    echo '<div class="plpm-single-page-container container">' . "\n";
    if ( ! $is_public ) {
        echo plpm_get_preview_notice_html( $post );
    }
    echo '<header class="page-header">' . "\n";
    echo '<h1>' . plpm_esc( $data['title'] ) . '</h1>' . "\n";
    if ( plpm_get_option( 'show_author_info', 1 ) ) {
        echo plpm_generate_author_info_html_for_single_page( $data ) . "\n";
    }
    echo '</header>' . "\n";

    echo '<main>' . "\n";
    echo '<section id="abstract">' . "\n";
    echo '<h2>Abstract</h2>' . "\n";
    echo wpautop( plpm_esc( $data['abstract'] ) ) . "\n";
    echo '</section>' . "\n";

    echo plpm_generate_pdf_viewer_html_for_single_page( $data ) . "\n";

    echo '<section class="keywords">' . "\n";
    echo '<h2>Keywords</h2>' . "\n";
    echo '<p>' . plpm_esc( $data['keywords'] ) . '</p>' . "\n";
    echo '</section>' . "\n";

    $links = plpm_generate_citation_download_links_html( $data['bibtex_key'], plpm_generate_all_citation_formats( $data ) );
    if ( $links !== '' ) {
        echo '<section class="citation">' . "\n";
        echo '<h2>Citation Export</h2>' . "\n";
        echo '<div class="citation-downloads">' . "\n";
        echo '<h3>Download in other formats:</h3>' . "\n";
        echo $links . "\n";
        echo '</div>' . "\n";
        echo '</section>' . "\n";
    }

    echo plpm_generate_back_button_html( $data['list_page_url'] ) . "\n";
    echo '</main>' . "\n";
    echo '</div>' . "\n";
    // phpcs:enable

    plpm_get_footer();
}

/**
 * 公開していない論文を、編集できる人が開いたときの知らせ
 */
function plpm_get_preview_notice_html( $post ) {
    $missing = plpm_get_missing_fields( $post->ID );
    $text    = __( '確認用の表示です。ほかの人には、まだ見えません。', PLPM_TEXT_DOMAIN );
    if ( $missing ) {
        /* translators: %s: 足りない項目の名前 */
        $text .= ' ' . sprintf( __( '足りない項目: %s', PLPM_TEXT_DOMAIN ), implode( '、', $missing ) );
    }
    return '<p class="plpm-preview-notice">' . esc_html( $text ) . ' <a href="' . esc_url( get_edit_post_link( $post->ID, 'raw' ) ) . '">' . esc_html__( '編集画面に戻る', PLPM_TEXT_DOMAIN ) . '</a></p>' . "\n";
}

/**
 * 動的CSS変数を生成
 */
function plpm_get_dynamic_css() {
    $css = ':root {';
    foreach ( plpm_get_theme_colors( plpm_get_option( 'design_theme', 'default' ) ) as $key => $color ) {
        $css .= '--plpm-' . str_replace( array( '_color', '_' ), array( '', '-' ), $key ) . ': ' . $color . ';';
    }
    return $css . '}';
}

/**
 * 一覧と個別ページに共通の CSS
 */
function plpm_get_common_custom_css() {
    return '
        .plpm-list-page-container,
        .plpm-single-page-container {
            box-sizing: border-box;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background: var(--plpm-bg, #fff);
            color: var(--plpm-text, #333);
            overflow-wrap: break-word;
        }
        .plpm-list-page-container .page-header,
        .plpm-single-page-container .page-header {
            margin-bottom: 2em;
            padding-top: 15px; /* テーマが枠の余白を消しても、背景の端に題名が付かない */
        }
        .plpm-list-page-container h1,
        .plpm-single-page-container h1 {
            font-size: 1.8em;
            margin: 0 0 1em 0;
            color: var(--plpm-text, #333);
        }
    ';
}

/**
 * リストページ用のカスタムCSS
 */
function plpm_get_list_page_custom_css() {
    return plpm_get_common_custom_css() . '
        .plpm-list-page-container .preprint-item {
            background: var(--plpm-secondary, #f9f9f9);
            padding: 1.5em;
            margin: 1.5em 0;
            border: 1px solid var(--plpm-border, #ddd);
            color: var(--plpm-text, #333);
        }
        .plpm-list-page-container .preprint-item h2 {
            margin: 0 0 0.5em;
            padding: 0;
            border: 0;
            background: none;
            font-size: 1.3em;
            color: var(--plpm-text, #333);
        }
        .plpm-list-page-container .preprint-item a {
            color: var(--plpm-link, #0073aa);
            text-decoration: underline;
        }
        .plpm-list-page-container .preprint-item a:hover,
        .plpm-list-page-container .preprint-item a:focus {
            text-decoration: none;
        }
        .plpm-list-page-container .preprint-item .author-info,
        .plpm-list-page-container .preprint-item .pub-info {
            font-size: 0.9em;
            margin-bottom: 0.8em;
        }
        .plpm-list-page-container .preprint-item .abstract-excerpt {
            font-size: 0.95em;
            margin: 1em 0;
        }
    ';
}

/**
 * 個別ページ用のカスタムCSS
 */
function plpm_get_single_page_custom_css() {
    return plpm_get_common_custom_css() . '
        .plpm-single-page-container h2 {
            font-size: 1.4em;
            border-bottom: 1px solid var(--plpm-border, #ddd);
            padding-bottom: 0.2em;
            margin-top: 1.5em;
            margin-bottom: 0.5em;
            color: var(--plpm-text, #333);
        }
        .plpm-single-page-container h3 {
            color: var(--plpm-text, #333);
        }
        .plpm-single-page-container section {
            margin-bottom: 1.5em;
        }
        .plpm-preview-notice {
            margin: 0 0 1.5em;
            padding: 10px 15px;
            border: 1px solid #dba617;
            background: #fcf9e8;
            color: #1d2327;
        }
        .plpm-preview-notice a {
            color: #135e96;
        }
        .plpm-single-page-container .citation-downloads a,
        .plpm-single-page-container .back-button {
            display: inline-block;
            background-color: var(--plpm-secondary, #f9f9f9);
            color: var(--plpm-text, #333);
            padding: 8px 15px;
            text-decoration: none;
            border: 1px solid var(--plpm-border, #ddd);
            border-radius: 4px;
            font-size: 0.9em;
        }
        .plpm-single-page-container .citation-downloads a {
            margin: 0 0.5em 0.5em 0;
        }
        .plpm-single-page-container .back-button {
            margin-top: 1.5em;
        }
        .plpm-single-page-container .citation-downloads a:hover,
        .plpm-single-page-container .back-button:hover {
            background-color: var(--plpm-border, #e0e0e0);
        }

        /* PDF の表示 */
        .plpm-pdf-title {
            background: var(--plpm-secondary, #f8f9fa);
            border: 1px solid var(--plpm-border, #ddd);
            border-bottom: 0;
            padding: 10px;
            font-weight: bold;
        }
        .plpm-pdf-frame {
            box-sizing: border-box;
            height: 800px;
            max-height: 85vh;
            border: 1px solid var(--plpm-border, #ddd);
        }
        .plpm-pdf-frame iframe {
            display: block;
            width: 100%;
            height: 100%;
            border: 0;
        }
        .plpm-pdf-message {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 20px;
            height: 100%;
            margin: 0;
            padding: 20px;
            box-sizing: border-box;
            text-align: center;
        }
        .plpm-pdf-viewer-container [hidden] {
            display: none !important;
        }
        .plpm-pdf-controls {
            border: 1px solid var(--plpm-border, #ddd);
            border-bottom: 0;
            padding: 10px 10px 0;
            text-align: center;
        }
        .plpm-pdf-controls p {
            margin: 0 0 10px;
            font-size: 0.9em;
        }
        .plpm-pdf-btn {
            display: inline-block;
            box-sizing: border-box;
            padding: 10px 20px;
            margin: 0 5px 10px;
            border: 1px solid var(--plpm-border, #ccc);
            border-radius: 4px;
            background: var(--plpm-secondary, #f0f0f0);
            color: var(--plpm-text, #333);
            cursor: pointer;
            font: inherit;
            text-decoration: none;
        }
        .plpm-pdf-btn:hover {
            background: var(--plpm-border, #e0e0e0);
        }
        .plpm-single-page-container a.plpm-download-btn,
        .plpm-single-page-container a.plpm-download-btn:hover {
            background: var(--plpm-link, #0073aa);
            border-color: var(--plpm-link, #0073aa);
            color: var(--plpm-on-link, #fff);
        }
        .plpm-single-page-container a.plpm-download-btn:hover {
            text-decoration: underline;
        }
        .plpm-spinner-circle {
            width: 60px;
            height: 60px;
            border: 4px solid var(--plpm-border, #ddd);
            border-top-color: var(--plpm-primary, #0073aa);
            border-radius: 50%;
            animation: plpm-spin 0.8s linear infinite;
        }
        @keyframes plpm-spin {
            to { transform: rotate(360deg); }
        }
        @media (prefers-reduced-motion: reduce) {
            .plpm-spinner-circle { animation: none; }
        }

        /* 著者情報 */
        .plpm-author-info-box {
            background: var(--plpm-secondary, #f9f9f9);
            border: 1px solid var(--plpm-border, #ddd);
            padding: 1.5em;
            margin: 1.5em 0;
        }
        .plpm-author-info-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            gap: 1em;
        }
        .plpm-info-column {
            display: flex;
            flex-direction: column;
            gap: 0.8em;
        }
        .plpm-info-item {
            position: relative;
            display: flex;
            align-items: baseline;
            line-height: 1.6;
        }
        .plpm-info-label {
            flex-shrink: 0;
            min-width: 100px;
            margin-right: 0.5em;
            font-weight: 600;
        }
        .plpm-info-value {
            min-width: 0;
            overflow-wrap: anywhere;
        }
        .plpm-info-value a {
            color: var(--plpm-link, #0073aa);
            text-decoration: underline;
        }
        .plpm-affiliation-authors {
            display: inline-block;
        }
        .plpm-info-value a:hover {
            text-decoration: none;
        }
        .plpm-tooltip {
            display: inline-block;
            width: 16px;
            height: 16px;
            margin-left: 4px;
            border-radius: 50%;
            background: var(--plpm-link, #0073aa);
            color: var(--plpm-on-link, #fff);
            font-size: 12px;
            font-weight: bold;
            line-height: 16px;
            text-align: center;
            cursor: help;
        }
        .plpm-tooltip:hover::after,
        .plpm-tooltip:focus::after {
            content: attr(data-tooltip);
            position: absolute;
            bottom: calc(100% + 4px);
            left: 0;
            z-index: 1000;
            box-sizing: border-box;
            width: max-content;
            max-width: 100%;
            padding: 8px 12px;
            background: #1d2327;
            color: #fff;
            font-size: 13px;
            font-weight: normal;
            line-height: 1.5;
            text-align: left;
            white-space: normal;
        }
        @media (max-width: 768px) {
            .plpm-author-info-grid {
                grid-template-columns: minmax(0, 1fr);
            }
        }
        @media (max-width: 600px) {
            .plpm-pdf-btn {
                display: block;
                width: 100%;
                max-width: 300px;
                margin: 0 auto 10px;
            }
        }
    ';
}

/**
 * サイトマップに載せる URL（一覧と、開ける論文）
 */
function plpm_get_sitemap_entries() {
    // 一覧の更新日時は書かない（論文を下げたときや、題名の設定を変えたときの日時が残っていないため）
    $entries = array( array( 'loc' => home_url( '/paper/' ) ) );
    foreach ( plpm_get_listed_papers() as $paper ) {
        $entries[] = array(
            'loc'     => home_url( '/paper/' . $paper->ID . '/' ),
            // 予約して公開した論文は、更新日時が公開日時より前になることがある
            'lastmod' => max( get_post_modified_time( 'c', true, $paper->ID ), get_post_time( 'c', true, $paper->ID ) ),
        );
    }
    return $entries;
}

/**
 * サイトマップを動的に表示
 */
function plpm_display_sitemap() {
    if ( ! plpm_get_option( 'enable_sitemap', 1 ) ) {
        status_header( 404 );
        return;
    }

    // XML の宣言より前に、ほかの出力が混ざらないようにする
    while ( ob_get_level() && ob_end_clean() ) {
        continue;
    }

    status_header( 200 );
    header( 'Content-Type: application/xml; charset=utf-8' );
    header( 'X-Robots-Tag: noindex' );

    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ( plpm_get_sitemap_entries() as $entry ) {
        echo '  <url>' . "\n" . '    <loc>' . esc_url( $entry['loc'] ) . '</loc>' . "\n";
        if ( isset( $entry['lastmod'] ) ) {
            echo '    <lastmod>' . esc_html( $entry['lastmod'] ) . '</lastmod>' . "\n";
        }
        echo '  </url>' . "\n";
    }
    echo '</urlset>';
}
