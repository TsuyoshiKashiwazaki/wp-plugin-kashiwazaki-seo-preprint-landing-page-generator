<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * 論文 1 件分の構造化データ（schema.org）。値が空のものは出さない。
 */
function plpm_get_json_ld_for_paper( array $data ) {
    $organization = function ( $name, $url ) {
        return $name || $url ? array_filter( array( '@type' => 'Organization', 'name' => $name, 'url' => $url ) ) : array();
    };
    // 所属の URL を発行者の URL として使うのは、発行者と所属が同じときだけ
    $publisher = $organization( $data['publisher'], $data['publisher'] === $data['affiliation_name'] ? $data['affiliation_url'] : '' );
    if ( $data['site_logo_url'] ) {
        $publisher['logo'] = array( '@type' => 'ImageObject', 'url' => $data['site_logo_url'] );
    }

    // 著者は 1 人ずつ。連絡先は、1 人目の著者にだけ付く
    $persons = array();
    foreach ( $data['authors'] as $index => $author ) {
        // 名前がまだ無い 1 人目は、ほかに著者がいるときは出さない
        if ( $author['name'] === '' && $index === 0 && count( $data['authors'] ) > 1 ) {
            continue;
        }
        $persons[] = array_filter( array(
            '@type'       => 'Person',
            'name'        => $author['name'],
            'url'         => $author['author_url'],
            // 著者情報を表示しない設定なら、連絡先はここにも出さない
            'email'       => plpm_get_option( 'show_author_info', 1 ) ? $author['email'] : '',
            'sameAs'      => $author['google_scholar_url'] ? array( $author['google_scholar_url'] ) : array(),
            'affiliation' => $organization( $author['affiliation_name'], $author['affiliation_url'] ),
        ) );
    }

    return array_filter( array(
        '@context'         => 'https://schema.org',
        '@type'            => $data['schema_type'],
        'headline'         => $data['title'],
        'name'             => $data['title'],
        'url'              => $data['output_file_url'],
        'description'      => plpm_shorten( $data['abstract'], 120 ),
        'abstract'         => $data['abstract'],
        'keywords'         => $data['keywords'],
        'inLanguage'       => $data['language'],
        'datePublished'    => $data['pub_date_iso8601'],
        'dateModified'     => $data['modified_date_iso8601'],
        // 1 人ならそのまま、2 人以上なら並びで出す
        'author'           => count( $persons ) === 1 ? $persons[0] : $persons,
        'publisher'        => $publisher,
        'license'          => $data['license_url'],
        'identifier'       => $data['doi'],
        'image'            => $data['og_image_url'] ? array( '@type' => 'ImageObject', 'url' => $data['og_image_url'] ) : array(),
        'mainEntityOfPage' => array( '@type' => 'WebPage', '@id' => $data['output_file_url'] ),
        'version'          => $data['version'],
        'associatedMedia'  => array(
            '@type'          => 'MediaObject',
            'contentUrl'     => $data['pdf_url'],
            'encodingFormat' => 'application/pdf',
            'name'           => $data['title'] . ' (PDF)',
        ),
    ) );
}
