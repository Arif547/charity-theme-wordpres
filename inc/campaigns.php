<?php
/**
 * Campaigns — a "Campaign" post type so an admin can add a fundraising
 * campaign the same way they'd add a Post: title, featured image,
 * description, then a "Campaign Details" box for the goal amount, amount
 * raised so far, donor count, deadline and donate link. Publishing it adds
 * it to the /campaigns/ archive and gives it its own page automatically;
 * it can also be dropped into any page via the Campaign Card / Campaign
 * Grid Elementor widgets.
 *
 * "Raised"/"Donor count" can be edited by hand here, but for a campaign
 * linked to a real WooCommerce donation (see inc/donations.php) they're
 * also auto-credited on order completion — the manual fields exist for
 * campaigns funded outside this site's own checkout (offline gifts,
 * another platform) rather than being the only way to update them.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ==================================================================
 * 1. Post type + taxonomy
 * ================================================================== */

function charity_campaign_register_cpt() {
	register_post_type( 'charity_campaign', array(
		'labels'       => array(
			'name'               => __( 'Campaigns', 'charity' ),
			'singular_name'      => __( 'Campaign', 'charity' ),
			'add_new_item'       => __( 'Add New Campaign', 'charity' ),
			'edit_item'          => __( 'Edit Campaign', 'charity' ),
			'new_item'           => __( 'New Campaign', 'charity' ),
			'view_item'          => __( 'View Campaign', 'charity' ),
			'search_items'       => __( 'Search Campaigns', 'charity' ),
			'not_found'          => __( 'No campaigns found', 'charity' ),
			'not_found_in_trash' => __( 'No campaigns found in Trash', 'charity' ),
			'all_items'          => __( 'All Campaigns', 'charity' ),
			'archives'           => __( 'Campaign Archives', 'charity' ),
		),
		'public'        => true,
		'has_archive'   => true,
		'show_in_rest'  => true,
		// The admin sidebar entry is a custom top-level menu instead (see
		// inc/campaigns-admin.php) — a card-grid overview with fundraising
		// stats per campaign, not the default post list table. This CPT's
		// own edit.php list is still fully reachable directly by URL (WP
		// doesn't require show_in_menu to serve it), it just isn't linked
		// from the sidebar.
		'show_in_menu'  => false,
		'rewrite'       => array( 'slug' => 'campaigns' ),
		// No 'custom-fields' — the raw generic Custom Fields meta box it adds
		// would be redundant (and confusing) next to the proper Campaign
		// Details panel above, which already covers every meta key via
		// registered fields + its own save handler.
		'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
	) );

	register_taxonomy( 'charity_campaign_cat', 'charity_campaign', array(
		'labels'       => array(
			'name'          => __( 'Campaign Categories', 'charity' ),
			'singular_name' => __( 'Campaign Category', 'charity' ),
		),
		'public'       => true,
		'hierarchical' => true,
		'show_in_rest' => true,
		// Manually added as a submenu in inc/campaigns-admin.php instead —
		// same reason as the CPT's own show_in_menu=false above.
		'show_in_menu' => false,
		'rewrite'      => array( 'slug' => 'campaign-category' ),
	) );

	// Flat (not hierarchical, like tags) — a campaign has one place, not a
	// parent/child region tree, so a simple assignable term list (Dhaka,
	// Chittagong, ...) is a better fit than Categories' hierarchy.
	register_taxonomy( 'charity_campaign_location', 'charity_campaign', array(
		'labels'       => array(
			'name'          => __( 'Campaign Locations', 'charity' ),
			'singular_name' => __( 'Campaign Location', 'charity' ),
		),
		'public'       => true,
		'hierarchical' => false,
		'show_in_rest' => true,
		'show_in_menu' => false,
		'rewrite'      => array( 'slug' => 'campaign-location' ),
	) );
}
add_action( 'init', 'charity_campaign_register_cpt' );

/* ==================================================================
 * 2. Meta fields
 * ================================================================== */

function charity_campaign_meta_fields() {
	return array(
		'_charity_campaign_goal'           => 'floatval',
		'_charity_campaign_raised'         => 'floatval',
		'_charity_campaign_donor_count'    => 'absint',
		'_charity_campaign_start_date'     => 'sanitize_text_field',
		'_charity_campaign_deadline'       => 'sanitize_text_field',
		'_charity_campaign_status_override' => 'charity_campaign_sanitize_status',
		'_charity_campaign_donate_url'     => 'esc_url_raw',
		'_charity_campaign_urgent'         => 'absint',
		'_charity_campaign_urgent_message' => 'sanitize_textarea_field',
		'_charity_campaign_featured'       => 'absint',
		'_charity_campaign_gallery'        => 'charity_campaign_sanitize_id_list',
		'_charity_campaign_video_url'      => 'esc_url_raw',
		'_charity_campaign_min_donation'   => 'floatval',
		'_charity_campaign_suggested_amounts' => 'charity_campaign_sanitize_amount_list',
	);
}

/**
 * Sanitizes the Suggested Donation Amounts meta value — a comma-separated
 * list of preset tile amounts (e.g. "10,25,50,100") — down to only
 * positive numbers, matching the Gallery field's "drop anything invalid,
 * don't fatal on it" approach.
 */
function charity_campaign_sanitize_amount_list( $value ) {
	$amounts = array_filter( array_map( 'floatval', explode( ',', (string) $value ) ), function ( $amount ) {
		return $amount > 0;
	} );
	return implode( ',', $amounts );
}

