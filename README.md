# Kanxey Reaction — Lightweight Bilingual WordPress Post Reaction Plugin

![Version](https://img.shields.io/badge/version-2.0.0-eb565b)
![WordPress](https://img.shields.io/badge/WordPress-5.5%2B-103b54)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-4ab4d4)
![License](https://img.shields.io/badge/License-GPL--2.0--or--later-ffd859)

**Kanxey Reaction** is a fast, zero-bloat WordPress plugin that adds crisp SVG emoji reaction buttons (**Happy, Sad, Surprised, Excited, Angry** / **खुसी, दुःखी, अचम्मित, उत्साहित, आक्रोशित**) with real-time AJAX counts and percentages to your posts—with **zero external API keys**, **zero jQuery**, and **full dashboard customization**.

Built with care by [Krishna Paksha Thapa (KanxeY)](https://kanxey.com).

---

## Features

- **Bilingual Ready (English, Nepali & Auto-Detect):** Switch between **English** and **नेपाली (Nepali)** directly from the WordPress Dashboard, or use **Auto-Detect** for bilingual `/ne/` sites and Nepali locales.
- **Editable Labels & Reaction Toggles:** Customize the heading, thank-you message, and every reaction label—or toggle individual emojis on/off.
- **Full Color & Visual Style Controls:** Customize Box Background, Button Background, Hover Color, Active Button Color, Accent Color, Text Colors, and Corner Radius.
- **3 Built-in Design Presets:**
  1. **Clean Modern** (soft rounded cards)
  2. **Neo-Brutalism** (bold borders + hard offset shadows)
  3. **Minimal Borderless** (transparent wrapper)
- **Live Interactive Dashboard Preview:** See every language, label, and color tweak live before saving.
- **Zero-Bloat Performance:** Pure Vanilla JavaScript, inline SVGs (no icon fonts or external requests), and conditional enqueuing so CSS/JS only loads on posts where reactions are active.
- **Privacy-First & Spam-Safe:** Stores counts natively in WordPress post meta (`_kanxey_reaction_counts`) with nonce verification and built-in per-IP rate limiting (30 clicks/min).

---

## Installation

1. Download the latest release ZIP (`kanxey-reaction-v2.0.0.zip`) from the **Releases** section.
2. In your WordPress Dashboard, navigate to **Plugins → Add New → Upload Plugin**.
3. Upload the ZIP file, click **Install Now**, and click **Activate Plugin**.
4. Go to **Settings → Kanxey Reaction** to configure language, texts, and colors.

---

## Shortcode Usage

Place the reaction box anywhere in posts, pages, Classic Editor, Gutenberg, Elementor, or theme templates:

```text
[kanxey_reaction]
```

### Optional Shortcode Attributes

| Attribute | Values | Example |
| :--- | :--- | :--- |
| `lang` | `en`, `ne` | `[kanxey_reaction lang="en"]` |
| `style` | `clean`, `neobrutal`, `minimal` | `[kanxey_reaction style="neobrutal"]` |
| `heading` | Any custom text | `[kanxey_reaction heading="What do you think?"]` |
| `post_id` | Specific Post ID | `[kanxey_reaction post_id="42"]` |

---

## Contributing & License

Contributions, bug reports, and pull requests are welcome!

Licensed under the **GNU General Public License v2.0 or later (GPL-2.0-or-later)**. See the `LICENSE` file for details.

Created by **Krishna Paksha Thapa (KanxeY)** — [kanxey.com](https://kanxey.com)
