<?php
/**
 * Widget Manager — admin submenu page listing every custom Elementor
 * widget the theme ships (grouped by the same panel categories:
 * Content / Account / Shop) with an on/off switch per widget.
 *
 * Disabling a widget here adds its registry file key to the
 * 'charity_disabled_widgets' option; charity_register_widgets_cb()
 * (inc/elementor-registry.php) skips require_once/register() for anything
 * in that list, so a disabled widget genuinely never loads — not just
 * hidden from the panel.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ==================================================================
 * 1. Disabled-widgets option helpers
 * ================================================================== */

function charity_get_disabled_widgets() {
	$opt = get_option( 'charity_disabled_widgets', [] );
	return is_array( $opt ) ? array_values( array_unique( $opt ) ) : [];
}

/* ==================================================================
 * 2. Admin menu + Dashboard card
 * ================================================================== */

function charity_widget_manager_admin_menu() {
	add_submenu_page(
		'charity-dashboard',
		__( 'Widget Manager', 'charity' ),
		__( 'Widgets', 'charity' ),
		'edit_theme_options',
		'charity-widget-manager',
		'charity_widget_manager_render_page'
	);
}
add_action( 'admin_menu', 'charity_widget_manager_admin_menu' );

function charity_widget_manager_register_dashboard_tool() {
	if ( ! function_exists( 'charity_dashboard_register_tool' ) || ! function_exists( 'charity_widget_registry' ) ) {
		return;
	}
	$total    = count( charity_widget_registry() );
	$disabled = count( charity_get_disabled_widgets() );
	charity_dashboard_register_tool( 'widget-manager', [
		'label' => __( 'Widget Manager', 'charity' ),
		'desc'  => $disabled > 0
			/* translators: 1: total widget count, 2: disabled widget count */
			? sprintf( __( '%1$d Elementor widgets — %2$d turned off.', 'charity' ), $total, $disabled )
			/* translators: %d: total widget count */
			: sprintf( __( '%d Elementor widgets, all active.', 'charity' ), $total ),
		'icon'  => 'dashicons-screenoptions',
		'url'   => admin_url( 'admin.php?page=charity-widget-manager' ),
		'cap'   => 'edit_theme_options',
	] );
}
add_action( 'charity_dashboard_register_tools', 'charity_widget_manager_register_dashboard_tool' );

/* ==================================================================
 * 3. Assets
 * ================================================================== */

function charity_widget_manager_admin_assets( $hook ) {
	// See the matching comment in inc/theme-builder.php's
	// charity_tb_admin_assets() — every Charity submenu hook suffix
	// is prefixed "charity_page_", never "charity_page_".
	if ( 'charity_page_charity-widget-manager' !== $hook ) {
		return;
	}

	// Shared Charity admin tokens/header/stats-bar/filter-bar rules.
	$admin_css = get_template_directory() . '/assets/css/admin.css';
	wp_enqueue_style(
		'charity-admin',
		get_template_directory_uri() . '/assets/css/admin.css',
		[ 'wp-admin' ],
		file_exists( $admin_css ) ? filemtime( $admin_css ) : CHARITY_VERSION
	);

	// Elementor's own icon font — so each card shows the exact icon that
	// widget uses inside the Elementor panel itself (not loaded on normal
	// wp-admin screens by default, so it's enqueued directly here).
	// Enqueued BEFORE our own stylesheet (and declared as its dependency
	// below) so our card-icon centering rules always load after — and
	// therefore win the cascade over — this font's own base
	// `[class*=" eicon-"] { display: inline-block; }` rule.
	$icon_deps = [];
	if ( defined( 'ELEMENTOR_ASSETS_URL' ) ) {
		wp_enqueue_style(
			'charity-elementor-icons',
			ELEMENTOR_ASSETS_URL . 'lib/eicons/css/elementor-icons.css',
			[],
			defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : CHARITY_VERSION
		);
		$icon_deps[] = 'charity-elementor-icons';
	}

	$css = get_template_directory() . '/assets/css/admin-widget-manager.css';
	wp_enqueue_style(
		'charity-widget-manager-admin',
		get_template_directory_uri() . '/assets/css/admin-widget-manager.css',
		array_merge( [ 'charity-admin' ], $icon_deps ),
		file_exists( $css ) ? filemtime( $css ) : CHARITY_VERSION
	);

	$js = get_template_directory() . '/assets/js/admin-widget-manager.js';
	wp_enqueue_script(
		'charity-widget-manager-admin',
		get_template_directory_uri() . '/assets/js/admin-widget-manager.js',
		[ 'jquery' ],
		file_exists( $js ) ? filemtime( $js ) : CHARITY_VERSION,
		true
	);
	wp_localize_script( 'charity-widget-manager-admin', 'charityWidgetManager', [
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'charity_widget_manager' ),
	] );
}
add_action( 'admin_enqueue_scripts', 'charity_widget_manager_admin_assets' );

