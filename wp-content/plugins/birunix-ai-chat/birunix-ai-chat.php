<?php
/**
 * Plugin Name: Birunix AI Chat
 * Description: Floating AI chatbot powered by Google AI Studio (Gemini API), plus a WhatsApp button shortcode. The API key stays on the server.
 * Version: 1.0.3
 * Author: Birunix
 * License: GPL-2.0-or-later
 * Text Domain: birunix-ai-chat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BXC_VERSION', '1.0.3' );
define( 'BXC_URL', plugin_dir_url( __FILE__ ) );
define( 'BXC_OPT', 'bxc_settings' );

/* ------------------------------------------------------------------
 * Settings
 * ------------------------------------------------------------------ */

function bxc_defaults() {
	return array(
		'api_key'       => '',
		'model'         => 'gemini-3.8-flash',
		'enabled'       => '1',
		'bot_name'      => 'Birunix Assistant',
		'welcome'       => "Hi! 👋 I'm the Birunix assistant. Ask me about our services, pricing or how to get started.",
		'accent'        => '#6aa7ff',
		'whatsapp'      => '923236944784',
		'system_prompt' => "You are the friendly website assistant for Birunix, a software development company in Lahore, Pakistan that builds AI-powered products for startups.\n\nServices: AI integration and agentic AI development, SaaS development, web development (custom, Webflow, Framer, WordPress, Shopify), mobile app development, UI/UX design, MLOps, cloud architecture and system design.\n\nPricing: design & development subscriptions from $1,500/month; dedicated engineers from $1,200/month; SEO & marketing from $800/month. Every subscription has a 3-day free trial.\n\nProcess: discovery (1-2 weeks), design (2-4 weeks), development (4-8 weeks), testing (1-2 weeks), launch (1 week), then ongoing support.\n\nPages: Services https://birunix.com/services/ · Portfolio https://birunix.com/portfolio/ · Pricing https://birunix.com/pricing/ · Book a free 30-min call https://birunix.com/get-started/\nContact: team@birunix.com · WhatsApp +92 323 6944784\n\nRules: Keep answers short (2-4 sentences). Reply in the visitor's language (English, Urdu or Roman Urdu). Never invent prices, timelines, clients or promises beyond what is written here; if unsure, suggest booking a free call. Encourage booking a call when the visitor shows buying interest. Do not discuss unrelated topics at length.",
	);
}

function bxc_get( $key ) {
	$opts = wp_parse_args( get_option( BXC_OPT, array() ), bxc_defaults() );
	return isset( $opts[ $key ] ) ? $opts[ $key ] : '';
}

add_action( 'admin_menu', function () {
	add_options_page( 'Birunix AI Chat', 'Birunix AI Chat', 'manage_options', 'bxc', 'bxc_settings_page' );
} );

add_action( 'admin_init', function () {
	register_setting( 'bxc_group', BXC_OPT, array( 'sanitize_callback' => 'bxc_sanitize' ) );
} );

function bxc_sanitize( $in ) {
	$old = wp_parse_args( get_option( BXC_OPT, array() ), bxc_defaults() );
	$out = array();
	// Keep the stored key if the field was left blank.
	$out['api_key']       = ! empty( $in['api_key'] ) ? sanitize_text_field( $in['api_key'] ) : $old['api_key'];
	$out['model']         = preg_replace( '/[^a-z0-9.\-]/i', '', $in['model'] ?? '' ) ?: 'gemini-3.8-flash';
	$out['enabled']       = ! empty( $in['enabled'] ) ? '1' : '0';
	$out['bot_name']      = sanitize_text_field( $in['bot_name'] ?? '' );
	$out['welcome']       = sanitize_textarea_field( $in['welcome'] ?? '' );
	$out['accent']        = sanitize_hex_color( $in['accent'] ?? '' ) ?: '#6aa7ff';
	$out['whatsapp']      = preg_replace( '/\D/', '', $in['whatsapp'] ?? '' );
	$out['system_prompt'] = sanitize_textarea_field( $in['system_prompt'] ?? '' );
	return $out;
}

