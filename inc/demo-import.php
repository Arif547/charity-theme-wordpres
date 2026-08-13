<?php
/**
 * Charity Demo Content Import — registers Charity's finished demo design as a
 * One Click Demo Import (OCDI, free WordPress.org plugin) profile, so a
 * buyer can import this exact site — pages, products, blog posts,
 * every Theme Builder template, and Customizer settings — in one click.
 *
 * OCDI is entirely optional: the theme works fully without it, and nothing
 * in this file does anything unless OCDI is installed and active.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the demo-AUTHORING tools (the "Bundled demos" table, "Add a new
 * demo" form, and "Export / update a demo package" card on the Demo Content
 * admin page) should be shown. A buyer only ever needs the "Import Demo
 * Data" button — none of the authoring tools mean anything to them and just
 * add confusing, irrelevant UI (they don't need to "add a new demo" or
 * export one; they're using an already-finished theme).
 *
 * Defaults to false right here in the theme (see the guarded define()
 * below), so a shipped theme never shows this to a buyer no matter what —
 * but to turn it on for your OWN working site, put this in wp-config.php,
 * above the "That's all, stop editing!" line (wp-config.php always loads
 * before the theme does, so it overrides the false default below; putting
 * it in wp-config.php instead of editing this file directly means it can
 * never accidentally end up `true` in a .zip you hand to a buyer):
 *
 *     define( 'CHARITY_DEMO_AUTHOR_TOOLS', true );
 *
 * @return bool
 */
if ( ! defined( 'CHARITY_DEMO_AUTHOR_TOOLS' ) ) {
	define( 'CHARITY_DEMO_AUTHOR_TOOLS', false );
}

function charity_demo_author_tools_enabled() {
	return CHARITY_DEMO_AUTHOR_TOOLS;
}

/* ==================================================================
 * 1. Import profile registration — one per demo-content/<slug>/ folder.
 *
 * A theme can ship more than one demo design. Adding one is purely a file
 * operation, never a code change: create demo-content/<slug>/ (via the
 * "Add a new demo" form on the Demo Content admin page, or just an FTP
 * mkdir), drop content.xml/customizer.dat/widgets.wie/screenshot.jpg/
 * demo.json into it, and it shows up in OCDI's import screen on its own —
 * this function re-scans demo-content/ on every request. Once there's more
 * than one, OCDI automatically shows a "choose a demo" screen using each
 * profile's import_file_name/categories/import_preview_image_url below.
 * ================================================================== */

/**
 * Every subfolder under demo-content/ that has a demo.json — i.e. a demo
 * the admin has created, whether or not its content.xml has been dropped in
 * yet. Used by the admin Export UI so a freshly-created folder is pickable
 * immediately. Buyer-facing import readiness is a stricter check — see
 * charity_demo_list_folders() below.
 *
 * @return string[] Folder names (slugs), sorted.
 */
function charity_demo_list_all_folders() {
	$base = get_template_directory() . '/demo-content';
	$out  = array();
	if ( ! is_dir( $base ) ) {
		return $out;
	}
	foreach ( scandir( $base ) as $entry ) {
		if ( '.' === $entry || '..' === $entry || ! is_dir( $base . '/' . $entry ) ) {
			continue;
		}
		$out[] = $entry;
	}
	sort( $out );
	return $out;
}

/**
 * Demo folders that are actually ready to offer a buyer — have a
 * content.xml, the one file every import needs. This is what
 * charity_demo_import_files() builds OCDI's list from, so a demo folder
 * that's only half-filled-in (created but not yet exported into) never
 * shows up as a real import option.
 *
 * @return string[] Folder names (slugs), sorted.
 */
function charity_demo_list_folders() {
	$base = get_template_directory() . '/demo-content';
	return array_values(
		array_filter(
			charity_demo_list_all_folders(),
			function ( $slug ) use ( $base ) {
				return file_exists( $base . '/' . $slug . '/content.xml' );
			}
		)
	);
}

/**
 * A demo folder's display metadata (name/category/import notice) — read
 * from its demo.json if present, falling back to sane defaults derived
 * from the folder name so a demo with no demo.json yet still works.
 *
 * @param string $slug Demo folder name.
 * @return array { name, category, notice }
 */
function charity_demo_get_meta( $slug ) {
	$default = array(
		'name'     => ucwords( str_replace( array( '-', '_' ), ' ', $slug ) ),
		'category' => __( 'Charity', 'charity' ),
		'notice'   => __( 'Run this only once, on a fresh WordPress install with Elementor and WooCommerce already active — importing adds content and overwrites matching Customizer settings.', 'charity' ),
	);

	$path = get_template_directory() . '/demo-content/' . $slug . '/demo.json';
	if ( file_exists( $path ) ) {
		$data = json_decode( (string) file_get_contents( $path ), true );
		if ( is_array( $data ) ) {
			$default = array_merge( $default, array_intersect_key( $data, $default ) );
		}
	}

	return $default;
}

/**
 * Writes (merging over any existing values) a demo folder's demo.json.
 * Creates the folder first if it doesn't exist yet — this is the entire
 * implementation of "Add a new demo" on the admin page.
 *
 * @param string $slug Demo folder name.
 * @param array  $meta Any of { name, category, notice } to set/update.
 */
