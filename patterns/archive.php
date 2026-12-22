<?php
/**
 * Title: Archive template
 * Slug: bizbase/archive
 * Categories: bizbase, posts
 * Post Types: bizbase_element
 *
 * @package BizBase
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:bizbase/container {"styles": {"base": {"paddingTop": "48", "paddingBottom": "64"}}} -->
<!-- wp:bizbase/headline {"tagName": "h1", "content": "{{archive_title}}", "styles": {"base": {"marginBottom": "8"}}} /-->
<!-- wp:bizbase/text {"content": "{{archive_description}}"} /-->
<!-- wp:bizbase/query {"source": "current", "pagination": "numbers", "itemTag": "article", "styles": {"base": {"marginTop": "32"}}, "emptyText": "Nothing here yet."} -->
<!-- wp:bizbase/image {"src": "{{featured_image}}", "url": "{{post_permalink}}", "size": "medium_large", "imageStyles": {"base": {"width": "100%", "aspectRatio": "3/2", "objectFit": "cover", "borderRadius": "8"}}, "styles": {"base": {"marginBottom": "16"}}} /-->
<!-- wp:bizbase/text {"content": "{{post_date}}", "styles": {"base": {"fontSize": "14", "color": "var(\u002d\u002dcontrast-2)", "marginBottom": "6"}}} /-->
<!-- wp:bizbase/headline {"tagName": "h3", "content": "{{post_title}}", "url": "{{post_permalink}}", "styles": {"base": {"marginBottom": "8"}}} /-->
<!-- wp:bizbase/text {"content": "{{post_excerpt trim:22}}", "styles": {"base": {"marginBottom": "0"}}} /-->
<!-- /wp:bizbase/query -->
<!-- /wp:bizbase/container -->
