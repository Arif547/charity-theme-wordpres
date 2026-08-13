<?php
/**
 * Charity Dashboard — top-level admin menu that hosts every custom Charity
 * admin screen (Theme Builder, Contact Submissions, …) as a submenu, so the
 * WP sidebar gets ONE "Charity" entry instead of one per feature.
 *
 * Any file can add its own card to the Dashboard overview page by calling
 * charity_dashboard_register_tool() — no need to edit this file when a new
 * tool is added later.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ==================================================================
 * 1. Top-level menu
 * ================================================================== */

function charity_dashboard_admin_menu() {
	add_menu_page(
		__( 'Charity', 'charity' ),
		__( 'Charity', 'charity' ),
		'edit_theme_options',
		'charity-dashboard',
		'charity_dashboard_render_page',
		'dashicons-heart',
		27
	);

	// Re-declare the same slug as the first submenu item so it reads
	// "Dashboard" in the sidebar instead of repeating "Charity".
	add_submenu_page(
		'charity-dashboard',
		__( 'Charity Dashboard', 'charity' ),
		__( 'Dashboard', 'charity' ),
		'edit_theme_options',
		'charity-dashboard',
		'charity_dashboard_render_page'
	);
}
add_action( 'admin_menu', 'charity_dashboard_admin_menu', 5 );

/* ==================================================================
 * 2. Tool registry — other admin files call this to add their own card
 * ================================================================== */

/**
 * Register a card on the Charity Dashboard overview page.
 *
 * @param string $key  Unique key (e.g. 'theme-builder').
 * @param array  $args {
 *     @type string $label Card title.
 *     @type string $desc  One-line description.
 *     @type string $icon  Dashicon class, e.g. 'dashicons-layout'.
 *     @type string $url   admin_url() link the card points to.
 *     @type string $cap   Capability required to see the card. Default 'edit_theme_options'.
 * }
 */
function charity_dashboard_register_tool( $key, $args ) {
	global $charity_dashboard_tools;
	if ( ! is_array( $charity_dashboard_tools ) ) {
		$charity_dashboard_tools = array();
	}
	$charity_dashboard_tools[ $key ] = wp_parse_args( $args, array(
		'label'  => '',
		'desc'   => '',
		'icon'   => 'dashicons-admin-generic',
		'url'    => '',
		'cap'    => 'edit_theme_options',
		'target' => '', // e.g. '_blank' for a link that isn't a WP admin screen (the Documentation card).
	) );
}

/**
 * @return array Registered tools the current user can see.
 */
function charity_dashboard_get_tools() {
	global $charity_dashboard_tools;
	$tools = is_array( $charity_dashboard_tools ) ? $charity_dashboard_tools : array();

	return array_filter( $tools, function( $tool ) {
		return current_user_can( $tool['cap'] );
	} );
}

/* ==================================================================
 * 3. Admin assets (this screen only)
 * ================================================================== */

function charity_dashboard_admin_assets( $hook ) {
	if ( 'toplevel_page_charity-dashboard' !== $hook ) {
		return;
	}

	$css = get_template_directory() . '/assets/css/admin-dashboard.css';
	wp_enqueue_style(
		'charity-dashboard-admin',
		get_template_directory_uri() . '/assets/css/admin-dashboard.css',
		array(),
		file_exists( $css ) ? filemtime( $css ) : CHARITY_VERSION
	);
}
add_action( 'admin_enqueue_scripts', 'charity_dashboard_admin_assets' );

/**
 * Documentation card — the theme's full setup/usage guide is a plain HTML
 * file shipped at the theme root (documentation.html, no WP page needed for
 * it), so this is the one card that opens in a new tab instead of an admin
 * screen. Registered here (not in a separate file) since it's not really a
 * "tool" — just making sure it's actually findable once installed.
 */
