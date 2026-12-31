# NExT theme.json Setup — 実装ガイド

## プラグイン概要

有効化されているテーマの `theme.json` を WordPress 管理画面から GUI で閲覧・編集・保存できるプラグイン。
テーマファイルは**書き換えない**。オーバーライド設定を DB に保存し、フィルターフックで適用する。

- **プラグイン名**: NExT theme.json Setup
- **スラッグ / テキストドメイン**: `next-theme-json-setup`
- **必要 WP バージョン**: 6.6+（theme.json v3）

## ディレクトリ構成

```
NExT-theme-json-setup/
├── next-theme-json-setup.php                    # メインプラグインファイル
├── includes/
│   ├── class-next-theme-json-override.php       # wp_theme_json_data_theme フィルター + DB 読み書き
│   ├── class-next-theme-json-rest-api.php       # REST API エンドポイント
│   └── class-next-theme-json-admin-page.php    # 管理画面ページ登録・描画
├── assets/
│   ├── js/
│   │   └── admin.js                             # 管理画面フロントエンド（vanilla JS）
│   └── css/
│       └── admin.css                            # 管理画面スタイル
├── SPEC.md
└── CLAUDE.md
```

## 実装方針

### theme.json のオーバーライド方式

テーマの `theme.json` は**読み取り専用**（絶対に書き換えない）。

```
theme.json カスケード（低 → 高）
default < blocks < theme ← プラグインはここに注入 < user
```

- プラグインの設定は `wp_options`（キー: `next_theme_json_setup_overrides`）に JSON 文字列で保存
- `wp_theme_json_data_theme` フィルターで実行時にマージ → テーマ設定をオーバーライド
- `WP_Theme_JSON_Data::update_with()` を使用
- フィルターは `init` ではなくプラグイン読み込み時に登録する（テーマの theme.json データはキャッシュされ、計算後はフィルターが呼ばれないため）
- **user 階層（`wp_theme_json_data_user`）には注入しない**: ブロックエディター・サイトエディターは REST API（`/wp/v2/global-styles/themes/{stylesheet}` と `/wp/v2/global-styles/{id}`）から設定を組み立て直すため、user 階層のフィルターで入れた値はエディターに届かない

### REST API

- ベースルート: `/wp-json/next-theme-json/v1/`
- `GET  /theme-json`       — テーマの theme.json を読み取り（参照用・読み取り専用）
- `GET  /override`         — プラグインのオーバーライド設定を取得
- `POST /override`         — プラグインのオーバーライド設定を保存（wp_options に書き込み）
- `POST /override/reset`   — オーバーライド設定を削除（wp_options から削除）
- 権限チェック: `current_user_can('edit_theme_options')`
- nonce: `wp_rest`（`wp_create_nonce('wp_rest')`）

### 管理画面

- メニュー位置: 外観（`appearance`）サブメニュー
- ページスラッグ: `next-theme-json-setup`
- タブ①「オーバーライド設定」: 編集可能な JSON エディター
- タブ②「テーマの theme.json（参照）」: 読み取り専用表示

### コーディング規約

- WordPress Coding Standards (WPCS) 準拠
- ファイル名: `class-{クラス名のハイフン化}.php`（例: `Next_Theme_Json_Rest_Api` → `class-next-theme-json-rest-api.php`）
- 配列は `array()` 記法（短縮記法 `[]` は使わない）
- すべてのクラス・メソッドに docblock を付ける
- インラインコメントは `.` `!` `?` で終わる

## 実装ログ