/* ==================================================================
 * 4. AJAX toggle
 * ================================================================== */

function charity_widget_manager_ajax_toggle() {
	check_ajax_referer( 'charity_widget_manager', 'nonce' );

	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_send_json_error( [ 'message' => __( 'Permission denied.', 'charity' ) ], 403 );
	}

	$file    = isset( $_POST['file'] ) ? sanitize_text_field( wp_unslash( $_POST['file'] ) ) : '';
	$enabled = ! empty( $_POST['enabled'] ) && 'true' === $_POST['enabled'];

	$registry = function_exists( 'charity_widget_registry' ) ? charity_widget_registry() : [];
	if ( '' === $file || ! isset( $registry[ $file ] ) ) {
		wp_send_json_error( [ 'message' => __( 'Unknown widget.', 'charity' ) ], 400 );
	}

	$disabled = charity_get_disabled_widgets();
	if ( $enabled ) {
		$disabled = array_values( array_diff( $disabled, [ $file ] ) );
	} elseif ( ! in_array( $file, $disabled, true ) ) {
		$disabled[] = $file;
	}
	update_option( 'charity_disabled_widgets', $disabled );

	wp_send_json_success( [
		'file'          => $file,
		'enabled'       => $enabled,
		'disabledCount' => count( $disabled ),
		'totalCount'    => count( $registry ),
	] );
}
add_action( 'wp_ajax_charity_toggle_widget', 'charity_widget_manager_ajax_toggle' );

/* ==================================================================
 * 5. Render
 * ================================================================== */

/**
 * Category slug => [label, dashicon] shown as section headers.
 * Mirrors charity_elementor_category_cb() in inc/elementor-registry.php.
 */
function charity_widget_manager_categories() {
	return [
		'charity-content'  => [ 'label' => __( 'Content', 'charity' ), 'icon' => 'dashicons-layout', 'desc' => __( 'Generic building blocks usable on any page — headings, sliders, cards.', 'charity' ) ],
		'charity-account'  => [ 'label' => __( 'Account', 'charity' ), 'icon' => 'dashicons-admin-users', 'desc' => __( 'My Account dashboard sidebar, content and login/register widgets.', 'charity' ) ],
		'charity-checkout' => [ 'label' => __( 'Shop', 'charity' ), 'icon' => 'dashicons-cart', 'desc' => __( 'Product, cart, checkout and order-received page widgets.', 'charity' ) ],
	];
}

/**
 * Instantiate every registered widget class (regardless of its current
 * enabled/disabled state — the manager needs to show disabled ones too)
 * and collect display metadata. Safe: Widget_Base's constructor has no
 * side effects beyond parsing the (empty) settings passed in.
 */
function charity_widget_manager_get_widgets() {
	if ( ! function_exists( 'charity_widget_registry' ) ) {
		return [];
	}
	$dir      = get_template_directory() . '/inc/elementor-widgets/';
	$registry = charity_widget_registry();
	$disabled = charity_get_disabled_widgets();
	$widgets  = [];

	foreach ( $registry as $file => $class ) {
		if ( ! class_exists( $class ) && file_exists( $dir . $file ) ) {
			require_once $dir . $file;
		}
		if ( ! class_exists( $class ) ) {
			continue;
		}
		try {
			$instance = new $class( [ 'id' => 'charity_wm_preview', 'settings' => [] ], [] );
			$name     = $instance->get_name();
			$title    = $instance->get_title();
			$icon     = $instance->get_icon();
			$cats     = (array) $instance->get_categories();
			$category = $cats[0] ?? 'charity-content';
		} catch ( \Throwable $e ) {
			$name     = $class;
			$title    = $class;
			$icon     = 'eicon-apps';
			$category = 'charity-content';
		}

		$widgets[] = [
			'file'     => $file,
			'class'    => $class,
			'name'     => $name,
			'title'    => $title,
			'icon'     => $icon,
			'category' => $category,
			'enabled'  => ! in_array( $file, $disabled, true ),
		];
	}

	return $widgets;
}

