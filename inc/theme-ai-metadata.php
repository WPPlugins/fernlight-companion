<?php
/**
 * Companion-owned passive Fernlight theme metadata.
 *
 * This file lives in Companion so the Fernlight theme remains presentation-only.
 * It describes Fernlight patterns, templates, starter recipes, design tokens,
 * and editorial intent for Companion's local AI Site Intelligence surfaces.
 *
 * @package fernlight-companion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Return the semantic pattern families Fernlight uses.
 *
 * @return array<string,array<string,mixed>>
 */
function fernlight_companion_theme_pattern_families() {
	$families = array(
		'hero'             => array(
			'label'       => 'Hero',
			'description' => 'Opening sections that establish the page promise and first reader decision.',
			'use_when'    => 'A page needs a clear first impression, headline, and primary next step.',
			'avoid'       => 'Do not stack multiple hero patterns on the same page unless one is being repurposed as an interior banner.',
		),
		'page'             => array(
			'label'       => 'Full page',
			'description' => 'Complete editorial page scaffolds with a beginning, middle, and next step.',
			'use_when'    => 'A site needs a ready page structure that still expects human-written voice and specifics.',
			'avoid'       => 'Do not treat placeholder copy as finished personal writing.',
		),
		'section'          => array(
			'label'       => 'Page section',
			'description' => 'Reusable sections for landing pages, about pages, resources, services, and proof.',
			'use_when'    => 'A page needs one focused content block inside a larger composition.',
			'avoid'       => 'Avoid mixing too many section types when a simpler reading path would serve better.',
		),
		'post-part'        => array(
			'label'       => 'Post part',
			'description' => 'Longform article supports such as leads, quotes, notes, summaries, figures, and references.',
			'use_when'    => 'A post needs rhythm, structure, or reader orientation without changing the essay voice.',
			'avoid'       => 'Do not insert decorative interruptions into short posts that do not need them.',
		),
		'archive'          => array(
			'label'       => 'Archive and discovery',
			'description' => 'Query, archive, search, pagination, and topic-discovery structures.',
			'use_when'    => 'Readers need to browse, search, or choose a path through existing work.',
			'avoid'       => 'Do not create archive sections that imply posts exist when the site is still empty.',
		),
		'navigation'       => array(
			'label'       => 'Navigation chrome',
			'description' => 'Header, footer, and wayfinding patterns that shape site movement.',
			'use_when'    => 'The site needs calmer navigation or publication-style chrome.',
			'avoid'       => 'Do not use these as content sections inside article bodies.',
		),
		'newsletter'       => array(
			'label'       => 'Newsletter',
			'description' => 'Email-list and reader-relationship sections that clarify the promise before asking for signup.',
			'use_when'    => 'A page or post needs a reader next step tied to email.',
			'avoid'       => 'Avoid vague subscription copy; the human promise matters more than the form.',
		),
		'template-support' => array(
			'label'       => 'Template support',
			'description' => 'Non-inserter fragments used by templates for empty states, search, labels, and utility copy.',
			'use_when'    => 'A template needs consistent fallback or utility content.',
			'avoid'       => 'Do not present these as general-purpose page-building patterns.',
		),
	);

	/**
	 * Filters Fernlight's semantic pattern family definitions.
	 *
	 * @param array<string,array<string,mixed>> $families Pattern family definitions.
	 */
	return apply_filters( 'fernlight_companion_theme_pattern_families', $families );
}

/**
 * Return pattern header data from local pattern files.
 *
 * @return array<string,array<string,mixed>>
 */
