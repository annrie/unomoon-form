=== Unomoon Form ===
Contributors: annrie
Tags: contact form, form, confirm, mail, shortcode
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 5.2.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shortcode-based contact form with a confirmation screen. A maintained fork of MW WP Form, tracking its security fixes and verified on WordPress 7.

== Description ==

Unomoon Form creates mail forms with confirmation screens using shortcodes. It is a GPL fork of MW WP Form by inc2734 / Web の相談所.

Unomoon Form は、ショートコードで確認画面付きのメールフォームを作成できます。MW WP Form の GPL フォークです。

= Why this fork exists =

The upstream project states on its official site that **development is halted except for vulnerability fixes**, that it **will not re-verify the plugin each time WordPress is updated**, and that users should consider migrating to another plugin. As of this writing, upstream is still marked "tested up to 6.4" while WordPress 7.2 has shipped.

This fork exists to do the two things upstream has stopped doing:

1. **Track upstream security fixes.** Every fix released upstream is ported here.
2. **Keep verifying against current WordPress.** Each release is tested on the latest WordPress.

Nothing about the form workflow is changed. If you are happy with MW WP Form and do not need either of the above, there is no reason to switch.

上流は公式サイトで「開発は脆弱性対応を除き停止」「WordPress のアップデートのたびに動作確認はしない」「他のプラグインへの乗り換えを検討してほしい」と表明しています。本フォークは、上流が行わなくなった **セキュリティ修正の追随** と **最新 WordPress での動作検証** を引き受けることを目的としています。フォームの作成フロー自体は変更していません。

= Differences from MW WP Form =

This fork migrates plugin identifiers, post types, shortcode prefixes, hooks, assets and admin labels to the `unomoon-form` / `unomoonform_*` namespace. **Shortcodes are not compatible**: `[mwform_text]` becomes `[unomoonform_text]`, and so on. The two plugins can therefore be installed side by side, but forms are not shared between them.

プラグイン識別子、投稿タイプ、ショートコード接頭辞、フック、アセット、管理画面ラベルを `unomoon-form` / `unomoonform_*` 名前空間へ移行しています。**ショートコードに互換性はありません。**

= Features =

* Shortcode-based form creation
* Confirmation screen
* Same-page or separate-page transitions
* Validation rules
* Admin notification email and automatic reply email
* Inquiry data storage
* Chart display for saved inquiry data
* Japanese translation available

主な機能: ショートコードによるフォーム作成／確認画面／同一URLまたは個別URLでの画面遷移／バリデーションルール／管理者宛メールと自動返信メール／問い合わせデータ保存／保存データのグラフ表示／日本語対応

= Documentation =

Japanese documentation, including how this fork differs from MW WP Form and the things people commonly trip over: https://cielos.phantomoon.com/unomoon-form/

= Credits =

Original plugin: MW WP Form by inc2734, currently maintained by Web の相談所.
Upstream repository: https://github.com/web-soudan/mw-wp-form
Upstream site: https://mw-wp-form.web-soudan.co.jp

= Third-party resources =

The following libraries are bundled with the plugin. No external scripts, styles or fonts are loaded at runtime.

* Chart.js (MIT) — renders the inquiry data charts. https://www.chartjs.org/ / https://github.com/chartjs/Chart.js
* jQuery UI "smoothness" theme CSS (MIT) — styles the date picker and admin widgets. https://jqueryui.com/ / https://github.com/jquery/jquery-ui
* jQuery UI MonthPicker 3.0.4 (GPL-3.0-or-later) — month picker widget. The bundled copy is modified to work with jQuery 4; the changes are listed at the top of `js/jquery-ui-month-picker/MonthPicker.js`, and its license text is in `js/jquery-ui-month-picker/LICENSE.txt`. https://github.com/KidSysco/jquery-ui-month-picker

== Installation ==

1. Upload the `unomoon-form` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the `Plugins` menu in WordPress.
3. Create a form from the Unomoon Form admin screen.
4. Place the generated shortcode on a page.

