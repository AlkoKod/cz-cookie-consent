=== PunkCookies – Cookies Consent Manager ===
Contributors: innovativebusiness
Tags: cookie consent, gdpr, google consent mode, gtm, multisite
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Cookie consent banner with Google Consent Mode v2, consent logging, multisite support and GTM4WP compatibility.

== Description ==

Author: Aleš Sýkora / Punkweb.cz — https://punkweb.cz/

PunkCookies is a cookie consent plugin built on the Orestbida CookieConsent v3 and iframemanager libraries.

* Google Consent Mode v2: default state printed at wp_head priority 0, before any GTM output; stored consent re-applied synchronously for returning visitors.
* GTM4WP compatible (1.x and 2.x) - the plugin suppresses/aligns GTM4WP's own consent default block.
* All marketing/analytics tags are managed in Google Tag Manager; the plugin only manages consent state, dataLayer events and iframe blocking.
* Consent logging into a custom database table (works on multisite with a single global table scoped by blog_id). No raw IP addresses are stored - only salted hashes.
* Categories: necessary (always on), functional, preferences, analytics, marketing.
* Built-in service database: Google (GTM, GA4, Ads, Conversion Linker, Fonts, YouTube, Maps, reCAPTCHA), Vimeo, Meta (Pixel, Ads, Facebook/Instagram embeds), Seznam.cz (Sklik, retargeting, Zbozi.cz), LinkedIn, TikTok, Hotjar, Microsoft Clarity, Heureka.
* Iframe blocking with placeholders (YouTube, Vimeo, Google Maps, Facebook, Instagram) including automatic wrapping of embeds in content.
* Updates straight from GitHub Releases through the regular WordPress update screen.
* Multilingual texts editable in admin (Czech + English shipped, more languages can be added; WPML/Polylang compatible via locale).
* Consent log admin with filtering, CSV export and purging; network-wide log on multisite.
* REST endpoint with strict validation and rate limiting.
* [czcc_preferences] shortcode (link or button style) to reopen the consent preferences at any time; any element with data-cc="show-preferencesModal" works too.

Legal note: this plugin is a technical tool and does not by itself guarantee GDPR/ePrivacy compliance. Have the final texts and configuration reviewed by a lawyer.

== Installation ==

1. Upload the plugin folder to /wp-content/plugins/ and activate it (per-site or network-wide).
2. Go to Settings -> Cookie Consent and configure texts, services and iframe rules.
3. Configure consent checks in Google Tag Manager (see docs/gtm-setup.md in the plugin folder).

== Frequently Asked Questions ==

= Does it work without GTM4WP? =

Yes. The plugin manages Consent Mode and the dataLayer regardless of how GTM is inserted. GTM must then be inserted by other means.

= Where are consents stored? =

In a custom global table (base_prefix + czcc_consents) with a blog_id column. IP addresses and user agents are stored only as salted SHA-256 hashes.

== Changelog ==

= 1.5.2 =
* Fix: the banner font option "Inherit from website" had no effect and the banner stayed in the system font. The plugin set the CSS variable --cc-font-family to "inherit", which on a custom property means "take the variable from the parent", not "inherit the font". The font-family is now set directly.
* The banner font setting (inherit / custom) now also applies to the iframe placeholders.

= 1.5.1 =
* Fix: Microsoft Defender flagged assets/js/admin.js (a few lines of admin UI glue, unchanged since 1.4.2) as Trojan:Script/Wacatac.H!ml, a machine-learning false positive that blocked downloading the plugin zip on Windows. The helpers are now printed inline; the standalone file is gone.