function fernlight_companion_theme_pattern_header_data() {
	static $patterns = null;

	if ( null !== $patterns ) {
		return $patterns;
	}

	$patterns = array();
	$files    = glob( get_theme_file_path( 'patterns/*.php' ) );

	if ( ! $files ) {
		return $patterns;
	}

	$headers = array(
		'title'       => 'Title',
		'slug'        => 'Slug',
		'categories'  => 'Categories',
		'block_types' => 'Block Types',
		'post_types'  => 'Post Types',
		'description' => 'Description',
		'keywords'    => 'Keywords',
		'inserter'    => 'Inserter',
	);

	foreach ( $files as $file ) {
		$data = get_file_data( $file, $headers );
		$slug = isset( $data['slug'] ) ? trim( $data['slug'] ) : '';

		if ( '' === $slug || 0 !== strpos( $slug, 'fernlight/' ) ) {
			continue;
		}

		$patterns[ $slug ] = array(
			'title'       => $data['title'],
			'slug'        => $slug,
			'file'        => basename( $file ),
			'categories'  => fernlight_companion_theme_split_header_list( $data['categories'] ),
			'block_types' => fernlight_companion_theme_split_header_list( $data['block_types'] ),
			'post_types'  => fernlight_companion_theme_split_header_list( $data['post_types'] ),
			'description' => $data['description'],
			'keywords'    => fernlight_companion_theme_split_header_list( $data['keywords'] ),
			'inserter'    => 'no' === strtolower( trim( $data['inserter'] ) ) ? false : true,
		);
	}

	ksort( $patterns );

	return $patterns;
}

/**
 * Split a comma-delimited pattern header value.
 *
 * @param string $value Header value.
 * @return string[]
 */
function fernlight_companion_theme_split_header_list( $value ) {
	if ( ! is_string( $value ) || '' === trim( $value ) ) {
		return array();
	}

	$items = array_map( 'trim', explode( ',', $value ) );
	$items = array_filter( $items, 'strlen' );

	return array_values( $items );
}

/**
 * Infer the semantic family for a pattern slug.
 *
 * @param string              $slug Pattern slug.
 * @param array<string,mixed> $data Pattern header data.
 * @return string
 */
function fernlight_companion_theme_infer_pattern_family( $slug, $data ) {
	$categories  = isset( $data['categories'] ) && is_array( $data['categories'] ) ? $data['categories'] : array();
	$block_types = isset( $data['block_types'] ) && is_array( $data['block_types'] ) ? $data['block_types'] : array();

	if ( false !== strpos( $slug, '/template-' ) ) {
		return 'template-support';
	}

	if ( false !== strpos( $slug, '/header-' ) || false !== strpos( $slug, '/footer-' ) ) {
		return 'navigation';
	}

	if ( false !== strpos( $slug, 'newsletter' ) ) {
		return 'newsletter';
	}

	if ( false !== strpos( $slug, '/hero-' ) || false !== strpos( $slug, '/wow-hero-' ) || in_array( 'banner', $categories, true ) ) {
		return 'hero';
	}

	if ( false !== strpos( $slug, '/query-' ) || false !== strpos( $slug, 'archive' ) || in_array( 'core/query', $block_types, true ) || in_array( 'posts', $categories, true ) ) {
		return 'archive';
	}

	if ( false !== strpos( $slug, '/post-' ) || false !== strpos( $slug, '/wow-key-takeaways' ) || false !== strpos( $slug, '/wow-pull-quote' ) || in_array( 'fernlight-post-parts', $categories, true ) ) {
		return 'post-part';
	}

	if ( false !== strpos( $slug, '-page' ) ) {
		return 'page';
	}

	return 'section';
}

/**
 * Return the default AI intent shape for a semantic family.
 *
 * @param string $family Pattern family.
 * @return array<string,mixed>
 */
function fernlight_companion_theme_pattern_family_defaults( $family ) {
	$families    = fernlight_companion_theme_pattern_families();
	$family_data = isset( $families[ $family ] ) ? $families[ $family ] : array();

	return array(
		'family'              => $family,
		'purpose'             => isset( $family_data['description'] ) ? $family_data['description'] : '',
		'use_when'            => isset( $family_data['use_when'] ) ? $family_data['use_when'] : '',
		'avoid'               => isset( $family_data['avoid'] ) ? $family_data['avoid'] : '',
		'page_role'           => $family,
		'human_input_needed'  => array(
			'Replace placeholder copy with the site owner voice.',
			'Confirm links, calls to action, and references before publishing.',
		),
		'pairs_well_with'     => array(),
		'agent_guidance'      => 'Use the pattern as structure. Preserve the writer voice and prefer draft changes for any generated copy.',
		'content_boundaries'  => array(
			'Do not invent biographical facts, testimonials, prices, credentials, or publication claims.',
			'Do not rewrite personal essays unless the user explicitly asks for rewriting.',
		),
		'required_next_steps' => array(
			'Human review before publishing.',
		),
	);
}