1. `unomoon-form` フォルダを `/wp-content/plugins/` へアップロードします。
2. 管理画面の「プラグイン」から有効化します。
3. Unomoon Form の管理画面でフォームを作成します。
4. 生成されたショートコードを固定ページなどに配置します。

== Frequently Asked Questions ==

= Can I use MW WP Form shortcodes as-is? =

No. This fork uses the `unomoonform_*` shortcode namespace. `[mwform_text]` becomes `[unomoonform_text]`, `[mwform_submitButton]` becomes `[unomoonform_submitButton]`, and so on. Hooks follow the same rule (`mwform_*` becomes `unomoonform_*`).

いいえ。`unomoonform_*` 名前空間を使用します。フックも同様です。

= Can I run this alongside MW WP Form? =

Yes. Identifiers, post types and database keys are all distinct, so the two plugins do not collide. Forms are not shared between them, so each form must be recreated.

はい。識別子・投稿タイプ・DBキーがすべて別なので衝突しません。ただしフォームは共有されないため、作り直しが必要です。

= What are the submit button attributes? =

`[unomoonform_submitButton confirm_value="..." submit_value="..."]`. One tag covers both screens: on the input screen it renders the "go to confirmation" button labelled with `confirm_value`, and on the confirmation screen it renders the send button labelled with `submit_value`.

Note that unrecognised attributes are silently ignored, and the Japanese defaults happen to read "確認画面へ" and "送信する" — so a misspelled attribute can still look correct. To place the buttons separately, use `[unomoonform_confirmButton]` and `[unomoonform_submitButton]`.

送信ボタンは `[unomoonform_submitButton confirm_value="..." submit_value="..."]` です。1つのタグが入力画面と確認画面の両方を兼ねます。**指定されていない属性は黙って無視される**ため、属性名を間違えても既定のラベルで正しく動いているように見えることがあります。

= How do I show custom fields with the "querystring" setting? =

With the setting enabled, `?post_id=123` fills placeholders such as `{post_title}` from post 123. Since 5.1.8.2, custom fields (post meta) are not filled from that post unless you allow their keys, because any visitor can choose the post ID. Allow them with a filter, for all forms or for one form:

`add_filter( 'unomoonform_querystring_allowed_meta_keys', fn () => array( 'event_date', 'venue' ) );`

`add_filter( 'unomoonform_querystring_allowed_meta_keys_unomoon-form-123', fn () => array( 'event_date' ) );`

Keys starting with an underscore and inquiry data are never shown. Without the setting, a form still shows the custom fields of the page it is placed on.

URL 引数を有効にしたフォームで、`?post_id=` で指定した投稿のカスタムフィールドを差し込むには、上のフィルターでキーを許可してください（5.1.8.2 から既定では差し込みません）。

= Can I use this with a page cache plugin? =

Yes. Since 5.2.0.2, pages that display a form tell page cache plugins not to store them, using the `DONOTCACHEPAGE` constant. A form on a stored page can not move on to the confirmation screen. If your cache does not support the constant (for example a server or CDN cache), exclude the pages with a form in its settings.

If a form is displayed on every page, such as in a sidebar or footer, no page is stored.

はい。5.2.0.2 から、フォームを表示するページは、ページキャッシュのプラグインに `DONOTCACHEPAGE` 定数で「保存しない」と伝えます。保存されたページのフォームは、確認画面へ進めないためです。この定数に対応していないキャッシュ（サーバーや CDN のキャッシュなど）を使っている場合は、その設定でフォームのページを除外してください。サイドバーやフッターなど、すべてのページにフォームを表示していると、どのページも保存されなくなります。

= Where should I report issues? =

Please use GitHub Issues: https://github.com/annrie/unomoon-form/issues

== Screenshots ==

1. Form editing screen. The form body is written with shortcodes, and the auto-reply mail settings sit beside it.
2. Form tag generator. Pick a field type and it builds the shortcode for you.
3. Validation rules and admin notification mail settings.
4. Saved inquiry data. Each form field becomes a column.
5. Chart built from the saved inquiry data.

