=== Include Content By Shortcode ===
Contributors: kashanshah
Tags: include, reusable content, shortcode, snippet, global content
Donate link: https://www.kashanshah.com
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Write content once, with its own CSS and JS, and include it anywhere with a shortcode or block. Edit it in one place and it updates everywhere.

== Description ==

Include Content By Shortcode works like PHP's `include`: you write a piece of content once and drop it into as many posts, pages and widgets as you like. Change it in one place and every page that uses it updates.

Good for taglines, banners, notices, call-to-action boxes, pricing tables, contact details, embed codes, or any HTML you repeat across a site.

**Features**

* An "Included Content" section in the admin for your reusable pieces.
* A shortcode for each piece, with a one-click Copy button: `[includedcontentbyshortcode slug="my-banner"]`.
* An "Included Content" block for the block editor, with a live preview.
* Optional custom CSS and JavaScript for each piece, with syntax highlighting. They are printed once per page, however many times the piece is used.
* JavaScript can go right after the content or in the page footer.
* A "Used on" box shows which posts and pages include each piece.
* Turn CSS, JS or content filters off for a single use.
* Safe by default. Only published pieces show to visitors, a piece that includes itself is stopped, and only users trusted with unfiltered HTML (usually Administrators and Editors) can write CSS and JS.

**Example**

Your tagline "The Best Of Its Kind" appears on twenty pages. Add it once under Included Content, paste its shortcode on those pages, and when the tagline changes, update it once.

== Installation ==

1. In WordPress go to Plugins → Add New, search for "Include Content By Shortcode", then install and activate it. Or upload the `include-content-by-shortcode` folder to `/wp-content/plugins/` and activate it.
2. Go to Included Content → Add New, write your content and publish it.
3. Copy the shortcode from the list and paste it where you want the content, or add the "Included Content" block.

== Frequently Asked Questions ==

= What is the shortcode? =

`[includedcontentbyshortcode slug="your-content-slug"]` or `[includedcontentbyshortcode id="123"]`. Each piece's shortcode is shown with a Copy button on the Included Content list and on its edit screen.

= What options does the shortcode take? =

* `slug` or `id`: which piece to include. If you give both, `id` is used.
* `css="false"`: leave out the piece's custom CSS here.
* `js="false"`: leave out the piece's custom JS here.
* `js_position="footer"` or `js_position="inline"`: where to print the JS. This overrides the setting.
* `apply_filters="false"`: skip WordPress content filters (see below).

= The shortcode duplicates my header or other elements when I use a page builder =

Add `apply_filters="false"`, for example `[includedcontentbyshortcode slug="my-banner" apply_filters="false"]`. This skips the `the_content` filter. Shortcodes inside the piece still run.

= Why can't I edit the Custom CSS or JS boxes? =

CSS and JavaScript run on every page that uses the piece, so only users with the `unfiltered_html` capability can change them. On a single site that usually means Administrators and Editors; on Multisite, only Super Admins.

= Can I use the visual editor for pieces? =

Yes. Go to Included Content → Settings and choose "Visual and HTML tabs". The default is HTML only, so your markup stays exactly as you typed it.

= Can I include one piece inside another? =

Yes. Shortcodes inside a piece are run. If a piece ends up including itself, directly or through another piece, the loop is stopped.

= Do pieces have their own public page? =

No. Since 1.0.0 pieces only appear where you include them. They are not listed in search results or on their own URLs.

= Developers: can I change the output? =

Use the `icbscbks_output` filter: `add_filter( 'icbscbks_output', function ( $html, $post, $atts ) { return $html; }, 10, 3 );`

== Screenshots ==

1. The Included Content list with shortcodes ready to copy.
2. Editing a piece, with custom CSS and JS boxes, the shortcode and "Used on".
3. The Included Content block in the block editor.
4. Settings.

== Changelog ==

= 1.0.0 =
* New: "Included Content" block for the block editor, with a live preview.
* New: Copy button for shortcodes on the list and the edit screen.
* New: "Used on" box shows which posts and pages include a piece.
* New: syntax highlighting in the Custom CSS and JS boxes.
* New: custom JS can be printed in the footer (a setting, and `js_position` per shortcode).
* New: the Settings page works again. Choose between the HTML editor (default) and the visual editor.
* New: `icbscbks_output` filter for developers.
* Security: saving custom CSS / JS now checks a nonce, edit permission and the `unfiltered_html` capability. Before, any user who could edit a piece could add JavaScript.
* Security: all admin output is escaped.
* Fix: a wrong `id` or `slug` no longer causes PHP warnings or errors on PHP 8.
* Fix: a piece that includes itself no longer loops forever.
* Fix: draft, private and trashed pieces no longer show to visitors.
* Fix: CSS and JS are printed once per page, even when a piece is used several times.
* Fix: shortcodes inside a piece now run when `apply_filters="false"` is used.
* Change: pieces no longer have their own public URL or appear in site search.
* Change: requires WordPress 5.8 and PHP 7.4. Tested up to WordPress 7.1.
* Translation ready.

= 0.5 =
* Added attribute 'apply_filters' to the shortcode. If set to false, the content will skip the_content filter. Default is true.
* Enhanced compatibility with WordPress 6.6.2.

= 0.4.1 =
* Custom Meta Boxes Enabled

= 0.3.0 =
* Rich editor enable/disable option added

= 0.2.1 =
* Slug parameter also added in shortcode

= 0.1 =
* CSS and JS options added.
* FAQs added to plugin directory page

= 0.0.9.6 =
* File-wise coded structure.
* Meta boxes for CSS and JS added.

= 0.0.9.3 =
* Updated readme files
* Installation instructions and screenshots added to plugin directory page.

= 0.0.9 =
* First Release

== Upgrade Notice ==

= 1.0.0 =
Security and stability release, with a new block and copy buttons. Existing shortcodes keep working. Custom CSS/JS can now only be edited by users with unfiltered_html (usually Administrators and Editors).
