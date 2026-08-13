<?php
/**
 * Contact Form — submission storage + admin screen.
 *
 * Every submission is stored FIRST (as a `charity_contact` post + meta),
 * THEN mailed — so a mail-delivery failure never loses a visitor's
 * message; it just shows a "Mail: Failed" badge in the admin list instead.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ==================================================================
 * 1. Post type (not public — storage only, custom admin screen below)
 * ================================================================== */

function charity_contact_register_cpt() {
	register_post_type( 'charity_contact', array(
		'label'           => __( 'Contact Submissions', 'charity' ),
		'public'          => false,
		'show_ui'         => false,
		'show_in_menu'    => false,
		'show_in_rest'    => false,
		'capability_type' => 'page',
		'supports'        => array( 'title' ),
	) );
}
add_action( 'init', 'charity_contact_register_cpt' );

function charity_contact_can_manage() {
	return current_user_can( 'edit_theme_options' );
}

/* ==================================================================
 * 2. Admin menu — under the "Charity" dashboard (see admin-dashboard.php)
 * ================================================================== */

function charity_contact_admin_menu() {
	add_submenu_page(
		'charity-dashboard',
		__( 'Contact Submissions', 'charity' ), // page <title>/heading — kept descriptive
		__( 'Contact', 'charity' ), // sidebar label — kept short so it doesn't wrap
		'edit_theme_options',
		'charity-contact-submissions',
		'charity_contact_render_admin_page'
	);
}
add_action( 'admin_menu', 'charity_contact_admin_menu' );

function charity_contact_register_dashboard_tool() {
	if ( ! function_exists( 'charity_dashboard_register_tool' ) ) {
		return;
	}
	$unread = charity_contact_count_unread();
	charity_dashboard_register_tool( 'contact-submissions', array(
		'label' => __( 'Contact Submissions', 'charity' ),
		'desc'  => $unread > 0
			? sprintf( _n( '%d unread message', '%d unread messages', $unread, 'charity' ), $unread )
			: __( 'Messages sent through Contact Form widgets on the site.', 'charity' ),
		'icon'  => 'dashicons-email-alt',
		'url'   => admin_url( 'admin.php?page=charity-contact-submissions' ),
		'cap'   => 'edit_theme_options',
	) );
}
add_action( 'charity_dashboard_register_tools', 'charity_contact_register_dashboard_tool' );

function charity_contact_count_unread() {
	$q = new WP_Query( array(
		'post_type'      => 'charity_contact',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_query'     => array( array( 'key' => '_charity_contact_read', 'value' => '1', 'compare' => '!=' ) ),
		'no_found_rows'  => false,
	) );
	return (int) $q->found_posts;
}

/**
 * Small red badge with the unread count — shown on BOTH the "Contact"
 * submenu row itself (so it's obvious where the number is coming from,
 * matching how WP core badges "Comments" for pending comments) and the
 * top-level "Charity" entry (so admins notice without opening the submenu).
 * Previously this only touched $menu (top-level entries), never
 * $submenu — so the count appeared next to "Charity" with no way to tell
 * it was actually about Contact Submissions.
 */
function charity_contact_menu_bubble() {
	global $menu, $submenu;
	if ( ! charity_contact_can_manage() ) {
		return;
	}
	$unread = charity_contact_count_unread();
	if ( $unread < 1 ) {
		return;
	}
	$bubble = ' <span class="update-plugins count-' . (int) $unread . '"><span class="update-count">' . esc_html( number_format_i18n( $unread ) ) . '</span></span>';

	if ( is_array( $menu ) ) {
		foreach ( $menu as &$item ) {
			if ( isset( $item[2] ) && 'charity-dashboard' === $item[2] ) {
				$item[0] .= $bubble;
				break;
			}
		}
		unset( $item );
	}

	if ( isset( $submenu['charity-dashboard'] ) && is_array( $submenu['charity-dashboard'] ) ) {
		foreach ( $submenu['charity-dashboard'] as &$sub_item ) {
			if ( isset( $sub_item[2] ) && 'charity-contact-submissions' === $sub_item[2] ) {
				$sub_item[0] .= $bubble;
				break;
			}
		}
		unset( $sub_item );
	}
}
add_action( 'admin_menu', 'charity_contact_menu_bubble', 999 );

/* ==================================================================
 * 3. Admin assets
 * ================================================================== */