== Changelog ==

Version numbers are `<upstream version>.<fork release>`. For example 5.1.6.1 is the first fork release that has caught up with upstream 5.1.6; a fix of our own on top of it would be 5.1.6.2, and catching up with upstream 5.1.7 would be 5.1.7.1. Releases before this plugin was submitted to the directory were published on GitHub only, and used a `-uno.N` suffix (5.1.6-uno.1). The suffix was dropped because stable tags here may contain only numbers and periods.

= 5.2.1.1 =
* Security: the `[unomoonform_file]` and `[unomoonform_image]` form tags now work only when they are written as they are in the saved form content. A tag broken up with an HTML tag could pass the check on saving and become an upload field when the form was displayed. Ported from upstream 5.2.1.
* Behavior change: for the same reason, upload fields added by filters such as `unomoonform_post_content_raw_<form key>`, or by other shortcodes, are no longer displayed and their files are not accepted. If such a field has the "No empty( with checkbox )" validation rule, remove the rule too, or the form can not be submitted. With `WP_DEBUG` enabled, a notice reports the fields that were not displayed.
* Behavior change: forms that are not published (drafts, private forms and so on) no longer accept submissions. They were never displayed, but data posted directly to them was accepted.
* Security: when the form content can not be checked for these two tags, for example because of an extremely long attribute, the changes to the content are not saved and a notice is displayed. They used to be saved without the check.
* Square brackets are now escaped in a form that stays as it is even when another plugin sanitizes the page again.
* Fixed fields whose name consists only of digits. Files of upload fields were not saved, and the values were missing from the inquiry data screens and the CSV.
* Fixed upload fields whose name contains a character such as `&`. The file name was not displayed on the confirmation screen.
* セキュリティ: `[unomoonform_file]` と `[unomoonform_image]` は、保存されているフォームの本文にそのまま書かれているものだけが動くようにしました。途中に HTML のタグを挟んで書くと、保存時の検査を通り抜け、表示するときにアップロード欄になることがありました。上流 5.2.1 の修正の移植です。
* 動作の変更: 同じ理由で、`unomoonform_post_content_raw_<フォームキー>` などのフィルターや、ほかのショートコードで足したアップロード欄は表示されなくなり、ファイルも受け付けません。その欄に「必須項目（チェックボックス）」のバリデーションルールを設定している場合は、ルールも外してください。残したままだとフォームを送信できません。`WP_DEBUG` を有効にすると、表示しなかった欄を知らせます。
* 動作の変更: 公開していないフォーム（下書きや非公開など）は、送信を受け付けなくなりました。画面には以前から表示されませんが、直接送られたデータは受け付けていました。
* セキュリティ: 極端に長い属性があるなどの理由で、この 2 つのタグを検査できないときは、本文の変更を保存せず、管理画面でお知らせします。以前は検査しないまま保存していました。
* 角かっこを、ほかのプラグインがページをもう一度サニタイズしても変わらない形でエスケープするようにしました。
* 名前が数字だけの項目の不具合を直しました。アップロード欄のファイルが保存されず、入力した値も問い合わせデータの画面と CSV に出ていませんでした。
* 名前に `&` などを含むアップロード欄で、確認画面にファイル名が出ない不具合を直しました。