= 1.5.0 =
* New: updates from GitHub Releases. New versions appear on the regular WordPress update screen (Update URI header + built-in updater). Sites running 1.4.x need one last manual update to 1.5.0.
* New: Vimeo iframe service (category "functional" by default). Note: Vimeo embeds are now blocked until consent on existing sites too; disable the rule under Iframe blocking if you do not want that.
* New: Tools tab warns when PHP receives visitors from a private/local address (reverse proxy not passing the real IP).
* New: service counter label in the preferences modal is translatable (text key service_counter), with an optional third plural form for 5+ ("služba|služby|služeb").
* Fix: consent records were dropped (HTTP 429) when many visitors shared one IP address (reverse proxy, office or carrier NAT). The rate limit is now 20 requests / 10 min per visitor (IP + consent id) plus 300 / 10 min per IP (filter czcc_rate_limit_ip_max), with a fixed window instead of one that restarted on every request.
* Fix: YouTube embeds lost their query string (start time, rel, playlist); embed/videoseries?list=... playlists were broken. Parameters are now passed via data-params and the iframe title via data-title.
* Fix: the [czcc_preferences] shortcode and iframe wrapping did not work in content rendered through admin-ajax.php.
* Fix: the banner and iframe placeholders no longer load inside page builder canvases (Bricks, Elementor, Oxygen, Beaver Builder, Divi, Breakdance) and the Customizer preview (filter czcc_is_builder_context).
* Fix: a malformed consent cookie could stop the head script before the cookie_consent_default dataLayer event.
* Fix: logged-in users on cached pages (stale REST nonce, HTTP 403) were not logged; the request is retried anonymously.
* Fix: PHP 8.4+ deprecation notice in the CSV export (fputcsv without the escape argument).
* Updated: Orestbida CookieConsent 3.1.0 -> 3.3.1.
* Dev: PHPCS ruleset (WordPress Coding Standards + PHPCompatibilityWP), code style cleanup, CI and release workflows, regenerated .pot template.

= 1.4.3 =
* Align author attribution with PunkAds: Aleš Sýkora / Punkweb.cz.

= 1.4.2 =
* Use the full product name PunkCookies – Cookies Consent Manager.

= 1.4.1 =
* Rename the display name to PunkCookies; preserve existing plugin identifiers and settings.
* Add an optional OpenAI Ads marketing service preset with Czech and English descriptions and PunkAds integration instructions.

= 1.4.0 =
* New Design tab: banner theme (light / dark / auto via prefers-color-scheme), 13 curated banner colors with WordPress color pickers (background, text, links, buttons incl. hover, toggles, overlay) and banner font (library default / inherit from website / custom font stack).
* Custom colors are output as CSS variable overrides and win in both light and dark mode; empty values keep the theme defaults.

= 1.3.1 =
* Fix: Google Maps iframes using the old-style embed URL (maps.google.com/maps?...&output=embed, e.g. the Bricks builder Map element without API key) were not blocked before consent. All three Google Maps embed URL formats are now matched.
* Fix: content rendered by the Bricks builder bypasses the_content, so iframes were never wrapped there; the plugin now also filters bricks/frontend/render_element.
* The google-maps embed template is now https://www.google.com/maps{data-id}; legacy manual markup with a bare pb value in data-id keeps working (normalized in JS).

= 1.3.0 =
* Redesigned admin UI: branded header, card-based settings layout, toggle switches, clearer field grouping.
* Consent log now shows a stats overview (total, last 30 days, accept/reject/custom/update counts) on both site and network screens.
* Texts tab: languages are collapsible sections instead of one long page.
* Network mode selector redesigned as option cards.

= 1.2.0 =
* The [czcc_preferences] shortcode now supports style="button" (neutral themable button look), a class attribute for theme button classes and a customizable text attribute.

= 1.1.0 =
* Network-wide configuration on multisite: new Network Admin -> Settings -> Cookie Consent page.
* Two network modes: "Network defaults" (sites inherit until they save their own configuration, with one-click reset back) and "Enforce" (network settings apply everywhere, per-site settings are locked).
* Tools tab now shows the network mode and whether the site inherits or overrides.

= 1.0.0 =
* Initial release.
