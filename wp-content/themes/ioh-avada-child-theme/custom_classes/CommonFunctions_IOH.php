<?php
defined('ABSPATH') || die('do not access this file directly');
class CommonFunctions_IOH {
	
	/**
	 * Creates hash to be valid within 2 hrs
	 * @param string $data
	 * @param string $key
	 * @param string $stamp
	 * @param bool $is_url_encoded
	 * @return string
	 */
	public static function createExpirableHash($data, $key, $stamp, $is_url_encoded=true) {
		$return = base64_encode(hash_hmac('sha512', $data.date('Y-m-d-H', $stamp), $key, true));
		if ($is_url_encoded) $return = urlencode($return);
		return $return;
	}
	
	/**
	 * Checks if the has is still valid
	 * @param string $hash_to_compare_with
	 * @param string $data
	 * @param string $key
	 * @return bool
	 */
	public static function isExpirableHashValid($hash_to_compare_with, $data, $key) {
		return base64_decode($hash_to_compare_with) == hash_hmac('sha512', $data.date('Y-m-d-H'), $key, true) || base64_decode($hash_to_compare_with) == hash_hmac('sha512', $data.date('Y-m-d-H',strtotime('-1 hour')), $key, true) || base64_decode($hash_to_compare_with) == hash_hmac('sha512', $data.date('Y-m-d-H',strtotime('-2 hours')), $key, true);
	}
	
	/**
	 * Deletes a temporary user if his reg is expired
	 * @param string $email
	 * @param bool $overwrite_him
	 * @return bool
	 */
	public static function canATemporaryUserBeOverWritten($email, $overwrite_him = false) {
		if (!($wp_user = get_user_by('login', $email))) {
			if (!($wp_user = get_user_by('email', $email))) return false;
		}
		if ($overwrite_him) {
			require_once(ABSPATH.'wp-admin/includes/user.php');
			wp_delete_user($wp_user->ID);
			return;
		}
		$wp_capabilities = get_user_meta($wp_user->ID, 'wp_capabilities', true);
		if (($temp_reg_started_at_stamp = get_user_meta($wp_user->ID, 'temp_reg_started_at_stamp', true)) && is_array($wp_capabilities) && count($wp_capabilities)==1 && array_key_exists('temporary', $wp_capabilities) && $wp_capabilities['temporary']) {
			//temporary user, if expired - delete
			if (strtotime(date('Y-m-d H:00:00',strtotime('-2 hours'))) > $temp_reg_started_at_stamp) {
				return true;
			}
		}
		return false;
	}
}