= 5.2.0.3 =
* Fixed radio buttons, checkboxes and select boxes whose choices contain `&`. The choice was blank on the confirmation screen, and it was no longer selected after going back. Choices filled from a custom field had the same problem with characters such as `<` and `[`.
* Fixed choices written as "key:value": when a choice filled from a custom field contained `"`, the key was sent by e-mail instead of the value.
* Uninstalling the plugin now also deletes the inquiry data, attached files and chart settings of forms that had already been permanently deleted. Updating or deactivating the plugin does not delete anything.
* For developers: the choices passed to the field templates (`radio.php`, `checkbox.php`, `select.php`) are now plain text instead of HTML-encoded text. If your theme overrides these templates, escape the choices when you output them, as the bundled templates do.
* ラジオボタン、チェックボックス、セレクトボックスの選択肢に `&` があると、確認画面でその選択肢が空になり、「戻る」を押すと選択も外れる不具合を直しました。カスタムフィールドから差し込んだ選択肢では、`<` や `[` などの文字でも起きていました。
* 「キー:値」の形で書いた選択肢で、カスタムフィールドから差し込んだものに `"` があると、値ではなくキーがメールに載る不具合を直しました。
* プラグインをアンインストールすると、先に完全に削除していたフォームの問い合わせデータ、添付ファイル、グラフの設定も削除するようにしました。更新や停止では何も削除しません。
* 開発者の方へ: 項目のテンプレート（`radio.php`・`checkbox.php`・`select.php`）に渡す選択肢を、HTML 用に変換した文字から、変換していない文字に変えました。テーマでこのテンプレートを上書きしている場合は、同梱のテンプレートと同じように、出力するときにエスケープしてください。

= 5.2.0.2 =
* Fixed forms that could not move on from the input screen when a page cache plugin such as WP Super Cache had stored the page. Pages that display a form are no longer stored by cache plugins that support the `DONOTCACHEPAGE` constant. Please clear the page cache once after updating.
* If a form is displayed on every page, such as in a sidebar or footer, no page is stored.
* WP Super Cache などのページキャッシュのプラグインがフォームのページを保存していると、入力画面から先へ進めなくなる不具合を直しました。`DONOTCACHEPAGE` 定数に対応したキャッシュのプラグインは、フォームを表示するページを保存しなくなります。更新したあとに、ページキャッシュを一度消してください。
* サイドバーやフッターなど、すべてのページにフォームを表示していると、どのページも保存されなくなります。

= 5.2.0.1 =
* Security: Tightened output processing on the input, confirmation and complete screens. Square brackets in submitted values, and in values substituted from posts and users (`{post_title}`, `{display_name}`, post meta), are now always displayed as text. Ported from upstream 5.1.10 and 5.2.0.
* Shortcodes written in the complete message are displayed as text.
* Security: Options of the date picker and month picker are output as JSON with HTML tags and ampersands escaped. HTML tags are now removed from the options of the date picker, as they already were for the month picker.
* Security: Files are accepted only for the upload fields that the form actually displays.
* Behavior change: files attached to inquiry data are now deleted when the inquiry data is permanently deleted, including emptying the trash and uninstalling the plugin. Moving inquiry data to the trash does not delete them. Ported from upstream 5.2.0.
* Behavior change: uninstalling the plugin now also deletes forms and inquiry data that are in the trash, and forms saved as drafts together with their inquiry data.
* Behavior change: the `[unomoonform_file]` and `[unomoonform_image]` form tags can no longer be added to or changed in forms, and are no longer in the form tag generator. Those already saved in a form continue to work. Others are removed when the form is saved, leaving the text around them, and a notice lists what was removed from each form. Importing or duplicating a form counts as adding. Ported from upstream 5.2.0.
* Updated the admin notice for forms that use these two tags. It used to announce their removal in 5.2.
* Fixed a PHP 8.4 deprecation notice for an implicitly nullable parameter in the validation rule base class.
* The month picker hardening in upstream 5.1.10 has been in this fork since 5.1.9.1, so no change was needed.
* セキュリティ: 入力・確認・完了画面の出力処理を強化しました。送信された値と、投稿やユーザーの情報から差し込んだ値（`{post_title}`・`{display_name}`・カスタムフィールド）に含まれる角かっこは、常に文字として表示します。上流 5.1.10 と 5.2.0 の修正の移植です。
* 完了メッセージに書いたショートコードは、文字として表示します。
* セキュリティ: 日付選択と月選択の設定を、HTML のタグと `&` をエスケープした JSON で出力するようにしました。日付選択の設定からは、月選択と同じように HTML のタグを取り除きます。
* セキュリティ: ファイルは、フォームに実際に表示しているアップロード欄の分だけを受け付けるようにしました。
* 動作の変更: 問い合わせデータを完全に削除すると、添付ファイルも削除するようにしました。ゴミ箱を空にしたときと、プラグインをアンインストールしたときも同じです。ゴミ箱に移しただけでは消えません。上流 5.2.0 の変更の移植です。
* 動作の変更: プラグインをアンインストールすると、ゴミ箱にあるフォームと問い合わせデータ、下書きのフォームとその問い合わせデータも削除するようにしました。
* 動作の変更: `[unomoonform_file]` と `[unomoonform_image]` を、フォームに追加したり変更したりできなくしました。タグジェネレータにも出ません。保存済みのものは、今までどおり動きます。新しく書いたものはフォームの保存時に取り除き（まわりの文章は残ります）、どのフォームから何を取り除いたかを管理画面に表示します。フォームのインポートや複製も、追加として扱います。上流 5.2.0 の変更の移植です。
* この 2 つのタグを使っているフォームへの告知を、「5.2 で削除予定」から実際の動作に合わせて書き換えました。
* 検証ルールの基底クラスで出ていた、PHP 8.4 の非推奨の警告を直しました。
* 上流 5.1.10 の月選択の強化は、このフォークでは 5.1.9.1 で入れてあるため、変更はありません。

