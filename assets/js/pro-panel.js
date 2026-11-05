( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.plugins || ! wp.element || ! wp.components || ! wp.editSite ) {
		return;
	}

	const dismissedKey  = 'fernlightProPanelDismissed';
	const panelConfig   = window.fernlightProPanel || {};
	const currentLabel  = panelConfig.currentLabel || '';
	const supportUrl    = panelConfig.supportUrl || 'https://fernlighttheme.com/support?source=admin-controlboard';
	const i18n          = panelConfig.i18n || {};
	const canDismissPanel = ( function () {
		try {
			if ( ! window.localStorage ) {
				return false;
			}
			window.localStorage.setItem( 'fernlightProPanelDismissedTest', '1' );
			window.localStorage.removeItem( 'fernlightProPanelDismissedTest' );
			return true;
		} catch {
			return false;
		}
	}() );

	// The CTA (label, url, icon, variant, support-link) is computed server-side by
	// the theme's Pro bridge, so this panel holds no tier names or upgrade copy.
	const cta            = panelConfig.cta || {};
	const upgradeLabel   = cta.label || '';
	const ctaUrl         = cta.url || 'https://fernlighttheme.com/pricing?source=admin-controlboard';
	const ctaVariant     = cta.variant || 'primary';
	const ctaIcon        = cta.icon || 'dashicons-arrow-up-alt2';
	const hasSupportButton = !! cta.showSupport;

	if ( canDismissPanel && window.localStorage.getItem( dismissedKey ) ) {
		return;
	}

	const createElement  = wp.element.createElement;
	const useState       = wp.element.useState;
	const Button         = wp.components.Button;
	const PanelBody      = wp.components.PanelBody;
	const PluginSidebar  = wp.editSite.PluginSidebar;
	const registerPlugin = wp.plugins.registerPlugin;

	const chipNodes = [
		createElement(
			'span',
			{ className: 'fernlight-pro-panel-chip fernlight-pro-panel-chip--ok' },
			createElement( 'span', { className: 'dashicons dashicons-admin-users' } ),
			( i18n.chipCurrent || '' ).replace( '%s', currentLabel )
		),
	];

	// When an upgrade path exists (support link shown), surface the bridge-supplied
	// CTA label as a second chip. Top tier hides both the chip and the support link.
	if ( hasSupportButton && upgradeLabel ) {
		chipNodes.push(
			createElement(
				'span',
				{ className: 'fernlight-pro-panel-chip fernlight-pro-panel-chip--upgrade' },
				createElement( 'span', { className: 'dashicons dashicons-arrow-up-alt' } ),
				upgradeLabel
			)
		);
	}

	registerPlugin( 'fernlight-pro-panel', {
		render: function () {
			const [ isDismissed, setIsDismissed ] = useState( false );

			if ( isDismissed ) {
				return null;
			}

			return createElement(
				PluginSidebar,
				{
					name: 'fernlight-pro',
					title: i18n.panelTitle || '',
					icon: 'star-filled',
				},
				createElement(
					PanelBody,
					{ title: i18n.panelTitle || '', initialOpen: true },
					createElement(
						'p',
						{},
						( i18n.panelIntro || '' )
					),
					createElement(
						'div',
						{ className: 'fernlight-pro-panel-chip-row' },
						chipNodes
					),
					createElement(
						'ul',
						{ className: 'fernlight-pro-panel-list' },
						createElement( 'li', {}, ( i18n.featureDisplayRules || '' ) ),
						createElement( 'li', {}, ( i18n.featureHeaderFooter || '' ) ),
						createElement( 'li', {}, ( i18n.featurePatterns || '' ) ),
						createElement( 'li', {}, ( i18n.featureAbilities || '' ) )
					),
					createElement(
						Button,
						{
							variant: 'secondary',
							onClick: function () {
								if ( canDismissPanel ) {
									window.localStorage.setItem( dismissedKey, '1' );
								}
								setIsDismissed( true );
							},
						},
						( i18n.hidePanel || '' )
					),
					createElement(
						'div',
						{ className: 'fernlight-pro-panel-actions' },
						createElement(
							Button,
							{
								href: ctaUrl,
								variant: ctaVariant,
								target: '_blank',
								rel: 'noopener noreferrer',
								className: 'fernlight-pro-panel-button',
							},
							createElement(
								'span',
								{ className: 'dashicons ' + ctaIcon }
							),
							upgradeLabel
						),
						hasSupportButton ? createElement(
							Button,
							{
								href: supportUrl,
								variant: 'secondary',
								target: '_blank',
								rel: 'noopener noreferrer',
								className: 'fernlight-pro-panel-button',
							},
							createElement(
								'span',
								{ className: 'dashicons dashicons-sos' }
							),
							( i18n.getSupport || '' )
						) : null
					)
				)
			);
		},
	} );
}( window.wp ) );
