<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function plpm_add_admin_columns( $columns ) {
    unset( $columns['excerpt'] );
    $added = array(
        'generated_html'     => __( '論文のページ', PLPM_TEXT_DOMAIN ),
        'pdf_url'            => __( 'PDF', PLPM_TEXT_DOMAIN ),
        'plpm_pub_date'      => __( '公開日', PLPM_TEXT_DOMAIN ),
        'plpm_modified_date' => __( '改訂日', PLPM_TEXT_DOMAIN ),
        'plpm_keywords'      => __( 'キーワード', PLPM_TEXT_DOMAIN ),
    );
    $new_columns = array();
    foreach ( $columns as $key => $title ) {
        $new_columns[ $key ] = $title;
        if ( $key === 'title' ) {
            $new_columns += $added;
        }
    }
    return $new_columns;
}

function plpm_custom_column_content( $column_name, $post_id ) {
    $none = '<span aria-hidden="true">—</span>';
    switch ( $column_name ) {
        case 'generated_html':
            $missing = plpm_get_missing_fields( $post_id );
            if ( plpm_is_public_paper( $post_id ) ) {
                echo '<a href="' . esc_url( home_url( '/paper/' . $post_id . '/' ) ) . '" target="_blank" rel="noopener">' . esc_html( '/paper/' . $post_id . '/' ) . '</a>';
            } elseif ( $missing ) {
                echo '<strong style="color:#b32d2e;">' . esc_html__( '足りない項目:', PLPM_TEXT_DOMAIN ) . '</strong> ' . esc_html( implode( '、', $missing ) );
            } else {
                $status = get_post_status_object( get_post_status( $post_id ) );
                echo esc_html( $status ? $status->label : '' );
            }
            break;

        case 'pdf_url':
            $url = plpm_get_actual_pdf_url( $post_id );
            echo $url ? '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( rawurldecode( wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) ) . '</a>' : $none; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            break;

        case 'plpm_pub_date':
        case 'plpm_modified_date':
            $date = get_post_meta( $post_id, '_' . $column_name, true );
            echo $date ? esc_html( $date ) : $none; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            break;

        case 'plpm_keywords':
            $keywords = array_filter( array_map( 'trim', explode( ',', plpm_plain( get_post_meta( $post_id, '_plpm_keywords', true ) ) ) ) );
            echo $keywords ? plpm_esc( implode( ', ', array_slice( $keywords, 0, 3 ) ) ) : $none; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            if ( count( $keywords ) > 3 ) {
                /* translators: %d: 残りの数 */
                echo esc_html( sprintf( __( ' ほか %d 個', PLPM_TEXT_DOMAIN ), count( $keywords ) - 3 ) );
            }
            break;
    }
}
