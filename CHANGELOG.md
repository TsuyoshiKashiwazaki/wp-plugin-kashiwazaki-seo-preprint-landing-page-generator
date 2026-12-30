# 変更履歴

このプロジェクトのすべての重要な変更はこのファイルに記録されます。

フォーマットは [Keep a Changelog](https://keepachangelog.com/ja/1.0.0/) に基づいており、このプロジェクトは[セマンティックバージョニング](https://semver.org/lang/ja/)に準拠しています。

## [1.0.2] - 2026-12-31

### Security
- 下書き・非公開・パスワード付きの論文の内容が、URL を知っている人に見えることがあった問題
- 必須の項目が足りず、まだ公開されていない論文の題名と要旨が、サイトの検索とフィードに出る問題
- 公開の権限が無い利用者（寄稿者）が下書きを保存すると、そのまま公開される問題
- 「著者情報の表示」を切っても、著者の連絡先が構造化データに残る問題

### Added
- 著者が 2 人以上の論文（共著）の登録。「著者を追加」で 2 人目からを 1 人ずつ入れると、論文のページ・引用のファイル・検索エンジン向けの情報に、1 人ずつの著者として出る
- 公開する前の論文を、編集できる人だけがページの形で確かめられる表示
- 足りない項目の名前を、編集画面と論文の一覧に表示
- WordPress 標準のサイトマップに、論文のページを追加
- PDF が表示されないときに、表示の方法を切り替える「別の方法で表示」のボタン
- 引用の形式に「RePEc のシリーズ」の設定を追加。ReDIF のファイルに、正しい形の番号（Handle）が付く。入れるまで、論文のページに ReDIF は出ない

### Changed
- 「下書き保存」を押したときは、下書きのまま保存（前は、必須の項目がそろっていると自動で公開していた）
- 論文のページで、要旨を PDF の上に移動
- 論文の入力欄を日本語にし、「必須の項目」「論文の種類と版」「著者の情報」「SNS と構造化データ」に分けた
- 基本設定を 4 つのタブに分け、「公開ページの確認」を追加
- プラグインの一覧に「設定」のリンクを追加
- 必要な WordPress を 5.5 以上に変更
- マニュアルを、項目ごとのページに分けて作り直し。すべての入力欄・設定・知らせの文を、写真つきで説明

### Fixed
- 公開していない論文と、存在しない論文の URL が、「見つかりません」（404）にならない問題
- 要旨などの「<」や「&」、改行が、保存や表示で変わる問題
- BibTeX・RIS・ReDIF・JSON などの引用のファイルで、記号や日付の書き方が形式に合わない問題
- Google Scholar 向けの日付の書き方と、PDF の URL
- ブラウザやサーバーの設定によって、PDF が表示されないままになる問題
- ブロックテーマで、ヘッダーとフッターが正しく出ない問題
- URL の欄を打ち間違えると、前に入れた値（PDF など）が消える問題
- スマートフォンで、公開ページの一部がはみ出す問題

## [1.0.1] - 2026-02-05

### 変更
- プラグイン名を「Kashiwazaki SEO Preprint Landing Page Generator」に統一
- 内部的なコード整理とコメントの最適化

### 修正
- 投稿URLが `/paper/{ID}/` 形式で正しく返されるよう `post_type_link` フィルターを追加

## [1.0.0] - 2025-11-01

### 追加
- 論文のページ（`/paper/{ID}/`）、論文の一覧（`/paper/`）、サイトマップ（`/paper/paper-sitemap.xml`）
- Google Scholar の citation タグ、Dublin Core、構造化データ（JSON-LD）、OGP
- 引用のファイル 12 種類（BibTeX、RIS、ReDIF、JSON、APA、MLA、Chicago、IEEE、HTML、Plain Text と、要旨つきの 2 種類）
- 論文のページの中での PDF の表示
- 論文の情報の入力欄と、メディアからの PDF の選択
- 基本設定（一覧ページの題名、著者情報の表示、サイトマップ、引用の形式、5 種類の色のテーマ）
- 古い形の URL（`/paper/{ID}.html`）から、論文のページへの移動
- Kashiwazaki SEO Perfect Breadcrumbs のパンくずリストの表示

[1.0.2]: https://github.com/TsuyoshiKashiwazaki/wp-plugin-kashiwazaki-seo-preprint-landing-page-generator/releases/tag/v1.0.2-dev
[1.0.1]: https://github.com/TsuyoshiKashiwazaki/wp-plugin-kashiwazaki-seo-preprint-landing-page-generator/releases/tag/v1.0.1
[1.0.0]: https://github.com/TsuyoshiKashiwazaki/wp-plugin-kashiwazaki-seo-preprint-landing-page-generator/releases/tag/v1.0.0
