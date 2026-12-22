<?php
/**
 * Add Elementor Hooks
 *
 * @package Buddy_Builder
 * @since 1.0.0
 */

namespace Buddy_Builder;

defined( 'ABSPATH' ) || die();

use Buddy_Builder\Library\Documents\BuddyPress;
use Elementor\Controls_Manager;

/**
 * Class ElementorHooks
 *
 * @package Buddy_Builder
 */
class ElementorHooks extends Singleton {

	/**
	 * ElementorHooks constructor.
	 */
	public function __construct() {
		parent::__construct();

		add_action( 'elementor/init', [ $this, 'early_init' ], 0 );
		add_action( 'init', [ $this, 'init' ] );

		add_action(
			'elementor/element/column/layout/before_section_end',
			[
				$this,
				'add_column_order_control',
			],
			12,
			2
		);

		if ( is_admin() ) {
			add_action(
				'elementor/admin/after_create_settings/' . \Elementor\Settings::PAGE_ID,
				[
					$this,
					'register_admin_fields',
				],
				20
			);
		}

		add_action( 'elementor/elements/categories_registered', [ $this, 'categories_registered' ] );
		add_action( 'elementor/widgets/register', [ $this, 'widgets_registered' ] );
		add_filter( 'elementor/widget/render_content', 'bpb_neutralize_widget_shortcodes', 10, 2 );
		add_action( 'elementor/editor/after_enqueue_styles', [ $this, 'editor_css' ] );
		add_action( 'elementor/editor/after_save', [ $this, 'save_buddypress_options' ], 10, 2 );

		add_filter( 'template_include', [ $this, 'change_preview_and_edit_tpl' ] );
		add_filter( 'elementor/document/urls/exit_to_dashboard', [ $this, 'redirect_to_bpb_dashboard' ], 10, 2 );

		add_action(
			'wp',
			function () {
				if ( is_singular() ) {
					$meta     = get_post_meta( get_the_ID(), '_elementor_controls_usage', true );
					$elements = [];

					foreach ( buddy_builder()->get_elements() as $widget ) {
						if ( ! isset( $widget['template'] ) ) {
							$elements[ $widget['name'] ] = true;
						}
					}

					if ( is_array( $meta ) && count( array_intersect_key( $elements, $meta ) ) > 0 ) {
						add_filter( 'buddy_builder/has_template/pre', '__return_true' );
					}
				}
			}
		);
	}

	/**
	 * Override exit editor link
	 *
	 * @param string $url
	 * @param object $document
	 * @return string
	 */
	public function redirect_to_bpb_dashboard( $url, $document ) {
		if ( 'bpb-buddypress' === $document->get_template_type() ) {
			return admin_url( 'admin.php?page=buddy-builder-settings' );
		}

		return $url;
	}

	/**
	 * Change the template when editing and previewing to buddybuilder one
	 *
	 * @param $template
	 *
	 * @return string
	 */
	public function change_preview_and_edit_tpl( $template ) {
		if ( bpb_is_preview_mode() || bpb_is_front_library() || bpb_is_edit_frame() ) {
			$template = BPB_BASE_PATH . 'templates/buddypress/buddypress.php';
		}

		return $template;
	}

	/**
	 * Adds actions after Elementor init.
	 *
	 * @since 1.0.0
	 * @access public
	 */
	public function early_init() {
		// Register modules.
		new Library\Module();

		// Template library.
		new Template\Module();
	}

	/**
	 * Init
	 */
	public function init() {
		add_action(
			'elementor/element/common/_section_position/before_section_end',
			[
				$this,
				'custom_position_cover',
			],
			12,
			2
		);
	}

