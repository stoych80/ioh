<?php
defined('ABSPATH') || die('do not access this file directly');
require_once 'CommonFunctions_IOH.php';
require_once 'GoCardlessFunctions.php';

class ioh_shortcodes {
	// class instance
	private static $instance;
	private static $g_recaptcha_sitekey = '***';
	private static $g_recaptcha_secret = '***';
	private static $g_recaptcha_do_not_check_for_IPs = ['11.12.47.64','22.22.33.66'];
	private static $reg_salt = '***';
	private static $discount_code_salt = '***';
	public static $paypal_client_auth = [];
//	private static $oomi_maintenance_mode = ['enabled'=>0,'starts'=>'2020-12-24 22:00:00', 'ends'=>'2020-12-26 23:00:00']; //used to bring certain functionality down when oomi is down for maintenance
	public static $default_reg_membership_type = 'Affiliate';
	private static $student_reg_step2_fields = array('title','last_name','first_name','middle_name','dob','mobile_number','personal_email','secondary_email','password','course_end_date');

	public function __construct() {
		add_action('wp_head', array($this, 'wp_head'),60);
		add_action('wp_loaded', array($this, 'wp_loaded'));
		add_shortcode('ioh_student_reg', array($this, 'ioh_student_reg'));
		add_shortcode('ioh_become_a_member', array($this, 'ioh_become_a_member'));

		add_action("wp_ajax_search_existing_organisations", array($this, 'search_existing_organisations_ajax'));
		add_action("wp_ajax_nopriv_search_existing_organisations", array($this, 'search_existing_organisations_ajax'));

		add_action("wp_ajax_i_will_attend_this_event_personally_details", array($this, 'i_will_attend_this_event_personally_details'));
		add_action("wp_ajax_nopriv_i_will_attend_this_event_personally_details", array($this, 'i_will_attend_this_event_personally_details'));

		add_action("wp_ajax_lookup_member_details", array($this, 'lookup_member_details'));
		add_action("wp_ajax_nopriv_lookup_member_details", array($this, 'lookup_member_details'));

		add_action("wp_ajax_ioh_complete_paypal_reg_payment", function() {die('allowed only when not logged in');});
		add_action('wp_ajax_nopriv_ioh_complete_paypal_reg_payment', 'ioh_shortcodes::ioh_complete_paypal_reg_payment');
		add_action('wp_ajax_ioh_complete_paypal_ren_payment', 'ioh_shortcodes::ioh_complete_paypal_ren_payment');
		add_action("wp_ajax_nopriv_ioh_complete_paypal_ren_payment", function() {die('allowed only when logged in');});
		ioh_shortcodes::$paypal_client_auth['clientId'] = get_option('ioh_paypal_client_for_sdk_clientId_'.(dd_on_every_client::$is_staging ? 'sandbox' : 'live'),'');
		ioh_shortcodes::$paypal_client_auth['clientSecret'] = get_option('ioh_paypal_client_for_sdk_clientSecret_'.(dd_on_every_client::$is_staging ? 'sandbox' : 'live'),'');
	}
	
	public static function ioh_complete_paypal_reg_payment() {
		if (!isset($_POST['orderID']) || !isset($_POST['wp_user_id']) || !is_numeric($_POST['wp_user_id']) || !isset($_POST['nonce']) || is_user_logged_in()) {
			die('Wrong params');
		}
		if ($_POST['nonce'] != hash('sha256','RLDKb[kNe0gSXUl{?n+TJ1K6$d6Q87er?ykIGK7xbC'.$_POST['wp_user_id'].date('Y-m-d-H')) && $_POST['nonce'] != hash('sha256','RLDKb[kNe0gSXUl{?n+TJ1K6$d6Q87er?ykIGK7xbC'.$_POST['wp_user_id'].date('Y-m-d-H', strtotime('-1 hour'))) && $_POST['nonce'] != hash('sha256','RLDKb[kNe0gSXUl{?n+TJ1K6$d6Q87er?ykIGK7xbC'.$_POST['wp_user_id'].date('Y-m-d-H', strtotime('-2 hours')))) {
			die('<span style="color:red;">Your session to complete the payment has expired. Please refresh the page and try again.</span>');
		}
		require_once 'paypal_client_for_sdk.php';
		paypal_client_for_sdk::setIsSandbox(dd_on_every_client::$is_staging); //UNCOMMENT this line when using paypal live on live
		$response = paypal_client_for_sdk::getOrder($_POST['orderID']);
		if ($response->statusCode==200 && $response->result->status=='COMPLETED' && $_POST['orderID']==$response->result->id) {
			die('<span style="color:green;">Your payment was successful. Please wait, you are being redirected to your account.</span>--||--/become-a-member/?msg='.urlencode('Payment complete.').'&paypal_return=success&step=4&wp_user_id='.$_POST['wp_user_id'].'&payment_status=Completed&txn_id='.$_POST['orderID'].'&hash='.CommonFunctions_IOH::createExpirableHash($_POST['wp_user_id'], self::$reg_salt.'stp4', get_user_meta($_POST['wp_user_id'], 'temp_reg_started_at_stamp', true)).'&hash_paypal='.CommonFunctions_IOH::createExpirableHash($_POST['wp_user_id'], self::$reg_salt.'stp4-paypl-succes', get_user_meta($_POST['wp_user_id'], 'temp_reg_started_at_stamp', true)));
		}
		die('<span style="color:red;">Your payment was not successful.</span>');
	}
	public static function ioh_complete_paypal_ren_payment() {
		if (!isset($_POST['orderID']) || !isset($_POST['opted_out_donation']) || !isset($_POST['wp_user_id']) || !is_numeric($_POST['wp_user_id']) || !isset($_POST['nonce']) || !is_user_logged_in() || get_current_user_id()!=$_POST['wp_user_id']) {
			die('Wrong params');
		}
		if ($_POST['nonce'] != hash('sha256','RLDKb[kNe0gSXUl{?n+TJ1K6$d6Q87er?ykIGK7xbC1'.$_POST['wp_user_id'].date('Y-m-d-H')) && $_POST['nonce'] != hash('sha256','RLDKb[kNe0gSXUl{?n+TJ1K6$d6Q87er?ykIGK7xbC1'.$_POST['wp_user_id'].date('Y-m-d-H', strtotime('-1 hour'))) && $_POST['nonce'] != hash('sha256','RLDKb[kNe0gSXUl{?n+TJ1K6$d6Q87er?ykIGK7xbC1'.$_POST['wp_user_id'].date('Y-m-d-H', strtotime('-2 hours')))) {
			die('<span style="color:red;">Your session to complete the payment has expired. Please refresh the page and try again.</span>');
		}
		require_once 'paypal_client_for_sdk.php';
		paypal_client_for_sdk::setIsSandbox(dd_on_every_client::$is_staging); //UNCOMMENT this line when using paypal live on live
		$response = paypal_client_for_sdk::getOrder($_POST['orderID']);
		if ($response->statusCode==200 && $response->result->status=='COMPLETED' && $_POST['orderID']==$response->result->id) {
			$now_stamp = time();update_user_meta($_POST['wp_user_id'], 'temp_renewal_started_at_stamp', $now_stamp);
			die('<span style="color:green;">Your payment was successful. Please wait, you are being redirected to your account.</span>--||--/account/?action=payments&paypal_return_renewal=succes&payment_status=Completed&txn_id='.$_POST['orderID'].'&opted_out_donation='.$_POST['opted_out_donation'].'&hash_paypal_renewal='.CommonFunctions_IOH::createExpirableHash($_POST['wp_user_id'], self::$reg_salt.'paypl-suces-ren', $now_stamp));
		}
		die('<span style="color:red;">Your payment was not successful.</span>');
	}
	
	public function discount_code_verify($is_the_ajax=false) {
		if ($is_the_ajax) {
			if (!isset($_POST['nonce']) || !wp_verify_nonce( $_POST['nonce'], 'discount_code_verify_nonce7390')) {
				die(json_encode(array('is_error'=>1, 'response'=>'nonce failed')));
			}
			if (!isset($_POST['hash']) || !isset($_POST['wp_user_id']) || !CommonFunctions_IOH::isExpirableHashValid($_POST['hash'], $_POST['wp_user_id'], self::$discount_code_salt)) {
				die(json_encode(array('is_error'=>1, 'response'=>'Your session has expired. Please start again.')));
			}
		}
		$discount_code = trim($_POST['discount_code']);
		if (strlen($discount_code)<3) {
			if ($is_the_ajax)
				die(json_encode(array('is_error'=>1, 'response'=>'Discount Code too short')));
			else
				return array('is_error'=>1, 'response'=>'Discount Code too short');
		}
		$now_stamp = time();
		if (($discount_code_verify_wait_until = get_user_meta($_POST['wp_user_id'], 'temp_discount_code_verify_wait_until_stamp', true)) && $discount_code_verify_wait_until > $now_stamp) {
			$new_wait_until = $discount_code_verify_wait_until - $now_stamp;
			$minutes = floor($new_wait_until / 60);
			$seconds = $new_wait_until - (60 * $minutes);
			$wait = $minutes . " mins " . str_pad($seconds, 2, "0", STR_PAD_LEFT).'';
			if ($is_the_ajax)
				die(json_encode(array('is_error'=>1, 'response'=>'You must wait '.$wait.' secs for the next attempt')));
			else
				return array('is_error'=>1, 'response'=>'You must wait '.$wait.' secs for the next attempt');
		}
		$return = array();$now = date('Y-m-d H:i:s');
		$resp=OOMI::OomiRunAPI('GetEntity', array(
			'EntityName'=>'DISCOUNT_CODE',
			'Fields'=>'DiscountInPercentage,DiscountAmount,UsageLimit,NumberOfUsage,DiscountPercentage,Module,Deleted',
			'Criterias'=>array((object)["Field"=>"Active","Operator"=>"3","Rank"=>"1","Value"=>'Y'], (object)["Field"=>"ValidFrom","Operator"=>"11","Rank"=>"2","Value"=>$now], (object)["Field"=>"ExpiryDate","Operator"=>"10","Rank"=>"3","Value"=>$now], (object)["Field"=>"Description","Operator"=>"3","Rank"=>"4","Value"=>$discount_code]),
			'Logic'=>'1 AND 2 AND 3 AND 4',
			'PageNo'=>1,
			'PageSize'=>'20',
		));
		if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 700)) {
			if ($is_the_ajax)
				die(json_encode(array('is_error'=>1, 'response'=>'We cannot process this at the moment. Please try again later.')));
			else
				return array('is_error'=>1, 'response'=>'We cannot process this at the moment. Please try again later.');
		}
		if ($resp->Records && $resp->Records[0]->Deleted!='Y' && (int)$resp->Records[0]->UsageLimit>=(int)$resp->Records[0]->NumberOfUsage && ($resp->Records[0]->Module=='All' || $resp->Records[0]->Module=='Membership')) {
			$membership_price=self::getMembershipTypeFullPrice(self::$default_reg_membership_type, (bool)!get_user_meta($_POST['wp_user_id'], 'registering_as_international', true));
			if ($resp->Records[0]->DiscountInPercentage=='Y') {
				//DiscountInPercentage have no effect in case of the membership - so if it is Y the $membership_price will remain the same
//				$membership_price -= ($membership_price*$resp->Records[0]->DiscountPercentage)/100;
			} else {
				//if DiscountInPercentage is N and the DiscountAmount is 110 then the new membership price is 110
				$membership_price = $resp->Records[0]->DiscountAmount;
			}
			if ($is_the_ajax)
				die(json_encode(array('is_error'=>0, 'response'=>number_format($membership_price, 2, '.', ''))));
			else
				return array('is_error'=>0, 'response'=>$membership_price);
		}
		if (!($discount_code_verify_attempt_number = get_user_meta($_POST['wp_user_id'], 'temp_discount_code_verify_attempt_number', true))) $discount_code_verify_attempt_number=0;
		$new_discount_code_verify_attempt_number = $discount_code_verify_attempt_number+1;
		update_user_meta($_POST['wp_user_id'], 'temp_discount_code_verify_attempt_number', $new_discount_code_verify_attempt_number);
		$new_wait_until = 5; //in secs
		for ($i=1;$i<$new_discount_code_verify_attempt_number;$i++) {
			$new_wait_until *= 2;
		}
		update_user_meta($_POST['wp_user_id'], 'temp_discount_code_verify_wait_until_stamp', ($now_stamp+$new_wait_until));
		if ($is_the_ajax)
			die(json_encode(array('is_error'=>1, 'response'=>'Discount code not found.')));
		else
			return array('is_error'=>1, 'response'=>'Discount code not found.');
	}

	//used for in the event booking
	public function lookup_member_details() {
		if (!isset($_POST['nonce']) || !wp_verify_nonce( $_POST['nonce'], 'lookup_member_details_nonce24706')) {
			die(json_encode(array('error'=>'Nonce failed. Please refresh the page.')));
		}
		if (empty($_POST['membership_number']) || empty($_POST['last_name'])) {
			die(json_encode(array('error'=>'Please fill in all required fields')));
		}
		$resp=OOMI::OomiRunAPI('GetEntity', array(
			'EntityName'=>'MEMBER',
			'Fields'=>'Contact,Deleted,Archive',
			'Criterias'=>[(object)["Field"=>"MemberId","Operator"=>"3","Rank"=>"1","Value"=>$_POST['membership_number']]],
			'Logic'=>'1',
			'PageNo'=>1,
			'PageSize'=>'20'
		));
		if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 700)) {
			die(json_encode(array('error'=>'We cannot process this at the moment. Please try again later.')));
		}

		if ($resp->Records && $resp->Records[0]->Deleted!='Y' && $resp->Records[0]->Archive!='Y') {
			$resp2=OOMI::OomiRunAPI('GetEntity', array(
				'EntityName'=>'CONTACT',
				'Fields'=>'FirstName,ContactStatusName,Deleted',
				'Criterias'=>[(object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$resp->Records[0]->Contact], (object)["Field"=>"LastName","Operator"=>"3","Rank"=>"2","Value"=>$_POST['last_name']]],
				'Logic'=>'1 AND 2',
				'PageNo'=>1,
				'PageSize'=>'20'
			));
			if (!$resp2 || ($resp2->Error->ErrorCode != 200 && $resp2->Error->ErrorCode != 700)) {
				die(json_encode(array('error'=>'We cannot process this at the moment. Please try again later.')));
			}
			if ($resp2->Records && $resp2->Records[0]->ContactStatusName=='Active' && $resp2->Records[0]->Deleted!='Y') {
				die(json_encode(array('member_found'=>'1','first_name'=>$resp2->Records[0]->FirstName)));
			}
		}
		die(json_encode(array('member_found'=>'0','first_name'=>'')));
	}
	public function i_will_attend_this_event_personally_details() {
		if (!is_user_logged_in()) {
			die(json_encode(array('not_loggedin'=>1)));
		}
		if (!isset($_POST['nonce']) || !wp_verify_nonce( $_POST['nonce'], 'i_will_attend_this_event_personally_nonce84197')) {
			die(json_encode(array('error'=>'nonce failed')));
		}
		$wp_user_id = get_current_user_id();
		if (($wp_user = get_user_by('id',$wp_user_id))) {
			$OOMI_Member_RecordId = get_user_meta($wp_user_id, 'OOMI_Member_RecordId', true);
			if ($OOMI_Member_RecordId) {
				$resp=OOMI::OomiRunAPI('GetEntity', array(
					'EntityName'=>'MEMBER',
					'Fields'=>'MemberId',
					'Criterias'=>[(object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$OOMI_Member_RecordId]],
					'Logic'=>1,
					'PageNo'=>1,
					'PageSize'=>'20'
				));
				if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 700)) {
					die(json_encode(array('error'=>'We cannot process this at the moment. Please try again later.')));
				}
				$membership_number = '';
				if ($resp && $resp->Records) {
					$membership_number = $resp->Records[0]->MemberId;
				}
				$fields = array(
					'last_name'=>get_user_meta($wp_user_id, 'last_name', true),
					'first_name'=>get_user_meta($wp_user_id, 'first_name', true),
					'middle_name'=>get_user_meta($wp_user_id, 'mepr_middle_name', true),
					'membership_number'=>$membership_number,
					'email'=>$wp_user->user_email,
					'is_member'=>$membership_number ? 1 : 0
				);
			} else {
				$address = '';
				foreach (array('mepr-address-one', 'mepr-address-two', 'mepr_address_line_3', 'mepr_address_line_4', 'mepr-address-city', 'mepr-address-state', 'mepr-address-country', 'mepr-address-zip') as $meta_key) {
					if (($val = get_user_meta($wp_user_id, $meta_key, true))) {
						if ($meta_key == 'mepr-address-country') {
							$all_countries = MeprUtils::countries();
							if (isset($all_countries[$val])) $val = $all_countries[$val];
						}
						$address .= $address ? ', ' : '';
						$address .= $val;
					}
				}
				if (($title = get_user_meta($wp_user_id, 'mepr_title_name', true))) $title = ucfirst($title);
				$fields = array(
					'title'=>$title,
					'first_name'=>get_user_meta($wp_user_id, 'first_name', true),
					'last_name'=>get_user_meta($wp_user_id, 'last_name', true),
					'email'=>$wp_user->user_email,
					'job_title'=>get_user_meta($wp_user_id, 'mepr_job_title', true),
					'address'=>$address,
					'is_member'=>0
				);
			}
			die(json_encode($fields));
		}
		die(json_encode(array('error'=>'LoggedIn user could not be loaded.')));
	}
	public function search_existing_organisations_ajax() {
		if (!isset($_POST['nonce']) || !wp_verify_nonce( $_POST['nonce'], 'search_existing_organisations_nonce541')) {
			die(json_encode(array('error'=>'nonce failed')));
		}
		$keyword = $_POST['keyword'];
		$return = array();
		$fields = 'AccountFullName,EmailAddress,Telephone1,MailingAddressLine1,MailingAddressLine2,MailingAddressLine3,MailingAddressLine4,MailingAddressTown,MailingAddressPostcode,MailingAddressCountyName,MailingAddressCountryName';
		$resp=OOMI::OomiRunAPI('GetEntity', array(
			'EntityName'=>'ACCOUNT',
			'Fields'=>$fields,
			'Criterias'=>array((object)["Field"=>"AccountFullName","Operator"=>"7","Rank"=>"1","Value"=>$keyword]),
			'Logic'=>'1',
			'PageNo'=>1,
			'PageSize'=>'20',
		));
		if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 700)) {
			die(json_encode(array('error'=>'We cannot process this at the moment. Please try again later.')));
		}
		if (!$resp->Records) {
			$resp=OOMI::OomiRunAPI('GetEntity', array(
				'EntityName'=>'ACCOUNT',
				'Fields'=>$fields,
				'Criterias'=>array((object)["Field"=>"MailingAddressPostcode","Operator"=>"7","Rank"=>"1","Value"=>$keyword]),
				'Logic'=>'1',
				'PageNo'=>1,
				'PageSize'=>'20',
			));
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 700)) {
				die(json_encode(array('error'=>'We cannot process this at the moment. Please try again later.')));
			}
		}
		if ($resp->Records) {
			$all_countries = MeprUtils::countries();
			for ($i=0;$i<count($resp->Records);$i++) {
				if (($key=array_search($resp->Records[$i]->MailingAddressCountryName, $all_countries)) !== false) {
					$resp->Records[$i]->MailingAddressCountryName=$key;
				}
			}
			die(json_encode($resp->Records));
		}
		die('[]');
	}
	public function wp_head() {
		$warning_text = isset($_GET['msg']) ? str_replace(["\n","'"],['<br>',"\'"],stripslashes(trim(preg_replace('#<script(.*?)>(.*?)</script>#is', '', $_GET['msg'])))) : '';$ioh_welcome_message=null;
		if (isset($_GET['ioh_welcome_message']) && $_GET['ioh_welcome_message']==1) {
			$ioh_welcome_message=nl2br(get_option('ioh_welcome_message',''));
			$ioh_welcome_message = str_replace("\n", "", str_replace("\r", "", str_replace("'", "\'", $ioh_welcome_message)));
		}
		$warning_bg_color = isset($_GET['is_error']) && $_GET['is_error']==1 ? '#b24b4e' : '#009933';
		$expiration_warn_extra_css_class=''; ?>
		<script type="text/javascript">
			function ioh_getCookie(cname) {
				var name = cname + "=";
				//var decodedCookie = decodeURIComponent(document.cookie);
				var decodedCookie = document.cookie;
				var ca = decodedCookie.split(';');
				for(var i = 0; i <ca.length; i++) {
					var c = ca[i];
					while (c.charAt(0) == ' ') {
						c = c.substring(1);
					}
					if (c.indexOf(name) == 0) {
						return decodeURIComponent(c.substring(name.length, c.length));
					}
				}
				return "";
			}
			function ioh_setCookie(cname, cvalue, expire_days) {
				if (expire_days) {
					var expire_date=new Date();
					expire_date.setDate(expire_date.getDate() + expire_days);
				}
				cvalue=escape(cvalue) + (expire_days ? '; expires='+expire_date.toUTCString() : '') + '; path=/';
				document.cookie = cname + "=" + cvalue;
			}
		</script>
		<?php if($ioh_welcome_message) { ?>
		<script type="text/javascript">
			jQuery(function ($) {
				$('<div></div>').appendTo('body').html('<?=$ioh_welcome_message?>').dialog({
					modal: true,
					title: 'Welcome',
					zIndex: 10000,
					autoOpen: true,
					width:'80%',
					resizable: false,
					buttons: {
					  Continue: function() {
						$(this).dialog("close");
						$(this).dialog('destroy').remove();
						<?php if (isset($_GET['reg_complete']) && $_GET['reg_complete']==1) { ?>
							$.fn.request_a_grading_assessment_dialog_form();
						<?php } ?>
					  }
					},
					close: function() {
						$(this).dialog("close");
						$(this).dialog('destroy').remove();
						<?php if (isset($_GET['reg_complete']) && $_GET['reg_complete']==1) { ?>
							$.fn.request_a_grading_assessment_dialog_form();
						<?php } ?>
					}
			  });
			});
		</script><?php
		}
		if($warning_text) { ?>
		<style>
			.ioh-expiration_warn-wrapper {
				color:#ffffff;background-color:<?=$warning_bg_color?>;padding:10px;font-size:120%;
			}
			.ioh-expiration_warn-wrapper a.close-button {
				cursor:pointer;float: right;font-weight: bold;
			}
		</style>
		<script type="text/javascript">
			jQuery(function ($) {
//				var ioh_do_not_show_expiration_warning = ioh_getCookie('ioh_do_not_show_expiration_warning');
//				if (!ioh_do_not_show_expiration_warning) {
					$('header.fusion-header-wrapper+div#sliders-container').before('<div class="ioh-expiration_warn-wrapper<?=$expiration_warn_extra_css_class?>" style="display:none;"><i class="icon-flag"></i><div class="notification-content"><?=$warning_text?> <a class="close-button" title="Dismiss">x</a></div><div class="clear"></div></div>');
					$('.ioh-expiration_warn-wrapper').slideDown(1000);
//				}
				$('.ioh-expiration_warn-wrapper .notification-content .close-button').click(function () {
					$('.ioh-expiration_warn-wrapper').slideUp(800);
//					ioh_setCookie('ioh_do_not_show_expiration_warning',1,1);
				});
			});
		</script><?php
		}
	}

	private static function verify_grecaptcha($recaptcha_response = null) {
		if (in_array($_SERVER['REMOTE_ADDR'], self::$g_recaptcha_do_not_check_for_IPs)) {
			return true;
		}
		if (!$recaptcha_response && isset($_POST['g-recaptcha-response'])) $recaptcha_response = $_POST['g-recaptcha-response'];
		if (empty($recaptcha_response)) return false;
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, 'https://www.google.com/recaptcha/api/siteverify');
		curl_setopt($ch, CURLOPT_POST, 1);
		curl_setopt($ch, CURLOPT_POSTFIELDS, array('secret'=>self::$g_recaptcha_secret, 'response'=>$recaptcha_response, 'remoteip'=>$_SERVER['REMOTE_ADDR']));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		$recaptcha_resp = json_decode(curl_exec($ch));
		curl_close($ch);
		return $recaptcha_resp->success;
	}
	public static function InsertAPI_PAYMENTForMembershipRenewal($wp_user_id, array $fields, $send_email = true) {
		if (empty($fields['PaymentMethodName'])) {
			update_user_meta($wp_user_id, 'ioh_renewal_completion_started', 0);
			wp_mail('errors@douglassdigital.com', 'IOH - No PaymentMethodName provided (1)', __FILE__.' : '.__LINE__);
			wp_safe_redirect('/account/?action=payments&msg='.urlencode('No PaymentMethodName provided.').'&is_error=1');exit;
		}
		$resp=OOMI::OomiRunAPI('GetEntity', array(
			'EntityName'=>'MODULE',
			'Fields'=>'Description',
			'Criterias'=>array((object)["Field"=>"Membership","Operator"=>"3","Rank"=>"1","Value"=>'Y']),
			'Logic'=>'1',
			'PageNo'=>1,
			'PageSize'=>1
		));
		if (!$resp || $resp->Error->ErrorCode != 200 || !$resp->Records) {
			update_user_meta($wp_user_id, 'ioh_renewal_completion_started', 0);
			wp_mail('errors@douglassdigital.com', 'IOH - Could not get oomi Membership module (1)', __FILE__.' : '.__LINE__);
			wp_safe_redirect('/account/?action=payments&msg='.urlencode('Could not get oomi Membership module.').'&is_error=1');exit;
		}
		$Module = $resp->Records[0]->RecordId;
		$ModuleName = $resp->Records[0]->Description;
		$resp=OOMI::OomiRunAPI('GetEntity', array(
			'EntityName'=>'PAYMENT_METHOD',
			'Fields'=>'RecordId',
			'Criterias'=>array((object)["Field"=>"Description","Operator"=>"3","Rank"=>"1","Value"=>$fields['PaymentMethodName']]),
			'Logic'=>'1',
			'PageNo'=>1,
			'PageSize'=>1
		));
		if (!$resp || $resp->Error->ErrorCode != 200 || !$resp->Records) {
			update_user_meta($wp_user_id, 'ioh_renewal_completion_started', 0);
			wp_mail('errors@douglassdigital.com', 'IOH - Could not get oomi PAYMENT_METHOD (1)', __FILE__.' : '.__LINE__.' : '.$fields['PaymentMethodName']);
			wp_safe_redirect('/account/?action=payments&msg='.urlencode('Could not get oomi PAYMENT_METHOD - '.$fields['PaymentMethodName']).'&is_error=1');exit;
		}
		$PaymentMethod = $resp->Records[0]->RecordId;
		$wp_user = get_user_by('id', $wp_user_id);
		$first_name = get_user_meta($wp_user_id, 'first_name', true);
		$ContactName = get_user_meta($wp_user_id, 'mepr_title_name', true) .' '.$first_name.' '.get_user_meta($wp_user_id, 'last_name', true);
		$Contact = get_user_meta($wp_user_id, 'OOMI_Contact_RecordId', true);
		$Member = get_user_meta($wp_user_id, 'OOMI_Member_RecordId', true);
		$MemberName = get_user_meta($wp_user_id, 'OOMI_Member_MemberId', true);
		$fields = array(
			'EntityName'=>'API_PAYMENT',
			'Module'=>$Module,
			'ModuleName'=>$ModuleName,
			'PaymentMethod'=>$PaymentMethod,
			'ContactName'=>$ContactName,
			'Contact'=>$Contact,
			'MemberName'=>$MemberName,
			'Member'=>$Member,
			'EmailAddress'=>$wp_user->user_email,
		) + $fields;
		$resp=OOMI::OomiRunAPI('InsertAPI', $fields);
		if ($resp && $resp->Error->ErrorCode == 200) {
			$OOMI_API_PAYMENT_RecordId = json_decode($resp->Records);
			if (is_object($OOMI_API_PAYMENT_RecordId)) {
				$OOMI_API_PAYMENT_RecordId = $OOMI_API_PAYMENT_RecordId->RecordId;
			}
			$resp=OOMI::OomiRunAPI('InsertAPI', array(
				'EntityName'=>'API_PAYMENT',
				'RecordId'=>$OOMI_API_PAYMENT_RecordId,
				'TransactionId'=>'SUBS+'.$OOMI_API_PAYMENT_RecordId
			));
			if ($resp && $resp->Error->ErrorCode == 200) {
			} else {
				wp_mail('errors@douglassdigital.com', 'API_PAYMENT failed - from update', print_r($resp, true)."\n\n".print_r($fields, true));
			}
		} else {
			wp_mail('errors@douglassdigital.com', 'API_PAYMENT failed - from insert', print_r($resp, true)."\n\n".print_r($fields, true));
		}
		if ($send_email) {
			$site_url = get_site_url();
			//send the thank you email even if oomi said not ok, even with failed resp they seem to sort it on their end
			$the_ren_year = date('Y', strtotime('+'.(in_array(date('m'), ['10','11','12']) ? 1 : 0).' years'));
			$message = "<div style=\"font-family:Calibri;font-size:15px;\">Dear $first_name,<br><br>
Thank you for renewing your membership. We look forward to continuing to support your professional development in $the_ren_year.<br><br>
Here are some suggested ways to get involved and make the most of your membership:<ul>
<li>Use your AIH, MIH, FIH credentials after your name on your social media profiles and <a href=\"$site_url/member-logos-2/\">download your member logo</a>.</li>
<li><a href=\"$site_url/ioh-connect-the-institute-app-is-now-available-to-download/\">Download the IoH Connect app</a> to access all our publications including HQ magazine</li>
<li><a href=\"$site_url/login/\">Log in to our website</a> to check your contact details and access all the exclusive member resources available to you e.g. Management Guides and e-Books.</li>
<li><a href=\"$site_url/professional-development/mentoring/\">Mentor Me</a> - join our exclusive mentoring scheme.</li>
<li><a href=\"$site_url/professional-development/online-courses/\">Online courses</a> - we now have a range of online courses available for you and your teams.</li>
<li><a href=\"$site_url/events/category/webinar/\">Webinars</a> - register your free places at our webinars.</li>
<li>Social media - join the conversation on <a href=\"https://twitter.com/IoH_Online\">Twitter</a>, <a href=\"https://www.instagram.com/ioh_online/\">Instagram</a>, <a href=\"https://www.facebook.com/IoHOnline/\">Facebook</a> and <a href=\"https://www.linkedin.com/company/institute-of-hospitality/\">LinkedIn</a>.</li>
<li>Networking - join us for our weekly <a href=\"$site_url/join-us-for-coffee-and-conversation-this-morning-at-10-30-on-zoom/\">Coffee and Conversation</a> meetings on Zoom at 10.30am (GMT) every Thursday.</li></ul>
If you have any queries about your membership please do not hesitate to contact us: <a href=\"mailto:membership@instituteofhospitality.org\">membership@instituteofhospitality.org</a> or +44 (0)20 8661 4900.
<br><br><br>
Kind regards<br>
Membership Team<br>
Institute of Hospitality</div>";
			add_filter('wp_mail_content_type',function() {return "text/html";});
			wp_mail($wp_user->user_email, 'Thank you for renewing your membership', $message);
		}
	}
	
	public static function member_reg_complete_theprocess_after_API_JOIN_MEMBER($args, $wp_user_id) {
		extract($args);
		if (($OOMI_API_ABANDON_BASKET_RecordId = get_user_meta($wp_user_id,'OOMI_API_ABANDON_BASKET_RecordId',true))) {
			$fields = array(
				'EntityName'=>'API_ABANDON_BASKET',
				'RecordId'=>$OOMI_API_ABANDON_BASKET_RecordId,
				'Completed'=>'Y'
			);
			OOMI::OomiRunAPI('InsertAPI', $fields);
		}
		
		$fields = array(
			'EntityName'=>'API_CONTACT',
			'LabelName'=>$label_name,
			'PreferredName'=>$mepr_preferred_name,
			'Contact'=>$ContactSeqId,
			'PersonalEmail'=>$mepr_email,
			'BusinessEmail'=>$mepr_business_email,
			'PreferredPersonalEmail'=>$mepr_preferred_email=='personal' ? 'Y' : 'N',
			'PreferredBusinessEmail'=>$mepr_preferred_email=='business' ? 'Y' : 'N',
			'ModifySection1'=>'Y',
			'MailingAddressLine1'=>$addr1,
			'MailingAddressLine2'=>$addr2,
			'MailingAddressLine3'=>$addr3,
			'MailingTown'=>$city,
			'MailingPostcode'=>$zip,
			'MailingCounty'=>$county_record_id,
			'MailingCountyName'=>$county,
			'MailingCountry'=>$country_record_id,
			'MailingCountryName'=>$country,
			'Telephone'=>$mepr_preferred_telephone=='personal' ? $mepr_phone_number : $mepr_business_telephone,
			'SecondaryTelephone'=>$mepr_preferred_telephone=='business' ? $mepr_phone_number : $mepr_business_telephone,
			'Mobile'=>$mepr_mobile,
			'BillingAddressLine1'=>$b_addr1,
			'BillingAddressLine2'=>$b_addr2,
			'BillingAddressLine3'=>$b_addr3,
			'BillingTown'=>$b_city,
			'BillingPostcode'=>$b_zip,
			'BillingCounty'=>$b_county_record_id,
			'BillingCountyName'=>$b_county,
			'BillingCountry'=>$b_country_record_id,
			'BillingCountryName'=>$b_country,
			'PreferredPersonalAddress'=>$mepr_preferred_address=='personal' ? 'Y' : 'N',
			'PreferredBusinessAddress'=>$mepr_preferred_address=='business' ? 'Y' : 'N',
			'ModifySection2'=>'Y',
		);
		OOMI::OomiRunAPI('InsertAPI', $fields);

		$fields = array(
			'EntityName'=>'API_DIRECTORY_DETAILS',
			'ContactRecordId'=>$ContactSeqId,
			'DirectoryJobTitle'=>$directory_job_title
		);
		$resp=OOMI::OomiRunAPI('InsertAPI', $fields);
		if (!$resp || $resp->Error->ErrorCode != 200) {
			wp_die('DirectoryJobTitle could not be updated in OOMI');
		}
		update_user_meta($wp_user_id, 'OOMI_API_JOIN_MEMBER_RecordId', $OOMI_api_join_member_RecordId);
		update_user_meta($wp_user_id, 'OOMI_Member_RecordId', $Member_RecordId);
		update_user_meta($wp_user_id, 'OOMI_Contact_RecordId', $ContactSeqId);
		update_user_meta($wp_user_id, 'OOMI_Member_MemberId', $MemberId);
		global $wpdb;
		$transaction = new MeprTransaction();
		$IOH_mepr_product_admin_fee = MeprUtils::format_float((float)get_post_meta($thepost->ID, 'IOH_mepr_product_admin_fee', true));
		$IOH_mepr_product_vat = (float)get_post_meta($thepost->ID, 'IOH_mepr_product_vat', true);
		$IOH_mepr_product_constant = (float)get_post_meta($thepost->ID, 'IOH_mepr_product_constant', true);
		if ($wp_user_id && ($trans_id = $wpdb->get_var($wpdb->prepare('SELECT id FROM wp_mepr_transactions WHERE user_id=%d ORDER BY id DESC LIMIT 1',$wp_user_id)))) {
			$transaction->id = $trans_id;
		}
		//from 01/11/18 - 31/12/18 in oomi the NextRenewalDate is set to 01/01/2020
		$transaction->load_from_array(array('product_id'=>$thepost->ID, 'amount'=>$membership_price, 'total'=>$membership_price, 'status'=>'complete', 'gateway'=>'manual', 'created_at'=>date('Y-m-d'), 'expires_at'=>date('Y-01-01', strtotime('+'.(in_array(date('m'), ['11','12']) ? '2' : '1').' years')),'IOH_admin_fee'=>$IOH_mepr_product_admin_fee,'IOH_vat'=>$IOH_mepr_product_vat,'IOH_constant'=>$IOH_mepr_product_constant));
		$transaction->send_welcome = true;
		$transaction->user_id = $wp_user_id;
		$transaction->store();
		$member = new MeprUser($wp_user_id);
		update_user_meta($wp_user_id, 'wp_capabilities', array(get_option('default_role','subscriber')=>true));
		delete_user_meta($wp_user_id, 'oomi_password_temp_user');
		delete_user_meta($wp_user_id, 'temp_reg_started_from_linkedin');
		delete_user_meta($wp_user_id, 'temp_reg_started_at_stamp');
		delete_user_meta($wp_user_id, 'temp_discount_code_verify_attempt_number');
		delete_user_meta($wp_user_id, 'temp_discount_code_verify_wait_until_stamp');
		$subj = 'The user '.$wp_user->display_name.' ('.$wp_user->user_email.') has just purchased '.self::$default_reg_membership_type.' Membership';
		wp_mail('membership@instituteofhospitality.org', $subj, "Dear Admin, \n$subj.\n\nBW,\n".get_option('blogname'));
		$subj = 'Welcome to the '.get_option('blogname');
		$site_url = get_site_url();
		$msg = "Dear ".($mepr_preferred_name ? $mepr_preferred_name : $first_name).",\n
Thank you for completing our online membership application. I am delighted to welcome you to the Institute of Hospitality.\n\n
Your membership number is $MemberId.\n\n
You are now an ".self::$default_reg_membership_type." member. To be assessed for a higher grade of membership which would give you much valued professional credentials, please upload your CV and any qualification/course certificates to your profile $site_url/account/. There is no additional charge for this if you upgrade within the next 12 months.\n\n
You have full access to exclusive member-only content on our website. Your login details are the email address and password you selected when completing your application. Use them to access our management standards, management guides, e-learning material and more on our website. You can also now register online for your free place at our forthcoming webinars - $site_url\n\n
I do hope you will make full use of your membership. Please contact me if you have any questions - rosalyn.berry@instituteofhospitality.org or call +44 (0)20 8661 4900.\n\n\n
Kind regards,\nRosalyn Berry FIH\nMembership and Branch Officer";
		wp_mail($mepr_email, $subj, $msg);
	}
	public static function student_reg_complete_theprocess_after_API_JOIN_MEMBER($args, &$wp_user_id=null, $send_extra=false) {
		extract($args);
		
		//update the contact secondary email
		$fields = array(
			'EntityName'=>'API_CONTACT',
			'LabelName'=>$label_name,
			'PreferredName'=>$label_name,
			'Contact'=>$ContactSeqId,
			'PersonalEmail'=>$personal_email,
			'BusinessEmail'=>$secondary_email,
			'PreferredPersonalEmail'=>'Y',
			'PreferredBusinessEmail'=>'N',
			'ModifySection1'=>'Y',

			'Mobile'=>$mobile_number,
			'ModifySection2'=>'Y',
		);
		if ($send_extra) {
			$fields['Telephone'] = $send_extra['Telephone'];
			$fields['SecondaryTelephone'] = $send_extra['SecondaryTelephone'];
		}
		OOMI::OomiRunAPI('InsertAPI', $fields);
		//at this point do a Contact - Account relationship in oomi is between the student and his university an redir5ect to step 2 with thank you message
		$fields = array(
			'EntityName'=>'CONTACT_RELATIONSHIP', //OR ACCOUNT_CONTACT_RELATIONSHIP ?
			'ParentContactName'=>$oomi_univ_Salutation, //the Uni
			'ParentContact'=>$oomi_Contact_RecordId, //the Uni
			'ParentRelationship'=>'',
			'ChildContactName'=>$title_name .' '.$first_name.' '.$last_name,
			'ChildContact'=>$ContactSeqId, //the student - the ContactSeqId from above
			'ChildRelationship'=>'',
			'ShortDescription'=>$oomi_univ_Salutation. ' - '.$title_name .' '.$first_name.' '.$last_name,
			'EffectiveDate'=>date('Y-m-d H:i:s')
		);
		$resp4=OOMI::OomiRunAPI('InsertAPI', $fields);
		if (!$resp4 || $resp4->Error->ErrorCode != 200) {
//			wp_mail('errors@douglassdigital.com','IOH STUDENT CONTACT_RELATIONSHIP WAS NOT SUCCESS','personal_email: '.$personal_email.', Fields: '.print_r($fields, true));
//					wp_safe_redirect('/student-registration/?msg='.urlencode('Sorry, we couldn\'t process your application at this time. Please wait few minutes and try again.').'&is_error=1');exit;
		}
		if (!$wp_user_id) {
			global $wpdb;
			try {
				$member = new MeprUser();
				$member->load_from_array(array('user_login'=>$personal_email, 'user_email'=>$personal_email, 'first_name'=>$first_name, 'last_name'=>$last_name));
				$member->send_notification = false;
				$member->password = $password;
				$member->set_password($password);
				$wp_user_id = $member->store();
				update_user_meta($wp_user_id, 'temp_reg_started_at_stamp', time());
				update_user_meta($wp_user_id, 'mepr_email', $personal_email);
				update_user_meta($wp_user_id, 'wp_capabilities', array(get_option('default_role','subscriber')=>true));
				update_user_meta($wp_user_id, 'mepr_title_name', $title_name);
				update_user_meta($wp_user_id, 'mepr_middle_name', $middle_name);
				update_user_meta($wp_user_id, 'mepr_date_of_birth', $dob);
				update_user_meta($wp_user_id, 'mepr_mobile', $mobile_number);
				update_user_meta($wp_user_id, 'billing_email', $secondary_email);
				update_user_meta($wp_user_id, 'ioh_course_end_date', $course_end_date);
			} catch(Exception $e) {
				wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('Error: '.$e->getMessage()).'&is_error=1');exit;
			}
			$transaction = new MeprTransaction();
			if (!($membership_type_post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_MEMBER_Category_RecordId\' AND meta_value=%d',$MemberCategory)))) $membership_type_post_id=0;
			$IOH_mepr_product_admin_fee = MeprUtils::format_float((float)get_post_meta($membership_type_post_id, 'IOH_mepr_product_admin_fee', true));
			$IOH_mepr_product_vat = (float)get_post_meta($membership_type_post_id, 'IOH_mepr_product_vat', true);
			$IOH_mepr_product_constant = (float)get_post_meta($membership_type_post_id, 'IOH_mepr_product_constant', true);
			if ($wp_user_id && ($trans_id = $wpdb->get_var($wpdb->prepare('SELECT id FROM wp_mepr_transactions WHERE user_id=%d ORDER BY id DESC LIMIT 1',$wp_user_id)))) {
				$transaction->id = $trans_id;
			}
			//from 01/11/18 - 31/12/18 in oomi the NextRenewalDate is set to 01/01/2020
			$transaction->load_from_array(array('product_id'=>$membership_type_post_id, 'amount'=>0, 'total'=>0, 'status'=>'complete', 'gateway'=>'manual', 'created_at'=>date('Y-m-d'), 'expires_at'=>date('Y-01-01', strtotime('+'.(in_array(date('m'), ['11','12']) ? '2' : '1').' years')),'IOH_admin_fee'=>$IOH_mepr_product_admin_fee,'IOH_vat'=>$IOH_mepr_product_vat,'IOH_constant'=>$IOH_mepr_product_constant));
			$transaction->send_welcome = false;
			$transaction->user_id = $wp_user_id;
			$transaction->store();
		}
		update_user_meta($wp_user_id, 'OOMI_API_JOIN_MEMBER_RecordId', $OOMI_api_join_member_RecordId);
		update_user_meta($wp_user_id, 'OOMI_Member_RecordId', $Member_RecordId);
		update_user_meta($wp_user_id, 'OOMI_Contact_RecordId', $ContactSeqId);
		update_user_meta($wp_user_id, 'OOMI_Member_MemberId', $MemberId);
		delete_user_meta($wp_user_id, 'temp_reg_started_at_stamp');
		delete_user_meta($wp_user_id, 'ioh_student_reg_complete_theprocess_after_API_JOIN_MEMBER');
		$site_url = get_site_url();
		$subj = 'Welcome to the '.get_option('blogname');
		$msg = "Dear ".$first_name.' '.$last_name.",<br>