function charity_widget_manager_render_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	$widgets    = charity_widget_manager_get_widgets();
	$categories = charity_widget_manager_categories();

	$grouped = array_fill_keys( array_keys( $categories ), [] );
	foreach ( $widgets as $w ) {
		$cat = isset( $grouped[ $w['category'] ] ) ? $w['category'] : 'charity-content';
		$grouped[ $cat ][] = $w;
	}

	$total    = count( $widgets );
	$active   = count( array_filter( $widgets, fn( $w ) => $w['enabled'] ) );
	$inactive = $total - $active;
	?>
	<div class="wrap charity-admin-wrap charity-wm-wrap">

		<div class="charity-admin-header">
			<div class="charity-admin-header__left">
				<iconify-icon icon="mdi:view-grid-outline" width="32" height="32" class="charity-admin-icon"></iconify-icon>
				<div>
					<h1><?php esc_html_e( 'Widget Manager', 'charity' ); ?></h1>
					<p><?php esc_html_e( 'Every widget Charity adds to Elementor, at a glance. Turn off anything you don\'t use — disabled widgets stop loading entirely, keeping the editor lean.', 'charity' ); ?></p>
				</div>
			</div>
		</div>

		<div class="charity-stats-bar">
			<div class="charity-stat">
				<div class="charity-stat__icon"><iconify-icon icon="mdi:widgets-outline" width="22" height="22"></iconify-icon></div>
				<div class="charity-stat__body">
					<span class="charity-stat__number"><?php echo esc_html( $total ); ?></span>
					<span class="charity-stat__label"><?php esc_html_e( 'Total Widgets', 'charity' ); ?></span>
				</div>
			</div>
			<div class="charity-stat">
				<div class="charity-stat__icon" style="background:var(--charity-accent-bg);color:var(--charity-success);"><iconify-icon icon="mdi:check-circle-outline" width="22" height="22"></iconify-icon></div>
				<div class="charity-stat__body">
					<span class="charity-stat__number" id="charity-wm-active-count"><?php echo esc_html( $active ); ?></span>
					<span class="charity-stat__label"><?php esc_html_e( 'Active', 'charity' ); ?></span>
				</div>
			</div>
			<div class="charity-stat">
				<div class="charity-stat__icon charity-stat__icon--completed"><iconify-icon icon="mdi:close-circle-outline" width="22" height="22"></iconify-icon></div>
				<div class="charity-stat__body">
					<span class="charity-stat__number" id="charity-wm-inactive-count"><?php echo esc_html( $inactive ); ?></span>
					<span class="charity-stat__label"><?php esc_html_e( 'Inactive', 'charity' ); ?></span>
				</div>
			</div>
			<div class="charity-stat">
				<div class="charity-stat__icon" style="background:var(--charity-accent-bg);color:var(--charity-teal);"><iconify-icon icon="mdi:shape-outline" width="22" height="22"></iconify-icon></div>
				<div class="charity-stat__body">
					<span class="charity-stat__number"><?php echo esc_html( count( $categories ) ); ?></span>
					<span class="charity-stat__label"><?php esc_html_e( 'Categories', 'charity' ); ?></span>
				</div>
			</div>
		</div>

		<div class="charity-filter-bar">
			<div class="charity-filter-search">
				<iconify-icon icon="mdi:magnify" width="16" height="16"></iconify-icon>
				<input type="text" id="charity-wm-search" placeholder="<?php esc_attr_e( 'Search widgets…', 'charity' ); ?>" autocomplete="off">
			</div>
		</div>

		<?php if ( empty( $widgets ) ) : ?>
			<div class="charity-empty-state">
				<h2><?php esc_html_e( 'No widgets found', 'charity' ); ?></h2>
				<p><?php esc_html_e( 'The widget registry came back empty — check inc/elementor-registry.php.', 'charity' ); ?></p>
			</div>
		<?php else : ?>
			<?php foreach ( $categories as $slug => $meta ) :
				$items = $grouped[ $slug ];
				if ( empty( $items ) ) continue;
				?>
				<div class="charity-wm-section" data-category="<?php echo esc_attr( $slug ); ?>">
					<div class="charity-wm-section__head">
						<span class="charity-wm-section__icon dashicons <?php echo esc_attr( $meta['icon'] ); ?>"></span>
						<div>
							<h2><?php echo esc_html( $meta['label'] ); ?> <span class="charity-wm-section__count"><?php echo esc_html( count( $items ) ); ?></span></h2>
							<p><?php echo esc_html( $meta['desc'] ); ?></p>
						</div>
					</div>
					<div class="charity-wm-grid">
						<?php foreach ( $items as $w ) : ?>
							<div class="charity-wm-card<?php echo $w['enabled'] ? '' : ' is-disabled'; ?>" data-widget-title="<?php echo esc_attr( strtolower( $w['title'] . ' ' . $w['name'] ) ); ?>">
								<div class="charity-wm-card__top">
									<span class="charity-wm-card__icon <?php echo esc_attr( $w['icon'] ); ?>"></span>
									<label class="charity-settings-switch charity-wm-switch">
										<input type="checkbox" class="charity-wm-toggle" data-file="<?php echo esc_attr( $w['file'] ); ?>" <?php checked( $w['enabled'] ); ?>>
										<span></span>
									</label>
								</div>
								<div class="charity-wm-card__title"><?php echo esc_html( $w['title'] ); ?></div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endforeach; ?>
			<p class="charity-wm-empty-search" id="charity-wm-empty-search" style="display:none;"><?php esc_html_e( 'No widgets match your search.', 'charity' ); ?></p>
		<?php endif; ?>

	</div>
	<?php
}
