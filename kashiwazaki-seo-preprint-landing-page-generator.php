<?php
/**
 * Plugin Name: Kashiwazaki SEO Preprint Landing Page Generator
 * Plugin URI: https://www.tsuyoshikashiwazaki.jp
 * Description: Generates SEO-optimized dynamic landing pages for academic preprints via WordPress rewrite rules (NO static files)
 * Version: 1.0.2
 * Requires at least: 5.5
 * Requires PHP: 7.4
 * Author: 柏崎剛 (Tsuyoshi Kashiwazaki)
 * Author URI: https://www.tsuyoshikashiwazaki.jp/profile/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: kashiwazaki-preprint-landing-generator
 *
 * /paper/ 以下の URL は、WordPress のリライトルールとテンプレート処理だけで表示する。
 * 実際のフォルダやファイル（/paper/ フォルダ・HTML・サイトマップ）は作らない。
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'PLPM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PLPM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'PLPM_PAPER_DIR', ABSPATH . 'paper/' );
define( 'PLPM_TEXT_DOMAIN', 'kashiwazaki-preprint-landing-generator' );
define( 'PLPM_SITEMAP_FILENAME', 'paper-sitemap.xml' );

require_once PLPM_PLUGIN_DIR . 'includes/helpers.php';
require_once PLPM_PLUGIN_DIR . 'includes/cpt-preprint.php';
require_once PLPM_PLUGIN_DIR . 'includes/metabox-preprint.php';
require_once PLPM_PLUGIN_DIR . 'includes/html-data-collector.php';
require_once PLPM_PLUGIN_DIR . 'includes/html-parts-generator.php';
require_once PLPM_PLUGIN_DIR . 'includes/citation-generator.php';
require_once PLPM_PLUGIN_DIR . 'includes/json-ld-generator.php';
require_once PLPM_PLUGIN_DIR . 'includes/file-deletion.php';
require_once PLPM_PLUGIN_DIR . 'includes/admin-columns.php';
require_once PLPM_PLUGIN_DIR . 'includes/activation.php';
require_once PLPM_PLUGIN_DIR . 'includes/sitemap-generator.php';
require_once PLPM_PLUGIN_DIR . 'includes/dynamic-template-handler.php';
require_once PLPM_PLUGIN_DIR . 'includes/admin-settings.php';

/**
 * プラグインオプションを取得する関数
 */
function plpm_get_option($option_name, $default = null) {
    return get_option('plpm_' . $option_name, $default);
}

register_activation_hook( __FILE__, 'plpm_activate' );
register_deactivation_hook( __FILE__, 'plpm_deactivate' );
register_uninstall_hook( __FILE__, 'plpm_uninstall' );

add_action( 'init', 'plpm_register_preprint_post_type' );
add_action( 'init', 'plpm_add_dynamic_rewrite_rules' );
add_action( 'admin_init', 'plpm_maybe_flush_rewrite_rules' );
add_filter( 'query_vars', 'plpm_add_query_vars' );
// PDF と旧 URL の転送を最優先で処理する（ほかのプラグインの転送より先）
add_action( 'parse_request', 'plpm_handle_parse_request_redirects', -99999 );
add_action( 'template_redirect', 'plpm_template_redirect', -99999 );

add_action( 'add_meta_boxes_preprint_page', 'plpm_add_meta_boxes' );
add_action( 'save_post_preprint_page', 'plpm_save_meta_box_data', 20 );
add_action( 'before_delete_post', 'plpm_delete_associated_files' );

// preprint_page の投稿URLを /paper/{ID}/ 形式に変換
add_filter( 'post_type_link', 'plpm_preprint_post_type_link', 10, 2 );
function plpm_preprint_post_type_link( $post_link, $post ) {
    if ( $post->post_type === 'preprint_page' && $post->post_status === 'publish' ) {
        return home_url( '/paper/' . $post->ID . '/' );
    }
    return $post_link;
}

add_filter( 'manage_preprint_page_posts_columns', 'plpm_add_admin_columns' );
add_action( 'manage_preprint_page_posts_custom_column', 'plpm_custom_column_content', 10, 2 );

// パンくずリストプラグイン対応：/paper/ の title を提供
add_filter('document_title_parts', 'plpm_set_archive_title', 20);
function plpm_set_archive_title($title_parts) {
    if (get_query_var('plpm_page_type') === 'list') {
        return array( 'title' => plpm_get_list_page_title(), 'site' => get_bloginfo( 'name' ) );
    }
    return $title_parts;
}

add_filter( 'post_updated_messages', 'plpm_custom_post_updated_messages' );

// プラグイン一覧に「設定」のリンクを出す
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'plpm_plugin_action_links' );
function plpm_plugin_action_links( $links ) {
    array_unshift( $links, '<a href="' . esc_url( admin_url( 'edit.php?post_type=preprint_page&page=plpm-basic-settings' ) ) . '">' . esc_html__( '設定', PLPM_TEXT_DOMAIN ) . '</a>' );
    return $links;
}

