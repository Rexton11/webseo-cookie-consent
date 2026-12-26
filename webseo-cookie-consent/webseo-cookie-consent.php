<?php
/**
 * Plugin Name: Баннер согласия на cookie (152-ФЗ) — web-seo.by
 * Plugin URI: https://web-seo.by/modules/
 * Description: Лёгкий настраиваемый баннер уведомления об использовании cookie и политики конфиденциальности (152-ФЗ) без внешних библиотек и лишней нагрузки на сайт.
 * Version: 1.0.0
 * Author: Андрей Парфенович
 * Author URI: https://web-seo.by/
 * License: GPL-2.0-or-later
 * Text Domain: webseo-cookie-consent
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

defined( 'ABSPATH' ) || exit;

define( 'WEBSEO_CC_VERSION', '1.0.0' );
define( 'WEBSEO_CC_OPTION', 'webseo_cookie_consent_settings' );
define( 'WEBSEO_CC_FILE', __FILE__ );
define( 'WEBSEO_CC_DIR', plugin_dir_path( __FILE__ ) );

require_once WEBSEO_CC_DIR . 'includes/class-admin.php';

/**
 * Default plugin settings.
 *
 * @return array<string, mixed>
 */
function webseo_cc_default_settings() {
	return array(
		'enabled'         => 1,
		'position'        => 'bottom-bar',
		'theme'           => 'dark',
		'accent_color'    => '#2563eb',
		'title'           => 'Мы используем файлы cookie',
		'message'         => 'Этот сайт использует файлы cookie для корректной работы, улучшения удобства и анализа посещаемости. Продолжая пользоваться сайтом, вы соглашаетесь с политикой обработки персональных данных.',
		'accept_text'     => 'Принять',
		'show_decline'    => 1,
		'decline_text'    => 'Только необходимые',
		'policy_text'     => 'Политика конфиденциальности',
		'policy_page_id'  => 0,
		'policy_url'      => '',
		'cookie_name'     => 'webseo_cookie_consent',
		'expiry_days'     => 180,
		'hide_for_admins' => 0,
	);
}

/**
 * Get merged plugin settings.
 *
 * @return array<string, mixed>
 */
function webseo_cc_get_settings() {
	$saved = get_option( WEBSEO_CC_OPTION, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return array_merge( webseo_cc_default_settings(), $saved );
}

/**
 * Resolve privacy policy URL from custom override, selected page, or WP privacy page.
 *
 * @param array<string, mixed> $settings Plugin settings.
 * @return string
 */
function webseo_cc_get_policy_url( array $settings ) {
	if ( ! empty( $settings['policy_url'] ) ) {
		return esc_url_raw( (string) $settings['policy_url'] );
	}
	$page_id = isset( $settings['policy_page_id'] ) ? (int) $settings['policy_page_id'] : 0;
	if ( $page_id > 0 ) {
		$url = get_permalink( $page_id );
		if ( is_string( $url ) && '' !== $url ) {
			return $url;
		}
	}
	$wp_policy = get_privacy_policy_url();
	return is_string( $wp_policy ) ? $wp_policy : '';
}

/**
 * Initialize admin UI.
 */
if ( is_admin() ) {
	new WebSEO_Cookie_Consent_Admin();
}

/**
 * Add "Настройки" link in the plugins list table.
 *
 * @param array<int, string> $links Existing action links.
 * @return array<int, string>
 */
function webseo_cc_action_links( array $links ) {
	$settings_url = admin_url( 'options-general.php?page=webseo-cookie-consent' );
	$custom       = array(
		'<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Настройки', 'webseo-cookie-consent' ) . '</a>',
		'<a href="https://t.me/webseoby" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Поддержка (@webseoby)', 'webseo-cookie-consent' ) . '</a>',
	);
	return array_merge( $custom, $links );
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'webseo_cc_action_links' );

/**
 * Render frontend cookie banner in wp_footer.
 */