	/**
	 * Add order control to column settings.
	 *
	 * @param object $element Element instance.
	 * @param array  $args Element arguments.
	 */
	public function add_column_order_control( $element, $args ) {
		$existing_control = \Elementor\Plugin::$instance->controls_manager->get_control_from_stack( $element->get_unique_name(), 'column_order' );

		if ( is_wp_error( $existing_control ) ) {
			$args = [
				'position' => [
					'at' => 'before',
					'of' => 'content_position',
				],
			];

			$element->add_responsive_control(
				'column_order',
				[
					'label'     => esc_html__( 'Column Order', 'stax-buddy-builder' ),
					'type'      => \Elementor\Controls_Manager::NUMBER,
					'min'       => 0,
					'max'       => 100,
					'selectors' => [
						'{{WRAPPER}}.elementor-column' => 'order: {{VALUE}}',
					],
				],
				$args
			);
		}
	}

	/**
	 * Add Buddy_Builder tab in Elementor Settings page.
	 *
	 * @param object $settings Settings.
	 *
	 * @since 1.0.0
	 * @access public
	 */
	public function register_admin_fields( $settings ) {
		$settings->add_tab(
			'buddy-builder',
			[
				'label' => esc_html__( 'BuddyBuilder', 'stax-buddy-builder' ),
			]
		);
	}

	/**
	 * Register elementor category
	 */
	public function categories_registered() {
		global $post;
		$cat_name = 'BuddyBuilder';

		$templates = bpb_get_template_types();

		if ( $post && $template_type = get_post_meta( $post->ID, BuddyPress::REMOTE_CATEGORY_META_KEY, true ) ) {
			if ( isset( $templates[ $template_type ] ) ) {
				$cat_name .= ' ' . $templates[ $template_type ]['name'];
			}
		}

		\Elementor\Plugin::instance()->elements_manager->add_category(
			'buddy-builder-elements',
			[
				'title' => $cat_name,
				'icon'  => 'fa fa-plug',
			]
		);

		\Elementor\Plugin::instance()->elements_manager->add_category(
			'buddy-builder-general-elements',
			[
				'title' => 'BuddyBuilder General',
				'icon'  => 'fa fa-plug',
			]
		);
	}

	/**
	 * Register elementor widgets
	 */
	public function widgets_registered( $widgets_manager = null ) {
		$elementor = \Elementor\Plugin::instance();

		if ( null === $widgets_manager && isset( $elementor->widgets_manager ) ) {
			$widgets_manager = $elementor->widgets_manager;
		}

		if ( $widgets_manager && ( method_exists( $widgets_manager, 'register' ) || method_exists( $widgets_manager, 'register_widget_type' ) ) ) {
			// The class may already be loaded by the autoloader through another path spelling (case-insensitive
			// file systems); a second include would redeclare it.
			if ( ! class_exists( '\\Buddy_Builder\\Widgets\\Base', false ) ) {
				include_once BPB_BASE_PATH . 'core/widgets/Base.php';
			}

			foreach ( buddy_builder()->get_elements() as $k => $element ) {
				if ( $template_file = $this->get_element_path( $element['template_base_path'] . $k ) ) {

					// Add widget's settings based on buddypress/buddyboss.
					if ( isset( $element['extra'] ) ) {
						if ( isset( $element['extra']['buddypress'] ) && ! bpb_is_buddyboss() ) {
							$buddypress_settings_template_file = $this->get_element_path( $element['template_base_path'] . $element['extra']['buddypress'] );
							if ( $buddypress_settings_template_file ) {
								require_once $buddypress_settings_template_file;
							}
						}

						if ( isset( $element['extra']['buddyboss'] ) && bpb_is_buddyboss() ) {
							$buddyboss_settings_template_file = $this->get_element_path( $element['template_base_path'] . $element['extra']['buddyboss'] );
							if ( $buddyboss_settings_template_file ) {
								require_once $buddyboss_settings_template_file;
							}
						}
					}

					require_once $template_file;
					$class_name = $element['class_base_namespace'] . $element['class'];

					if ( method_exists( $widgets_manager, 'register' ) ) {
						$widgets_manager->register( new $class_name() );
					} else {
						$widgets_manager->register_widget_type( new $class_name() );
					}
				}
			}
		}
	}