function charity_demo_save_meta( $slug, $meta ) {
	$dir = get_template_directory() . '/demo-content/' . $slug;
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
		// Blocks directory listing on servers that don't disable it by
		// default (same convention WordPress core itself uses for
		// wp-content/uploads/ and every plugin/theme folder) — matters here
		// since this folder briefly holds a full site-content export before
		// charity_demo_after_import()'s cleanup removes it.
		file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- same as demo.json below, theme-owner-only tool writing inside its own theme folder.
	}

	$path     = $dir . '/demo.json';
	$existing = array();
	if ( file_exists( $path ) ) {
		$decoded = json_decode( (string) file_get_contents( $path ), true );
		if ( is_array( $decoded ) ) {
			$existing = $decoded;
		}
	}

	file_put_contents( $path, wp_json_encode( array_merge( $existing, $meta ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- theme-owner-only admin tool writing inside its own theme folder, same as every other file here.
}

/**
 * Which demo-content/ subfolder the after-import fixups (term-ID remap,
 * term-meta import) should read from when there's no $selected_import to
 * read a slug from — the manual "Fix ..." admin-post triggers, which run
 * standalone rather than as part of an actual OCDI import. Prefers whichever
 * demo was imported most recently; falls back to the first available one.
 *
 * @return string Absolute path to a demo-content/<slug> folder.
 */
function charity_demo_get_active_dir() {
	$base = get_template_directory() . '/demo-content';
	$slug = get_option( 'charity_last_imported_demo' );

	if ( ! $slug || ! file_exists( $base . '/' . $slug . '/content.xml' ) ) {
		$all  = charity_demo_list_folders();
		$slug = $all ? $all[0] : '';
	}

	return $slug ? $base . '/' . $slug : $base;
}

function charity_demo_import_files() {
	$imports = array();

	foreach ( charity_demo_list_folders() as $slug ) {
		$dir  = get_template_directory() . '/demo-content/' . $slug;
		$uri  = get_template_directory_uri() . '/demo-content/' . $slug;
		$meta = charity_demo_get_meta( $slug );

		$import = array(
			'import_file_name'           => $meta['name'],
			'categories'                 => array( $meta['category'] ),
			// A local path, not a URL — OCDI reads this file straight off
			// disk (see Helpers::get_import_file() in the plugin: it only
			// falls back to fetching import_file_url over HTTP when
			// local_import_file is empty). content.xml is a full export of
			// every page/post/product/menu, so keeping it off a
			// public URL avoids leaving that permanently downloadable at
			// wp-content/themes/charity/demo-content/<slug>/content.xml on
			// every buyer's live site.
			'local_import_file'          => $dir . '/content.xml',
			// customizer.dat/widgets.wie/the preview image have no such
			// local-path option in OCDI (its downloader always fetches them
			// over HTTP, even for a same-site URL) — kept as URLs below.
			// Their content is low-sensitivity (theme_mods, classic widget
			// settings, a demo screenshot), so leaving them reachable is an
			// acceptable trade-off for keeping the demo files in place —
			// deleting them after import was considered but dropped: a buyer
			// whose first import goes wrong (wrong plugin state, cancelled
			// partway, etc.) needs to be able to just try again, and deleting
			// the source files would make that impossible without them
			// re-downloading and re-installing the theme from scratch.
			'import_widget_file_url'     => $uri . '/widgets.wie',
			'import_customizer_file_url' => $uri . '/customizer.dat',
			'import_preview_image_url'   => $uri . '/screenshot.jpg',
			'import_notice'              => $meta['notice'],
			// Custom key — OCDI passes this whole array through untouched to
			// ocdi/after_import, so this is how charity_demo_after_import()
			// knows which demo-content/ subfolder's content.xml/term-meta.json
			// belong to the import that just ran (see there for why that
			// matters: term-ID remapping reads content.xml's OLD ids).
			'charity_demo_slug'           => $slug,
		);

		// Only reference files that were actually generated/exist for this
		// demo — e.g. classic widget areas may be empty for it, or a
		// screenshot hasn't been added yet.
		if ( ! file_exists( $dir . '/widgets.wie' ) ) {
			unset( $import['import_widget_file_url'] );
		}
		if ( ! file_exists( $dir . '/screenshot.jpg' ) ) {
			unset( $import['import_preview_image_url'] );
		}

		$imports[] = $import;
	}

	return $imports;
}
add_filter( 'ocdi/import_files', 'charity_demo_import_files' );

/**
 * OCDI's "Before We Import Your Demo" screen hard-codes its own promotional
 * plugin list (WPForms, All in One SEO, MonsterInsights, ...) — these come
 * from the plugin's own PluginInstaller::get_partner_plugins() and have no
 * filter to remove or replace them; `ocdi/register_plugins` only lets a
 * theme ADD entries, never clear OCDI's own. Three of them ship
 * pre-checked, so a buyer who clicks "Continue & Import" without reading
 * closely ends up installing plugins Charity never asked for.
 *
 * This doesn't touch the list itself (still visible, still one click away
 * for anyone who actually wants WPForms/AIOSEO/etc.) — it just un-checks
 * every non-disabled box on load, so nothing installs unless the buyer
 * deliberately opts back in. Scoped tightly to OCDI's own admin screen via
 * both the page slug and the exact "Before We Import" content wrapper
 * class, so it can never affect any other admin page.
 */
function charity_ocdi_deselect_partner_plugins() {
	$screen = get_current_screen();
	if ( ! $screen || false === strpos( $screen->id, 'one-click-demo-import' ) ) {
		return;
	}
	// Not empty() — the import index for the first (often only) bundled
	// demo is the string "0", which empty() treats as falsy and would
	// wrongly skip this on exactly the common single-demo case.
	if ( ! isset( $_GET['import'] ) || '' === $_GET['import'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check of which OCDI screen state is showing, no state change.
		return;
	}
	?>
	<script>
	document.addEventListener( 'DOMContentLoaded', function () {
		document.querySelectorAll( '.ocdi-install-plugins-content-content input[type="checkbox"]:not(:disabled)' ).forEach( function ( cb ) {
			cb.checked = false;
		} );
	} );
	</script>
	<?php
}
add_action( 'admin_footer', 'charity_ocdi_deselect_partner_plugins' );

/* ==================================================================
 * 2. Capture which Elementor Kit was active BEFORE content import runs.
 *
 * Elementor's global colors/typography (the Kit) and Global Classes
 * (the Atomic CSS system) are both scoped to whichever Kit post the
 * 'elementor_active_kit' option points at — and that option is a raw ID,
 * outside the WXR content import entirely (see the note on
 * charity_demo_after_import() below). A fresh site already has its OWN
 * auto-created "Default Kit" active before the import ever runs; this
 * records that ID so after_import can tell it apart from the real one
 * that's about to be imported (both are titled "Default Kit").
 * ================================================================== */

function charity_demo_capture_pre_import_kit() {
	if ( class_exists( '\Elementor\Plugin' ) ) {
		set_transient( 'charity_demo_pre_import_kit_id', (int) get_option( 'elementor_active_kit' ), HOUR_IN_SECONDS );
	}
}
add_action( 'ocdi/before_content_import_execution', 'charity_demo_capture_pre_import_kit' );

/* ==================================================================
 * 3. After-import fixups.
 *
 * Everything else — Theme Builder templates (charity_template posts, see
 * inc/theme-builder.php), products, pages, posts, and media — is
 * already handled by the plain WXR content import. WooCommerce's Cart/
 * Checkout/My Account pages need no re-linking either: Theme Builder
 * matches them by condition (wc_checkout, wc_account, ...), not by a
 * hardcoded page ID, and WooCommerce creates fresh copies of those pages
 * on its own activation.
 *
 * What's left is content that's only ever referenced by a raw ID that
 * changes on import: nav menu locations, the static front page, and the
 * site logo (custom_logo is an attachment ID, not a URL string, so OCDI's
 * own Customizer-image importer — which only rewrites values that look
 * like an image URL — never touches it). All three are re-linked here by
 * looking up the freshly-imported menu/page/attachment by its known name,
 * the same pattern OCDI's own example importer uses.
 * ================================================================== */

function charity_demo_after_import( $selected_import = array() ) {
	// Which demo-content/ subfolder was just imported — OCDI passes back the
	// exact array charity_demo_import_files() returned for it, including the
	// 'charity_demo_slug' key added there. Needed below so the term-ID remap
	// and term-meta import read the RIGHT demo's content.xml/term-meta.json
	// when more than one demo is bundled. Falls back to the first available
	// demo folder if this ever fires without a selected import (shouldn't
	// happen through OCDI itself, but keeps this function safe to call
	// directly too).
	$slug = is_array( $selected_import ) && ! empty( $selected_import['charity_demo_slug'] )
		? $selected_import['charity_demo_slug']
		: '';
	if ( ! $slug ) {
		$all  = charity_demo_list_folders();
		$slug = $all ? $all[0] : '';
	}
	if ( $slug ) {
		update_option( 'charity_last_imported_demo', $slug );
	}
	$demo_dir = $slug ? get_template_directory() . '/demo-content/' . $slug : get_template_directory() . '/demo-content';

	// Nav menu locations registered in functions.php's charity_setup().
	// Names below match the actual menus in content.xml — update this map
	// if the live site's menus are ever renamed before a re-export.
	$menu_map = array(
		'primary'       => 'Menu',
		'footer'        => 'footer page',
		'footer_social' => 'Footer social',
		'footer_legal'  => 'Footer legel links',
	);

	$locations = array();
	foreach ( $menu_map as $location => $menu_name ) {
		$menu = get_term_by( 'name', $menu_name, 'nav_menu' );
		if ( $menu && ! is_wp_error( $menu ) ) {
			$locations[ $location ] = $menu->term_id;
		}
	}
	if ( $locations ) {
		set_theme_mod( 'nav_menu_locations', $locations );
	}

	// Front page — the live site uses a static "Home" page (no separate
	// posts page is set, so page_for_posts is left alone).
	$front = get_page_by_title( 'Home' );
	if ( $front ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $front->ID );
	}

	// Site logo — stored in theme_mods as an attachment ID (not a URL), so
	// OCDI's own Customizer-image import (which only rewrites string values
	// that look like an image URL) never touches it; the imported customizer.dat
	// still carries the OLD id, which points at nothing on the new site. Re-find
	// the freshly-imported logo by its known filename and fix the mod here.
	$logo = get_page_by_title( 'Charity logo', OBJECT, 'attachment' );
	if ( $logo ) {
		set_theme_mod( 'custom_logo', $logo->ID );
	}

	// A fresh WordPress install defaults to date-based permalinks; every
	// post/page/product URL in the imported content assumes the plain
	// postname structure the demo site uses. Without this, archive and
	// single-page routing won't match on the buyer's site until they visit
	// Settings > Permalinks themselves.
	update_option( 'permalink_structure', '/%postname%/' );

	flush_rewrite_rules();

	// Elementor's active Kit — the post that holds global colors/typography
	// and (in Elementor 4) the Global Classes order — is picked by a raw ID
	// in the 'elementor_active_kit' option, which the WXR import never
	// touches. The freshly-imported Kit post (title "Default Kit", same as
	// the auto-created one every fresh Elementor install already has) sits
	// in the DB but isn't active, so every global color/class falls back to
	// Elementor's defaults. Find whichever "Default Kit" ISN'T the one that
	// was already active before this import ran (captured by
	// charity_demo_capture_pre_import_kit()) and activate it.
	if ( did_action( 'elementor/loaded' ) && class_exists( '\Elementor\Plugin' ) ) {
		$pre_import_kit_id = (int) get_transient( 'charity_demo_pre_import_kit_id' );
		delete_transient( 'charity_demo_pre_import_kit_id' );

		$kit_args = array(
			'post_type'      => 'elementor_library',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_key'       => '_elementor_template_type',
			'meta_value'     => 'kit',
			'orderby'        => 'ID',
			'order'          => 'DESC', // Newest (just-imported) post first.
		);
		if ( $pre_import_kit_id ) {
			$kit_args['post__not_in'] = array( $pre_import_kit_id );
		}
		$kits = get_posts( $kit_args );

		if ( $kits ) {
			update_option( 'elementor_active_kit', $kits[0]->ID );
		}
	}

	// Elementor widgets that let the site owner pick specific taxonomy terms
	// to filter by (e.g. the Blog widget's category filter — see
	// charity_demo_remap_term_id_controls() for the full list) store that
	// choice as raw term_id integers inside the widget's _elementor_data
	// JSON. A fresh site mints brand-new term_ids for every taxonomy on
	// import, so those old hardcoded IDs point at nothing (or the wrong
	// term) here — the widget's tax_query then matches zero posts, which
	// looks like "the widget lost its content" until you re-open it and
	// clear the filter. Re-point every one of those IDs at the same term by
	// slug instead of leaving it broken.
	charity_demo_remap_term_id_controls( false, $demo_dir );

	// Term meta (theme-added taxonomy term fields — see
	// charity_term_meta_keys() for the current list) is added via
	// update_term_meta(), which WordPress's own exporter does not include in
	// the WXR file at all, so none of it survives a WXR import on its own.
	// See charity_demo_import_term_meta() for the file this reads.
	charity_demo_import_term_meta( $demo_dir );

	// Elementor caches every page's compiled CSS — including global classes
	// (Elementor 4's Atomic CSS system, e_global_class posts) and global
	// colors/fonts (the Kit) — as files on disk, keyed to the post/attachment
	// IDs that existed when they were generated. Those cache files don't
	// travel with a WXR import (they're not part of the export at all), and
	// the IDs they were keyed to no longer match anything on this site, so
	// every imported page renders with global classes/colors visibly missing
	// until the cache is cleared and Elementor regenerates it fresh. This is
	// the exact same "Clear Files & Data" action on Elementor's own Tools
	// page (includes/settings/tools.php) — just run automatically here so a
	// buyer never has to know that manual step exists.
	if ( did_action( 'elementor/loaded' ) && class_exists( '\Elementor\Plugin' ) ) {
		\Elementor\Plugin::$instance->files_manager->clear_cache();
	}
}
add_action( 'ocdi/after_import', 'charity_demo_after_import' );

/**
 * Re-point taxonomy term_ids stored inside Elementor widget settings
 * (_elementor_data) at their same term by slug, after a WXR import gave
 * every term a new ID.
 *
 * The only record of "what term_id used to mean which slug" is content.xml
 * itself (WordPress's own exporter writes a <wp:term> block — id, taxonomy,
 * slug — for every term actually used by the exported content), so that's
 * read directly here rather than trying to reconstruct it any other way.
 *
 * Control names below are the complete, audited list of Elementor controls
 * in this theme that persist a raw term_id (as opposed to a taxonomy
 * *slug*, which needs no fixing, or a post ID, a different bug) — either as
 * an array of them (multi-select filters) or a single one (a plain SELECT
 * control, like "which menu to show"): widget-blog.php's filter_categories
 * (the built-in 'category' taxonomy), and widget-nav-menu.php's
 * single-value 'nav_menu' control (which menu the widget renders — see the
 * note on $single_control_taxonomy_map below for why a header built with
 * this widget can otherwise end up silently showing the wrong menu after
 * import). Add a new entry here whenever a future widget's control persists
 * a raw term_id.
 *
 * @param bool        $return_report Return the full per-control report array instead of null.
 * @param string|null $demo_dir      Absolute path to a demo-content/<slug>
 *                                   folder. Defaults to charity_demo_get_active_dir().
 */
function charity_demo_remap_term_id_controls( $return_report = false, $demo_dir = null ) {
	$report = array();

	$demo_dir = $demo_dir ? $demo_dir : charity_demo_get_active_dir();
	$xml_path = $demo_dir . '/content.xml';
	if ( ! file_exists( $xml_path ) ) {
		return $return_report ? $report : null;
	}

	// Identifies which content.xml a post was last fixed against — a post
	// already processed for THIS exact file is skipped entirely on a later
	// run (see the loop at the bottom). This is what makes re-running this
	// (the "Fix Filter Widgets Now" button, or the automatic after-import
	// call) truly safe: without it, a post's setting could already hold a
	// NEW site id from a previous correct run, and that number could, by
	// pure coincidence, also appear as an OLD id for some unrelated term in
	// content.xml — re-deriving it from content.xml a second time would then
	// silently swap in the wrong term. Skipping the whole post avoids ever
	// reaching that ambiguity.
	$content_version = md5_file( $xml_path );

	libxml_use_internal_errors( true );
	$xml = simplexml_load_file( $xml_path );
	if ( ! $xml ) {
		return $return_report ? $report : null;
	}
	$wp_ns = $xml->channel->children( 'http://wordpress.org/export/1.2/' );

	$old_id_to_slug = array(); // taxonomy => [ old_term_id => slug ]
	foreach ( $wp_ns->term as $term ) {
		$tax  = (string) $term->term_taxonomy;
		$id   = (int) $term->term_id;
		$slug = (string) $term->term_slug;
		if ( $tax && $id && $slug ) {
			$old_id_to_slug[ $tax ][ $id ] = $slug;
		}
	}
	if ( ! $old_id_to_slug ) {
		return $return_report ? $report : null;
	}

	$new_slug_to_id = array(); // taxonomy => [ slug => new_term_id ]
	$new_id_to_name = array(); // taxonomy => [ term_id => name ] — for the report only.
	foreach ( array( 'category', 'nav_menu' ) as $tax ) {
		if ( ! taxonomy_exists( $tax ) ) {
			continue;
		}
		$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) );
		if ( is_wp_error( $terms ) ) {
			continue;
		}
		foreach ( $terms as $t ) {
			$new_slug_to_id[ $tax ][ $t->slug ]    = $t->term_id;
			$new_id_to_name[ $tax ][ $t->term_id ] = $t->name;
		}
	}

	$control_taxonomy_map = array(
		'filter_categories' => 'category', // widget-blog.php's category filter.
	);

	// A second map for controls that store ONE term_id (a plain int/string),
	// not an array of them — walked separately below since they need
	// $remap_id() called directly instead of array_map()'d. Currently just
	// the Nav Menu widget's own "Select Menu" control (widget-nav-menu.php):
	// it stores whichever nav_menu the site owner picked as a raw term_id,
	// the exact same kind of value that goes stale on import as the filter
	// controls above — a header built with this widget can end up silently
	// showing the FOOTER's menu (or vice versa) after import, since a fresh
	// site's nav_menu terms get new ids in whatever order WXR happens to
	// import them, not the export site's original numbering.
	$single_control_taxonomy_map = array(
		'nav_menu' => 'nav_menu',
	);

	$remap_id = function ( $old_id, $taxonomy ) use ( $old_id_to_slug, $new_slug_to_id, $new_id_to_name, &$report ) {
		$old_id = (int) $old_id;
		$row    = array(
			'taxonomy'      => $taxonomy,
			'old_id'        => $old_id,
			'old_slug'      => isset( $old_id_to_slug[ $taxonomy ][ $old_id ] ) ? $old_id_to_slug[ $taxonomy ][ $old_id ] : null,
			'new_id'        => $old_id,
			'new_name'      => isset( $new_id_to_name[ $taxonomy ][ $old_id ] ) ? $new_id_to_name[ $taxonomy ][ $old_id ] : null,
			'action'        => '',
		);

		// content.xml has a record of what this exact id used to mean — trust
		// THAT over "is some term already sitting at this number", and always
		// re-derive the answer from it. A number matching a real term on this
		// site proves nothing on its own: WXR import assigns ids in whatever
		// order it processes <wp:term> blocks, so id 36 being a real,
		// currently-valid term here does NOT mean it's the SAME term id 36
		// named on the export site — it can easily and silently be a
		// completely different term that happens to share that number. Always
		// resolving through the slug is what actually gets the right answer;
		// it's also naturally idempotent — a value this function already
		// corrected still has a content.xml entry for its OLD id, not the
		// NEW one, so a second run correctly leaves it alone (see the
		// per-post version marker in charity_demo_remap_term_id_controls(),
		// which additionally skips a post entirely once it's been processed
		// against this exact content.xml, so this function's own id
		// coincidences can never even come into play on a repeat run).
		if ( isset( $old_id_to_slug[ $taxonomy ][ $old_id ] ) ) {
			$slug = $old_id_to_slug[ $taxonomy ][ $old_id ];
			if ( isset( $new_slug_to_id[ $taxonomy ][ $slug ] ) ) {
				$row['action']   = 'remapped';
				$row['new_id']   = $new_slug_to_id[ $taxonomy ][ $slug ];
				$row['new_name'] = $new_id_to_name[ $taxonomy ][ $row['new_id'] ];
				$report[]        = $row;
				return $row['new_id'];
			}

			$row['action'] = 'slug_not_found_on_this_site';
			$report[]      = $row;
			return $old_id;
		}

		// content.xml has no record of this id at all — the only sane option
		// left is to trust it if it's currently a real term, otherwise leave
		// it exactly as-is rather than guess.
		$existing = get_term( $old_id, $taxonomy );
		if ( $existing && ! is_wp_error( $existing ) ) {
			$row['action']   = 'unknown_id_but_currently_valid';
			$row['new_name'] = $existing->name;
			$report[]        = $row;
			return $old_id;
		}

		$row['action'] = 'unknown_id_left_unchanged';
		$report[]      = $row;
		return $old_id;
	};

	// Recursively walks one Elementor element tree (a single post's full
	// _elementor_data), remapping any matching control it finds at any
	// nesting depth (widgets can sit inside sections/columns/containers).
	$walk = function ( &$elements, $post_label ) use ( &$walk, $control_taxonomy_map, $single_control_taxonomy_map, $remap_id, &$changed, &$report ) {
		foreach ( $elements as &$element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			if ( isset( $element['settings'] ) && is_array( $element['settings'] ) ) {
				foreach ( $control_taxonomy_map as $control => $taxonomy ) {
					if ( empty( $element['settings'][ $control ] ) || ! is_array( $element['settings'][ $control ] ) ) {
						continue;
					}
					$taxonomy_for_this_widget = $taxonomy;
					$before_count = count( $report );
					$remapped     = array_map(
						function ( $id ) use ( $remap_id, $taxonomy_for_this_widget ) {
							return $remap_id( $id, $taxonomy_for_this_widget );
						},
						$element['settings'][ $control ]
					);
					// Tag every report row this control just produced with
					// where it came from, so the report is readable.
					for ( $i = $before_count; $i < count( $report ); $i++ ) {
						$report[ $i ]['post']    = $post_label;
						$report[ $i ]['control'] = $control;
					}
					if ( $remapped !== $element['settings'][ $control ] ) {
						$element['settings'][ $control ] = $remapped;
						$changed = true;
					}
				}
				foreach ( $single_control_taxonomy_map as $control => $taxonomy ) {
					if ( empty( $element['settings'][ $control ] ) || is_array( $element['settings'][ $control ] ) ) {
						continue;
					}
					$before_count = count( $report );
					$remapped     = $remap_id( $element['settings'][ $control ], $taxonomy );
					for ( $i = $before_count; $i < count( $report ); $i++ ) {
						$report[ $i ]['post']    = $post_label;
						$report[ $i ]['control'] = $control;
					}
					if ( (string) $remapped !== (string) $element['settings'][ $control ] ) {
						$element['settings'][ $control ] = (string) $remapped;
						$changed = true;
					}
				}
			}
			if ( isset( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$walk( $element['elements'], $post_label );
			}
		}
		unset( $element );
	};

	$post_ids = get_posts( array(
		'post_type'      => array( 'page', 'post', 'charity_template' ),
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'meta_key'       => '_elementor_data',
	) );

	foreach ( $post_ids as $post_id ) {
		if ( get_post_meta( $post_id, '_charity_term_fix_version', true ) === $content_version ) {
			continue; // Already fixed against this exact content.xml — see the note above on why this matters.
		}

		$raw = get_post_meta( $post_id, '_elementor_data', true );
		if ( '' === $raw ) {
			continue;
		}
		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) ) {
			continue;
		}

		$changed = false;
		$walk( $data, get_the_title( $post_id ) . ' (#' . $post_id . ')' );

		if ( $changed ) {
			update_post_meta( $post_id, '_elementor_data', wp_slash( wp_json_encode( $data ) ) );
		}
		update_post_meta( $post_id, '_charity_term_fix_version', $content_version );
	}

	return $return_report ? $report : null;
}