/**
 * Sanitizes the Status override — empty string (Auto) or one of the four
 * manual states. Anything else (a stray/old value) falls back to Auto
 * rather than silently freezing a campaign in an invalid state.
 */
function charity_campaign_sanitize_status( $value ) {
	$allowed = array( 'upcoming', 'active', 'ended', 'paused' );
	return in_array( $value, $allowed, true ) ? $value : '';
}

/**
 * Sanitizes the Gallery meta value — a comma-separated list of attachment
 * IDs — down to only positive integers that are still real attachments.
 * A since-deleted image just drops out rather than leaving a broken ID
 * that would silently fail to render.
 */
function charity_campaign_sanitize_id_list( $value ) {
	$ids = array_filter( array_map( 'absint', explode( ',', (string) $value ) ) );
	$ids = array_filter( $ids, function ( $id ) {
		return 'attachment' === get_post_type( $id );
	} );
	return implode( ',', array_unique( $ids ) );
}

function charity_campaign_register_meta() {
	foreach ( charity_campaign_meta_fields() as $key => $sanitize ) {
		register_post_meta( 'charity_campaign', $key, array(
			'type'              => in_array( $sanitize, array( 'floatval' ), true ) ? 'number' : 'string',
			'single'            => true,
			'show_in_rest'      => true,
			// WordPress calls this with 4 args ($value, $meta_key, $object_type,
			// $object_subtype) — wrapped so a strict-arity internal PHP function
			// like floatval() (exactly 1 param) doesn't fatal with
			// "ArgumentCountError: floatval() expects exactly 1 argument, 4 given"
			// on PHP 8+. WordPress's own userland functions (absint(),
			// sanitize_text_field(), esc_url_raw()) happily discard extra args
			// and would've been fine unwrapped, but every field is wrapped the
			// same way here so this can't silently break again if the list above
			// ever adds another raw PHP builtin.
			'sanitize_callback' => function ( $value ) use ( $sanitize ) {
				return call_user_func( $sanitize, $value );
			},
			'auth_callback'     => function () {
				return current_user_can( 'edit_posts' );
			},
		) );
	}
}
add_action( 'init', 'charity_campaign_register_meta' );

/* ==================================================================
 * 3. Admin meta box
 * ================================================================== */

function charity_campaign_add_meta_box() {
	add_meta_box(
		'charity_campaign_details',
		__( 'Campaign Details', 'charity' ),
		'charity_campaign_render_meta_box',
		'charity_campaign',
		'side',
		'high'
	);
}
add_action( 'add_meta_boxes', 'charity_campaign_add_meta_box' );

/**
 * Styled to match the brand green / card language used across the custom
 * Campaigns/Donations/Donors/Volunteers admin pages (see
 * assets/css/campaign-meta-box.css) instead of bare default meta-box markup.
 */
