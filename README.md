# Birunix WordPress custom code

Custom plugins for birunix.com, exported from the live site on 2026-12-20.

## Contents
- wp-content/plugins/birunix-ai-chat: floating AI chatbot (Gemini) and WhatsApp button shortcode
- wp-content/plugins/birunix-assistant: site-wide AI service assistant
- wp-content/plugins/birunix-performance: browser caching and compression rules for static files
- wp-content/plugins/birunix-site-tweaks: small theme fixes (removes the duplicate hidden H1)

## Not included on purpose
- wp-config.php and any API keys (the AI key is defined as BIRUNIX_AI_KEY in wp-config.php on the server)
- The database (pages and posts built with Elementor live there; use UpdraftPlus backups)
- Uploads, caches, backups and third-party plugins/themes

## Restore
1. Install WordPress, the Hello Elementor theme, Elementor and the other plugins from their vendors.
2. Copy the four plugin folders into wp-content/plugins/ and activate them.
3. Add define( 'BIRUNIX_AI_KEY', 'your-key' ); to wp-config.php.
4. Restore content from an UpdraftPlus backup.