/**
 * Which taxonomy terms carry which theme-added meta keys, and how each key
 * should be handled on export/import. This is the complete, audited list —
 * grep the theme for update_term_meta()/add_term_meta() calls if it's ever
 * extended. 'image' keys store an attachment ID; everything else is plain
 * data (arrays/strings) that survives a JSON round-trip unchanged.
 *
 * @return array taxonomy => [ meta_key => 'image'|'plain' ]
 */
function charity_term_meta_keys() {
	// Empty starting point — no custom taxonomy in this boilerplate adds its
	// own term meta yet. Add an entry here (taxonomy => [meta_key => 'image'
	// or 'plain']) whenever a future taxonomy needs its term meta preserved
	// across a demo-content export/import round trip.
	return array();
}

/**
 * Builds the term-meta.json payload: every taxonomy term's theme-added
 * meta (per charity_term_meta_keys()), keyed by taxonomy + slug (not
 * term_id — ids are exactly what changes on import). Image meta is stored
 * as the attachment's title, not its id, and re-resolved by title on
 * import — the same pattern charity_demo_after_import() already uses for
 * custom_logo.
 *
 * Why this file has to exist at all: WordPress's native WXR exporter
 * (Tools > Export, and the `wp export` WP-CLI command) does not include
 * term meta in its output — confirmed by inspecting a real export, it has
 * zero <wp:termmeta> blocks even though the WXR 1.2 format supports them.
 * So none of this data survives a WXR import on its own; content.xml still
 * imports the terms themselves correctly (id/slug/name/parent are core WXR
 * fields), just not any custom meta on them.
 *
 * @return array
 */