function charity_contact_admin_assets( $hook ) {
	// See the matching comment in inc/theme-builder.php's
	// charity_tb_admin_assets() — every Charity submenu hook suffix
	// is prefixed "charity_page_", never "charity_page_".
	if ( 'charity_page_charity-contact-submissions' !== $hook ) {
		return;
	}
	$css = get_template_directory() . '/assets/css/contact-admin.css';
	wp_enqueue_style(
		'charity-contact-admin',
		get_template_directory_uri() . '/assets/css/contact-admin.css',
		array(),
		file_exists( $css ) ? filemtime( $css ) : CHARITY_VERSION
	);

	$js = get_template_directory() . '/assets/js/contact-admin.js';
	wp_enqueue_script(
		'charity-contact-admin',
		get_template_directory_uri() . '/assets/js/contact-admin.js',
		array(),
		file_exists( $js ) ? filemtime( $js ) : CHARITY_VERSION,
		true
	);
}
add_action( 'admin_enqueue_scripts', 'charity_contact_admin_assets' );

/* ==================================================================
 * 4. Row actions — mark read / delete (simple GET + nonce, no AJAX
 *    needed for a low-traffic admin screen)
 * ================================================================== */

function charity_contact_handle_row_actions() {
	if ( ! isset( $_GET['page'] ) || 'charity-contact-submissions' !== $_GET['page'] || ! isset( $_GET['charity_action'] ) ) {
		return;
	}
	if ( ! charity_contact_can_manage() ) {
		return;
	}

	$id     = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	$action = sanitize_key( wp_unslash( $_GET['charity_action'] ) );

	if ( ! $id || 'charity_contact' !== get_post_type( $id ) ) {
		return;
	}
	check_admin_referer( 'charity_contact_row_' . $action . '_' . $id );

	if ( 'delete' === $action ) {
		wp_delete_post( $id, true );
		wp_safe_redirect( remove_query_arg( array( 'charity_action', 'id', '_wpnonce' ) ) );
		exit;
	}

	if ( 'toggle_read' === $action ) {
		$current = get_post_meta( $id, '_charity_contact_read', true );
		update_post_meta( $id, '_charity_contact_read', '1' === $current ? '0' : '1' );
		wp_safe_redirect( remove_query_arg( array( 'charity_action', 'id', '_wpnonce' ) ) );
		exit;
	}
}
add_action( 'admin_init', 'charity_contact_handle_row_actions' );

/**
 * Bulk delete — the list's "Select All" checkbox + per-row checkboxes
 * submit here as a POST (destructive, so POST + nonce, not a GET link).
 */