function charity_dashboard_register_docs_tool() {
	charity_dashboard_register_tool( 'documentation', array(
		'label'  => __( 'Documentation', 'charity' ),
		'desc'   => __( 'Setup guide, demo import, and every feature explained.', 'charity' ),
		'icon'   => 'dashicons-media-text',
		'url'    => get_template_directory_uri() . '/documentation.html',
		'target' => '_blank',
	) );
}
add_action( 'charity_dashboard_register_tools', 'charity_dashboard_register_docs_tool' );

/* ==================================================================
 * 4. Render — overview page
 * ================================================================== */

function charity_dashboard_render_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	/**
	 * Fires right before the Dashboard overview renders — the hook point
	 * every Charity admin feature uses to register its own card.
	 */
	do_action( 'charity_dashboard_register_tools' );

	$tools = charity_dashboard_get_tools();
	?>
	<div class="wrap charity-dash">

		<div class="charity-dash-hero">
			<div>
				<h1><?php esc_html_e( 'Charity', 'charity' ); ?></h1>
				<p><?php esc_html_e( 'Everything built into the Charity theme — Theme Builder, forms and whatever gets added next — lives here.', 'charity' ); ?></p>
			</div>
			<a class="charity-dash-hero__docs-btn" href="<?php echo esc_url( get_template_directory_uri() . '/documentation.html' ); ?>" target="_blank" rel="noopener">
				<span class="dashicons dashicons-media-text"></span>
				<?php esc_html_e( 'View Documentation', 'charity' ); ?>
			</a>
			<span class="charity-dash-hero__badge dashicons dashicons-heart"></span>
		</div>

		<?php if ( empty( $tools ) ) : ?>
			<div class="charity-dash-empty">
				<span class="dashicons dashicons-admin-generic"></span>
				<p><?php esc_html_e( 'No tools registered yet.', 'charity' ); ?></p>
			</div>
		<?php else : ?>
			<div class="charity-dash-grid">
				<?php foreach ( $tools as $tool ) : ?>
					<a class="charity-dash-card" href="<?php echo esc_url( $tool['url'] ); ?>"<?php echo $tool['target'] ? ' target="' . esc_attr( $tool['target'] ) . '" rel="noopener"' : ''; ?>>
						<span class="charity-dash-card__icon dashicons <?php echo esc_attr( $tool['icon'] ); ?>"></span>
						<span class="charity-dash-card__title"><?php echo esc_html( $tool['label'] ); ?></span>
						<?php if ( $tool['desc'] ) : ?>
							<span class="charity-dash-card__desc"><?php echo esc_html( $tool['desc'] ); ?></span>
						<?php endif; ?>
						<span class="charity-dash-card__arrow dashicons dashicons-arrow-right-alt2"></span>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

	</div>
	<?php
}

/* ==================================================================
 * 5. Required-plugin notice — informational only, does NOT block
 *    theme activation. A hard "Requires Plugins" gate in style.css
 *    was tried and dropped: it stops a buyer from even activating the
 *    theme to look around before they've installed anything, which is
 *    worse setup UX than just telling them what's missing.
 * ================================================================== */

function charity_required_plugins_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	$missing = array();
	if ( ! did_action( 'elementor/loaded' ) && ! class_exists( '\Elementor\Plugin' ) ) {
		$missing[] = __( 'Elementor', 'charity' );
	}
	if ( ! class_exists( 'WooCommerce' ) ) {
		$missing[] = __( 'WooCommerce', 'charity' );
	}
	if ( empty( $missing ) ) {
		return;
	}
	?>
	<div class="notice notice-warning is-dismissible">
		<p>
			<strong><?php esc_html_e( 'Charity', 'charity' ); ?></strong>
			&mdash;
			<?php
			printf(
				/* translators: %s: comma-separated list of missing plugin names */
				esc_html__( 'this theme needs %s installed and active for checkout and the page-building widgets to work.', 'charity' ),
				esc_html( implode( ', ', $missing ) )
			);
			?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=charity-demo-content' ) ); ?>"><?php esc_html_e( 'Install with one click', 'charity' ); ?></a>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'charity_required_plugins_notice' );
