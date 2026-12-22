<?php
/**
 * Control panel tab: role limits. Also the dynamic tag access lists.
 *
 * Saved in the bizbase_admin option. The limits are applied in /inc/features/roles.php.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Roles that can edit posts, except those that can manage the site.
 *
 * @return array Role => label.
 */
function limitable_roles(): array {
	$roles = array();

	foreach ( role_choices() as $role => $label ) {
		$object = get_role( $role );

		if ( $object && $object->has_cap( 'edit_posts' ) && ! $object->has_cap( 'manage_options' ) ) {
			$roles[ $role ] = $label;
		}
	}

	return $roles;
}

/**
 * Role limits tab.
 */
function print_roles_tab(): void {
	$admin  = get_option( 'bizbase_admin', array() );
	$groups = blocks_by_category();
	?>
	<p><?php esc_html_e( 'Untick anything a role should not use in the editor. Administrators always have everything. Existing content does not change.', 'bizbase' ); ?></p>
	<p><?php esc_html_e( 'When a role has any block switched off, plugin blocks that do not register with the server are hidden from it too.', 'bizbase' ); ?></p>

	<?php foreach ( limitable_roles() as $role => $label ) : ?>
		<?php
		$limits = $admin['roles'][ $role ] ?? array();
		$limits = wp_parse_args(
			$limits,
			array(
				'blocks'   => array(),
				'settings' => array(),
			)
		);
		$count  = count( $limits['blocks'] ) + count( $limits['settings'] );
		?>
		<details class="bizbase-role">
			<summary>
				<strong><?php echo esc_html( $label ); ?></strong>
				<?php
				if ( $count ) {
					/* translators: %d: number of blocks and settings switched off */
					echo ' ' . esc_html( sprintf( _n( '%d item switched off', '%d items switched off', $count, 'bizbase' ), $count ) );
				}
				?>
			</summary>
			<input type="hidden" name="roles[<?php echo esc_attr( $role ); ?>][present]" value="1">

			<h3><?php esc_html_e( 'Settings', 'bizbase' ); ?></h3>
			<div class="bizbase-checks">
				<?php
				foreach ( limitable_settings() as $key => $name ) {
					print_limit_checkbox( $role, 'settings', $key, $name, $limits['settings'] );
				}
				?>
			</div>

			<?php foreach ( $groups as $category => $blocks ) : ?>
				<h3>
					<?php
					/* translators: %s: block category */
					echo esc_html( sprintf( __( 'Blocks: %s', 'bizbase' ), $category ) );
					?>
				</h3>
				<div class="bizbase-checks">
					<?php
					foreach ( $blocks as $name => $title ) {
						print_limit_checkbox( $role, 'blocks', $name, $title, $limits['blocks'] );
					}
					?>
				</div>
			<?php endforeach; ?>
		</details>
	<?php endforeach; ?>
	<?php
}

/**
 * One checkbox. Ticked means allowed, so the hidden field lists every item and
 * the unticked ones are the limits.
 *
 * @param string   $role   Role.
 * @param string   $kind   blocks or settings.
 * @param string   $value  Block name or setting key.
 * @param string   $label  Label.
 * @param string[] $limits Current limits.
 */
function print_limit_checkbox( string $role, string $kind, string $value, string $label, array $limits ): void {
	printf(
		'<label><input type="checkbox" name="roles[%1$s][%2$s][]" value="%3$s"%5$s> %4$s</label>',
		esc_attr( $role ),
		esc_attr( $kind ),
		esc_attr( $value ),
		esc_html( $label ),
		checked( ! in_array( $value, $limits, true ), true, false )
	);
}

/**
 * Registered blocks grouped by category name. Child blocks are left out, since
 * they can only be used inside their parent.
 *
 * @return array Category label => array( name => title ).
 */