Congratulations! You are now a student member of the Institute of Hospitality.<br><br>
Your Membership Number is $MemberId.<br><br>
You receive free student membership through your college/university's subscription to our Education Membership Scheme (EMS). You now have access to all our online resources and benefits.<br><br>
<a href=\"$site_url/login/\">Log in to our website to access online resources to support your studies</a><br><br>
Your login details are the email address and password you used when registering.<br>
Make the most of your membership:<ul>
<li><a href=\"$site_url/professional-development/mentoring/\">Mentor Me</a> - request to be a mentee and we can match you with a senior member willing to mentor you.</li>
<li><a href=\"$site_url/new-health-and-wellbeing-resources-for-members/\">Health & Wellbeing helpline</a> - a free 24/7, 365 confidential helpline, putting you in touch with qualified counsellors and advisors who will be able to support you with counselling support, legal guidance, bereavement support and medical information.</li>
<li><a href=\"$site_url/ioh-connect-the-institute-app-is-now-available-to-download/\">IoH Connect</a> - Download our app to get immediate access to our publication including our quarterly magazine and monthly newsletters.</li>
<li>Social Media - Follow us on <a href=\"https://twitter.com/ioh_online?lang=en\">Twitter</a> @IoH_Online for all the latest news. We're on <a href=\"https://www.instagram.com/ioh_online/\">Instagram</a> and <a href=\"https://www.facebook.com/IoHOnline/\">Facebook</a> too.</li>
<li><a href=\"$site_url/professional-development/webinars/\">Webinars</a> - hosted by experts in their fields and covering a number of timely topics.</li>
<li><a href=\"$site_url/knowledge/ioh-library/\">IoH Library</a> - a selection of eBooks, journals and audio books covering hospitality, leisure, tourism, career development and business and people management.</li>
<li><a href=\"$site_url/jobs-board/\">Jobs Board</a> - find hundreds of hospitality jobs and post your CV.</li>
<li><a href=\"$site_url/login/\">IoH Privileges</a> - Log in to the member's area to get special student discounts on a range of useful products and services (please note UK only).</li>
</ul>
If you are interested in setting up an Institute of Hospitality student chapter at your university/college, please email <a href=\"mailto:ems@instituteofhospitality.org\">ems@instituteofhospitality.org</a>.<br><br>
If you are graduating this year, you can continue your membership with us once you leave your university/college by joining our <a href=\"$site_url/membership/who-are-you/graduate/\">Class of ".date('Y')."</a>.<br><br>
If you have any queries or difficulty logging in, please email me at <a href=\"mailto:membership@instituteofhospitality.org\">membership@instituteofhospitality.org</a>.<br><br>
Good luck with your studies.<br><br><br>
Roz<br>
Rosalyn Berry FIH<br>
Membership Officer";
		add_filter('wp_mail_content_type',function() {return "text/html";});
		wp_mail($personal_email, $subj, $msg);
	}
	
	
	private static function get_gocard_renewal_charge_date_missed_renewal_periods($OOMI_Member_TotalOutstanding, $interval_unit, $interval) {
		$start_date = null;$missed_renewal_periods_number = $missed_renewal_periods_amount = 0;
		$today_date=date('Y-m-d');$the_n = date('n');
		if ($the_n==12) {
			$missed_renewal_periods_number = 1;
			if ($interval_unit == 'monthly') { //gocardless_quarterly or gocardless_monthly
				//for sure only 1 quarter period is missed
				$start_date = date('Y-m-10', strtotime('+'.$interval.' months'));
				$missed_renewal_periods_amount = $OOMI_Member_TotalOutstanding;
			} else {
				$start_date = date('Y-m-10', strtotime('+1 year'));
				$missed_renewal_periods_amount = $OOMI_Member_TotalOutstanding; //the subscription will start from the next year 10/12, so charge the whole missed 1 year period
			}
		} else { //missed renewal from the last year
			if ($interval_unit == 'monthly') { //gocardless_quarterly or gocardless_monthly
				$start_date = date('Y', strtotime('-1 year')).'-12-10';
				while($today_date >= $start_date) {
					$start_date = date('Y-m-10', strtotime($start_date .' +'.$interval.' months'));
					$missed_renewal_periods_number++;
				}
				if ($the_n == date('n',strtotime($start_date))) {
					$start_date = date('Y-m-10', strtotime($start_date .' +'.$interval.' months'));
					$missed_renewal_periods_number++;
				}
				$missed_renewal_periods_amount = round($OOMI_Member_TotalOutstanding*$missed_renewal_periods_number,2);
			} else {
				$start_date = date('Y-12-10');
				$missed_renewal_periods_number = 1;
				$missed_renewal_periods_amount = $OOMI_Member_TotalOutstanding; //the subscription will start from the next year 10/12, so charge the whole missed 1 year period
			}
		}
		return [$start_date, $missed_renewal_periods_number, $missed_renewal_periods_amount];
	}
	public static function get_gocard_currency_from_mandate_scheme($mandate_scheme) {
		$currency = 'GBP';
		switch($mandate_scheme) {
			case 'ach':$currency = 'USD';break;case 'autogiro':$currency = 'SEK';break;case 'bacs':$currency = 'GBP';break;case 'becs':$currency = 'AUD';break;case 'becs_nz':$currency = 'NZD';break;case 'betalingsservice':$currency = 'DKK';break;case 'pad':$currency = 'CAD';break;case 'sepa_core':$currency = 'EUR';break;
		}
		return $currency;
	}
	public function wp_loaded() {
		/*if (ioh_shortcodes::$oomi_maintenance_mode['enabled'] && ioh_shortcodes::$oomi_maintenance_mode['starts']<=date('Y-m-d H:i:s') && ioh_shortcodes::$oomi_maintenance_mode['ends']>=date('Y-m-d H:i:s')
			&& (strtok($_SERVER['REQUEST_URI'], '?')=='/student-registration/' || strtok($_SERVER['REQUEST_URI'], '?')=='/become-a-member/' || substr(strtok($_SERVER['REQUEST_URI'], '?'),0, strlen('/event/'))=='/event/' || is_user_logged_in())) {
			if (is_user_logged_in()) {
				wp_destroy_current_session();
				wp_clear_auth_cookie();
			}
			wp_safe_redirect('/?msg='.urlencode('Events, students, members registrations and user portal are not available until '.date('d/m/Y H:i', strtotime(ioh_shortcodes::$oomi_maintenance_mode['ends']))).'&is_error=1');exit;
		}*/
		if (strtok($_SERVER['REQUEST_URI'], '?')=='/account/' && is_user_logged_in()) {
			if (isset($_GET['hash_gocardless_renewal']) && isset($_REQUEST['redirect_flow_id']) && isset($_GET['renewal_payment_option'])) {
				$wp_user_id = get_current_user_id();
				if (!get_user_meta($wp_user_id, 'temp_renewal_started_at_stamp', true)) {
					wp_safe_redirect('/account/?action=payments&msg='.urlencode('You have already completed the Payment.').'&is_error=1');exit;
				}
				if (!CommonFunctions_IOH::isExpirableHashValid($_GET['hash_gocardless_renewal'], $wp_user_id, self::$reg_salt.'gcardl-ren-suces')) {
					wp_safe_redirect('/account/?action=payments&msg='.urlencode('Your session to complete the Direct Debit has expired, please start again.').'&is_error=1');exit;
				}
				$OOMI_Member_TotalOutstanding = get_user_meta($wp_user_id, 'OOMI_Member_TotalOutstanding', true);
				if (!($OOMI_Member_TotalOutstanding > 0)) {
					wp_safe_redirect('/account/?action=payments&msg='.urlencode('No Total Outstanding to pay for.').'&is_error=1');exit;
				}
				$OOMI_Member_TotalOutstanding-=10; //either way take out the 10 donation. if they haven't ticked opted_out_donation, we add it to the 1st payment
				if (!($OOMI_Member_TotalOutstanding > 0)) {
					wp_safe_redirect('/account/?action=payments&msg='.urlencode('No Total Outstanding to pay for.').'&is_error=1');exit;
				}
				$redirect_flow_id = get_user_meta($wp_user_id, 'gocardless_redirect_flow_id', true);
				if ($_REQUEST['redirect_flow_id'] != $redirect_flow_id) {
					wp_safe_redirect('/account/?action=payments&msg='.urlencode('redirect_flow_id is not valid.').'&is_error=1');exit;
				}
				GoCardlessFunctions::loadGoCardlessClient();
				if (!GoCardlessFunctions::$gocardless_client) {
					wp_safe_redirect('/account/?action=payments&msg='.urlencode('gocardless_client could not be created').'&is_error=1');exit;
				}
				try {
					$redirect_flow_complete = GoCardlessFunctions::$gocardless_client->redirectFlows()->complete($redirect_flow_id,['params'=>['session_token'=>CommonFunctions_IOH::createExpirableHash($wp_user_id, self::$reg_salt.'gcardl-ren-session_token', get_user_meta($wp_user_id, 'temp_renewal_started_at_stamp', true),false)]]);
				} catch (Exception $e) {
					if (dd_on_every_client::$is_admin_looking) {
						echo '<pre>';
						var_dump($e);
						exit;
					}
					wp_mail('errors@douglassdigital.com', 'IOH - GoCardless Exception thrown1', print_r($e,true));
					wp_safe_redirect('/account/?action=payments&msg='.urlencode($e->getMessage()).'&is_error=1');exit;
				}
				if (!$redirect_flow_complete) {
					wp_safe_redirect('/account/?action=payments&msg='.urlencode('Could not complete the redirect_flow').'&is_error=1');exit;
				}
				$links = $redirect_flow_complete->links;
				$gocardless_mandate = $links->mandate;
				update_user_meta($wp_user_id, 'gocardless_mandate', $gocardless_mandate);
				$mandate_obj = GoCardlessFunctions::$gocardless_client->mandates()->get($gocardless_mandate);
				if (!($membership_types = DD_memberpress_extension::dd_mepr_get_user_membership_types($wp_user_id, 'p.post_title'))) {
					wp_safe_redirect('/account/?action=payments&msg='.urlencode('You do not have active membership.').'&is_error=1');exit;
				}
				$membership_type = $membership_types[0];
				
				$interval_unit=$_GET['renewal_payment_option'] == 'gocardless_annual' ? 'yearly' : 'monthly';
				$interval=$_GET['renewal_payment_option'] == 'gocardless_quarterly' ? 3 : 1;
				$OOMI_Member_TotalOutstanding = round($OOMI_Member_TotalOutstanding / ($_GET['renewal_payment_option'] == 'gocardless_annual' ? 1 : ($_GET['renewal_payment_option'] == 'gocardless_quarterly' ? 4 : 12)), 2);
				list($start_date, $missed_renewal_periods_number, $missed_renewal_periods_amount) = self::get_gocard_renewal_charge_date_missed_renewal_periods($OOMI_Member_TotalOutstanding, $interval_unit, $interval);
				try {
					$subscription = GoCardlessFunctions::$gocardless_client->subscriptions()->create(['params'=>[
						'name'=>'Renewal for membership "'.$membership_type.'"',
						'amount'=>round($OOMI_Member_TotalOutstanding*100), //Amount in pence
						'currency'=>ioh_shortcodes::get_gocard_currency_from_mandate_scheme($mandate_obj->scheme),
						'month'=>$interval_unit=='yearly' ? 'december' : null,
						'day_of_month'=>10,
						'interval_unit'=>$interval_unit,
						'interval'=>$interval,
						'start_date'=>$start_date,
						'links'=>['mandate'=>$gocardless_mandate]
					]]);
				} catch (Exception $e) {
					if (dd_on_every_client::$is_admin_looking) {
						echo '<pre>';
						var_dump($e);
						exit;
					}
					wp_mail('errors@douglassdigital.com', 'IOH - GoCardless Exception thrown2', print_r($e,true));
					wp_safe_redirect('/account/?action=payments&msg='.urlencode($e->getMessage()).'&is_error=1');exit;
				}
				if ($missed_renewal_periods_amount > 0 || ($_GET['opted_out_donation'] ?? '')!=1) {
					try {
						$descr = '';$amount=0;
						if ($missed_renewal_periods_amount > 0) {
							if (date('n')==12 && $missed_renewal_periods_number==1) {
								$descr2 = 'payment for the first instalment.';
							} else {
								$descr2 = '';$last_year=date('Y', strtotime('-1 year'));$this_year=date('Y');
								if ($_GET['renewal_payment_option'] == 'gocardless_monthly') {
									$descr2 = "As your membership renewal was due by 31st December $last_year and your membership is covered from December $last_year to November $this_year, we will be collecting the payment amount from December $last_year to this current month and your first direct debit instalment will start the following month.";
								} else if ($_GET['renewal_payment_option'] == 'gocardless_quarterly') {
									$quarterly_months_for_collection=['March','June','September'];
									if (date('m-d')>='06-10') {
										$quarterly_months_for_collection=['September'];
									} else if (date('m-d')>='03-10') {
										$quarterly_months_for_collection=['June','September'];
									}
									$descr2 = "As your membership renewal was due by 31st December $last_year and your membership is covered from December $last_year to November $this_year, we will be collecting the payment amount from December to $quarterly_months_for_collection[0] $this_year. Your next direct debit will be ".(count($quarterly_months_for_collection)>1 ? (count($quarterly_months_for_collection)>2 ? "$quarterly_months_for_collection[1] $this_year then $quarterly_months_for_collection[2] $this_year and " : "$quarterly_months_for_collection[1] $this_year and ") : '')."continuing a December, March, June, September cycle thereafter.";
								} else if ($_GET['renewal_payment_option'] == 'gocardless_annual') {
									$descr2 = "As your membership renewal was due by 31st December $last_year and your membership is covered from December $last_year to November $this_year, we can confirm your annual payment will cover this period.";
								}
							}
							$descr .= 'Renewal for membership "'.substr($membership_type,0,50).'" - '.$descr2;
							$amount+=$missed_renewal_periods_amount;
						}
						if (($_GET['opted_out_donation'] ?? '')!=1) {
							$descr .= $descr ? ' Including ' : '';
							$descr .= '£10 charitable donation to the Institute of Hospitality\'s Bursary Fund.';
							$amount+=10;
						}
						$gp=GoCardlessFunctions::$gocardless_client->payments()->create(['params'=>[
							'description'=>$descr,
							'amount'=>round($amount*100), //Amount in pence
							'currency'=>ioh_shortcodes::get_gocard_currency_from_mandate_scheme($mandate_obj->scheme),
							'links'=>['mandate'=>$gocardless_mandate],
						]]);
						update_user_meta($wp_user_id, 'ioh_send_gocard_payment_to_oomi1', ['gc_id'=>$gp->id, 'gc_status'=>$gp->status, 'description'=>$descr, 'amount'=>round($amount*100), 'last_updated'=>date('Y-m-d H:i:s')]);
					} catch (Exception $e) {
						if (dd_on_every_client::$is_admin_looking) {
							echo '<pre>';
							var_dump($e);
							exit;
						}
						wp_mail('errors@douglassdigital.com', 'IOH - GoCardless Exception thrown3', print_r($e,true));
						wp_safe_redirect('/account/?action=payments&msg='.urlencode($e->getMessage()).'&is_error=1');exit;
					}
				}
				update_user_meta($wp_user_id, 'gocardless_subscription', $subscription->id);
				update_user_meta($wp_user_id, 'ioh_renewal_payment_method', 'gocardless');
				update_user_meta($wp_user_id, 'ioh_renewal_opted_out_donation', isset($_GET['opted_out_donation']) ? $_GET['opted_out_donation'] : 0);
				delete_user_meta($wp_user_id, 'temp_renewal_started_at_stamp');
				update_user_meta($wp_user_id, 'OOMI_Member_TotalOutstanding', 0);
				wp_safe_redirect('/account/?action=payments&msg='.urlencode('Payment complete.'));exit;
			}
			if (isset($_GET['paypal_return_renewal']) && isset($_GET['hash_paypal_renewal']) && $_GET['paypal_return_renewal']== 'succes' && isset($_REQUEST['payment_status']) && $_REQUEST['payment_status']=='Completed') {
				$wp_user_id = get_current_user_id();
				if ($_GET['paypal_return_renewal']== 'succes' && !CommonFunctions_IOH::isExpirableHashValid($_GET['hash_paypal_renewal'], $wp_user_id, self::$reg_salt.'paypl-suces-ren')) {
					wp_safe_redirect('/account/?action=payments&msg='.urlencode('Your session to complete the Payment has expired, please start again.').'&is_error=1');exit;
				}
				global $wpdb;
				if (($ioh_renewal_completion_started = $wpdb->get_var($wpdb->prepare('SELECT meta_value FROM wp_usermeta WHERE user_id=%d AND meta_key=%s',$wp_user_id,'ioh_renewal_completion_started'))) && $ioh_renewal_completion_started > time()-18000) { //if this bit was already hit
					$temp_renewal_started_at_stamp = $wpdb->get_var($wpdb->prepare('SELECT meta_value FROM wp_usermeta WHERE user_id=%d AND meta_key=%s',$wp_user_id,'temp_renewal_started_at_stamp'));
					while ($temp_renewal_started_at_stamp) {
						sleep(3);
						$temp_renewal_started_at_stamp = $wpdb->get_var($wpdb->prepare('SELECT meta_value FROM wp_usermeta WHERE user_id=%d AND meta_key=%s',$wp_user_id,'temp_renewal_started_at_stamp'));
					}
					wp_safe_redirect('/account/?action=payments&msg='.urlencode('Payment complete.'));exit;
				}
				update_user_meta($wp_user_id, 'ioh_renewal_completion_started', time());
				if (!($membership_types = DD_memberpress_extension::dd_mepr_get_user_membership_types($wp_user_id, 'p.post_title'))) {
					update_user_meta($wp_user_id, 'ioh_renewal_completion_started', 0);
					wp_mail('errors@douglassdigital.com', 'IOH - You do not have active membership (1)', __FILE__.' : '.__LINE__);
					wp_safe_redirect('/account/?action=payments&msg='.urlencode('You do not have active membership.').'&is_error=1');exit;
				}
				$membership_type = $membership_types[0];
				$OOMI_Member_TotalOutstanding = get_user_meta($wp_user_id, 'OOMI_Member_TotalOutstanding', true);
				if (!($OOMI_Member_TotalOutstanding > 0)) {
					update_user_meta($wp_user_id, 'ioh_renewal_completion_started', 0);
					wp_mail('errors@douglassdigital.com', 'IOH - No Total Outstanding to pay for (1)', __FILE__.' : '.__LINE__);
					wp_safe_redirect('/account/?action=payments&msg='.urlencode('No Total Outstanding to pay for.').'&is_error=1');exit;
				}
				if (isset($_GET['opted_out_donation']) && $_GET['opted_out_donation']==1) {
					$OOMI_Member_TotalOutstanding-=10;
					if (!($OOMI_Member_TotalOutstanding > 0)) {
						wp_safe_redirect('/account/?action=payments&msg='.urlencode('No Total Outstanding to pay for.').'&is_error=1');exit;
					}
				}
				ioh_shortcodes::InsertAPI_PAYMENTForMembershipRenewal($wp_user_id,array(
					'PaymentMethodName' => 'Credit Card/New',
					'ShortDescription' => 'Renewal for membership "'.$membership_type.'"',
					'Amount' => $OOMI_Member_TotalOutstanding,
					'OptedOutDonation' => isset($_GET['opted_out_donation']) && $_GET['opted_out_donation']==1 ? 'Y' : 'N'
				));
				update_user_meta($wp_user_id, 'ioh_renewal_payment_method', 'paypal');
				update_user_meta($wp_user_id, 'ioh_renewal_opted_out_donation', isset($_GET['opted_out_donation']) && $_GET['opted_out_donation']==1 ? 1 : 0);
				if (!isset($_REQUEST['txn_id'])) {
					wp_mail('errors@douglassdigital.com', 'IOH - no txn_id from paypal provided on renewal', print_r($_REQUEST,true)."\n".print_r($_GET,true));
				}
				update_user_meta($wp_user_id, 'paypal_renewal_txn_id_'.date('Y-m-d'), isset($_REQUEST['txn_id']) ? $_REQUEST['txn_id'] : '');
				delete_user_meta($wp_user_id, 'temp_renewal_started_at_stamp');
				update_user_meta($wp_user_id, 'OOMI_Member_TotalOutstanding', 0);
				wp_safe_redirect('/account/?action=payments&msg='.urlencode('Payment complete.'));exit;
			}
			
			if (isset($_POST['submit_totaloutstanding_payment'])) {
				if (empty($_POST['renewal_payment_option']) || !in_array($_POST['renewal_payment_option'],['gocardless_annual','gocardless_quarterly','gocardless_monthly','paypal','invoice'])) {
					wp_safe_redirect('/account/?action=payments&msg='.urlencode('Please choose one of the payment options').'&is_error=1');exit;
				}
				$wp_user_id = absint(get_current_user_id());
				if (in_array($_POST['renewal_payment_option'],['gocardless_annual','gocardless_quarterly','gocardless_monthly'])) {
					$OOMI_Member_TotalOutstanding = get_user_meta($wp_user_id, 'OOMI_Member_TotalOutstanding', true);
					if (!($OOMI_Member_TotalOutstanding > 0)) {
						wp_safe_redirect('/account/?action=payments&msg='.urlencode('No Total Outstanding to pay for.').'&is_error=1');exit;
					}
					$OOMI_Member_TotalOutstanding-=10; //either way take out the 10 donation. if they haven't ticked opted_out_donation, we add it to the 1st payment
					if (!($OOMI_Member_TotalOutstanding > 0)) {
						wp_safe_redirect('/account/?action=payments&msg='.urlencode('No Total Outstanding to pay for.').'&is_error=1');exit;
					}
					if (!($membership_types = DD_memberpress_extension::dd_mepr_get_user_membership_types($wp_user_id, 'p.post_title'))) {
						wp_safe_redirect('/account/?action=payments&msg='.urlencode('You do not have active membership.').'&is_error=1');exit;
					}
					$membership_type = $membership_types[0];
					GoCardlessFunctions::loadGoCardlessClient();
					if (!GoCardlessFunctions::$gocardless_client) {
						wp_safe_redirect('/account/?action=payments&msg='.urlencode('Could not create Gocardless client').'&is_error=1');exit;
					}
					$create_new_subscription = true;
					if (($gocardless_mandate = get_user_meta($wp_user_id, 'gocardless_mandate', true))) {
						try {
							$gocardless_mandate2 = GoCardlessFunctions::$gocardless_client->mandates()->get($gocardless_mandate);
						} catch (Exception $e) {
							if (dd_on_every_client::$is_admin_looking) {
								echo '<pre>';
								var_dump($e);
								exit;
							}
							wp_mail('errors@douglassdigital.com', 'IOH - GoCardless Exception thrown4', print_r($e,true));
							wp_safe_redirect('/account/?action=payments&msg='.urlencode('GoCardless mandate not found.').'&is_error=1');exit;
						}
						if ($gocardless_mandate2->status!='active') {
							$gocardless_mandate = $gocardless_subscription = null;
							delete_user_meta($wp_user_id, 'gocardless_mandate');
							delete_user_meta($wp_user_id, 'gocardless_subscription');
						} else if (!($gocardless_subscription = get_user_meta($wp_user_id, 'gocardless_subscription', true))) {
							$all_mandate_subscriptions = GoCardlessFunctions::$gocardless_client->subscriptions()->list([
								"params" => ["mandate" =>$gocardless_mandate]
							]);
							if ($all_mandate_subscriptions->records) {
								foreach ($all_mandate_subscriptions->records as $sub_obj) {
									if ($sub_obj->status == 'active') {
										update_user_meta($wp_user_id, 'gocardless_subscription', ($gocardless_subscription=$sub_obj->id));break 1;
									}
								}
							}
						}
					}
					if ($gocardless_mandate && $gocardless_subscription) {
						try {
							$gocardless_subscription2 = GoCardlessFunctions::$gocardless_client->subscriptions()->get($gocardless_subscription);
						} catch (Exception $e) {
							if (dd_on_every_client::$is_admin_looking) {
								echo '<pre>';
								var_dump($e);
								exit;
							}
							wp_mail('errors@douglassdigital.com', 'IOH - GoCardless Exception thrown4.1', print_r($e,true));
							wp_safe_redirect('/account/?action=payments&msg='.urlencode('GoCardless subscription not found.').'&is_error=1');exit;
						}
						if (!in_array($gocardless_subscription2->status, ['active', 'pending_customer_approval'])) {
							$gocardless_subscription = null;
							delete_user_meta($wp_user_id, 'gocardless_subscription');
						}
					}
					$OOMI_Member_TotalOutstanding = round($OOMI_Member_TotalOutstanding / ($_POST['renewal_payment_option'] == 'gocardless_annual' ? 1 : ($_POST['renewal_payment_option'] == 'gocardless_quarterly' ? 4 : 12)), 2);
					if ($gocardless_mandate && $gocardless_subscription) {
						if (($gocardless_subscription2->interval_unit == 'yearly' && $_POST['renewal_payment_option'] == 'gocardless_annual') || ($gocardless_subscription2->interval_unit == 'monthly' && $gocardless_subscription2->interval == 3 && $_POST['renewal_payment_option'] == 'gocardless_quarterly') || ($gocardless_subscription2->interval_unit == 'monthly' && $gocardless_subscription2->interval == 1 && $_POST['renewal_payment_option'] == 'gocardless_monthly')) {
							//the subscription is the same - update it
							try {
								if ($gocardless_subscription2->status=='active')
								GoCardlessFunctions::$gocardless_client->subscriptions()->update($gocardless_subscription,['params'=>['name'=>'Renewal for membership "'.$membership_type.'"',"amount"=>round($OOMI_Member_TotalOutstanding*100)]]);
								$create_new_subscription = false;
								//the var above sets it this payment not to be reached again i.e. ioh_send_gocard_payment_to_oomi2 used only once
								if (($_POST['opted_out_donation'] ?? '')!=1) {
									$mandate_obj = GoCardlessFunctions::$gocardless_client->mandates()->get($gocardless_mandate);
									try {
										$gp=GoCardlessFunctions::$gocardless_client->payments()->create(['params'=>[
											'description'=>'£10 charitable donation to the Institute of Hospitality\'s Bursary Fund.',
											'amount'=>round(10*100), //Amount in pence
											'currency'=>ioh_shortcodes::get_gocard_currency_from_mandate_scheme($mandate_obj->scheme),
											'links'=>['mandate'=>$gocardless_mandate]
										]]);
										update_user_meta($wp_user_id, 'ioh_send_gocard_payment_to_oomi2', ['gc_id'=>$gp->id, 'gc_status'=>$gp->status, 'description'=>'£10 charitable donation to the Institute of Hospitality\'s Bursary Fund.', 'amount'=>round(10*100), 'last_updated'=>date('Y-m-d H:i:s')]);
									} catch (Exception $e) {
										if (dd_on_every_client::$is_admin_looking) {
											echo '<pre>';
											var_dump($e);
											exit;
										}
										wp_mail('errors@douglassdigital.com', 'IOH - GoCardless Exception thrown77', print_r($e,true));
										wp_safe_redirect('/account/?action=payments&msg='.urlencode($e->getMessage()).'&is_error=1');exit;
									}
								}
							} catch (Exception $e) {
								//the subscription could not be updated most probably because it was already cancelled by the user, so just delete it in the website and carry on with the new one.
								delete_user_meta($wp_user_id, 'gocardless_subscription');
								if (dd_on_every_client::$is_admin_looking) {
									echo '<pre>';
									var_dump($e);
									exit;
								}
								wp_mail('errors@douglassdigital.com', 'IOH - GoCardless updating subscription on renewal '.$gocardless_subscription.' Exception thrown', print_r($e,true));
							}
						} else {
							delete_user_meta($wp_user_id, 'gocardless_subscription');
							try {
								if ($gocardless_subscription2->status != 'cancelled')
									GoCardlessFunctions::$gocardless_client->subscriptions()->cancel($gocardless_subscription);
							} catch (Exception $e) {
								if (dd_on_every_client::$is_admin_looking) {
									echo '<pre>';
									var_dump($e);
									exit;
								}
								wp_mail('errors@douglassdigital.com', 'IOH - GoCardless canceling subscription on renewal '.$gocardless_subscription.' Exception thrown', print_r($e,true));
							}
						}
					}
					$now_stamp = time();update_user_meta($wp_user_id, 'temp_renewal_started_at_stamp', $now_stamp);
					if ($create_new_subscription) {
						if (!$gocardless_mandate) {
							//the user is signing up for a 1st time to gocardless, redirect him to the their site ti setup the DD mandate
							$wp_user = get_user_by('id', $wp_user_id);
							$site_url = get_site_url();
							try {
								$first_name = get_user_meta($wp_user_id,'first_name',true);
								$last_name = get_user_meta($wp_user_id,'last_name',true);
								$interval_unit=$_POST['renewal_payment_option'] == 'gocardless_annual' ? 'yearly' : 'monthly';
								$interval=$_POST['renewal_payment_option'] == 'gocardless_quarterly' ? 3 : 1;
								list($start_date, $missed_renewal_periods_number, $missed_renewal_periods_amount) = self::get_gocard_renewal_charge_date_missed_renewal_periods($OOMI_Member_TotalOutstanding, $interval_unit, $interval);
								$redirect_flow = GoCardlessFunctions::$gocardless_client->redirectFlows()->create(['params'=>[
									'scheme'=>'bacs', //allow only DD from UK bank accounts
									'description'=>'Renewal for membership "'.substr($membership_type,0,19).'" (£'.$OOMI_Member_TotalOutstanding.' '.($_POST['renewal_payment_option'] == 'gocardless_annual' ? 'annual' : ($_POST['renewal_payment_option'] == 'gocardless_quarterly' ? 'quarterly' : 'monthly')).' payments).'.($start_date ? ' Starting from '.date('d/m/Y', strtotime($start_date)).'.' : ''),
									'session_token'=>CommonFunctions_IOH::createExpirableHash($wp_user_id, self::$reg_salt.'gcardl-ren-session_token', $now_stamp, false),
									'success_redirect_url'=> $site_url.'/account/?action=payments&renewal_payment_option='.urlencode($_POST['renewal_payment_option']).'&opted_out_donation='.(isset($_POST['opted_out_donation']) && $_POST['opted_out_donation']==1 ? 1 : 0).'&hash_gocardless_renewal='.CommonFunctions_IOH::createExpirableHash($wp_user_id, self::$reg_salt.'gcardl-ren-suces', $now_stamp),
									"prefilled_customer" => [
										"given_name" => $first_name,
										"family_name" => $last_name,
										"email" => $wp_user->user_email,
										"address_line1" => get_user_meta($wp_user_id,'mepr-address-one',true),
										"address_line2" => get_user_meta($wp_user_id,'mepr-address-two',true),
										"address_line3" => get_user_meta($wp_user_id,'mepr_address_line_3',true),
										"city" => get_user_meta($wp_user_id,'mepr-address-city',true),
										"region" => get_user_meta($wp_user_id,'mepr-address-state',true),
										"country_code" => get_user_meta($wp_user_id,'mepr-address-country',true),
										"postal_code" => get_user_meta($wp_user_id,'mepr-address-zip',true),
										"company_name" => $first_name.' '.$last_name.(($billing_company = get_user_meta($wp_user_id,'billing_company',true)) ? ' ('.$billing_company.')' : '')
									]
								]]);
							} catch (Exception $e) {
								if (dd_on_every_client::$is_admin_looking) {
									echo '<pre>';
									var_dump($e);
									exit;
								}
								wp_mail('errors@douglassdigital.com', 'IOH - GoCardless Exception thrown5', print_r($e,true));
								wp_safe_redirect('/account/?action=payments&msg='.urlencode($e->getMessage()).'&is_error=1');exit;
							}
							if (!$redirect_flow) {
								wp_safe_redirect('/account/?action=payments&msg='.urlencode('Could not create Gocardless redirect_flow').'&is_error=1');exit;
							} else {
								update_user_meta($wp_user_id, 'gocardless_redirect_flow_id', $redirect_flow->id);
								header('Location: '.$redirect_flow->redirect_url);exit;
							}
						}
						$interval_unit=$_POST['renewal_payment_option'] == 'gocardless_annual' ? 'yearly' : 'monthly';
						$interval=$_POST['renewal_payment_option'] == 'gocardless_quarterly' ? 3 : 1;
						list($start_date, $missed_renewal_periods_number, $missed_renewal_periods_amount) = self::get_gocard_renewal_charge_date_missed_renewal_periods($OOMI_Member_TotalOutstanding, $interval_unit, $interval);
						$mandate_obj = GoCardlessFunctions::$gocardless_client->mandates()->get($gocardless_mandate);
						try {
							$subscription = GoCardlessFunctions::$gocardless_client->subscriptions()->create(['params'=>[
								'name'=>'Renewal for membership "'.$membership_type.'"',
								'amount'=>round($OOMI_Member_TotalOutstanding*100), //Amount in pence
								'currency'=>ioh_shortcodes::get_gocard_currency_from_mandate_scheme($mandate_obj->scheme),
								'month'=>$interval_unit=='yearly' ? 'december' : null,
								'day_of_month'=>10,
								'interval_unit'=>$interval_unit,
								'interval'=>$interval,
								'start_date' => $start_date,
								'links'=>['mandate'=>$gocardless_mandate],
							]]);
						} catch (Exception $e) {
							if (dd_on_every_client::$is_admin_looking) {
								echo '<pre>';
								var_dump($e);
								exit;
							}
							wp_mail('errors@douglassdigital.com', 'IOH - GoCardless Exception thrown6', print_r($e,true));
							wp_safe_redirect('/account/?action=payments&msg='.urlencode($e->getMessage()).'&is_error=1');exit;
						}
						if ($missed_renewal_periods_amount>0 || ($_POST['opted_out_donation'] ?? '')!=1) {
							try {
								$descr = '';$amount=0;
								if ($missed_renewal_periods_amount > 0) {
									if (date('n')==12 && $missed_renewal_periods_number==1) {
										$descr2 = 'payment for the first instalment.';
									} else {
										$descr2 = '';$last_year=date('Y', strtotime('-1 year'));$this_year=date('Y');
										if ($_POST['renewal_payment_option'] == 'gocardless_monthly') {
											$descr2 = "As your membership renewal was due by 31st December $last_year and your membership is covered from December $last_year to November $this_year, we will be collecting the payment amount from December $last_year to this current month and your first direct debit instalment will start the following month.";
										} else if ($_POST['renewal_payment_option'] == 'gocardless_quarterly') {
											$quarterly_months_for_collection=['March','June','September'];
											if (date('m-d')>='06-10') {
												$quarterly_months_for_collection=['September'];
											} else if (date('m-d')>='03-10') {
												$quarterly_months_for_collection=['June','September'];
											}
											$descr2 = "As your membership renewal was due by 31st December $last_year and your membership is covered from December $last_year to November $this_year, we will be collecting the payment amount from December to $quarterly_months_for_collection[0] $this_year. Your next direct debit will be ".(count($quarterly_months_for_collection)>1 ? (count($quarterly_months_for_collection)>2 ? "$quarterly_months_for_collection[1] $this_year then $quarterly_months_for_collection[2] $this_year and " : "$quarterly_months_for_collection[1] $this_year and ") : '')."continuing a December, March, June, September cycle thereafter.";
										} else if ($_POST['renewal_payment_option'] == 'gocardless_annual') {
											$descr2 = "As your membership renewal was due by 31st December $last_year and your membership is covered from December $last_year to November $this_year, we can confirm your annual payment will cover this period.";
										}
									}
									$descr .= 'Renewal for membership "'.substr($membership_type,0,50).'" - '.$descr2;
									$amount+=$missed_renewal_periods_amount;
								}
								if (($_POST['opted_out_donation'] ?? '')!=1) {
									$descr .= $descr ? ' Including ' : '';
									$descr .= '£10 charitable donation to the Institute of Hospitality\'s Bursary Fund.';
									$amount+=10;
								}
								$gp=GoCardlessFunctions::$gocardless_client->payments()->create(['params'=>[
									'description'=>$descr,
									'amount'=>round($amount*100), //Amount in pence
									'currency'=>ioh_shortcodes::get_gocard_currency_from_mandate_scheme($mandate_obj->scheme),
									'links'=>['mandate'=>$gocardless_mandate],
								]]);
								update_user_meta($wp_user_id, 'ioh_send_gocard_payment_to_oomi2', ['gc_id'=>$gp->id, 'gc_status'=>$gp->status, 'description'=>$descr, 'amount'=>round($amount*100), 'last_updated'=>date('Y-m-d H:i:s')]);
							} catch (Exception $e) {
								if (dd_on_every_client::$is_admin_looking) {
									echo '<pre>';
									var_dump($e);
									exit;
								}
								wp_mail('errors@douglassdigital.com', 'IOH - GoCardless Exception thrown7', print_r($e,true));
								wp_safe_redirect('/account/?action=payments&msg='.urlencode($e->getMessage()).'&is_error=1');exit;
							}
						}
						update_user_meta($wp_user_id, 'gocardless_subscription', $subscription->id);
					}
					update_user_meta($wp_user_id, 'ioh_renewal_payment_method', 'gocardless');
					update_user_meta($wp_user_id, 'ioh_renewal_opted_out_donation', isset($_POST['opted_out_donation']) ? $_POST['opted_out_donation'] : 0);
					update_user_meta($wp_user_id, 'OOMI_Member_TotalOutstanding', 0);
					wp_safe_redirect('/account/?action=payments&msg='.urlencode('Payment complete.'));exit;
				}
				if ($_POST['renewal_payment_option'] == 'invoice') {
					//just post it to oomi as paid
					if (!($membership_types = DD_memberpress_extension::dd_mepr_get_user_membership_types($wp_user_id, 'p.post_title'))) {
						wp_safe_redirect('/account/?action=payments&msg='.urlencode('You do not have active membership.').'&is_error=1');exit;
					}
					$membership_type = $membership_types[0];
					$OOMI_Member_TotalOutstanding = get_user_meta($wp_user_id, 'OOMI_Member_TotalOutstanding', true);
					if (!($OOMI_Member_TotalOutstanding > 0)) {
						wp_safe_redirect('/account/?action=payments&msg='.urlencode('No Total Outstanding to pay for.').'&is_error=1');exit;
					}
					$invoice_company_name_and_address = isset($_POST['invoice_company_name_and_address']) ? stripslashes_deep(trim($_POST['invoice_company_name_and_address'])) : '';
					$invoice_purchase_order_number = isset($_POST['invoice_purchase_order_number']) ? stripslashes_deep(trim($_POST['invoice_purchase_order_number'])) : '';
					$invoice_email_address = isset($_POST['invoice_email_address']) ? stripslashes_deep(trim($_POST['invoice_email_address'])) : '';
					$invoice_any_other_details = isset($_POST['invoice_any_other_details']) ? stripslashes_deep(trim($_POST['invoice_any_other_details'])) : '';
					if (empty($invoice_company_name_and_address) || empty($invoice_email_address)) {
						wp_safe_redirect('/account/?action=payments&msg='.urlencode('Please fill in the required invoice fields.').'&is_error=1');exit;
					}
					update_user_meta($wp_user_id, 'ioh_renewal_payment_method', 'invoice');
					update_user_meta($wp_user_id, 'ioh_renewal_opted_out_donation', isset($_POST['opted_out_donation']) ? $_POST['opted_out_donation'] : 0);
					$OOMI_Member_MemberId = get_user_meta($wp_user_id, 'OOMI_Member_MemberId', true);
					$first_name = get_user_meta($wp_user_id, 'first_name', true);
					$last_name = get_user_meta($wp_user_id, 'last_name', true);
					add_filter('wp_mail_content_type',function() {return "text/html";});
					wp_mail('subscriptions@instituteofhospitality.org','Member requested renewal by invoice', "Dear Admin,<br>the member $first_name $last_name (Membership Number: $OOMI_Member_MemberId) requested renewal by invoice. Below are the details:<ul>
<li>Company name and address to include on the invoice: ".$invoice_company_name_and_address."</li>
<li>Purchase order number: ".$invoice_purchase_order_number."</li>
<li>Your email address: ".$invoice_email_address."</li>
<li>Opted Out Donation: ".(isset($_POST['opted_out_donation']) && $_POST['opted_out_donation']==1 ? 'Yes' : 'No')."</li>
<li>Any other details: ".$invoice_any_other_details."</li></ul><br><br>BW,<br>IOH");
					update_user_meta($wp_user_id, 'OOMI_Member_TotalOutstanding', 0);
					wp_safe_redirect('/account/?action=payments&msg='.urlencode('Payment by invoice complete.'));exit;
				}
			}
		}
		if (strtok($_SERVER['REQUEST_URI'], '?')=='/student-registration/') {
			if (is_user_logged_in()) {
				wp_safe_redirect('/?msg='.urlencode('Cannot use while logged in').'&is_error=1');exit;
			}
			if (isset($_GET['logoutt']) && $_GET['logoutt']==1) {
				setcookie('student_reg_hash', '', time()-7200);
			}
			$step = isset($_GET['step']) ? $_GET['step'] : 1;
			if ($step==2 && isset($_GET['oomi_Contact_RecordId'])) {
				$step2_fields_values = array();
				foreach (self::$student_reg_step2_fields as $f) {
					$step2_fields_values[$f] = isset($_GET['fields_to_pass'][$f]) ? $_GET['fields_to_pass'][$f] : '';
				}
				extract($step2_fields_values);
			}
			if (isset($_POST['submit_1'])) {
				$errors = array();
				$username = stripslashes_deep(trim($_POST['username']));
				$password = stripslashes_deep($_POST['password']);
				if (empty($username)) {
					$errors[] = 'Username is a required field.';
				}
				if (empty($password)) {
					$errors[] = 'Password is a required field.';
				}
				if (!self::verify_grecaptcha()) {
					$errors[] = '"I\'m not a robot" verification has failed.';
				}
				if ($errors) {
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('<div style="margin-bottom:5px;"><b>Please correct the following errors:</b></div><ul style="float:left;margin:0px;padding-left:20px;"><li>'.implode('</li><li>', $errors).'</li></ul>').'&is_error=1');exit;
				}
				//check in oomi the username and password
				$resp=OOMI::OomiRunAPI('GetEntity', array(
					'EntityName'=>'CONTACT',
					'Fields'=>'MemberIdName,Salutation,MemberCategory,MemberCategoryName',
					'Criterias'=>array((object)["Field"=>"LoginUserName","Operator"=>"3","Rank"=>"1","Value"=>$username], (object)["Field"=>"LoginPassword","Operator"=>"3","Rank"=>"2","Value"=>$password], (object)["Field"=>"MemberCategoryName","Operator"=>"3","Rank"=>"3","Value"=>'Educational Membership Scheme']),
					'Logic'=>'1 AND 2 AND 3',
					'PageNo'=>1,
					'PageSize'=>'20',
				));
				if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 700)) {
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('We cannot process this at the moment. Please try again later.').'&is_error=1');exit;
				}
				if ($resp->Records) {
					if (count($resp->Records)>1) {
						wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('More than 1 record found for your registration login. Please contact your university.').'&is_error=1');exit;
					}
					setcookie('student_reg_hash', CommonFunctions_IOH::createExpirableHash($resp->Records[0]->RecordId, self::$reg_salt.'stdennt_regstp2_cokie', time(), false), 0);
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?step=2&msg='.urlencode('Thank you. Please fill the form below to register with the '.get_option('blogname').'.').'&oomi_Contact_RecordId='.$resp->Records[0]->RecordId.'&oomi_MemberId='.$resp->Records[0]->MemberIdName.'&oomi_MemberCategory_RecordId='.$resp->Records[0]->MemberCategory.'&oomi_MemberCategory_Name='.urlencode($resp->Records[0]->MemberCategoryName).'&oomi_univ_Salutation='.urlencode($resp->Records[0]->Salutation).'&hash='.CommonFunctions_IOH::createExpirableHash($resp->Records[0]->RecordId, self::$reg_salt.'stdennt_regstp2', time()));exit;
				} else {
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('Your details were not found.').'&is_error=1');exit;
				}
			}
			if (isset($_POST['submit_2'])) {
				if (!isset($_POST['oomi_Contact_RecordId']) || !isset($_POST['oomi_MemberId']) || !isset($_POST['oomi_MemberCategory_RecordId']) || !isset($_POST['hash']) || !CommonFunctions_IOH::isExpirableHashValid($_POST['hash'], $_POST['oomi_Contact_RecordId'], self::$reg_salt.'stdennt_regstp2') || !isset($_COOKIE['student_reg_hash']) || !CommonFunctions_IOH::isExpirableHashValid($_COOKIE['student_reg_hash'], $_POST['oomi_Contact_RecordId'], self::$reg_salt.'stdennt_regstp2_cokie')) {
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('Your session has expired. Please start again.').'&is_error=1');exit;
				}
				$can_a_temporary_user_be_over_written = false;
				$errors = array();
				$step2_fields_values = array();
				foreach (self::$student_reg_step2_fields as $f) {
					$step2_fields_values[$f] = isset($_POST[$f]) ? stripslashes_deep(trim($_POST[$f])) : '';
				}
				extract($step2_fields_values);
				$oomi_univ_Salutation = stripslashes_deep(trim($_POST['oomi_univ_Salutation']));
				$oomi_Contact_RecordId = $_POST['oomi_Contact_RecordId'];
				if (empty($title)) {
					$errors[] = 'Title is a required field.';
				}
				if (empty($last_name)) {
					$errors[] = 'Last Name is a required field.';
				}
				if (empty($first_name)) {
					$errors[] = 'First Name is a required field.';
				}
				if (empty($dob)) {
					$errors[] = 'Date of Birth is a required field.';
				} else {
					if (!DateTime::createFromFormat('d/m/Y', $dob)) {
						$errors[] = 'Date of Birth is not valid.';
					} else {
						if (!($dob=DateTime::createFromFormat('d/m/Y', $dob)->format('Y-m-d')) || date('Y',strtotime($dob)) < 1900) {
							$errors[] = 'Date of Birth is not valid.';
						}
					}
				}
				if (empty($mobile_number)) {
					$errors[] = 'Mobile Number is a required field.';
				}
				if (empty($personal_email)) {
					$errors[] = 'Personal email is a required field.';
				} else if (!is_email($personal_email)) {
					$errors[] = 'Personal email is not valid email.';
				} else if ((username_exists($personal_email) || email_exists($personal_email))) {
					$can_a_temporary_user_be_over_written = CommonFunctions_IOH::canATemporaryUserBeOverWritten($personal_email);
					if (!$can_a_temporary_user_be_over_written) {
						$errors[] = 'Personal email: "'.$personal_email.'" already exists! Please <a href="mailto:sheetal.girdhari@instituteofhospitality.org" style="text-decoration:underline;">contact</a> the office about your application.';
					}
				}
				if (!empty($secondary_email) && !is_email($secondary_email)) {
					$errors[] = 'Secondary email is not valid email.';
				}
				if (empty($password)) {
					$errors[] = 'Password is a required field.';
				} else if (!self::DDisStrongPassword($password)) {
					$errors[] = 'The "Password" does not meet the minimum requirements - at least 8 characters, it must contain at least 1 from at least 3 of these - lower case, upper case, digit, special character (i.e. ?!$@*)';
				}
				if (empty($course_end_date)) {
					$errors[] = 'Course End Date is a required field.';
				} else {
					if (!DateTime::createFromFormat('d/m/Y', $course_end_date)) {
						$errors[] = 'Course End Date is not valid.';
					} else {
						$course_end_date=DateTime::createFromFormat('d/m/Y', $course_end_date)->format('Y-m-d');
						if (strtotime($course_end_date) < strtotime(date('Y-m-d 00:00:00',strtotime('+1 day')))) {
							$errors[] = 'Course End Date must be in the future.';
						}
					}
				}
				if (!isset($_POST['i_agree'])) {
					$errors[] = 'You must agree to the <a style="color:#FFF;text-decoration:underline;" href="/terms-and-conditions/" target="_blank">'.get_option('blogname').'\'s Terms and Conditions</a>';
				}
				if (!self::verify_grecaptcha()) {
					$errors[] = '"I\'m not a robot" verification has failed.';
				}
				if ($errors) {
					$fields_to_pass_string = '';
					foreach (self::$student_reg_step2_fields as $f) {
						$val = isset($_POST[$f]) ? urlencode(stripslashes_deep(trim($_POST[$f]))) : '';
						if (($f == 'dob' || $f == 'course_end_date') && $val && DateTime::createFromFormat('Y-m-d', $val)) {
							$val = DateTime::createFromFormat('Y-m-d', $val)->format('d/m/Y');
						}
						$fields_to_pass_string .= '&fields_to_pass['.$f.']='.$val;
					}
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?step=2&msg='.urlencode('<div style="margin-bottom:7px;"><b>Please correct the following errors:</b></div><ul style="float:left;margin:0px;padding-left:20px;"><li>'.implode('</li><li>', $errors).'</li></ul>').'&is_error=1'.$fields_to_pass_string.'&oomi_Contact_RecordId='.$oomi_Contact_RecordId.'&oomi_MemberId='.$_POST['oomi_MemberId'].'&oomi_MemberCategory_RecordId='.$_POST['oomi_MemberCategory_RecordId'].'&oomi_MemberCategory_Name='.urlencode(stripslashes_deep(trim($_POST['oomi_MemberCategory_Name']))).'&oomi_univ_Salutation='.urlencode($oomi_univ_Salutation).'&hash='.urlencode($_POST['hash']));exit;
				}
				if ($can_a_temporary_user_be_over_written) {
					CommonFunctions_IOH::canATemporaryUserBeOverWritten($personal_email, true);
				}
				$title_name = $MemberCategory = $MemberCategoryName = '';
				$resp=OOMI::OomiRunAPI('GetEntity', array(
					'EntityName'=>'TITLE',
					'Fields'=>'Description',
					'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$title]),
					'Logic'=>'1',
					'PageNo'=>1,
					'PageSize'=>'20',
				));
				if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 700)) {
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?step=2&msg='.urlencode('We cannot process TITLE lookup at the moment. Please try again later.').'&is_error=1'.$fields_to_pass_string.'&oomi_Contact_RecordId='.$oomi_Contact_RecordId.'&oomi_MemberId='.$_POST['oomi_MemberId'].'&oomi_MemberCategory_RecordId='.$_POST['oomi_MemberCategory_RecordId'].'&oomi_MemberCategory_Name='.urlencode(stripslashes_deep(trim($_POST['oomi_MemberCategory_Name']))).'&oomi_univ_Salutation='.urlencode($oomi_univ_Salutation).'&hash='.urlencode($_POST['hash']));exit;
				}
				if ($resp->Records) $title_name = $resp->Records[0]->Description;

				$resp=OOMI::OomiRunAPI('GetEntity', array(
					'EntityName'=>'MEMBER_CATEGORY',
					'Fields'=>'Description',
					'Criterias'=>array((object)["Field"=>"CategoryId","Operator"=>"3","Rank"=>"1","Value"=>'EMSS']),
					'Logic'=>'1',
					'PageNo'=>1,
					'PageSize'=>'20',
				));
				if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 700)) {
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?step=2&msg='.urlencode('We cannot process MEMBER_CATEGORY lookup at the moment. Please try again later.').'&is_error=1'.$fields_to_pass_string.'&oomi_Contact_RecordId='.$oomi_Contact_RecordId.'&oomi_MemberId='.$_POST['oomi_MemberId'].'&oomi_MemberCategory_RecordId='.$_POST['oomi_MemberCategory_RecordId'].'&oomi_MemberCategory_Name='.urlencode(stripslashes_deep(trim($_POST['oomi_MemberCategory_Name']))).'&oomi_univ_Salutation='.urlencode($oomi_univ_Salutation).'&hash='.urlencode($_POST['hash']));exit;
				}
				if ($resp->Records) {
					$MemberCategory = $resp->Records[0]->RecordId;
					$MemberCategoryName = $resp->Records[0]->Description;
				}
				$label_name = $title_name. ' ' .substr($first_name,0,1) . ' ' . $last_name;
				$fields = array(
					'EntityName'=>'API_JOIN_MEMBER',
					'EmsStudent'=>'Y',
					'ShortDescription'=>substr('Student Membership with '.$oomi_univ_Salutation,0,100),
					'Title'=>$title,
					'TitleName'=>$title_name,
					'FirstName'=>$first_name,
					'MiddleName'=>$middle_name,
					'LastName'=>$last_name,
					'LabelName'=>$label_name,
					'PreferredName'=>$label_name,
					'DateOfBirth'=>$dob,
					'MemberCategory'=>$MemberCategory,
					'MemberCategoryName'=>$MemberCategoryName,
	//				'Account'=>$OOMI_Contact_MainAccount_RecordId,
	//				'AccountName'=>$billing_company,
					'Email'=>$personal_email,
					'RetypeEmail'=>$personal_email,
					'Password'=>$password,
					'CourseEndDate'=>$course_end_date,
	//				'CmPostcode'=>$zip,
	//				'CmAddressLine1'=>$addr1,
	//				'CmAddressLine2'=>$addr2,
	//				'CmAddressLine3'=>$city,
	//				'CmTown'=>$city,
	//				'CmState'=>$county,
	//				'CmCountyName'=>$county,
	//				'CmCounty'=>$county_record_id,
	//				'CmCountry'=>$country_record_id,
	//				'CmCountryName'=>$country,
					'CmTelephone'=>$mobile_number,
					'CmMobile'=>$mobile_number,
	//				'TotalAmount'=>$membership_price,
					'CmJobTitle'=>'',
	//				'AccountCountry'=>$country_record_id,
	//				'AccountCounty'=>$county_record_id,
	//				'JobTitle'=>'',
	//				'JobFunction'=>'',
					'AccountEmail'=>$personal_email,
					'AccountTelephone'=>$mobile_number,
					'DataProtection'=>'Y',
	//				'AccountFax'=>'',
	//				'PaidAmount'=>$membership_price
				);
				$resp=OOMI::OomiRunAPI('InsertAPI', $fields);$OOMI_api_join_member_RecordId = null;
				if (!$resp || $resp->Error->ErrorCode != 200) {
//					wp_mail('errors@douglassdigital.com','IOH STUDENT API_JOIN_MEMBER NOT SUCCESS response',(!$resp ? 'Empty response - '.gettype($resp) : 'Error response: '.print_r($resp, true))."\n".'Data passed to API_JOIN_MEMBER: '.print_r($fields, true)."\n".'Posted data: '.print_r($_POST, true));
//					wp_safe_redirect('/student-registration/?msg='.urlencode('Sorry, we couldn\'t process your application at this time. Please wait few minutes and try again.').'&is_error=1');exit;
				} else {
					$OOMI_api_join_member_RecordId = json_decode($resp->Records);
					if (is_object($OOMI_api_join_member_RecordId)) {
						$OOMI_api_join_member_RecordId = $OOMI_api_join_member_RecordId->RecordId;
					}
				}
				$ContactSeqId=$MemberId=$Member_RecordId=null;
				$attempts = 0;
				while (!$ContactSeqId || !$MemberId) {
					if (!$ContactSeqId) {
						$fields = array(
							'EntityName'=>'API_JOIN_MEMBER',
							'Fields'=>'ContactSeqId',
							'Criterias'=>array((object)["Field"=>$OOMI_api_join_member_RecordId ? "RecordId" : "Email","Operator"=>"3","Rank"=>"1","Value"=>$OOMI_api_join_member_RecordId ? $OOMI_api_join_member_RecordId : $personal_email]),
							'Logic'=>'1',
							'PageNo'=>1,
							'PageSize'=>'20',
						);
						$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
						if ($resp2 && !empty($resp2->Records[0]->ContactSeqId)) {
							$ContactSeqId = $resp2->Records[0]->ContactSeqId;
						} else {
							sleep(8);
							$attempts++;
						}
					}
					if ($ContactSeqId) {
						$fields = array(
							'EntityName'=>'MEMBER',
							'Fields'=>'MemberId',
							'Criterias'=>array((object)["Field"=>"Contact","Operator"=>"3","Rank"=>"1","Value"=>$ContactSeqId]),
							'Logic'=>'1',
							'PageNo'=>1,
							'PageSize'=>'20',
						);
						$resp3=OOMI::OomiRunAPI('GetEntity', $fields);
						if ($resp3 && !empty($resp3->Records[0]->MemberId)) {
							$MemberId = $resp3->Records[0]->MemberId;
							$Member_RecordId = $resp3->Records[0]->RecordId;
						} else {
							sleep(8);
							$attempts++;
						}
					}
					if ($attempts==10) {
						break 1;
					}
				}
				//at this point there should be a record in CONTACT & MEMBER
				if (!$ContactSeqId || !$MemberId) {
//					wp_mail('errors@douglassdigital.com','IOH STUDENT reg COULD NOT FETCH $ContactSeqId & $MemberId', print_r($OOMI_api_join_member_RecordId, true) .' -- ' . print_r($_POST, true));
					setcookie('student_reg_hash', '', time()-7200);
					global $wpdb;
					try {
						$member = new MeprUser();
						$member->load_from_array(array('user_login'=>$personal_email, 'user_email'=>$personal_email, 'first_name'=>$first_name, 'last_name'=>$last_name));
						$member->send_notification = false;
						$member->password = $password;
						$member->set_password($password);
						$wp_user_id = $member->store();
						update_user_meta($wp_user_id, 'temp_reg_started_at_stamp', time());
						update_user_meta($wp_user_id, 'OOMI_API_JOIN_MEMBER_RecordId', $OOMI_api_join_member_RecordId);
						update_user_meta($wp_user_id, 'mepr_email', $personal_email);
						update_user_meta($wp_user_id, 'wp_capabilities', array('temporary'=>true));
						update_user_meta($wp_user_id, 'mepr_title_name', $title_name);
						update_user_meta($wp_user_id, 'mepr_middle_name', $middle_name);
						update_user_meta($wp_user_id, 'mepr_date_of_birth', $dob);
						update_user_meta($wp_user_id, 'mepr_mobile', $mobile_number);
						update_user_meta($wp_user_id, 'billing_email', $secondary_email);
						update_user_meta($wp_user_id, 'ioh_course_end_date', $course_end_date);
						update_user_meta($wp_user_id, 'oomi_univ_Salutation', $oomi_univ_Salutation);
						update_user_meta($wp_user_id, 'oomi_univ_Contact_RecordId', $oomi_Contact_RecordId);
						update_user_meta($wp_user_id, 'ioh_student_reg_complete_theprocess_after_API_JOIN_MEMBER', 1);
					} catch(Exception $e) {
						wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('Error: '.$e->getMessage()).'&is_error=1');exit;
					}
					$transaction = new MeprTransaction();
					if (!($membership_type_post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_MEMBER_Category_RecordId\' AND meta_value=%d',$MemberCategory)))) $membership_type_post_id=0;
					$IOH_mepr_product_admin_fee = MeprUtils::format_float((float)get_post_meta($membership_type_post_id, 'IOH_mepr_product_admin_fee', true));
					$IOH_mepr_product_vat = (float)get_post_meta($membership_type_post_id, 'IOH_mepr_product_vat', true);
					$IOH_mepr_product_constant = (float)get_post_meta($membership_type_post_id, 'IOH_mepr_product_constant', true);
					if ($wp_user_id && ($trans_id = $wpdb->get_var($wpdb->prepare('SELECT id FROM wp_mepr_transactions WHERE user_id=%d ORDER BY id DESC LIMIT 1',$wp_user_id)))) {
						$transaction->id = $trans_id;
					}
					//from 01/11/18 - 31/12/18 in oomi the NextRenewalDate is set to 01/01/2020
					$transaction->load_from_array(array('product_id'=>$membership_type_post_id, 'amount'=>0, 'total'=>0, 'status'=>'complete', 'gateway'=>'manual', 'created_at'=>date('Y-m-d'), 'expires_at'=>date('Y-01-01', strtotime('+'.(in_array(date('m'), ['11','12']) ? '2' : '1').' years')),'IOH_admin_fee'=>$IOH_mepr_product_admin_fee,'IOH_vat'=>$IOH_mepr_product_vat,'IOH_constant'=>$IOH_mepr_product_constant));
					$transaction->send_welcome = false;
					$transaction->user_id = $wp_user_id;
					$transaction->store();
					wp_safe_redirect('/?msg='.urlencode('Your student registration was successful, and your account is currently being created. You will be notified via email when this is done. Thank you for joining the Institute of Hospitality.'));exit;
				}
				$wp_user_id=null;
				ioh_shortcodes::student_reg_complete_theprocess_after_API_JOIN_MEMBER(get_defined_vars(), $wp_user_id);
				//login the user and redirect him to his dashboard
				wp_set_current_user($wp_user_id, $personal_email);
				wp_set_auth_cookie($wp_user_id);
				$wp_user = get_user_by('id', $wp_user_id);
				do_action( 'wp_login', $personal_email, $wp_user);
				setcookie('student_reg_hash', '', time()-7200);
				wp_safe_redirect('/account/?msg='.urlencode('Thank you for registering with '.$oomi_univ_Salutation.'. Your new membership number is '.$MemberId.' and you will be receiving a welcome email shortly.').'&ioh_welcome_message=1');exit;
			}
			if ($step==2) {
				if (!isset($_GET['oomi_Contact_RecordId']) || !isset($_GET['hash']) || !CommonFunctions_IOH::isExpirableHashValid($_GET['hash'], $_GET['oomi_Contact_RecordId'], self::$reg_salt.'stdennt_regstp2') || !isset($_COOKIE['student_reg_hash']) || !CommonFunctions_IOH::isExpirableHashValid($_COOKIE['student_reg_hash'], $_GET['oomi_Contact_RecordId'], self::$reg_salt.'stdennt_regstp2_cokie')) :
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('Your session has expired. Please start again.').'&is_error=1');exit;
				endif;
			}
		}
		
		if (strtok($_SERVER['REQUEST_URI'], '?')=='/become-a-member/') {
			if (is_user_logged_in()) {
				if (($ioh_reg_payment_completion_started = get_user_meta(get_current_user_id(), 'ioh_reg_payment_completion_started', true)) && $ioh_reg_payment_completion_started > time()-7200) {
					
				} else { wp_safe_redirect('/?msg='.urlencode('Cannot use while logged in').'&is_error=1');exit; }
			}
			if ((isset($_GET['sign_up_with_linkedin']) && $_GET['sign_up_with_linkedin']==1) || isset($_GET['error_description']) || isset($_GET['error_message']) || isset($_GET['code'])) {
				if (isset($_GET['error_description']) || isset($_GET['error_message'])) {
					if ($_GET['error_description'] == 'the user denied your request') $msg = 'Sign Up with LinkedIn cancelled';
					else $msg = (isset($_GET['error_message']) ? $_GET['error_message'].'. ' : '').(isset($_GET['error_description']) ? $_GET['error_description'] : '');
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode($msg).'&is_error=1');exit;
				}
				require_once ABSPATH.'wp-content/plugins/wp-oauth/login-linkedin.php';
				new TheLinkedIn();
			}
			$step = isset($_GET['step']) ? $_GET['step'] : 1;
			if (isset($_POST['submit_1'])) {
				$can_a_temporary_user_be_over_written = false;
				$errors = array();
				$email = stripslashes_deep(trim($_POST['email']));
				$password = stripslashes_deep($_POST['password']);
				$confirm_password = stripslashes_deep($_POST['confirm_password']);
				$email_exists = false;
				if (empty($email)) {
					$errors[] = 'Email is a required field.';
				} else if (!is_email($email)) {
					$errors[] = '"'.$email.'" is not valid email.';
				} else if (username_exists($email) || email_exists($email)) {
					$can_a_temporary_user_be_over_written = CommonFunctions_IOH::canATemporaryUserBeOverWritten($email);
					if (!$can_a_temporary_user_be_over_written) {
						$errors[] = 'Email: "'.$email.'" already exists! Please <a href="mailto:sheetal.girdhari@instituteofhospitality.org" style="text-decoration:underline;">contact</a> the office about your application.';
						$email_exists = true;
					}
				}
				if (empty($password)) {
					$errors[] = '"Password" is a required field.';
				} else if (!self::DDisStrongPassword($password)) {
					$errors[] = 'The "Password" does not meet the minimum requirements.';
				}
				if ($password!=$confirm_password) {
					$errors[] = '"Password" and "Confirm Password" do not match.';
				}
				if (!isset($_POST['i_agree'])) {
					$errors[] = 'You must agree to the <a style="color:#FFF;text-decoration:underline;" href="/terms-and-conditions/" target="_blank">'.get_option('blogname').'\'s Terms and Conditions</a>';
				}
				if (!self::verify_grecaptcha()) {
					$errors[] = '"I\'m not a robot" verification has failed.';
				} else {
					if ($email_exists) {
						$subj = 'Attempt to register with an existing email - '.$email;
						wp_mail('membership@instituteofhospitality.org', $subj, "Dear Admin, \nthere has been an $subj.\n\nBW,\n".get_option('blogname'));
					}
				}
				if ($errors) {
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('<div style="margin-bottom:7px;"><b>Please correct the following errors:</b></div><ul style="float:left;margin:0px;padding-left:20px;"><li>'.implode('</li><li>', $errors).'</li></ul>').'&is_error=1&fields_to_pass[email]='.urlencode($email));exit;
				}
				if ($can_a_temporary_user_be_over_written) {
					CommonFunctions_IOH::canATemporaryUserBeOverWritten($email, true);
				}
				try {
					$member = new MeprUser();
					$member->load_from_array(array('user_login'=>$email, 'user_email'=>$email, 'first_name'=>'', 'last_name'=>''));
					$member->send_notification = false;
					$member->password = $password;
					$member->set_password($password);
					$wp_user_id = $member->store();
					$now_stamp = time();
					//replace the subscriber role with temporary one. We control in custom_hooks.php users with this role cannot login.
					update_user_meta($wp_user_id, 'wp_capabilities', array('temporary'=>true));
					update_user_meta($wp_user_id, 'mepr_email', $email);
					update_user_meta($wp_user_id, 'oomi_password_temp_user', $password);
					update_user_meta($wp_user_id, 'temp_reg_started_at_stamp', $now_stamp);
					update_user_meta($wp_user_id, 'registering_as_international', isset($_POST['international']) ? 1 : 0);
					$membership_price=self::getMembershipTypeFullPrice(self::$default_reg_membership_type, !isset($_POST['international']));
					$fields = array(
						'EntityName'=>'API_ABANDON_BASKET',
						'Completed'=>'N',
						'StepNumber'=>1,
						'ShortDescription'=>substr('Started registration with membership "'.self::$default_reg_membership_type.'"',0,100),
						'Email'=>$email,
						'RetypeEmail'=>$email,
						'TotalAmount'=>$membership_price,
						'AccountEmail'=>$email,
						'DataProtection'=>'Y',
						'PaidAmount'=>$membership_price,
						'FreeMembership'=>$membership_price>0 ? 'N' : 'Y'
					);
					$resp=OOMI::OomiRunAPI('InsertAPI', $fields);
					if (!$resp || $resp->Error->ErrorCode != 200) {
						wp_die('API_ABANDON_BASKET could not be created in OOMI1 - '.print_r($resp,true).', '.print_r($fields,true));
					}
					$RecordId = json_decode($resp->Records);
					if (is_object($RecordId)) {
						$RecordId = $RecordId->RecordId;
					}
					update_user_meta($wp_user_id, 'OOMI_API_ABANDON_BASKET_RecordId',$RecordId);
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('Information Submitted.').'&step=2&wp_user_id='.$wp_user_id.'&hash='.CommonFunctions_IOH::createExpirableHash($wp_user_id, self::$reg_salt.'stp2', $now_stamp));exit;
				} catch(Exception $e) {
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('Error: '.$e->getMessage()).'&is_error=1');exit;
				}
			}
			if (isset($_POST['submit_2'])) {
				if (!isset($_POST['wp_user_id']) || !isset($_POST['hash']) || !CommonFunctions_IOH::isExpirableHashValid($_POST['hash'], $_POST['wp_user_id'], self::$reg_salt.'stp2')) {
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('Your session has expired. Please start again.').'&is_error=1');exit;
				}
				$errors = array();
				if (get_user_meta($_POST['wp_user_id'],'temp_reg_started_from_linkedin',true)) {
					$password = stripslashes_deep($_POST['password']);
					$confirm_password = stripslashes_deep($_POST['confirm_password']);
					if (empty($password)) {
						$errors[] = '"Password" is a required field.';
					} else if (!self::DDisStrongPassword($password)) {
						$errors[] = 'The "Password" does not meet the minimum requirements.';
					}
					if ($password!=$confirm_password) {
						$errors[] = '"Password" and "Confirm Password" do not match.';
					}
					if (!isset($_POST['i_agree'])) {
						$errors[] = 'You must agree to the <a style="color:#FFF;text-decoration:underline;" href="/terms-and-conditions/" target="_blank">'.get_option('blogname').'\'s Terms and Conditions</a>';
					}
				}
				$first_name = stripslashes(trim($_POST['first_name']));
				$last_name = stripslashes(trim($_POST['last_name']));
				$preferred_name = stripslashes(trim($_POST['preferred_name']));
				$dob = stripslashes(trim($_POST['dob']));
				$address_line_1 = stripslashes(trim($_POST['address_line_1']));
				$town = stripslashes(trim($_POST['town']));
				$country = stripslashes(trim($_POST['country']));
				$postcode = stripslashes(trim($_POST['postcode']));
				$telephone_number = stripslashes(trim($_POST['telephone_number']));
				$mobile_number = stripslashes(trim($_POST['mobile_number']));
				$business_email = stripslashes(trim($_POST['business_email']));
				$preferred_address = isset($_POST['preferred_address']) ? stripslashes(trim($_POST['preferred_address'])) : '';
				$preferred_email = isset($_POST['preferred_email']) ? stripslashes(trim($_POST['preferred_email'])) : '';
				$preferred_telephone = isset($_POST['preferred_telephone']) ? stripslashes(trim($_POST['preferred_telephone'])) : '';
				if (empty($first_name)) {
					$errors[] = '"First name" is a required field.';
				}
				if (empty($last_name)) {
					$errors[] = '"Last name" is a required field.';
				}
				if (empty($preferred_name)) {
					$preferred_name = $first_name;
				}
				if (empty($dob)) {
					$errors[] = '"Date of Birth" is a required field.';
				} else {
					if (!DateTime::createFromFormat('d/m/Y', $dob)) {
						$errors[] = '"Date of Birth" is not valid.';
					} else {
						if (!($dob=DateTime::createFromFormat('d/m/Y', $dob)->format('Y-m-d')) || date('Y',strtotime($dob)) < 1900) {
							$errors[] = 'Date of Birth is not valid.';
						}
					}
				}
				if (empty($address_line_1)) {
					$errors[] = '"Address Line 1" is a required field.';
				}
				if (empty($town)) {
					$errors[] = '"Town" is a required field.';
				}
				if (empty($country)) {
					$errors[] = '"Country" is a required field.';
				}
				if (empty($postcode)) {
					$errors[] = '"Postcode" is a required field.';
				}
				if (empty($telephone_number)) {
					$errors[] = '"Telephone Number" is a required field.';
				}
				if (empty($mobile_number)) {
					$errors[] = '"Mobile Number" is a required field.';
				}
				if (!empty($business_email) && !is_email($business_email)) {
					$errors[] = '"Business email" is not valid email.';
				}
				if (empty($preferred_address)) {
					$errors[] = '"Preferred Address" is a required field.';
				}
				if (empty($preferred_email)) {
					$errors[] = '"Preferred Email" is a required field.';
				}
				if (empty($preferred_telephone)) {
					$errors[] = '"Preferred Telephone" is a required field.';
				}
				if ($errors) {
					$step2_fields = array('title','first_name','last_name','middle_name','preferred_name','dob','address_line_1','address_line_2','address_line_3','town','county','country','postcode','telephone_number','mobile_number','business_email','business_telephone_number','directory_job_title','preferred_address','preferred_email','preferred_telephone');
					$fields_to_pass_string = '';
					foreach ($step2_fields as $f) {
						$fields_to_pass_string .= '&fields_to_pass['.$f.']='.(isset($_POST[$f]) ? urlencode(stripslashes_deep(trim($_POST[$f]))) : '');
					}
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?step=2&msg='.urlencode('<div style="margin-bottom:7px;"><b>Please correct the following errors:</b></div><ul style="float:left;margin:0px;padding-left:20px;"><li>'.implode('</li><li>', $errors).'</li></ul>').'&is_error=1'.$fields_to_pass_string.'&wp_user_id='.$_POST['wp_user_id'].'&hash='.CommonFunctions_IOH::createExpirableHash($_POST['wp_user_id'], self::$reg_salt.'stp2', get_user_meta($_POST['wp_user_id'], 'temp_reg_started_at_stamp', true)));exit;
				}
				if (get_user_meta($_POST['wp_user_id'],'temp_reg_started_from_linkedin',true)) {
					add_filter('send_password_change_email', function ($send_it, $user, $userdata) {
						$send_it=false;
						return $send_it;
					},10,3);
					$member = new MeprUser($_POST['wp_user_id']);
					$member->send_notification = false;
					$member->password = $password;
					$member->set_password($password);
					$wp_user_id = $member->store();
					update_user_meta($wp_user_id, 'oomi_password_temp_user', $password);
					update_user_meta($wp_user_id, 'registering_as_international', isset($_POST['international']) ? 1 : 0);
					$email = get_user_meta($wp_user_id,'mepr_email',true);
					$membership_price=self::getMembershipTypeFullPrice(self::$default_reg_membership_type, !isset($_POST['international']));
					$fields = array(
						'EntityName'=>'API_ABANDON_BASKET',
						'Completed'=>'N',
						'StepNumber'=>1,
						'ShortDescription'=>substr('Started registration (from LinkedIn) with membership "'.self::$default_reg_membership_type.'"',0,100),
						'Email'=>$email,
						'RetypeEmail'=>$email,
						'TotalAmount'=>$membership_price,
						'AccountEmail'=>$email,
						'DataProtection'=>'Y',
						'PaidAmount'=>$membership_price,
						'FreeMembership'=>$membership_price>0 ? 'N' : 'Y'
					);
					$resp=OOMI::OomiRunAPI('InsertAPI', $fields);
					if (!$resp || $resp->Error->ErrorCode != 200) {
						wp_die('API_ABANDON_BASKET could not be created in OOMI2 - '.print_r($resp,true).', '.print_r($fields,true));
					}
					$RecordId = json_decode($resp->Records);
					if (is_object($RecordId)) {
						$RecordId = $RecordId->RecordId;
					}
					update_user_meta($wp_user_id, 'OOMI_API_ABANDON_BASKET_RecordId',$RecordId);
				}
				wp_update_user(array('ID' => $_POST['wp_user_id'], 'display_name' => $first_name.' '.$last_name));
				$title = stripslashes(trim($_POST['title']));
				$county = stripslashes(trim($_POST['county']));
				update_user_meta($_POST['wp_user_id'], 'mepr_title_name', $title);
				update_user_meta($_POST['wp_user_id'], 'first_name', $first_name);
				update_user_meta($_POST['wp_user_id'], 'billing_first_name', $first_name);
				update_user_meta($_POST['wp_user_id'], 'last_name', $last_name);
				update_user_meta($_POST['wp_user_id'], 'billing_last_name', $last_name);
				update_user_meta($_POST['wp_user_id'], 'mepr_middle_name', stripslashes(trim($_POST['middle_name'])));
				update_user_meta($_POST['wp_user_id'], 'mepr_preferred_name', $preferred_name);
				update_user_meta($_POST['wp_user_id'], 'mepr_date_of_birth', $dob);
				update_user_meta($_POST['wp_user_id'], 'mepr-address-one', $address_line_1);
				update_user_meta($_POST['wp_user_id'], 'mepr-address-two', stripslashes(trim($_POST['address_line_2'])));
				update_user_meta($_POST['wp_user_id'], 'mepr_address_line_3', stripslashes(trim($_POST['address_line_3'])));
				update_user_meta($_POST['wp_user_id'], 'mepr-address-city', $town);
				update_user_meta($_POST['wp_user_id'], 'mepr-address-state', $county);
				update_user_meta($_POST['wp_user_id'], 'mepr-address-country', $country);
				update_user_meta($_POST['wp_user_id'], 'mepr-address-zip', $postcode);
				update_user_meta($_POST['wp_user_id'], 'mepr_phone_number', $telephone_number);
				update_user_meta($_POST['wp_user_id'], 'mepr_mobile', $mobile_number);
				update_user_meta($_POST['wp_user_id'], 'mepr_business_email', $business_email);
				update_user_meta($_POST['wp_user_id'], 'mepr_business_telephone', trim($_POST['business_telephone_number']));
				update_user_meta($_POST['wp_user_id'], 'mepr_job_title', trim($_POST['directory_job_title']));
				update_user_meta($_POST['wp_user_id'], 'mepr_preferred_address', $preferred_address);
				update_user_meta($_POST['wp_user_id'], 'mepr_preferred_email', $preferred_email);
				update_user_meta($_POST['wp_user_id'], 'mepr_preferred_telephone', $preferred_telephone);
				$county_record_id = OOMI::GetOOMIEntityRecordId('COUNTY', $county, 'Description');
				$country_record_id = OOMI::GetOOMIEntityRecordId('COUNTRY', $country);
				$all_countries = MeprUtils::countries();
				if (isset($all_countries[$country])) $country = $all_countries[$country];
				if ($title) $title=ucfirst($title);
				$title_record_id = OOMI::GetOOMIEntityRecordId('TITLE', $title, 'Description');
				$label_name = $title. ' ' .substr($first_name,0,1) . ' ' . $last_name;
				if (!($thepost=get_page_by_title(self::$default_reg_membership_type, OBJECT, 'memberpressproduct'))) {
					wp_die(self::$default_reg_membership_type.' membership not found');
				}
				$OOMI_MEMBER_Category_RecordId = get_post_meta($thepost->ID, 'OOMI_MEMBER_Category_RecordId', true);
				$fields = array(
					'EntityName'=>'API_ABANDON_BASKET',
					'RecordId'=>get_user_meta($_POST['wp_user_id'],'OOMI_API_ABANDON_BASKET_RecordId',true),
					'Completed'=>'N',
					'StepNumber'=>2,
					'Title'=>$title_record_id,
					'TitleName'=>$title,
					'FirstName'=>$first_name,
					'MiddleName'=>stripslashes(trim($_POST['middle_name'])),
					'LastName'=>$last_name,
					'LabelName'=>$label_name,
					'PreferredName'=>$preferred_name,
					'DateOfBirth'=>$dob,
					'MemberCategory'=>$OOMI_MEMBER_Category_RecordId,
					'MemberCategoryName'=>self::$default_reg_membership_type,
					'CmPostcode'=>$postcode,
					'CmAddressLine1'=>$address_line_1,
					'CmAddressLine2'=>stripslashes(trim($_POST['address_line_2'])),
					'CmAddressLine3'=>stripslashes(trim($_POST['address_line_3'])),
					'CmTown'=>$town,
					'CmState'=>$county,
					'CmCountyName'=>$county,
					'CmCounty'=>$county_record_id,
					'CmCountry'=>$country_record_id,
					'CmCountryName'=>$country,
					'CmTelephone'=>$telephone_number,
					'CmMobile'=>$mobile_number,
					'CmJobTitle'=>'',
					'JobTitle'=>trim($_POST['directory_job_title']),
					'JobFunction'=>'',
					'AccountTelephone'=>$telephone_number,
					'AccountFax'=>''
				);
				OOMI::OomiRunAPI('InsertAPI', $fields);
				wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('Information Submitted.').'&step=3&wp_user_id='.$_POST['wp_user_id'].'&hash='.CommonFunctions_IOH::createExpirableHash($_POST['wp_user_id'], self::$reg_salt.'stp3', get_user_meta($_POST['wp_user_id'], 'temp_reg_started_at_stamp', true)));exit;
			}
			if (isset($_POST['submit_3'])) {
				if (!isset($_POST['wp_user_id']) || !isset($_POST['hash']) || !CommonFunctions_IOH::isExpirableHashValid($_POST['hash'], $_POST['wp_user_id'], self::$reg_salt.'stp3')) {
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('Your session has expired. Please start again.').'&is_error=1');exit;
				}
				$errors = array();
				$organisation_choice = isset($_POST['organisation_choice']) ? trim($_POST['organisation_choice']) : '';
				$OOMI_Contact_MainAccount_RecordId = trim($_POST['OOMI_Contact_MainAccount_RecordId']);
				$organisation_name = stripslashes(trim($_POST['organisation_name']));
				$address_line_1 = stripslashes(trim($_POST['address_line_1']));
				$town = stripslashes(trim($_POST['town']));
				$county = stripslashes(trim($_POST['county']));
				$country = stripslashes(trim($_POST['country']));
				$postcode = stripslashes(trim($_POST['postcode']));
				if (empty($organisation_choice) || !in_array($organisation_choice,array('new','existing'))) {
					$errors[] = '"Select Existing Organisation" or "Create a new one" is a required field.';
				} else {
					if ($organisation_choice == 'existing' && empty($OOMI_Contact_MainAccount_RecordId)) {
						$errors[] = 'Please select existing organisation by typing name or postcode.';
					} else if ($organisation_choice == 'new' && empty($organisation_name)) {
						$errors[] = '"Organisation name" is a required field.';
					}
				}
				if (empty($address_line_1)) {
					$errors[] = '"Address Line 1" is a required field.';
				}
				if (empty($town)) {
					$errors[] = '"Town" is a required field.';
				}
				if (empty($country)) {
					$errors[] = '"Country" is a required field.';
				}
				if (empty($postcode)) {
					$errors[] = '"Postcode" is a required field.';
				}
				if ($errors) {
					$step3_fields = array('organisation_choice','OOMI_Contact_MainAccount_RecordId','organisation_name','address_line_1','address_line_2','address_line_3','town','county','country','postcode');
					$fields_to_pass_string = '';
					foreach ($step3_fields as $f) {
						$fields_to_pass_string .= '&fields_to_pass['.$f.']='.(isset($_POST[$f]) ? urlencode(stripslashes_deep(trim($_POST[$f]))) : '');
					}
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?step=3&msg='.urlencode('<div style="margin-bottom:7px;"><b>Please correct the following errors:</b></div><ul style="float:left;margin:0px;padding-left:20px;"><li>'.implode('</li><li>', $errors).'</li></ul>').'&is_error=1'.$fields_to_pass_string.'&wp_user_id='.$_POST['wp_user_id'].'&hash='.CommonFunctions_IOH::createExpirableHash($_POST['wp_user_id'], self::$reg_salt.'stp3', get_user_meta($_POST['wp_user_id'], 'temp_reg_started_at_stamp', true)));exit;
				}
				update_user_meta($_POST['wp_user_id'], 'ioh_reg_organisation_choice', $organisation_choice);
				update_user_meta($_POST['wp_user_id'], 'OOMI_Contact_MainAccount_RecordId', $OOMI_Contact_MainAccount_RecordId);
				update_user_meta($_POST['wp_user_id'], 'billing_company', $organisation_name);
				update_user_meta($_POST['wp_user_id'], 'mepr_business_address_1', $address_line_1);
				update_user_meta($_POST['wp_user_id'], 'mepr_business_address_2', stripslashes_deep(trim($_POST['address_line_2'])));
				update_user_meta($_POST['wp_user_id'], 'mepr_business_address_3', stripslashes_deep(trim($_POST['address_line_3'])));
				update_user_meta($_POST['wp_user_id'], 'mepr_business_town', $town);
				update_user_meta($_POST['wp_user_id'], 'mepr_business_county', $county);
				update_user_meta($_POST['wp_user_id'], 'mepr_business_country', $country);
				update_user_meta($_POST['wp_user_id'], 'mepr_business_postcode', $postcode);
				
				$b_county_record_id = OOMI::GetOOMIEntityRecordId('COUNTY', $county, 'Description');
				$b_country_record_id = OOMI::GetOOMIEntityRecordId('COUNTRY', $country);
				if (isset($all_countries[$country])) $country = $all_countries[$country];
				$fields = array(
					'EntityName'=>'API_ABANDON_BASKET',
					'RecordId'=>get_user_meta($_POST['wp_user_id'],'OOMI_API_ABANDON_BASKET_RecordId',true),
					'Completed'=>'N',
					'StepNumber'=>3,
					'Account'=>$OOMI_Contact_MainAccount_RecordId,
					'AccountName'=>$organisation_name,
					'AccountCountry'=>$b_country_record_id,
					'AccountCountryName'=>$country,
					'AccountCounty'=>$b_county_record_id,
					'AccountCountyName'=>$county
				);
				OOMI::OomiRunAPI('InsertAPI', $fields);
				wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('Information Submitted.').'&step=4&wp_user_id='.$_POST['wp_user_id'].'&hash='.CommonFunctions_IOH::createExpirableHash($_POST['wp_user_id'], self::$reg_salt.'stp4', get_user_meta($_POST['wp_user_id'], 'temp_reg_started_at_stamp', true)));exit;
			}
			if (isset($_POST['submit_4'])) {
				if (!isset($_POST['wp_user_id']) || !isset($_POST['hash']) || !CommonFunctions_IOH::isExpirableHashValid($_POST['hash'], $_POST['wp_user_id'], self::$reg_salt.'stp4')) {
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('Your session has expired. Please start again.').'&is_error=1');exit;
				}
				$errors = [];
				$gateway = isset($_POST['gateway']) ? trim($_POST['gateway']) : '';
				$discount_code = stripslashes_deep(trim($_POST['discount_code']));

				$membership_price=$discount_code_for_membership_applied=null;
				if ($discount_code) {
					$discount_code_resp = $this->discount_code_verify();
					if ($discount_code_resp['is_error']) {
						$errors[] = 'Discount Code verification failed: '. $discount_code_resp['response'];
						delete_user_meta($_POST['wp_user_id'], 'membership_price_after_discount_code');
						delete_user_meta($_POST['wp_user_id'], 'discount_code_for_membership_applied');
					} else {
						$membership_price=$discount_code_resp['response'];
						update_user_meta($_POST['wp_user_id'], 'membership_price_after_discount_code', $membership_price);
						$discount_code_for_membership_applied = $discount_code;
						update_user_meta($_POST['wp_user_id'], 'discount_code_for_membership_applied', $discount_code);
					}
				} else {
					if (isset($_POST['discount_code_verify_clicked']) && $_POST['discount_code_verify_clicked']==1) {
						$errors[] = 'Please specify "Discount Code".';
					}
					delete_user_meta($_POST['wp_user_id'], 'membership_price_after_discount_code');
					delete_user_meta($_POST['wp_user_id'], 'discount_code_for_membership_applied');
				}
				if (isset($_POST['discount_code_verify_clicked']) && $_POST['discount_code_verify_clicked']==1 && !$errors) {
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?step=4&wp_user_id='.$_POST['wp_user_id'].'&hash='.CommonFunctions_IOH::createExpirableHash($_POST['wp_user_id'], self::$reg_salt.'stp4', get_user_meta($_POST['wp_user_id'], 'temp_reg_started_at_stamp', true)).'&msg='. urlencode('Discount Code applied.').'&nocache='.time());exit;
				}
				if ((empty($gateway) || !in_array($gateway, ['paypal', 'gocardless-monthly','gocardless-quarterly','gocardless-annually'])) && !(!is_null($membership_price) && $membership_price<=0) && !(isset($_POST['discount_code_verify_clicked']) && $_POST['discount_code_verify_clicked']==1)) {
					$errors[] = '"Payment method" is required.';
				}
				if (!is_null($membership_price) && $membership_price<=0) {
					//skip the payment process
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?step=4&wp_user_id='.$_POST['wp_user_id'].'&hash='.CommonFunctions_IOH::createExpirableHash($_POST['wp_user_id'], self::$reg_salt.'stp4', get_user_meta($_POST['wp_user_id'], 'temp_reg_started_at_stamp', true)).'&nocache='.time());exit;
				}
				if ($errors) {
					$step4_fields = array('gateway');
					$fields_to_pass_string = '';
					foreach ($step4_fields as $f) {
						$fields_to_pass_string .= '&fields_to_pass['.$f.']='.(isset($_POST[$f]) ? urlencode(stripslashes_deep(trim($_POST[$f]))) : '');
					}
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?step=4&msg='.urlencode('<div style="margin-bottom:7px;"><b>Please correct the following errors:</b></div><ul style="float:left;margin:0px;padding-left:20px;"><li>'.implode('</li><li>', $errors).'</li></ul>').'&is_error=1'.$fields_to_pass_string.'&wp_user_id='.$_POST['wp_user_id'].'&hash='.CommonFunctions_IOH::createExpirableHash($_POST['wp_user_id'], self::$reg_salt.'stp4', get_user_meta($_POST['wp_user_id'], 'temp_reg_started_at_stamp', true)).'&nocache='.time());exit;
				}
				//redirect to the selected payment gateway
				if (is_null($membership_price)) $membership_price=self::getMembershipTypeFullPrice(self::$default_reg_membership_type, (bool)!get_user_meta($_POST['wp_user_id'], 'registering_as_international', true));
				$hash = CommonFunctions_IOH::createExpirableHash($_POST['wp_user_id'], self::$reg_salt.'stp4', get_user_meta($_POST['wp_user_id'], 'temp_reg_started_at_stamp', true));
				if (in_array($gateway, ['gocardless-monthly','gocardless-quarterly','gocardless-annually'])) {
					$PaymentMethod = $PaymentMethodName = $PaymentFrequency = $PaymentFrequencyName = '';$TotalInstallmentsInAnYear=1;
					$resp=OOMI::OomiRunAPI('GetEntity', array(
						'EntityName'=>'PAYMENT_METHOD',
						'Fields'=>'Description',
						'Criterias'=>array((object)["Field"=>"PaymentMethodId","Operator"=>"3","Rank"=>"1","Value"=>'Go Card']),
						'Logic'=>'1',
						'PageNo'=>1,
						'PageSize'=>1
					));
					if (!$resp || $resp->Error->ErrorCode != 200 || !$resp->Records) {
						wp_mail('errors@douglassdigital.com','IOH MEMBER PAYMENT_METHOD GetEntity failed',(!$resp ? 'Empty response - '.gettype($resp) : 'ErrorCode: '.$resp->Error->ErrorCode."\n".print_r($resp, true)));
					} else {
						$PaymentMethod = $resp->Records[0]->RecordId;
						$PaymentMethodName = $resp->Records[0]->Description;
					}
					if ($gateway=='gocardless-quarterly') {
						$TotalInstallmentsInAnYear=4;
					} else if ($gateway=='gocardless-monthly') {
						$TotalInstallmentsInAnYear=12;
					}
					//get the PaymentFrequency from oomi to pass it to API_JOIN_MEMBER
					$resp=OOMI::OomiRunAPI('GetEntity', array(
						'EntityName'=>'PAYMENT_FREQUENCY',
						'Fields'=>'Description',
						'Criterias'=>array((object)["Field"=>"TotalInstallmentsInAnYear","Operator"=>"3","Rank"=>"1","Value"=>$TotalInstallmentsInAnYear], (object)["Field"=>"Active","Operator"=>"3","Rank"=>"2","Value"=>'Y']),
						'Logic'=>'1 AND 2',
						'PageNo'=>1,
						'PageSize'=>1
					));
					if (!$resp || $resp->Error->ErrorCode != 200 || !$resp->Records) {
						wp_mail('errors@douglassdigital.com','IOH MEMBER PAYMENT_FREQUENCY GetEntity failed',(!$resp ? 'Empty response - '.gettype($resp) : 'ErrorCode: '.$resp->Error->ErrorCode."\n".print_r($resp, true)));
					} else {
						$PaymentFrequency = $resp->Records[0]->RecordId;
						$PaymentFrequencyName = $resp->Records[0]->Description;
					}
					$fields = array(
						'EntityName'=>'API_ABANDON_BASKET',
						'RecordId'=>get_user_meta($_POST['wp_user_id'],'OOMI_API_ABANDON_BASKET_RecordId',true),
						'Completed'=>'N',
						'StepNumber'=>4,
						'PaymentMethod'=>$PaymentMethod,
						'PaymentMethodName'=>$PaymentMethodName,
						'PaymentFrequency'=>$PaymentFrequency,
						'PaymentFrequencyName'=>$PaymentFrequencyName
					);
					OOMI::OomiRunAPI('InsertAPI', $fields);
					$site_url = get_site_url();
					GoCardlessFunctions::loadGoCardlessClient();
					if (!GoCardlessFunctions::$gocardless_client) {
						wp_die('gocardless_client could not be created');
					}
					if (!dd_on_every_client::$is_staging && strpos($site_url, 'https://') === false) {
						$site_url = str_replace('http://', 'https://', $site_url);
					}
					$wp_user = get_user_by('id', $_POST['wp_user_id']);
					try {
						$first_name = get_user_meta($_POST['wp_user_id'],'first_name',true);
						$last_name = get_user_meta($_POST['wp_user_id'],'last_name',true);
						$redirect_flow = GoCardlessFunctions::$gocardless_client->redirectFlows()->create(['params'=>[
							'scheme'=>'bacs', //allow only DD from UK bank accounts
							'description'=>'Subscribing for '.self::$default_reg_membership_type.' membership (£'.$membership_price.')'.($discount_code_for_membership_applied ? ' (Discount Code "'.substr($discount_code_for_membership_applied,0,25).'" applied)': ''),
							'session_token'=>CommonFunctions_IOH::createExpirableHash($_POST['wp_user_id'], self::$reg_salt.'stp4-gocrdless-session_tkn', get_user_meta($_POST['wp_user_id'], 'temp_reg_started_at_stamp', true), false),
							'success_redirect_url'=> $site_url.strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('Payment complete.').'&step=4&wp_user_id='.$_POST['wp_user_id'].'&gateway='.$gateway.'&hash='.$hash.'&hash_gocardless='.CommonFunctions_IOH::createExpirableHash($_POST['wp_user_id'], self::$reg_salt.'stp4-gocrdless-succes', get_user_meta($_POST['wp_user_id'], 'temp_reg_started_at_stamp', true)),
							"prefilled_customer" => [
								"given_name" => $first_name,
								"family_name" => $last_name,
								"email" => $wp_user->user_email,
								"address_line1" => get_user_meta($_POST['wp_user_id'],'mepr-address-one',true),
								"address_line2" => get_user_meta($_POST['wp_user_id'],'mepr-address-two',true),
								"address_line3" => get_user_meta($_POST['wp_user_id'],'mepr_address_line_3',true),
								"city" => get_user_meta($_POST['wp_user_id'],'mepr-address-city',true),
								"region" => get_user_meta($_POST['wp_user_id'],'mepr-address-state',true),
								"country_code" => get_user_meta($_POST['wp_user_id'],'mepr-address-country',true),
								"postal_code" => get_user_meta($_POST['wp_user_id'],'mepr-address-zip',true),
								"company_name" => $first_name.' '.$last_name.(($billing_company = get_user_meta($_POST['wp_user_id'],'billing_company',true)) ? ' ('.$billing_company.')' : '')
							]
						]]);
					} catch (Exception $e) {
						wp_mail('errors@douglassdigital.com', 'IOH - GoCardless Exception thrown8', print_r($e,true));
						wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode($e->getMessage()).'&is_error=1&step=4&wp_user_id='.$_POST['wp_user_id'].'&hash='.$hash);exit;
					}
					if (!$redirect_flow) {
						wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('Could not create Gocardless redirect_flow').'&is_error=1&step=4&wp_user_id='.$_POST['wp_user_id'].'&hash='.$hash);exit;
					} else {
						update_user_meta($_POST['wp_user_id'], 'gocardless_redirect_flow_id', $redirect_flow->id);
						header('Location: '.$redirect_flow->redirect_url);exit;
					}
				}
			}
			if ($step==2) {
				if (!($wp_user = get_user_by('id', $_GET['wp_user_id']))) {
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('It seems the user you started registering with is no longer available. Please start again.').'&is_error=1');exit;
				}
				if (!isset($_GET['wp_user_id']) || !isset($_GET['hash']) || !CommonFunctions_IOH::isExpirableHashValid($_GET['hash'], $_GET['wp_user_id'], self::$reg_salt.'stp2')) {
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('Your session has expired. Please start again.').'&is_error=1');exit;
				}
			}
			if ($step==3) {
				if (!($wp_user = get_user_by('id', $_GET['wp_user_id']))) {
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('It seems the user you started registering with is no longer available. Please start again.').'&is_error=1');exit;
				}
				if (!isset($_GET['wp_user_id']) || !isset($_GET['hash']) || !CommonFunctions_IOH::isExpirableHashValid($_GET['hash'], $_GET['wp_user_id'], self::$reg_salt.'stp3')) {
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('Your session has expired. Please start again.').'&is_error=1');exit;
				}
			}
			if ($step==4) {
				if (!($wp_user = get_user_by('id', $_GET['wp_user_id']))) {
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('It seems the user you started registering with is no longer available. Please start again.').'&is_error=1');exit;
				}
				if (!isset($_GET['wp_user_id']) || !isset($_GET['hash']) || !CommonFunctions_IOH::isExpirableHashValid($_GET['hash'], $_GET['wp_user_id'], self::$reg_salt.'stp4')) {
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('Your session has expired. Please start again.').'&is_error=1');exit;
				}
				$membership_price_after_discount_code = get_user_meta($_GET['wp_user_id'], 'membership_price_after_discount_code', true);
				$membership_price=is_numeric($membership_price_after_discount_code) ? $membership_price_after_discount_code : self::getMembershipTypeFullPrice(self::$default_reg_membership_type, (bool)!get_user_meta($_GET['wp_user_id'], 'registering_as_international', true));

				if (isset($_GET['paypal_return']) || isset($_REQUEST['redirect_flow_id']) || (!is_null($membership_price) && $membership_price<=0)) {
					if ((isset($_GET['paypal_return']) && isset($_GET['hash_paypal']) && $_GET['paypal_return']== 'success' && CommonFunctions_IOH::isExpirableHashValid($_GET['hash_paypal'], $_GET['wp_user_id'], self::$reg_salt.'stp4-paypl-succes') && isset($_REQUEST['payment_status']) && $_REQUEST['payment_status']=='Completed')
							|| (isset($_REQUEST['redirect_flow_id']) && isset($_GET['hash_gocardless']) && isset($_GET['gateway']) && in_array($_GET['gateway'], ['gocardless-monthly','gocardless-quarterly','gocardless-annually']) && CommonFunctions_IOH::isExpirableHashValid($_GET['hash_gocardless'], $_GET['wp_user_id'], self::$reg_salt.'stp4-gocrdless-succes'))
							|| (!is_null($membership_price) && $membership_price<=0)
						) {
						if (get_user_meta($_GET['wp_user_id'], 'ioh_reg_payment_completion_started', true)) {
							//the user pressed again the "Return to Merchant" or return to website button, just log them in and redirect, the 1st post will send the welcome email
							//check if the 1st post has already given the user the role subsciber, then we can log him in
							global $wpdb;
							$ioh_member_reg_complete_theprocess_after_API_JOIN_MEMBER = $wpdb->get_var($wpdb->prepare('SELECT meta_value FROM wp_usermeta WHERE user_id=%d AND meta_key=%s',$_GET['wp_user_id'],'ioh_member_reg_complete_theprocess_after_API_JOIN_MEMBER'));
							$wp_capabilities = $wpdb->get_var($wpdb->prepare('SELECT meta_value FROM wp_usermeta WHERE user_id=%d AND meta_key=%s',$_GET['wp_user_id'],'wp_capabilities'));
							$wp_capabilities = maybe_unserialize($wp_capabilities);
							while ((!array_key_exists('subscriber', $wp_capabilities) || !$wp_capabilities['subscriber']) && !$ioh_member_reg_complete_theprocess_after_API_JOIN_MEMBER) {
								sleep(3);
								$ioh_member_reg_complete_theprocess_after_API_JOIN_MEMBER = $wpdb->get_var($wpdb->prepare('SELECT meta_value FROM wp_usermeta WHERE user_id=%d AND meta_key=%s',$_GET['wp_user_id'],'ioh_member_reg_complete_theprocess_after_API_JOIN_MEMBER'));
								$wp_capabilities = $wpdb->get_var($wpdb->prepare('SELECT meta_value FROM wp_usermeta WHERE user_id=%d AND meta_key=%s',$_GET['wp_user_id'],'wp_capabilities'));
								$wp_capabilities = maybe_unserialize($wp_capabilities);
							}
							if ($ioh_member_reg_complete_theprocess_after_API_JOIN_MEMBER) {
								wp_safe_redirect('/?msg='.urlencode('Your payment was successful, and your account is currently being created. You will be notified via email when this is done. Thank you for joining the Institute of Hospitality.'));exit;
							}
							//login the user and redirect him to his dashboard
							wp_set_current_user($_GET['wp_user_id'], $wp_user->user_login);
							wp_set_auth_cookie($_GET['wp_user_id']);
//							do_action( 'wp_login', $wp_user->user_login, $wp_user);
							wp_safe_redirect('/account/?msg='.urlencode('Thank you for joining the '.get_option('blogname').'. Your payment was successful and you will be receiving a welcome email shortly.').'&ioh_welcome_message=1&reg_complete=1');exit;
						}
						update_user_meta($_GET['wp_user_id'], 'ioh_reg_payment_completion_started', time());
						if (get_user_meta($_GET['wp_user_id'], 'OOMI_Member_RecordId', true)) {
							//the user has previously finished the reg
							return;
						}
						$PaidAmount=null;
						if (isset($_REQUEST['redirect_flow_id']) && $membership_price > 0) {
							update_user_meta($_GET['wp_user_id'], 'ioh_reg_payment_method', 'gocardless');
							update_user_meta($_GET['wp_user_id'], 'ioh_reg_gateway', $_GET['gateway']);
							$redirect_flow_id = get_user_meta($_GET['wp_user_id'], 'gocardless_redirect_flow_id', true);
							if ($_REQUEST['redirect_flow_id'] != $redirect_flow_id) {
								wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('redirect_flow_id is not valid.').'&is_error=1&step=4&wp_user_id='.$_GET['wp_user_id'].'&hash='.CommonFunctions_IOH::createExpirableHash($_GET['wp_user_id'], self::$reg_salt.'stp4', get_user_meta($_GET['wp_user_id'], 'temp_reg_started_at_stamp', true)));exit;
							}
							GoCardlessFunctions::loadGoCardlessClient();
							if (!GoCardlessFunctions::$gocardless_client) {
								wp_die('gocardless_client could not be created');
							}
							try {
								$redirect_flow_complete = GoCardlessFunctions::$gocardless_client->redirectFlows()->complete($redirect_flow_id,['params'=>['session_token'=>CommonFunctions_IOH::createExpirableHash($_GET['wp_user_id'], self::$reg_salt.'stp4-gocrdless-session_tkn', get_user_meta($_GET['wp_user_id'], 'temp_reg_started_at_stamp', true),false)]]);
							} catch (Exception $e) {
								wp_mail('errors@douglassdigital.com', 'IOH - GoCardless Exception thrown9', print_r($e,true));
								wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode($e->getMessage()).'&is_error=1&step=4&wp_user_id='.$_GET['wp_user_id'].'&hash='.CommonFunctions_IOH::createExpirableHash($_GET['wp_user_id'], self::$reg_salt.'stp4', get_user_meta($_GET['wp_user_id'], 'temp_reg_started_at_stamp', true)));exit;
							}
							if (!$redirect_flow_complete) {
								wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode('Your session to complete the Direct Debit has expired, please start again.').'&is_error=1&step=4&wp_user_id='.$_GET['wp_user_id'].'&hash='.CommonFunctions_IOH::createExpirableHash($_GET['wp_user_id'], self::$reg_salt.'stp4', get_user_meta($_GET['wp_user_id'], 'temp_reg_started_at_stamp', true)));exit;
							}
							//create a subscription
							$interval_unit = $_GET['gateway'] == 'gocardless-annually' ? 'yearly' : 'monthly';
							$links = $redirect_flow_complete->links;
							update_user_meta($_GET['wp_user_id'], 'gocardless_mandate', $links->mandate);
							$mandate_obj = GoCardlessFunctions::$gocardless_client->mandates()->get($links->mandate);
							$admin_fee = 0;
							if (!is_numeric($membership_price_after_discount_code)) {
								if (!($thepost=get_page_by_title(self::$default_reg_membership_type, OBJECT, 'memberpressproduct'))) {
									wp_die(self::$default_reg_membership_type.' membership not found...');
								}
								$admin_fee = MeprUtils::format_float((float)get_post_meta($thepost->ID, 'IOH_mepr_product_admin_fee', true));
								$membership_price -= $admin_fee;
							}
							if ($_GET['gateway'] == 'gocardless-annually') {
								$membership_price_extrapayment = $membership_price;
							} else if ($_GET['gateway'] == 'gocardless-quarterly') {
								$membership_price_extrapayment = round($membership_price/12, 2);
								$membership_price = round($membership_price/4, 2);
							} else if ($_GET['gateway'] == 'gocardless-monthly') {
								$membership_price_extrapayment = $membership_price = round($membership_price/12, 2);
							}
							try {
								$subscription = GoCardlessFunctions::$gocardless_client->subscriptions()->create(['params'=>[
									'name'=>'IOH registration for membership "'.self::$default_reg_membership_type.'".',
									'amount'=>round($membership_price*100), //Amount in pence
									'currency'=>ioh_shortcodes::get_gocard_currency_from_mandate_scheme($mandate_obj->scheme),
									'month'=>$interval_unit=='yearly' ? strtolower(date('F')) : null,
									'day_of_month'=>($j=date('j'))<=28 ? $j : -1,
									'interval'=>$_GET['gateway'] == 'gocardless-quarterly' ? 3 : 1,
									'interval_unit'=>$interval_unit,
									'links'=>['mandate'=>$links->mandate]
								]]);
							} catch (Exception $e) {
								// Other error
								wp_mail('errors@douglassdigital.com', 'IOH - GoCardless Exception thrown10', print_r($links,true) .' ---- '. print_r($e,true));
								wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode($e->getMessage()).'&is_error=1&step=4&wp_user_id='.$_GET['wp_user_id'].'&hash='.CommonFunctions_IOH::createExpirableHash($_GET['wp_user_id'], self::$reg_salt.'stp4', get_user_meta($_GET['wp_user_id'], 'temp_reg_started_at_stamp', true)));exit;
							}
							update_user_meta($_GET['wp_user_id'], 'gocardless_subscription', $subscription->id);
							try {
								$gp=GoCardlessFunctions::$gocardless_client->payments()->create(['params'=>[
									'description'=>'IOH registration for membership "'.self::$default_reg_membership_type.'"'.($admin_fee>0 ? " - including £$admin_fee admin fee." : '.'),
									'amount'=>round(($membership_price_extrapayment+$admin_fee)*100), //Amount in pence
									'currency'=>ioh_shortcodes::get_gocard_currency_from_mandate_scheme($mandate_obj->scheme),
									'links'=>['mandate'=>$links->mandate],
								]]);
							} catch (Exception $e) {
								wp_mail('errors@douglassdigital.com', 'IOH - GoCardless Exception thrown11', print_r($e,true));
								wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?msg='.urlencode($e->getMessage()).'&is_error=1&step=4&wp_user_id='.$_GET['wp_user_id'].'&hash='.CommonFunctions_IOH::createExpirableHash($_GET['wp_user_id'], self::$reg_salt.'stp4', get_user_meta($_GET['wp_user_id'], 'temp_reg_started_at_stamp', true)));exit;
							}
							$PaidAmount=0; //it will be sent to oomi when the payment becomes paid_out
							update_user_meta($_GET['wp_user_id'], 'ioh_send_gocard_payment_to_oomi0', ['gc_id'=>$gp->id, 'gc_status'=>$gp->status, 'description'=>'IOH registration for membership "'.self::$default_reg_membership_type.'"'.($admin_fee>0 ? " - including £$admin_fee admin fee." : '.'), 'amount'=>round(($membership_price_extrapayment+$admin_fee)*100), 'last_updated'=>date('Y-m-d H:i:s')]);
							/*
							//hold the user creation, create him later on the GC paid_out date
							$body='Your Direct Debit payment was successful, and your account is currently being created. You will be notified via email when this is done, you will receive an official welcome email confirming you have joined the Institute of Hospitality, once you have received this, you will be able to login to your IoH online profile. This will take between 5 to 6 working days, please be patient. We look forward to welcoming you to the Institute of Hospitality.';
							wp_mail($wp_user->user_email, 'Your IOH Direct Debit payment was successful', $body);
							wp_safe_redirect('/?msg='.urlencode($body));exit;*/
						} else if (isset($_GET['paypal_return']) && $_GET['paypal_return']== 'success') {
							if (!isset($_REQUEST['txn_id'])) {
								wp_mail('errors@douglassdigital.com', 'IOH - no txn_id from paypal provided on reg', print_r($_REQUEST,true)."\n".print_r($_GET,true));
							}
							update_user_meta($_GET['wp_user_id'], 'paypal_txn_id', isset($_REQUEST['txn_id']) ? $_REQUEST['txn_id'] : '');
							update_user_meta($_GET['wp_user_id'], 'ioh_reg_payment_method', 'paypal');
						} else {
							update_user_meta($_GET['wp_user_id'], 'ioh_reg_payment_method', 'free');
						}
						//create the member in Oomi
						if (($title = get_user_meta($_GET['wp_user_id'], 'mepr_title_name', true))) $title=ucfirst($title);
						$title_record_id = OOMI::GetOOMIEntityRecordId('TITLE', $title, 'Description');
						$first_name = get_user_meta($_GET['wp_user_id'], 'first_name', true);
						$last_name = get_user_meta($_GET['wp_user_id'], 'last_name', true);
						$mepr_middle_name = get_user_meta($_GET['wp_user_id'], 'mepr_middle_name', true);
						$mepr_preferred_name = get_user_meta($_GET['wp_user_id'], 'mepr_preferred_name', true);
						$mepr_date_of_birth = get_user_meta($_GET['wp_user_id'], 'mepr_date_of_birth', true);
						$mepr_email = get_user_meta($_GET['wp_user_id'], 'mepr_email', true);
						$addr1 = get_user_meta($_GET['wp_user_id'], 'mepr-address-one', true);
						$addr2 = get_user_meta($_GET['wp_user_id'], 'mepr-address-two', true);
						$addr3 = get_user_meta($_GET['wp_user_id'], 'mepr_address_line_3', true);
						$city = get_user_meta($_GET['wp_user_id'], 'mepr-address-city', true);
						$county = get_user_meta($_GET['wp_user_id'], 'mepr-address-state', true);
						$country = get_user_meta($_GET['wp_user_id'], 'mepr-address-country', true);
						$county_record_id = OOMI::GetOOMIEntityRecordId('COUNTY', $county, 'Description');
						$country_record_id = OOMI::GetOOMIEntityRecordId('COUNTRY', $country);
						$all_countries = MeprUtils::countries();
						if (isset($all_countries[$country])) $country = $all_countries[$country];
						$zip = get_user_meta($_GET['wp_user_id'], 'mepr-address-zip', true);
						$mepr_phone_number = get_user_meta($_GET['wp_user_id'], 'mepr_phone_number', true);
						$mepr_mobile = get_user_meta($_GET['wp_user_id'], 'mepr_mobile', true);

						$billing_company = get_user_meta($_GET['wp_user_id'], 'billing_company', true);
						$b_addr1 = get_user_meta($_GET['wp_user_id'], 'mepr_business_address_1', true);
						$b_addr2 = get_user_meta($_GET['wp_user_id'], 'mepr_business_address_2', true);
						$b_addr3 = get_user_meta($_GET['wp_user_id'], 'mepr_business_address_3', true);
						$b_city = get_user_meta($_GET['wp_user_id'], 'mepr_business_town', true);
						$b_county = get_user_meta($_GET['wp_user_id'], 'mepr_business_county', true);
						$b_country = get_user_meta($_GET['wp_user_id'], 'mepr_business_country', true);
						$b_county_record_id = OOMI::GetOOMIEntityRecordId('COUNTY', $b_county, 'Description');
						$b_country_record_id = OOMI::GetOOMIEntityRecordId('COUNTRY', $b_country);
						if (isset($all_countries[$b_country])) $b_country = $all_countries[$b_country];
						$b_zip = get_user_meta($_GET['wp_user_id'], 'mepr_business_postcode', true);
						$mepr_business_email = get_user_meta($_GET['wp_user_id'], 'mepr_business_email', true);
						$mepr_business_telephone = get_user_meta($_GET['wp_user_id'], 'mepr_business_telephone', true);
						$directory_job_title = get_user_meta($_GET['wp_user_id'], 'mepr_job_title', true);
						$mepr_preferred_address = get_user_meta($_GET['wp_user_id'], 'mepr_preferred_address', true);
						$mepr_preferred_email = get_user_meta($_GET['wp_user_id'], 'mepr_preferred_email', true);
						$mepr_preferred_telephone = get_user_meta($_GET['wp_user_id'], 'mepr_preferred_telephone', true);
						$password = get_user_meta($_GET['wp_user_id'], 'oomi_password_temp_user', true);

						$discount_code_for_membership_applied = get_user_meta($_GET['wp_user_id'], 'discount_code_for_membership_applied', true);
						if (!($thepost=get_page_by_title(self::$default_reg_membership_type, OBJECT, 'memberpressproduct'))) {
							wp_die(self::$default_reg_membership_type.' membership not found');
						}
						$OOMI_MEMBER_Category_RecordId = get_post_meta($thepost->ID, 'OOMI_MEMBER_Category_RecordId', true);
						//create the company in Oomi (if new was selected)
						if (get_user_meta($_GET['wp_user_id'], 'ioh_reg_organisation_choice', true) == 'new') {
							//create the company in OOMI and get the RecordId
							$fields = array(
								'EntityName'=>'ACCOUNT',
								'AccountFullName'=>$billing_company,
								'AccountName'=>$billing_company,
								'MailingAddressLine1'=>$b_addr1,
								'MailingAddressLine2'=>$b_addr2,
								'MailingAddressLine3'=>$b_addr3,
								'MailingAddressTown'=>$b_city,
								'MailingAddressCounty'=>$b_county_record_id,
								'MailingAddressCountyName'=>$b_county,
								'MailingAddressCountry'=>$b_country_record_id,
								'MailingAddressCountryName'=>$b_country,
								'MailingAddressPostcode'=>$b_zip,
								'EmailAddress'=>$mepr_business_email,
								'Telephone1'=>$mepr_business_telephone,
								'MobileNumber'=>'',
								'MainContactEmailAddress'=>$mepr_email,
								'MainContactJobTitle'=>$directory_job_title
							);
							$resp=OOMI::OomiRunAPI('InsertAPI', $fields);
							if ($resp && $resp->Error->ErrorCode == 200) {
								$OOMI_Contact_MainAccount_RecordId = json_decode($resp->Records);
								if (is_object($OOMI_Contact_MainAccount_RecordId)) {
									$OOMI_Contact_MainAccount_RecordId = $OOMI_Contact_MainAccount_RecordId->RecordId;
								}
								update_user_meta($_GET['wp_user_id'], 'OOMI_Contact_MainAccount_RecordId', $OOMI_Contact_MainAccount_RecordId);
								$fields = array(
									'EntityName'=>'API_ABANDON_BASKET',
									'RecordId'=>get_user_meta($_GET['wp_user_id'],'OOMI_API_ABANDON_BASKET_RecordId',true),
									'Completed'=>'N',
									'StepNumber'=>4,
									'Account'=>$OOMI_Contact_MainAccount_RecordId,
									'AccountName'=>$billing_company
								);
								OOMI::OomiRunAPI('InsertAPI', $fields);
							} else {
								wp_mail('errors@douglassdigital.com','IOH MEMBER ACCOUNT InsertAPI NOT SUCCESS response','For wp_user_id='.$_GET['wp_user_id']."\n".(!$resp ? 'Empty response - '.gettype($resp) : 'ErrorCode: '.$resp->Error->ErrorCode."\n".print_r($resp, true))."\n".print_r($fields, true));
							}
						} else $OOMI_Contact_MainAccount_RecordId = get_user_meta($_GET['wp_user_id'], 'OOMI_Contact_MainAccount_RecordId', true);
						$label_name = $title. ' ' .substr($first_name,0,1) . ' ' . $last_name;
						$PaymentMethod = $PaymentMethodName = $PaymentFrequency = $PaymentFrequencyName = '';$TotalInstallmentsInAnYear=1;
						if ($membership_price > 0 && isset($_REQUEST['redirect_flow_id'])) {
							$resp=OOMI::OomiRunAPI('GetEntity', array(
								'EntityName'=>'PAYMENT_METHOD',
								'Fields'=>'Description',
								'Criterias'=>array((object)["Field"=>"PaymentMethodId","Operator"=>"3","Rank"=>"1","Value"=>'Go Card']),
								'Logic'=>'1',
								'PageNo'=>1,
								'PageSize'=>1
							));
							if (!$resp || $resp->Error->ErrorCode != 200 || !$resp->Records) {
								wp_mail('errors@douglassdigital.com','IOH MEMBER PAYMENT_METHOD GetEntity failed',(!$resp ? 'Empty response - '.gettype($resp) : 'ErrorCode: '.$resp->Error->ErrorCode."\n".print_r($resp, true)));
							} else {
								$PaymentMethod = $resp->Records[0]->RecordId;
								$PaymentMethodName = $resp->Records[0]->Description;
							}
							if ($_GET['gateway']=='gocardless-quarterly') {
								$TotalInstallmentsInAnYear=4;
							} else if ($_GET['gateway']=='gocardless-monthly') {
								$TotalInstallmentsInAnYear=12;
							}
						}
						//get the PaymentFrequency from oomi to pass it to API_JOIN_MEMBER
						$resp=OOMI::OomiRunAPI('GetEntity', array(
							'EntityName'=>'PAYMENT_FREQUENCY',
							'Fields'=>'Description',
							'Criterias'=>array((object)["Field"=>"TotalInstallmentsInAnYear","Operator"=>"3","Rank"=>"1","Value"=>$TotalInstallmentsInAnYear], (object)["Field"=>"Active","Operator"=>"3","Rank"=>"2","Value"=>'Y']),
							'Logic'=>'1 AND 2',
							'PageNo'=>1,
							'PageSize'=>1
						));
						if (!$resp || $resp->Error->ErrorCode != 200 || !$resp->Records) {
							wp_mail('errors@douglassdigital.com','IOH MEMBER PAYMENT_FREQUENCY GetEntity failed',(!$resp ? 'Empty response - '.gettype($resp) : 'ErrorCode: '.$resp->Error->ErrorCode."\n".print_r($resp, true)));
						} else {
							$PaymentFrequency = $resp->Records[0]->RecordId;
							$PaymentFrequencyName = $resp->Records[0]->Description;
						}
						
						$fields = array(
							'EntityName'=>'API_JOIN_MEMBER',
							'ShortDescription'=>substr('Registration with membership "'.self::$default_reg_membership_type.'"'.($discount_code_for_membership_applied ? ' (Discount Code "'.$discount_code_for_membership_applied.'" applied)': ''),0,100),
							'PromotionCode'=>$discount_code_for_membership_applied ? $discount_code_for_membership_applied : '',
							'Title'=>$title_record_id,
							'TitleName'=>$title,
							'FirstName'=>$first_name,
							'MiddleName'=>$mepr_middle_name,
							'LastName'=>$last_name,
							'LabelName'=>$label_name,
							'PreferredName'=>$mepr_preferred_name,
							'DateOfBirth'=>$mepr_date_of_birth,
							'MemberCategory'=>$OOMI_MEMBER_Category_RecordId,
							'MemberCategoryName'=>self::$default_reg_membership_type,
							'Account'=>$OOMI_Contact_MainAccount_RecordId,
							'AccountName'=>$billing_company,
							'Email'=>$mepr_email,
							'RetypeEmail'=>$mepr_email,
							'Password'=>$password,
							'CmPostcode'=>$zip,
							'CmAddressLine1'=>$addr1,
							'CmAddressLine2'=>$addr2,
							'CmAddressLine3'=>$addr3,
							'CmTown'=>$city,
							'CmState'=>$county,
							'CmCountyName'=>$county,
							'CmCounty'=>$county_record_id,
							'CmCountry'=>$country_record_id,
							'CmCountryName'=>$country,
							'CmTelephone'=>$mepr_phone_number,
							'CmMobile'=>$mepr_mobile,
							'TotalAmount'=>$membership_price,
							'CmJobTitle'=>'',
							'AccountCountry'=>$b_country_record_id,
							'AccountCountryName'=>$b_country,
							'AccountCounty'=>$b_county_record_id,
							'AccountCountyName'=>$b_county,
							'JobTitle'=>$directory_job_title,
							'JobFunction'=>'',
							'AccountEmail'=>$mepr_email,
							'AccountTelephone'=>$mepr_phone_number,
							'AccountFax'=>'',
							'DataProtection'=>'Y',
							'PaidAmount'=>$PaidAmount ?? $membership_price,
							'FreeMembership'=>$membership_price>0 ? 'N' : 'Y',
							'PaymentMethod'=>$PaymentMethod,
							'PaymentMethodName'=>$PaymentMethodName,
							'PaymentFrequency'=>$PaymentFrequency,
							'PaymentFrequencyName'=>$PaymentFrequencyName
						);
						$resp2=OOMI::OomiRunAPI('InsertAPI', $fields);$OOMI_api_join_member_RecordId = null;
						if (!$resp2 || $resp2->Error->ErrorCode != 200) {
//							wp_mail('errors@douglassdigital.com','IOH MEMBER API_JOIN_MEMBER NOT SUCCESS response',(!$resp2 ? 'Empty response - '.gettype($resp2) : 'ErrorCode: '.$resp2->Error->ErrorCode."\n".print_r($resp2, true))."\n".print_r($fields, true));
//							wp_safe_redirect('/become-a-member/?msg='.urlencode('Sorry, we couldn\'t process your application at this time. Please allow us some time to do so. We\'ll let you know via email.').'&is_error=1');exit;
						} else {
							$OOMI_api_join_member_RecordId = json_decode($resp2->Records);
							if (is_object($OOMI_api_join_member_RecordId)) {
								$OOMI_api_join_member_RecordId = $OOMI_api_join_member_RecordId->RecordId;
							}
						}
						$Member_RecordId=$ContactSeqId=$MemberId=null;
						$attempts = 0;
						while (!$ContactSeqId || !$MemberId) {
							if (!$ContactSeqId) {
								$fields = array(
									'EntityName'=>'API_JOIN_MEMBER',
									'Fields'=>'ContactSeqId',
									'Criterias'=>array((object)["Field"=>$OOMI_api_join_member_RecordId ? "RecordId" : "Email","Operator"=>"3","Rank"=>"1","Value"=>$OOMI_api_join_member_RecordId ? $OOMI_api_join_member_RecordId : $mepr_email]),
									'Logic'=>'1',
									'PageNo'=>1,
									'PageSize'=>1
								);
								$resp22=OOMI::OomiRunAPI('GetEntity', $fields);
								if ($resp22 && $resp22->Records && $resp22->Error->ErrorCode == 200 && !empty($resp22->Records[0]->ContactSeqId)) {
									$ContactSeqId = $resp22->Records[0]->ContactSeqId;
								} else {
									sleep(8);$attempts++;
								}
							}
							if ($ContactSeqId) {
								$fields = array(
									'EntityName'=>'MEMBER',
									'Fields'=>'MemberId',
									'Criterias'=>array((object)["Field"=>"Contact","Operator"=>"3","Rank"=>"1","Value"=>$ContactSeqId]),
									'Logic'=>'1',
									'PageNo'=>1,
									'PageSize'=>1
								);
								$resp3=OOMI::OomiRunAPI('GetEntity', $fields);
								if ($resp3 && $resp3->Records && $resp3->Error->ErrorCode == 200 && !empty($resp3->Records[0]->MemberId)) {
									$Member_RecordId = $resp3->Records[0]->RecordId;
									$MemberId = $resp3->Records[0]->MemberId;
								} else {
									sleep(8);$attempts++;
								}
							}
							if ($attempts==10) {
								break 1;
							}
						}
						//at this point there should be a record in CONTACT & MEMBER
						if (!$ContactSeqId || !$MemberId) {
							update_user_meta($_GET['wp_user_id'], 'ioh_member_reg_complete_theprocess_after_API_JOIN_MEMBER', 1);
//							wp_mail('errors@douglassdigital.com','IOH MEMBER reg COULD NOT FETCH $ContactSeqId & $MemberId',print_r($OOMI_api_join_member_RecordId, true).' -- '.print_r($_GET, true));
							wp_safe_redirect('/?msg='.urlencode('Your payment was successful, and your account is currently being created. You will be notified via email when this is done. Thank you for joining the Institute of Hospitality.'));exit;
						}
						ioh_shortcodes::member_reg_complete_theprocess_after_API_JOIN_MEMBER(get_defined_vars(),$_GET['wp_user_id']);
						//login the user and redirect him to his dashboard
						wp_set_current_user($_GET['wp_user_id'], $wp_user->user_login);
						wp_set_auth_cookie($_GET['wp_user_id']);
						do_action( 'wp_login', $wp_user->user_login, $wp_user);
						wp_safe_redirect('/account/?msg='.urlencode('Thank you for joining the '.get_option('blogname').'. Your payment was successful and you will be receiving a welcome email shortly.').'&ioh_welcome_message=1&reg_complete=1');exit;
					}
				}
			}
		}
	}
	public function ioh_student_reg($atts) {
		$atts = shortcode_atts(array(
		), $atts);
		$step = isset($_GET['step']) ? $_GET['step'] : 1;
		if ($step==2 && isset($_GET['oomi_Contact_RecordId'])) {
			$step2_fields_values = array();
			foreach (self::$student_reg_step2_fields as $f) {
				$step2_fields_values[$f] = isset($_GET['fields_to_pass'][$f]) ? $_GET['fields_to_pass'][$f] : '';
			}
			extract($step2_fields_values);
		} ?>
		<script src="https://www.google.com/recaptcha/api.js" async defer></script>
		<script type="text/javascript">
		jQuery(function ($) {
			<?php if ($step==2) { ?>
			$('.fusion-page-title-secondary').after('<div>Welcome,<br><?=isset($_GET['oomi_univ_Salutation']) ? esc_js($_GET['oomi_univ_Salutation']) : ''?><br><a href="<?=strtok($_SERVER['REQUEST_URI'], '?')?>?logoutt=1">Logout</a></div>');
			$("#dob").datepicker({
				dateFormat : 'dd/mm/yy',
				changeMonth: true,
				changeYear: true,
				yearRange: '-110y:c+nn', maxDate: '-1D'
			});
			$("#course_end_date").datepicker({
				dateFormat : 'dd/mm/yy',
				changeMonth: true,
				changeYear: true,
				minDate: '+1D', maxDate: '+20Y'
			});
			<?php } ?>
			$('#ioh_student_reg').submit(function(){
				$("input[type='submit']", this)
				  .val("Please Wait...")
				  .attr('disabled', 'disabled');
				return true;
			});
		});
		</script>
		<style>
			.row  {
				margin-top:22px;
			}
			.req_label {
				font-weight: bold;
				color: tomato;
			}
			.ioh-student_reg-wrapper input[type="submit"] {
				border: none;
				padding: 16px 32px !important;
				background-color: #ff6600;
				font-weight: bold;
				color: #fff !important;
				cursor: pointer;
			}
		</style>
		<form action="" method="post" id="ioh_student_reg">
			<div class="container ioh-student_reg-wrapper step_<?=$step?>">
				<?php if ($step==1) : ?>
				<div class="row" style="text-align: center;">
					<img src="/wp-content/uploads/custom_images/ioh_logo.png" align="absmiddle" />
					<div class="col-md-12">As the first step to register for your free student membership, please enter the login details for your university/college below. Your tutor or programme leader will have these.</div>
				</div>
				<div class="row">
					<div class="col-md-4"><label for="username">Username</label> <span class="req_label">*</span></div>
					<div class="col-md-8"><input type="text" name="username" id="username" value="" placeholder="Enter your username here" /></div>
				</div>
				<div class="row">
					<div class="col-md-4"><label for="password">Password</label> <span class="req_label">*</span></div>
					<div class="col-md-8"><input type="password" name="password" id="password" placeholder="Enter your password here" /></div>
				</div>
				<div class="row">
					<div class="col-md-2"></div>
					<div class="col-md-10"><div class="g-recaptcha" data-sitekey="<?=self::$g_recaptcha_sitekey;?>"></div></div>
				</div>
				<div class="row">
					<div class="col-md-4"></div>
					<div class="col-md-8"><input type="hidden" name="submit_1" value="1" /><input type="submit" name="submit_11" value="Submit" /></div>
				</div>
				<?php endif; ?>
				<?php if ($step==2) :
					$titles = array();
					$resp=OOMI::OomiRunAPI('GetEntity', array(
						'EntityName'=>'TITLE',
						'Fields'=>'Description',
						'Criterias'=>array((object)["Field"=>"Description","Operator"=>"3","Rank"=>"1","Value"=>'Ms'], (object)["Field"=>"Description","Operator"=>"3","Rank"=>"2","Value"=>'Mrs'], (object)["Field"=>"Description","Operator"=>"3","Rank"=>"3","Value"=>'Mr'], (object)["Field"=>"Description","Operator"=>"3","Rank"=>"4","Value"=>'Miss']),
						'Logic'=>'1 OR 2 OR 3 OR 4',
						'PageNo'=>1,
						'PageSize'=>'20',
					));
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 700)) {
						wp_die('We cannot fetch TITLEs at the moment. Please try again later.');
					}
					$titles = $resp->Records; ?>
					<input type="hidden" name="hash" value="<?=esc_attr($_GET['hash']);?>" />
					<input type="hidden" name="oomi_Contact_RecordId" value="<?=esc_attr($_GET['oomi_Contact_RecordId']);?>" />
					<input type="hidden" name="oomi_MemberId" value="<?=esc_attr($_GET['oomi_MemberId']);?>" />
					<input type="hidden" name="oomi_MemberCategory_RecordId" value="<?=esc_attr($_GET['oomi_MemberCategory_RecordId']);?>" />
					<input type="hidden" name="oomi_MemberCategory_Name" value="<?=esc_attr($_GET['oomi_MemberCategory_Name']);?>" />
					<input type="hidden" name="oomi_univ_Salutation" value="<?=esc_attr($_GET['oomi_univ_Salutation']);?>" />
					<div class="row"><div class="col-md-12">As an Education Membership Scheme Student (EMSS) you will gain free access to your personalised Member's Area containing the Institute's online resources, exclusive member discounts, the CPD tool and you will also be able to use the Enquiry Service provided by our qualified librarians.<br><br>
						IMPORTANT: If you have been provided with your EMS Student membership number and login details at an earlier date, please do not do the registration below again. In case you have forgotten your login details or you would like to change your email address or any of the other details you provided us with, please contact us at <a href="mailto:library@instituteofhospitality.org">library@instituteofhospitality.org</a>. We will update your membership record accordingly and send you a confirmation via email. Thank you for your co-operation.</div></div>
					<div class="row">
						<div class="col-md-3"><label for="title">Title</label> <span class="req_label">*</span></div>
						<div class="col-md-9"><select name="title">
							<option value="">Please Select</option>
							<?php
							foreach ($titles as $title_obj) { ?>
							<option value="<?=$title_obj->RecordId?>"<?=$title_obj->RecordId==$title ? ' selected' : ''?>><?=$title_obj->Description?></option>
							<?php } ?>
						</select></div>
					</div>
					<div class="row">
						<div class="col-md-3"><label for="last_name">Last Name</label> <span class="req_label">*</span></div>
						<div class="col-md-9"><input type="text" name="last_name" id="last_name" placeholder="Enter your Last Name here" value="<?=esc_attr($last_name);?>" /></div>
					</div>
					<div class="row">
						<div class="col-md-3"><label for="first_name">First Name</label> <span class="req_label">*</span></div>
						<div class="col-md-9"><input type="text" name="first_name" id="first_name" placeholder="Enter your First Name here" value="<?=esc_attr($first_name);?>" /></div>
					</div>
					<div class="row">
						<div class="col-md-3"><label for="middle_name">Middle Name</label></div>
						<div class="col-md-9"><input type="text" name="middle_name" id="middle_name" placeholder="Enter your Middle Name here" value="<?=esc_attr($middle_name);?>" /></div>
					</div>
					<div class="row">
						<div class="col-md-3"><label for="dob">Date of Birth (dd/mm/yyyy): </label> <span class="req_label">*</span></div>
						<div class="col-md-9"><input type="text" name="dob" id="dob" value="<?=esc_attr($dob);?>" placeholder="dd/mm/yyyy" style="max-width:200px;" /></div>
					</div>
					<div class="row">
						<div class="col-md-3"><label for="mobile_number">Mobile Number</label> <span class="req_label">*</span></div>
						<div class="col-md-9"><input type="text" name="mobile_number" id="mobile_number" placeholder="Enter your Mobile Number here" value="<?=esc_attr($mobile_number);?>" /></div>
					</div>
					<div class="row">
						<div class="col-md-3"><label for="personal_email">Personal email</label> <span class="req_label">*</span></div>
						<div class="col-md-9"><input type="email" name="personal_email" id="personal_email" placeholder="Enter your personal email i.e. @gmail @hotmail etc" value="<?=esc_attr($personal_email);?>" /></div>
					</div>

					<div class="row">
						<div class="col-md-3"><label for="secondary_email">Secondary email</label></div>
						<div class="col-md-9"><input type="email" name="secondary_email" id="secondary_email" placeholder="Enter your Secondary email here" value="<?=esc_attr($secondary_email);?>" /></div>
					</div>
					<div class="row">
						<div class="col-md-3">
							<label for="password">Password</label><span class="req_label">*</span>
							<ul class="password-reqs"><li>At least 8 characters long</li>
							<li>At least one from at least 3 of these - lowercase, uppercase, number, special character (i.e. ?!$@*)</li>
							</ul>
						</div>
						<div class="col-md-9"><input type="password" name="password" id="password" placeholder="Enter your password here" value="<?=esc_attr($password);?>" /></div>
					</div>
					<div class="row">
						<div class="col-md-3"><label for="course_end_date">Course End Date (dd/mm/yyyy): </label> <span class="req_label">*</span></div>
						<div class="col-md-9"><input type="text" name="course_end_date" id="course_end_date" value="<?=esc_attr($course_end_date);?>" placeholder="dd/mm/yyyy" style="max-width:200px;" /></div>
					</div>
					<div class="row">
						<div class="col-md-3"></div>
						<div class="col-md-9"><label style="cursor:pointer;"><input type="checkbox" name="i_agree" value="1" /> <span class="req_label">*</span> I agree that I have read and agreed to the</label> <a href="/terms-and-conditions/" target="_blank"><?=get_option('blogname');?>'s Terms and Conditions</a></div>
					</div>
					<div class="row">
						<div class="col-md-3"></div>
						<div class="col-md-9"><div class="g-recaptcha" data-sitekey="<?=self::$g_recaptcha_sitekey;?>"></div></div>
					</div>
					<div class="row">
						<div class="col-md-3"></div>
						<div class="col-md-9"><input type="hidden" name="submit_2" value="1" /><input type="submit" name="submit_22" value="Submit" /></div>
					</div>
			<?php endif; ?>
			</div>
		</form>
	<?php
	}
	public function ioh_become_a_member($atts) {
		$atts = shortcode_atts(array(
		), $atts);
		if (!ioh_shortcodes::$paypal_client_auth['clientId'] || !ioh_shortcodes::$paypal_client_auth['clientSecret']) {
			ob_start(); ?>
				<h3 class="dd_cpd-frontend-not-loggedin">Please set paypal clientId & clientSecret</h3>
			<?php
			return ob_get_clean();
		}
		$step = isset($_GET['step']) ? $_GET['step'] : 1;
		if ($step==1) {
			$email = isset($_GET['fields_to_pass']['email']) ? $_GET['fields_to_pass']['email'] : '';
		}
		if ($step==2 && isset($_GET['wp_user_id'])) {
			if (get_user_meta($_GET['wp_user_id'],'temp_reg_started_from_linkedin',true)) {
				$email = get_user_meta($_GET['wp_user_id'],'mepr_email',true);
			}
			$title = isset($_GET['fields_to_pass']['title']) ? $_GET['fields_to_pass']['title'] : get_user_meta($_GET['wp_user_id'],'mepr_title_name',true);
			$first_name = isset($_GET['fields_to_pass']['first_name']) ? $_GET['fields_to_pass']['first_name'] : get_user_meta($_GET['wp_user_id'],'first_name',true);
			$last_name = isset($_GET['fields_to_pass']['last_name']) ? $_GET['fields_to_pass']['last_name'] : get_user_meta($_GET['wp_user_id'],'last_name',true);
			$middle_name = isset($_GET['fields_to_pass']['middle_name']) ? $_GET['fields_to_pass']['middle_name'] : get_user_meta($_GET['wp_user_id'],'mepr_middle_name',true);
			$preferred_name = isset($_GET['fields_to_pass']['preferred_name']) ? $_GET['fields_to_pass']['preferred_name'] : get_user_meta($_GET['wp_user_id'],'mepr_preferred_name',true);
			$dob = isset($_GET['fields_to_pass']['dob']) ? $_GET['fields_to_pass']['dob'] : (($dob=get_user_meta($_GET['wp_user_id'],'mepr_date_of_birth',true)) && DateTime::createFromFormat('Y-m-d', $dob) ? DateTime::createFromFormat('Y-m-d', $dob)->format('d/m/Y') : '');
			$address_line_1 = isset($_GET['fields_to_pass']['address_line_1']) ? $_GET['fields_to_pass']['address_line_1'] : get_user_meta($_GET['wp_user_id'],'mepr-address-one',true);
			$address_line_2 = isset($_GET['fields_to_pass']['address_line_2']) ? $_GET['fields_to_pass']['address_line_2'] : get_user_meta($_GET['wp_user_id'],'mepr-address-two',true);
			$address_line_3 = isset($_GET['fields_to_pass']['address_line_3']) ? $_GET['fields_to_pass']['address_line_3'] : get_user_meta($_GET['wp_user_id'],'mepr_address_line_3',true);
			$town = isset($_GET['fields_to_pass']['town']) ? $_GET['fields_to_pass']['town'] : get_user_meta($_GET['wp_user_id'],'mepr-address-city',true);
			$county = isset($_GET['fields_to_pass']['county']) ? $_GET['fields_to_pass']['county'] : get_user_meta($_GET['wp_user_id'],'mepr-address-state',true);
			$country = isset($_GET['fields_to_pass']['country']) ? $_GET['fields_to_pass']['country'] : get_user_meta($_GET['wp_user_id'],'mepr-address-country',true);
			$postcode = isset($_GET['fields_to_pass']['postcode']) ? $_GET['fields_to_pass']['postcode'] : get_user_meta($_GET['wp_user_id'],'mepr-address-zip',true);
			$telephone_number = isset($_GET['fields_to_pass']['telephone_number']) ? $_GET['fields_to_pass']['telephone_number'] : get_user_meta($_GET['wp_user_id'],'mepr_phone_number',true);
			$mobile_number = isset($_GET['fields_to_pass']['mobile_number']) ? $_GET['fields_to_pass']['mobile_number'] : get_user_meta($_GET['wp_user_id'],'mepr_mobile',true);
			$business_email = isset($_GET['fields_to_pass']['business_email']) ? $_GET['fields_to_pass']['business_email'] : get_user_meta($_GET['wp_user_id'],'mepr_business_email',true);
			$business_telephone_number = isset($_GET['fields_to_pass']['business_telephone_number']) ? $_GET['fields_to_pass']['business_telephone_number'] : get_user_meta($_GET['wp_user_id'],'mepr_business_telephone',true);
			$directory_job_title = isset($_GET['fields_to_pass']['directory_job_title']) ? $_GET['fields_to_pass']['directory_job_title'] : get_user_meta($_GET['wp_user_id'],'mepr_job_title',true);
			$preferred_address = isset($_GET['fields_to_pass']['preferred_address']) ? $_GET['fields_to_pass']['preferred_address'] : get_user_meta($_GET['wp_user_id'],'mepr_preferred_address',true);
			$preferred_email = isset($_GET['fields_to_pass']['preferred_email']) ? $_GET['fields_to_pass']['preferred_email'] : get_user_meta($_GET['wp_user_id'],'mepr_preferred_email',true);
			$preferred_telephone = isset($_GET['fields_to_pass']['preferred_telephone']) ? $_GET['fields_to_pass']['preferred_telephone'] : get_user_meta($_GET['wp_user_id'],'mepr_preferred_telephone',true);
		}
		if ($step==3 && isset($_GET['wp_user_id'])) {
			$organisation_choice = isset($_GET['fields_to_pass']['organisation_choice']) ? $_GET['fields_to_pass']['organisation_choice'] : '';
			$OOMI_Contact_MainAccount_RecordId = isset($_GET['fields_to_pass']['OOMI_Contact_MainAccount_RecordId']) ? $_GET['fields_to_pass']['OOMI_Contact_MainAccount_RecordId'] : get_user_meta($_GET['wp_user_id'],'OOMI_Contact_MainAccount_RecordId',true);
			$organisation_name = isset($_GET['fields_to_pass']['organisation_name']) ? $_GET['fields_to_pass']['organisation_name'] : get_user_meta($_GET['wp_user_id'],'billing_company',true);
			$address_line_1 = isset($_GET['fields_to_pass']['address_line_1']) ? $_GET['fields_to_pass']['address_line_1'] : get_user_meta($_GET['wp_user_id'],'mepr_business_address_1',true);
			$address_line_2 = isset($_GET['fields_to_pass']['address_line_2']) ? $_GET['fields_to_pass']['address_line_2'] : get_user_meta($_GET['wp_user_id'],'mepr_business_address_2',true);
			$address_line_3 = isset($_GET['fields_to_pass']['address_line_3']) ? $_GET['fields_to_pass']['address_line_3'] : get_user_meta($_GET['wp_user_id'],'mepr_business_address_3',true);
			$town = isset($_GET['fields_to_pass']['town']) ? $_GET['fields_to_pass']['town'] : get_user_meta($_GET['wp_user_id'],'mepr_business_town',true);
			$county = isset($_GET['fields_to_pass']['county']) ? $_GET['fields_to_pass']['county'] : get_user_meta($_GET['wp_user_id'],'mepr_business_county',true);
			$country = isset($_GET['fields_to_pass']['country']) ? $_GET['fields_to_pass']['country'] : get_user_meta($_GET['wp_user_id'],'mepr_business_country',true);
			$postcode = isset($_GET['fields_to_pass']['postcode']) ? $_GET['fields_to_pass']['postcode'] : get_user_meta($_GET['wp_user_id'],'mepr_business_postcode',true);
		}
		if ($step==4 && isset($_GET['wp_user_id'])) {
			$gateway = isset($_GET['fields_to_pass']['gateway']) ? $_GET['fields_to_pass']['gateway'] : '';
		}
		if ($step==1) { ?>
		<script src="https://www.google.com/recaptcha/api.js" async defer></script>
		<?php }
		if ($step==2 || $step==3) { ?>
		<script type="text/javascript" src="https://maps.googleapis.com/maps/api/js?key=***&libraries=places&callback=initAutocomplete" async defer></script>
		<?php }
		if ($step==4) { ?>
		<script src="https://www.paypal.com/sdk/js?client-id=<?=ioh_shortcodes::$paypal_client_auth['clientId'];?>&currency=GBP"></script>
		<?php }
		if ($step==1 || $step==2 || $step==3 || $step==4) { ?>
		<script type="text/javascript">
		<?php if ($step==2 || $step==3) { ?>
			var placeSearch, autocomplete;
			function initAutocomplete() {
				// Create the autocomplete object, restricting the search to geographical
				// location types.
				autocomplete = new google.maps.places.Autocomplete(
					/** @type {!HTMLInputElement} */(document.getElementById('autocomplete')),
					{types: ['geocode']});

				// When the user selects an address from the dropdown, populate the address
				// fields in the form.
				autocomplete.addListener('place_changed', fillInAddress);
			}
			function fillInAddress() {
				// Get the place details from the autocomplete object.
				var place = autocomplete.getPlace();
				 document.getElementById('address_line_1').value = '';
				 document.getElementById('address_line_2').value = '';
				 document.getElementById('address_line_3').value = '';
				 document.getElementById('town').value = '';
				 document.getElementById('county').value = '';
				 document.getElementById('country').value = '';
				 document.getElementById('postcode').value = '';

				// Get each component of the address from the place details
				// and fill the corresponding field on the form.
				var addressType, add_to_address_line=1, added_to_address_lines=0;
				for (var i = 0; i < place.address_components.length; i++) {
				  addressType = place.address_components[i].types[0];
				  if (addressType=='street_number') {
					document.getElementById('address_line_'+add_to_address_line).value += place.address_components[i]['short_name'];
				  }
				  if (addressType=='premise') {
					document.getElementById('address_line_'+add_to_address_line).value += document.getElementById('address_line_'+add_to_address_line).value ? ' ' : '';
					document.getElementById('address_line_'+add_to_address_line).value += place.address_components[i]['long_name'];
					added_to_address_lines++;
					if (added_to_address_lines<3) add_to_address_line++;
				  }
				  if (addressType=='route') {
					document.getElementById('address_line_'+add_to_address_line).value += document.getElementById('address_line_'+add_to_address_line).value ? ' ' : '';
					document.getElementById('address_line_'+add_to_address_line).value += place.address_components[i]['long_name'];
					added_to_address_lines++;
					if (added_to_address_lines<3) add_to_address_line++;
				  }
				  if (addressType=='locality') {
					document.getElementById('address_line_'+add_to_address_line).value += document.getElementById('address_line_'+add_to_address_line).value ? ' ' : '';
					document.getElementById('address_line_'+add_to_address_line).value += place.address_components[i]['long_name'];
					added_to_address_lines++;
					if (added_to_address_lines<3) add_to_address_line++;
				  }
				  if (addressType=='neighborhood') {
					document.getElementById('address_line_'+add_to_address_line).value += document.getElementById('address_line_'+add_to_address_line).value ? ' ' : '';
					document.getElementById('address_line_'+add_to_address_line).value += place.address_components[i]['long_name'];
					added_to_address_lines++;
					if (added_to_address_lines<3) add_to_address_line++;
				  }

				  if (addressType=='postal_town') {
					document.getElementById('town').value += place.address_components[i]['long_name'];
				  }
				  if (addressType=='administrative_area_level_2') {
					document.getElementById('county').value += place.address_components[i]['long_name'];
				  }
				  if (addressType=='country') {
					document.getElementById('country').value = place.address_components[i]['short_name'];
				  }
				  if (addressType=='postal_code' || addressType=='postal_code_prefix') {
					document.getElementById('postcode').value += place.address_components[i]['long_name'];
				  }
//				  alert(addressType + ' - ' +place.address_components[i]['short_name'] + ' - ' +place.address_components[i]['long_name']);
				}
			}
			function geolocate() {
				if (navigator.geolocation) {
				  navigator.geolocation.getCurrentPosition(function(position) {
					var geolocation = {
					  lat: position.coords.latitude,
					  lng: position.coords.longitude
					};
					var circle = new google.maps.Circle({
					  center: geolocation,
					  radius: position.coords.accuracy
					});
					autocomplete.setBounds(circle.getBounds());
				  });
				}
			}
			<?php } ?>
			jQuery(function ($) {
			<?php if ($step==1 || $step==2) { ?>
					$(document).on("keyup","#password",function(e) {
						//exclude some keys
						if (e.which == 9 || e.which == 13 || e.which == 16 || e.which == 17 || e.which == 18 || e.which == 19 || e.which == 20 || e.which == 27 || (e.which >= 33 && e.which <= 40) || (e.which >= 91 && e.which <= 93) || (e.which >= 144 && e.which <= 145)) {
							return;
						}
						var theval = $(this).val(), passes, regex;
						if (theval.length) {
							//The Password must be at least 8 characters, it must contain at least 1 from at least 3 of these - lower case, upper case, digit, special character (i.e. ?!$@*)
							passes=0;
							if (theval.length >= 8) {
								regex = new RegExp('[a-z]+');
								if (regex.test(theval)) passes++;
								regex = new RegExp('[A-Z]+');
								if (regex.test(theval)) passes++;
								regex = new RegExp('[0-9]+');
								if (regex.test(theval)) passes++;
								regex = new RegExp('[!"#¬£$%&\'()*+.,\/:;<=>?@\[\\\]^_`{|}~-]'); //special character
								if (regex.test(theval)) passes++;
							}
							if (passes<=1) {
								$('#password-meter').attr("class","ioh-weakpass");
								$('#password-meter').html('Very Weak');
							} else if (passes==2) {
								$('#password-meter').attr("class","ioh-weakpass");
								$('#password-meter').html('Weak');
							} else if (passes==3) {
								$('#password-meter').attr("class","ioh-mediumpass");
								$('#password-meter').html('Strong');
							} else if (passes>3) {
								$('#password-meter').attr("class","ioh-strongpass");
								$('#password-meter').html('Very Strong');
							}
						} else {
							$('#password-meter').attr("class","ioh-nopass");
							$('#password-meter').html('Password Strength');
						}
					});
			<?php } ?>
			<?php if ($step==2) { ?>
				$("#dob").datepicker({
					dateFormat : 'dd/mm/yy',
					changeMonth: true,
					changeYear: true,
					yearRange: '-110y:c+nn', maxDate: '-1D'
				});
			<?php } ?>
			<?php if ($step==3) {
				$nonce = wp_create_nonce("search_existing_organisations_nonce541"); ?>
				if ($('#organisation_name').val()) $('#search_existing_organisations_result_selected').html('<b>Selected Organisation:</b> '+$('#organisation_name').val());
				$(document).on("click",".search_existing_organisations_record",function() {
					$('#OOMI_Contact_MainAccount_RecordId').val($(this).attr('OOMI_Contact_MainAccount_RecordId'));
					$('#organisation_name').val($(this).attr('organisation_name'));
					$('#search_existing_organisations_result').html('');
					$('#search_existing_organisations_result_selected').html('<b>Selected Organisation:</b> '+$(this).text());
					var populate_address_fields = {'address_line_1':'MailingAddressLine1', 'address_line_2':'MailingAddressLine2', 'address_line_3':'MailingAddressLine3', 'town':'MailingAddressTown', 'county':'MailingAddressCountyName', 'country':'MailingAddressCountryName', 'postcode':'MailingAddressPostcode'}, theval;
					for (var i in populate_address_fields) {
						theval = $(this).attr(populate_address_fields[i]);
						if (i=='address_line_3' && $(this).attr('MailingAddressLine4')) {
							if (theval) theval+=', ';
							theval+=$(this).attr('MailingAddressLine4');
						}
						$('#'+i).val(theval);
					}
				});
				$(document).on("mouseover",".search_existing_organisations_record",function() {
					$(this).css({'background-color':'#DEDEDE'});
				});
				$(document).on("mouseout",".search_existing_organisations_record",function() {
					$(this).css({'background-color':'#FFFFFF'});
				});
				$('#search_existing_organisations').keyup(function (e) {
					//exclude some keys
					if (e.which == 9 || e.which == 13 || e.which == 16 || e.which == 17 || e.which == 18 || e.which == 19 || e.which == 20 || e.which == 27 || (e.which >= 33 && e.which <= 40) || (e.which >= 91 && e.which <= 93) || (e.which >= 144 && e.which <= 145)) {
						return;
					}
					var theval = $(this).val();
					if (theval.length>2) {
						$('#search_existing_organisations_result').html('<img id="search_existing_organisations_result_loader" src="/wp-admin/images/loading.gif" align="absmiddle" />');
						$.ajax({
							url:'<?=admin_url('admin-ajax.php');?>',
							type:'POST',
							cache : false,
							dataType:'json',
							data : {
								action:'search_existing_organisations',
								keyword:theval,
								nonce:'<?=$nonce?>'
							},
							success : function(data) {
								$('#search_existing_organisations_result_loader').remove();
								if (typeof data['error'] == 'string') {alert(data['error']);return;}
								if (!data.length)
									$('#search_existing_organisations_result').html('No Results found.');
								else {
									var thehtml = '<ul style="padding-left: 5px;margin-top: 5px;border: solid 1px #ccc;">', address_fields_attrs=['AccountFullName','EmailAddress','Telephone1','MailingAddressLine1','MailingAddressLine2','MailingAddressLine3','MailingAddressLine4','MailingAddressTown','MailingAddressPostcode','MailingAddressCountyName','MailingAddressCountryName'], address_fields_attrs_html;
									for (var i=0;i<data.length;i++) {
										address_fields_attrs_html='';
										for (var k in address_fields_attrs) {
											address_fields_attrs_html+=address_fields_attrs[k]+'="'+data[i][address_fields_attrs[k]]+'" ';
										}
										thehtml += '<li style="cursor:pointer;padding: 5px;" OOMI_Contact_MainAccount_RecordId="'+data[i].RecordId+'" organisation_name="'+data[i].AccountFullName+'" '+address_fields_attrs_html+'class="search_existing_organisations_record">'+ data[i].AccountFullName+(data[i].MailingAddressPostcode ? ', '+data[i].MailingAddressPostcode : '')+'</li>';
									}
									thehtml += '</ul>';
									$('#search_existing_organisations_result').html(thehtml);
								}
							}
						});
					} else $('#search_existing_organisations_result').html('');
				});
				$('input[name="organisation_choice"]').change(function (e) {
					var theval = $(this).val();
					if (theval == 'existing') {
						$('#search_existing_organisations_wrapper').slideDown();
						$('#new_organisation_wrapper').slideUp();
					}
					if (theval == 'new') {
						$('#search_existing_organisations_wrapper').slideUp();
						$('#new_organisation_wrapper').slideDown();
					}
				});
			<?php } ?>
			<?php if ($step==4) { ?>
				$(document).on('click','input[type="radio"][name="gateway"]',function(e) {
					if ($(this).val()=='paypal') {
						$('#submit_44').slideUp(400,function () {
						if (!$('#paypal-button-container').html().length) {
						$('#paypal-button-container').hide();
						// Render the PayPal button into #paypal-button-container
						paypal.Buttons({
							style: {
								color:  'blue',
								shape:  'pill',
								label:  'pay',
								height: 40,
								width: '100%'
							},
							// Set up the transaction
							createOrder: function(data, actions) {
								return actions.order.create({
									intent:'CAPTURE',
									payer:{
										name:{given_name:'<?=esc_js(get_user_meta($_GET['wp_user_id'],'first_name',true));?>',surname:'<?=esc_js(get_user_meta($_GET['wp_user_id'],'last_name',true));?>'},
										email_address:'<?=esc_js(get_user_meta($_GET['wp_user_id'],'mepr_email',true));?>'
//										,address:{
//											address_line_1:'<?=esc_js(get_user_meta($_GET['wp_user_id'], 'mepr-address-one', true));?>',
//											address_line_2:'<?=esc_js(get_user_meta($_GET['wp_user_id'], 'mepr-address-two', true));?>',
//											admin_area_1:'<?=esc_js(get_user_meta($_GET['wp_user_id'], 'mepr-address-state', true));?>',
//											admin_area_2:'<?=esc_js(get_user_meta($_GET['wp_user_id'], 'mepr-address-city', true));?>',
//											postal_code:'<?=esc_js(get_user_meta($_GET['wp_user_id'], 'mepr-address-zip', true));?>',
//											country_code:'<?=esc_js(get_user_meta($_GET['wp_user_id'], 'mepr-address-country', true));?>'
//										}
									},
									purchase_units: [{
										description:'<?=esc_js(substr(self::$default_reg_membership_type.' Membership'.(($discount_code_for_membership_applied=get_user_meta($_GET['wp_user_id'], 'discount_code_for_membership_applied', true)) ? ' (Discount Code "'.$discount_code_for_membership_applied.'" applied)': '').' ('.get_user_by('id',$_GET['wp_user_id'])->user_email.')',0,127));?>',
										amount: {
											currency_code: 'GBP',<?php $membership_price_after_discount_code = get_user_meta($_GET['wp_user_id'], 'membership_price_after_discount_code', true);
											$membership_price=is_numeric($membership_price_after_discount_code) ? $membership_price_after_discount_code : self::getMembershipTypeFullPrice(self::$default_reg_membership_type, (bool)!get_user_meta($_GET['wp_user_id'], 'registering_as_international', true)); ?>
											value:'<?=$membership_price;?>'
										}
									}]
								});
							},
							// Finalize the transaction
							onApprove: function(data, actions) {
								setTimeout(function () {
									$('<div></div>').appendTo('body').html('<div id="respp"><img src="/wp-admin/images/spinner-2x.gif" style="vertical-align:middle;" id="mmloader" /></div>').dialog({
										modal: true,
										title: 'Thank you',
										zIndex: 10000,
										autoOpen: true,
										position: { my: 'center', at: 'top+200'},
										width: '60%',
										resizable: false,
										buttons: {},
										closeOnEscape: false
									});
								},700);

								return actions.order.capture().then(function(details) {
									// Show a success message to the buyer
		//							alert('Transaction completed by ' + details.payer.name.given_name + '!');
		//							if (details.status == 'COMPLETED')
		//								alert('Thank you fo purchasing');
									// Call the server to verify the transaction
									$.ajax({
										url:'<?=admin_url('admin-ajax.php');?>',
										method: 'POST',
										cache: false,
										dataType:'html',
										data: {action: 'ioh_complete_paypal_reg_payment', orderID: data.orderID, wp_user_id:'<?=$_GET['wp_user_id']?>', nonce:'<?=hash('sha256','RLDKb[kNe0gSXUl{?n+TJ1K6$d6Q87er?ykIGK7xbC'.$_GET['wp_user_id'].date('Y-m-d-H'));?>'}
									}).done(function(response) {
										if (response.indexOf('--||--')!==-1) {
											var response2 = response.split('--||--');
											$('#respp').append(' '+response2[0]);
											setTimeout(function () {
												document.location=response2[1];
											},2000);
										} else $('#respp').html(response);
									});
								});
							}
						}).render('#paypal-button-container');
						$('#paypal-button-container').slideDown();
						}
						});
					} else if ($.inArray($(this).val(), ['gocardless-monthly','gocardless-quarterly','gocardless-annually']) > -1) {
						$('#paypal-button-container').slideUp(400,function () {
							$('#submit_44').slideDown();
							$('#paypal-button-container').html('');$('#paypal-button-container').show();
						});
					}
				});
			<?php } ?>
			$('#ioh_become_a_member_form').submit(function(){
				$("input[type='submit']", this)
				  .val("Please Wait...")
				  .attr('disabled', 'disabled');
				return true;
			});
			});
		</script>
		<?php } ?>
		<style>
			#main {
				padding-left:10px;
				padding-right:10px;
			}
			.container {
				padding: 0px;
			}
			.ioh-reg-wrapper {
				text-align: center;
				max-width: 100%;
			}
			.ioh-reg-wrapper input[type="submit"], .ioh-reg-wrapper input[type="button"] {
				border: none;
				padding:11px 18px 10px 18px;
				background-color:#ff6600;
				font-weight: bold;
				color: #FFF;
				cursor: pointer;
			}
			.ioh-reg-wrapper input[type="text"], .ioh-reg-wrapper input[type="email"], .ioh-reg-wrapper input[type="password"] {
				padding: 8px;
				height: auto !important;
				color: #111;
				font-size: 16px;
			}
			.ioh-reg-wrapper img {
				vertical-align: middle;
			}
			.ioh-reg-wrapper h2 {
				text-align: left;
				font-size: 24px !important;
				/* padding-top:3px; */
			}
			.row  {
				margin-top:16px;
			}
			.row div {
				text-align: left;
			}
			.row label {
				font-weight: bold;
				cursor: pointer;
			}
			.row a {
				text-decoration: underline;
			}
			.theor {
				width: 100%;
				text-align: center;
				border-bottom: 1px solid #cdcdcd;
				line-height: 0em;
				margin:40px 0 35px;
				font-size: 20px;
			}
			.theor span {
				color:#aaa;
				background:#fff;
				padding:0 15px;
			}
			.req_label {
				font-weight: bold;
				color: tomato;
			}
			.tooltip .tooltip-inner {
				padding:8px;
				padding-left:20px;
			}
			.ioh-nopass {
				background: #EEE;
				border: 1px solid #707071;
				color: #707071;
			}
			.ioh-weakpass {
				background: #FFAE6B;
				border: 1px solid #3E0002;
				color: #3E0002;
			}
			.ioh-mediumpass {
				background: #5AD869;
				border: 1px solid #672E00;
				color: #672E00;
			}
			.ioh-strongpass {
				background:  #5AD869;
				border: 1px solid #002004;
				color: #002004;
			}
			.password-reqs {
				margin-top: 0px;
			}

			#show-hide-password {
				float: right;
				cursor:pointer;
			}

		</style>
<script>
	function togglePassType() {

		var x = document.getElementById('password');
		var y = document.getElementById('confirm_password');
		if (x.type === "password") {
        x.type = "text";
		y.type = "text";
		document.getElementById("show-hide-password").innerHTML = "Hide Password <i class=\"fa fa-eye-slash\"></i>";
    } else {
        x.type = "password";
        y.type = "password";
		document.getElementById("show-hide-password").innerHTML = "Show Password <i class=\"fa fa-eye\"></i>";
    }



}
</script>
	<form action="" method="post" id="ioh_become_a_member_form">
	<div class="container ioh-reg-wrapper step_<?=$step?>">
		<?php if ($step==1) : ?>
		<img src="/wp-content/uploads/custom_images/ioh_logo.png" align="absmiddle" />
		<div class="step-1-info">
			<h3>Welcome!</h3>
			<p>You are one click away from joining the IoH</p>
			<p>To join, click to sign up using your LinkedIn profile or provide your email and set a password.</p>
			<p>We will create your new IoH profile, take you to payment and your membership journey with the IoH will begin.</p>
		</div>
		<div class="row sign-up-with-linkedin"><a href="<?=strtok($_SERVER['REQUEST_URI'], '?').'?sign_up_with_linkedin=1'?>"><img src="/wp-content/uploads/custom_images/sign_up_with_linkedin.png" align="absmiddle" border="0" /></a></div>
		<div class="row theor"><span>OR</span></div>
		<div class="row">
			<div class="col-md-12"><label for="email">Email Address</label> <span class="req_label">*</span></div>
			<div class="col-md-12"><input type="email" name="email" id="email" value="<?=esc_attr($email);?>" placeholder="Enter your email address" /></div>
		</div>
		<div class="row">
			<div class="col-md-12"><label for="password">Password</label> <span class="req_label">*</span>
				<ul class="password-reqs">
					<li>At least 8 characters long</li>
					<li>At least one from at least 3 of these - lowercase, uppercase, number, special character (i.e. ?!$@*)</li>
				</ul>
			</div>
			<div class="col-md-12"><input type="password" name="password" id="password" placeholder="Choose a password" /><a id="show-hide-password" class="show-hide-password"  onClick="togglePassType()">Show Password <i class="fa fa-eye"></i></a></div>
		</div>
		<div class="row" style="margin-top:15px;">
			<div class="col-md-12"><label for="confirm_password">Confirm Password</label> <span class="req_label">*</span></div>
			<div class="col-md-12"><input type="password" name="confirm_password" id="confirm_password" placeholder="Re-enter your password" /><div id="password-meter" style="margin-top:16px;padding:6px;font-size:14px;width:100%" class="ioh-nopass">Password Strength</div></div>
		</div>
		<div class="row" style="margin-top:15px;">
			<div class="col-md-12"><label><input type="checkbox" name="international" id="international" value="1" /> I'm applying to join from outside the UK/EU.</label></div>
		</div>
		<div class="row">
			<div class="col-md-12"><label><input type="checkbox" name="i_agree" value="1" /> <span class="req_label">*</span> I agree that I have read and agreed to the</label> <a href="/terms-and-conditions/" target="_blank"><?=get_option('blogname');?>'s Terms and Conditions</a></div>
		</div>
		<div class="row">
			<div class="col-md-12"></div>
			<div class="col-md-12"><div class="g-recaptcha" data-sitekey="<?=self::$g_recaptcha_sitekey;?>"></div></div>
		</div>
		<div class="row">
			<div class="col-md-12"></div>
			<div class="col-md-12"><input type="hidden" name="submit_1" value="1" /><input type="submit" name="submit_11" value="Create Account" /></div>
		</div>

		<?php endif;
		if ($step==2) {
			$all_titles = array('mr'=>'Mr','miss'=>'Miss','ms'=>'Ms','mrs'=>'Mrs','dr'=>'Dr');
			$all_countries = MeprUtils::countries();
			?>
		<input type="hidden" name="hash" value="<?=esc_attr($_GET['hash']);?>" />
		<input type="hidden" name="wp_user_id" value="<?=esc_attr($_GET['wp_user_id']);?>" />
		<div class="row">
		<script>
	function togglePassType() {

		var x = document.getElementById('password');
		var y = document.getElementById('confirm_password');
		if (x.type === "password") {
        x.type = "text";
		y.type = "text";
		document.getElementById("show-hide-password").innerHTML = "Hide Password <i class=\"fa fa-eye-slash\"></i>";
    } else {
        x.type = "password";
        y.type = "password";
		document.getElementById("show-hide-password").innerHTML = "Show Password <i class=\"fa fa-eye\"></i>";
    }

}
</script>
			<div class="col-md-9">
				<div class="form-panel">
					<h2>Personal Details</h2>
					<?php
					if (get_user_meta($_GET['wp_user_id'],'temp_reg_started_from_linkedin',true)) { ?>
						<div class="row">
							<div class="col-md-12"><label for="email">Email Address</label> <span class="req_label">*</span></div>
							<div class="col-md-12"><?=esc_attr($email);?></div>
						</div>
						<div class="row">
							<div class="col-md-12"><label for="password">Password</label> <span class="req_label">*</span>
								<ul class="password-reqs">
									<li>At least 8 characters long</li>
									<li>At least one from at least 3 of these - lowercase, uppercase, number, special character (i.e. ?!$@*)</li>
								</ul>
							</div>
							<div class="col-md-12"><input type="password" name="password" id="password" placeholder="Choose a password" /><br/>
							<a id="show-hide-password" class="show-hide-password"  onClick="togglePassType()">Show Password <i class="fa fa-eye"></i></a></div>

						</div>
						<div class="row" style="margin-top:15px;">
							<div class="col-md-12"><label for="confirm_password">Confirm Password</label> <span class="req_label">*</span></div>
							<div class="col-md-12"><input type="password" name="confirm_password" id="confirm_password" placeholder="Re-enter your password" /><div id="password-meter" style="margin-top:16px;padding:6px;font-size:14px;width:100%" class="ioh-nopass">Password Strength</div></div>
						</div>
						<div class="row" style="margin-top:15px;">
							<div class="col-md-12"><label><input type="checkbox" name="international" id="international" value="1" /> I'm applying to join from outside the UK/EU.</label></div>
						</div>
						<div class="row">
							<div class="col-md-12"><label><input type="checkbox" name="i_agree" value="1" /> <span class="req_label">*</span> I agree that I have read and agreed to the</label> <a href="/terms-and-conditions/" target="_blank"><?=get_option('blogname');?>'s Terms and Conditions</a></div>
						</div><hr style="margin-top:20px;"/>
					<?php } ?>
					<div class="row new-row">
						<div class="col-md-2"><label for="title">Title</label>
						<br>
						<select name="title" id="title">
						<?php foreach ($all_titles as $key=>$val) { ?>
							<option value="<?=$key?>"<?=$title==$key ? ' selected' : ''?>><?=$val?></option>
						<?php
						}
						?>
						</select>
						</div>
						<div class="col-md-5"><label for="first_name">First Name</label> <span class="req_label">*</span><br><input type="text" name="first_name" id="first_name" value="<?=esc_attr($first_name)?>" placeholder="First Name" /></div>
						<div class="col-md-5"><label for="last_name">Last Name</label> <span class="req_label">*</span><br><input type="text" name="last_name" id="last_name" value="<?=esc_attr($last_name)?>" placeholder="Last Name" /></div>
					</div>
					<div class="row">
						<div class="col-md-6"><label for="middle_name">Middle Name</label><br><input type="text" name="middle_name" id="middle_name" value="<?=esc_attr($middle_name)?>" placeholder="Middle Name" /></div>
						<div class="col-md-6"><label for="preferred_name">Preferred Name</label> <span class="req_label">*</span><br><input type="text" name="preferred_name" id="preferred_name" value="<?=esc_attr($preferred_name)?>" placeholder="Preferred Name" /></div>
					</div>
					<div class="row">
						<div class="col-md-6"><label for="dob">Date of Birth</label> <span class="req_label">*</span><br><input type="text" name="dob" id="dob" value="<?=esc_attr($dob)?>" placeholder="Date of Birth (DOB)" /></div>
					</div>
					<div class="row new-row">
						<div class="col-md-12">
							<label name="autocomplete" for="autocomplete">Address Lookup</label>
							<input id="autocomplete" placeholder="Start typing to find your address" onFocus="geolocate()" type="text" />
						</div>
					</div>
					<div class="row">
						<div class="col-md-6"><label for="address_line_1">Address Line 1</label> <span class="req_label">*</span><br><input type="text" name="address_line_1" id="address_line_1" value="<?=esc_attr($address_line_1)?>" placeholder="Address Line 1" /></div>
						<div class="col-md-6"><label for="address_line_2">Address Line 2</label><br><input type="text" name="address_line_2" id="address_line_2" value="<?=esc_attr($address_line_2)?>" placeholder="Address Line 2" /></div>
					</div>
					<div class="row">
						<div class="col-md-6"><label for="address_line_3">Address Line 3</label><br><input type="text" name="address_line_3" id="address_line_3" value="<?=esc_attr($address_line_3)?>" placeholder="Address Line 3" /></div>
						<div class="col-md-6"><label for="town">Town</label> <span class="req_label">*</span><br><input type="text" name="town" id="town" value="<?=esc_attr($town)?>" placeholder="Town" /></div>
					</div>
					<div class="row">
						<div class="col-md-6"><label for="county">County</label><br><input type="text" name="county" id="county" value="<?=esc_attr($county)?>" placeholder="County" /></div>
						<div class="col-md-6"><label for="country">Country</label> <span class="req_label">*</span><br><select  name="country" id="country">
									<option value="">Country</option>
									<option value="GB"<?=$country=='GB' ? ' selected' : ''?>>United Kingdom</option>
								<?php foreach ($all_countries as $key=>$val) : ?>
									<option value="<?=$key?>"<?=$country==$key ? ' selected' : ''?>><?=$val?></option>
								<?php endforeach; ?>
							</select></div>
					</div>
					<div class="row">
						<div class="col-md-6"><label for="postcode">Zip / Postcode</label> <span class="req_label">*</span><br><input type="text" name="postcode" id="postcode" value="<?=esc_attr($postcode)?>" placeholder="Postcode" /></div>
					</div>
					<div class="row new-row">
						<div class="col-md-6"><label for="telephone_number">Telephone Number</label><span class="req_label">*</span><br><input type="text" name="telephone_number" id="telephone_number" value="<?=esc_attr($telephone_number)?>" placeholder="Telephone Number" /></div>
						<div class="col-md-6"><label for="mobile_number">Mobile Number</label><span class="req_label">*</span><br><input type="text" name="mobile_number" id="mobile_number" value="<?=esc_attr($mobile_number)?>" placeholder="Mobile Number" /></div>
					</div>
					<div class="row new-row">
						<div class="col-md-6"><label for="business_telephone_number">Work Telephone Number</label><br><input type="text" name="business_telephone_number" id="business_telephone_number" value="<?=esc_attr($business_telephone_number)?>" placeholder="Work Telephone Number" /></div>
						<div class="col-md-6"><label for="business_email">Work Email</label><br><input type="text" name="business_email" id="business_email" value="<?=esc_attr($business_email)?>" placeholder="Business email" /></div>
					</div>
					<div class="row new-row">
						<div class="col-md-6"><label for="directory_job_title">Job Title</label><br><input type="text" name="directory_job_title" id="directory_job_title" value="<?=esc_attr($directory_job_title)?>" placeholder="Job Title" /></div>
						<div class="col-md-6"></div>
					</div>
					<div class="row new-row">
						<div class="col-md-12"><label>Which postal address should we send important information about your membership to?</label> <span class="req_label">*</span><br><label style="font-weight:normal;">Personal<input type="radio" name="preferred_address" value="personal"<?=$preferred_address=='personal' ? ' checked' : ''?> /></label> &nbsp;&nbsp;&nbsp;<label style="font-weight:normal;">Business<input type="radio" name="preferred_address" value="business"<?=$preferred_address=='business' ? ' checked' : ''?> /></label></div>
					</div>
					<div class="row">
						<div class="col-md-12"><label>Which email address should we send important information about your membership to?</label> <span class="req_label">*</span><br><label style="font-weight:normal;">Personal<input type="radio" name="preferred_email" value="personal"<?=$preferred_email=='personal' ? ' checked' : ''?>  /></label> &nbsp;&nbsp;&nbsp;<label style="font-weight:normal;">Business<input type="radio" name="preferred_email" value="business"<?=$preferred_email=='business' ? ' checked' : ''?> /></label></div>
					</div>
					<div class="row">
						<div class="col-md-12"><label>Which phone number should we contact you about your membership?</label> <span class="req_label">*</span><br><label style="font-weight:normal;">Personal<input type="radio" name="preferred_telephone" value="personal"<?=$preferred_telephone=='personal' ? ' checked' : ''?>  /></label> &nbsp;&nbsp;&nbsp;<label style="font-weight:normal;">Business<input type="radio" name="preferred_telephone" value="business"<?=$preferred_telephone=='business' ? ' checked' : ''?> /></label></div>
					</div>
					<div class="row new-row">
						<div class="col-md-6"><input type="hidden" name="submit_2" value="1" /><input class="dd-button-blue" type="submit" name="submit_22" value="Next: Organisation Details →" /></div>
					</div>
				</div>
			</div>
			<div class="col-md-3">
				<div class="form-panel form-panel-progress">
					<h3>Progress</h3>
					<div class="row" style="margin-top:7px;">
						<div class="col-md-2"><img style="max-width: none;" src="/wp-content/uploads/custom_images/check.png" align="absmiddle" border="0" /></div>
						<div class="col-md-10" style="padding-left: 0px;">Account created</div>
					</div>
					<div class="row" style="margin-top:7px;">
						<div class="col-md-2"><img style="max-width: none;" src="/wp-content/uploads/custom_images/grey-circle.png" align="absmiddle" border="0" /></div>
						<div class="col-md-10" style="padding-left: 0px;font-weight:bold;">Personal details</div>
					</div>
					<div class="row" style="margin-top:7px;">
						<div class="col-md-2"><img style="max-width: none;" src="/wp-content/uploads/custom_images/grey-circle.png" align="absmiddle" border="0" /></div>
						<div class="col-md-10" style="padding-left: 0px;">Organisation details</div>
					</div>
					<div class="row" style="margin-top:7px;">
						<div class="col-md-2"><img style="max-width: none;" src="/wp-content/uploads/custom_images/grey-circle.png" align="absmiddle" border="0" /></div>
						<div class="col-md-10" style="padding-left: 0px;">Complete Payment</div>
					</div>
				</div><br>
				<div class="form-panel">
					<h3>Are you a student?</h3>
					<div class="row" style="margin-top:7px;">
						<div class="col-md-12">You may be eligible for complimentary membership for the term of your education. Please contact your college/institution for more information. <a href="/membership/who-are-you/student/" target="_blank">Find out more</a></div>
					</div>
				</div><br>
				<div class="form-panel">
					<h3>Stuck? Need help?</h3>
					<div class="row" style="margin-top:7px;">
						<div class="col-md-12">If you need help or find something wrong with this form, please <a href="mailto:membership@instituteofhospitality.org" target="_blank">let us know</a>.</div>
					</div>
				</div>
			</div>
		</div>
		<?php
		}
		if ($step==3) {
			$all_countries = MeprUtils::countries(); ?>
		<input type="hidden" name="hash" value="<?=esc_attr($_GET['hash']);?>" />
		<input type="hidden" name="wp_user_id" value="<?=esc_attr($_GET['wp_user_id']);?>" />
		<div class="row">
			<div class="col-md-9">
				<div class="form-panel">
					<div class="row">
						<a href="<?=strtok($_SERVER['REQUEST_URI'], '?').'?step=2&wp_user_id='.$_GET['wp_user_id'].'&hash='.CommonFunctions_IOH::createExpirableHash($_GET['wp_user_id'], self::$reg_salt.'stp2', get_user_meta($_GET['wp_user_id'], 'temp_reg_started_at_stamp', true));?>" class="form-back">← Back to Personal Details</a>
						<a href="<?=strtok($_SERVER['REQUEST_URI'], '?').'?step=4&wp_user_id='.$_GET['wp_user_id'].'&hash='.CommonFunctions_IOH::createExpirableHash($_GET['wp_user_id'], self::$reg_salt.'stp4', get_user_meta($_GET['wp_user_id'], 'temp_reg_started_at_stamp', true));?>" class="form-back form-forward">Skip to Payment Details →</a>
					</div>
					<h2>Organisation Details</h2>
					<div class="row new-row org-select">
						<div class="col-md-12">
							<p>
								Share with us where you work so we can enhance your membership experience. You can search from the existing list of companies or create a new one.
							</p>

						</div>
						<div class="col-md-6">
							<label>
								<input type="radio" name="organisation_choice" value="existing"<?=$organisation_choice=='existing' ? ' checked' : ''?>  />
								Select Existing Organisation <span class="req_label">*</span><br />

							</label>
						</div>
						<div class="col-md-6">
							<label>
								<input type="radio" name="organisation_choice" value="new"<?=$organisation_choice=='new' ? ' checked' : ''?>  />
								Create a new one <span class="req_label">*</span>
							</label>
						</div>
					</div>
					<div class="row" id="search_existing_organisations_wrapper"<?=$organisation_choice!='existing' ? ' style="display:none;"' : ''?>>
						<div class="col-md-12"><input type="hidden" name="OOMI_Contact_MainAccount_RecordId" id="OOMI_Contact_MainAccount_RecordId" value="<?=esc_attr($OOMI_Contact_MainAccount_RecordId)?>" /><input id="search_existing_organisations" autocomplete="off" placeholder="Start typing company name or postcode to search existing organisations (3 or more chrs)" type="text" /><div id="search_existing_organisations_result" style="position: absolute;min-width:200px;max-height:200px;background-color:#FFF;overflow: auto;z-index: 1000;"></div><div id="search_existing_organisations_result_selected" style="overflow: auto;z-index:600;"></div></div>
					</div>
					<div class="row" id="new_organisation_wrapper"<?=$organisation_choice!='new' ? ' style="display:none;"' : ''?>>
						<div class="col-md-12"><label for="organisation_name">Organisation Name</label> <span class="req_label">*</span><br><input type="text" name="organisation_name" id="organisation_name" value="<?=esc_attr($organisation_name)?>" placeholder="Organisation Name" /></div>
					</div>
					<div class="row new-row">
						<div class="col-md-12"><input id="autocomplete" placeholder="Start typing to find your address" onFocus="geolocate()" type="text" /></div>
					</div>
					<div class="row">
						<div class="col-md-6"><label for="address_line_1">Address Line 1</label> <span class="req_label">*</span><br><input type="text" name="address_line_1" id="address_line_1" value="<?=esc_attr($address_line_1)?>" placeholder="Address Line 1" /></div>
						<div class="col-md-6"><label for="address_line_2">Address Line 2</label><br><input type="text" name="address_line_2" id="address_line_2" value="<?=esc_attr($address_line_2)?>" placeholder="Address Line 2" /></div>
					</div>
					<div class="row">
						<div class="col-md-6"><label for="address_line_3">Address Line 3</label><br><input type="text" name="address_line_3" id="address_line_3" value="<?=esc_attr($address_line_3)?>" placeholder="Address Line 3" /></div>
						<div class="col-md-6"><label for="town">Town</label> <span class="req_label">*</span><br><input type="text" name="town" id="town" value="<?=esc_attr($town)?>" placeholder="Town" /></div>
					</div>
					<div class="row">
						<div class="col-md-6"><label for="county">County</label><br><input type="text" name="county" id="county" value="<?=esc_attr($county)?>" placeholder="County" /></div>
						<div class="col-md-6"><label for="country">Country</label> <span class="req_label">*</span><br><select  name="country" id="country">
									<option value="">Country</option>
									<option value="GB"<?=$country=='GB' ? ' selected' : ''?>>United Kingdom</option>
								<?php foreach ($all_countries as $key=>$val) : ?>
									<option value="<?=$key?>"<?=$country==$key ? ' selected' : ''?>><?=$val?></option>
								<?php endforeach; ?>
							</select></div>
					</div>
					<div class="row">
						<div class="col-md-6"><label for="postcode">Zip / Postcode</label> <span class="req_label">*</span><br><input type="text" name="postcode" id="postcode" value="<?=esc_attr($postcode)?>" placeholder="Postcode" /></div>
						<div class="col-md-6"></div>
					</div>
					<div class="row new-row">
						<div class="col-md-6"><input type="hidden" name="submit_3" value="1" /><input class="dd-button-blue" type="submit" name="submit_33" value="Next: Payment Details" /></div>
					</div>
				</div>
			</div>
			<div class="col-md-3">
				<div class="form-panel form-panel-progress">
					<h3>Progress</h3>
					<div class="row" style="margin-top:7px;">
						<div class="col-md-2"><img style="max-width: none;" src="/wp-content/uploads/custom_images/check.png" align="absmiddle" border="0" /></div>
						<div class="col-md-10" style="padding-left: 0px;">Account created</div>
					</div>
					<div class="row" style="margin-top:7px;">
						<div class="col-md-2"><img style="max-width: none;" src="/wp-content/uploads/custom_images/check.png" align="absmiddle" border="0" /></div>
						<div class="col-md-10" style="padding-left: 0px;">Personal details</div>
					</div>
					<div class="row" style="margin-top:7px;">
						<div class="col-md-2"><img style="max-width: none;" src="/wp-content/uploads/custom_images/grey-circle.png" align="absmiddle" border="0" /></div>
						<div class="col-md-10" style="padding-left: 0px;font-weight:bold;">Organisation details</div>
					</div>
					<div class="row" style="margin-top:7px;">
						<div class="col-md-2"><img style="max-width: none;" src="/wp-content/uploads/custom_images/grey-circle.png" align="absmiddle" border="0" /></div>
						<div class="col-md-10" style="padding-left: 0px;">Complete Payment</div>
					</div>
				</div><br>
				<div class="form-panel">
					<h3>Are you a student?</h3>
					<div class="row" style="margin-top:7px;">
						<div class="col-md-12">You may be eligible for complimentary membership for the term of your education. Please contact your college/institution for more information. <a href="/membership/who-are-you/student/" target="_blank">Find out more</a></div>
					</div>
				</div><br>
				<div class="form-panel">
					<h3>Stuck? Need help?</h3>
					<div class="row" style="margin-top:7px;">
						<div class="col-md-12">If you need help or find something wrong with this form, please <a href="mailto:membership@instituteofhospitality.org" target="_blank">let us know</a>.</div>
					</div>
				</div>
			</div>
		</div>
		<?php
		}
		if ($step==4) {
			$payment_complete = (bool) get_user_meta($_GET['wp_user_id'], 'OOMI_Member_RecordId', true); ?>
		<input type="hidden" name="hash" value="<?=esc_attr($_GET['hash']);?>" />
		<input type="hidden" name="wp_user_id" value="<?=esc_attr($_GET['wp_user_id']);?>" />
		<div class="row">
			<div class="col-md-9">
				<div class="form-panel" style="<?php if (!$payment_complete) { ?><?php } ?>">
					<?php if ($payment_complete) { ?>
						Thank you for joining the <?=get_option('blogname');?>. Your payment was successful and you will be receiving a welcome email shortly.
					<?php } else { ?>
					<a href="<?=strtok($_SERVER['REQUEST_URI'], '?').'?step=3&wp_user_id='.$_GET['wp_user_id'].'&hash='.CommonFunctions_IOH::createExpirableHash($_GET['wp_user_id'], self::$reg_salt.'stp3', get_user_meta($_GET['wp_user_id'], 'temp_reg_started_at_stamp', true));?>" class="form-back">← Back to Organisation Details</a>
					<h2 style="margin-top:3px;">Payment</h2>
					<div class="row new-row">
						<div class="col-md-12">
							<h3 style="cursor: auto;">Cost of membership for <?=date('Y');?> is &pound;<?=$membership_price.($discount_code_for_membership_applied ? ' <span style="color:green;">(Discount Code "'.$discount_code_for_membership_applied.'" applied)</span>': '');?></h3>
						</div>
					</div>
					<div class="row new-row">
						<div class="col-md-12">
							<label for="discount_code">Discount Code</label>
							<!-- <i class="input-info">Please carefully enter it. After each failed attempt you'll have to wait before you can do the next one.</i> -->
							<input type="text" name="discount_code" id="discount_code" value="<?=$discount_code_for_membership_applied ? esc_attr($discount_code_for_membership_applied) : '';?>" />
							<input id="discount_code_verify" name="discount_code_verify_submit" onClick="document.getElementById('discount_code_verify_clicked').value=1;" value="Apply" type="submit" style="max-width:120px;" /><input type="hidden" name="discount_code_verify_clicked" id="discount_code_verify_clicked" value="0" />
						</div>
					</div>
					<div class="row new-row ioh-payment-method">
						<div class="col-md-12" style="margin-top:15px;"><label style="cursor: auto;">Payment method</label> <span class="req_label">*</span></div>
					</div>
					<div class="row ioh-payment-method">
						<div class="row">
							<div class="col-sm-3"><input id="gocardless-monthly" type="radio" name="gateway" value="gocardless-monthly" /> <label for="gocardless-monthly" style="font-weight: normal;">Direct Debit - Monthly</label></div>
							<div class="col-sm-9"><img class="payment-img" src="/wp-content/uploads/custom_images/directdebit.png" align="absmiddle" border="0" /></div>
						</div>
						<div class="row">
							<div class="col-sm-3"><input id="gocardless-quarterly" type="radio" name="gateway" value="gocardless-quarterly" /> <label for="gocardless-quarterly" style="font-weight: normal;">Direct Debit - Quarterly</label></div>
							<div class="col-sm-9"><img class="payment-img" src="/wp-content/uploads/custom_images/directdebit.png" align="absmiddle" border="0" /></div>
						</div>
						<div class="row">
							<div class="col-sm-3"><input id="gocardless-annually" type="radio" name="gateway" value="gocardless-annually" /> <label for="gocardless-annually" style="font-weight: normal;">Direct Debit - Annually</label></div>
							<div class="col-sm-9"><img class="payment-img" src="/wp-content/uploads/custom_images/directdebit.png" align="absmiddle" border="0" /></div>
						</div>
						<div class="row">
							<div class="col-sm-3"><input id="paypal" type="radio" name="gateway" value="paypal" /> <label for="paypal" style="font-weight: normal;">Credit or Debit Card</label></div>
							<div class="col-sm-9"><img class="payment-img" src="/wp-content/uploads/custom_images/paypal-logo.png" align="absmiddle" border="0" /></div>
						</div>
					</div>
					<div class="row new-row">
						<div class="col-md-12"><input type="hidden" name="submit_4" value="1" /><input class="dd-button-blue" type="submit" name="submit_44" id="submit_44" value="Complete Payment" onClick="document.getElementById('discount_code_verify_clicked').value=0;" style="max-width:220px;margin-bottom:13px;" /><div id="paypal-button-container"></div></div>
					</div>
					<?php } ?>
				</div>
			</div>
			<div class="col-md-3">
				<div class="form-panel form-panel-progress">
					<h3>Progress</h3>
					<div class="row" style="margin-top:7px;">
						<div class="col-md-2"><img style="max-width: none;" src="/wp-content/uploads/custom_images/check.png" align="absmiddle" border="0" /></div>
						<div class="col-md-10" style="padding-left: 0px;">Account created</div>
					</div>
					<div class="row" style="margin-top:7px;">
						<div class="col-md-2"><img style="max-width: none;" src="/wp-content/uploads/custom_images/check.png" align="absmiddle" border="0" /></div>
						<div class="col-md-10" style="padding-left: 0px;">Personal details</div>
					</div>
					<div class="row" style="margin-top:7px;">
						<div class="col-md-2"><img style="max-width: none;" src="/wp-content/uploads/custom_images/check.png" align="absmiddle" border="0" /></div>
						<div class="col-md-10" style="padding-left: 0px;">Organisation details</div>
					</div>
					<div class="row" style="margin-top:7px;">
						<div class="col-md-2"><img style="max-width: none;" src="/wp-content/uploads/custom_images/<?php if ($payment_complete) { ?>check.png<?php } else { ?>grey-circle.png<?php } ?>" align="absmiddle" border="0" /></div>
						<div class="col-md-10" style="padding-left: 0px;<?php if ($payment_complete) { ?>text-decoration:line-through;<?php } ?>">Complete Payment</div>
					</div>
				</div><br>
				<div class="form-panel">
					<h3>Stuck? Need help?</h3>
					<div class="row" style="margin-top:7px;">
						<div class="col-md-12">If you need help or find something wrong with this form, please <a href="mailto:membership@instituteofhospitality.org" target="_blank">let us know</a>.</div>
					</div>
				</div>
			</div>
		</div>
		<?php
		} ?>
	</div>
	</form>
<?php
	}

	public static function getMembershipTypeFullPrice($MembershipTypeName, $isVatChargeable=true) {
		if (!($thepost=get_page_by_title($MembershipTypeName, OBJECT, 'memberpressproduct'))) {
			wp_die($MembershipTypeName.' membership not found');
		}
		/*if ($_SERVER['REMOTE_ADDR'] == '81.159.6.9' || $_SERVER['REMOTE_ADDR'] == '46.17.167.25' || $_SERVER['REMOTE_ADDR'] == '46.17.167.26') {
			return 0.01;
		}*/
		if (!($membership_price = get_post_meta($thepost->ID, $isVatChargeable ? '_mepr_product_price' : 'IOH_international_mepr_product_price', true))) $membership_price = 0.00;
		$membership_price += MeprUtils::format_float((float)get_post_meta($thepost->ID, 'IOH_mepr_product_admin_fee', true));
		return number_format($membership_price, 2, '.', '');
		
		//for now do not get the membership price from oomi
		/*
		if ($isVatChargeable) {
			//we save the vat price by default
			if (!($membership_price = get_post_meta($thepost->ID, '_mepr_product_price', true))) $membership_price = 0.00;
			return number_format($membership_price, 2, '.', '');
		}
		global $wpdb;
		$membership_price = 0.00;
		if (!($ALLprices = get_post_meta($thepost->ID, '_mepr_product_ALLprices', true))) $ALLprices = array();
		foreach ($ALLprices as $pr) {
			list($RateAmount, $AdminFee, $VatApplicable, $VatInclusive, $VatRate, $VatRateName) = $pr;
			//we want the non vat amount i.e. outside EU
			if ($VatApplicable != 'Y') {
				$membership_price = $RateAmount;
				if ($AdminFee) $membership_price += $AdminFee;
			}
		}
		return number_format($membership_price, 2, '.', '');*/
	}
	private static function DDisStrongPassword($password, $return_number_of_passes=false) {
		//The Password must be at least 8 characters, it must contain at least 1 from at least 3 of these - lower case, upper case, digit, special character (i.e. ?!$@*)
		if (strlen($password) >= 8) {
			$passes=0;
			if (preg_match("#[a-z]+#", $password)) {
				$passes++;
			}
			if (preg_match("#[A-Z]+#", $password)) {
				$passes++;
			}
			if (preg_match("#[0-9]+#", $password)) {
				$passes++;
			}
			if (preg_match("#\W+#", $password)) {
				$passes++;
			}
			return $return_number_of_passes ? $passes : $passes>=3;
		}
		return false;
	}

	/** Singleton instance */
	public static function get_instance() {
		if ( ! isset( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}
}