function charity_campaign_render_meta_box( $post ) {
	wp_nonce_field( 'charity_campaign_save', 'charity_campaign_nonce' );

	$goal           = get_post_meta( $post->ID, '_charity_campaign_goal', true );
	$raised         = get_post_meta( $post->ID, '_charity_campaign_raised', true );
	$donors         = get_post_meta( $post->ID, '_charity_campaign_donor_count', true );
	$start_date     = get_post_meta( $post->ID, '_charity_campaign_start_date', true );
	$deadline       = get_post_meta( $post->ID, '_charity_campaign_deadline', true );
	$status_override = get_post_meta( $post->ID, '_charity_campaign_status_override', true );
	$donate         = get_post_meta( $post->ID, '_charity_campaign_donate_url', true );
	$urgent         = get_post_meta( $post->ID, '_charity_campaign_urgent', true );
	$urgent_message = get_post_meta( $post->ID, '_charity_campaign_urgent_message', true );
	$featured       = get_post_meta( $post->ID, '_charity_campaign_featured', true );
	$gallery_raw    = get_post_meta( $post->ID, '_charity_campaign_gallery', true );
	$gallery_ids    = charity_campaign_get_gallery_ids( $post->ID );
	$video_url      = get_post_meta( $post->ID, '_charity_campaign_video_url', true );
	$min_donation   = get_post_meta( $post->ID, '_charity_campaign_min_donation', true );
	$suggested_amounts_raw = get_post_meta( $post->ID, '_charity_campaign_suggested_amounts', true );

	$currency_symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '$';
	?>
	<div class="charity-campaign-meta">
		<div class="charity-campaign-meta__section">
			<p class="charity-campaign-meta__section-label"><?php esc_html_e( 'Fundraising', 'charity' ); ?></p>

			<div class="charity-campaign-meta__field">
				<label for="charity_campaign_goal"><?php esc_html_e( 'Goal Amount', 'charity' ); ?></label>
				<div class="charity-campaign-meta__input-group">
					<span class="charity-campaign-meta__prefix"><?php echo esc_html( $currency_symbol ); ?></span>
					<input type="number" step="0.01" min="0" id="charity_campaign_goal" name="charity_campaign_goal" value="<?php echo esc_attr( $goal ); ?>">
				</div>
			</div>

			<div class="charity-campaign-meta__field-row">
				<div class="charity-campaign-meta__field">
					<label for="charity_campaign_raised"><?php esc_html_e( 'Amount Raised', 'charity' ); ?></label>
					<div class="charity-campaign-meta__input-group">
						<span class="charity-campaign-meta__prefix"><?php echo esc_html( $currency_symbol ); ?></span>
						<input type="number" step="0.01" min="0" id="charity_campaign_raised" name="charity_campaign_raised" value="<?php echo esc_attr( $raised ); ?>">
					</div>
				</div>
				<div class="charity-campaign-meta__field">
					<label for="charity_campaign_donor_count"><?php esc_html_e( 'Donor Count', 'charity' ); ?></label>
					<input type="number" step="1" min="0" id="charity_campaign_donor_count" name="charity_campaign_donor_count" value="<?php echo esc_attr( $donors ); ?>">
				</div>
			</div>
			<p class="charity-campaign-meta__hint"><?php esc_html_e( 'Online donations through this site update these automatically — edit them by hand to also reflect offline gifts.', 'charity' ); ?></p>

			<div class="charity-campaign-meta__field-row">
				<div class="charity-campaign-meta__field">
					<label for="charity_campaign_start_date"><?php esc_html_e( 'Start Date', 'charity' ); ?></label>
					<input type="date" id="charity_campaign_start_date" name="charity_campaign_start_date" value="<?php echo esc_attr( $start_date ); ?>">
				</div>
				<div class="charity-campaign-meta__field">
					<label for="charity_campaign_deadline"><?php esc_html_e( 'Deadline', 'charity' ); ?></label>
					<input type="date" id="charity_campaign_deadline" name="charity_campaign_deadline" value="<?php echo esc_attr( $deadline ); ?>">
				</div>
			</div>
			<p class="charity-campaign-meta__hint"><?php esc_html_e( 'Both optional — leave empty for a campaign that runs indefinitely. Drives the automatic Status below (Upcoming before the start date, Ended after the deadline).', 'charity' ); ?></p>

			<div class="charity-campaign-meta__field">
				<label for="charity_campaign_donate_url"><?php esc_html_e( 'Donate Link', 'charity' ); ?></label>
				<input type="url" id="charity_campaign_donate_url" name="charity_campaign_donate_url" value="<?php echo esc_attr( $donate ); ?>" placeholder="https://…">
				<p class="charity-campaign-meta__hint"><?php esc_html_e( 'Leave empty to use the site-wide Donate URL from Customizer → Fundraising.', 'charity' ); ?></p>
			</div>

			<div class="charity-campaign-meta__field">
				<label for="charity_campaign_min_donation"><?php esc_html_e( 'Minimum Donation (optional)', 'charity' ); ?></label>
				<div class="charity-campaign-meta__input-group">
					<span class="charity-campaign-meta__prefix"><?php echo esc_html( $currency_symbol ); ?></span>
					<input type="number" step="0.01" min="0" id="charity_campaign_min_donation" name="charity_campaign_min_donation" value="<?php echo esc_attr( $min_donation ? $min_donation : '' ); ?>" placeholder="<?php esc_attr_e( 'Site default', 'charity' ); ?>">
				</div>
				<p class="charity-campaign-meta__hint"><?php esc_html_e( 'Overrides Customize → Fundraising → Donation Settings for this campaign only. Leave empty to use the site-wide minimum.', 'charity' ); ?></p>
			</div>

			<div class="charity-campaign-meta__field">
				<label for="charity_campaign_suggested_amounts"><?php esc_html_e( 'Suggested Donation Amounts (optional)', 'charity' ); ?></label>
				<input type="text" id="charity_campaign_suggested_amounts" name="charity_campaign_suggested_amounts" value="<?php echo esc_attr( $suggested_amounts_raw ); ?>" placeholder="<?php esc_attr_e( 'e.g. 10, 25, 50, 100', 'charity' ); ?>">
				<p class="charity-campaign-meta__hint"><?php esc_html_e( 'The preset tiles shown when someone donates to this campaign. Leave empty to use the default amounts.', 'charity' ); ?></p>
			</div>
		</div>

		<div class="charity-campaign-meta__section">
			<p class="charity-campaign-meta__section-label"><?php esc_html_e( 'Media', 'charity' ); ?></p>

			<div class="charity-campaign-meta__field">
				<label><?php esc_html_e( 'Gallery', 'charity' ); ?></label>
				<div class="charity-campaign-meta__gallery" data-charity-gallery>
					<div class="charity-campaign-meta__gallery-grid" data-charity-gallery-grid>
						<?php foreach ( $gallery_ids as $attachment_id ) : ?>
							<div class="charity-campaign-meta__gallery-item" data-id="<?php echo esc_attr( $attachment_id ); ?>">
								<?php echo wp_get_attachment_image( $attachment_id, 'thumbnail' ); ?>
								<button type="button" class="charity-campaign-meta__gallery-remove" data-charity-gallery-remove aria-label="<?php esc_attr_e( 'Remove image', 'charity' ); ?>">&times;</button>
							</div>
						<?php endforeach; ?>
					</div>
					<button type="button" class="charity-campaign-meta__gallery-add" data-charity-gallery-add><?php esc_html_e( '+ Add Images', 'charity' ); ?></button>
					<input type="hidden" id="charity_campaign_gallery" name="charity_campaign_gallery" value="<?php echo esc_attr( $gallery_raw ); ?>" data-charity-gallery-input>
				</div>
			</div>

			<div class="charity-campaign-meta__field">
				<label for="charity_campaign_video_url"><?php esc_html_e( 'Video URL', 'charity' ); ?></label>
				<input type="url" id="charity_campaign_video_url" name="charity_campaign_video_url" value="<?php echo esc_attr( $video_url ); ?>" placeholder="https://youtube.com/watch?v=…">
				<p class="charity-campaign-meta__hint"><?php esc_html_e( 'YouTube or Vimeo link — embedded automatically on the campaign page.', 'charity' ); ?></p>
			</div>
		</div>

		<div class="charity-campaign-meta__section">
			<p class="charity-campaign-meta__section-label"><?php esc_html_e( 'Settings', 'charity' ); ?></p>

			<label class="charity-campaign-meta__toggle" for="charity_campaign_featured">
				<span class="charity-campaign-meta__toggle-switch charity-campaign-meta__toggle-switch--brand">
					<input type="checkbox" id="charity_campaign_featured" name="charity_campaign_featured" value="1" <?php checked( $featured, 1 ); ?>>
					<span class="charity-campaign-meta__toggle-track"></span>
				</span>
				<span class="charity-campaign-meta__toggle-label">⭐ <?php esc_html_e( 'Featured Campaign', 'charity' ); ?></span>
			</label>
			<p class="charity-campaign-meta__hint"><?php esc_html_e( 'Makes this campaign available to the "Featured Only" filter in the Campaign Grid widget.', 'charity' ); ?></p>

			<div class="charity-campaign-meta__field">
				<label for="charity_campaign_status_override"><?php esc_html_e( 'Status', 'charity' ); ?></label>
				<select id="charity_campaign_status_override" name="charity_campaign_status_override">
					<option value="" <?php selected( $status_override, '' ); ?>><?php esc_html_e( 'Auto (based on dates)', 'charity' ); ?></option>
					<?php foreach ( charity_campaign_status_labels() as $slug => $label ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $status_override, $slug ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="charity-campaign-meta__hint"><?php esc_html_e( 'Currently: ', 'charity' ); ?><strong><?php echo esc_html( charity_campaign_get_status_label( $post->ID ) ); ?></strong> — <?php esc_html_e( 'override only if the automatic status (from the dates above) isn\'t right — e.g. pausing fundraising early, or reopening a campaign past its deadline. A non-Active status hides the Donate button.', 'charity' ); ?></p>
			</div>
		</div>

		<div class="charity-campaign-meta__section">
			<p class="charity-campaign-meta__section-label"><?php esc_html_e( 'Urgent Appeal', 'charity' ); ?></p>

			<label class="charity-campaign-meta__toggle" for="charity_campaign_urgent">
				<span class="charity-campaign-meta__toggle-switch">
					<input type="checkbox" id="charity_campaign_urgent" name="charity_campaign_urgent" value="1" <?php checked( $urgent, 1 ); ?> data-charity-urgent-toggle>
					<span class="charity-campaign-meta__toggle-track"></span>
				</span>
				<span class="charity-campaign-meta__toggle-label">🚨 <?php esc_html_e( 'Mark as Urgent', 'charity' ); ?></span>
			</label>
			<p class="charity-campaign-meta__hint"><?php esc_html_e( 'Makes this campaign selectable by the Urgent Help widget for homepage highlighting.', 'charity' ); ?></p>

			<div class="charity-campaign-meta__field charity-campaign-meta__urgent-message" data-charity-urgent-message <?php echo $urgent ? '' : 'hidden'; ?>>
				<label for="charity_campaign_urgent_message"><?php esc_html_e( 'Emergency Message', 'charity' ); ?></label>
				<textarea id="charity_campaign_urgent_message" name="charity_campaign_urgent_message" rows="3" placeholder="<?php esc_attr_e( 'e.g. Families need shelter tonight — every donation helps.', 'charity' ); ?>"><?php echo esc_textarea( $urgent_message ); ?></textarea>
				<p class="charity-campaign-meta__hint"><?php esc_html_e( 'Default message shown by the Urgent Help widget — can be overridden per-widget instance.', 'charity' ); ?></p>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Scoped to the Campaign's own edit/new screens only — the custom
 * Campaigns overview page (inc/campaigns-admin.php) enqueues its own
 * campaigns-admin.css separately and doesn't need this.
 */
function charity_campaign_meta_box_assets( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || 'charity_campaign' !== $screen->post_type ) {
		return;
	}

	// The Gallery field's "+ Add Images" button opens the real wp.media
	// picker (see campaign-meta-box.js) — this is what registers/loads it.
	wp_enqueue_media();

	$css = get_template_directory() . '/assets/css/campaign-meta-box.css';
	wp_enqueue_style(
		'charity-campaign-meta-box',
		get_template_directory_uri() . '/assets/css/campaign-meta-box.css',
		array(),
		file_exists( $css ) ? filemtime( $css ) : CHARITY_VERSION
	);

	$js = get_template_directory() . '/assets/js/campaign-meta-box.js';
	wp_enqueue_script(
		'charity-campaign-meta-box',
		get_template_directory_uri() . '/assets/js/campaign-meta-box.js',
		array( 'media-editor' ),
		file_exists( $js ) ? filemtime( $js ) : CHARITY_VERSION,
		true
	);
}
add_action( 'admin_enqueue_scripts', 'charity_campaign_meta_box_assets' );

function charity_campaign_save_meta( $post_id ) {
	if ( ! isset( $_POST['charity_campaign_nonce'] ) || ! wp_verify_nonce( $_POST['charity_campaign_nonce'], 'charity_campaign_save' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$map = array(
		'charity_campaign_goal'           => '_charity_campaign_goal',
		'charity_campaign_raised'         => '_charity_campaign_raised',
		'charity_campaign_donor_count'    => '_charity_campaign_donor_count',
		'charity_campaign_start_date'     => '_charity_campaign_start_date',
		'charity_campaign_deadline'       => '_charity_campaign_deadline',
		'charity_campaign_status_override' => '_charity_campaign_status_override',
		'charity_campaign_donate_url'     => '_charity_campaign_donate_url',
		'charity_campaign_urgent_message' => '_charity_campaign_urgent_message',
		'charity_campaign_gallery'        => '_charity_campaign_gallery',
		'charity_campaign_video_url'      => '_charity_campaign_video_url',
		'charity_campaign_min_donation'   => '_charity_campaign_min_donation',
		'charity_campaign_suggested_amounts' => '_charity_campaign_suggested_amounts',
	);
	$sanitizers = charity_campaign_meta_fields();

	foreach ( $map as $field => $meta_key ) {
		if ( ! isset( $_POST[ $field ] ) ) {
			continue;
		}
		$sanitize = $sanitizers[ $meta_key ];
		update_post_meta( $post_id, $meta_key, call_user_func( $sanitize, wp_unslash( $_POST[ $field ] ) ) );
	}

	// A checkbox sends no field at all when unchecked, so its absence has to
	// be read as "set to 0" here rather than skipped like the fields above —
	// otherwise unchecking "Urgent"/"Featured" and saving would silently
	// leave the old value in place.
	update_post_meta( $post_id, '_charity_campaign_urgent', isset( $_POST['charity_campaign_urgent'] ) ? 1 : 0 );
	update_post_meta( $post_id, '_charity_campaign_featured', isset( $_POST['charity_campaign_featured'] ) ? 1 : 0 );
}
add_action( 'save_post_charity_campaign', 'charity_campaign_save_meta' );

/* ==================================================================
 * 4. Read helpers — every number/URL a widget or template needs,
 * with the fallback logic (donate URL, currency) centralized here so
 * it's identical everywhere a campaign is rendered.
 * ================================================================== */

function charity_campaign_get_goal( $post_id ) {
	return max( 0, (float) get_post_meta( $post_id, '_charity_campaign_goal', true ) );
}

function charity_campaign_get_raised( $post_id ) {
	return max( 0, (float) get_post_meta( $post_id, '_charity_campaign_raised', true ) );
}

function charity_campaign_get_donor_count( $post_id ) {
	return max( 0, (int) get_post_meta( $post_id, '_charity_campaign_donor_count', true ) );
}

function charity_campaign_get_deadline( $post_id ) {
	return get_post_meta( $post_id, '_charity_campaign_deadline', true );
}

function charity_campaign_get_start_date( $post_id ) {
	return get_post_meta( $post_id, '_charity_campaign_start_date', true );
}

function charity_campaign_get_status_override( $post_id ) {
	return get_post_meta( $post_id, '_charity_campaign_status_override', true );
}

/**
 * All four statuses a campaign can be in, most-relevant-first.
 *
 * @return array<string,string> slug => translated label.
 */
function charity_campaign_status_labels() {
	return array(
		'upcoming' => __( 'Upcoming', 'charity' ),
		'active'   => __( 'Active', 'charity' ),
		'ended'    => __( 'Ended', 'charity' ),
		'paused'   => __( 'Paused', 'charity' ),
	);
}

/**
 * A campaign's effective status. Defaults to computing it from the Start
 * Date / Deadline fields — Upcoming before its start date, Ended after its
 * deadline, Active otherwise (including campaigns with no dates set at
 * all, which just run indefinitely) — but a manual Status override in the
 * meta box always wins, for cases dates alone can't express (e.g. pausing
 * a still-in-range campaign, or reopening one past its deadline).
 *
 * @return string One of 'upcoming', 'active', 'ended', 'paused'.
 */
function charity_campaign_get_status( $post_id ) {
	$override = charity_campaign_get_status_override( $post_id );
	if ( '' !== $override ) {
		return $override;
	}

	$now = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- comparing against site-local calendar dates, not UTC instants.

	$start = charity_campaign_get_start_date( $post_id );
	if ( '' !== trim( $start ) && strtotime( $start ) > $now ) {
		return 'upcoming';
	}

	$deadline = charity_campaign_get_deadline( $post_id );
	if ( '' !== trim( $deadline ) && strtotime( $deadline ) < $now ) {
		return 'ended';
	}

	return 'active';
}

function charity_campaign_get_status_label( $post_id ) {
	$labels = charity_campaign_status_labels();
	$status = charity_campaign_get_status( $post_id );
	return isset( $labels[ $status ] ) ? $labels[ $status ] : $labels['active'];
}

/**
 * Whether this campaign should currently accept donations — false for
 * Ended/Paused (fundraising is over or intentionally on hold) and Upcoming
 * (hasn't started yet); only an Active campaign shows a live Donate button.
 */
function charity_campaign_is_donatable( $post_id ) {
	return 'active' === charity_campaign_get_status( $post_id );
}

function charity_campaign_is_urgent( $post_id ) {
	return (bool) get_post_meta( $post_id, '_charity_campaign_urgent', true );
}

function charity_campaign_get_urgent_message( $post_id ) {
	return get_post_meta( $post_id, '_charity_campaign_urgent_message', true );
}

function charity_campaign_is_featured( $post_id ) {
	return (bool) get_post_meta( $post_id, '_charity_campaign_featured', true );
}

/**
 * @return int[] Attachment IDs, in the order they were added.
 */
function charity_campaign_get_gallery_ids( $post_id ) {
	$raw = get_post_meta( $post_id, '_charity_campaign_gallery', true );
	if ( '' === $raw ) {
		return array();
	}
	return array_map( 'absint', array_filter( explode( ',', $raw ) ) );
}

function charity_campaign_get_video_url( $post_id ) {
	return get_post_meta( $post_id, '_charity_campaign_video_url', true );
}

/**
 * This campaign's own minimum donation, or 0 if it uses the site-wide
 * default (Customize → Fundraising → Donation Settings) — see
 * charity_donation_min_amount() in inc/donations.php, which checks this
 * first before falling back to the site default.
 */
function charity_campaign_get_min_donation( $post_id ) {
	return max( 0, (float) get_post_meta( $post_id, '_charity_campaign_min_donation', true ) );
}

/**
 * @return float[] This campaign's own suggested donation tile amounts, or
 *                  an empty array if it uses the caller's own default.
 */
function charity_campaign_get_suggested_amounts( $post_id ) {
	$raw = get_post_meta( $post_id, '_charity_campaign_suggested_amounts', true );
	if ( '' === $raw ) {
		return array();
	}
	return array_filter( array_map( 'floatval', explode( ',', $raw ) ), function ( $amount ) {
		return $amount > 0;
	} );
}

/**
 * The most recently updated campaign currently marked Urgent — what the
 * Urgent Help widget's "Latest Urgent Campaign" auto-mode shows, so
 * marking a new campaign urgent (or unmarking the old one) updates the
 * homepage without editing the widget itself.
 *
 * @return int Campaign post ID, or 0 if none are marked urgent.
 */
function charity_campaign_get_latest_urgent() {
	$posts = get_posts( array(
		'post_type'      => 'charity_campaign',
		'posts_per_page' => 1,
		'orderby'        => 'modified',
		'order'          => 'DESC',
		'meta_key'       => '_charity_campaign_urgent', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small table, editor-facing widget default lookup.
		'meta_value'     => 1, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		'fields'         => 'ids',
	) );
	return ! empty( $posts ) ? (int) $posts[0] : 0;
}

/**
 * Every campaign currently marked Urgent, newest-modified first.
 *
 * @return int[] Campaign post IDs.
 */
function charity_campaign_get_all_urgent() {
	return get_posts( array(
		'post_type'      => 'charity_campaign',
		'posts_per_page' => -1,
		'orderby'        => 'modified',
		'order'          => 'DESC',
		'meta_key'       => '_charity_campaign_urgent', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small table, editor-facing widget query.
		'meta_value'     => 1, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		'fields'         => 'ids',
	) );
}

/**
 * Percent funded, clamped 0-100. A zero/empty goal reads as "no target
 * set" rather than dividing by zero, so it shows a full (100%) bar instead
 * of a fatal error or a misleading 0%.
 */
function charity_campaign_get_percent( $post_id ) {
	$goal   = charity_campaign_get_goal( $post_id );
	$raised = charity_campaign_get_raised( $post_id );
	if ( $goal <= 0 ) {
		return 100;
	}
	return (int) max( 0, min( 100, round( ( $raised / $goal ) * 100 ) ) );
}

/**
 * Where this campaign's donate button should link — the campaign's own
 * link, falling back to the site-wide Fundraising → Donate URL, falling
 * back to the campaign's own permalink.
 */
function charity_campaign_get_donate_url( $post_id ) {
	$own = get_post_meta( $post_id, '_charity_campaign_donate_url', true );
	if ( ! empty( $own ) ) {
		return $own;
	}
	$global = get_theme_mod( 'charity_donate_url', '' );
	if ( ! empty( $global ) ) {
		return $global;
	}
	return get_permalink( $post_id );
}

/**
 * Format a number as money using WooCommerce's own formatter (matches
 * whatever currency/decimal settings the store already uses) when
 * WooCommerce is active, or a plain "$" fallback otherwise.
 */
function charity_campaign_format_money( $amount ) {
	if ( function_exists( 'wc_price' ) ) {
		return wp_strip_all_tags( wc_price( $amount ) );
	}
	return '$' . number_format_i18n( (float) $amount, 0 );
}

/* ==================================================================
 * 4b. Public archive — category filter
 *
 * The plain (non-Theme-Builder) fallback in archive-charity_campaign.php
 * renders a pill per category linking to ?campaign_cat={slug}; this pair
 * of hooks is what actually applies that to the main query. Registering
 * 'campaign_cat' as a query var (rather than reading $_GET directly) is
 * what lets WordPress's own pagination links carry the active filter
 * forward across ?paged=N — reading $_GET would filter page 1 fine but
 * silently drop the filter the moment a visitor clicks "next page".
 * ================================================================== */

function charity_campaign_register_query_vars( $vars ) {
	$vars[] = 'campaign_cat';
	return $vars;
}
add_filter( 'query_vars', 'charity_campaign_register_query_vars' );

function charity_campaign_archive_query( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'charity_campaign' ) ) {
		return;
	}
	$slug = $query->get( 'campaign_cat' );
	if ( ! $slug ) {
		return;
	}
	$query->set( 'tax_query', array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one filtered page load, not a repeated/background query.
		array(
			'taxonomy' => 'charity_campaign_cat',
			'field'    => 'slug',
			'terms'    => array( sanitize_title( $slug ) ),
		),
	) );
}
add_action( 'pre_get_posts', 'charity_campaign_archive_query' );

