<?php
/**
 * One-click plugin installer for the Demo Content page — Elementor and
 * WooCommerce (required: the theme's widgets and checkout depend on them)
 * plus One Click Demo Import (optional: only needed to import the
 * bundled demo design). Uses the same core classes (Plugin_Upgrader +
 * WP_Ajax_Upgrader_Skin) WordPress's own Plugins > Add New screen uses for
 * its "Install Now" buttons, so there's no external library dependency
 * (e.g. TGMPA) and no reliance on undocumented behavior of core's
 * admin-only `updates` script, which isn't reliably wired up outside
 * core's own known admin screens.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugins the theme cannot work without. 'file' is the plugin's main file
 * relative to wp-content/plugins/ — the same format get_plugins()/
 * is_plugin_active() use, which is what actually tells "not installed"
 * apart from "installed but not active".
 *
 * @return array slug => { name, file }
 */
function charity_required_plugins() {
	return array(
		'elementor'   => array(
			'name' => 'Elementor',
			'file' => 'elementor/elementor.php',
		),
		'woocommerce' => array(
			'name' => 'WooCommerce',
			'file' => 'woocommerce/woocommerce.php',
		),
	);
}

/**
 * Plugins that are useful but not required — the theme works fully without
 * them. Shown in the same card with a checkbox so a buyer can leave them
 * out of "Install All" if they don't want them.
 *
 * @return array slug => { name, file, description }
 */
function charity_optional_plugins() {
	return array(
		'one-click-demo-import' => array(
			'name'        => 'One Click Demo Import',
			'file'        => 'one-click-demo-import/one-click-demo-import.php',
			'description' => __( 'Only needed if you want to import the bundled demo design.', 'charity' ),
		),
	);
}

/**
 * Install/active status for a given slug => { name, file } list.
 *
 * @param array $plugins
 * @return array slug => { name, file, installed, active }
 */
function charity_plugins_status( $plugins ) {
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$all_plugins = get_plugins();
	$status      = array();

	foreach ( $plugins as $slug => $plugin ) {
		$status[ $slug ]              = $plugin;
		$status[ $slug ]['installed'] = isset( $all_plugins[ $plugin['file'] ] );
		$status[ $slug ]['active']    = is_plugin_active( $plugin['file'] );
	}

	return $status;
}

function charity_required_plugins_status() {
	return charity_plugins_status( charity_required_plugins() );
}

function charity_optional_plugins_status() {
	return charity_plugins_status( charity_optional_plugins() );
}

/**
 * True only once every required plugin is installed AND active — the
 * signal the Demo Content page uses to decide whether it's actually safe
 * to send someone to Import yet. Optional plugins never affect this.
 */
function charity_required_plugins_ready() {
	foreach ( charity_required_plugins_status() as $plugin ) {
		if ( ! $plugin['active'] ) {
			return false;
		}
	}
	return true;
}

/* ==================================================================
 * AJAX: install (if needed) + activate one plugin (required or
 * optional) by slug. Mirrors wp_ajax_install_plugin() in
 * wp-admin/includes/ajax-actions.php — same upgrader/skin classes, just
 * collapsed into a single "get this plugin active" round trip instead of
 * core's separate install-then-activate two-step (nothing here needs the
 * Add Plugins screen's own UI).
 *
 * The JS side only ever runs one of these requests at a time (see
 * charity_render_required_plugins_card() below) — Plugin_Upgrader stages
 * every install through the same shared wp-content/upgrade/ directory, so
 * two installs firing at once from the same browser tab risk stepping on
 * each other's staging files. "Install All" therefore runs its plugins
 * one after another, and every button on the card is disabled the moment
 * any one install starts.
 * ================================================================== */

