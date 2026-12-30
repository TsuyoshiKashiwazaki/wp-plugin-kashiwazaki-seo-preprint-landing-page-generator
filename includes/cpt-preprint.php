<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function plpm_register_preprint_post_type() {
    register_post_type( 'preprint_page', array(
        'labels'             => array(
            'name'               => __( '投稿論文一覧', PLPM_TEXT_DOMAIN ),
            'singular_name'      => __( '論文', PLPM_TEXT_DOMAIN ),
            'menu_name'          => 'Kashiwazaki SEO Preprint Landing Page Generator',
            'name_admin_bar'     => __( '論文', PLPM_TEXT_DOMAIN ),
            'add_new'            => __( '論文を追加', PLPM_TEXT_DOMAIN ),
            'add_new_item'       => __( '論文を追加', PLPM_TEXT_DOMAIN ),
            'new_item'           => __( '新しい論文', PLPM_TEXT_DOMAIN ),
            'edit_item'          => __( '論文を編集', PLPM_TEXT_DOMAIN ),
            'view_item'          => __( '論文のページを見る', PLPM_TEXT_DOMAIN ),
            'all_items'          => __( 'すべての投稿論文', PLPM_TEXT_DOMAIN ),
            'search_items'       => __( '投稿論文を検索', PLPM_TEXT_DOMAIN ),
            'not_found'          => __( '投稿論文が見つかりませんでした。', PLPM_TEXT_DOMAIN ),
            'not_found_in_trash' => __( 'ゴミ箱に投稿論文がありません。', PLPM_TEXT_DOMAIN ),
        ),
        'public'             => true,
        // 公開ページは、このプラグインのテンプレート処理（/paper/）だけで出す
        'publicly_queryable' => false,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'query_var'          => false,
        'rewrite'            => false,
        'capability_type'    => 'post',
        'map_meta_cap'       => true,
        'has_archive'        => false,
        'hierarchical'       => false,
        'menu_position'      => 81,
        'supports'           => array( 'title' ),
        'menu_icon'          => 'dashicons-media-document',
        'show_in_rest'       => false,
        'can_export'         => true,
        'delete_with_user'   => false,
    ) );
}