/**
 * Return AI intent metadata for Fernlight patterns.
 *
 * @return array<string,array<string,mixed>>
 */
function fernlight_companion_theme_pattern_ai_metadata() {
	$metadata = array();

	foreach ( fernlight_companion_theme_pattern_header_data() as $slug => $data ) {
		$family            = fernlight_companion_theme_infer_pattern_family( $slug, $data );
		$metadata[ $slug ] = array_merge(
			fernlight_companion_theme_pattern_family_defaults( $family ),
			$data,
			array(
				'family'         => $family,
				'marker'         => fernlight_companion_theme_pattern_marker_descriptor( $slug, $family ),
				'slots'          => array_keys( fernlight_companion_theme_pattern_slot_definitions_for( $slug ) ),
				'template_safe'  => true,
				'write_boundary' => 'Theme metadata only; content creation belongs to Companion or Pro.',
			)
		);
	}

	$overrides = array(
		'fernlight/wow-page-start-here'       => array(
			'purpose'            => 'Orient first-time readers and give them a few calm paths into the site.',
			'page_role'          => 'start-here',
			'use_when'           => 'A site needs a human-written welcome page, editorial promise, recent writing, and email next step.',
			'human_input_needed' => array(
				'Site promise',
				'Reader audience',
				'Primary topics',
				'Newsletter or next-step destination',
			),
			'pairs_well_with'    => array( 'fernlight/section-reading-paths', 'fernlight/wow-topic-tiles', 'fernlight/wow-newsletter-framed' ),
		),
		'fernlight/newsletter-hub-page'       => array(
			'purpose'            => 'Explain the newsletter promise before asking for an email signup.',
			'page_role'          => 'newsletter',
			'use_when'           => 'A creator needs a dedicated subscribe page with cadence, promise, proof, and form placement.',
			'human_input_needed' => array(
				'Newsletter promise',
				'Cadence',
				'Subscriber benefit',
				'Signup form or provider link',
			),
		),
		'fernlight/about-page'                => array(
			'purpose'            => 'Introduce the person, point of view, values, and reader relationship behind the site.',
			'page_role'          => 'about',
			'use_when'           => 'A site needs trust, orientation, and a clear reason for the writing to exist.',
			'human_input_needed' => array(
				'Personal introduction',
				'Site purpose',
				'Values',
				'Portrait or visual substitute',
			),
		),
		'fernlight/resources-page'            => array(
			'purpose'            => 'Collect recommended books, tools, links, guides, or downloads in one curated place.',
			'page_role'          => 'resources',
			'use_when'           => 'Readers need a maintained library of useful references or favorites.',
			'human_input_needed' => array(
				'Resource categories',
				'Links',
				'One-line reason for each recommendation',
			),
		),
		'fernlight/essay-page'                => array(
			'purpose'   => 'Give long-form writing a focused scaffold with standfirst, body rhythm, quotes, and sign-off.',
			'page_role' => 'longform',
			'use_when'  => 'A writer wants an essay-like page rather than a sales or landing page.',
			'avoid'     => 'Do not turn this into marketing copy; keep the reader inside the essay.',
		),
		'fernlight/section-authoring-prompts' => array(
			'purpose'        => 'Offer reflective questions without filling in the answers for the writer.',
			'page_role'      => 'reflection-support',
			'agent_guidance' => 'Suggest questions only. Do not answer on behalf of the writer.',
			'avoid'          => 'Avoid voice replacement or prescriptive conclusions.',
		),
	);

	foreach ( $overrides as $slug => $override ) {
		if ( isset( $metadata[ $slug ] ) ) {
			$metadata[ $slug ] = array_merge( $metadata[ $slug ], $override );
		}
	}

	/**
	 * Filters Fernlight pattern AI metadata.
	 *
	 * @param array<string,array<string,mixed>> $metadata Pattern metadata keyed by slug.
	 */
	return apply_filters( 'fernlight_companion_theme_pattern_ai_metadata', $metadata );
}

/**
 * Return one pattern's AI metadata or the full map.
 *
 * @param string $slug Optional pattern slug.
 * @return array<string,mixed>|array<string,array<string,mixed>>
 */
