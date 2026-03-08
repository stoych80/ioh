<?php
defined('ABSPATH') || die('do not access this file directly');
class GoCardlessFunctions {
	public static $gocardless_client;
	private static $gocardless_access_token_live = '***';
	private static $gocardless_access_token_sandbox = '***';
	
	public static function loadGoCardlessClient() {
		if (!isset(self::$gocardless_client)) {
			require_once WP_CONTENT_DIR . '/uploads/GoCardlessPro/vendor/autoload.php';
			$access_token = dd_on_every_client::$is_staging ? self::$gocardless_access_token_sandbox : self::$gocardless_access_token_live;
			if (!$access_token) {
				return;
			}
			self::$gocardless_client = new \GoCardlessPro\Client(array(
				'access_token' => $access_token,
				'environment'  => dd_on_every_client::$is_staging ? \GoCardlessPro\Environment::SANDBOX : \GoCardlessPro\Environment::LIVE
			));
		}
	}
}