function webseo_cc_render_banner() {
	if ( is_admin() ) {
		return;
	}

	$settings = webseo_cc_get_settings();
	if ( empty( $settings['enabled'] ) ) {
		return;
	}

	if ( ! empty( $settings['hide_for_admins'] ) && current_user_can( 'manage_options' ) ) {
		return;
	}

	$cookie_name = sanitize_key( (string) $settings['cookie_name'] );
	if ( '' === $cookie_name ) {
		$cookie_name = 'webseo_cookie_consent';
	}

	if ( isset( $_COOKIE[ $cookie_name ] ) && in_array( $_COOKIE[ $cookie_name ], array( 'accepted', 'declined' ), true ) ) {
		return;
	}

	$position = in_array( $settings['position'], array( 'bottom-bar', 'bottom-left', 'bottom-right' ), true )
		? (string) $settings['position']
		: 'bottom-bar';
	$theme    = in_array( $settings['theme'], array( 'dark', 'light' ), true )
		? (string) $settings['theme']
		: 'dark';
	$accent   = sanitize_hex_color( (string) $settings['accent_color'] );
	if ( ! $accent ) {
		$accent = '#2563eb';
	}

	$expiry_days = (int) $settings['expiry_days'];
	if ( $expiry_days < 1 || $expiry_days > 365 ) {
		$expiry_days = 180;
	}

	$policy_url  = webseo_cc_get_policy_url( $settings );
	$policy_text = (string) $settings['policy_text'];
	$title       = (string) $settings['title'];
	$message     = (string) $settings['message'];
	$accept_text = (string) $settings['accept_text'];
	$show_decl   = ! empty( $settings['show_decline'] );
	$decl_text   = (string) $settings['decline_text'];
	$is_ssl      = is_ssl() ? 'true' : 'false';

	?>
	<style id="webseo-cc-style">
		#webseo-cc-banner{position:fixed;z-index:999999;box-sizing:border-box;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;font-size:14px;line-height:1.5;transition:opacity .22s ease,transform .22s ease}
		#webseo-cc-banner.webseo-cc-hidden{opacity:0;transform:translateY(14px);pointer-events:none}
		#webseo-cc-banner.webseo-cc-pos-bottom-bar{left:0;right:0;bottom:0;padding:14px 20px;border-top:1px solid rgba(148,163,184,.25)}
		#webseo-cc-banner.webseo-cc-pos-bottom-left{left:18px;bottom:18px;max-width:420px;width:calc(100% - 36px);padding:18px 20px;border-radius:14px;border:1px solid rgba(148,163,184,.28);box-shadow:0 18px 42px rgba(15,23,42,.26)}
		#webseo-cc-banner.webseo-cc-pos-bottom-right{right:18px;bottom:18px;max-width:420px;width:calc(100% - 36px);padding:18px 20px;border-radius:14px;border:1px solid rgba(148,163,184,.28);box-shadow:0 18px 42px rgba(15,23,42,.26)}
		#webseo-cc-banner.webseo-cc-theme-dark{background:rgba(15,23,42,.96);color:#e2e8f0}
		#webseo-cc-banner.webseo-cc-theme-light{background:rgba(255,255,255,.98);color:#1e293b}
		.webseo-cc-inner{max-width:1200px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap}
		.webseo-cc-pos-bottom-left .webseo-cc-inner,.webseo-cc-pos-bottom-right .webseo-cc-inner{flex-direction:column;align-items:stretch;gap:14px}
		.webseo-cc-content{flex:1 1 320px;min-width:0}
		.webseo-cc-title{font-weight:700;font-size:15px;margin:0 0 4px}
		.webseo-cc-theme-dark .webseo-cc-title{color:#ffffff}
		.webseo-cc-theme-light .webseo-cc-title{color:#0f172a}
		.webseo-cc-text{margin:0;opacity:.92}
		.webseo-cc-link{color:<?php echo esc_attr( $accent ); ?>;text-decoration:underline;text-underline-offset:2px;font-weight:500}
		.webseo-cc-theme-dark .webseo-cc-link{color:#93c5fd}
		.webseo-cc-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap;flex-shrink:0}
		.webseo-cc-btn{appearance:none;border:0;border-radius:8px;padding:10px 18px;font-size:14px;font-weight:600;line-height:1.2;cursor:pointer;transition:opacity .15s ease,transform .15s ease}
		.webseo-cc-btn:hover{opacity:.92}
		.webseo-cc-btn:active{transform:scale(.98)}
		.webseo-cc-btn-accept{background:<?php echo esc_attr( $accent ); ?>;color:#ffffff}
		.webseo-cc-btn-decline{background:transparent;border:1px solid currentColor;color:inherit;opacity:.82}
		@media (max-width:640px){
			#webseo-cc-banner.webseo-cc-pos-bottom-bar{padding:14px 16px}
			.webseo-cc-actions{width:100%}
			.webseo-cc-btn{flex:1 1 auto;text-align:center}
		}
	</style>
	<div id="webseo-cc-banner"
		class="webseo-cc-pos-<?php echo esc_attr( $position ); ?> webseo-cc-theme-<?php echo esc_attr( $theme ); ?>"
		role="dialog"
		aria-live="polite"
		aria-label="<?php echo esc_attr( '' !== $title ? $title : 'Уведомление об использовании cookie' ); ?>"
		data-cookie="<?php echo esc_attr( $cookie_name ); ?>"
		data-days="<?php echo esc_attr( (string) $expiry_days ); ?>"
		data-secure="<?php echo esc_attr( $is_ssl ); ?>">
		<div class="webseo-cc-inner">
			<div class="webseo-cc-content">
				<?php if ( '' !== $title ) : ?>
					<div class="webseo-cc-title"><?php echo esc_html( $title ); ?></div>
				<?php endif; ?>
				<p class="webseo-cc-text">
					<?php echo esc_html( $message ); ?>
					<?php if ( '' !== $policy_url && '' !== $policy_text ) : ?>
						<a class="webseo-cc-link" href="<?php echo esc_url( $policy_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $policy_text ); ?></a>
					<?php endif; ?>
				</p>
			</div>
			<div class="webseo-cc-actions">
				<?php if ( $show_decl && '' !== $decl_text ) : ?>
					<button type="button" class="webseo-cc-btn webseo-cc-btn-decline" data-webseo-cc-action="declined"><?php echo esc_html( $decl_text ); ?></button>
				<?php endif; ?>
				<button type="button" class="webseo-cc-btn webseo-cc-btn-accept" data-webseo-cc-action="accepted"><?php echo esc_html( '' !== $accept_text ? $accept_text : 'Принять' ); ?></button>
			</div>
		</div>
	</div>
	<script id="webseo-cc-script">
		(function(){
			var banner = document.getElementById('webseo-cc-banner');
			if (!banner) { return; }
			var name = banner.getAttribute('data-cookie') || 'webseo_cookie_consent';
			var days = parseInt(banner.getAttribute('data-days') || '180', 10);
			var secure = banner.getAttribute('data-secure') === 'true';

			function hasCookie(k) {
				var parts = document.cookie ? document.cookie.split('; ') : [];
				for (var i = 0; i < parts.length; i++) {
					if (parts[i].indexOf(k + '=') === 0) {
						var val = parts[i].slice(k.length + 1);
						if (val === 'accepted' || val === 'declined') { return true; }
					}
				}
				return false;
			}

			if (hasCookie(name)) {
				banner.remove();
				return;
			}

			function setConsent(value) {
				var d = new Date();
				d.setTime(d.getTime() + (days * 86400000));
				var str = name + '=' + encodeURIComponent(value) + '; expires=' + d.toUTCString() + '; path=/; SameSite=Lax';
				if (secure) { str += '; Secure'; }
				document.cookie = str;
				banner.classList.add('webseo-cc-hidden');
				setTimeout(function(){ if (banner.parentNode) { banner.parentNode.removeChild(banner); } }, 240);
				try {
					window.dispatchEvent(new CustomEvent('webseoCookieConsent', { detail: { status: value } }));
				} catch (e) {}
			}

			var buttons = banner.querySelectorAll('[data-webseo-cc-action]');
			for (var j = 0; j < buttons.length; j++) {
				buttons[j].addEventListener('click', function(){
					setConsent(this.getAttribute('data-webseo-cc-action') || 'accepted');
				});
			}
		})();
	</script>
	<?php
}
add_action( 'wp_footer', 'webseo_cc_render_banner', 99 );

/**
 * Shortcode [webseo_cookie_reset text="Настройки cookie"] to let visitors reset their choice.
 *
 * @param array<string, mixed> $atts Shortcode attributes.
 * @return string
 */
function webseo_cc_reset_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'text'  => 'Изменить настройки cookie',
			'class' => 'webseo-cc-reset-link',
		),
		is_array( $atts ) ? $atts : array(),
		'webseo_cookie_reset'
	);

	$settings    = webseo_cc_get_settings();
	$cookie_name = sanitize_key( (string) $settings['cookie_name'] );
	if ( '' === $cookie_name ) {
		$cookie_name = 'webseo_cookie_consent';
	}

	return sprintf(
		'<a href="#" class="%s" data-webseo-cc-reset="%s" onclick="document.cookie=this.getAttribute(\'data-webseo-cc-reset\')+\'=; Max-Age=0; path=/; SameSite=Lax\';location.reload();return false;">%s</a>',
		esc_attr( (string) $atts['class'] ),
		esc_attr( $cookie_name ),
		esc_html( (string) $atts['text'] )
	);
}
add_shortcode( 'webseo_cookie_reset', 'webseo_cc_reset_shortcode' );