function fernlight_companion_theme_pattern_ai_metadata_for( $slug = '' ) {
	$metadata = fernlight_companion_theme_pattern_ai_metadata();

	if ( '' === $slug ) {
		return $metadata;
	}

	return isset( $metadata[ $slug ] ) ? $metadata[ $slug ] : array();
}

/**
 * Return slot definitions for a pattern.
 *
 * @param string $slug Pattern slug.
 * @return array<string,array<string,string>>
 */
function fernlight_companion_theme_pattern_slot_definitions_for( $slug ) {
	$slots = fernlight_companion_theme_pattern_slot_definitions();

	return isset( $slots[ $slug ] ) ? $slots[ $slug ] : array();
}

/**
 * Return meaning-zone slot definitions for high-value patterns.
 *
 * @return array<string,array<string,array<string,string>>>
 */
function fernlight_companion_theme_pattern_slot_definitions() {
	$slots = array(
		'fernlight/wow-page-start-here' => array(
			'intro'         => array(
				'label'       => 'Opening orientation',
				'description' => 'Explain who the site is for and why a new reader should stay.',
			),
			'topic_paths'   => array(
				'label'       => 'Reader paths',
				'description' => 'Name the main topics, series, or modes of reading.',
			),
			'recent_work'   => array(
				'label'       => 'Recent writing',
				'description' => 'Surface a few current posts without claiming a fixed editorial calendar.',
			),
			'email_capture' => array(
				'label'       => 'Email next step',
				'description' => 'Invite the reader to subscribe or choose another intentional next step.',
			),
		),
		'fernlight/newsletter-hub-page' => array(
			'promise'       => array(
				'label'       => 'Newsletter promise',
				'description' => 'State what arrives and why it is worth making room for.',
			),
			'cadence'       => array(
				'label'       => 'Cadence',
				'description' => 'Describe frequency without overpromising.',
			),
			'proof'         => array(
				'label'       => 'Proof or sample',
				'description' => 'Add examples, reader quotes, or a short explanation of value.',
			),
			'email_capture' => array(
				'label'       => 'Signup',
				'description' => 'Place the form block or provider link.',
			),
		),
		'fernlight/about-page'          => array(
			'portrait_intro' => array(
				'label'       => 'Portrait introduction',
				'description' => 'Introduce the writer, publication, or project in first-person language.',
			),
			'why'            => array(
				'label'       => 'Why this site exists',
				'description' => 'Name the central question or reader promise.',
			),
			'values'         => array(
				'label'       => 'Values',
				'description' => 'Clarify what the writer pays attention to.',
			),
			'next_step'      => array(
				'label'       => 'Reader next step',
				'description' => 'Point to the newsletter, Start Here page, or a selected archive.',
			),
		),
		'fernlight/resources-page'      => array(
			'intro'       => array(
				'label'       => 'Resource promise',
				'description' => 'Explain the kind of resources included and how they are chosen.',
			),
			'categories'  => array(
				'label'       => 'Resource groups',
				'description' => 'Group books, tools, links, guides, or downloads.',
			),
			'annotations' => array(
				'label'       => 'One-line notes',
				'description' => 'Add human reasons for each recommendation.',
			),
		),
		'fernlight/contact-page'        => array(
			'intro'       => array(
				'label'       => 'Invitation',
				'description' => 'State who should get in touch and why.',
			),
			'channels'    => array(
				'label'       => 'Contact channels',
				'description' => 'Provide the preferred methods of contact.',
			),
			'expectation' => array(
				'label'       => 'Expectation setting',
				'description' => 'Explain response timing, boundaries, or fit.',
			),
		),
		'fernlight/work-with-me-page'   => array(
			'offer'   => array(
				'label'       => 'Offer',
				'description' => 'Name the service or collaboration clearly.',
			),
			'fit'     => array(
				'label'       => 'Fit',
				'description' => 'Describe who the work is for and who it is not for.',
			),
			'process' => array(
				'label'       => 'Process',
				'description' => 'Explain steps without making unsupported claims.',
			),
			'cta'     => array(
				'label'       => 'Contact call to action',
				'description' => 'Point to a contact form, email, or booking path.',
			),
		),
		'fernlight/essay-page'          => array(
			'standfirst' => array(
				'label'       => 'Standfirst',
				'description' => 'Frame the essay without summarizing away its tension.',
			),
			'body'       => array(
				'label'       => 'Essay body',
				'description' => 'Preserve the writer voice and argument.',
			),
			'quote'      => array(
				'label'       => 'Featured quote',
				'description' => 'Highlight an existing sentence, not a generated claim.',
			),
			'signoff'    => array(
				'label'       => 'Sign-off',
				'description' => 'Close gently without adding sales pressure.',
			),
		),
	);

	/**
	 * Filters Fernlight pattern slot definitions.
	 *
	 * @param array<string,array<string,array<string,string>>> $slots Pattern slot definitions.
	 */
	return apply_filters( 'fernlight_companion_theme_pattern_slot_definitions', $slots );
}

