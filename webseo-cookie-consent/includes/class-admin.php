<?php
/**
 * Admin settings page for Баннер согласия на cookie (152-ФЗ).
 *
 * @package WebSEO_Cookie_Consent
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WebSEO_Cookie_Consent_Admin
 */
class WebSEO_Cookie_Consent_Admin {

	/**
	 * Option group / page slug.
	 */
	const PAGE_SLUG = 'webseo-cookie-consent';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Register settings page under Settings.
	 */
	public function register_menu() {
		add_options_page(
			'Баннер согласия на cookie (152-ФЗ)',
			'Баннер Cookie',
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Enqueue WP color picker on plugin settings page only.
	 *
	 * @param string $hook Current admin hook.
	 */
	public function enqueue_assets( $hook ) {
		if ( 'settings_page_' . self::PAGE_SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script(
			'wp-color-picker',
			'jQuery(function($){ $(".webseo-cc-color").wpColorPicker(); });'
		);
	}

	/**
	 * Register setting and sanitization callback.
	 */
	public function register_settings() {
		register_setting(
			'webseo_cc_settings_group',
			WEBSEO_CC_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => webseo_cc_default_settings(),
			)
		);
	}

	/**
	 * Sanitize incoming settings payload.
	 *
	 * @param mixed $input Raw POST input.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( $input ) {
		$defaults = webseo_cc_default_settings();
		if ( ! is_array( $input ) ) {
			return $defaults;
		}

		$position = isset( $input['position'] ) ? sanitize_text_field( (string) $input['position'] ) : 'bottom-bar';
		if ( ! in_array( $position, array( 'bottom-bar', 'bottom-left', 'bottom-right' ), true ) ) {
			$position = 'bottom-bar';
		}

		$theme = isset( $input['theme'] ) ? sanitize_text_field( (string) $input['theme'] ) : 'dark';
		if ( ! in_array( $theme, array( 'dark', 'light' ), true ) ) {
			$theme = 'dark';
		}

		$accent = isset( $input['accent_color'] ) ? sanitize_hex_color( (string) $input['accent_color'] ) : '';
		if ( ! $accent ) {
			$accent = (string) $defaults['accent_color'];
		}

		$cookie_name = isset( $input['cookie_name'] ) ? sanitize_key( (string) $input['cookie_name'] ) : '';
		if ( '' === $cookie_name ) {
			$cookie_name = (string) $defaults['cookie_name'];
		}

		$expiry_days = isset( $input['expiry_days'] ) ? (int) $input['expiry_days'] : 180;
		if ( $expiry_days < 1 ) {
			$expiry_days = 1;
		} elseif ( $expiry_days > 365 ) {
			$expiry_days = 365;
		}

		return array(
			'enabled'         => ! empty( $input['enabled'] ) ? 1 : 0,
			'position'        => $position,
			'theme'           => $theme,
			'accent_color'    => $accent,
			'title'           => isset( $input['title'] ) ? sanitize_text_field( (string) $input['title'] ) : '',
			'message'         => isset( $input['message'] ) ? sanitize_textarea_field( (string) $input['message'] ) : (string) $defaults['message'],
			'accept_text'     => isset( $input['accept_text'] ) ? sanitize_text_field( (string) $input['accept_text'] ) : (string) $defaults['accept_text'],
			'show_decline'    => ! empty( $input['show_decline'] ) ? 1 : 0,
			'decline_text'    => isset( $input['decline_text'] ) ? sanitize_text_field( (string) $input['decline_text'] ) : (string) $defaults['decline_text'],
			'policy_text'     => isset( $input['policy_text'] ) ? sanitize_text_field( (string) $input['policy_text'] ) : (string) $defaults['policy_text'],
			'policy_page_id'  => isset( $input['policy_page_id'] ) ? absint( $input['policy_page_id'] ) : 0,
			'policy_url'      => isset( $input['policy_url'] ) ? esc_url_raw( trim( (string) $input['policy_url'] ) ) : '',
			'cookie_name'     => $cookie_name,
			'expiry_days'     => $expiry_days,
			'hide_for_admins' => ! empty( $input['hide_for_admins'] ) ? 1 : 0,
		);
	}

	/**
	 * Render admin settings page.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Недостаточно прав для доступа к этой странице.', 'webseo-cookie-consent' ) );
		}

		$s     = webseo_cc_get_settings();
		$pages = get_pages(
			array(
				'post_status' => 'publish',
				'sort_column' => 'post_title',
			)
		);
		$opt   = WEBSEO_CC_OPTION;
		?>
		<div class="wrap">
			<h1>Баннер согласия на cookie (152-ФЗ)</h1>
			<p>Лёгкий баннер без jQuery и внешних библиотек. После выбора пользователя сохраняется cookie с флагом <code>SameSite=Lax</code> и отправляется событие <code>webseoCookieConsent</code>.</p>

			<div style="display:flex;gap:24px;align-items:flex-start;flex-wrap:wrap;margin-top:16px;">
				<form method="post" action="options.php" style="flex:1 1 620px;min-width:300px;background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:18px 22px;box-sizing:border-box;">
					<?php settings_fields( 'webseo_cc_settings_group' ); ?>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row">Статус баннера</th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[enabled]" value="1" <?php checked( ! empty( $s['enabled'] ) ); ?> />
									Включить отображение на сайте
								</label>
								<br />
								<label style="display:inline-block;margin-top:6px;">
									<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[hide_for_admins]" value="1" <?php checked( ! empty( $s['hide_for_admins'] ) ); ?> />
									Скрывать для администраторов
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="webseo-cc-position">Расположение</label></th>
							<td>
								<select id="webseo-cc-position" name="<?php echo esc_attr( $opt ); ?>[position]">
									<option value="bottom-bar" <?php selected( $s['position'], 'bottom-bar' ); ?>>Полоса во всю ширину снизу</option>
									<option value="bottom-left" <?php selected( $s['position'], 'bottom-left' ); ?>>Карточка снизу слева</option>
									<option value="bottom-right" <?php selected( $s['position'], 'bottom-right' ); ?>>Карточка снизу справа</option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="webseo-cc-theme">Тема оформления</label></th>
							<td>
								<select id="webseo-cc-theme" name="<?php echo esc_attr( $opt ); ?>[theme]">
									<option value="dark" <?php selected( $s['theme'], 'dark' ); ?>>Тёмная</option>
									<option value="light" <?php selected( $s['theme'], 'light' ); ?>>Светлая</option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="webseo-cc-accent">Акцентный цвет кнопки</label></th>
							<td>
								<input type="text" id="webseo-cc-accent" class="webseo-cc-color" name="<?php echo esc_attr( $opt ); ?>[accent_color]" value="<?php echo esc_attr( (string) $s['accent_color'] ); ?>" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="webseo-cc-title">Заголовок</label></th>
							<td>
								<input type="text" id="webseo-cc-title" class="regular-text" name="<?php echo esc_attr( $opt ); ?>[title]" value="<?php echo esc_attr( (string) $s['title'] ); ?>" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="webseo-cc-message">Текст уведомления</label></th>
							<td>
								<textarea id="webseo-cc-message" class="large-text" rows="4" name="<?php echo esc_attr( $opt ); ?>[message]"><?php echo esc_textarea( (string) $s['message'] ); ?></textarea>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="webseo-cc-accept">Кнопка согласия</label></th>
							<td>
								<input type="text" id="webseo-cc-accept" class="regular-text" name="<?php echo esc_attr( $opt ); ?>[accept_text]" value="<?php echo esc_attr( (string) $s['accept_text'] ); ?>" />
							</td>
						</tr>
						<tr>
							<th scope="row">Кнопка отказа</th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[show_decline]" value="1" <?php checked( ! empty( $s['show_decline'] ) ); ?> />
									Показывать вторую кнопку («Только необходимые»)
								</label>
								<br />
								<input type="text" class="regular-text" style="margin-top:6px;" name="<?php echo esc_attr( $opt ); ?>[decline_text]" value="<?php echo esc_attr( (string) $s['decline_text'] ); ?>" placeholder="Только необходимые" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="webseo-cc-policy-page">Страница политики</label></th>
							<td>
								<select id="webseo-cc-policy-page" name="<?php echo esc_attr( $opt ); ?>[policy_page_id]">
									<option value="0">— Авто (из настроек приватности WordPress) —</option>
									<?php foreach ( $pages as $page ) : ?>
										<option value="<?php echo esc_attr( (string) $page->ID ); ?>" <?php selected( (int) $s['policy_page_id'], (int) $page->ID ); ?>>
											<?php echo esc_html( $page->post_title ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<p class="description">Или укажите внешний URL ниже:</p>
								<input type="url" class="regular-text" style="margin-top:4px;" name="<?php echo esc_attr( $opt ); ?>[policy_url]" value="<?php echo esc_attr( (string) $s['policy_url'] ); ?>" placeholder="https://example.ru/privacy-policy/" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="webseo-cc-policy-text">Текст ссылки на политику</label></th>
							<td>
								<input type="text" id="webseo-cc-policy-text" class="regular-text" name="<?php echo esc_attr( $opt ); ?>[policy_text]" value="<?php echo esc_attr( (string) $s['policy_text'] ); ?>" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="webseo-cc-cookie">Имя cookie и срок</label></th>
							<td>
								<input type="text" id="webseo-cc-cookie" class="regular-text" name="<?php echo esc_attr( $opt ); ?>[cookie_name]" value="<?php echo esc_attr( (string) $s['cookie_name'] ); ?>" />
								<input type="number" min="1" max="365" style="width:90px;margin-left:8px;" name="<?php echo esc_attr( $opt ); ?>[expiry_days]" value="<?php echo esc_attr( (string) (int) $s['expiry_days'] ); ?>" /> дн.
								<p class="description">Для ссылки сброса выбора используйте шорткод <code>[webseo_cookie_reset text="Настройки cookie"]</code>.</p>
							</td>
						</tr>
					</table>

					<?php submit_button( 'Сохранить настройки' ); ?>
				</form>

				<aside style="flex:0 0 300px;background:#fff;border:1px solid #dcdcde;border-left:4px solid #2563eb;border-radius:8px;padding:18px 20px;box-sizing:border-box;">
					<h2 style="margin:0 0 10px;font-size:15px;">Автор, поддержка и доработки</h2>
					<p style="margin:0 0 10px;color:#3c434a;line-height:1.5;">
						Разработчик: <strong>Андрей Парфенович</strong>.<br />
						Модуль бесплатный. Нужна доработка под проект, ускорение сайта или SEO?
					</p>
					<p style="margin:0 0 6px;">
						<a href="https://t.me/webseoby" target="_blank" rel="noopener noreferrer" class="button button-secondary" style="width:100%;text-align:center;">Telegram: @webseoby</a>
					</p>
					<p style="margin:0 0 6px;">
						<a href="https://web-seo.by/modules/" target="_blank" rel="noopener noreferrer" class="button button-link" style="padding-left:0;">Другие модули →</a>
					</p>
					<p style="margin:0;">
						<a href="https://web-seo.by/" target="_blank" rel="noopener noreferrer" class="button button-link" style="padding-left:0;">Сайт web-seo.by →</a>
					</p>
				</aside>
			</div>
		</div>
		<?php
	}
}