function charity_export_get_term_meta_data() {
	$out = array();

	foreach ( charity_term_meta_keys() as $taxonomy => $keys ) {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			continue;
		}
		$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
		if ( is_wp_error( $terms ) ) {
			continue;
		}

		foreach ( $terms as $term ) {
			$meta = array();
			foreach ( $keys as $key => $type ) {
				$value = get_term_meta( $term->term_id, $key, true );
				if ( '' === $value || array() === $value || null === $value ) {
					continue;
				}
				if ( 'image' === $type ) {
					$title = get_the_title( (int) $value );
					if ( $title ) {
						$meta[ $key ] = $title;
					}
				} else {
					$meta[ $key ] = $value;
				}
			}
			if ( $meta ) {
				$out[] = array(
					'taxonomy' => $taxonomy,
					'slug'     => $term->slug,
					'meta'     => $meta,
				);
			}
		}
	}

	return $out;
}

/**
 * Applies a demo folder's term-meta.json to the matching terms on this site
 * (found by taxonomy + slug — the terms themselves already imported fine
 * via WXR, only their meta is missing). Safe to run repeatedly: it always
 * just re-applies the same values.
 *
 * @param string|null $demo_dir Absolute path to a demo-content/<slug>
 *                               folder. Defaults to charity_demo_get_active_dir().
 */
