# Kashiwazaki SEO Preprint Landing Page Generator

[![WordPress](https://img.shields.io/badge/WordPress-5.5%2B-blue.svg)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-purple.svg)](https://php.net/)
[![License](https://img.shields.io/badge/License-GPL--2.0--or--later-green.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![Version](https://img.shields.io/badge/Version-1.0.2-blue.svg)](https://github.com/TsuyoshiKashiwazaki/wp-plugin-kashiwazaki-seo-preprint-landing-page-generator/releases)

論文の情報と PDF を入力すると、論文ごとの紹介ページ・論文の一覧・サイトマップを作る WordPress プラグインです。

![論文のページ](docs/images/screenshots/210-single.png)

## できること

- **論文のページ**: 題名・著者情報・要旨・PDF・引用を 1 ページにまとめます（`/paper/{投稿 ID}/`）。
- **論文の一覧**: 公開中の論文を並べます（`/paper/`）。
- **共著の論文**: 著者を 1 人ずつ分けて入れられます。引用のファイルと検索エンジン向けの情報にも、1 人ずつ入ります。
- **引用のファイル**: 最大 12 種類の形式で保存できます。
- **検索エンジン向けの情報**: Google Scholar の citation タグ、Dublin Core、構造化データ（JSON-LD）、OGP、X（Twitter）カードを出します。
- **サイトマップ**: `/paper/paper-sitemap.xml` と、WordPress 標準のサイトマップに載せます。
- **色の選択**: 5 種類から選べます。

使い方は、同梱のマニュアル（`docs/index.html` をブラウザで開く）に写真つきでまとめてあります。

## 動画で見る

見本の論文「冷蔵庫のプリンは、なぜ消えるのか」を使って、題名・著者名・要旨の入力、PDF の選び方、公開する前の確かめ方、論文の一覧、共同研究の著者の足し方までを実演しています。

<a href="https://youtu.be/A5TL802BrKk"><img src="docs/images/youtube-demo.jpg" alt="Kashiwazaki SEO Preprint Landing Page Generator で論文の紹介ページを作る実演を YouTube で見る（7分57秒）" width="640"></a>

▶ [YouTubeで動画を見る（7分57秒）](https://youtu.be/A5TL802BrKk)

## 動作に必要なもの

- WordPress 5.5 以上
- PHP 7.4 以上
- パーマリンク設定が「基本」以外

## インストール

1. このリポジトリを `/wp-content/plugins/kashiwazaki-seo-preprint-landing-page-generator/` に置きます。
2. 管理画面の「プラグイン」で有効にします。
3. 左のメニューの「Kashiwazaki SEO Preprint Landing Page Generator」→「論文を追加」で、1 件目を登録します。

## 論文の登録

題名と、次の 6 つが必須です。

| 項目 | 内容 |
|---|---|
| 著者名 | 論文の著者（1 人目）。2 人目からは「著者を追加」で足す |
| 公開日 | 論文を最初に公開した日 |
| 発行者 | 論文を公開している組織か個人 |
| キーワード | 半角カンマで区切る |
| 要旨 | 論文の要約 |
| PDF の URL | メディアから選ぶか、URL を入れる |

DOI・所属・ライセンス・参考文献・共有用の画像などは、必要なときだけ入れます。

「下書き保存」では公開されません。編集できる人だけが、確認用のページで仕上がりを見られます。「公開」を押し、必須の項目がそろっている論文だけが、ほかの人に見えます。

## URL

| URL | 内容 |
|---|---|
| `/paper/` | 論文の一覧 |
| `/paper/{投稿 ID}/` | 論文のページ |
| `/paper/{投稿 ID}.pdf` | PDF へ移動 |
| `/paper/{投稿 ID}.html` | 古い形の URL。論文のページへ移動（301） |
| `/paper/paper-sitemap.xml` | 論文のサイトマップ |

## 引用の形式

| 用途 | 形式 |
|---|---|
| 文献管理ソフト・データ | BibTeX、RIS、JSON、ReDIF（RePEc のシリーズを入れたとき） |
| 引用文 | APA、MLA、Chicago、IEEE |
| 貼り付け用 | HTML、HTML + Abstract、Plain Text、Plain Text + Abstract |

どの形式を並べるかは、基本設定の「引用の形式」で選べます。

## 基本設定

| タブ | 内容 |
|---|---|
| 一般 | 一覧ページの題名、著者情報の表示、サイトマップ |
| 引用の形式 | 論文のページに並べる形式、RePEc のシリーズ（ReDIF を出すときに入れる） |
| デザイン | 色のテーマ（ブルー・オレンジ・グリーン・パープル・ダーク） |
| 公開ページの確認 | 一覧ページとサイトマップの URL、一覧に載っている論文の件数 |

## 外部のサービス

論文のページで PDF を表示するとき、ブラウザの PDF 表示が使えなければ、公開中の論文に限り、PDF.js（mozilla.github.io）か Google ドキュメントのビューアーで表示します。このとき、PDF の URL がそのサービスに送られます。

## よくある質問

**Google Scholar に必ず載りますか？**
載せるかどうかは Google が決めます。このプラグインは、[Google Scholar の案内](https://scholar.google.com/intl/ja/scholar/inclusion.html)で求められている情報をページに用意します。

**著者が 2 人以上の論文は登録できますか？**
できます。「著者名」には 1 人目だけを入れ、2 人目からは「著者の情報」のいちばん下の「著者を追加」で、1 人ずつ足します。名前・所属・URL を著者ごとに入れられ、引用のファイルと検索エンジン向けの情報でも、1 人ずつの著者として扱われます。「著者名」に 2 人以上を続けて書くと、全体が 1 人の名前として扱われます。

**論文以外にも使えますか？**
技術記事やレポートにも使えます。「構造化データの種類」で TechArticle・Report などを選んでください。

**/paper/ が「見つかりません」になります。**
「設定」→「パーマリンク」で「基本」以外を選び、「変更を保存」を押してください。ほかの困りごとは、マニュアルの「困ったとき」にあります。

**見た目を CSS で変えられますか？**
一覧は `.plpm-list-page-container`、論文のページは `.plpm-single-page-container` の中にあります。色は `--plpm-primary`・`--plpm-secondary`・`--plpm-border`・`--plpm-bg`・`--plpm-text`・`--plpm-accent` の CSS 変数です。

## 不具合の報告

[Issues](https://github.com/TsuyoshiKashiwazaki/wp-plugin-kashiwazaki-seo-preprint-landing-page-generator/issues) で受け付けています。

## ライセンス

GPL-2.0-or-later

## 作者

柏崎剛（Tsuyoshi Kashiwazaki）

- https://www.tsuyoshikashiwazaki.jp/
- https://www.tsuyoshikashiwazaki.jp/profile/
