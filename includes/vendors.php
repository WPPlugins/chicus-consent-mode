<?php
/**
 * Known vendor database.
 *
 * mode:
 *   'consent_mode' => loads always, respects Google Consent Mode v2 (never blocked)
 *   'api'          => loads always, plugin sends the vendor's own consent API signals
 *   'block'        => blocked (type="text/plain") until the category is granted
 *
 * match: substrings searched in script src (src) or inline script body (inline).
 * cookies: cookie names (prefix match when ending with *) used by the scanner / cookie table.
 *
 * @package SF_Consent
 */

defined( 'ABSPATH' ) || exit;

function frcm_vendors() {
	$v = array(
		'google_tag'   => array(
			'name'     => 'Google Tag Manager / Google tag (gtag.js)',
			'category' => 'statistics',
			'mode'     => 'consent_mode',
			'src'      => array( 'googletagmanager.com/gtm.js', 'googletagmanager.com/gtag/js', '/gtm.js?id=', '/gtag/js?id=' ),
			'inline'   => array( 'googletagmanager.com/gtm.js', "gtag('config'", 'gtag("config"' ),
			'cookies'  => array(
				'_ga'      => 'Google Analytics – distinguishes users (2 years).',
				'_ga_*'    => 'Google Analytics – session state (2 years).',
				'_gid'     => 'Google Analytics – distinguishes users (24 hours).',
			),
			'domains'  => array( 'googletagmanager.com', 'google-analytics.com' ),
		),
		'google_ads'   => array(
			'name'     => 'Google Ads (conversion tracking, remarketing)',
			'category' => 'marketing',
			'mode'     => 'consent_mode',
			'src'      => array( 'googleadservices.com/pagead/conversion' ),
			'inline'   => array(),
			'cookies'  => array(
				'_gcl_au'  => 'Google Ads – conversion measurement (90 days).',
				'_gcl_aw'  => 'Google Ads – stores the ad click ID (90 days).',
				'_gcl_gb'  => 'Google Ads – stores the ad click ID (90 days).',
				'_gcl_ls'  => 'Google Ads – conversion linker (90 days).',
				'_gcl_dc'  => 'Google Ads – click ID (90 days).',
				'FPGCLAW'  => 'Google tag gateway – ad click ID (90 days).',
				'IDE'      => 'Google DoubleClick – ad personalisation (13 months).',
				'test_cookie' => 'Google DoubleClick – checks if cookies are allowed (15 minutes).',
			),
			'domains'  => array( 'googleadservices.com', 'doubleclick.net', 'google.com/pagead', 'google.com/ccm', 'google.ro/pagead' ),
		),
		'meta'         => array(
			'name'     => 'Meta Pixel (Facebook / Instagram)',
			'category' => 'marketing',
			'mode'     => 'block',
			'src'      => array( 'connect.facebook.net' ),
			'inline'   => array( 'fbq(', 'connect.facebook.net', 'fbevents.js', 'fb_pxl_code' ),
			'cookies'  => array(
				'_fbp' => 'Meta – identifies browsers for ad delivery and measurement (90 days).',
				'_fbc' => 'Meta – stores the last ad click (90 days).',
			),
			'domains'  => array( 'facebook.net', 'facebook.com' ),
		),
		'tiktok'       => array(
			'name'     => 'TikTok Pixel',
			'category' => 'marketing',
			'mode'     => 'block',
			'src'      => array( 'analytics.tiktok.com' ),
			'inline'   => array( 'analytics.tiktok.com', 'ttq.load', 'TiktokAnalyticsObject' ),
			'cookies'  => array(
				'_ttp'    => 'TikTok – measures and improves ad performance (13 months).',
				'_tt_enable_cookie' => 'TikTok – checks whether cookies can be set (13 months).',
				'ttcsid*' => 'TikTok – session (13 months).',
			),
			'domains'  => array( 'tiktok.com', 'tiktokw.us' ),
		),
		'clarity'      => array(
			'name'     => 'Microsoft Clarity',
			'category' => 'statistics',
			'mode'     => 'api',
			'src'      => array( 'clarity.ms/tag' ),
			'inline'   => array( 'clarity.ms/tag', '"clarity", "script"', "'clarity', 'script'" ),
			'cookies'  => array(
				'_clck' => 'Microsoft Clarity – persists the Clarity user ID (1 year).',
				'_clsk' => 'Microsoft Clarity – connects page views into one session (1 day).',
				'CLID'  => 'Microsoft Clarity – identifies the first visit (1 year).',
				'MUID'  => 'Microsoft – identifies unique browsers (1 year).',
			),
			'domains'  => array( 'clarity.ms' ),
		),
		'hotjar'       => array(
			'name'     => 'Hotjar',
			'category' => 'statistics',
			'mode'     => 'block',
			'src'      => array( 'static.hotjar.com', 'script.hotjar.com' ),
			'inline'   => array( 'static.hotjar.com', '_hjSettings', 'hotjar.com' ),
			'cookies'  => array(
				'_hjSessionUser_*' => 'Hotjar – user ID (1 year).',
				'_hjSession_*'     => 'Hotjar – current session (30 minutes).',
				'_hj*'             => 'Hotjar – behaviour analytics.',
			),
			'domains'  => array( 'hotjar.com', 'hotjar.io' ),
		),
		'bing'         => array(
			'name'     => 'Microsoft Advertising (UET)',
			'category' => 'marketing',
			'mode'     => 'block',
			'src'      => array( 'bat.bing.com' ),
			'inline'   => array( 'bat.bing.com', 'uetq' ),
			'cookies'  => array(
				'_uetsid' => 'Microsoft Ads – session (1 day).',
				'_uetvid' => 'Microsoft Ads – visitor (13 months).',
			),
			'domains'  => array( 'bat.bing.com' ),
		),
		'linkedin'     => array(
			'name'     => 'LinkedIn Insight Tag',
			'category' => 'marketing',
			'mode'     => 'block',
			'src'      => array( 'snap.licdn.com' ),
			'inline'   => array( 'snap.licdn.com', '_linkedin_partner_id' ),
			'cookies'  => array( 'li_*' => 'LinkedIn – advertising.', 'bcookie' => 'LinkedIn – browser ID.' ),
			'domains'  => array( 'licdn.com', 'linkedin.com' ),
		),
		'pinterest'    => array(
			'name'     => 'Pinterest Tag',
			'category' => 'marketing',
			'mode'     => 'block',
			'src'      => array( 's.pinimg.com/ct' ),
			'inline'   => array( 'pintrk(' ),
			'cookies'  => array( '_pin_unauth' => 'Pinterest – advertising (1 year).' ),
			'domains'  => array( 'pinimg.com', 'pinterest.com' ),
		),
		'snapchat'     => array(
			'name'     => 'Snap Pixel',
			'category' => 'marketing',
			'mode'     => 'block',
			'src'      => array( 'sc-static.net' ),
			'inline'   => array( 'snaptr(' ),
			'cookies'  => array( '_scid' => 'Snapchat – advertising (13 months).' ),
			'domains'  => array( 'sc-static.net', 'snapchat.com' ),
		),
		'zoho_salesiq' => array(
			'name'     => 'Zoho SalesIQ (live chat)',
			'category' => 'preferences',
			'mode'     => 'block',
			'src'      => array( 'salesiq.zoho', 'salesiq.zohopublic' ),
			'inline'   => array( '$zoho.salesiq', 'salesiq.zoho' ),
			'cookies'  => array( 'zsiq*' => 'Zoho SalesIQ – chat session.', 'ZohoMarkRef' => 'Zoho – referrer.', 'ZohoMarkSrc' => 'Zoho – source.' ),
			'domains'  => array( 'salesiq.zoho', 'salesiq.zohopublic', 'zohopublic.eu', 'zohopublic.com', 'zohocdn.com' ),
		),
		'zoho_crm'     => array(
			'name'     => 'Zoho CRM web form tracking (zcga.js – GCLID / UTM)',
			'category' => 'marketing',
			'mode'     => 'block',
			'src'      => array( 'crm.zoho.eu/crm/javascript/zcga.js', 'crm.zoho.com/crm/javascript/zcga.js', 'zcga.js' ),
			'inline'   => array( 'zcga.js', 'zf_gclid' ),
			'cookies'  => array( 'zf_gclid' => 'Zoho CRM – stores the Google Ads click ID for lead attribution.', 'gclid' => 'Zoho CRM – stores the Google Ads click ID for lead attribution.' ),
			'domains'  => array( 'crm.zoho.eu', 'crm.zoho.com' ),
		),
		'ahrefs'       => array(
			'name'     => 'Ahrefs Web Analytics',
			'category' => 'statistics',
			'mode'     => 'block',
			'src'      => array( 'analytics.ahrefs.com' ),
			'inline'   => array( 'analytics.ahrefs.com' ),
			'cookies'  => array(),
			'domains'  => array( 'ahrefs.com' ),
		),
		'leadfeeder'   => array(
			'name'     => 'Leadfeeder / Dealfront',
			'category' => 'marketing',
			'mode'     => 'block',
			'src'      => array( 'lftracker', 'leadfeeder', 'sc.lfeeder.com' ),
			'inline'   => array( 'lftracker', 'ldfdr' ),
			'cookies'  => array( '_lfa' => 'Leadfeeder – visitor (2 years).' ),
			'domains'  => array( 'lfeeder.com', 'leadfeeder.com' ),
		),
		'youtube'      => array(
			'name'     => 'YouTube embeds',
			'category' => 'marketing',
			'mode'     => 'block',
			'src'      => array(),
			'inline'   => array(),
			'iframe'   => array( 'youtube.com/embed', 'youtube-nocookie.com/embed', 'youtu.be' ),
			'cookies'  => array( 'VISITOR_INFO1_LIVE' => 'YouTube – bandwidth estimate (6 months).', 'YSC' => 'YouTube – session.' ),
			'domains'  => array( 'youtube.com', 'ytimg.com', 'youtube-nocookie.com' ),
		),
		'vimeo'        => array(
			'name'     => 'Vimeo embeds',
			'category' => 'statistics',
			'mode'     => 'block',
			'src'      => array(),
			'inline'   => array(),
			'iframe'   => array( 'player.vimeo.com' ),
			'cookies'  => array( 'vuid' => 'Vimeo – analytics (2 years).' ),
			'domains'  => array( 'vimeo.com' ),
		),
		'gmaps'        => array(
			'name'     => 'Google Maps embeds',
			'category' => 'preferences',
			'mode'     => 'block',
			'src'      => array(),
			'inline'   => array(),
			'iframe'   => array( 'google.com/maps', 'maps.google.' ),
			'cookies'  => array(),
			'domains'  => array( 'maps.google.com', 'maps.googleapis.com' ),
		),
		'recaptcha'    => array(
			'name'     => 'Google reCAPTCHA (spam protection)',
			'category' => 'necessary',
			'mode'     => 'consent_mode',
			'src'      => array( '/recaptcha/' ),
			'inline'   => array(),
			'cookies'  => array( '_GRECAPTCHA' => 'Google reCAPTCHA – spam protection (6 months).' ),
			'domains'  => array( '/recaptcha/' ),
		),
		'woocommerce'  => array(
			'name'     => 'WooCommerce',
			'category' => 'necessary',
			'mode'     => 'consent_mode',
			'src'      => array(),
			'inline'   => array(),
			'cookies'  => array(
				'woocommerce_*'     => 'WooCommerce – cart and session.',
				'wp_woocommerce_session_*' => 'WooCommerce – customer session (2 days).',
				'sbjs_*'            => 'WooCommerce order attribution – traffic source of the order.',
			),
			'domains'  => array(),
		),
		'wordpress'    => array(
			'name'     => 'WordPress',
			'category' => 'necessary',
			'mode'     => 'consent_mode',
			'src'      => array(),
			'inline'   => array(),
			'cookies'  => array( 'wordpress_*' => 'WordPress – login (session).', 'wp-settings-*' => 'WordPress – admin preferences.', 'frcm_consent' => 'Stores your cookie choices (12 months).' ),
			'domains'  => array(),
		),
		'cookiebot'    => array(
			'name'     => 'Cookiebot (replaced by this plugin)',
			'category' => 'necessary',
			'mode'     => 'remove',
			'src'      => array( 'consent.cookiebot.com', 'consentcdn.cookiebot.com' ),
			'inline'   => array( 'Cookiebot', 'CookieConsent' ),
			'cookies'  => array( 'CookieConsent' => 'Cookiebot – previous consent tool.' ),
			'domains'  => array( 'cookiebot.com' ),
		),
	);
	return apply_filters( 'frcm_vendors', $v );
}