/**
 * Return a marker descriptor for a pattern.
 *
 * @param string $slug   Pattern slug.
 * @param string $family Pattern family.
 * @return array<string,mixed>
 */
function fernlight_companion_theme_pattern_marker_descriptor( $slug, $family ) {
	$role = str_replace( 'fernlight/', '', $slug );

	return array(
		'name'       => sanitize_key( str_replace( '/', '-', $slug ) ),
		'slug'       => $slug,
		'family'     => $family,
		'role'       => $role,
		'comment'    => sprintf( 'fernlight:pattern slug="%s" family="%s" role="%s"', esc_attr( $slug ), esc_attr( $family ), esc_attr( $role ) ),
		'output_now' => false,
	);
}

/**
 * Return marker descriptors for all Fernlight patterns.
 *
 * @return array<string,array<string,mixed>>
 */
function fernlight_companion_theme_pattern_marker_descriptors() {
	$markers = array();

	foreach ( fernlight_companion_theme_pattern_ai_metadata() as $slug => $metadata ) {
		$markers[ $slug ] = isset( $metadata['marker'] ) && is_array( $metadata['marker'] ) ? $metadata['marker'] : array();
	}

	/**
	 * Filters pattern marker descriptors.
	 *
	 * @param array<string,array<string,mixed>> $markers Marker descriptors keyed by pattern slug.
	 */
	return apply_filters( 'fernlight_companion_theme_pattern_marker_descriptors', $markers );
}

/**
 * Return starter-site manifests owned by the base theme.
 *
 * @return array<string,array<string,mixed>>
 */
function fernlight_companion_theme_starter_site_manifests() {
	$manifests = array(
		'fernlight-writer' => array(
			'label'                => 'Fernlight Writer',
			'description'          => 'A complete calm editorial starter for one writer, essayist, or independent publisher.',
			'audience'             => array( 'writer', 'essayist', 'blogger', 'independent publisher' ),
			'design_intent'        => 'Start with a few purposeful pages, a restrained navigation plan, and a newsletter path.',
			'required_human_edits' => array(
				'Site title and tagline',
				'About-page biography',
				'Newsletter promise or alternate next step',
				'Resource recommendations',
				'Navigation labels',
			),
			'suggested_navigation' => array(
				'Home',
				'Start Here',
				'About',
				'Resources',
				'Newsletter',
			),
			'pages'                => array(
				array(
					'title'       => 'Home',
					'role'        => 'front-page',
					'patterns'    => array( 'fernlight/hero-editorial', 'fernlight/homepage-featured-trio', 'fernlight/section-reading-paths', 'fernlight/wow-newsletter-framed' ),
					'primary_cta' => 'Start reading',
				),
				array(
					'title'       => 'About',
					'role'        => 'trust',
					'patterns'    => array( 'fernlight/about-page' ),
					'primary_cta' => 'Continue to Start Here or subscribe',
				),
				array(
					'title'       => 'Start Here',
					'role'        => 'reader-orientation',
					'patterns'    => array( 'fernlight/wow-page-start-here' ),
					'primary_cta' => 'Choose a reading path',
				),
				array(
					'title'       => 'Newsletter',
					'role'        => 'email-capture',
					'patterns'    => array( 'fernlight/newsletter-hub-page' ),
					'primary_cta' => 'Subscribe',
				),
				array(
					'title'       => 'Resources',
					'role'        => 'resource-library',
					'patterns'    => array( 'fernlight/resources-page' ),
					'primary_cta' => 'Explore recommended resources',
				),
			),
		),
	);

	/**
	 * Filters Fernlight starter-site manifests.
	 *
	 * @param array<string,array<string,mixed>> $manifests Starter-site manifests.
	 */
	return apply_filters( 'fernlight_companion_theme_starter_site_manifests', $manifests );
}

