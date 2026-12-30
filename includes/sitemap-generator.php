<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * WordPress 標準のサイトマップ（wp-sitemap.xml）に、一覧と論文のページを足す。
 */
class PLPM_Sitemap_Provider extends WP_Sitemaps_Provider {

    public function __construct() {
        $this->name        = 'preprints';
        $this->object_type = 'preprint';
    }

    public function get_url_list( $page_num, $object_subtype = '' ) {
        $max = wp_sitemaps_get_max_urls( $this->object_type );
        return array_slice( plpm_get_sitemap_entries(), ( max( 1, (int) $page_num ) - 1 ) * $max, $max );
    }

    public function get_max_num_pages( $object_subtype = '' ) {
        return (int) ceil( count( plpm_get_sitemap_entries() ) / wp_sitemaps_get_max_urls( $this->object_type ) );
    }
}

function plpm_register_sitemap_provider() {
    if ( plpm_get_option( 'enable_sitemap', 1 ) ) {
        wp_register_sitemap_provider( 'preprints', new PLPM_Sitemap_Provider() );
    }
}
add_action( 'init', 'plpm_register_sitemap_provider' );