function charity_demo_import_term_meta( $demo_dir = null ) {
	$demo_dir  = $demo_dir ? $demo_dir : charity_demo_get_active_dir();
	$json_path = $demo_dir . '/term-meta.json';
	if ( ! file_exists( $json_path ) ) {
		return;
	}

	$data = json_decode( (string) file_get_contents( $json_path ), true );
	if ( ! is_array( $data ) ) {
		return;
	}

	$meta_key_types = charity_term_meta_keys();

	foreach ( $data as $row ) {
		if ( empty( $row['taxonomy'] ) || empty( $row['slug'] ) || empty( $row['meta'] ) ) {
			continue;
		}
		$term = get_term_by( 'slug', $row['slug'], $row['taxonomy'] );
		if ( ! $term ) {
			continue;
		}

		foreach ( $row['meta'] as $key => $value ) {
			$type = isset( $meta_key_types[ $row['taxonomy'] ][ $key ] ) ? $meta_key_types[ $row['taxonomy'] ][ $key ] : 'plain';

			if ( 'image' === $type ) {
				$attachment = get_page_by_title( (string) $value, OBJECT, 'attachment' );
				if ( $attachment ) {
					update_term_meta( $term->term_id, $key, $attachment->ID );
				}
			} else {
				update_term_meta( $term->term_id, $key, $value );
			}
		}
	}
}

/* ==================================================================
 * 4. Allow SVG uploads for admins.
 *
 * The demo design's icon set (Elementor Image widgets throughout the
 * Theme Builder templates) is a library of individually uploaded SVG
 * files. WordPress core never allows the svg mime type — OCDI's content
 * import silently drops every SVG attachment without this, and an admin
 * can't add new icon images later either. Scoped to manage_options (not
 * every role) since unsanitized SVG can carry inline <script>; that risk
 * is accepted here the same way it is for any admin-only media upload.
 * ================================================================== */

function charity_allow_svg_upload_for_admins( $mimes ) {
	if ( current_user_can( 'manage_options' ) ) {
		$mimes['svg'] = 'image/svg+xml';
	}
	return $mimes;
}
add_filter( 'upload_mimes', 'charity_allow_svg_upload_for_admins' );

/* ==================================================================
 * 5. Dashboard card — optional, non-blocking. See charity_required_plugins_notice()
 *    in inc/admin-dashboard.php for why this theme avoids hard plugin gates;
 *    OCDI is a convenience for importing the demo design, never a requirement.
 * ================================================================== */