function charity_contact_handle_bulk_delete() {
	if ( ! isset( $_POST['charity_bulk_delete'] ) ) {
		return;
	}
	if ( ! charity_contact_can_manage() ) {
		return;
	}
	check_admin_referer( 'charity_contact_bulk_delete' );

	$ids  = isset( $_POST['charity_bulk_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['charity_bulk_ids'] ) ) : array();
	$done = 0;

	foreach ( $ids as $id ) {
		if ( $id && 'charity_contact' === get_post_type( $id ) ) {
			wp_delete_post( $id, true );
			$done++;
		}
	}

	wp_safe_redirect( add_query_arg( 'charity_bulk_deleted', $done, admin_url( 'admin.php?page=charity-contact-submissions' ) ) );
	exit;
}
add_action( 'admin_init', 'charity_contact_handle_bulk_delete' );

/* ==================================================================
 * 4b. Export all submissions to CSV
 * ================================================================== */

function charity_contact_handle_export() {
	if ( ! isset( $_GET['page'] ) || 'charity-contact-submissions' !== $_GET['page']
		|| ! isset( $_GET['charity_action'] ) || 'export_csv' !== $_GET['charity_action'] ) {
		return;
	}
	if ( ! charity_contact_can_manage() ) {
		return;
	}
	check_admin_referer( 'charity_contact_export_csv' );

	$posts = get_posts( array(
		'post_type'      => 'charity_contact',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'date',
		'order'          => 'DESC',
	) );

	// Different Contact Form widgets (or a form edited over time) can have
	// different fields, so the column list is the UNION of every label
	// seen across all submissions, in first-seen order — no data is
	// dropped just because one submission's form looked different.
	$label_columns = array();
	$rows          = array();

	foreach ( $posts as $p ) {
		$data = json_decode( (string) get_post_meta( $p->ID, '_charity_contact_data', true ), true );
		$data = is_array( $data ) ? $data : array();

		$row_map = array();
		foreach ( $data as $field ) {
			$label = $field['label'] ?? '';
			if ( '' === $label ) {
				continue;
			}
			if ( ! in_array( $label, $label_columns, true ) ) {
				$label_columns[] = $label;
			}
			$row_map[ $label ] = $field['value'] ?? '';
		}

		$page_info = json_decode( (string) get_post_meta( $p->ID, '_charity_contact_page', true ), true );

		$rows[] = array(
			'id'        => $p->ID,
			'date'      => get_the_date( 'Y-m-d H:i:s', $p ),
			'page'      => is_array( $page_info ) ? ( $page_info['title'] ?? '' ) : '',
			'email'     => get_post_meta( $p->ID, '_charity_contact_email', true ),
			'ip'        => get_post_meta( $p->ID, '_charity_contact_ip', true ),
			'mail_sent' => '1' === get_post_meta( $p->ID, '_charity_contact_mail_sent', true ) ? __( 'Yes', 'charity' ) : __( 'No', 'charity' ),
			'fields'    => $row_map,
		);
	}

	nocache_headers();
	header( 'Content-Type: text/csv; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="contact-submissions-' . gmdate( 'Y-m-d' ) . '.csv"' );

	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM so Excel doesn't mangle non-ASCII characters.

	$header = array_merge(
		array( __( 'ID', 'charity' ), __( 'Date', 'charity' ), __( 'Page', 'charity' ), __( 'Reply Email', 'charity' ), __( 'IP', 'charity' ), __( 'Mail Sent', 'charity' ) ),
		$label_columns
	);
	fputcsv( $out, $header );

	// Every field here is 100% visitor-typed — route through
	// charity_csv_safe_row() (below) so a value starting with =/+/-/@ can't
	// execute as a formula when staff open the file.
	foreach ( $rows as $row ) {
		$line = array( $row['id'], $row['date'], $row['page'], $row['email'], $row['ip'], $row['mail_sent'] );
		foreach ( $label_columns as $label ) {
			$line[] = $row['fields'][ $label ] ?? '';
		}
		fputcsv( $out, charity_csv_safe_row( $line ) );
	}

	fclose( $out );
	exit;
}
add_action( 'admin_init', 'charity_contact_handle_export' );

/**
 * Neutralize CSV/formula injection: Excel/Google Sheets treat a cell
 * starting with =, +, -, @, tab, or CR as a formula to execute. Any value
 * that ultimately traces back to something a site visitor typed (every
 * contact-form field here) needs this before being written to an export.
 */
function charity_csv_safe_cell( $value ) {
	$value = (string) $value;
	if ( '' !== $value && false !== strpos( "=+-@\t\r", $value[0] ) ) {
		return "'" . $value;
	}
	return $value;
}

function charity_csv_safe_row( $row ) {
	return array_map( 'charity_csv_safe_cell', $row );
}

/* ==================================================================
 * 5. Render — list + detail
 * ================================================================== */

function charity_contact_render_admin_page() {
	if ( ! charity_contact_can_manage() ) {
		return;
	}

	$view_id = isset( $_GET['view'] ) ? absint( $_GET['view'] ) : 0;
	if ( $view_id && 'charity_contact' === get_post_type( $view_id ) ) {
		if ( '1' !== get_post_meta( $view_id, '_charity_contact_read', true ) ) {
			update_post_meta( $view_id, '_charity_contact_read', '1' );
		}
		charity_contact_render_detail( $view_id );
		return;
	}

	charity_contact_render_list();
}

function charity_contact_render_list() {
	$paged    = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 );
	$per_page = 20;

	$query = new WP_Query( array(
		'post_type'      => 'charity_contact',
		'post_status'    => 'publish',
		'posts_per_page' => $per_page,
		'paged'          => $paged,
		'orderby'        => 'date',
		'order'          => 'DESC',
	) );
	?>
	<div class="wrap charity-contact">

		<div class="charity-contact-hero">
			<div>
				<h1><?php esc_html_e( 'Contact Submissions', 'charity' ); ?></h1>
				<p><?php esc_html_e( 'Messages sent through any Contact Form widget on the site.', 'charity' ); ?></p>
			</div>
			<span class="charity-contact-hero__badge dashicons dashicons-email-alt"></span>
		</div>

		<?php
		$bulk_deleted = isset( $_GET['charity_bulk_deleted'] ) ? absint( $_GET['charity_bulk_deleted'] ) : null;
		if ( null !== $bulk_deleted ) :
			?>
			<div class="notice notice-success is-dismissible">
				<p>
					<?php
					// translators: %d is the number of submissions deleted.
					echo esc_html( sprintf( _n( '%d submission deleted.', '%d submissions deleted.', $bulk_deleted, 'charity' ), $bulk_deleted ) );
					?>
				</p>
			</div>
		<?php endif; ?>

		<?php if ( ! $query->have_posts() ) : ?>
			<div class="charity-contact-empty">
				<span class="dashicons dashicons-email-alt"></span>
				<p><?php esc_html_e( 'No submissions yet.', 'charity' ); ?></p>
			</div>
		<?php else : ?>
			<form method="post" id="charity-contact-bulk-form">
				<?php wp_nonce_field( 'charity_contact_bulk_delete' ); ?>

				<div class="charity-contact-toolbar">
					<a href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'charity_action' => 'export_csv' ), admin_url( 'admin.php?page=charity-contact-submissions' ) ), 'charity_contact_export_csv' ) ); ?>" class="button button-primary">
						<span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Export All to CSV', 'charity' ); ?>
					</a>
					<button type="submit" name="charity_bulk_delete" value="1" class="button charity-contact-bulk-delete-btn">
						<span class="dashicons dashicons-trash"></span> <?php esc_html_e( 'Delete Selected', 'charity' ); ?>
					</button>
				</div>

				<table class="widefat striped charity-contact-table">
					<thead>
						<tr>
							<th class="charity-contact-col-check"><input type="checkbox" id="charity-contact-select-all"></th>
							<th class="charity-contact-col-status"></th>
							<th><?php esc_html_e( 'From', 'charity' ); ?></th>
							<th><?php esc_html_e( 'Message', 'charity' ); ?></th>
							<th><?php esc_html_e( 'Page', 'charity' ); ?></th>
							<th><?php esc_html_e( 'Mail', 'charity' ); ?></th>
							<th><?php esc_html_e( 'Date', 'charity' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
					<?php while ( $query->have_posts() ) : $query->the_post();
						$id        = get_the_ID();
						$is_read   = '1' === get_post_meta( $id, '_charity_contact_read', true );
						$mail_sent = '1' === get_post_meta( $id, '_charity_contact_mail_sent', true );
						$email     = get_post_meta( $id, '_charity_contact_email', true );
						$page_info = json_decode( (string) get_post_meta( $id, '_charity_contact_page', true ), true );
						$data      = json_decode( (string) get_post_meta( $id, '_charity_contact_data', true ), true );
						$preview   = '';
						if ( is_array( $data ) ) {
							foreach ( $data as $row ) {
								if ( ! empty( $row['value'] ) && mb_strlen( (string) $row['value'] ) > 12 ) {
									$preview = $row['value'];
									break;
								}
							}
							if ( '' === $preview && ! empty( $data[0]['value'] ) ) {
								$preview = $data[0]['value'];
							}
						}
						$view_url = admin_url( 'admin.php?page=charity-contact-submissions&view=' . $id );
						?>
						<tr class="<?php echo $is_read ? '' : 'charity-contact-row--unread'; ?>">
							<td class="charity-contact-col-check"><input type="checkbox" class="charity-contact-row-check" name="charity_bulk_ids[]" value="<?php echo esc_attr( $id ); ?>"></td>
							<td class="charity-contact-col-status">
								<?php if ( ! $is_read ) : ?><span class="charity-contact-dot" title="<?php esc_attr_e( 'Unread', 'charity' ); ?>"></span><?php endif; ?>
							</td>
							<td>
								<a href="<?php echo esc_url( $view_url ); ?>"><strong><?php echo esc_html( get_the_title() ? get_the_title() : __( '(no name)', 'charity' ) ); ?></strong></a>
								<?php if ( $email ) : ?><br><span class="charity-contact-muted"><?php echo esc_html( $email ); ?></span><?php endif; ?>
							</td>
							<td><a href="<?php echo esc_url( $view_url ); ?>"><?php echo esc_html( wp_trim_words( $preview, 14 ) ); ?></a></td>
							<td class="charity-contact-muted"><?php echo $page_info && ! empty( $page_info['title'] ) ? esc_html( $page_info['title'] ) : '—'; ?></td>
							<td>
								<?php if ( $mail_sent ) : ?>
									<span class="charity-contact-badge charity-contact-badge--ok"><?php esc_html_e( 'Sent', 'charity' ); ?></span>
								<?php else : ?>
									<span class="charity-contact-badge charity-contact-badge--fail"><?php esc_html_e( 'Failed', 'charity' ); ?></span>
								<?php endif; ?>
							</td>
							<td class="charity-contact-muted"><?php echo esc_html( get_the_date( 'd M, Y g:i a' ) ); ?></td>
							<td class="charity-contact-col-actions">
								<a href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'charity_action' => 'toggle_read', 'id' => $id ) ), 'charity_contact_row_toggle_read_' . $id ) ); ?>" title="<?php echo $is_read ? esc_attr__( 'Mark unread', 'charity' ) : esc_attr__( 'Mark read', 'charity' ); ?>">
									<span class="dashicons <?php echo $is_read ? 'dashicons-email' : 'dashicons-yes'; ?>"></span>
								</a>
								<a href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'charity_action' => 'delete', 'id' => $id ) ), 'charity_contact_row_delete_' . $id ) ); ?>"
									onclick="return confirm('<?php echo esc_js( __( 'Delete this submission permanently?', 'charity' ) ); ?>');" title="<?php esc_attr_e( 'Delete', 'charity' ); ?>">
									<span class="dashicons dashicons-trash"></span>
								</a>
							</td>
						</tr>
					<?php endwhile; wp_reset_postdata(); ?>
				</tbody>
			</table>
			</form>

			<?php
			$total_pages = (int) $query->max_num_pages;
			if ( $total_pages > 1 ) :
				?>
				<div class="charity-contact-pagination">
					<?php
					echo wp_kses_post( paginate_links( array(
						'base'      => add_query_arg( 'paged', '%#%' ),
						'format'    => '',
						'current'   => $paged,
						'total'     => $total_pages,
						'prev_text' => '&laquo;',
						'next_text' => '&raquo;',
					) ) );
					?>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php
}