/* ==================================================================
 * 5. Admin list table — Goal / Raised / % columns
 * ================================================================== */

function charity_campaign_admin_columns( $columns ) {
	$columns['charity_campaign_status']   = __( 'Status', 'charity' );
	$columns['charity_campaign_urgent']   = __( 'Urgent', 'charity' );
	$columns['charity_campaign_featured'] = __( 'Featured', 'charity' );
	$columns['charity_campaign_goal']     = __( 'Goal', 'charity' );
	$columns['charity_campaign_raised']   = __( 'Raised', 'charity' );
	$columns['charity_campaign_percent']  = __( 'Funded', 'charity' );
	return $columns;
}
add_filter( 'manage_charity_campaign_posts_columns', 'charity_campaign_admin_columns' );

function charity_campaign_admin_column_content( $column, $post_id ) {
	switch ( $column ) {
		case 'charity_campaign_status':
			$icons  = array( 'upcoming' => '🔵', 'active' => '🟢', 'ended' => '⚪', 'paused' => '⏸️' );
			$status = charity_campaign_get_status( $post_id );
			echo esc_html( ( $icons[ $status ] ?? '' ) . ' ' . charity_campaign_get_status_label( $post_id ) );
			break;
		case 'charity_campaign_urgent':
			if ( charity_campaign_is_urgent( $post_id ) ) {
				echo '🚨 ' . esc_html__( 'Urgent', 'charity' );
			} else {
				echo '—';
			}
			break;
		case 'charity_campaign_featured':
			if ( charity_campaign_is_featured( $post_id ) ) {
				echo '⭐ ' . esc_html__( 'Featured', 'charity' );
			} else {
				echo '—';
			}
			break;
		case 'charity_campaign_goal':
			echo esc_html( charity_campaign_format_money( charity_campaign_get_goal( $post_id ) ) );
			break;
		case 'charity_campaign_raised':
			echo esc_html( charity_campaign_format_money( charity_campaign_get_raised( $post_id ) ) );
			break;
		case 'charity_campaign_percent':
			echo esc_html( charity_campaign_get_percent( $post_id ) . '%' );
			break;
	}
}
add_action( 'manage_charity_campaign_posts_custom_column', 'charity_campaign_admin_column_content', 10, 2 );