function charity_demo_import_register_dashboard_tool() {
	if ( ! function_exists( 'charity_dashboard_register_tool' ) ) {
		return;
	}

	charity_dashboard_register_tool( 'demo-import', array(
		'label' => __( 'Demo Content', 'charity' ),
		'desc'  => __( 'Import the bundled demo design on a fresh site, or export an updated demo package from this one.', 'charity' ),
		'icon'  => 'dashicons-download',
		'url'   => admin_url( 'admin.php?page=charity-demo-content' ),
		'cap'   => 'manage_options',
	) );
}
add_action( 'charity_dashboard_register_tools', 'charity_demo_import_register_dashboard_tool' );

/* ==================================================================
 * 6. Demo Content admin page — Import shortcut + a self-service Export
 *    tool for the theme owner. The export tool exists because most
 *    hosting doesn't offer WP-CLI/SSH access: content.xml still comes
 *    from WordPress's own native Tools > Export screen (nothing custom
 *    needed there), but customizer.dat and widgets.wie have no native
 *    WordPress UI, so a plain browser download is generated here instead.
 * ================================================================== */

function charity_demo_content_admin_menu() {
	add_submenu_page(
		'charity-dashboard',
		__( 'Demo Content', 'charity' ),
		__( 'Demo Content', 'charity' ),
		'manage_options',
		'charity-demo-content',
		'charity_demo_content_render_page'
	);
}
add_action( 'admin_menu', 'charity_demo_content_admin_menu' );

/**
 * Same widget-collection logic used by both the "is there anything to
 * export" check on the admin page and the actual widgets.wie download —
 * kept in one place so they can't drift apart.
 *
 * @return array Sidebar ID => { widget instance ID => settings }.
 */
function charity_export_get_widgets_data() {
	$out = array();

	foreach ( (array) get_option( 'sidebars_widgets' ) as $sidebar_id => $widget_ids ) {
		if ( 'wp_inactive_widgets' === $sidebar_id || ! is_array( $widget_ids ) || empty( $widget_ids ) ) {
			continue;
		}
		foreach ( $widget_ids as $widget_instance_id ) {
			$id_base = preg_replace( '/-[0-9]+$/', '', $widget_instance_id );
			$num     = (int) str_replace( $id_base . '-', '', $widget_instance_id );
			$all     = get_option( 'widget_' . $id_base );
			if ( isset( $all[ $num ] ) ) {
				$out[ $sidebar_id ][ $widget_instance_id ] = $all[ $num ];
			}
		}
	}

	return $out;
}

