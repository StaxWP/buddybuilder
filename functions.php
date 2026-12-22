<?php

use Buddy_Builder\Template\Module;
use Elementor\Core\Base\Document;

/**
 * Get shortcode string
 *
 * @param $template
 * @param bool     $preview
 *
 * @return bool|string
 */
function bpb_get_shortcode_str( $template, $preview = false ) {
	if ( ! is_int( $template ) ) {
		$settings    = bpb_get_settings();
		$template_id = isset( $settings['templates'][ $template ] ) ? $settings['templates'][ $template ] : 0;
	} else {
		$template_id = $template;
	}

	if ( ! get_post( $template_id ) ) {
		return '';
	}

	$shortcode_name = 'elementor-template';

	if ( $preview ) {
		$shortcode_name .= '-preview';
	}

	return (bool) $template_id ? '[' . $shortcode_name . ' id="' . $template_id . '"]' : false;
}

/**
 * Check if template is populated
 *
 * @param $template
 *
 * @return bool
 */
function bpb_is_template_populated( $template = null ) {
	if ( ! $template ) {
		return false;
	}

	if ( ! is_int( $template ) ) {
		$settings    = bpb_get_settings();
		$template_id = isset( $settings['templates'][ $template ] ) ? $settings['templates'][ $template ] : 0;
	} else {
		$template_id = $template;
	}

	if ( ! get_post( $template_id ) ) {
		return false;
	}

	return bpb_is_template_id_populated( $template_id );
}

/**
 * Check if current template is populated
 *
 * @return bool
 */
function bpb_is_current_template_populated() {
	$settings = bpb_get_settings();
	$settings = $settings['templates'];

	if ( ! function_exists( 'bp_is_active' ) ) {
		return false;
	}

	// Members directory.
	if ( $settings['members-directory'] && bp_is_members_directory() ) {
		return bpb_is_template_id_populated( $settings['members-directory'] );
	}

	// Groups directory.
	if ( $settings['groups-directory'] && ! empty( bp_is_active( 'groups' ) ) && bp_is_groups_directory() ) {
		return bpb_is_template_id_populated( $settings['groups-directory'] );
	}

	// Member profile.
	if ( $settings['member-profile'] && bp_is_user() ) {
		if ( ( ! isset( $settings['sitewide-activity-item'] ) || ! $settings['sitewide-activity-item'] ) &&
			 bp_current_component() === 'activity' &&
			 is_numeric( bp_current_action() ) ) {
			return false;
		}

		return bpb_is_template_id_populated( $settings['member-profile'] );
	}

	// Group profile.
	if ( $settings['group-profile'] && ! empty( bp_is_active( 'groups' ) ) && bp_is_single_item() && bp_is_groups_component() ) {
		return bpb_is_template_id_populated( $settings['group-profile'] );
	}

	// Site-wide activity.
	if ( $settings['sitewide-activity'] && ! empty( bp_is_active( 'activity' ) ) && bp_is_activity_directory() ) {
		return bpb_is_template_id_populated( $settings['sitewide-activity'] );
	}

	// Register page.
	if ( $settings['register-page'] && 'register' === bp_current_component() ) {
		return bpb_is_template_id_populated( $settings['register-page'] );
	}

	return false;
}

/**
 * Check if template ID is populated
 *
 * @param $id
 *
 * @return bool
 */
function bpb_is_template_id_populated( $id ) {
	$content = get_post_meta( $id, '_elementor_data', true );
	$content = json_decode( $content, true );

	return ! empty( $content );
}

/**
 * Get available plugin template types
 *
 * @return array
 */
function bpb_get_template_types() {
	$templates_types = apply_filters(
		'buddy_builder/get_template_types',
		[
			'member-profile'    => [
				'name'  => __( 'Member Profile', 'stax-buddy-builder' ),
				'order' => 1,
			],
			'members-directory' => [
				'name'  => __( 'Members Directory', 'stax-buddy-builder' ),
				'order' => 2,
			],
			'group-profile'     => [
				'name'  => __( 'Group Profile', 'stax-buddy-builder' ),
				'order' => 4,
			],
			'groups-directory'  => [
				'name'  => __( 'Groups Directory', 'stax-buddy-builder' ),
				'order' => 5,
			],
			'sitewide-activity' => [
				'name'  => __( 'Site-Wide Activity', 'stax-buddy-builder' ),
				'order' => 8,
			],
		]
	);

	uasort(
		$templates_types,
		static function ( $a, $b ) {
			return $a['order'] - $b['order'];
		}
	);

	return $templates_types;
}

