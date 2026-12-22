<?php
/**
 * Title: Article template
 * Slug: bizbase/single-post
 * Categories: bizbase, posts
 * Post Types: bizbase_element
 *
 * @package BizBase
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:bizbase/container {"styles": {"base": {"maxWidth": "760", "marginLeft": "auto", "marginRight": "auto", "paddingTop": "48", "paddingBottom": "64"}}} -->
<!-- wp:bizbase/text {"content": "{{post_terms}}", "styles": {"base": {"fontSize": "14", "marginBottom": "8"}}} /-->
<!-- wp:bizbase/headline {"tagName": "h1", "content": "{{post_title}}", "styles": {"base": {"marginBottom": "12"}}} /-->
<!-- wp:bizbase/text {"content": "{{post_date}} · {{reading_time}} min read", "styles": {"base": {"color": "var(\u002d\u002dcontrast-2)"}}} /-->
<!-- wp:bizbase/image {"src": "{{featured_image}}", "size": "large", "priority": true, "imageStyles": {"base": {"width": "100%", "borderRadius": "8"}}, "styles": {"base": {"marginBottom": "28"}}} /-->
<!-- wp:bizbase/text {"tagName": "div", "content": "{{post_content}}"} /-->
<!-- wp:bizbase/container {"styles": {"base": {"marginTop": "48", "paddingTop": "32", "borderStyle": "solid", "borderColor": "var(\u002d\u002dbase)", "borderWidth": "1px 0 0"}}} -->
<!-- wp:bizbase/headline {"tagName": "h2", "content": "Read next", "styles": {"base": {"fontSize": "24", "marginBottom": "20"}}} /-->
<!-- wp:bizbase/query {"perPage": 2, "columns": 2, "excludeCurrent": true, "relatedTaxonomy": "category"} -->
<!-- wp:bizbase/image {"src": "{{featured_image}}", "url": "{{post_permalink}}", "size": "medium_large", "imageStyles": {"base": {"width": "100%", "aspectRatio": "3/2", "objectFit": "cover", "borderRadius": "8"}}, "styles": {"base": {"marginBottom": "16"}}} /-->
<!-- wp:bizbase/text {"content": "{{post_date}}", "styles": {"base": {"fontSize": "14", "color": "var(\u002d\u002dcontrast-2)", "marginBottom": "6"}}} /-->
<!-- wp:bizbase/headline {"tagName": "h3", "content": "{{post_title}}", "url": "{{post_permalink}}", "styles": {"base": {"marginBottom": "8"}}} /-->
<!-- wp:bizbase/text {"content": "{{post_excerpt trim:22}}", "styles": {"base": {"marginBottom": "0"}}} /-->
<!-- /wp:bizbase/query -->
<!-- /wp:bizbase/container -->
<!-- /wp:bizbase/container -->