function blocks_by_category(): array {
	$labels = wp_list_pluck( get_block_categories( get_default_block_editor_context() ), 'title', 'slug' );
	$groups = array();

	foreach ( \WP_Block_Type_Registry::get_instance()->get_all_registered() as $name => $type ) {
		if ( $type->parent || ! $type->title || ( isset( $type->supports['inserter'] ) && false === $type->supports['inserter'] ) ) {
			continue;
		}

		$category = $labels[ $type->category ] ?? __( 'Other', 'bizbase' );

		$groups[ $category ][ $name ] = $type->title;
	}

	ksort( $groups );

	foreach ( $groups as &$blocks ) {
		asort( $blocks );
	}
	unset( $blocks );

	// BizBase first.
	$ours = __( 'BizBase', 'bizbase' );

	return isset( $groups[ $ours ] ) ? array( $ours => $groups[ $ours ] ) + $groups : $groups;
}

/**
 * An editor context for reading the block categories outside the editor.
 */
function get_default_block_editor_context(): \WP_Block_Editor_Context {
	return new \WP_Block_Editor_Context( array( 'name' => 'core/edit-post' ) );
}

/**
 * Save the role limits. Called by save_panel().
 *
 * @param array $posted Unslashed form data.
 */
function save_roles_tab( array $posted ): void {
	$admin = get_option( 'bizbase_admin', array() );
	$roles = isset( $posted['roles'] ) ? (array) $posted['roles'] : array();
	$known = array(
		'blocks'   => array_keys( array_merge( ...array_values( blocks_by_category() ) ) ),
		'settings' => array_keys( limitable_settings() ),
	);

	foreach ( array_keys( limitable_roles() ) as $role ) {
		if ( empty( $roles[ $role ]['present'] ) ) {
			continue;
		}

		foreach ( $known as $kind => $all ) {
			$allowed = isset( $roles[ $role ][ $kind ] ) ? (array) $roles[ $role ][ $kind ] : array();

			$admin['roles'][ $role ][ $kind ] = array_values( array_diff( $all, $allowed ) );
		}
	}

	update_option( 'bizbase_admin', $admin );
}

/**
 * Dynamic tags tab: which options and user fields tags may read, and a list of
 * every tag.
 */
function print_tags_tab(): void {
	$admin  = get_option( 'bizbase_admin', array() );
	$fields = array(
		'allowed_options'     => __( 'More site options', 'bizbase' ),
		'allowed_user_fields' => __( 'More user fields', 'bizbase' ),
	);
	?>
	<p><?php esc_html_e( 'Tags can only read options and user fields that are safe to publish. Add more names here, separated by commas or new lines. Anyone who can write a post will be able to show these values.', 'bizbase' ); ?></p>
	<table class="form-table" role="presentation">
		<?php foreach ( $fields as $key => $label ) : ?>
			<tr>
				<th scope="row"><label for="bizbase-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
				<td><textarea id="bizbase-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" rows="3" class="large-text code"><?php echo esc_textarea( $admin[ $key ] ?? '' ); ?></textarea></td>
			</tr>
		<?php endforeach; ?>
	</table>

	<h2><?php esc_html_e( 'All tags', 'bizbase' ); ?></h2>
	<p><?php esc_html_e( 'Use the "Dynamic tag" button in the editor, or type a tag. Every tag also takes fallback, trim, case and link, for example {{post_title trim:8|link:post}}.', 'bizbase' ); ?></p>
	<table class="widefat striped" style="max-width:900px">
		<thead><tr><th><?php esc_html_e( 'Tag', 'bizbase' ); ?></th><th><?php esc_html_e( 'Shows', 'bizbase' ); ?></th><th><?php esc_html_e( 'Options', 'bizbase' ); ?></th></tr></thead>
		<tbody>
			<?php foreach ( Tags::$all as $name => $tag ) : ?>
				<tr>
					<td><code>{{<?php echo esc_html( $name ); ?>}}</code></td>
					<td><?php echo esc_html( $tag['label'] ); ?></td>
					<td><?php echo esc_html( implode( ', ', array_keys( $tag['options'] ) ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/**
 * Save the dynamic tags tab. Called by save_panel().
 *
 * @param array $posted Unslashed form data.
 */
function save_tags_tab( array $posted ): void {
	$admin = get_option( 'bizbase_admin', array() );

	foreach ( array( 'allowed_options', 'allowed_user_fields' ) as $key ) {
		$admin[ $key ] = isset( $posted[ $key ] ) && is_string( $posted[ $key ] ) ? sanitize_textarea_field( $posted[ $key ] ) : '';
	}

	update_option( 'bizbase_admin', $admin );
}