/**
 * Get saved templates settings
 *
 * @return array
 */
function bpb_get_settings() {
	$options = get_option( 'bpb_settings' );

	$defaults = [
		'templates' => [
			'member-profile'    => 0,
			'members-directory' => 0,
			'group-profile'     => 0,
			'groups-directory'  => 0,
			'sitewide-activity' => 0,
			'register-page'     => 0,
		],
	];

	$defaults = apply_filters( 'buddy_builder/default_settings', $defaults );

	if ( empty( $options ) ) {
		return $defaults;
	}

	foreach ( $defaults as $section => $default ) {
		if ( ! isset( $options[ $section ] ) ) {
			continue;
		}

		if ( is_array( $default ) ) {
			foreach ( $default as $key => $item ) {
				if ( is_array( $item ) ) {
					foreach ( $item as $item_key => $item_value ) {
						if ( isset( $options[ $section ][ $key ][ $item_key ] ) ) {
							$defaults[ $section ][ $key ][ $item_key ] = $options[ $section ][ $key ][ $item_key ];
						}
					}
				} elseif ( isset( $options[ $section ][ $key ] ) ) {
					$defaults[ $section ][ $key ] = $options[ $section ][ $key ];
				}
			}
		} else {
			$defaults[ $section ] = $options[ $section ];
		}
	}

	return $defaults;
}

/**
 * Bulk update assigned templates
 *
 * @param array $data
 */
function bpb_bulk_save_settings( $data ) {
	$existing = bpb_get_settings();

	foreach ( $existing['templates'] as $slug => $template_id ) {
		if ( isset( $data[ $slug ] ) ) {
			$existing['templates'][ $slug ] = $data[ $slug ];
		}
	}

	update_option( 'bpb_settings', $existing );
}

/**
 * Nonce action of the "Create new" links that make Elementor assign the new template to a page type (the nonce is sent
 * as _bpb_set_as_active and checked in Library\Documents\BuddyPress::save_template_type()).
 *
 * @param string $template_slug Template type.
 *
 * @return string
 */
function bpb_set_as_active_nonce_action( $template_slug ) {
	return 'bpb_set_as_active_' . $template_slug;
}

/**
 * Set active template ID for a specific template type
 *
 * @param $template_slug
 * @param $id
 *
 * @return bool
 */
function bpb_set_template_id( $template_slug, $id ) {
	// Site-wide assignment: only administrators choose the layout of a BuddyPress page.
	if ( ! current_user_can( 'manage_options' ) ) {
		return false;
	}

	$settings = bpb_get_settings();

	if ( ! isset( $settings['templates'][ $template_slug ] ) || get_post_type( $id ) !== 'elementor_library' ) {
		return false;
	}

	$settings['templates'][ $template_slug ] = $id;

	return update_option( 'bpb_settings', $settings );
}

/**
 * Check if it's elementor editor or preview mode
 *
 * @return bool
 */
function bpb_is_elementor_editor() {
	$importing    = isset( $_REQUEST['action'] ) && $_REQUEST['action'] === Module::IMPORT_KEY;
	$is_ajax      = ( wp_doing_ajax() && ! isset( $_POST['object'] ) && ! isset( $_POST['target'] ) );
	$is_db_update = isset( $_GET['buddybuilder_db_update'] );

	return defined( 'ELEMENTOR_VERSION' ) &&
		   ( $is_ajax || $importing || $is_db_update ||
			 \Elementor\Plugin::$instance->editor->is_edit_mode() ||
			 \Elementor\Plugin::$instance->preview->is_preview_mode() ||
			 bpb_is_preview_mode() || bpb_is_front_library()
		   );
}

/**
 * Check if we are previewing a buddybuilder template in front-end
 *
 * @return bool
 */
function bpb_is_preview_mode() {
	return isset( $_GET['elementor_library'], $_GET['preview'] ) && bpb_is_doc_type( (int) $_GET['preview_id'] );
}

/**
 * Get column class
 *
 * @param $type
 * @param string $viewport
 *
 * @return mixed|string
 */
function bpb_get_column_class( $type, $viewport = '' ) {
	$classes = [
		'1' => 'grid-one',
		'2' => 'grid-two',
		'3' => 'grid-three',
		'4' => 'grid-four',
	];

	if ( ! isset( $classes[ $type ] ) ) {
		return '';
	}

	if ( 'tablet' === $viewport ) {
		return 'md-' . $classes[ $type ];
	}

	if ( 'mobile' === $viewport ) {
		return 'sm-' . $classes[ $type ];
	}

	return $classes[ $type ];
}