= 5.1.9.1 =
* Security: The inquiry data CSV export now prefixes a single quote to values that start with `=`, `+`, `-`, `@`, a tab or a line break. Spreadsheet apps such as Excel treat these as formulas, so a visitor could make a submitted value run as a formula when the CSV was opened (CSV injection). These values now show the leading quote in the file, including negative numbers such as `-1` and international phone numbers such as `+81-90-0000-0000`. If another system imports the CSV, check how it handles the quote. Ported from upstream 5.1.9.
* Upstream 5.1.9 also hardened the session cookie check. This fork has validated the cookie format and used a prefixed transient key since 5.1.6.2, so no change was needed.
* In the plugin's own scripts, replaced deprecated jQuery shorthand (`.click( fn )`, `.change( fn )` and the `:first` selector) with `.on()` and `.first()`, and toggled the tracking number field with `.prop( 'disabled' )` instead of `.removeAttr( 'disabled' )`, ahead of jQuery 4. WordPress 7.2 ships jQuery Migrate 3.6.0, which reports them in the console.
* The month picker field now works with jQuery 4. The bundled MonthPicker 3.0.4, which is no longer maintained upstream, called `$.isNumeric`, `$.trim` and `$.isFunction`, which jQuery 4 removed, so the picker did not open on sites whose theme loads jQuery 4. The bundled copy is now the readable source with those calls replaced (and `$.proxy` and the event shorthand as well), instead of the minified file.
* Fixed the previous / next year buttons of the month picker, which stayed disabled unless `MinMonth` or `MaxMonth` was set (an incompatibility with jQuery UI 1.12 and later).
* Hardened the month picker: it no longer builds HTML by joining the field id or option strings, `AltField` is looked up as a selector only, and HTML tags are stripped from the options in the `js` attribute.
* Tested on WordPress 7.2.
* セキュリティ: 問い合わせデータの CSV 出力で、先頭が `=`・`+`・`-`・`@`・タブ・改行の値の前に `'` を付けるようにしました。Excel などはこれらを数式として扱うため、送信された値が CSV を開いたときに数式として動くおそれがありました（CSV インジェクション）。`-1` のような負の数や、`+81-90-0000-0000` のような国際電話番号も、ファイル上では先頭に `'` が付きます。CSV をほかのシステムに取り込んでいる場合は、`'` の扱いを確かめてください。上流 5.1.9 の修正の移植です。
* 上流 5.1.9 のもう 1 つの修正（セッションの Cookie の検証）は、このフォークでは 5.1.6.2 から入っているため、変更はありません。
* jQuery 4 に備えて、このプラグイン自身の JS にある非推奨の書き方（`.click( fn )`・`.change( fn )`・`:first`）を `.on()` と `.first()` に置き換えました。問い合わせ番号の入力欄の有効・無効も、`.removeAttr( 'disabled' )` ではなく `.prop( 'disabled' )` で切り替えます。
* 月選択フィールドが jQuery 4 で動くようにしました。同梱の MonthPicker 3.0.4 は上流の更新が止まっていて、jQuery 4 で削除された `$.isNumeric`・`$.trim`・`$.isFunction` を使っていたため、テーマが jQuery 4 を読み込むサイトでは選択画面が開きませんでした。minify 済みのファイルをやめ、これらの呼び出し（あわせて `$.proxy` とイベントの省略形）を置き換えた、読めるソースを同梱します。
* 月選択の前の年・次の年のボタンが、`MinMonth` か `MaxMonth` を指定しないと押せないままだった不具合を直しました（jQuery UI 1.12 以降との相性の問題です）。
* 月選択の守りを固めました。フィールドの id や設定の文字列をつないで HTML を組み立てるのをやめ、`AltField` はセレクタとしてだけ扱い、`js` 属性の設定からは HTML のタグを取り除きます。
* WordPress 7.2 で動作を確認しました。