/**
 * Return Fernlight's editorial design-system identity.
 *
 * @return array<string,mixed>
 */
function fernlight_companion_theme_editorial_system_manifest() {
	$manifest = array(
		'name'        => 'Fernlight',
		'positioning' => 'A calm editorial WordPress block theme for writers, essayists, bloggers, and independent publishers.',
		'principles'  => array(
			'Preserve the writer voice.',
			'Prefer fewer, clearer sections over decorative abundance.',
			'Use typography, spacing, and rhythm before effects.',
			'Keep calls to action gentle and specific.',
			'Make longform reading comfortable before adding conversion surfaces.',
		),
		'tone'        => array(
			'calm',
			'editorial',
			'observant',
			'plainspoken',
			'human',
		),
		'ai_guidance' => array(
			'Use Fernlight patterns to preserve editorial calm and layout consistency.',
			'Ask for or preserve the human point of view when personal writing is involved.',
			'Prefer draft pages, draft revisions, and reviewable changes.',
			'Do not invent testimonials, credentials, revenue, client names, dates, prices, or personal biography.',
			'Do not rewrite personal essays unless explicitly instructed.',
		),
		'separation'  => array(
			'theme'     => 'Passive design intent, pattern metadata, template intent, and presentation.',
			'companion' => 'Read-only site intelligence, dashboards, REST/Abilities discovery, and utilities.',
			'pro'       => 'Gated, reviewable, reversible write workflows.',
		),
	);

	/**
	 * Filters the Fernlight editorial system manifest.
	 *
	 * @param array<string,mixed> $manifest Editorial system manifest.
	 */
	return apply_filters( 'fernlight_companion_theme_editorial_system_manifest', $manifest );
}

/**
 * Return template intent metadata.
 *
 * @return array<string,array<string,mixed>>
 */
function fernlight_companion_theme_template_intent_metadata() {
	$templates = array(
		'front-page'           => array(
			'role'     => 'home',
			'intent'   => 'Let the user compose the homepage from patterns while preserving the site header and footer.',
			'use_when' => 'The site has a custom static front page.',
			'avoid'    => 'Do not assume every homepage is a marketing landing page.',
		),
		'home'                 => array(
			'role'     => 'blog-index',
			'intent'   => 'Present the latest posts in a readable editorial stream.',
			'use_when' => 'The latest posts page is active.',
		),
		'index'                => array(
			'role'     => 'fallback-index',
			'intent'   => 'Provide a stable editorial fallback when no more specific template matches.',
			'use_when' => 'WordPress falls through to the default index template.',
		),
		'single'               => array(
			'role'     => 'longform-reading',
			'intent'   => 'Prioritize post title, metadata, comfortable reading measure, and body rhythm.',
			'use_when' => 'A single post is being read.',
		),
		'page'                 => array(
			'role'     => 'editorial-page',
			'intent'   => 'Give standard pages a calm hero and readable body container.',
			'use_when' => 'A normal page needs Fernlight presentation chrome.',
		),
		'page-narrow'          => array(
			'role'     => 'narrow-reading-page',
			'intent'   => 'Use a longform reading measure for legal pages, disclosures, essays, and other prose-first pages.',
			'use_when' => 'A page is mostly prose and should read like an article without post metadata.',
		),
		'page-standard'        => array(
			'role'     => 'standard-content-page',
			'intent'   => 'Use a middle content measure for ordinary information pages that need more room than legal copy but less than a landing page.',
			'use_when' => 'A page mixes headings, prose, and a few small sections without becoming a full marketing layout.',
		),
		'page-wide'            => array(
			'role'     => 'wide-marketing-page',
			'intent'   => 'Use the wide Fernlight content measure for landing pages, card grids, heroes, and multiple visual bands.',
			'use_when' => 'A page has a hero, repeated bands, cards, products, or other marketing-style structures.',
		),
		'page-no-chrome'       => array(
			'role'     => 'blank-content',
			'intent'   => 'Let special pages own their layout without header/footer chrome.',
			'use_when' => 'A page needs a clean content canvas.',
		),
		'archive'              => array(
			'role'     => 'archive-browsing',
			'intent'   => 'Help readers browse a taxonomy, date, or post archive with cards and clear topic context.',
			'use_when' => 'A non-product archive is queried.',
		),
		'search'               => array(
			'role'     => 'search-discovery',
			'intent'   => 'Support recovery and discovery through query title, search form, and results.',
			'use_when' => 'A visitor searches the site.',
		),
		'404'                  => array(
			'role'     => 'recovery',
			'intent'   => 'Recover calmly from a missing page and point readers back into the site.',
			'use_when' => 'A URL cannot be found.',
		),
		'archive-product'      => array(
			'role'     => 'shop-browsing',
			'intent'   => 'Keep WooCommerce archives visually aligned with the editorial system.',
			'use_when' => 'WooCommerce product archives are active.',
		),
		'single-product'       => array(
			'role'     => 'product-reading',
			'intent'   => 'Present a product clearly without turning the whole theme into a commerce-first system.',
			'use_when' => 'A single WooCommerce product is viewed.',
		),
		'page-checkout'        => array(
			'role'     => 'checkout',
			'intent'   => 'Keep checkout content readable and minimally wrapped.',
			'use_when' => 'WooCommerce checkout content is displayed.',
		),
		'taxonomy-product_cat' => array(
			'role'     => 'product-category-browsing',
			'intent'   => 'Give product category archives topic context and a clear grid.',
			'use_when' => 'A WooCommerce product category is queried.',
		),
		'taxonomy-product_tag' => array(
			'role'     => 'product-tag-browsing',
			'intent'   => 'Give product tag archives topic context and a clear grid.',
			'use_when' => 'A WooCommerce product tag is queried.',
		),
	);

	/**
	 * Filters Fernlight template intent metadata.
	 *
	 * @param array<string,array<string,mixed>> $templates Template intent metadata.
	 */
	return apply_filters( 'fernlight_companion_theme_template_intent_metadata', $templates );
}