function charity_demo_content_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$ocdi_active = class_exists( '\OCDI\OneClickDemoImport' );
	$has_widgets = (bool) charity_export_get_widgets_data();

	$all_demos = charity_demo_list_all_folders();
	$active    = isset( $_GET['demo'] ) ? sanitize_title( wp_unslash( $_GET['demo'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view selector, no state change happens from reading it.
	if ( ! $active || ! in_array( $active, $all_demos, true ) ) {
		$active = $all_demos ? $all_demos[0] : '';
	}
	$author_tools = charity_demo_author_tools_enabled();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Charity Demo Content', 'charity' ); ?></h1>

		<?php if ( $author_tools && isset( $_GET['charity_demo_created'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only redirect flag. ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Demo folder created. Use the Export card below to fill it in (or upload files via FTP) — it appears in OCDI\'s import screen automatically as soon as content.xml exists.', 'charity' ); ?></p></div>
		<?php endif; ?>
		<?php if ( $author_tools && isset( $_GET['charity_demo_saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only redirect flag. ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved.', 'charity' ); ?></p></div>
		<?php endif; ?>

		<?php
		if ( function_exists( 'charity_render_required_plugins_card' ) ) {
			charity_render_required_plugins_card();
		}
		$plugins_ready = ! function_exists( 'charity_required_plugins_ready' ) || charity_required_plugins_ready();
		?>

		<div class="card" style="max-width:720px;">
			<h2><?php esc_html_e( 'Import (on a fresh site)', 'charity' ); ?></h2>
			<?php if ( ! $plugins_ready ) : ?>
				<p><?php esc_html_e( 'Activate the required plugins above first — importing before Elementor and WooCommerce are active will leave content only partly set up.', 'charity' ); ?></p>
				<p><button type="button" class="button button-primary" disabled><?php esc_html_e( 'Go to Import Demo Data', 'charity' ); ?></button></p>
			<?php elseif ( $ocdi_active ) : ?>
				<p><?php esc_html_e( 'Import a bundled demo — pages, products, blog posts, Theme Builder templates, and Customizer settings — onto this site. If more than one demo is bundled, OCDI shows a screen to pick which one.', 'charity' ); ?></p>
				<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'themes.php?page=one-click-demo-import' ) ); ?>"><?php esc_html_e( 'Go to Import Demo Data', 'charity' ); ?></a></p>
			<?php else : ?>
				<p><?php esc_html_e( 'Install the free "One Click Demo Import" plugin first — check its box in the Plugins card above and click Install All, or use the link below.', 'charity' ); ?></p>
				<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'plugin-install.php?s=one-click-demo-import&tab=search&type=term' ) ); ?>"><?php esc_html_e( 'Install One Click Demo Import', 'charity' ); ?></a></p>
			<?php endif; ?>
		</div>

		<?php if ( $author_tools ) : ?>

		<div class="card" style="max-width:720px;margin-top:20px;">
			<h2><?php esc_html_e( 'Bundled demos', 'charity' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Visible only on this site — a buyer never sees this section. Remove the CHARITY_DEMO_AUTHOR_TOOLS constant from wp-config.php to hide it here too.', 'charity' ); ?></p>

			<?php if ( ! $all_demos ) : ?>
				<p><?php esc_html_e( 'No demo folders yet — add one below.', 'charity' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Name', 'charity' ); ?></th>
							<th><?php esc_html_e( 'Folder', 'charity' ); ?></th>
							<th><?php esc_html_e( 'Category', 'charity' ); ?></th>
							<th><?php esc_html_e( 'Ready to import?', 'charity' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $all_demos as $slug ) :
							$meta  = charity_demo_get_meta( $slug );
							$ready = file_exists( get_template_directory() . '/demo-content/' . $slug . '/content.xml' );
						?>
							<tr>
								<td><?php echo esc_html( $meta['name'] ); ?></td>
								<td><code><?php echo esc_html( $slug ); ?></code></td>
								<td><?php echo esc_html( $meta['category'] ); ?></td>
								<td><?php echo $ready ? '&#10003;' : '&mdash;'; ?></td>
								<td><a href="<?php echo esc_url( add_query_arg( 'demo', $slug, admin_url( 'admin.php?page=charity-demo-content' ) ) ); ?>"><?php esc_html_e( 'Export into this one', 'charity' ); ?></a></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>

			<h3 style="margin-top:24px;"><?php esc_html_e( 'Add a new demo', 'charity' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Creates an empty demo folder. Fill it in with the Export card below (or a plain FTP upload) — it starts showing up in OCDI\'s import screen automatically the moment content.xml exists in it. No code changes needed for this or any future demo.', 'charity' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'charity_export_demo' ); ?>
				<input type="hidden" name="action" value="charity_create_demo" />
				<p>
					<label>
						<?php esc_html_e( 'Name', 'charity' ); ?><br />
						<input type="text" name="demo_name" required style="min-width:280px;" placeholder="<?php esc_attr_e( 'e.g. Charity — Adventure Demo', 'charity' ); ?>" />
					</label>
				</p>
				<p>
					<label>
						<?php esc_html_e( 'Category', 'charity' ); ?><br />
						<input type="text" name="demo_category" style="min-width:280px;" placeholder="<?php esc_attr_e( 'e.g. Adventure', 'charity' ); ?>" />
					</label>
				</p>
				<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Create Demo Folder', 'charity' ); ?></button></p>
			</form>
		</div>

		<?php if ( $active ) :
			$active_meta = charity_demo_get_meta( $active );
		?>
		<div class="card" style="max-width:720px;margin-top:20px;">
			<h2><?php esc_html_e( 'Export / update a demo package', 'charity' ); ?></h2>

			<?php if ( count( $all_demos ) > 1 ) : ?>
				<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" style="margin-bottom:14px;">
					<input type="hidden" name="page" value="charity-demo-content" />
					<label>
						<?php esc_html_e( 'Currently exporting into:', 'charity' ); ?>
						<select name="demo" onchange="this.form.submit()">
							<?php foreach ( $all_demos as $slug ) :
								$m = charity_demo_get_meta( $slug );
							?>
								<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $active, $slug ); ?>><?php echo esc_html( $m['name'] . ' (' . $slug . ')' ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<noscript><button type="submit" class="button"><?php esc_html_e( 'Switch', 'charity' ); ?></button></noscript>
				</form>
			<?php else : ?>
				<p>
					<?php
					printf(
						/* translators: %s: demo name */
						esc_html__( 'Exporting into: %s', 'charity' ),
						'<strong>' . esc_html( $active_meta['name'] ) . '</strong>'
					);
					?>
				</p>
			<?php endif; ?>

			<p><?php esc_html_e( 'Run this whenever this design or content changes and the bundled demo package needs to be refreshed. No WP-CLI or SSH access needed.', 'charity' ); ?></p>

			<ol>
				<li style="margin-bottom:10px;">
					<strong>content.xml</strong> —
					<?php
					printf(
						/* translators: 1: link to the native WordPress export screen, 2: target file path */
						esc_html__( 'go to %1$s, choose "All content", click "Download Export File", and save it as %2$s.', 'charity' ),
						'<a href="' . esc_url( admin_url( 'export.php' ) ) . '">' . esc_html__( 'Tools → Export', 'charity' ) . '</a>',
						'<code>demo-content/' . esc_html( $active ) . '/content.xml</code>'
					);
					?>
				</li>
				<li style="margin-bottom:10px;">
					<strong>customizer.dat</strong> —
					<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=charity_export_customizer' ), 'charity_export_demo' ) ); ?>"><?php esc_html_e( 'Download customizer.dat', 'charity' ); ?></a>
				</li>
				<li style="margin-bottom:10px;">
					<strong>widgets.wie</strong> —
					<?php if ( $has_widgets ) : ?>
						<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=charity_export_widgets' ), 'charity_export_demo' ) ); ?>"><?php esc_html_e( 'Download widgets.wie', 'charity' ); ?></a>
					<?php else : ?>
						<em><?php esc_html_e( 'No widgets configured on this site — skip this file.', 'charity' ); ?></em>
					<?php endif; ?>
				</li>
				<li style="margin-bottom:10px;">
					<strong>term-meta.json</strong> —
					<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=charity_export_term_meta' ), 'charity_export_demo' ) ); ?>"><?php esc_html_e( 'Download term-meta.json', 'charity' ); ?></a>
					<span class="description"><?php esc_html_e( ' — location type tags and location/category/package-type card images. WordPress\'s own export never includes this, so it needs its own file.', 'charity' ); ?></span>
				</li>
			</ol>

			<p>
				<?php
				printf(
					/* translators: %s: theme folder path */
					esc_html__( 'Upload all downloaded files via FTP or your host\'s File Manager to %s (replacing what\'s there), then re-package the theme .zip for buyers.', 'charity' ),
					'<code>wp-content/themes/charity/demo-content/' . esc_html( $active ) . '/</code>'
				);
				?>
			</p>

			<h3 style="margin-top:20px;"><?php esc_html_e( 'Rename this demo', 'charity' ); ?></h3>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'charity_export_demo' ); ?>
				<input type="hidden" name="action" value="charity_save_demo_meta" />
				<input type="hidden" name="demo_slug" value="<?php echo esc_attr( $active ); ?>" />
				<p>
					<label>
						<?php esc_html_e( 'Name', 'charity' ); ?><br />
						<input type="text" name="demo_name" value="<?php echo esc_attr( $active_meta['name'] ); ?>" required style="min-width:280px;" />
					</label>
				</p>
				<p>
					<label>
						<?php esc_html_e( 'Category', 'charity' ); ?><br />
						<input type="text" name="demo_category" value="<?php echo esc_attr( $active_meta['category'] ); ?>" style="min-width:280px;" />
					</label>
				</p>
				<p><button type="submit" class="button"><?php esc_html_e( 'Save', 'charity' ); ?></button></p>
			</form>
		</div>
		<?php endif; // if ( $active ) ?>

		<?php endif; // if ( $author_tools ) ?>
	</div>
	<?php
}

/**
 * Creates a new (empty) demo-content/<slug>/ folder + demo.json — the only
 * click needed to start a new demo. Once content.xml (and the rest) land in
 * it, via the Export card or a plain FTP upload, it shows up in OCDI's
 * import screen on its own; charity_demo_import_files() re-scans demo-content/
 * on every request, so nothing here or anywhere else needs code changes.
 */
function charity_create_demo() {
	if ( ! current_user_can( 'manage_options' ) || ! charity_demo_author_tools_enabled() || ! check_admin_referer( 'charity_export_demo' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'charity' ) );
	}

	$name = isset( $_POST['demo_name'] ) ? sanitize_text_field( wp_unslash( $_POST['demo_name'] ) ) : '';
	if ( '' === $name ) {
		wp_die( esc_html__( 'A name is required.', 'charity' ) );
	}
	$category = isset( $_POST['demo_category'] ) && '' !== trim( wp_unslash( $_POST['demo_category'] ) )
		? sanitize_text_field( wp_unslash( $_POST['demo_category'] ) )
		: __( 'Charity', 'charity' );

	// A unique folder name even if two demos would otherwise share a slug.
	$slug      = sanitize_title( $name );
	$base_slug = $slug;
	$i         = 2;
	while ( is_dir( get_template_directory() . '/demo-content/' . $slug ) ) {
		$slug = $base_slug . '-' . $i;
		++$i;
	}

	charity_demo_save_meta( $slug, array(
		'name'     => $name,
		'category' => $category,
	) );

	wp_safe_redirect( add_query_arg(
		array(
			'demo'                => $slug,
			'charity_demo_created' => '1',
		),
		admin_url( 'admin.php?page=charity-demo-content' )
	) );
	exit;
}
add_action( 'admin_post_charity_create_demo', 'charity_create_demo' );

/**
 * Renames an existing demo — the Name/Category shown on OCDI's import
 * screen. Only rewrites its demo.json; no other file is touched.
 */
function charity_save_demo_meta() {
	if ( ! current_user_can( 'manage_options' ) || ! charity_demo_author_tools_enabled() || ! check_admin_referer( 'charity_export_demo' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'charity' ) );
	}

	$slug = isset( $_POST['demo_slug'] ) ? sanitize_title( wp_unslash( $_POST['demo_slug'] ) ) : '';
	if ( ! $slug || ! is_dir( get_template_directory() . '/demo-content/' . $slug ) ) {
		wp_die( esc_html__( 'Unknown demo.', 'charity' ) );
	}

	$name = isset( $_POST['demo_name'] ) ? sanitize_text_field( wp_unslash( $_POST['demo_name'] ) ) : '';
	if ( '' === $name ) {
		wp_die( esc_html__( 'A name is required.', 'charity' ) );
	}
	$category = isset( $_POST['demo_category'] ) ? sanitize_text_field( wp_unslash( $_POST['demo_category'] ) ) : '';

	charity_demo_save_meta( $slug, array(
		'name'     => $name,
		'category' => $category,
	) );

	wp_safe_redirect( add_query_arg(
		array(
			'demo'              => $slug,
			'charity_demo_saved' => '1',
		),
		admin_url( 'admin.php?page=charity-demo-content' )
	) );
	exit;
}
add_action( 'admin_post_charity_save_demo_meta', 'charity_save_demo_meta' );

/**
 * Manual, one-click version of the same Kit fixup charity_demo_after_import()
 * runs automatically — for when the automatic path didn't fire (content
 * imported some other way than through this page) or needs re-running.
 * Unlike the automatic version there's no "which Kit was active before
 * this import" transient to compare against here, so this picks whichever
 * "kit" post has the most populated settings — a real, hand-configured
 * Kit always has far more defined colors/typography/etc. than the bare
 * one Elementor auto-creates on a fresh install.
 */
function charity_fix_elementor_kit() {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'charity_export_demo' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'charity' ) );
	}

	$fixed = 0;

	if ( did_action( 'elementor/loaded' ) && class_exists( '\Elementor\Plugin' ) ) {
		$kits = get_posts( array(
			'post_type'      => 'elementor_library',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_key'       => '_elementor_template_type',
			'meta_value'     => 'kit',
		) );

		$best_id  = 0;
		$best_len = -1;
		foreach ( $kits as $kit_post ) {
			$settings = get_post_meta( $kit_post->ID, '_elementor_page_settings', true );
			$len      = is_array( $settings ) ? strlen( serialize( $settings ) ) : 0; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- length comparison only, never stored/unserialized.
			if ( $len > $best_len ) {
				$best_len = $len;
				$best_id  = $kit_post->ID;
			}
		}

		if ( $best_id ) {
			update_option( 'elementor_active_kit', $best_id );
			$fixed = 1;
		}

		\Elementor\Plugin::$instance->files_manager->clear_cache();
	}

	wp_safe_redirect( add_query_arg( 'charity_kit_fixed', (string) $fixed, admin_url( 'admin.php?page=charity-demo-content' ) ) );
	exit;
}
add_action( 'admin_post_charity_fix_elementor_kit', 'charity_fix_elementor_kit' );