/**
 * Renders an Elementor ICONS control value as inline HTML for the Donate
 * button — font icons (Font Awesome etc.) go through Icons_Manager as
 * normal (they already follow CSS `color` via the icon font's glyph), but
 * an uploaded SVG is inlined as raw <svg>...</svg> markup instead of
 * Icons_Manager's default `<img src="....svg">`: an externally-referenced
 * <img> can never be recolored by CSS, so `fill: currentColor` in
 * campaigns.css would have nothing to act on. Inlining lets the SVG follow
 * whatever color the button already has, the same way a font icon does.
 *
 * The SVG file is one Elementor itself already stored (and, when Elementor
 * Pro's "Upload SVG" is used, already ran through its own upload-time
 * sanitizer) — this strips a further defense-in-depth pass of anything
 * script-like before it's ever echoed, since this still ends up as raw
 * HTML on a public page.
 *
 * @return string Empty string if there's no icon, or it can't be safely resolved.
 */
function charity_render_icon_inline( $icon ) {
	if ( empty( $icon['value'] ) ) {
		return '';
	}

	if ( 'svg' === ( $icon['library'] ?? '' ) && ! empty( $icon['value']['url'] ) ) {
		$upload_dir = wp_get_upload_dir();
		$url        = $icon['value']['url'];
		if ( 0 !== strpos( $url, $upload_dir['baseurl'] ) ) {
			return ''; // Not a local media-library file — don't read arbitrary URLs.
		}
		$path = str_replace( $upload_dir['baseurl'], $upload_dir['basedir'], $url );
		if ( ! file_exists( $path ) || 'svg' !== strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) ) {
			return '';
		}
		$svg = file_get_contents( $path );
		if ( false === $svg || false === stripos( $svg, '<svg' ) ) {
			return '';
		}
		$svg = preg_replace( '/<\?xml.*?\?>/s', '', $svg );
		$svg = preg_replace( '/<!DOCTYPE.*?>/is', '', $svg );
		$svg = preg_replace( '/<!--.*?-->/s', '', $svg );
		$svg = preg_replace( '/<script\b[^>]*>.*?<\/script>/is', '', $svg );
		$svg = preg_replace( '/\son\w+\s*=\s*(["\']).*?\1/i', '', $svg );
		$svg = preg_replace( '/(["\'])\s*javascript:[^"\']*/i', '$1', $svg );
		return trim( $svg );
	}

	if ( ! class_exists( '\Elementor\Icons_Manager' ) ) {
		return '';
	}
	ob_start();
	\Elementor\Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
	return ob_get_clean();
}

