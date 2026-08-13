<?php
/**
 * Donation Form Settings — lets an admin trim WooCommerce's own checkout
 * billing fields down to just what a donation actually needs (Name/Email
 * by default, everything else off), relabel them, and reorder them —
 * without touching code. Deliberately reuses WooCommerce's own checkout
 * field system (woocommerce_checkout_fields) rather than reimplementing
 * field rendering/validation/storage inside the Donate popup modal: the
 * modal only ever picks the amount, then hands off to WooCommerce's real
 * checkout, so this is the one correct place to control what's actually
 * asked for.
 *
 * Adding brand-new custom fields (beyond WooCommerce's own billing set) is
 * a separate, larger follow-up — this covers reshaping what already
 * exists, which is most of the "keep the form small" value on its own.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ==================================================================
 * 1. Field definitions
 * ================================================================== */

/**
 * Every WooCommerce billing field a donation checkout could plausibly
 * use, with the theme's own sensible defaults — only Name/Email enabled
 * out of the box, matching the "keep the donation form small" goal;
 * everything else is off until an admin turns it on.
 */
function charity_donation_form_default_fields() {
	return array(
		'billing_first_name' => array( 'label' => __( 'First Name', 'charity' ), 'placeholder' => '', 'enabled' => true, 'required' => true, 'order' => 10 ),
		'billing_last_name'  => array( 'label' => __( 'Last Name', 'charity' ), 'placeholder' => '', 'enabled' => true, 'required' => true, 'order' => 20 ),
		'billing_email'      => array( 'label' => __( 'Email Address', 'charity' ), 'placeholder' => '', 'enabled' => true, 'required' => true, 'order' => 30 ),
		'billing_phone'      => array( 'label' => __( 'Phone', 'charity' ), 'placeholder' => '', 'enabled' => false, 'required' => false, 'order' => 40 ),
		'billing_company'    => array( 'label' => __( 'Organization', 'charity' ), 'placeholder' => '', 'enabled' => false, 'required' => false, 'order' => 50 ),
		'billing_country'    => array( 'label' => __( 'Country', 'charity' ), 'placeholder' => '', 'enabled' => false, 'required' => false, 'order' => 60 ),
		'billing_address_1'  => array( 'label' => __( 'Street Address', 'charity' ), 'placeholder' => '', 'enabled' => false, 'required' => false, 'order' => 70 ),
		'billing_address_2'  => array( 'label' => __( 'Apartment, Suite, etc.', 'charity' ), 'placeholder' => '', 'enabled' => false, 'required' => false, 'order' => 80 ),
		'billing_city'       => array( 'label' => __( 'City', 'charity' ), 'placeholder' => '', 'enabled' => false, 'required' => false, 'order' => 90 ),
		'billing_state'      => array( 'label' => __( 'State / Region', 'charity' ), 'placeholder' => '', 'enabled' => false, 'required' => false, 'order' => 100 ),
		'billing_postcode'   => array( 'label' => __( 'Postal Code', 'charity' ), 'placeholder' => '', 'enabled' => false, 'required' => false, 'order' => 110 ),
	);
}

/**
 * The saved config, merged over the defaults so a field that's never been
 * explicitly saved (a fresh install, or a field added to the defaults
 * above in a future theme update) still exists with a sane fallback
 * rather than silently vanishing from checkout.
 */
function charity_donation_form_get_fields() {
	$defaults = charity_donation_form_default_fields();
	$saved    = get_theme_mod( 'charity_donation_form_fields', '' );
	if ( '' === $saved ) {
		return $defaults;
	}
	$decoded = json_decode( $saved, true );
	if ( ! is_array( $decoded ) ) {
		return $defaults;
	}

	$result = array();
	foreach ( $decoded as $key => $config ) {
		if ( ! isset( $defaults[ $key ] ) || ! is_array( $config ) ) {
			continue;
		}
		$result[ $key ] = wp_parse_args( $config, $defaults[ $key ] );
	}
	foreach ( $defaults as $key => $def ) {
		if ( ! isset( $result[ $key ] ) ) {
			$result[ $key ] = $def;
		}
	}
	uasort( $result, function ( $a, $b ) {
		return $a['order'] <=> $b['order'];
	} );

	return $result;
}