/**
 * Listing columns
 *
 * @return mixed|void
 */
function bpb_get_listing_columns() {
	$default = [
		'desktop' => '3',
		'tablet'  => '2',
		'mobile'  => '1',
	];

	$default_data = apply_filters(
		'buddy_builder/loop_columns',
		[
			'members_directory'      => $default,
			'groups_directory'       => $default,
			'group_profile_members'  => $default,
			'member_profile_friends' => $default,
		]
	);

	return get_option( 'bpb_listings', $default_data );
}

/**
 * Update columns
 *
 * @param $data
 */
function bpb_update_listing_columns( $data ) {
	update_option( 'bpb_listings', $data );
}

/**
 * If we are viewing a buddybuilder template in front-end
 *
 * @return bool
 */
function bpb_is_front_library() {
	if ( ! isset( $_GET['elementor_library'] ) ) {
		return false;
	}

	$tpl_id = (int) get_the_ID();

	if ( 0 === $tpl_id ) {
		$slug = sanitize_text_field( $_GET['elementor_library'] );
		$tpl  = get_page_by_path( $slug, OBJECT, 'elementor_library' );
		if ( $tpl ) {
			$tpl_id = $tpl->ID;
		}
	}

	return bpb_is_doc_type( $tpl_id );
}

/**
 * Check if we are on preview iframe in edit mode and a buddybuilder template
 *
 * @return bool
 */
function bpb_is_edit_frame() {
	if ( ! isset( $_GET['elementor-preview'] ) ) {
		return false;
	}

	$post_id = (int) $_GET['elementor-preview'];

	if ( 0 === $post_id ) {
		return false;
	}

	if ( ! bpb_is_doc_type( $post_id ) ) {
		return false;
	}

	return true;
}

/**
 * Check if the post is a buddybuilder document type
 *
 * @param int $id
 *
 * @return bool
 */
function bpb_is_doc_type( $id = 0 ) {
	if ( ! $id ) {
		return false;
	}

	return 'bpb-buddypress' === get_post_meta( $id, Document::TYPE_META_KEY, true );
}

/**
 * Load preview template
 *
 * @param string  $name
 * @param array   $args
 * @param boolean $echo
 *
 * @return void
 */
function bpb_load_preview_template( $name, $args = [], $echo = true ) {
	$name = is_string( $name ) ? trim( $name ) : '';

	// Only the plugin's own preview templates: "folder/file" names, never a path.
	if ( ! preg_match( '#^[a-z0-9-]+(/[a-z0-9-]+)?$#', $name ) ) {
		return false;
	}

	$dir      = __DIR__ . '/templates/preview/';
	$template = $dir . 'buddypress/' . $name . '.php';

	if ( bpb_is_buddyboss() && file_exists( $dir . 'buddyboss/' . $name . '.php' ) ) {
		$template = $dir . 'buddyboss/' . $name . '.php';
	}

	$template = realpath( $template );

	if ( ! $template || 0 !== strpos( $template, realpath( $dir ) . DIRECTORY_SEPARATOR ) ) {
		return false;
	}

	ob_start();
	bpb_include_template( $template, $args );
	$html = ob_get_clean();

	if ( ! $echo ) {
		return $html;
	}

	echo $html;
}

/**
 * Include a template file with $args as its variables, in a scope of its own: an argument can never
 * replace the caller's variables (the template name or path).
 *
 * @param string $__file Absolute path, already checked by the caller.
 * @param array  $__args Template variables.
 */
function bpb_include_template( $__file, $__args = [] ) {
	if ( is_array( $__args ) ) {
		extract( $__args, EXTR_SKIP );
	}

	include $__file;
}

/**
 * @return mixed|void
 */
function bpb_get_appearance() {
	return get_option( 'bp_nouveau_appearance', [] );
}

/**
 * @param $data
 *
 * @return bool
 */
function bpb_update_appearance( $data ) {
	return update_option( 'bp_nouveau_appearance', $data );
}

/**
 * Check if using BuddyBoss
 *
 * @return bool
 */
function bpb_is_buddyboss() {
	return defined( 'BP_PLATFORM_VERSION' );
}

/**
 * HTML tag from a widget setting, limited to an allow-list. Elementor stores any value sent for a select control,
 * so a saved tag is never printed as it is (Patchstack 2026-11-23: a Contributor's forged tag became an <img onerror>).
 *
 * @param mixed  $tag     Tag from the settings.
 * @param string $default Fallback.
 *
 * @return string
 */
