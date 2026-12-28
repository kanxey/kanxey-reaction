=== Kanxey Reaction ===
Contributors: kanxey
Tags: reactions, emoji, nepali, bilingual, post reactions, feedback, lightweight
Requires at least: 5.5
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Ultra-lightweight, zero-jQuery WordPress post reaction plugin with bilingual English & Nepali support, customizable labels, colors, visual presets, and real-time AJAX stats.

== Description ==

**Kanxey Reaction** lets readers express how your blog posts or news articles made them feel with a single click—featuring crisp inline SVG emojis (**Happy, Sad, Surprised, Excited, Angry** / **खुसी, दुःखी, अचम्मित, उत्साहित, आक्रोशित**) and real-time AJAX counts & percentages.

= Key Features =
* **Bilingual Support (English, Nepali & Auto-Detect):** Switch between English and Nepali from Settings, or enable Auto-Detect for bilingual `/ne/` websites.
* **Custom Labels & Toggleable Buttons:** Edit the heading, thank-you message, and each reaction label—or enable/disable specific emojis.
* **Full Color & Preset Controls:** Customize box background, button background, hover & active colors, accent color, text color, corner radius, and choose from 3 built-in styles (Clean Modern, Neo-Brutalism, Minimal).
* **Live Admin Preview:** Preview every color, label, and language change in real time inside Settings -> Kanxey Reaction.
* **Zero Bloat & High Speed:** Pure Vanilla JS (no jQuery), inline SVG artwork, conditional asset loading (only loads on pages where reactions appear), and built-in per-IP AJAX spam throttling.
* **Flexible Placement & Shortcode:** Auto-display below content, above content, or both—or insert anywhere using `[kanxey_reaction]`.

== Installation ==

1. Download `kanxey-reaction-v2.0.0.zip`.
2. In your WordPress Dashboard, go to **Plugins -> Add New -> Upload Plugin**.
3. Upload the ZIP file, click **Install Now**, and click **Activate Plugin**.
4. Visit **Settings -> Kanxey Reaction** to choose your language, customize reaction labels, pick colors, and preview changes live.

== Shortcode Usage ==

* Default: `[kanxey_reaction]`
* Force English + Neo-Brutalist style: `[kanxey_reaction lang="en" style="neobrutal"]`
* Custom heading: `[kanxey_reaction heading="Did you enjoy this story?"]`

== Changelog ==

= 2.0.0 =
* Added full Bilingual Language Mode (English, Nepali, and Auto-Detect for `/ne/` sites).
* Added Dashboard customization for all 5 reaction labels, heading, thank-you text, and enable/disable checkboxes.
* Added 8 color pickers (box BG, button BG, hover BG, active BG, border, accent, text, counter) + corner radius slider + 3 visual presets (Clean, Neo-Brutalism, Minimal).
* Added real-time Interactive Live Preview inside the WordPress Settings page.
* Added conditional asset loading, placement options (before/after/both), counter format modes (count + %, count only, % only), and AJAX per-IP rate limiting.

= 1.0.1 =
* Initial public release with Nepali emoji reactions and AJAX counts.