function plpm_admin_scripts($hook_suffix) {
    $screen = get_current_screen();
    if ( $screen && $screen->post_type === 'preprint_page' && ( $hook_suffix === 'post.php' || $hook_suffix === 'post-new.php' ) ) {
        wp_enqueue_media();
        wp_enqueue_script(
            'plpm-media-uploader',
            PLPM_PLUGIN_URL . 'js/media-uploader.js',
            ['jquery'],
            filemtime(PLPM_PLUGIN_DIR . 'js/media-uploader.js'),
            true
        );
        wp_localize_script(
            'plpm-media-uploader',
            'plpm_media_vars',
            [
                'modalTitle'  => __( 'PDF を選ぶ', PLPM_TEXT_DOMAIN ),
                'modalButton' => __( 'この PDF を使う', PLPM_TEXT_DOMAIN ),
                'clearButton' => __( 'PDF を外す', PLPM_TEXT_DOMAIN ),
            ]
        );
        wp_enqueue_script(
            'plpm-coauthors',
            PLPM_PLUGIN_URL . 'js/coauthors.js',
            ['jquery'],
            filemtime(PLPM_PLUGIN_DIR . 'js/coauthors.js'),
            true
        );
        wp_localize_script(
            'plpm-coauthors',
            'plpm_coauthor_vars',
            [
                /* translators: %s: 何人目の著者か */
                'title'         => __( '%s 人目の著者', PLPM_TEXT_DOMAIN ),
                'confirmRemove' => __( 'この著者を削除しますか？ 入力した内容は、「更新」または「公開」を押したときに消えます。', PLPM_TEXT_DOMAIN ),
            ]
        );
    }
}
add_action('admin_enqueue_scripts', 'plpm_admin_scripts');

/**
 * このプラグインの URL の決まりが登録されていないときだけ、作り直す。
 */
function plpm_maybe_flush_rewrite_rules() {
    if ( ! get_option( 'permalink_structure' ) ) {
        return; // パーマリンクが「基本」のときは、URL の決まりを使えない
    }
    $rules = get_option( 'rewrite_rules' );
    foreach ( plpm_get_rewrite_rules() as $regex => $query ) {
        if ( ! is_array( $rules ) || ! isset( $rules[ $regex ] ) || $rules[ $regex ] !== $query ) {
            flush_rewrite_rules( false );
            return;
        }
    }
}

/**
 * パーマリンクが「基本」のままだと /paper/ が開けないことを知らせる。
 */
function plpm_permalink_notice() {
    $screen = get_current_screen();
    if ( ! $screen || $screen->post_type !== 'preprint_page' || get_option( 'permalink_structure' ) ) {
        return;
    }
    echo '<div class="notice notice-error"><p>' . esc_html__( 'パーマリンクの設定が「基本」のため、論文のページ（/paper/）が開けません。「投稿名」など、「基本」以外に変えてください。', PLPM_TEXT_DOMAIN );
    if ( current_user_can( 'manage_options' ) ) {
        echo ' <a href="' . esc_url( admin_url( 'options-permalink.php' ) ) . '">' . esc_html__( 'パーマリンクの設定を開く', PLPM_TEXT_DOMAIN ) . '</a>';
    }
    echo '</p></div>';
}
add_action( 'admin_notices', 'plpm_permalink_notice' );

/**
 * 投稿の更新メッセージ。ページが開けるときだけ、リンクを出す。
 */
function plpm_custom_post_updated_messages( $messages ) {
    $post = get_post();
    if ( ! $post || $post->post_type !== 'preprint_page' ) {
        return $messages;
    }

    $link = function ( $url, $label ) {
        return ' <a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $label ) . '</a>';
    };
    $page_url = home_url( '/paper/' . $post->ID . '/' );
    $links    = plpm_is_public_paper( $post )
        ? $link( $page_url, __( '論文のページを見る', PLPM_TEXT_DOMAIN ) ) . $link( home_url( '/paper/' ), __( '一覧ページを見る', PLPM_TEXT_DOMAIN ) )
        : $link( $page_url, __( '保存した内容をページの形で確かめる', PLPM_TEXT_DOMAIN ) );

    $messages['preprint_page'] = array(
        0  => '',
        1  => esc_html__( '論文を更新しました。', PLPM_TEXT_DOMAIN ) . $links,
        2  => esc_html__( 'カスタムフィールドを更新しました。', PLPM_TEXT_DOMAIN ),
        3  => esc_html__( 'カスタムフィールドを削除しました。', PLPM_TEXT_DOMAIN ),
        4  => esc_html__( '論文を更新しました。', PLPM_TEXT_DOMAIN ) . $links,
        5  => false,
        6  => esc_html__( '論文を公開しました。', PLPM_TEXT_DOMAIN ) . $links,
        7  => esc_html__( '論文を保存しました。', PLPM_TEXT_DOMAIN ) . $links,
        8  => esc_html__( '論文をレビュー待ちとして送信しました。', PLPM_TEXT_DOMAIN ) . $links,
        9  => esc_html__( '論文の公開を予約しました。', PLPM_TEXT_DOMAIN ) . $links,
        10 => esc_html__( '下書きを保存しました。', PLPM_TEXT_DOMAIN ) . $links,
    );

    return $messages;
}