| 日付 | 内容 |
|---|---|
| 2026-03-25 | CLAUDE.md 作成、実装開始 |
| 2026-03-25 | 全ファイル初期実装完了（v0.1.0） |
| 2026-03-25 | テーマファイル非破壊方式に変更。wp_theme_json_data_user フィルター + wp_options 保存に移行。WPCS 違反修正・ファイルリネーム対応 |
| 2026-03-25 | トグルスイッチ UI 実装。theme.json v3 のブール設定 32 項目をカテゴリ別に列挙。OnyX 風サイドバー＋設定行デザイン。 |
| 2026-03-25 | セキュリティ・実装レビュー対応。uninstall.php 追加、フルパス漏洩修正、ペイロードサイズ制限・アローリスト追加、is_admin() ガード追加。 |
| 2026-06-22 | テスト・リリース環境整備（wp-plugin-dev スキル）。composer/npm/wp-env/phpcs/phpunit（Unit 3・Integration 12）/Playwright e2e（3）/husky pre-commit/GitHub Actions CI・Release を追加。phpcs は日本語コメント前提で体裁系 4 sniff を除外。wp-env は file mapping を外し、tests 環境は lifecycleScripts.afterStart で自動有効化。CI 修正: composer platform を PHP 8.0 固定、Plugin Check に slug 指定＋plugin_repo 除外、MySQL に DB 作成させ Unit/Integration を分離実行。v0.1.0 リリース。 |
| 2026-06-22 | theme.json v3 対応の差分更新（v0.2.0）。SPEC.md を非破壊オーバーライド方式＋v3 に全面改訂。admin.js のトグルを 35→45 に拡充（background、color.heading/button/caption、dimensions.aspectRatio/defaultAspectRatios、spacing.defaultSpacingSizes、typography.textAlign/defaultFontSizes）。v3 のフル機能に合わせ最低 WP を 6.6 に引き上げ（ヘッダー/phpcs/README/CLAUDE）。 |
| 2026-08-07 | WordPress 7.1 の theme.json 変更点を調査（Make WordPress Core 公式記事・Gutenberg trunk スキーマで裏取り）し、追加プロパティに対応（v0.3.0）。admin.js のトグルを 45→48 に拡充: `settings.background.gradient`、`settings.dimensions.minWidth`、新カテゴリ「ブロックの表示/非表示」の `settings.blockVisibility.allowEditing`。`settings.viewport`（オブジェクト型）・`styles.typography.textShadow`・`styles.dimensions.minWidth`・ブロック別 `@tablet`/`@mobile`・`core/navigation-link` の疑似クラス拡張は非ブール／styles 配下のため既存の Raw JSON 編集モードでの対応に留め、SPEC.md に追記。最低 WP バージョンは 6.6 のまま据え置き（新設定は未対応環境でも保存のみ可能・無害）。 |
| 2026-08-09 | Gutenberg PR #79104（`settings.viewport.mobile` / `tablet` のブレークポイント幅指定）に対応した専用 UI を追加（v0.4.0、ブランチ `feature/viewport-breakpoint-settings`）。新カテゴリ「ビューポート」を追加し、有効化トグル＋幅入力を実装。幅入力は px/em/rem の単位切り替えが必要なため、独自実装ではなく WordPress コアの `UnitControl`（`wp-components`）をそのまま採用: `wp-element` / `wp-components` をスクリプト依存に追加し、`wp.element.createElement` で `admin.js`（ビルド工程なし）から直接マウント。コアコンポーネント未読み込み時はテキスト入力にフォールバック。単位はバックエンドの検証パターン（`^(?:\d+|\d*\.\d+)(?:px\|em\|rem)$`）と合わせ px/em/rem のみに制限。SPEC.md に反映、e2e テストを 1 件追加。 |
| 2026-08-09 | WordPress 標準の翻訳ファイルに準拠した多言語対応を追加（v0.5.0、ブランチ `feature/i18n-support`）。PHP: rest-api.php の未ラップだった 5 文字列を `__()`/`sprintf()` で修正。JS: `admin.js` の全文字列（カテゴリ/設定ラベル・説明など約 120 件）を `wp.i18n.__()`/`sprintf()` でラップし、`wp-i18n` をスクリプト依存に追加、`wp_set_script_translations()` を登録。`languages/` に `.pot`（147 msgid）と英語翻訳一式（`.po`/`.mo`/JS 翻訳 JSON）を同梱。**重要な発見**: `wp i18n make-json` は本プラグインの構成（`wp_set_script_translations()` に明示 `$path` あり）では不正なファイル名（md5 ハッシュベース）を生成するバグがあり、WordPress コアが実際に探すのは `{domain}-{locale}-{スクリプトハンドル}.json` 形式のため手動リネームが必要（SPEC.md に手順を明記）。テスト環境の課題: PHPUnit Integration テストはプラグインを muplugins_loaded で直接 require するため `WP_Textdomain_registry` が Domain Path を認識できず JIT 自動読み込みが機能しない → `load_textdomain()` を明示的に呼んで翻訳内容を検証する方式に変更（実サイトでの JIT 動作は wp eval・e2e で別途確認）。wp-env の開発/テスト環境はソース言語（日本語）に合わせ `ja` に固定（既存 e2e テストの日本語表示前提を維持）、英語表示の確認は wp-cli 経由でサイト言語を一時切り替えする専用 e2e テストを追加（ブラウザ UI 経由のフォーム操作は不安定だったため `child_process` 経由の wp-cli 呼び出しに変更）。README.md / README.en.md / SPEC.md に翻訳ファイルの構成・新規言語の追加手順を記載。 |
| 2026-10-30 | WordPress 7.2（beta3）の theme.json 変更点に対応（v0.6.0、ブランチ `feature/wp-7-2-support`）。Make Core「Roadmap to 7.2」と、ローカル 7.2-beta3 コアの `WP_Theme_JSON::VALID_SETTINGS` / `VALID_STYLES` / `@since 7.2.0` 注記で裏取り。admin.js のトグルを 48→54 に拡充: `background.backgroundClip`・`typography.textShadow`・`typography.defaultTextShadowPresets`（7.2）、`position.fixed`（7.2 でビューポート別指定に対応）、未対応だった `dimensions.width` / `height`（7.0）。`typography.textIndent`（`"subsequent"` / `"all"` / `false`）は文字列値のため、設定単位の `type: 'select'` と `buildSelectSettingRow()` を新設してセレクトボックスで編集。トグル行はテーマ値が配列（`backgroundClip: ["text"]` など）でも有効表示になるよう `isSettingEnabled()` / `formatSettingValue()` を追加。コアの 7.2 `theme.json` と突き合わせ、既存の `wpDefault` の誤り 6 件を修正（`background.gradient`・`color.heading` / `button` / `caption`・`typography.letterSpacing` を true、`color.link` を false）。`elements.label`・`textInput` / `select` の状態指定・`textShadowPresets` などの styles／プリセットは Raw JSON モード対応とし、SPEC.md に追記。翻訳: `.pot` 再生成・英語 `.po`/`.mo`/JS JSON を更新（17 msgid 追加）。**注意**: `wp i18n make-json` の出力 JSON の `source` が `assets/js/a.js` と不正になったため、リネームに加えて `assets/js/admin.js` に手動で修正した。e2e テストを 1 件追加（textIndent セレクト）。 |
| 2026-10-30 | issue #6〜#8 の残作業（v0.6.0 のまま）。#8: `blockGap` の `wpDefault` を `null` にし「未設定（テーマが対応していない扱い）」を表示、説明文に true/false/未設定の違いを明記。`appearanceTools` はコアの `do_opt_in_into_settings()` が origin ごとに未指定項目だけを true にする仕様のため、実効値を「上書き → 外観ツール（上書き側）→ テーマ → 外観ツール（テーマ側）→ WP デフォルト」の順で求める `getInheritedValue()` と `APPEARANCE_TOOLS_OPT_INS`（コア定数と一致）を追加（上書き側で ON にするとテーマの明示 false も true になることを wp-env 7.2-beta3 で確認）。#6: SPEC.md に textShadowPresets の CSS クラス、Group の縦横別 blockGap、position のビューポート別指定、7.2 の挙動変更を追記。**blockGap の注意は issue の想定と異なり、プリセット参照（`var:preset|spacing|50`）も `var(...)` に変換済みのため除外される**ことを 7.2-beta3 で確認（列数＋最小列幅を両方指定した grid の列幅計算で 0.5em にフォールバック）。検証は `.wp-env.override.json` で `core` を 7.2-beta3 の zip に切り替えて実施（dev/tests 両方が切り替わり、`wp core update-db` が必要）。**未解決**: ブロックテーマでは投稿エディターも `GlobalStylesRenderer` が REST（`/wp/v2/global-styles/themes/{stylesheet}` + ユーザー CPT の生データ）から `__experimentalFeatures` を再計算するため、`wp_theme_json_data_user` で注入した上書き設定がエディターの操作欄に反映されない（フロントの CSS と PHP 側の設定には反映される）。e2e テストを 1 件追加。 |
| 2026-10-30 | 上書きの注入先を user レベル（`wp_theme_json_data_user`）から theme レベル（`wp_theme_json_data_theme`）に変更（v0.6.0）。前項の未解決事項（ブロックテーマのエディターが REST `/wp/v2/global-styles/themes/{stylesheet}` から設定を作り直すため、user レベルの上書きが操作欄に反映されない）への対応。この REST は theme レベルまでをマージして返すため、theme レベルに注入すればエディターにも反映される。優先順位は「テーマ（子テーマ・テーマサポート含む）< プラグイン < サイトエディターでユーザーが保存したグローバルスタイル」に変わる（README / SPEC に明記）。7.2-beta3 の投稿エディターで確認: `backgroundClip: true` で「Clip」表示、`textShadow: false` で「Text shadow」非表示、`defaultTextShadowPresets: false` で Light / Strong が消え上書きで定義したプリセットのみ表示。フロント CSS への反映も確認。Integration テストを 2 件追加（theme レベルへの登録、REST のテーマ用グローバルスタイルへの反映。旧実装では後者が失敗することを確認済み）。注意: Integration テストはテスト用 DB を作り直すため、続けて e2e を流す前に `wp plugin activate` と `wp site switch-language ja` が必要。 |
| 2026-11-20 | WordPress 7.2-RC1 で動作確認（v0.6.0 のまま、コード変更なし）。`.wp-env.override.json` の `core` を RC1 の zip に切り替えて phpcs・Unit 3・Integration 18・e2e 8 がすべて成功。beta3 と RC1 のコアを比較し、`class-wp-theme-json.php` / resolver / global-styles REST / `wp-includes/theme.json` は型注釈とリファクタリングのみで仕様変更なしと確認。**仕様変更 1 件**: `wp_sanitize_block_gap_value()` が `var(--名前)` だけの値を通すようになり、プリセット参照の blockGap が grid の列幅計算でも使われるようになった（`clamp()` / `calc()` は引き続き `0.5em` にフォールバック）。SPEC.md の該当箇所を更新。 |
| 2026-11-25 | WordPress 7.2-RC3 で動作確認（v0.6.0 のまま、コード変更なし）。phpcs・Unit 3・Integration 18・e2e 8 がすべて成功。RC1 と RC3 のコアを比較し、theme.json・グローバルスタイル・block-supports・style-engine 関連のファイルに差分がないことを確認（blockGap の `var(--名前)` 許可も RC1 と同じ）。注意: ホストの PHP が 8.6 になり、ホストで `composer run test:unit` を実行すると vendor の PHPUnit 9 / Mockery / Brain Monkey が「コンストラクタからの戻り値」の Deprecated を出力して Risky 1 件になる（プラグインのコードは無関係。wp-env コンテナ内の PHP 8.3 では Risky なし）。 |
| 2026-12-02 | WordPress 7.2-RC4 で動作確認（v0.6.0 のまま、コード変更なし）。phpcs・Unit 3・Integration 18・e2e 8 がすべて成功。RC3 と RC4 のコアを比較し、PHP 側の theme.json・グローバルスタイル・block-supports・style-engine 関連に差分なし、`block-editor.js` / `editor.js` もビルド時の変数名の変化とリッチテキスト・アイコンの修正のみと確認。7.2 の既定テーマは新しい同梱テーマ **Ipsum**（`WP_DEFAULT_THEME`）。RC4 では Ipsum の theme.json のフォントサイズのスラッグ（`2-x-large` → `xx-large`）が変わったのみ。wp-env の開発環境で Ipsum に切り替えて、プラグインの REST（`/theme-json`）、上書き設定の反映（`wp_get_global_settings()` と REST `/wp/v2/global-styles/themes/ipsum`）を確認し、Twenty Twenty-Five に戻した。 |
| 2026-12-04 | プラグインで有効にした設定がブロックエディターに反映されない不具合を修正（v0.5.1、ブランチ `fix/apply-overrides-in-block-editor`）。例: `settings.typography.writingMode` を有効にしても段落ブロックのタイポグラフィに「方向」が出ない。原因: ブロックエディターは REST API の `/wp/v2/global-styles/themes/{stylesheet}`（theme 階層までの合成）と `/wp/v2/global-styles/{id}`（DB の wp_global_styles の中身そのもの）から設定を組み立て直すため、`wp_theme_json_data_user` で注入した値が届かない（PHP 側の `wp_get_global_settings()` とフロントエンドには反映されるので気づきにくい）。対応: 注入先を `wp_theme_json_data_theme` に変更し、テーマの theme.json データのキャッシュ前に確実に効くよう、フィルター登録を `init` からプラグイン読み込み時（`next_theme_json_setup_register_override()`）に移動。これに伴い、サイトエディターの「スタイル」で利用者が変えた値（user 階層）がプラグインの設定より優先されるようになった（theme.json を直接編集した場合と同じ挙動）。テスト: Unit に `register()` のフック登録先、Integration に REST API のテーマ階層への反映（`PluginTest`）を追加。 |
| 2026-12-04 | main の v0.5.1（`fix/apply-overrides-in-block-editor`、#11）と Playground 対応（#10）を `feature/wp-7-2-support` にマージ。v0.5.1 は本ブランチと同じく注入先を `wp_theme_json_data_theme` に変更した修正で、さらにフィルター登録を `init` からプラグイン読み込み時に移している（本ブランチになかった改善として採用）。コンフリクトの解消方針: バージョンは 0.6.0 を維持、README の注入先の説明は main（リリース済み）の文面に揃え、SPEC.md は main の文面に本ブランチの `appearanceTools` の説明を追記、override クラスの docblock は本ブランチの詳しい説明を維持。テストは両方の追加分（本ブランチの Integration 2 件、main の Unit 1 件・`PluginTest`）をすべて残した。 |
| 2026-12-08 | WordPress 7.2-RC6 で動作確認（v0.6.0 のまま、コード変更なし）。main（v0.5.1）取り込み後の状態で phpcs・Unit 4・Integration 19・e2e 8 がすべて成功。RC4 と RC6 のコアを比較し、PHP 側の theme.json・グローバルスタイル・block-supports・style-engine 関連に差分なしと確認。エディターの JS（`block-editor.js` / `edit-site.js` など）は変数名の連番を正規化して比べ、メニューがフォーカス喪失時に閉じる修正などのみで theme.json の設定には無関係。Ipsum は CSS とパターンのみの変更で、Ipsum に切り替えての上書き設定の反映（`wp_get_global_settings()` と REST `/wp/v2/global-styles/themes/ipsum`）も再確認した。 |
| 2026-12-09 | WordPress 7.2 正式版（日本語版 `https://ja.wordpress.org/wordpress-7.2-ja.zip`、2026-12-09 01:07 公開を確認）で動作確認（v0.6.0、コード変更なし）。`.wp-env.override.json` の `core` を日本語版 zip に切り替え、開発・テスト環境とも `7.2` / パッケージ `ja` / サイト言語 `ja` を確認。phpcs・Unit 4・Integration 19・e2e 8 がすべて成功。RC6 と比べた差分は言語ファイルを除くと `version.php` と同梱 Akismet の `readme.txt` のみ。既定テーマ Ipsum でも上書き設定の反映（`wp_get_global_settings()` と REST `/wp/v2/global-styles/themes/ipsum`）を確認した。 |
| 2026-12-09 | PR #12 の CI 失敗を修正（v0.6.0、プラグイン本体の変更なし）。① PHPUnit（WP 6.8）: REST のテーマ用グローバルスタイルへの反映テストが 7.2 で追加された `typography.textIndent` を使っていたため、6.8 ではコアが未知の設定として除去して失敗 → WP 7.2 未満ではスキップ（6.6 以降でも有効な設定での検証は main 由来の `PluginTest` が担う）。② e2e: 7.2 の新規インストールでは既定テーマが Ipsum（`appearanceTools: true`）になり、外観ツールのトグルをクリックすると OFF になって失敗。Twenty Twenty-Five も `appearanceTools: true` で同じく失敗し、ローカルで成功していたのは Integration テストが DB を作り直した後に有効テーマが存在しない `default` になっていたためと判明。テーマに左右されないよう、e2e 専用の最小ブロックテーマ `tests/e2e/fixtures/ntjs-e2e-theme`（theme.json は `version` のみ）を `.wp-env.json` の tests 環境に追加し、`afterStart` で有効化するようにした。`wp-env clean tests` 後の新規状態で phpcs・Unit 4・Integration 19・e2e 8 がすべて成功。 |
| 2026-12-31 | セキュリティ監査の修正（v0.6.1、PR #14）。【中】上書き設定は theme レベル（信頼されるデータ）として出力され、コアの `edit_css` / `unfiltered_html` チェックを通らないため、`unfiltered_html` を持たないユーザー（マルチサイトのサイト管理者など）が `styles.css` や `"red;}body{...}"` で任意の CSS を出力できた → 保存時に `css` キーと `{ } ; < > \` を含むキー・値を 403 で拒否（`Next_Theme_Json_Override::find_unsafe_css_value()`）。コアの `remove_insecure_properties()` は宣言の脱出を通し、ブール設定も消すため不採用。WP 7.2 では `</style>` はコアがエスケープするためスクリプト実行には至らないことを Playground で確認。【低】JSON オブジェクト以外の保存で TypeError（500）→ 400。翻訳 2 件追加（gettext が無い環境のため `.mo` は自作スクリプトで生成。`hash_addr` を表の末尾にしないと WordPress の MO 読み込みが失敗する点に注意）。 |
