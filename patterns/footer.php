<?php
/**
 * Title: Footer with contact details
 * Slug: bizbase/footer
 * Categories: bizbase, footer
 * Post Types: bizbase_element
 *
 * @package BizBase
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:bizbase/container {"contained": true, "styles": {"base": {"paddingTop": "64", "paddingBottom": "28", "backgroundColor": "var(\u002d\u002dcontrast)", "color": "var(\u002d\u002dbase-2)", "linkColor": "var(\u002d\u002dbase-3)", "linkHoverColor": "var(\u002d\u002daccent-3)"}}} -->
<!-- wp:bizbase/grid {"columns": 3, "columnsTablet": 3, "columnsMobile": 1, "gap": 40} -->
<!-- wp:bizbase/container -->
<!-- wp:bizbase/headline {"tagName": "p", "content": "{{site_title}}", "styles": {"base": {"fontSize": "22", "fontWeight": "700", "marginBottom": "8"}}} /-->
<!-- wp:bizbase/text {"content": "{{site_tagline fallback:One sentence about what you do and who you serve.}}"} /-->
<!-- /wp:bizbase/container -->
<!-- wp:bizbase/container -->
<!-- wp:bizbase/headline {"tagName": "h2", "content": "Visit", "styles": {"base": {"fontSize": "17", "marginBottom": "8"}}} /-->
<!-- wp:bizbase/text {"tagName": "address", "content": "Street address\u003cbr\u003eCity, State ZIP"} /-->
<!-- /wp:bizbase/container -->
<!-- wp:bizbase/container -->
<!-- wp:bizbase/headline {"tagName": "h2", "content": "Contact", "styles": {"base": {"fontSize": "17", "marginBottom": "8"}}} /-->
<!-- wp:bizbase/phone {"styles": {"base": {"marginBottom": "8"}}} /-->
<!-- wp:bizbase/text {"content": "\u003ca href=\"mailto:\"\u003eEmail address\u003c/a\u003e"} /-->
<!-- /wp:bizbase/container -->
<!-- /wp:bizbase/grid -->
<!-- wp:bizbase/text {"content": "© {{current_year}} {{site_title}}", "styles": {"base": {"fontSize": "14", "marginTop": "40", "marginBottom": "0"}}} /-->
<!-- /wp:bizbase/container -->