/**
 * Manual, one-click trigger for charity_demo_remap_term_id_controls() — for
 * when it didn't run automatically (content imported some other way than
 * through this page) or needs re-running after adding more filtered
 * widgets. Safe to run repeatedly — see the "already valid, leave it" check
 * inside charity_demo_remap_term_id_controls() itself.
 */
function charity_fix_term_filters() {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'charity_export_demo' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'charity' ) );
	}

	$report = charity_demo_remap_term_id_controls( true );
	set_transient( 'charity_term_filter_fix_report', $report, HOUR_IN_SECONDS );

	// Same button also backfills term meta (location type tags, location/
	// category/package-type card images) — see charity_demo_import_term_meta()
	// for why WordPress's own export never carried this over. Grouped into
	// this one button rather than a separate one so there's a single
	// "fix anything import-related" action, not several similar-looking ones.
	charity_demo_import_term_meta();

	wp_safe_redirect( add_query_arg( 'charity_filters_fixed', '1', admin_url( 'admin.php?page=charity-demo-content' ) ) );
	exit;
}
add_action( 'admin_post_charity_fix_term_filters', 'charity_fix_term_filters' );

/**
 * customizer.dat download — same "template / stylesheet / mods" shape
 * OCDI's own CustomizerImporter::import_customizer_options() expects
 * (inc/CustomizerImporter.php in the OCDI plugin).
 */
function charity_export_customizer_dat() {
	if ( ! current_user_can( 'manage_options' ) || ! charity_demo_author_tools_enabled() || ! check_admin_referer( 'charity_export_demo' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'charity' ) );
	}

	$mods    = get_option( 'theme_mods_' . get_stylesheet() );
	$payload = array(
		'template'   => get_template(),
		'stylesheet' => get_stylesheet(),
		'mods'       => is_array( $mods ) ? $mods : array(),
	);

	nocache_headers();
	header( 'Content-Type: application/octet-stream' );
	header( 'Content-Disposition: attachment; filename=customizer.dat' );
	echo serialize( $payload ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- OCDI's customizer import format requires raw PHP serialization, not our choice.
	exit;
}
add_action( 'admin_post_charity_export_customizer', 'charity_export_customizer_dat' );

/**
 * widgets.wie download — same "sidebar ID => { instance ID => settings }"
 * JSON shape OCDI's WidgetImporter::import_data() expects.
 */
function charity_export_widgets_wie() {
	if ( ! current_user_can( 'manage_options' ) || ! charity_demo_author_tools_enabled() || ! check_admin_referer( 'charity_export_demo' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'charity' ) );
	}

	nocache_headers();
	header( 'Content-Type: application/json' );
	header( 'Content-Disposition: attachment; filename=widgets.wie' );
	echo wp_json_encode( charity_export_get_widgets_data() );
	exit;
}
add_action( 'admin_post_charity_export_widgets', 'charity_export_widgets_wie' );

/**
 * term-meta.json download — see charity_export_get_term_meta_data() for the
 * shape and why this file needs to exist at all (WordPress's own export
 * never includes term meta).
 */
function charity_export_term_meta_json() {
	if ( ! current_user_can( 'manage_options' ) || ! charity_demo_author_tools_enabled() || ! check_admin_referer( 'charity_export_demo' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'charity' ) );
	}

	nocache_headers();
	header( 'Content-Type: application/json' );
	header( 'Content-Disposition: attachment; filename=term-meta.json' );
	echo wp_json_encode( charity_export_get_term_meta_data() );
	exit;
}
add_action( 'admin_post_charity_export_term_meta', 'charity_export_term_meta_json' );
