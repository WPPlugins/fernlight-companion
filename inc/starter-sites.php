<?php
/**
 * Free Fernlight starter-site installer.
 *
 * Moved from theme to Companion for WP.org compliance (content/page creation
 * is plugin-only functionality).
 *
 * @package Fernlight_Companion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Return available starter sites.
 *
 * @return array
 */
function fernlight_starter_sites() {
	$starter_sites = array(
		'fernlight-writer' => array(
			'label'       => __( 'Fernlight Writer', 'fernlight-companion' ),
			'description' => __( 'A complete free writer site with Home, About, Start Here, Newsletter, and Resources pages.', 'fernlight-companion' ),
			'pages'       => array(
				array(
					'title'    => __( 'Home', 'fernlight-companion' ),
					'slug'     => 'home',
					'patterns' => array(
						'fernlight/wow-hero-cover',
						'fernlight/homepage-featured-trio',
						'fernlight/section-reading-paths',
						'fernlight/wow-newsletter-framed',
					),
					'front'    => true,
				),
				array(
					'title'    => __( 'About', 'fernlight-companion' ),
					'slug'     => 'about',
					'patterns' => array( 'fernlight/about-page' ),
				),
				array(
					'title'    => __( 'Start Here', 'fernlight-companion' ),
					'slug'     => 'start-here',
					'patterns' => array( 'fernlight/wow-page-start-here' ),
				),
				array(
					'title'    => __( 'Newsletter', 'fernlight-companion' ),
					'slug'     => 'newsletter',
					'patterns' => array( 'fernlight/newsletter-hub-page' ),
				),
				array(
					'title'    => __( 'Resources', 'fernlight-companion' ),
					'slug'     => 'resources',
					'patterns' => array( 'fernlight/resources-page' ),
				),
			),
		),
	);

	return apply_filters( 'fernlight_starter_sites', $starter_sites );
}

/**
 * Install a starter site from the Fernlight registry.
 */
function fernlight_install_starter_site() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to install starter content.', 'fernlight-companion' ) );
	}

	check_admin_referer( 'fernlight_install_starter_site', 'fernlight_starter_nonce' );

	$starter_key   = isset( $_POST['starter_site'] ) ? sanitize_key( wp_unslash( $_POST['starter_site'] ) ) : '';
	$starter_sites = fernlight_starter_sites();

	if ( empty( $starter_sites[ $starter_key ] ) ) {
		wp_safe_redirect(
			add_query_arg(
				'starter',
				'missing',
				fernlight_companion_admin_url( 'starter' )
			)
		);
		exit;
	}

	$created       = 0;
	$failed        = 0;
	$front_id      = 0;
	$front_updated = false;

	foreach ( $starter_sites[ $starter_key ]['pages'] as $page ) {
		$page_result = fernlight_ensure_starter_page( $starter_key, $page );
		$page_id     = isset( $page_result['id'] ) ? (int) $page_result['id'] : 0;

		if ( $page_id ) {
			if ( ! empty( $page_result['created'] ) ) {
				++$created;
			}

			if ( ! empty( $page['front'] ) ) {
				$front_id = $page_id;
			}
		} else {
			++$failed;
		}
	}

	if (
		$front_id
		&& (
			'page' !== get_option( 'show_on_front' )
			|| (int) get_option( 'page_on_front' ) !== $front_id
		)
	) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $front_id );
		$front_updated = true;
	}

	$starter_state = 'exists';
	if ( $created > 0 && $failed > 0 ) {
		$starter_state = 'partial';
	} elseif ( $created > 0 ) {
		$starter_state = 'installed';
	} elseif ( $failed > 0 ) {
		$starter_state = 'failed';
	} elseif ( $front_updated ) {
		$starter_state = 'configured';
	}

	wp_safe_redirect(
		add_query_arg(
			'starter',
			$starter_state,
			fernlight_companion_admin_url( 'starter' )
		)
	);
	exit;
}
add_action( 'admin_post_fernlight_install_starter_site', 'fernlight_install_starter_site' );

/**
 * Render the starter-site / demo-content tools on Companion's admin screen.
 */
