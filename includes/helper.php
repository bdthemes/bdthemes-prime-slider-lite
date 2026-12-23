<?php
use PrimeSlider\Prime_Slider_Loader;
use Elementor\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

define( 'BDTPS_CORE_PNAME', basename( dirname( BDTPS_CORE__FILE__ ) ) );
define( 'BDTPS_CORE_PBNAME', plugin_basename( BDTPS_CORE__FILE__ ) );
define( 'BDTPS_CORE_PATH', plugin_dir_path( BDTPS_CORE__FILE__ ) );
define( 'BDTPS_CORE_URL', plugins_url( '/', BDTPS_CORE__FILE__ ) );
define( 'BDTPS_CORE_ADMIN_PATH', BDTPS_CORE_PATH . 'admin/' );
define( 'BDTPS_CORE_ADMIN_URL', BDTPS_CORE_URL . 'admin/' );
define( 'BDTPS_CORE_ADMIN_ASSETS_URL', BDTPS_CORE_URL . 'admin/assets/' );
define( 'BDTPS_CORE_MODULES_PATH', BDTPS_CORE_PATH . 'modules/' );
define( 'BDTPS_CORE_INC_PATH', BDTPS_CORE_PATH . 'includes/' );
define( 'BDTPS_CORE_ASSETS_URL', BDTPS_CORE_URL . 'assets/' );
define( 'BDTPS_CORE_ASSETS_PATH', BDTPS_CORE_PATH . 'assets/' );
define( 'BDTPS_CORE_MODULES_URL', BDTPS_CORE_URL . 'modules/' );

if ( ! defined( 'BDTPS' ) ) {
	define( 'BDTPS', '' );
} //Add prefix for all widgets <span class="bdt-widget-badge"></span>
if ( ! defined( 'BDTPS_CORE_CP' ) ) {
	define( 'BDTPS_CORE_CP', '<span class="bdt-ps-widget-badge"></span>' );
} //Add prefix for all widgets <span class="bdt-widget-badge"></span>
if ( ! defined( 'BDTPS_CORE_NC' ) ) {
	define( 'BDTPS_CORE_NC', '<span class="bdt-ps-new-control"></span>' );
} // if you have any custom style
if ( ! defined( 'BDTPS_CORE_SLUG' ) ) {
	define( 'BDTPS_CORE_SLUG', 'prime-slider' );
} // set your own alias
if ( ! defined( 'BDTPS_CORE_TITLE' ) ) {
	// White label title. WordPress loads this plugin before the Pro plugin
	// ('bdthemes-prime-slider-lite/' sorts before 'bdthemes-prime-slider/'),
	// so Pro's white-label-config.php can never win this define(). The option
	// is therefore read here instead of relying on Pro to get in first.
	$bdtps_core_wl_title = get_option( 'ps_white_label_enabled' )
		? trim( (string) get_option( 'ps_white_label_title', '' ) )
		: '';

	define( 'BDTPS_CORE_TITLE', '' !== $bdtps_core_wl_title ? $bdtps_core_wl_title : 'Prime Slider' );

	unset( $bdtps_core_wl_title );
} // set your own alias
/*
 * Every control this plugin registers is fully usable. These two constants used
 * to add a "PRO" badge and a `bdt-ps-disabled-control` class that greyed out
 * working controls unless the separate Pro plugin was active; they are now
 * always empty and are kept only so add-ons referencing them keep working.
 */
if ( ! defined( 'BDTPS_CORE_PC' ) ) {
	define( 'BDTPS_CORE_PC', '' );
}
if ( ! defined( 'BDTPS_CORE_IS_PC' ) ) {
	define( 'BDTPS_CORE_IS_PC', '' );
}


function prime_slider_is_edit() {
	return Plugin::$instance->editor->is_edit_mode();
}

function prime_slider_is_preview() {
	return Plugin::$instance->preview->is_preview_mode();
}

/**
 * Recursively check Elementor element data for Prime Slider widgets.
 *
 * @param array $elements Elementor elements data.
 * @return bool
 */