= 5.1.8.2 =
* Security: With the "querystring" setting, custom fields (post meta) are no longer filled from the post given by `post_id` unless their keys are allowed with the new `unomoonform_querystring_allowed_meta_keys` filter (or `unomoonform_querystring_allowed_meta_keys_<form key>` for one form). Any visitor can choose the post ID, so a form placeholder such as `{email}` could read that meta key from any public post, including values stored by other plugins. Post properties such as `{post_title}` are not affected, and neither are forms without the setting, which still read the page they are placed on.
* With `WP_DEBUG` enabled, a notice reports a placeholder left empty for this reason.
* セキュリティ: 「URL 引数」がオンのフォームでは、`post_id` で指定した投稿のカスタムフィールドを、`unomoonform_querystring_allowed_meta_keys` フィルターで許可したキーだけ差し込むようにしました。投稿 ID は訪問者が選べるので、`{email}` などの記号から、ほかのプラグインが公開投稿に保存したメタまで読めました。`{post_title}` などの投稿の項目と、URL 引数がオフのフォームは今までどおりです。

= 5.1.8.1 =
* Security: Tighten access control when a form looks up a post through the `post_id` query string (the "querystring" setting). The check now requires the post to be publicly viewable, not merely in the "publish" status. Inquiry data is saved as "publish" under a non-public post type, so a form containing placeholders such as `{email}` could display another visitor's submitted values. Inquiry data post types are also rejected by name, so a filter that makes them viewable cannot reopen this. Ported from upstream 5.1.7 (re-released upstream as 5.1.8 without code changes).
* セキュリティ: 「URL 引数」で `post_id` の投稿を参照するとき、公開状態だけでなく、投稿タイプも公開かどうかを確かめるようにしました。問い合わせデータは非公開の投稿タイプに「公開」の状態で保存されるため、他人が送った内容を表示できました。上流 5.1.7 の修正の移植です。
* Behavior change: published posts of post types that are not publicly queryable (for example a custom post type registered with `public => false`) are no longer substituted through `post_id`. Placeholders for them now stay empty.

= 5.1.6.3 =
* Resolved all Plugin Check warnings. Intentional `error_log()` calls (mail delivery and upload failures) and the transient-cached direct query are now annotated with the reason; template variables set by `_render()` are marked as method-local.
* Replaced the no-op error handler around the session cookie with a `headers_sent()` guard, matching the CSRF cookie code.
* Added a plugin icon for the WordPress.org directory.