function fernlight_render_starter_site_panel() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only status flag set by the post handler redirect.
	$starter_status = isset( $_GET['starter'] ) ? sanitize_key( wp_unslash( $_GET['starter'] ) ) : '';
	$demo_xml_url   = '';
	if ( defined( 'FERNLIGHT_COMPANION_URL' ) && defined( 'FERNLIGHT_COMPANION_DIR' ) && file_exists( FERNLIGHT_COMPANION_DIR . 'demo/fernlight-demo-content.xml' ) ) {
		$demo_xml_url = FERNLIGHT_COMPANION_URL . 'demo/fernlight-demo-content.xml';
	}
	?>
	<p style="max-width:640px;font-size:14px;line-height:1.7">
		<?php esc_html_e( 'Create a ready-made set of pages so you can see Fernlight with real layouts before you add your own content.', 'fernlight-companion' ); ?>
	</p>
	<?php if ( 'installed' === $starter_status ) : ?>
		<div class="notice notice-success inline" style="margin:12px 0"><p><?php esc_html_e( 'Fernlight Writer starter site installed. Home is now set as the front page. Pages you had already published at the same addresses were left as they are.', 'fernlight-companion' ); ?></p></div>
	<?php elseif ( 'partial' === $starter_status ) : ?>
		<div class="notice notice-warning inline" style="margin:12px 0"><p><?php esc_html_e( 'Fernlight Writer starter site was only partially installed. Some pages already existed or could not be created.', 'fernlight-companion' ); ?></p></div>
	<?php elseif ( 'configured' === $starter_status ) : ?>
		<div class="notice notice-success inline" style="margin:12px 0"><p><?php esc_html_e( 'Fernlight Writer pages already existed. Home is now set as the front page.', 'fernlight-companion' ); ?></p></div>
	<?php elseif ( 'exists' === $starter_status ) : ?>
		<div class="notice notice-info inline" style="margin:12px 0"><p><?php esc_html_e( 'Fernlight Writer starter pages already exist.', 'fernlight-companion' ); ?></p></div>
	<?php elseif ( 'failed' === $starter_status ) : ?>
		<div class="notice notice-error inline" style="margin:12px 0"><p><?php esc_html_e( 'Fernlight Writer starter site could not be installed. No pages were created.', 'fernlight-companion' ); ?></p></div>
	<?php elseif ( 'missing' === $starter_status ) : ?>
		<div class="notice notice-error inline" style="margin:12px 0"><p><?php esc_html_e( 'That starter site is no longer available.', 'fernlight-companion' ); ?></p></div>
	<?php endif; ?>
	<div class="fern-gs-card" style="max-width:640px;margin:16px 0 24px">
		<h3><?php esc_html_e( 'Fernlight Writer starter site', 'fernlight-companion' ); ?></h3>
		<p><?php esc_html_e( 'Create Home, About, Start Here, Newsletter, and Resources pages from the free Fernlight pattern library, then set Home as the front page.', 'fernlight-companion' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'fernlight_install_starter_site', 'fernlight_starter_nonce' ); ?>
			<input type="hidden" name="action" value="fernlight_install_starter_site">
			<input type="hidden" name="starter_site" value="fernlight-writer">
			<?php submit_button( __( 'Install Writer Starter Site', 'fernlight-companion' ), 'primary', 'submit', false ); ?>
		</form>
	</div>
	<h3><?php esc_html_e( 'How to import', 'fernlight-companion' ); ?></h3>
	<ol style="max-width:580px;font-size:14px;line-height:1.9">
		<li><?php esc_html_e( 'Install the "WordPress Importer" plugin (Tools → Import → WordPress → Install Now).', 'fernlight-companion' ); ?></li>
		<li><?php esc_html_e( 'Download the demo content XML from this screen.', 'fernlight-companion' ); ?></li>
		<li><?php esc_html_e( 'Go to Tools → Import → WordPress and upload the file.', 'fernlight-companion' ); ?></li>
		<li><?php esc_html_e( 'When prompted, assign posts to an existing user and check "Download and import file attachments".', 'fernlight-companion' ); ?></li>
		<li><?php esc_html_e( 'Go to Settings → Reading and set your homepage to the imported "Home" page.', 'fernlight-companion' ); ?></li>
	</ol>
	<p style="max-width:640px;font-size:13px;color:#646970">
		<?php esc_html_e( 'Demo content uses placeholder images from WordPress.org. Replace them with your own images once imported. All text is sample copy — edit freely.', 'fernlight-companion' ); ?>
	</p>
	<div style="margin-top:16px">
		<?php if ( '' !== $demo_xml_url ) : ?>
			<a href="<?php echo esc_url( $demo_xml_url ); ?>" download class="button button-primary"><?php esc_html_e( 'Download Demo XML', 'fernlight-companion' ); ?></a>
		<?php endif; ?>
		<a href="<?php echo esc_url( admin_url( 'import.php' ) ); ?>" class="button" style="margin-left:8px"><?php esc_html_e( 'Go to Import →', 'fernlight-companion' ); ?></a>
	</div>
	<?php
}