function prime_slider_elements_contain_widget( $elements ) {
	if ( empty( $elements ) || ! is_array( $elements ) ) {
		return false;
	}

	foreach ( $elements as $element ) {
		if ( ! empty( $element['widgetType'] ) && 0 === strpos( $element['widgetType'], 'prime-slider' ) ) {
			return true;
		}

		if ( ! empty( $element['elements'] ) && prime_slider_elements_contain_widget( $element['elements'] ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Check whether a document contains any Prime Slider widget.
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function prime_slider_document_has_widget( $post_id ) {
	$post_id = (int) $post_id;

	if ( $post_id <= 0 ) {
		return false;
	}

	$document = Plugin::$instance->documents->get( $post_id );

	if ( ! $document ) {
		return false;
	}

	$data = $document->get_elements_data();

	return prime_slider_elements_contain_widget( $data );
}

/**
 * Collect Elementor document IDs that may render on the current request.
 *
 * @return int[]
 */
function prime_slider_get_documents_to_scan() {
	$post_ids = [];

	if ( is_singular() ) {
		$post_ids[] = get_queried_object_id();
	}

	if ( is_home() && ! is_front_page() ) {
		$posts_page = (int) get_option( 'page_for_posts' );
		if ( $posts_page ) {
			$post_ids[] = $posts_page;
		}
	}

	if ( is_front_page() ) {
		$front_page = (int) get_option( 'page_on_front' );
		if ( $front_page ) {
			$post_ids[] = $front_page;
		}
	}

	if ( class_exists( '\ElementorPro\Modules\ThemeBuilder\Module' ) ) {
		$conditions = \ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager();
		$locations  = [ 'header', 'footer', 'single', 'archive', 'error404', 'search_results', 'popup' ];

		foreach ( $locations as $location ) {
			$documents = $conditions->get_documents_for_location( $location );

			foreach ( $documents as $document ) {
				$post_ids[] = $document->get_main_id();
			}
		}
	}

	return array_values( array_unique( array_filter( array_map( 'intval', $post_ids ) ) ) );
}

/**
 * Whether Prime Slider base assets should load on the current request.
 *
 * @return bool
 */
function prime_slider_page_has_widget() {
	if ( ! prime_slider_is_conditional_assets_enabled() ) {
		return true;
	}

	if ( prime_slider_is_edit() || prime_slider_is_preview() ) {
		return true;
	}

	$has_widget = false;

	foreach ( prime_slider_get_documents_to_scan() as $post_id ) {
		if ( prime_slider_document_has_widget( $post_id ) ) {
			$has_widget = true;
			break;
		}
	}

	/**
	 * Filters whether the shared Prime Slider frontend assets (UIkit, the site
	 * helper) are enqueued up front on this request. Elementor content needs no
	 * such help: every widget's own stylesheet and script depend on them. This
	 * covers markup Elementor renders after the head, such as Theme Builder
	 * templates.
	 *
	 * @param bool $has_widget Whether a scanned document contains a Prime Slider widget.
	 */
	return (bool) apply_filters( 'prime_slider/frontend/page_has_widget', $has_widget );
}


/**
 * Show any alert by this function
 * @param  mixed  $message [description]
 * @param  class prefix  $type    [description]
 * @param  boolean $close   [description]
 * @return helper           [description]
 */
function prime_slider_alert( $message, $type = 'warning', $close = true ) {
	?>
	<div class="bdt-alert-<?php echo esc_attr( $type ); ?>" bdt-alert>
		<?php if ( $close ) : ?>
			<a class="bdt-alert-close" bdt-close></a>
		<?php endif; ?>
		<?php echo wp_kses_post( $message ); ?>
	</div>
	<?php
}

/**
 * all array css classes will output as proper space
 * @param array $classes shortcode css class as array
 * @return proper string
 */

function prime_slider_get_post_types() {

	$cpts         = get_post_types( array( 'public' => true, 'show_in_nav_menus' => true ) );
	$exclude_cpts = array( 'elementor_library', 'attachment', 'product' );

	foreach ( $exclude_cpts as $exclude_cpt ) {
		unset( $cpts[ $exclude_cpt ] );
	}

	$post_types = array_merge( $cpts );
	return $post_types;
}

function prime_slider_allow_tags( $tag = null ) {
	$tag_allowed = wp_kses_allowed_html( 'post' );

	$tag_allowed['input']  = [ 
		'class'   => [],
		'id'      => [],
		'name'    => [],
		'value'   => [],
		'checked' => [],
		'type'    => [],
	];
	$tag_allowed['select'] = [ 
		'class'    => [],
		'id'       => [],
		'name'     => [],
		'value'    => [],
		'multiple' => [],
		'type'     => [],
	];
	$tag_allowed['option'] = [ 
		'value'    => [],
		'selected' => [],
	];

	$tag_allowed['title'] = [ 
		'a'      => [ 
			'href'  => [],
			'title' => [],
			'class' => [],
		],
		'br'     => [],
		'em'     => [],
		'strong' => [],
		'hr'     => [],
	];

	$tag_allowed['logo'] = [ 
		'br'     => [],
		'em'     => [],
		'strong' => [],
		'span'   => [],
	];

	$tag_allowed['text'] = [ 
		'a'      => [ 
			'href'  => [],
			'title' => [],
			'class' => [],
		],
		'br'     => [],
		'em'     => [],
		'strong' => [],
		'hr'     => [],
		'i'      => [ 
			'class' => [],
		],
		'span'   => [ 
			'class' => [],
		],
	];

	if ( $tag == null ) {
		return $tag_allowed;
	} elseif ( is_array( $tag ) ) {
		$new_tag_allow = [];

		foreach ( $tag as $_tag ) {
			$new_tag_allow[ $_tag ] = $tag_allowed[ $_tag ];
		}

		return $new_tag_allow;
	} else {
		return isset( $tag_allowed[ $tag ] ) ? $tag_allowed[ $tag ] : [];
	}
}

function prime_slider_dashboard_link( $suffix = '#welcome' ) {
	return add_query_arg( [ 'page' => 'prime_slider_options' . $suffix ], admin_url( 'admin.php' ) );
}

function prime_slider_get_category( $taxonomy = 'category' ) {

	$post_options = [];

	$post_categories = get_terms( [ 
		'taxonomy'   => $taxonomy,
		'hide_empty' => false,
	] );

	if ( is_wp_error( $post_categories ) ) {
		return $post_options;
	}

	if ( false !== $post_categories and is_array( $post_categories ) ) {
		foreach ( $post_categories as $category ) {
			// Ensure $category is an object, not an array
			if ( is_object( $category ) && isset( $category->slug, $category->name ) ) {
				// Elementor prints select option labels through an unescaped Underscore
				// tag, so term names must be escaped before they reach the editor.
				$post_options[ $category->slug ] = esc_html( $category->name );
			}
		}
	}
	return $post_options;
}

function prime_slider_first_word( $string ) {

	$words = explode( ' ', $string );
	$html  = '<span class="frist-word">' . $words[0] . '</span> ' . implode( " ", array_slice( $words, 1 ) );
	return $html;
}

/**
 * default get_option() default value check
 * @param string $option settings field name
 * @param string $section the section name this field belongs to
 * @param string $default default text if it's not found
 * @return mixed
 */
function prime_slider_option( $option, $section, $default = '' ) {

	$options = get_option( $section );

	if ( isset( $options[ $option ] ) ) {
		return $options[ $option ];
	}

	return $default;
}

// Elementor Saved Template
function prime_slider_et_options() {

	$templates = Prime_Slider_Loader::elementor()->templates_manager->get_source( 'local' )->get_items();
	$types     = [];

	if ( empty( $templates ) ) {
		$template_options = [ '0' => __( 'Template Not Found!', 'bdthemes-prime-slider-lite' ) ];
	} else {
		$template_options = [ '0' => __( 'Select Template', 'bdthemes-prime-slider-lite' ) ];

		foreach ( $templates as $template ) {
			$template_options[ $template['template_id'] ] = $template['title'] . ' (' . $template['type'] . ')';
			$types[ $template['template_id'] ]            = $template['type'];
		}
	}

	return $template_options;
}

function prime_slider_template_edit_link( $template_id ) {
	if ( Prime_Slider_Loader::elementor()->editor->is_edit_mode() ) {

		$final_url = add_query_arg( [ 'elementor' => '' ], get_permalink( $template_id ) );

		$output = sprintf( '<a class="bdt-elementor-template-edit-link" href="%s" title="%s" target="_blank"><i class="eicon-edit"></i></a>', esc_url( $final_url ), esc_html__( 'Edit Template', 'bdthemes-prime-slider-lite' ) );

		return $output;
	}
}

// BDT Transition
function prime_slider_transition_options() {
	$transition_options = [ 
		''                    => esc_html__( 'None', 'bdthemes-prime-slider-lite' ),
		'fade'                => esc_html__( 'Fade', 'bdthemes-prime-slider-lite' ),
		'scale-up'            => esc_html__( 'Scale Up', 'bdthemes-prime-slider-lite' ),
		'scale-down'          => esc_html__( 'Scale Down', 'bdthemes-prime-slider-lite' ),
		'slide-top'           => esc_html__( 'Slide Top', 'bdthemes-prime-slider-lite' ),
		'slide-bottom'        => esc_html__( 'Slide Bottom', 'bdthemes-prime-slider-lite' ),
		'slide-left'          => esc_html__( 'Slide Left', 'bdthemes-prime-slider-lite' ),
		'slide-right'         => esc_html__( 'Slide Right', 'bdthemes-prime-slider-lite' ),
		'slide-top-small'     => esc_html__( 'Slide Top Small', 'bdthemes-prime-slider-lite' ),
		'slide-bottom-small'  => esc_html__( 'Slide Bottom Small', 'bdthemes-prime-slider-lite' ),
		'slide-left-small'    => esc_html__( 'Slide Left Small', 'bdthemes-prime-slider-lite' ),
		'slide-right-small'   => esc_html__( 'Slide Right Small', 'bdthemes-prime-slider-lite' ),
		'slide-top-medium'    => esc_html__( 'Slide Top Medium', 'bdthemes-prime-slider-lite' ),
		'slide-bottom-medium' => esc_html__( 'Slide Bottom Medium', 'bdthemes-prime-slider-lite' ),
		'slide-left-medium'   => esc_html__( 'Slide Left Medium', 'bdthemes-prime-slider-lite' ),
		'slide-right-medium'  => esc_html__( 'Slide Right Medium', 'bdthemes-prime-slider-lite' ),
	];

	return $transition_options;
}

// BDT Blend Type
function prime_slider_blend_options() {
	$blend_options = [ 
		'multiply'    => esc_html__( 'Multiply', 'bdthemes-prime-slider-lite' ),
		'screen'      => esc_html__( 'Screen', 'bdthemes-prime-slider-lite' ),
		'overlay'     => esc_html__( 'Overlay', 'bdthemes-prime-slider-lite' ),
		'darken'      => esc_html__( 'Darken', 'bdthemes-prime-slider-lite' ),
		'lighten'     => esc_html__( 'Lighten', 'bdthemes-prime-slider-lite' ),
		'color-dodge' => esc_html__( 'Color-Dodge', 'bdthemes-prime-slider-lite' ),
		'color-burn'  => esc_html__( 'Color-Burn', 'bdthemes-prime-slider-lite' ),
		'hard-light'  => esc_html__( 'Hard-Light', 'bdthemes-prime-slider-lite' ),
		'soft-light'  => esc_html__( 'Soft-Light', 'bdthemes-prime-slider-lite' ),
		'difference'  => esc_html__( 'Difference', 'bdthemes-prime-slider-lite' ),
		'exclusion'   => esc_html__( 'Exclusion', 'bdthemes-prime-slider-lite' ),
		'hue'         => esc_html__( 'Hue', 'bdthemes-prime-slider-lite' ),
		'saturation'  => esc_html__( 'Saturation', 'bdthemes-prime-slider-lite' ),
		'color'       => esc_html__( 'Color', 'bdthemes-prime-slider-lite' ),
		'luminosity'  => esc_html__( 'Luminosity', 'bdthemes-prime-slider-lite' ),
	];

	return $blend_options;
}

// BDT Position
function prime_slider_position() {
	$position_options = [ 
		''              => esc_html__( 'Default', 'bdthemes-prime-slider-lite' ),
		'top-left'      => esc_html__( 'Top Left', 'bdthemes-prime-slider-lite' ),
		'top-center'    => esc_html__( 'Top Center', 'bdthemes-prime-slider-lite' ),
		'top-right'     => esc_html__( 'Top Right', 'bdthemes-prime-slider-lite' ),
		'center'        => esc_html__( 'Center', 'bdthemes-prime-slider-lite' ),
		'center-left'   => esc_html__( 'Center Left', 'bdthemes-prime-slider-lite' ),
		'center-right'  => esc_html__( 'Center Right', 'bdthemes-prime-slider-lite' ),
		'bottom-left'   => esc_html__( 'Bottom Left', 'bdthemes-prime-slider-lite' ),
		'bottom-center' => esc_html__( 'Bottom Center', 'bdthemes-prime-slider-lite' ),
		'bottom-right'  => esc_html__( 'Bottom Right', 'bdthemes-prime-slider-lite' ),
	];

	return $position_options;
}

// BDT Thumbnavs Position
function prime_slider_thumbnavs_position() {
	$position_options = [ 
		'top-left'      => esc_html__( 'Top Left', 'bdthemes-prime-slider-lite' ),
		'top-center'    => esc_html__( 'Top Center', 'bdthemes-prime-slider-lite' ),
		'top-right'     => esc_html__( 'Top Right', 'bdthemes-prime-slider-lite' ),
		'center-left'   => esc_html__( 'Center Left', 'bdthemes-prime-slider-lite' ),
		'center-right'  => esc_html__( 'Center Right', 'bdthemes-prime-slider-lite' ),
		'bottom-left'   => esc_html__( 'Bottom Left', 'bdthemes-prime-slider-lite' ),
		'bottom-center' => esc_html__( 'Bottom Center', 'bdthemes-prime-slider-lite' ),
		'bottom-right'  => esc_html__( 'Bottom Right', 'bdthemes-prime-slider-lite' ),
	];

	return $position_options;
}

function prime_slider_navigation_position() {
	$position_options = [ 
		'top-left'      => esc_html__( 'Top Left', 'bdthemes-prime-slider-lite' ),
		'top-center'    => esc_html__( 'Top Center', 'bdthemes-prime-slider-lite' ),
		'top-right'     => esc_html__( 'Top Right', 'bdthemes-prime-slider-lite' ),
		'center'        => esc_html__( 'Center', 'bdthemes-prime-slider-lite' ),
		'bottom-left'   => esc_html__( 'Bottom Left', 'bdthemes-prime-slider-lite' ),
		'bottom-center' => esc_html__( 'Bottom Center', 'bdthemes-prime-slider-lite' ),
		'bottom-right'  => esc_html__( 'Bottom Right', 'bdthemes-prime-slider-lite' ),
	];

	return $position_options;
}


function prime_slider_pagination_position() {
	$position_options = [ 
		'top-left'      => esc_html__( 'Top Left', 'bdthemes-prime-slider-lite' ),
		'top-center'    => esc_html__( 'Top Center', 'bdthemes-prime-slider-lite' ),
		'top-right'     => esc_html__( 'Top Right', 'bdthemes-prime-slider-lite' ),
		'bottom-left'   => esc_html__( 'Bottom Left', 'bdthemes-prime-slider-lite' ),
		'bottom-center' => esc_html__( 'Bottom Center', 'bdthemes-prime-slider-lite' ),
		'bottom-right'  => esc_html__( 'Bottom Right', 'bdthemes-prime-slider-lite' ),
	];

	return $position_options;
}

// Title Tags
function prime_slider_title_tags() {
	$title_tags = [ 
		'h1'   => esc_html__( 'H1', 'bdthemes-prime-slider-lite' ),
		'h2'   => esc_html__( 'H2', 'bdthemes-prime-slider-lite' ),
		'h3'   => esc_html__( 'H3', 'bdthemes-prime-slider-lite' ),
		'h4'   => esc_html__( 'H4', 'bdthemes-prime-slider-lite' ),
		'h5'   => esc_html__( 'H5', 'bdthemes-prime-slider-lite' ),
		'h6'   => esc_html__( 'H6', 'bdthemes-prime-slider-lite' ),
		'div'  => esc_html__( 'div', 'bdthemes-prime-slider-lite' ),
		'span' => esc_html__( 'span', 'bdthemes-prime-slider-lite' ),
		'p'    => esc_html__( 'p', 'bdthemes-prime-slider-lite' ),
	];

	return $title_tags;
}

function prime_slider_time_diff( $from, $to = '' ) {
	$diff    = human_time_diff( $from, $to );
	$replace = array(
		' hour'    => 'h',
		' hours'   => 'h',
		' day'     => 'd',
		' days'    => 'd',
		' minute'  => 'm',
		' minutes' => 'm',
		' second'  => 's',
		' seconds' => 's',
	);

	return strtr( $diff, $replace );
}

function prime_slider_post_time_diff( $format = '' ) {
	$displayAgo = esc_html__( 'ago', 'bdthemes-prime-slider-lite' );

	if ( $format == 'short' ) {
		$output = prime_slider_time_diff( strtotime( get_the_date() ), current_time( 'timestamp' ) );
	} else {
		$output = human_time_diff( strtotime( get_the_date() ), current_time( 'timestamp' ) );
	}

	$output = $output . ' ' . $displayAgo;

	return $output;
}

function prime_slider_custom_excerpt( $limit = 25, $strip_shortcode = false, $trail = '' ) {

	$output = get_the_content();

	// Strip before trimming: a cut inside a shortcode would leave a broken
	// fragment such as "[gallery" that strip_shortcodes() no longer matches.
	if ( $strip_shortcode ) {
		$output = strip_shortcodes( $output );
	}

	$limit = absint( $limit );

	if ( $limit ) {
		$output = wp_trim_words( $output, $limit, $trail );
	}

	return wpautop( $output );
}

if ( ! function_exists( 'bdtps_is_page_excluded' ) ) {
	function bdtps_is_page_excluded() {
		$excluded_pages = get_option( 'ps_excluded_pages', array() );
		
		if ( empty( $excluded_pages ) || ! is_array( $excluded_pages ) ) {
			return false;
		}

		$current_id = 0;
		
		if ( is_home() && ! is_front_page() ) {
			$current_id = get_option( 'page_for_posts' );
		} elseif ( is_front_page() ) {
			$current_id = get_option( 'page_on_front' );
		} elseif ( is_singular() ) {
			$current_id = get_queried_object_id();
		} elseif ( is_category() || is_tag() || is_tax() ) {
			return false;
		} elseif ( is_author() ) {
			return false;
		} elseif ( is_archive() ) {
			return false;
		} else {
			$current_id = get_queried_object_id();
		}
		
		$current_id = (int) $current_id;		
		$excluded_pages = array_map( 'intval', $excluded_pages );

		return $current_id > 0 && in_array( $current_id, $excluded_pages );
	}
}

/**
 * Restrict a post type taken from widget settings to the ones this site exposes to
 * visitors.
 *
 * The Source control is a SELECT whose options only list public post types, but
 * Elementor stores a control's value verbatim and never checks it against those
 * options, so the saved value is whatever was sent to the save endpoint. Anyone who
 * may use the editor on a post of their own can therefore point a slider at a
 * registered but non-public post type and have the widget render its published
 * entries. Post types that are public but flagged exclude_from_search (Elementor's
 * elementor_library, for example) are hidden from visitors elsewhere, so they must
 * not be reachable here either.
 *
 * @param string|array $post_type Requested post type(s).
 * @param string       $fallback  Post type to fall back to when nothing is allowed.
 * @return string|array Sanitized post type(s).
 */
if ( ! function_exists( 'prime_slider_sanitize_public_post_type' ) ) {
	function prime_slider_sanitize_public_post_type( $post_type, $fallback = 'post' ) {

		$is_allowed = static function ( $type ) {
			$object = get_post_type_object( $type );

			return $object && is_post_type_viewable( $type ) && empty( $object->exclude_from_search );
		};

		if ( is_array( $post_type ) ) {
			$requested = array_filter( $post_type, 'is_scalar' );
			$requested = array_values( array_filter( array_map( 'strval', $requested ), $is_allowed ) );

			return empty( $requested ) ? $fallback : $requested;
		}

		if ( ! is_scalar( $post_type ) ) {
			return $fallback;
		}

		$post_type = (string) $post_type;

		return $is_allowed( $post_type ) ? $post_type : $fallback;
	}
}

if ( ! function_exists( 'prime_slider_window_open_handler' ) ) {
	/**
	 * Build a window.open() call for an onclick attribute.
	 *
	 * Link URLs come from widget settings that any page editor (Contributor
	 * included) can save. A URL placed inside a JS string is not safe with
	 * esc_url() or a plain wp_json_encode(): a stored `&quot;` survives both and
	 * esc_attr() does not double-encode it, so the browser decodes it back to `"`
	 * before the handler is compiled and `&quot;);alert(1);(&quot;` breaks out of
	 * the string. Here the URL is decoded first, checked to be a web, mail, phone
	 * or relative URL, and JSON-encoded with every quote and markup character
	 * hex-escaped, so nothing in it can end the string.
	 *
	 * @param string $url    Link URL from a URL control.
	 * @param bool   $is_new Open in a new tab.
	 * @return string The handler, or an empty string when the URL is not allowed.
	 */
	function prime_slider_window_open_handler( $url, $is_new = false ) {
		// A URL saved by a user without unfiltered_html has been through kses,
		// which stores & as &amp;. The browser used to decode that inside the
		// attribute; the JSON string below is not decoded again, so decode it here,
		// before the scheme check runs on the real value.
		$url = html_entity_decode( (string) $url, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$url = esc_url_raw( trim( $url ), [ 'http', 'https', 'mailto', 'tel' ] );

		if ( '' === $url ) {
			return '';
		}

		$flags = JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP;

		return 'window.open(' . wp_json_encode( $url, $flags ) . ', ' . wp_json_encode( $is_new ? '_blank' : '_self' ) . ')';
	}
}

if ( ! function_exists( 'prime_slider_escape_shortcode_brackets' ) ) {
	/**
	 * Turn the square brackets in user-supplied text into HTML entities.
	 *
	 * Elementor output is part of the_content, and core runs do_shortcode() on it
	 * afterwards. Text that its owner can change at any time, such as an author's
	 * display name, is printed into that output, so it must not keep a literal [
	 * or ]: it is shown as text and never read as a shortcode. The entities display
	 * as the same characters, and esc_html()/esc_attr() leave them as they are.
	 *
	 * The references are hexadecimal on purpose. Every do_shortcode() pass ends by
	 * turning &#91; and &#93; back into brackets, and Elementor's element cache
	 * renders widgets inside such a pass, so decimal ones would be read in the next
	 * pass. For the same reason brackets that arrive already written as references
	 * are converted too: decimal or hexadecimal, zero-padded, in either case, or
	 * without the semicolon.
	 *
	 * Call it after escaping, on text printed between tags.
	 *
	 * @param string $text Text from a user.
	 * @return string
	 */
	function prime_slider_escape_shortcode_brackets( $text ) {
		return (string) preg_replace(
			[
				'/\[|&#(?:0*+91(?![0-9])|[xX]0*+5[bB](?![0-9a-fA-F]));?/',
				'/\]|&#(?:0*+93(?![0-9])|[xX]0*+5[dD](?![0-9a-fA-F]));?/',
			],
			[ '&#x5B;', '&#x5D;' ],
			(string) $text
		);
	}
}
