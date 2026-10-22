# Floating CTA Button — WordPress Plugin for a Floating Call-to-Action Button (WhatsApp, Phone, Email & Custom Links)

A lightweight, performance-focused **WordPress plugin** written in PHP that adds a fully customizable **floating call-to-action (CTA) button** to your website. Visitors can reach you instantly via **WhatsApp chat, phone call, email, or any custom URL** — the button stays visible as they scroll, turning more visitors into customers and leads.

Version **2.0.0** ships a modern tabbed admin panel with a **real-time live preview**: every setting you change is reflected instantly before you save. The whole plugin has a footprint under 15 KB with **zero external dependencies** — no FontAwesome, no icon libraries, just inline SVG icons.

## Features

- **4 platform types** — WhatsApp Chat, Phone Call, Email, or Custom URL
- **Live preview admin UI** — tabbed settings panel (**Settings → Floating CTA**) with a real-time preview, no page reloads
- **Button size control** — slider to set the button size from 40px to 90px
- **Appearance delay** — optionally show the button after a set number of seconds (0–30s)
- **Label visibility modes** — always visible, show on hover only, or completely hidden
- **Page exclusions** — hide the button on specific posts/pages by ID
- **Custom mobile breakpoint** — mobile-only mode with an adjustable hide threshold (default 768px)
- **4 animation styles** — Pulse, Wiggle, Scale-up, or Static
- **Accessible** — auto-generated ARIA labels for screen readers
- **Performance-first** — CSS loads conditionally only when a contact value is configured; no JavaScript on the front end (except a tiny optional inline script for the appearance delay)

## Tech Stack

- PHP 7.4+
- WordPress 5.0+ (tested up to 7.0)
- WordPress plugin API — single main plugin file (`floating-cta-button.php`) plus bundled assets
- License: GPLv2 or later

## Getting Started

### Installation

1. Download or clone this repository:

   ```bash
   git clone https://github.com/sh00von/floating-cta-button.git
   ```

2. Upload the `floating-cta-button` folder to `/wp-content/plugins/`, or zip it and install via **WordPress Admin → Plugins → Add New → Upload Plugin**.
3. Activate **Floating CTA Button** through the **Plugins** screen.
4. Go to **Settings → Floating CTA** to configure your button.

## Usage

1. Select your platform (WhatsApp, Phone, Email, or Custom URL).
2. Enter your contact value or URL — for WhatsApp, use international format with no plus signs, hyphens, or spaces (e.g. `15551234567`).
3. Customize colors, size, animation, position, and visibility in the tabbed panel.
4. Watch the live preview update in real time, then click **Save Settings**.

The floating button then appears on your site's front end and stays in view while visitors scroll.

---

⭐ If this plugin helps your WordPress site convert better, please star the repo. Bug reports and contributions are welcome!