= 5.1.6.2 =
* Renamed the plugin from "Uno WP Form" to "Unomoon Form" to comply with the WordPress.org naming rules. All identifiers moved to the `unomoon-form` / `unomoonform_*` namespace: shortcodes are now `[unomoonform_*]`, hooks `unomoonform_*`, the form post type `unomoon-form`. Sites migrating from Uno WP Form must run the migration script shipped in the GitHub repository (`tools/migrate-from-uno-wp-form.php`).
* Replaced Google Charts with a bundled copy of Chart.js, and bundled the jQuery UI theme CSS. The plugin no longer loads anything from external servers.
* Security: Bound session data to a plugin-prefixed transient key and validate the session cookie format.
* Security: Sanitize all request input (nonce values, settings, inquiry data, chart settings, query strings, server variables) and escape placeholder values substituted into form content.
* Security: Use `wp_handle_upload()` for temporary file uploads and generate attachment metadata for saved files.
* Removed the mail debug log written to the uploads directory.
* Moved inline scripts and styles to `wp_add_inline_script()` / `wp_add_inline_style()`.
* Added direct-access guards to every PHP file.
* Translations are now delivered through translate.wordpress.org instead of bundled files.

= 5.1.6.1 =
* Changed the version numbering scheme, dropping the `-uno.N` suffix. Same code as 5.1.6-uno.1 on GitHub.
* Security: Neutralize shortcode syntax in values rendered on the completion screen. A shortcode typed into a form field was executed when the completion screen substituted the value. Ported from upstream 5.1.5.
* Security: Tighten output escaping on the inquiry data list screen. Meta keys derive from mail-content tags and were printed verbatim into HTML id / class attributes and the Screen Options panel. Column identifiers are now mapped to safe slugs. Ported from upstream 5.1.5 and 5.1.6.
* Security: Add output escaping to the dynamic column labels, `response_status` and `admin_mail_to`. Ported from upstream 5.1.5.
* Tested on WordPress 7.1.

= 5.1.4.1 =
* Initial release of the fork, based on MW WP Form 5.1.4.
* Migrated identifiers, post types, shortcode prefixes, hooks, assets and admin labels to the `uno-wp-form` / `unoform_*` namespace (renamed again to `unomoon-form` / `unomoonform_*` in 5.1.6.2).

== Upgrade Notice ==

= 5.2.1.1 =
Upload fields now work only when written directly in the saved form; those added by filters or other shortcodes stop working. Unpublished forms no longer accept submissions. アップロード欄は、保存したフォームに直接書いたものだけが動きます。フィルターなどで足したものは使えません。非公開のフォームは送信を受け付けません。

= 5.2.0.3 =
Fixes choices with `&` that were blank on the confirmation screen. Uninstalling now also deletes inquiry data of already deleted forms. `&` を含む選択肢が確認画面で空になる不具合を直しました。アンインストールすると、削除済みのフォームの問い合わせデータも消えます。

= 5.2.0.2 =
Fixes forms that could not be submitted when a page cache plugin had stored the page. Clear the page cache once after updating. キャッシュされたページのフォームが送信できない不具合を直しました。更新後にページキャッシュを一度消してください。

= 5.2.0.1 =
Security release. Permanently deleting inquiry data now also deletes its attached files. File and image fields can no longer be added. 問い合わせデータを完全に削除すると添付も消えます。ファイル欄と画像欄は追加できません。

= 5.1.9.1 =
Security: the CSV export now prefixes `'` to values starting with `=`, `+`, `-`, `@`, a tab or a line break (CSV injection), including `-1` and `+81-...` phone numbers. Ported from upstream 5.1.9. Also tested on WordPress 7.2; the month picker now works with jQuery 4.

= 5.1.8.2 =
Security hardening. Forms with the "querystring" setting no longer fill custom fields from the post given by `post_id` unless the keys are allowed with the `unomoonform_querystring_allowed_meta_keys` filter. See the FAQ.

= 5.1.8.1 =
Security release. If a form has the "querystring" setting enabled, its placeholders could display submitted inquiry data looked up by `post_id`. Updating is recommended. Posts of non-public post types are no longer substituted through `post_id`.

= 5.1.6.2 =
The plugin was renamed to Unomoon Form and every identifier changed. If you are upgrading from Uno WP Form, back up your database and run the migration script from the GitHub repository before activating this version. Also a security hardening release.

= 5.1.6.1 =
Security release. Fixes shortcode execution on the completion screen, which is reachable by unauthenticated visitors, and tightens output escaping on the inquiry data list screen. Updating is recommended.
