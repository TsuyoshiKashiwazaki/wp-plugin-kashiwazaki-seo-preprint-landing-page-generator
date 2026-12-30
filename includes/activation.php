<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function plpm_activate() {
    add_option( 'plpm_enable_sitemap', 1 );
    add_option( 'plpm_show_author_info', 1 );
    add_option( 'plpm_list_page_title', '投稿論文一覧' );
    add_option( 'plpm_citation_formats', array_keys( plpm_get_citation_format_labels() ) );
    add_option( 'plpm_design_theme', 'default' );

    plpm_register_preprint_post_type();
    plpm_add_dynamic_rewrite_rules();
    flush_rewrite_rules();
}

function plpm_deactivate() {
    unregister_post_type( 'preprint_page' );
    // 次のアクセスで、このプラグインの決まりを除いた URL の決まりが作られる
    delete_option( 'rewrite_rules' );
}

/**
 * プラグインを削除したときに、設定を消す。論文は残す。
 */
function plpm_uninstall() {
    foreach ( array(
        'enable_sitemap', 'show_author_info', 'list_page_title', 'citation_formats', 'design_theme', 'repec_series',
        // 前の版が保存していた値
        'primary_color', 'secondary_color', 'border_color', 'bg_color', 'text_color', 'accent_color',
    ) as $name ) {
        delete_option( 'plpm_' . $name );
    }
}