function charity_ajax_install_required_plugin() {
	check_ajax_referer( 'charity_required_plugins', 'nonce' );

	if ( ! current_user_can( 'install_plugins' ) || ! current_user_can( 'activate_plugins' ) ) {
		wp_send_json_error( array( 'message' => __( 'Not allowed.', 'charity' ) ) );
	}

	$slug    = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';
	$plugins = charity_required_plugins() + charity_optional_plugins();
	if ( ! isset( $plugins[ $slug ] ) ) {
		wp_send_json_error( array( 'message' => __( 'Unknown plugin.', 'charity' ) ) );
	}
	$plugin_file = $plugins[ $slug ]['file'];

	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	if ( ! isset( get_plugins()[ $plugin_file ] ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/class-plugin-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-ajax-upgrader-skin.php';
		require_once ABSPATH . 'wp-admin/includes/plugin-install.php';

		$api = plugins_api( 'plugin_information', array(
			'slug'   => $slug,
			'fields' => array( 'sections' => false ),
		) );
		if ( is_wp_error( $api ) ) {
			wp_send_json_error( array( 'message' => $api->get_error_message() ) );
		}

		$skin     = new \WP_Ajax_Upgrader_Skin();
		$upgrader = new \Plugin_Upgrader( $skin );
		$result   = $upgrader->install( $api->download_link );

		if ( is_wp_error( $skin->result ) ) {
			wp_send_json_error( array( 'message' => $skin->result->get_error_message() ) );
		}
		if ( $skin->get_errors()->has_errors() ) {
			wp_send_json_error( array( 'message' => $skin->get_error_messages() ) );
		}
		if ( is_null( $result ) ) {
			wp_send_json_error( array( 'message' => __( 'Could not install — check your host\'s filesystem permissions/credentials.', 'charity' ) ) );
		}
	}

	$activated = activate_plugin( $plugin_file );
	if ( is_wp_error( $activated ) ) {
		wp_send_json_error( array( 'message' => $activated->get_error_message() ) );
	}

	wp_send_json_success( array( 'message' => __( 'Installed and activated.', 'charity' ) ) );
}
add_action( 'wp_ajax_charity_install_required_plugin', 'charity_ajax_install_required_plugin' );

/* ==================================================================
 * Admin UI — status card with a single "Install All" button plus
 * per-plugin Install & Activate buttons. Called from the Demo Content
 * admin page, right above the Import card, so "are my plugins ready" and
 * "import the demo" sit together.
 * ================================================================== */

function charity_render_required_plugins_card() {
	if ( ! current_user_can( 'install_plugins' ) ) {
		return;
	}

	$required = charity_required_plugins_status();
	$optional = charity_optional_plugins_status();
	$all_done = true;
	foreach ( $required as $plugin ) {
		if ( ! $plugin['active'] ) {
			$all_done = false;
			break;
		}
	}
	$name_map = array();
	foreach ( $required + $optional as $slug => $plugin ) {
		$name_map[ $slug ] = $plugin['name'];
	}
	?>
	<div class="card" id="charity-required-plugins" style="max-width:720px;margin-bottom:20px;">
		<h2><?php esc_html_e( 'Plugins', 'charity' ); ?></h2>
		<p><?php esc_html_e( 'Charity needs Elementor and WooCommerce active before you use the page-building widgets or import the demo. One Click Demo Import is optional — only needed if you want the bundled demo design.', 'charity' ); ?></p>

		<?php if ( ! $all_done ) : ?>
			<p><button type="button" class="button button-primary" id="charity-install-all"><?php esc_html_e( 'Install All', 'charity' ); ?></button></p>
		<?php endif; ?>

		<div id="charity-plugins-progress" style="display:none;max-width:560px;margin:0 0 16px;">
			<div style="background:#dcdcde;border-radius:3px;height:8px;overflow:hidden;">
				<div id="charity-plugins-progress-bar" style="background:#2271b1;height:100%;width:0%;transition:width .25s ease;"></div>
			</div>
			<p id="charity-plugins-progress-text" style="margin:6px 0 0;font-size:13px;color:#50575e;"></p>
		</div>

		<table class="widefat striped" style="max-width:560px;">
			<tbody>
				<?php foreach ( $required as $slug => $plugin ) : ?>
					<tr>
						<td><?php echo esc_html( $plugin['name'] ); ?></td>
						<td>
							<?php if ( $plugin['active'] ) : ?>
								<span style="color:#1a7f37;font-weight:600;">&#10003; <?php esc_html_e( 'Active', 'charity' ); ?></span>
							<?php else : ?>
								<button type="button" class="button charity-install-plugin" data-slug="<?php echo esc_attr( $slug ); ?>">
									<?php echo esc_html( $plugin['installed'] ? __( 'Activate', 'charity' ) : __( 'Install & Activate', 'charity' ) ); ?>
								</button>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				<?php foreach ( $optional as $slug => $plugin ) : ?>
					<tr>
						<td>
							<?php if ( ! $plugin['active'] ) : ?>
								<label>
									<input type="checkbox" class="charity-optional-plugin" data-slug="<?php echo esc_attr( $slug ); ?>" checked="checked" />
									<?php echo esc_html( $plugin['name'] ); ?>
								</label>
							<?php else : ?>
								<?php echo esc_html( $plugin['name'] ); ?>
							<?php endif; ?>
							<br /><span class="description"><?php echo esc_html( $plugin['description'] ); ?></span>
						</td>
						<td>
							<?php if ( $plugin['active'] ) : ?>
								<span style="color:#1a7f37;font-weight:600;">&#10003; <?php esc_html_e( 'Active', 'charity' ); ?></span>
							<?php else : ?>
								<button type="button" class="button charity-install-plugin" data-slug="<?php echo esc_attr( $slug ); ?>">
									<?php echo esc_html( $plugin['installed'] ? __( 'Activate', 'charity' ) : __( 'Install & Activate', 'charity' ) ); ?>
								</button>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<script>
	( function() {
		var nonce   = <?php echo wp_json_encode( wp_create_nonce( 'charity_required_plugins' ) ); ?>;
		var ajaxUrl = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
		var names   = <?php echo wp_json_encode( $name_map ); ?>;
		var genericError = <?php echo wp_json_encode( __( 'Something went wrong. Please try again or install it manually from Plugins > Add New.', 'charity' ) ); ?>;
		var working   = <?php echo wp_json_encode( __( 'Working…', 'charity' ) ); ?>;
		var doneLabel = <?php echo wp_json_encode( __( 'Done — reloading…', 'charity' ) ); ?>;
		var card      = document.getElementById( 'charity-required-plugins' );

		var progressWrap = document.getElementById( 'charity-plugins-progress' );
		var progressBar  = document.getElementById( 'charity-plugins-progress-bar' );
		var progressText = document.getElementById( 'charity-plugins-progress-text' );

		var originalLabels = {};
		card.querySelectorAll( '.charity-install-plugin' ).forEach( function( btn ) {
			originalLabels[ btn.getAttribute( 'data-slug' ) ] = btn.textContent;
		} );

		function setCardBusy( busy ) {
			card.querySelectorAll( '.charity-install-plugin, #charity-install-all' ).forEach( function( el ) {
				el.disabled = busy;
			} );
		}

		function setStep( doneCount, total, slug ) {
			progressWrap.style.display = 'block';
			progressBar.style.width = Math.round( ( doneCount / total ) * 100 ) + '%';
			progressText.textContent = ( doneCount + 1 ) + ' / ' + total + ' — ' + ( names[ slug ] || slug ) + '…';
			var btn = card.querySelector( '.charity-install-plugin[data-slug="' + slug + '"]' );
			if ( btn ) {
				btn.textContent = working;
			}
		}

		function installOne( slug ) {
			var body = new URLSearchParams();
			body.set( 'action', 'charity_install_required_plugin' );
			body.set( 'nonce', nonce );
			body.set( 'slug', slug );

			return fetch( ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
				.then( function( r ) { return r.json(); } )
				.then( function( json ) {
					if ( ! json || ! json.success ) {
						throw new Error( ( json && json.data && json.data.message ) ? json.data.message : genericError );
					}
				} );
		}

		// One plugin at a time: Plugin_Upgrader stages every install
		// through the same shared wp-content/upgrade/ directory, so two
		// installs at once from this card risk clobbering each other. A
		// visible step counter + progress bar is here specifically because
		// each install (especially WooCommerce) can take a while to
		// download and install, and a plain disabled button gives no sign
		// anything is actually happening.
		function runInstalls( slugs ) {
			setCardBusy( true );
			var total = slugs.length;
			var chain = Promise.resolve();

			slugs.forEach( function( slug, i ) {
				chain = chain.then( function() {
					setStep( i, total, slug );
					return installOne( slug );
				} );
			} );

			return chain
				.then( function() {
					progressBar.style.width = '100%';
					progressText.textContent = doneLabel;
					window.location.reload();
				} )
				.catch( function( err ) {
					setCardBusy( false );
					progressWrap.style.display = 'none';
					progressBar.style.width = '0%';
					card.querySelectorAll( '.charity-install-plugin' ).forEach( function( btn ) {
						var slug = btn.getAttribute( 'data-slug' );
						if ( originalLabels[ slug ] ) {
							btn.textContent = originalLabels[ slug ];
						}
					} );
					window.alert( err.message || genericError );
				} );
		}

		card.querySelectorAll( '.charity-install-plugin' ).forEach( function( btn ) {
			btn.addEventListener( 'click', function() {
				runInstalls( [ btn.getAttribute( 'data-slug' ) ] );
			} );
		} );

		var installAllBtn = document.getElementById( 'charity-install-all' );
		if ( installAllBtn ) {
			installAllBtn.addEventListener( 'click', function() {
				var slugs = Array.prototype.map.call(
					card.querySelectorAll( '.charity-install-plugin' ),
					function( btn ) { return btn.getAttribute( 'data-slug' ); }
				);
				card.querySelectorAll( '.charity-optional-plugin' ).forEach( function( cb ) {
					var slug = cb.getAttribute( 'data-slug' );
					if ( ! cb.checked ) {
						slugs = slugs.filter( function( s ) { return s !== slug; } );
					}
				} );
				if ( ! slugs.length ) {
					return;
				}
				runInstalls( slugs );
			} );
		}
	} )();
	</script>
	<?php
}