function charity_contact_render_detail( $id ) {
	$data      = json_decode( (string) get_post_meta( $id, '_charity_contact_data', true ), true );
	$page_info = json_decode( (string) get_post_meta( $id, '_charity_contact_page', true ), true );
	$email     = get_post_meta( $id, '_charity_contact_email', true );
	$ip        = get_post_meta( $id, '_charity_contact_ip', true );
	$mail_sent = '1' === get_post_meta( $id, '_charity_contact_mail_sent', true );
	$back_url  = admin_url( 'admin.php?page=charity-contact-submissions' );
	?>
	<div class="wrap charity-contact">
		<a href="<?php echo esc_url( $back_url ); ?>" class="charity-contact-back">&larr; <?php esc_html_e( 'All Submissions', 'charity' ); ?></a>

		<div class="charity-contact-detail">
			<div class="charity-contact-detail__head">
				<h1><?php echo esc_html( get_the_title( $id ) ? get_the_title( $id ) : __( '(no name)', 'charity' ) ); ?></h1>
				<span class="charity-contact-badge <?php echo $mail_sent ? 'charity-contact-badge--ok' : 'charity-contact-badge--fail'; ?>">
					<?php echo $mail_sent ? esc_html__( 'Email sent', 'charity' ) : esc_html__( 'Email failed', 'charity' ); ?>
				</span>
			</div>

			<p class="charity-contact-detail__meta">
				<?php echo esc_html( get_the_date( 'd M, Y g:i a', $id ) ); ?>
				<?php if ( $page_info && ! empty( $page_info['url'] ) ) : ?>
					&middot; <a href="<?php echo esc_url( $page_info['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $page_info['title'] ?: $page_info['url'] ); ?></a>
				<?php endif; ?>
				<?php if ( $ip ) : ?>&middot; <?php echo esc_html( $ip ); ?><?php endif; ?>
			</p>

			<table class="widefat charity-contact-fields-table">
				<tbody>
					<?php if ( is_array( $data ) ) : foreach ( $data as $row ) : ?>
						<tr>
							<th><?php echo esc_html( $row['label'] ?? '' ); ?></th>
							<td><?php echo nl2br( esc_html( $row['value'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- esc_html() applied, nl2br only adds <br>. ?></td>
						</tr>
					<?php endforeach; endif; ?>
				</tbody>
			</table>

			<?php if ( $email && is_email( $email ) ) : ?>
				<a class="button button-primary" href="mailto:<?php echo esc_attr( $email ); ?>">
					<?php esc_html_e( 'Reply by Email', 'charity' ); ?>
				</a>
			<?php endif; ?>
			<a class="button" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'charity_action' => 'delete', 'id' => $id ), $back_url ), 'charity_contact_row_delete_' . $id ) ); ?>"
				onclick="return confirm('<?php echo esc_js( __( 'Delete this submission permanently?', 'charity' ) ); ?>');">
				<?php esc_html_e( 'Delete', 'charity' ); ?>
			</a>
		</div>
	</div>
	<?php
}
