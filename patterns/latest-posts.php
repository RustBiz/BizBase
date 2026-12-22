<?php
/**
 * Title: Latest news
 * Slug: bizbase/latest-posts
 * Categories: bizbase, posts
 *
 * @package BizBase
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:bizbase/container {"tagName": "section", "align": "full", "contained": true, "styles": {"base": {"paddingTop": "80", "paddingBottom": "80"}, "mobile": {"paddingTop": "52", "paddingBottom": "52"}}} -->
<!-- wp:bizbase/headline {"tagName": "h2", "content": "Latest news", "styles": {"base": {"marginBottom": "28"}}} /-->
<!-- wp:bizbase/query {"perPage": 3} -->
<!-- wp:bizbase/image {"src": "{{featured_image}}", "url": "{{post_permalink}}", "size": "medium_large", "imageStyles": {"base": {"width": "100%", "aspectRatio": "3/2", "objectFit": "cover", "borderRadius": "8"}}, "styles": {"base": {"marginBottom": "16"}}} /-->
<!-- wp:bizbase/text {"content": "{{post_date}}", "styles": {"base": {"fontSize": "14", "color": "var(\u002d\u002dcontrast-2)", "marginBottom": "6"}}} /-->
<!-- wp:bizbase/headline {"tagName": "h3", "content": "{{post_title}}", "url": "{{post_permalink}}", "styles": {"base": {"marginBottom": "8"}}} /-->
<!-- wp:bizbase/text {"content": "{{post_excerpt trim:22}}", "styles": {"base": {"marginBottom": "0"}}} /-->
<!-- /wp:bizbase/query -->
<!-- /wp:bizbase/container -->
