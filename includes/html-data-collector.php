<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * ページに出す PDF の URL（/paper/{投稿ID}.pdf）。
 * Google Scholar は、論文のページと同じ場所にある PDF の URL を求めている。
 */
function plpm_get_correct_pdf_url( $post_id ) {
    return plpm_get_actual_pdf_url( $post_id ) === '' ? '' : home_url( '/paper/' . $post_id . '.pdf' );
}

/**
 * PDF ファイルの実際の URL（転送先と、ページの中の表示に使う）
 */
function plpm_get_actual_pdf_url( $post_id ) {
    $attachment_id = (int) get_post_meta( $post_id, '_plpm_pdf_attachment_id', true );
    $url           = $attachment_id ? wp_get_attachment_url( $attachment_id ) : '';
    return $url ? $url : (string) get_post_meta( $post_id, '_plpm_pdf_url', true );
}

/**
 * DOI の URL
 */
function plpm_get_doi_url( $doi ) {
    return 'https://doi.org/' . str_replace( '%2F', '/', rawurlencode( $doi ) );
}

/**
 * ページ・引用・構造化データに使う値を集める。HTML に出すときは、出す側でエスケープする。
 */
function plpm_gather_preprint_data( $post_id ) {
    $post = get_post( $post_id );
    if ( ! $post ) {
        return array();
    }
    $meta = function ( $field, $default = '' ) use ( $post ) {
        $value = trim( plpm_plain( wp_check_invalid_utf8( (string) get_post_meta( $post->ID, '_plpm_' . $field, true ) ) ) );
        return $value === '' ? $default : $value;
    };
    // ライセンスは、空にして保存した人の意思をそのまま使う。一度も保存していないときだけ既定の値。
    $license = function ( $field, $default ) use ( $post, $meta ) {
        return metadata_exists( 'post', $post->ID, '_plpm_' . $field ) ? $meta( $field ) : $default;
    };
    // 「#」は、前の版で「URL なし」を表していた値
    $url = function ( $field ) use ( $meta ) {
        $value = $meta( $field );
        return $value === '#' ? '' : $value;
    };

    $data = array(
        'post_id'            => $post->ID,
        'title'              => plpm_get_plain_title( $post ),
        'is_preprint'        => $meta( 'is_preprint' ),
        'author'             => $meta( 'author' ),
        'email'              => $meta( 'email' ),
        'affiliation_name'   => $meta( 'affiliation_name' ),
        'affiliation_url'    => $url( 'affiliation_url' ),
        'author_url'         => $url( 'author_url' ),
        'google_scholar_url' => $url( 'google_scholar_url' ),
        'doi'                => $meta( 'doi' ),
        'pub_date_raw'       => $meta( 'pub_date' ),
        'modified_date_raw'  => $meta( 'modified_date' ),
        'publisher'          => $meta( 'publisher' ),
        'language'           => $meta( 'language', 'en' ),
        'keywords'           => $meta( 'keywords' ),
        'abstract'           => $meta( 'abstract' ),
        'pdf_url'            => plpm_get_correct_pdf_url( $post->ID ),
        'actual_pdf_url'     => plpm_get_actual_pdf_url( $post->ID ),
        'bibtex_key'         => plpm_get_bibtex_key( $post->ID ),
        'references'         => $meta( 'references' ),
        'version'            => $meta( 'version', '1.0' ),
        'license_name'       => $license( 'license', 'CC BY 4.0' ),
        'license_url'        => $license( 'license_url', 'https://creativecommons.org/licenses/by/4.0/' ),
        'schema_type'        => $meta( 'schema_type', 'ScholarlyArticle' ),
        'site_logo_url'      => $url( 'site_logo_url' ),
        'og_image_url'       => $url( 'og_image_url' ),
        'twitter_site'       => $meta( 'twitter_site' ),
        'twitter_creator'    => $meta( 'twitter_creator' ),
        'output_file_url'    => home_url( '/paper/' . $post->ID . '/' ),
        'list_page_url'      => home_url( '/paper/' ),
    );

    // 著者を、入れた順に並べる。1 人目は前からある欄、2 人目からは「著者を追加」で足した分。名前が空の人は出さない。
    $data['authors'] = array( array(
        'name'               => $data['author'],
        'affiliation_name'   => $data['affiliation_name'],
        'affiliation_url'    => $data['affiliation_url'],
        'author_url'         => $data['author_url'],
        'google_scholar_url' => $data['google_scholar_url'],
        'email'              => $data['email'],
    ) );
    foreach ( plpm_get_coauthors( $post->ID ) as $row ) {
        $author = array( 'email' => '' );
        foreach ( plpm_get_coauthor_fields() as $field => $def ) {
            $value            = trim( plpm_plain( wp_check_invalid_utf8( $row[ $field ] ) ) );
            $author[ $field ] = $def[1] === 'url' && $value === '#' ? '' : $value;
        }
        if ( $author['name'] !== '' ) {
            $data['authors'][] = $author;
        }
    }
    $data['author_names'] = array_values( array_filter( wp_list_pluck( $data['authors'], 'name' ), 'strlen' ) );

    $format = function ( $raw, $pattern ) {
        $date = $raw ? date_create( $raw, wp_timezone() ) : false;
        return $date ? $date->format( $pattern ) : '';
    };
    $data['pub_date_scholar']        = $format( $data['pub_date_raw'], 'Y/m/d' );
    $data['pub_year']                = $format( $data['pub_date_raw'], 'Y' );
    $data['pub_month']               = $format( $data['pub_date_raw'], 'm' );
    $data['pub_date_ymd']            = $format( $data['pub_date_raw'], 'Y-m-d' );
    $data['pub_date_formatted']      = $format( $data['pub_date_raw'], 'F j, Y' );
    $data['pub_date_iso8601']        = $format( $data['pub_date_raw'], 'c' );
    $data['modified_date_ymd']       = $format( $data['modified_date_raw'], 'Y-m-d' );
    $data['modified_date_formatted'] = $format( $data['modified_date_raw'], 'F j, Y' );
    $data['modified_date_iso8601']   = $format( $data['modified_date_raw'], 'c' );
    $data['dc_type']                 = $data['is_preprint'] ? 'Preprint' : 'Text';
    return $data;
}