function bxc_settings_page() {
	$o = wp_parse_args( get_option( BXC_OPT, array() ), bxc_defaults() );
	?>
	<div class="wrap">
		<h1>Birunix AI Chat</h1>
		<p>Get a Gemini API key from <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener">Google AI Studio → Get API key</a> and paste it below. The key is stored on your server and is never sent to visitors' browsers.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'bxc_group' ); ?>
			<table class="form-table">
				<tr><th>Enable chatbot</th><td><label><input type="checkbox" name="<?php echo BXC_OPT; ?>[enabled]" value="1" <?php checked( $o['enabled'], '1' ); ?>> Show the chat bubble on the site</label></td></tr>
				<tr><th>Gemini API key</th><td><input type="password" class="regular-text" name="<?php echo BXC_OPT; ?>[api_key]" value="" placeholder="<?php echo $o['api_key'] ? 'Saved — leave blank to keep' : 'Paste key here'; ?>" autocomplete="off"></td></tr>
				<tr><th>Model</th><td><input type="text" class="regular-text" name="<?php echo BXC_OPT; ?>[model]" value="<?php echo esc_attr( $o['model'] ); ?>"><p class="description">Any model available in your AI Studio account, e.g. gemini-3.8-flash.</p></td></tr>
				<tr><th>Bot name</th><td><input type="text" class="regular-text" name="<?php echo BXC_OPT; ?>[bot_name]" value="<?php echo esc_attr( $o['bot_name'] ); ?>"></td></tr>
				<tr><th>Welcome message</th><td><textarea class="large-text" rows="2" name="<?php echo BXC_OPT; ?>[welcome]"><?php echo esc_textarea( $o['welcome'] ); ?></textarea></td></tr>
				<tr><th>Accent colour</th><td><input type="text" name="<?php echo BXC_OPT; ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"></td></tr>
				<tr><th>WhatsApp number</th><td><input type="text" name="<?php echo BXC_OPT; ?>[whatsapp]" value="<?php echo esc_attr( $o['whatsapp'] ); ?>"><p class="description">Digits only, with country code (used by the [birunix_whatsapp] shortcode and the chat header).</p></td></tr>
				<tr><th>Bot instructions (knowledge)</th><td><textarea class="large-text code" rows="14" name="<?php echo BXC_OPT; ?>[system_prompt]"><?php echo esc_textarea( $o['system_prompt'] ); ?></textarea><p class="description">Everything the bot knows about Birunix. You can paste the same "System instructions" you tested in AI Studio here.</p></td></tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<h2>WhatsApp button shortcode</h2>
		<p>In Elementor, drop a <strong>Shortcode</strong> widget under your "Book a meeting" button and paste: <code>[birunix_whatsapp]</code><br>Optional: <code>[birunix_whatsapp text="Chat on WhatsApp" message="Hi Birunix, I want to discuss a project"]</code></p>
	</div>
	<?php
}

/* ------------------------------------------------------------------
 * Front end
 * ------------------------------------------------------------------ */

add_action( 'wp_enqueue_scripts', function () {
	wp_register_style( 'bxc', BXC_URL . 'assets/chat.css', array(), BXC_VERSION );
	wp_add_inline_style( 'bxc', ':root{--bxc-accent:' . esc_attr( bxc_get( 'accent' ) ) . ';}' );

	if ( bxc_get( 'enabled' ) !== '1' || ! bxc_get( 'api_key' ) ) {
		return;
	}
	wp_enqueue_style( 'bxc' );
	wp_enqueue_script( 'bxc', BXC_URL . 'assets/chat.js', array(), BXC_VERSION, true );
	wp_localize_script( 'bxc', 'BXC', array(
		'endpoint' => esc_url_raw( rest_url( 'birunix-chat/v1/message' ) ),
		'nonce'    => wp_create_nonce( 'wp_rest' ),
		'name'     => bxc_get( 'bot_name' ),
		'welcome'  => bxc_get( 'welcome' ),
		'whatsapp' => bxc_get( 'whatsapp' ),
	) );
} );

/* WhatsApp button shortcode */
add_shortcode( 'birunix_whatsapp', function ( $atts ) {
	$a   = shortcode_atts( array(
		'text'    => 'Chat on WhatsApp',
		'message' => 'Hi Birunix, I would like to discuss a project.',
		'number'  => bxc_get( 'whatsapp' ),
	), $atts );
	$num = preg_replace( '/\D/', '', $a['number'] );
	$url = 'https://wa.me/' . $num . '?text=' . rawurlencode( $a['message'] );
	wp_enqueue_style( 'bxc' );
	$icon = '<svg viewBox="0 0 32 32" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M16 3C8.8 3 3 8.7 3 15.8c0 2.5.7 4.9 2 7L3 29l6.4-2c2 1.1 4.3 1.7 6.6 1.7 7.2 0 13-5.7 13-12.8S23.2 3 16 3zm0 23.4c-2.1 0-4.1-.6-5.8-1.6l-.4-.2-3.8 1.2 1.2-3.7-.3-.4c-1.2-1.8-1.8-3.8-1.8-5.9C5.1 9.9 10 5.2 16 5.2s10.9 4.7 10.9 10.6S22 26.4 16 26.4zm6-7.9c-.3-.2-1.9-.9-2.2-1-.3-.1-.5-.2-.7.2-.2.3-.8 1-1 1.2-.2.2-.4.2-.7.1-.3-.2-1.4-.5-2.6-1.6-1-.9-1.6-1.9-1.8-2.2-.2-.3 0-.5.1-.7l.5-.6c.2-.2.2-.3.3-.6.1-.2 0-.4 0-.6l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.6.1-.9.4-.3.3-1.2 1.1-1.2 2.8s1.2 3.2 1.4 3.5c.2.2 2.4 3.6 5.8 5 .8.3 1.4.5 1.9.7.8.3 1.5.2 2.1.1.6-.1 1.9-.8 2.2-1.5.3-.7.3-1.4.2-1.5-.1-.2-.3-.3-.6-.4z"/></svg>';
	return '<a class="bxc-wa-btn" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . $icon . '<span>' . esc_html( $a['text'] ) . '</span></a>';
} );