/* ==================================================================
 * 2. Admin menu + save handler
 * ================================================================== */

function charity_donation_form_admin_menu() {
	add_submenu_page(
		'charity-dashboard',
		__( 'Donation Form', 'charity' ),
		__( 'Donation Form', 'charity' ),
		'edit_theme_options',
		'charity-donation-form',
		'charity_donation_form_render_admin_page'
	);
}
add_action( 'admin_menu', 'charity_donation_form_admin_menu' );

function charity_donation_form_handle_save() {
	if ( ! isset( $_POST['charity_donation_form_nonce'] ) || ! wp_verify_nonce( $_POST['charity_donation_form_nonce'], 'charity_donation_form_save' ) ) {
		wp_die( esc_html__( 'Security check failed. Please go back and try again.', 'charity' ) );
	}
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You don\'t have permission to do this.', 'charity' ) );
	}

	$defaults = charity_donation_form_default_fields();
	$posted   = isset( $_POST['fields'] ) && is_array( $_POST['fields'] ) ? wp_unslash( $_POST['fields'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- sanitized field-by-field below.

	$rows = array();
	foreach ( $defaults as $key => $def ) {
		$row = isset( $posted[ $key ] ) && is_array( $posted[ $key ] ) ? $posted[ $key ] : array();

		$label = isset( $row['label'] ) ? sanitize_text_field( $row['label'] ) : '';
		$rows[ $key ] = array(
			'label'       => '' !== $label ? $label : $def['label'],
			'placeholder' => isset( $row['placeholder'] ) ? sanitize_text_field( $row['placeholder'] ) : '',
			// billing_email always stays enabled — WooCommerce's own order
			// confirmation/receipt emails depend on it existing; Required
			// is still left fully admin-configurable.
			'enabled'     => 'billing_email' === $key ? true : ! empty( $row['enabled'] ),
			'required'    => ! empty( $row['required'] ),
			'order'       => isset( $row['order'] ) ? (int) $row['order'] : $def['order'],
		);
	}

	set_theme_mod( 'charity_donation_form_fields', wp_json_encode( $rows ) );

	wp_safe_redirect( add_query_arg( 'updated', '1', admin_url( 'admin.php?page=charity-donation-form' ) ) );
	exit;
}
add_action( 'admin_post_charity_donation_form_save', 'charity_donation_form_handle_save' );

/* ==================================================================
 * 3. Admin page
 * ================================================================== */

function charity_donation_form_admin_assets( $hook ) {
	if ( 'charity_page_charity-donation-form' !== $hook ) {
		return;
	}
	$css = get_template_directory() . '/assets/css/donation-form-settings.css';
	wp_enqueue_style(
		'charity-donation-form-settings',
		get_template_directory_uri() . '/assets/css/donation-form-settings.css',
		array(),
		file_exists( $css ) ? filemtime( $css ) : CHARITY_VERSION
	);
}
add_action( 'admin_enqueue_scripts', 'charity_donation_form_admin_assets' );

function charity_donation_form_render_admin_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$fields = charity_donation_form_get_fields();
	?>
	<div class="wrap charity-donation-form-settings">
		<h1><?php esc_html_e( 'Donation Form', 'charity' ); ?></h1>
		<p class="charity-donation-form-settings__subtitle"><?php esc_html_e( 'Choose which fields appear on the donation checkout, whether each is required, and the order they show in. Applies only to donation orders — never to regular shop checkout.', 'charity' ); ?></p>

		<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display flag from our own redirect. ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Donation form settings saved.', 'charity' ); ?></p></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="charity_donation_form_save">
			<?php wp_nonce_field( 'charity_donation_form_save', 'charity_donation_form_nonce' ); ?>

			<table class="widefat charity-donation-form-settings__table">
				<thead>
					<tr>
						<th class="charity-donation-form-settings__col-order"><?php esc_html_e( 'Order', 'charity' ); ?></th>
						<th class="charity-donation-form-settings__col-toggle"><?php esc_html_e( 'Show', 'charity' ); ?></th>
						<th class="charity-donation-form-settings__col-toggle"><?php esc_html_e( 'Required', 'charity' ); ?></th>
						<th><?php esc_html_e( 'Field', 'charity' ); ?></th>
						<th><?php esc_html_e( 'Label', 'charity' ); ?></th>
						<th><?php esc_html_e( 'Placeholder', 'charity' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $fields as $key => $field ) : ?>
						<tr>
							<td class="charity-donation-form-settings__col-order">
								<input type="number" name="fields[<?php echo esc_attr( $key ); ?>][order]" value="<?php echo esc_attr( $field['order'] ); ?>" step="10" min="0">
							</td>
							<td class="charity-donation-form-settings__col-toggle">
								<input type="checkbox" name="fields[<?php echo esc_attr( $key ); ?>][enabled]" value="1" <?php checked( $field['enabled'] ); ?> <?php disabled( 'billing_email' === $key ); ?>>
							</td>
							<td class="charity-donation-form-settings__col-toggle">
								<input type="checkbox" name="fields[<?php echo esc_attr( $key ); ?>][required]" value="1" <?php checked( $field['required'] ); ?>>
							</td>
							<td>
								<code><?php echo esc_html( $key ); ?></code>
								<?php if ( 'billing_email' === $key ) : ?>
									<p class="charity-donation-form-settings__hint"><?php esc_html_e( 'Always shown — needed for the donation receipt/confirmation email.', 'charity' ); ?></p>
								<?php endif; ?>
							</td>
							<td>
								<input type="text" name="fields[<?php echo esc_attr( $key ); ?>][label]" value="<?php echo esc_attr( $field['label'] ); ?>">
							</td>
							<td>
								<input type="text" name="fields[<?php echo esc_attr( $key ); ?>][placeholder]" value="<?php echo esc_attr( $field['placeholder'] ); ?>">
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<p class="submit">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Changes', 'charity' ); ?></button>
			</p>
		</form>
	</div>
	<?php
}