/**
 * Return design token descriptions.
 *
 * @return array<string,array<string,mixed>>
 */
function fernlight_companion_theme_design_token_descriptions() {
	$tokens = array(
		'color'      => array(
			'contrast'  => 'Primary readable text color.',
			'muted'     => 'Secondary text, metadata, and quiet supporting copy.',
			'cool-mid'  => 'Mid blue editorial tint for labels, card accents, and category surfaces.',
			'mist'      => 'Pale blue editorial tint for quiet category cards and soft dividers.',
			'accent'    => 'Small highlights, links, buttons, and intentional emphasis.',
			'surface'   => 'Calm content bands and card backgrounds.',
			'surface-2' => 'Secondary surface for subtle separation.',
			'on-invert' => 'Text used on dark or inverted backgrounds.',
			'base'      => 'Main page background.',
			'invert'    => 'Dark anchor background for inverted sections.',
		),
		'typography' => array(
			'cormorant' => 'Editorial serif for display headings and literary emphasis.',
			'dm-sans'   => 'Readable sans-serif for body copy, navigation, and UI-like labels.',
			'small'     => 'Metadata, captions, labels, and quiet utility text.',
			'body'      => 'Default longform reading size.',
			'medium'    => 'Decks, standfirsts, and important supporting copy.',
			'large'     => 'Large editorial callouts below heading scale.',
			'h3'        => 'Compact section and card headings.',
			'h2'        => 'Major section headings.',
			'h1'        => 'Primary page and post titles.',
		),
		'layout'     => array(
			'contentSize'  => 'Default 720px reading measure for longform posts.',
			'narrowPage'   => '640-720px page measure for legal, disclosure, and prose-first pages.',
			'standardPage' => '840-960px page measure for ordinary content pages.',
			'wideSize'     => '1140px wide editorial measure for richer homepage, archive, and feature sections.',
			'fullBand'     => 'Use alignfull groups with section spacing and constrained inner content.',
		),
		'blockStyle' => array(
			'core/group:fern-invert-section' => 'Dark editorial section with safe on-invert text pairing.',
			'core/group:fern-wide-section'   => 'Wide editorial section for native 1140px layouts.',
			'core/group:fern-category-card'  => 'Native category/card surface that accepts is-accent-* and is-<category> tint classes.',
			'core/group:fern-stat-card'      => 'Native statistic/value card with a large serif number and compact label.',
			'core/button:fern-primary'       => 'Filled pill button.',
			'core/button:fern-outline-light' => 'Light outline button for dark/inverted surfaces.',
			'core/button:fern-outline-dark'  => 'Dark outline button for light surfaces.',
			'core/button:fern-ghost'         => 'Text-link style button.',
		),
		'spacing'    => array(
			'2xs' => 'Tiny internal separation.',
			'xs'  => 'Tight related text rhythm.',
			's'   => 'Small component gaps.',
			'm'   => 'Default block rhythm.',
			'l'   => 'Section padding and comfortable column gaps.',
			'xl'  => 'Major section separation.',
			'2xl' => 'Hero and first-viewport breathing room.',
		),
	);

	/**
	 * Filters Fernlight design token descriptions.
	 *
	 * @param array<string,array<string,mixed>> $tokens Token descriptions.
	 */
	return apply_filters( 'fernlight_companion_theme_design_token_descriptions', $tokens );
}