function bpb_html_tag( $tag, $default = 'h2' ) {
	return in_array( $tag, [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ], true ) ? $tag : $default;
}

/**
 * Get dummy avatar url
 *
 * @param string $type
 * @param int    $size
 *
 * @return void
 */
function bpb_get_dummy_avatar_url( $type, $size = null ) {
	if ( $size ) {
		return BPB_ASSETS_URL . 'img/' . $type . '-avatar-' . $size . 'x' . $size . '.png';
	}

	return BPB_ASSETS_URL . 'img/' . $type . '-avatar.png';
}

/**
 * Get page slug
 *
 * @return string
 */
function bpb_get_page_slug() {
	if ( ! isset( $_SERVER['SERVER_NAME'] ) ) {
		global $wp;

		$url = home_url( $wp ? $wp->request : '' );
	} else {
		if ( empty( $_SERVER['HTTPS'] ) ) {
			$s = '';
		} elseif ( 'on' === $_SERVER['HTTPS'] ) {
			$s = 's';
		} else {
			$s = '';
		}

		$protocol = strtolower( substr( $_SERVER['SERVER_PROTOCOL'], 0, strpos( $_SERVER['SERVER_PROTOCOL'], '/' ) ) ) . $s;
		$uri      = $protocol . '://' . $_SERVER['SERVER_NAME'] . $_SERVER['REQUEST_URI'];
		$segments = explode( '?', $uri, 2 );
		$url      = $segments[0];
	}

	$home_url = home_url( '/' );
	$home_url = str_replace( [ 'www.', 'https://', 'http://' ], '', $home_url );
	$url      = str_replace( [ 'www.', 'https://', 'http://', $home_url ], '', $url );
	$url      = rtrim( $url, '/' );

	return $url;
}

/**
 * Initialize the plugin tracker
 *
 * @return void
 */
function appsero_init_tracker_stax_buddy_builder() {
	if ( ! class_exists( 'Appsero\Client' ) ) {
		return;
	}

	$client = new Appsero\Client( '3c249edb-b9b3-4811-b254-f77c9ac85f66', 'BuddyBuilder', BPB_FILE );

	// Active insights
	$client->insights()->init();

}

add_action( 'init', 'appsero_init_tracker_stax_buddy_builder' );

/**
 * Make the shortcodes in rendered markup inert, so a later do_shortcode() pass (the_content, priority 11) prints them
 * as text. BuddyBuilder widgets print text members type themselves (name, activity, group name, profile fields): on
 * a page built with Elementor or blocks, a name such as "[elementor-template id=1]" would otherwise run as a
 * shortcode for every visitor. The opening bracket of each registered shortcode becomes &#x5b; (same on screen);
 * script and style blocks are left alone. Not &#91;: do_shortcode() turns that one back into a bracket when it ends
 * (unescape_invalid_shortcodes), and Elementor's element cache runs a pass of its own before the page's.
 *
 * @param string $html Rendered markup.
 * @return string
 */
function bpb_neutralize_shortcodes( $html ) {
	global $shortcode_tags;

	if ( ! is_string( $html ) || empty( $shortcode_tags ) || false === strpos( $html, '[' ) ) {
		return $html;
	}

	$tags  = implode( '|', array_map( 'preg_quote', array_keys( $shortcode_tags ) ) );
	$parts = preg_split( '#(<script\b[^>]*>.*?</script>|<style\b[^>]*>.*?</style>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );

	if ( ! is_array( $parts ) ) {
		return $html;
	}

	foreach ( $parts as $index => $part ) {
		// Even parts are markup, odd parts the script and style blocks.
		if ( 0 === $index % 2 ) {
			$clean           = preg_replace( '/\[(?=\[?\/?(?:' . $tags . ')(?![\w-]))/', '&#x5b;', $part );
			$parts[ $index ] = null === $clean ? $part : $clean;
		}
	}

	return implode( '', $parts );
}

/**
 * Filter elementor/widget/render_content: BuddyBuilder widgets (free, Pro and third parties extending the base widget)
 * print no runnable shortcodes. The item templates of the loops are already rendered at this point.
 *
 * @param string                 $content Widget markup.
 * @param \Elementor\Widget_Base $widget  Widget.
 * @return string
 */
function bpb_neutralize_widget_shortcodes( $content, $widget ) {
	return $widget instanceof \Buddy_Builder\Widgets\Base ? bpb_neutralize_shortcodes( $content ) : $content;
}
