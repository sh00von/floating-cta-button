=== Floating CTA Button ===
Contributors: antigravity
Donate link: https://example.com/donate
Tags: cta, floating button, whatsapp, call, contact
Requires at least: 5.0
Tested up to: 6.5
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A lightweight, premium, and hyper-optimized floating Call-to-Action (CTA) button supporting WhatsApp, Phone, Email, or custom links.

== Description ==

Floating CTA Button is an incredibly lightweight (under 15KB total footprint) and performance-focused WordPress micro-plugin. It injects a highly customizable floating CTA button on the bottom corner of your website, enabling visitors to connect with you instantly.

Key Features:
* **Zero External Dependencies:** Built using inline SVG icons, avoiding heavy font libraries (like FontAwesome) or bulky icon packages.
* **Fully Responsive:** Options to show the button on mobile devices only, controlled via pure CSS media queries (zero JS overhead).
* **Interactive Animations:** Select from premium, smooth entrance/hover animations (Continuous Pulse, Continuous Wiggle, Continuous Scale-up, or static).
* **Highly Customizable:** Customize the platform (WhatsApp, Phone call, Email, Custom URL), button colors (with native WordPress color picker), offsets, and positions.
* **Native Admin Integration:** Conforms perfectly with the standard WordPress settings page styling and integrates natively with the WP Options and Settings APIs.

== Installation ==

1. Upload the `floating-cta-button` folder to the `/wp-content/plugins/` directory, or install the plugin directly through the WordPress plugins screen.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Navigate to **Settings -> Floating CTA** to configure your button's contact value, styling, offsets, and options.

== Frequently Asked Questions ==

= Does this plugin affect site speed? =
No. The plugin has an footprint of under 15KB, loads a tiny CSS file conditionally (only if a contact value is set), uses native CSS variables and animations, and embeds SVG icons inline, making it extremely fast.

= Can I hide the button on desktop? =
Yes! In the settings page, check the "Mobile Only" checkbox, and the button will automatically be hidden on screens wider than 767px using responsive CSS media queries.

= What format should I use for the WhatsApp phone number? =
Please enter the phone number in international format (e.g. 15551234567) without any plus signs, hyphens, leading zeroes, or spaces.

== Screenshots ==

1. The clean and native Floating CTA settings panel in the WordPress dashboard.
2. The beautiful floating CTA button rendered on the frontend with custom brand color.

== Changelog ==

= 1.0.0 =
* Initial release. Fully functional floating CTA button with Settings API and CSS-only animations.
