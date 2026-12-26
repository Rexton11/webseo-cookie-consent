<?php
/**
 * Uninstall handler for Баннер согласия на cookie (152-ФЗ).
 *
 * @package WebSEO_Cookie_Consent
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'webseo_cookie_consent_settings' );