/**
 * Create or update a starter page.
 *
 * @param string $starter_key Starter site key.
 * @param array  $page Page definition.
 * @return array{id:int,created:bool}
 */
function fernlight_ensure_starter_page( $starter_key, $page ) {
	$slug     = isset( $page['slug'] ) ? sanitize_title( $page['slug'] ) : '';
	$title    = isset( $page['title'] ) ? $page['title'] : '';
	$existing = fernlight_find_starter_page( $starter_key, $slug );

	// Keep a page the owner already published. Home is the exception: it becomes
	// the front page, so it must be the starter's own page.
	if ( ! $existing && empty( $page['front'] ) ) {
		$existing = fernlight_find_published_page( $slug );
	}

	if ( $existing ) {
		return array(
			'id'      => (int) $existing,
			'created' => false,
		);
	}

	$content = '';
	if ( ! empty( $page['patterns'] ) && is_array( $page['patterns'] ) ) {
		foreach ( $page['patterns'] as $pattern_slug ) {
			$content .= fernlight_pattern_content( $pattern_slug ) . "\n\n";
		}
	}

	if ( '' === trim( $content ) ) {
		$content = '<!-- wp:heading {"level":1} --><h1 class="wp-block-heading">' . esc_html( $title ) . '</h1><!-- /wp:heading -->';
	}

	$page_id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => $content,
			'meta_input'   => array(
				'_fernlight_starter_site' => $starter_key,
				'_fernlight_starter_slug' => $slug,
			),
		),
		true
	);

	if ( is_wp_error( $page_id ) ) {
		return array(
			'id'      => 0,
			'created' => false,
		);
	}

	return array(
		'id'      => (int) $page_id,
		'created' => true,
	);
}

/**
 * Find a published starter page that Companion created.
 *
 * @param string $starter_key Starter site key.
 * @param string $slug Page slug.
 * @return int
 */
function fernlight_find_starter_page( $starter_key, $slug ) {
	$pages = get_posts(
		array(
			'post_type'              => 'page',
			'post_status'            => 'publish',
			'numberposts'            => 1,
			'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'   => '_fernlight_starter_site',
					'value' => $starter_key,
				),
				array(
					'key'   => '_fernlight_starter_slug',
					'value' => $slug,
				),
			),
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	return ! empty( $pages ) ? (int) $pages[0]->ID : 0;
}

/**
 * Find the owner's own published page at a starter page's address.
 *
 * Drafts, private pages and media files with the same name do not count.
 *
 * @param string $slug Page slug.
 * @return int
 */
function fernlight_find_published_page( $slug ) {
	if ( '' === $slug ) {
		return 0;
	}

	$pages = get_posts(
		array(
			'post_type'              => 'page',
			'post_status'            => 'publish',
			'post_parent'            => 0,
			'name'                   => $slug,
			'numberposts'            => 1,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	return ! empty( $pages ) ? (int) $pages[0]->ID : 0;
}

/**
 * Read registered pattern content.
 *
 * @param string $slug Pattern slug.
 * @return string
 */
function fernlight_pattern_content( $slug ) {
	if ( class_exists( 'WP_Block_Patterns_Registry' ) ) {
		$registry = WP_Block_Patterns_Registry::get_instance();

		if ( $registry->is_registered( $slug ) ) {
			$pattern = $registry->get_registered( $slug );

			return isset( $pattern['content'] ) ? (string) $pattern['content'] : '';
		}
	}

	return '<!-- wp:pattern {"slug":"' . esc_attr( $slug ) . '"} /-->';
}
