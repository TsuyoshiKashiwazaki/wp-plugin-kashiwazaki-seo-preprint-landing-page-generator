=== Kashiwazaki SEO Preprint Landing Page Generator ===
Contributors: kashiwazakitsuyoshi
Tags: preprint, landing page, pdf, academic, google scholar
Requires at least: 5.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

論文の情報と PDF を入力すると、論文ごとの紹介ページ・論文の一覧・サイトマップを作ります。

== Description ==

論文の題名・著者・要旨などを入力欄に入れて公開すると、`/paper/` に一覧、`/paper/{投稿 ID}/` に論文のページができます。

* 論文のページ（題名・著者情報・要旨・PDF・引用）
* 共著の論文（著者を 1 人ずつ分けて入力）
* 引用のファイル 最大 12 種類（BibTeX、RIS、ReDIF、JSON、APA、MLA、Chicago、IEEE、HTML、Plain Text と、要旨つきの 2 種類）
* Google Scholar の citation タグ、Dublin Core、構造化データ、OGP、X（Twitter）カード
* サイトマップ（`/paper/paper-sitemap.xml` と、WordPress 標準のサイトマップ）
* 5 種類の色のテーマ

= 外部のサービス =

論文のページで PDF を表示するとき、ブラウザの PDF 表示が使えなければ、公開中の論文に限り、PDF.js（mozilla.github.io）か Google ドキュメントのビューアー（docs.google.com）で表示します。このとき、PDF の URL がそのサービスに送られます。

== Installation ==

1. `/wp-content/plugins/kashiwazaki-seo-preprint-landing-page-generator/` にアップロードします。
2. 「プラグイン」で有効にします。
3. 「設定」→「パーマリンク」が「基本」以外になっているか確かめます。
4. 左のメニューの「Kashiwazaki SEO Preprint Landing Page Generator」→「論文を追加」で、1 件目を登録します。

== Frequently Asked Questions ==

= Google Scholar に必ず載りますか？ =

載せるかどうかは Google が決めます。このプラグインは、Google Scholar の案内で求められている情報をページに用意します。

= 著者が 2 人以上の論文は登録できますか？ =

できます。「著者名」には 1 人目だけを入れ、2 人目からは「著者の情報」のいちばん下の「著者を追加」で、1 人ずつ足します。

= 下書きは、ほかの人に見えますか？ =

見えません。編集できる人だけが、確認用のページで仕上がりを見られます。

= /paper/ が「見つかりません」になります。 =

「設定」→「パーマリンク」で「基本」以外を選び、「変更を保存」を押してください。

== Changelog ==

変更履歴は、同梱の CHANGELOG.md にあります。