/**
 * Return canonical prompt guidance snippets for downstream AI tools.
 *
 * @return array<string,string>
 */
function fernlight_companion_theme_prompt_guidance() {
	$guidance = array(
		'preserve_voice'      => 'Preserve the writer voice. Ask before rewriting personal essays or first-person reflection.',
		'use_patterns'        => 'Use Fernlight patterns as structure and keep section count restrained.',
		'draft_first'         => 'Prefer draft pages or draft revisions for any generated or reorganized content.',
		'verify_claims'       => 'Do not invent claims, credentials, testimonials, prices, dates, or third-party endorsements.',
		'gentle_cta'          => 'Use a specific next step without turning an editorial page into a generic funnel.',
		'respect_separation'  => 'The base theme is passive. Companion can expose context; Pro can create reviewable drafts.',
		'accessibility_first' => 'Keep headings semantic, link text meaningful, contrast readable, and motion optional.',
	);

	/**
	 * Filters canonical Fernlight prompt guidance snippets.
	 *
	 * @param array<string,string> $guidance Prompt guidance snippets.
	 */
	return apply_filters( 'fernlight_companion_theme_prompt_guidance', $guidance );
}

/**
 * Return the passive AI metadata hook registry.
 *
 * @return array<int,array<string,string>>
 */
function fernlight_companion_theme_ai_metadata_hook_registry() {
	$hooks = array(
		array(
			'hook'        => 'fernlight_companion_theme_pattern_families',
			'description' => 'Filter semantic pattern family definitions.',
		),
		array(
			'hook'        => 'fernlight_companion_theme_pattern_ai_metadata',
			'description' => 'Filter pattern intent, family, slots, and guidance metadata.',
		),
		array(
			'hook'        => 'fernlight_companion_theme_pattern_slot_definitions',
			'description' => 'Filter meaning-zone slots for high-value patterns.',
		),
		array(
			'hook'        => 'fernlight_companion_theme_pattern_marker_descriptors',
			'description' => 'Filter optional marker descriptors for migration/refactor tools.',
		),
		array(
			'hook'        => 'fernlight_companion_theme_starter_site_manifests',
			'description' => 'Filter passive starter-site manifests.',
		),
		array(
			'hook'        => 'fernlight_companion_theme_editorial_system_manifest',
			'description' => 'Filter Fernlight identity and design-system guidance.',
		),
		array(
			'hook'        => 'fernlight_companion_theme_template_intent_metadata',
			'description' => 'Filter template role and intent metadata.',
		),
		array(
			'hook'        => 'fernlight_companion_theme_design_token_descriptions',
			'description' => 'Filter design-token descriptions.',
		),
		array(
			'hook'        => 'fernlight_companion_theme_prompt_guidance',
			'description' => 'Filter canonical AI prompt guidance snippets.',
		),
	);

	/**
	 * Filters the passive Fernlight AI metadata hook registry.
	 *
	 * @param array<int,array<string,string>> $hooks Hook registry.
	 */
	return apply_filters( 'fernlight_companion_theme_ai_metadata_hook_registry', $hooks );
}
