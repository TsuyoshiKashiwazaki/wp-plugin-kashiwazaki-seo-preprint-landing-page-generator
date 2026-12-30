<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * 論文を完全に削除したとき、古い版が /paper/ フォルダに作ったファイルがあれば消す。
 * メディアの PDF は消さない。
 */
function plpm_delete_associated_files( $post_id ) {
    if ( get_post_type( $post_id ) !== 'preprint_page' ) {
        return;
    }
    foreach ( array( 'html', 'pdf' ) as $type ) {
        $path = PLPM_PAPER_DIR . (int) $post_id . '.' . $type;
        if ( is_file( $path ) ) {
            $deleted = wp_is_writable( $path ) && unlink( $path );
            do_action( $deleted ? 'plpm_deletion_success' : 'plpm_deletion_failed', $post_id, $type );
        }
    }
}