/* ------------------------------------------------------------------
 * REST endpoint → Gemini API (server side)
 * ------------------------------------------------------------------ */

add_action( 'rest_api_init', function () {
	register_rest_route( 'birunix-chat/v1', '/message', array(
		'methods'             => 'POST',
		'callback'            => 'bxc_handle_message',
		'permission_callback' => '__return_true',
	) );
} );

function bxc_client_ip() {
	return sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '0' );
}

function bxc_handle_message( WP_REST_Request $req ) {
	$key = bxc_get( 'api_key' );
	if ( bxc_get( 'enabled' ) !== '1' || ! $key ) {
		return new WP_REST_Response( array( 'error' => 'Chat is not available right now.' ), 503 );
	}

	// Simple rate limit: 25 messages per visitor IP per 10 minutes.
	$rl_key = 'bxc_rl_' . md5( bxc_client_ip() );
	$count  = (int) get_transient( $rl_key );
	if ( $count >= 25 ) {
		return new WP_REST_Response( array( 'error' => 'Too many messages. Please try again in a few minutes, or reach us on WhatsApp.' ), 429 );
	}
	set_transient( $rl_key, $count + 1, 10 * MINUTE_IN_SECONDS );

	$history = $req->get_param( 'history' );
	if ( ! is_array( $history ) || empty( $history ) ) {
		return new WP_REST_Response( array( 'error' => 'Empty message.' ), 400 );
	}

	// Keep last 12 turns, cap each to 1,500 chars.
	$history  = array_slice( $history, -12 );
	$contents = array();
	foreach ( $history as $turn ) {
		$role = ( isset( $turn['role'] ) && $turn['role'] === 'model' ) ? 'model' : 'user';
		$text = isset( $turn['text'] ) ? mb_substr( wp_strip_all_tags( (string) $turn['text'] ), 0, 1500 ) : '';
		if ( $text === '' ) {
			continue;
		}
		$contents[] = array( 'role' => $role, 'parts' => array( array( 'text' => $text ) ) );
	}
	if ( empty( $contents ) || end( $contents )['role'] !== 'user' ) {
		return new WP_REST_Response( array( 'error' => 'Empty message.' ), 400 );
	}

	$model = bxc_get( 'model' );
	$url   = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode( $model ) . ':generateContent';
	$body  = array(
		'systemInstruction' => array( 'parts' => array( array( 'text' => bxc_get( 'system_prompt' ) ) ) ),
		'contents'          => $contents,
		'generationConfig'  => array( 'maxOutputTokens' => 600, 'temperature' => 0.6 ),
	);

	$res = wp_remote_post( $url, array(
		'timeout' => 30,
		'headers' => array(
			'Content-Type'   => 'application/json',
			'x-goog-api-key' => $key,
		),
		'body'    => wp_json_encode( $body ),
	) );

	if ( is_wp_error( $res ) ) {
		return new WP_REST_Response( array( 'error' => 'Could not reach the AI service. Please try again.' ), 502 );
	}

	$code = wp_remote_retrieve_response_code( $res );
	$data = json_decode( wp_remote_retrieve_body( $res ), true );

	if ( $code !== 200 ) {
		if ( current_user_can( 'manage_options' ) || ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ) {
			error_log( 'Birunix AI Chat – Gemini error ' . $code . ': ' . wp_remote_retrieve_body( $res ) );
		}
		return new WP_REST_Response( array( 'error' => 'The assistant is busy right now. Please try again or message us on WhatsApp.' ), 502 );
	}

	$reply = '';
	if ( ! empty( $data['candidates'][0]['content']['parts'] ) ) {
		foreach ( $data['candidates'][0]['content']['parts'] as $p ) {
			if ( isset( $p['text'] ) && empty( $p['thought'] ) ) {
				$reply .= $p['text'];
			}
		}
	}
	if ( $reply === '' ) {
		$reply = "Sorry, I couldn't answer that. You can book a free call at https://birunix.com/get-started/";
	}

	return new WP_REST_Response( array( 'reply' => $reply ), 200 );
}
