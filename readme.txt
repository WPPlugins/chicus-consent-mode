=== Chicus Consent Mode ===
Contributors: chicusro
Donate link: https://buymeacoffee.com/chicusgames
Tags: consent mode v2, cookie consent, cookie banner, gdpr, google consent mode
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Free cookie banner for Google Consent Mode v2: script blocking, consent log and cookie scanner. No external service. Made by chicus.ro.

== Description ==

Chicus Consent Mode is a free, self-hosted alternative to paid consent platforms. It runs entirely on your WordPress site: no account, no subscription, no data sent to a third party.

It was built by [chicus.ro](https://chicus.ro), a conversion tracking consultant, for advertisers who need Google Ads, GA4, Meta and the other pixels to keep measuring correctly under GDPR, and released for free to the WordPress community.

= Why another consent plugin? =

Most consent plugins are built for publishers or lock key features behind a paid plan. Chicus Consent Mode is built for advertisers who run Google Ads, GA4, Meta, TikTok and Clarity and need conversions to keep working:

* Google Consent Mode v2 in advanced mode, set before any tag (including GTM) and restored from the stored choice on every page, so cookieless pings and conversion modelling keep working when visitors refuse.
* Known pixels (Meta, TikTok, Hotjar, LinkedIn, Bing, Pinterest, Snap and more) are blocked automatically, with no tagging work, and run in order once their category is accepted.
* Microsoft Clarity gets its own consent signal instead of being blocked, so session recordings keep working.
* Cookiebot-compatible dataLayer events, so existing GTM triggers keep working when you switch.
* Consent log, cookie scanner and cookie table included. Everything is free: no paid tier, no limits, no account.

= Features =
* Google Consent Mode v2 (advanced): defaults to denied before any tag, restores stored choices synchronously, url_passthrough and ads_data_redaction. Enhanced conversions work when Marketing is accepted (ad_user_data = granted).
* Blocks non-Google vendors until consent (Meta, TikTok, Hotjar, LinkedIn, Microsoft Ads, Pinterest, Snap, Zoho, Leadfeeder, Ahrefs, YouTube/Vimeo/Maps embeds). Microsoft Clarity receives its consent API signal.
* Exemptions: patterns, WordPress script handles or data-frcm="exempt" – with a required reason and warnings for tracking vendors.
* Consent log (proof of consent) with anonymised IP, CSV export, statistics.
* Cookie scanner + [frcm_cookie_table] shortcode, [frcm_settings_link] shortcode, floating settings button.
* Built-in texts: English, Romanian, German, Ukrainian (editable).
* Test mode (?frcm_test=1) to run next to another CMP before switching.
* Cookiebot-compatible dataLayer events, removes Cookiebot code when active.
* Cache friendly (same HTML for every visitor; LiteSpeed, WP Rocket, Cloudflare).


== Frequently Asked Questions ==

= Is this a Google-certified CMP? =
No. Google requires a certified CMP only for publishers showing Google ads (AdSense, Ad Manager, AdMob) in the EEA, UK and Switzerland. Advertisers and sites that only measure (Google Ads, GA4) can use any consent banner that sends Consent Mode signals, like this one.

= Does it work with Google Tag Manager? =
Yes. Consent Mode defaults are set before GTM loads and updated on every choice. Tags of other vendors fired inside GTM need "Additional consent checks" in GTM (Meta, TikTok → ad_storage; Hotjar → analytics_storage). Cookiebot-compatible dataLayer events are pushed so existing triggers keep working.

= Can some scripts run without consent? =
Yes, in Settings → Chicus Consent Mode → Scripts: exemptions (pattern | reason), WordPress script handles, the data-frcm="exempt" attribute, or set a known service to "Necessary". Use this only where you have assessed it is allowed.

= Are server-side events controlled? =
No. Events sent from your server (for example Meta Conversions API from another plugin) are not controlled by a browser banner.

= Does it work with caching? =
Yes. Every visitor gets the same HTML; the choice is applied in the browser. Tested with LiteSpeed Cache and Cloudflare.

== Installation ==

1. Upload the plugin and activate it.
2. Go to Settings → Chicus Consent Mode, set your cookie policy URL and colors. Keep Mode = Test while another consent tool is still active and check pages with ?frcm_test=1.
3. Run the cookie scanner (Cookies tab) and put [frcm_cookie_table] on your cookie policy page.
4. Switch Mode to Live, deactivate the old consent tool and purge all caches.

== Changelog ==
= 1.0.5 =
* Consent log rate limit uses fixed 10-minute windows, so accepted requests never extend the counter.

= 1.0.4 =
* Uses the WordPress 6.9 template enhancement output buffer; banner CSS and JS are enqueued.
* Consent log rate limit no longer trusts forwarded IP headers or the user agent, and uses fixed 10-minute windows (filters frcm_rate_limit_per_ip, frcm_rate_limit_site).
* Banner texts follow the page language (<html lang>), so proxy-translated pages show the matching banner.
= 1.0.3 =
* Scripts tagged for Cookiebot manual blocking (data-cookieconsent) keep working after switching.
= 1.0.2 =
* Microsoft UET (Bing Ads) consent mode: default denied, updated with the Marketing choice.
= 1.0.1 =
* Optional implied consent on interaction (off by default).
= 1.0.0 =
* First public release.
