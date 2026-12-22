<?php
/**
 * Title: Header with menu, phone and button
 * Slug: bizbase/header
 * Categories: bizbase, header
 * Post Types: bizbase_element
 *
 * @package BizBase
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:bizbase/site-header {"sticky": "all", "shrink": true} -->
<!-- wp:bizbase/headline {"tagName": "p", "content": "{{site_title}}", "url": "{{site_url}}", "styles": {"base": {"fontSize": "24", "fontWeight": "700", "marginBottom": "0"}}} /-->
<!-- wp:bizbase/container {"styles": {"base": {"display": "flex", "alignItems": "center", "columnGap": "20"}, "mobile": {"columnGap": "4"}}} -->
<!-- wp:bizbase/navigation /-->
<!-- wp:bizbase/phone {"compact": true} /-->
<!-- wp:bizbase/button {"text": "Contact us", "url": "/contact/", "styles": {"mobile": {"display": "none"}}} /-->
<!-- /wp:bizbase/container -->
<!-- /wp:bizbase/site-header -->