/* ==================================================================
 * 6. Shared card renderer — used by BOTH the archive template and the
 * Campaign Card / Campaign Grid Elementor widgets, so the markup only
 * exists once.
 * ================================================================== */

/**
 * @param array $args {
 *     Optional. Only ever passed by the Elementor widgets, for the Donate
 *     button icon — the plain archive template calls this with no icon.
 *
 *     @type string $icon_html     Pre-rendered icon HTML (see charity_render_icon_inline()). Default ''.
 *     @type string $icon_position 'before' or 'after' the "Donate Now" label. Default 'before'.
 * }
 */
function charity_campaign_card_html( $post_id, $args = array() ) {
	$args = wp_parse_args( $args, array(
		'icon_html'     => '',
		'icon_position' => 'before',
	) );

	$goal     = charity_campaign_get_goal( $post_id );
	$raised   = charity_campaign_get_raised( $post_id );
	$percent  = charity_campaign_get_percent( $post_id );
	$donors   = charity_campaign_get_donor_count( $post_id );
	$donate   = charity_campaign_get_donate_url( $post_id );
	$has_img  = has_post_thumbnail( $post_id );

	$cta_label = __( 'Donate Now', 'charity' );
	if ( $args['icon_html'] ) {
		$icon_span = '<span class="charity-campaign-card__cta-icon">' . $args['icon_html'] . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered via charity_render_icon_inline(), already sanitized there.
		$cta_inner = 'after' === $args['icon_position']
			? esc_html( $cta_label ) . $icon_span
			: $icon_span . esc_html( $cta_label );
	} else {
		$cta_inner = esc_html( $cta_label );
	}

	ob_start();
	?>
	<div class="charity-campaign-card">
		<a class="charity-campaign-card__media" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
			<?php if ( $has_img ) : ?>
				<?php echo get_the_post_thumbnail( $post_id, 'medium_large', array( 'class' => 'charity-campaign-card__img' ) ); ?>
			<?php else : ?>
				<span class="charity-campaign-card__img charity-campaign-card__img--placeholder" aria-hidden="true"></span>
			<?php endif; ?>
		</a>
		<div class="charity-campaign-card__body">
			<h3 class="charity-campaign-card__title">
				<a href="<?php echo esc_url( get_permalink( $post_id ) ); ?>"><?php echo esc_html( get_the_title( $post_id ) ); ?></a>
			</h3>
			<p class="charity-campaign-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt( $post_id ), 18 ) ); ?></p>

			<div class="charity-campaign-card__progress">
				<div class="charity-campaign-card__bar">
					<div class="charity-campaign-card__bar-fill" style="width:<?php echo esc_attr( $percent ); ?>%"></div>
				</div>
				<div class="charity-campaign-card__stats">
					<span class="charity-campaign-card__raised"><?php echo esc_html( charity_campaign_format_money( $raised ) ); ?> <?php esc_html_e( 'raised', 'charity' ); ?></span>
					<span class="charity-campaign-card__percent"><?php echo esc_html( $percent ); ?>%</span>
				</div>
				<?php if ( $goal > 0 ) : ?>
					<div class="charity-campaign-card__goal"><?php
						/* translators: %s: formatted goal amount. */
						echo esc_html( sprintf( __( 'of %s goal', 'charity' ), charity_campaign_format_money( $goal ) ) );
					?></div>
				<?php endif; ?>
				<?php if ( $donors > 0 ) : ?>
					<div class="charity-campaign-card__donors"><?php
						/* translators: %d: donor count. */
						echo esc_html( sprintf( _n( '%d donor', '%d donors', $donors, 'charity' ), $donors ) );
					?></div>
				<?php endif; ?>
			</div>

			<?php if ( ! charity_campaign_is_donatable( $post_id ) ) : ?>
				<span class="charity-campaign-card__cta charity-campaign-card__cta--disabled"><?php echo esc_html( charity_campaign_get_status_label( $post_id ) ); ?></span>
			<?php elseif ( function_exists( 'charity_donation_get_product_id' ) && charity_donation_get_product_id() ) :
				$suggested_amounts = charity_campaign_get_suggested_amounts( $post_id );
				$min_amount        = function_exists( 'charity_donation_min_amount' ) ? charity_donation_min_amount( $post_id ) : 0;
				?>
				<button type="button" class="charity-campaign-card__cta" data-charity-donate-trigger
					data-campaign-id="<?php echo esc_attr( $post_id ); ?>"
					data-campaign-title="<?php echo esc_attr( get_the_title( $post_id ) ); ?>"
					<?php if ( $suggested_amounts ) : ?>data-amounts="<?php echo esc_attr( implode( ',', $suggested_amounts ) ); ?>"<?php endif; ?>
					<?php if ( $min_amount > 0 ) : ?>data-min-amount="<?php echo esc_attr( $min_amount ); ?>"<?php endif; ?>
					><?php echo $cta_inner; // phpcs:ignore WordPress.Security.EscapeOutput -- built above from esc_html() + sanitized icon HTML. ?></button>
			<?php else : ?>
				<a class="charity-campaign-card__cta" href="<?php echo esc_url( $donate ); ?>"><?php echo $cta_inner; // phpcs:ignore WordPress.Security.EscapeOutput -- built above from esc_html() + sanitized icon HTML. ?></a>
			<?php endif; ?>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