	/**
	 * Sync elementor widget options with customizer
	 *
	 * @param $post_id
	 * @param $editor_data
	 */
	public function save_buddypress_options( $post_id, $editor_data ) {
		$settings = bpb_get_settings();
		$save     = false;

		foreach ( $settings['templates'] as $template ) {
			if ( (int) $template === (int) $post_id ) {
				$save = true;
			}
		}

		if ( $save ) {
			$document = \Elementor\Plugin::$instance->documents->get( $post_id );

			if ( $document ) {
				\Elementor\Plugin::$instance->db->iterate_data(
					$document->get_elements_data(),
					static function ( $element ) {
						if ( empty( $element['widgetType'] ) || $element['elType'] !== 'widget' ) {
							return $element;
						}

						if ( 'bpb-members-directory-list' === $element['widgetType'] ) {
							$listing_columns = bpb_get_listing_columns();

							$listing_columns['members_directory'] = [
								'desktop' => isset( $element['settings']['columns'] ) ? $element['settings']['columns'] : '3',
								'tablet'  => isset( $element['settings']['columns_tablet'] ) ? $element['settings']['columns_tablet'] : '2',
								'mobile'  => isset( $element['settings']['columns_mobile'] ) ? $element['settings']['columns_mobile'] : '1',
							];

							bpb_update_listing_columns( $listing_columns );
						}

						if ( 'bpb-groups-directory-list' === $element['widgetType'] ) {
							$listing_columns = bpb_get_listing_columns();

							$listing_columns['groups_directory'] = [
								'desktop' => isset( $element['settings']['columns'] ) ? $element['settings']['columns'] : '3',
								'tablet'  => isset( $element['settings']['columns_tablet'] ) ? $element['settings']['columns_tablet'] : '2',
								'mobile'  => isset( $element['settings']['columns_mobile'] ) ? $element['settings']['columns_mobile'] : '1',
							];

							bpb_update_listing_columns( $listing_columns );
						}

						if ( 'bpb-profile-member-navigation' === $element['widgetType'] && isset( $element['settings']['show_home_tab'] ) ) {
							$bp_appearance = bpb_get_appearance();

							$bp_appearance['user_front_page'] = 'yes' === $element['settings']['show_home_tab'] ? 1 : 0;

							bpb_update_appearance( $bp_appearance );
						}

						if ( 'bpb-profile-group-navigation' === $element['widgetType'] && isset( $element['settings']['show_home_tab'] ) ) {
							$bp_appearance = bpb_get_appearance();

							$bp_appearance['group_front_page'] = 'yes' === $element['settings']['show_home_tab'] ? 1 : 0;

							bpb_update_appearance( $bp_appearance );
						}

						return $element;
					}
				);
			}
		}
	}

	/**
	 * Enqueue Elementor Editor CSS
	 */
	public function editor_css() {
		wp_enqueue_style(
			'stax-elementor-bb-icons-tyle',
			BPB_ADMIN_ASSETS_URL . 'css/icons.css',
			null,
			BPB_VERSION
		);

		wp_enqueue_style(
			'stax-elementor-bb-label-style',
			BPB_ADMIN_ASSETS_URL . 'css/label.css',
			null,
			BPB_VERSION
		);
	}

	/**
	 * Get widget template path
	 *
	 * @param $file_path
	 *
	 * @return bool|string
	 */
	public function get_element_path( $file_path ) {
		$template_file = $file_path . '.php';
		if ( $template_file && is_readable( $template_file ) ) {
			return $template_file;
		}

		return false;
	}

	/**
	 * Conditionally remove the Position control in Advanced Tab
	 *
	 * @param \Elementor\Widget_Base $element
	 */
	public function custom_position_cover( $element ) {

		return;
		/* TODO: wait for Elementor update to remove the notice */

		$condition = [
			'conditions' => [
				'terms' => [
					[
						'name'     => 'position',
						'operator' => '==',
						'value'    => null,
					],

				],
			],
		];

		$existing_control = \Elementor\Plugin::$instance->controls_manager->get_control_from_stack( $element->get_unique_name(), '_position' );
		if ( ! is_wp_error( $existing_control ) ) {

			$element->update_control(
				'_position',
				$condition
			);
		}
	}
}