/* ==================================================================
 * 4. Apply the config to WooCommerce's own checkout
 * ================================================================== */

/**
 * Whether every item in the current cart is a donation — the config only
 * ever applies when that's true, so a cart mixing a donation with a real
 * shop product still gets WooCommerce's normal full checkout fields.
 */
function charity_donation_form_is_donation_only_cart() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
		return false;
	}
	foreach ( WC()->cart->get_cart() as $cart_item ) {
		if ( empty( $cart_item['charity_donation_amount'] ) ) {
			return false;
		}
	}
	return true;
}

function charity_donation_form_apply_to_checkout( $fields ) {
	if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
		return $fields;
	}
	if ( ! charity_donation_form_is_donation_only_cart() ) {
		return $fields;
	}
	if ( empty( $fields['billing'] ) ) {
		return $fields;
	}

	$config = charity_donation_form_get_fields();
	foreach ( $config as $key => $field_config ) {
		if ( ! isset( $fields['billing'][ $key ] ) ) {
			continue;
		}
		if ( empty( $field_config['enabled'] ) ) {
			unset( $fields['billing'][ $key ] );
			continue;
		}
		$fields['billing'][ $key ]['label']       = $field_config['label'];
		$fields['billing'][ $key ]['placeholder'] = $field_config['placeholder'];
		$fields['billing'][ $key ]['required']    = ! empty( $field_config['required'] );
		$fields['billing'][ $key ]['priority']    = $field_config['order'];
	}

	// A donation is never shipped — the address fields above are only
	// there because a donor might want to be asked for one, not because
	// anything ships; WooCommerce's own shipping field set is irrelevant
	// either way.
	$fields['shipping'] = array();

	return $fields;
}
add_filter( 'woocommerce_checkout_fields', 'charity_donation_form_apply_to_checkout', 20 );
