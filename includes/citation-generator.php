<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * BibTeX の値として書くための置き換え
 */
function plpm_bibtex_escape( $value ) {
    return strtr( preg_replace( '/\s+/u', ' ', $value ), array(
        '\\' => '\textbackslash{}',
        '{'  => '\{',
        '}'  => '\}',
        '&'  => '\&',
        '%'  => '\%',
        '$'  => '\$',
        '#'  => '\#',
        '_'  => '\_',
        '~'  => '\textasciitilde{}',
        '^'  => '\textasciicircum{}',
    ) );
}

/**
 * 引用文に書く月の名前。略し方は IEEE と MLA で同じ。5・6・7 月は略さない。
 */
function plpm_get_citation_month( $number ) {
    $months = array( 1 => 'Jan.', 'Feb.', 'Mar.', 'Apr.', 'May', 'June', 'July', 'Aug.', 'Sept.', 'Oct.', 'Nov.', 'Dec.' );
    return $months[ $number ];
}

function plpm_generate_all_citation_formats( array $data ) {
    $names    = $data['author_names'];
    $author   = plpm_join_author_names( $names );
    $title    = $data['title'];
    $url      = $data['output_file_url'];
    $doi      = $data['doi'];
    $doi_url  = $doi ? plpm_get_doi_url( $doi ) : '';
    $abstract = preg_replace( '/\s+/u', ' ', $data['abstract'] );
    $now      = date_create( 'now', wp_timezone() );
    $month    = plpm_get_citation_month( (int) $now->format( 'n' ) );
    $keywords = array_values( array_filter( array_map( 'trim', preg_split( '/[,、，]/u', $data['keywords'] ) ), 'strlen' ) );

    $citations = array();

    $citations['html_basic'] = sprintf(
        '<p><strong>%s</strong>. “%s.” %s, %s. <a href="%s">%s</a>%s</p>',
        plpm_esc( $author ), plpm_esc( $title ), plpm_esc( $data['publisher'] ), plpm_esc( $data['pub_year'] ),
        esc_url( $url ), plpm_esc( $url ),
        $doi ? sprintf( ' DOI: <a href="%s" target="_blank" rel="noopener noreferrer">%s</a>', esc_url( $doi_url ), plpm_esc( $doi ) ) : ''
    );
    $citations['html_abstract'] = $citations['html_basic'] . '<p>' . plpm_esc( $data['abstract'] ) . '</p>';

    $citations['plain_basic']    = sprintf( '%s. "%s." %s, %s. %s%s', $author, $title, $data['publisher'], $data['pub_year'], $url, $doi ? ' DOI: ' . $doi : '' );
    $citations['plain_abstract'] = $citations['plain_basic'] . "\n\n" . $data['abstract'];

    $fields = array(
        // 名前は 1 人ずつ { } で囲み、「 and 」でつなぐ（囲むと、名前の中のカンマや and が区切りと読まれない）
        'author'       => implode( ' and ', array_map( function ( $name ) {
            return '{' . plpm_bibtex_escape( $name ) . '}';
        }, $names ? $names : array( '' ) ) ),
        'title'        => '{' . plpm_bibtex_escape( $title ) . '}',
        'year'         => $data['pub_year'],
        'month'        => $data['pub_month'],
        'publisher'    => plpm_bibtex_escape( $data['publisher'] ),
        'howpublished' => $data['dc_type'],
        'doi'          => $doi,
        'url'          => $url,
        'note'         => plpm_bibtex_escape( 'Version: ' . $data['version'] . ( $data['modified_date_ymd'] ? ', Modified: ' . $data['modified_date_ymd'] : '' ) ),
    );
    $lines = array();
    foreach ( $fields as $name => $value ) {
        if ( $value !== '' ) {
            $lines[] = '  ' . str_pad( $name, 12 ) . ' = {' . $value . '}';
        }
    }
    $citations['bibtex'] = '@misc{' . $data['bibtex_key'] . ",\n" . implode( ",\n", $lines ) . "\n}\n";

    // RIS の日付は 年/月/日/ の順、著者とキーワードは 1 行に 1 つ
    $ris = array( array( 'TY', 'UNPB' ), array( 'TI', $title ) );
    foreach ( $names as $name ) {
        $ris[] = array( 'AU', $name );
    }
    array_push( $ris, array( 'PY', str_replace( '-', '/', $data['pub_date_ymd'] ) . '/' ), array( 'DA', str_replace( '-', '/', $data['pub_date_ymd'] ) . '/' ), array( 'PB', $data['publisher'] ) );
    foreach ( $keywords as $keyword ) {
        $ris[] = array( 'KW', $keyword );
    }
    array_push( $ris, array( 'AB', $abstract ), array( 'UR', $url ), array( 'DO', $doi ), array( 'N1', $data['modified_date_ymd'] ? 'Modified: ' . $data['modified_date_ymd'] : '' ) );
    $citations['ris'] = '';
    foreach ( $ris as $row ) {
        if ( $row[1] !== '' ) {
            $citations['ris'] .= $row[0] . '  - ' . $row[1] . "\r\n";
        }
    }
    $citations['ris'] .= "ER  - \r\n";

    // Handle は、機関のコード:シリーズ:論文の番号。シリーズの設定が無ければ書かない
    $series = plpm_get_option( 'repec_series', '' );
    $redif  = array(
        'Template-Type'  => 'ReDIF-Paper 1.0',
        'Author-Name'    => $names,
        'Title'          => $title,
        'Abstract'       => $abstract,
        'Creation-Date'  => $data['pub_date_ymd'],
        'Revision-Date'  => $data['modified_date_ymd'],
        'File-URL'       => $data['pdf_url'],
        'File-Format'    => 'Application/pdf',
        'Keywords'       => implode( ', ', $keywords ),
        'DOI'            => $doi,
        'Note'           => $data['publisher'] ? 'Published by ' . $data['publisher'] : '',
        'Handle'         => $series ? 'RePEc:' . $series . ':' . $data['post_id'] : '',
    );
    $citations['redif'] = '';
    foreach ( $redif as $name => $values ) {
        // 著者は、1 人ごとに 1 行
        foreach ( (array) $values as $value ) {
            if ( $value !== '' ) {
                $citations['redif'] .= $name . ': ' . $value . "\n";
            }
        }
    }

    $citations['json'] = wp_json_encode( array(
        // 著者が 1 人なら文字、2 人以上なら名前の並び
        'bibtex_key' => $data['bibtex_key'], 'author' => count( $names ) > 1 ? $names : $author, 'title' => $title,
        'year' => $data['pub_year'], 'month' => $data['pub_month'], 'publisher' => $data['publisher'],
        'dc_type' => $data['dc_type'], 'html_url' => $url, 'pdf_url' => $data['pdf_url'],
        'version' => $data['version'], 'abstract' => $data['abstract'],
        'keywords' => $data['keywords'], 'language' => $data['language'], 'doi' => $doi,
        'pub_date' => $data['pub_date_ymd'], 'modified_date' => $data['modified_date_ymd'],
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );

    $citations['apa']     = sprintf( '%s (%s). %s. %s. %s', plpm_join_author_names( $names, 'apa' ), $data['pub_year'], $title, $data['publisher'], $doi_url ? $doi_url : $url );
    $citations['mla']     = sprintf( '%s. "%s." %s, %s, %s. Accessed %s.', plpm_join_author_names( $names, 'mla' ), $title, $data['publisher'], $data['pub_date_formatted'], $doi_url ? $doi_url : $url, $now->format( 'j' ) . ' ' . $month . ' ' . $now->format( 'Y' ) );
    $citations['chicago'] = sprintf( '%s. "%s." %s. %s %s. %s.', plpm_join_author_names( $names, 'chicago' ), $title, $data['publisher'], $data['modified_date_formatted'] ? 'Last modified' : 'Published', $data['modified_date_formatted'] ? $data['modified_date_formatted'] : $data['pub_date_formatted'], $doi_url ? $doi_url : $url );
    $citations['ieee']    = sprintf( '%s, "%s," %s, %s%s. [Online]. Available: %s. [Accessed: %s]', plpm_join_author_names( $names, 'ieee' ), $title, $data['publisher'], $data['pub_year'], $doi ? ', doi: ' . $doi : '', $url, $month . $now->format( ' j, Y' ) );

    return $citations;
}

function plpm_generate_citation_download_links_html( string $bibtex_key, array $citations ) {
    // 形式 => array( 種類, ファイル名の後ろ )
    $files = array(
        'bibtex'         => array( 'application/x-bibtex', '.bib' ),
        'ris'            => array( 'application/x-research-info-systems', '.ris' ),
        'redif'          => array( 'text/plain', '.redif' ),
        'html_basic'     => array( 'text/html', '.html' ),
        'html_abstract'  => array( 'text/html', '-abs.html' ),
        'plain_basic'    => array( 'text/plain', '.txt' ),
        'plain_abstract' => array( 'text/plain', '-abs.txt' ),
        'json'           => array( 'application/json', '.json' ),
        'apa'            => array( 'text/plain', '-apa.txt' ),
        'mla'            => array( 'text/plain', '-mla.txt' ),
        'chicago'        => array( 'text/plain', '-chicago.txt' ),
        'ieee'           => array( 'text/plain', '-ieee.txt' ),
    );
    $labels = plpm_get_citation_format_labels();
    $name   = str_replace( array( '/', ':' ), '-', $bibtex_key );
    $links  = array();
    foreach ( plpm_get_enabled_citation_formats() as $format ) {
        // 論文の番号（Handle）の無い ReDIF は使えないので、RePEc のシリーズが入るまで出さない
        if ( $format === 'redif' && plpm_get_option( 'repec_series', '' ) === '' ) {
            continue;
        }
        $links[] = '<a href="data:' . $files[ $format ][0] . ';charset=utf-8,' . rawurlencode( $citations[ $format ] ) . '" download="' . esc_attr( $name . $files[ $format ][1] ) . '">' . esc_html( $labels[ $format ] ) . '</a>';
    }
    return implode( "\n", $links );
}
