<?php
defined('ABSPATH') || die('do not access this file directly');

class ioh_woocommerce {
	// class instance
	private static $instance;

	public function __construct() {
		
		add_action('woocommerce_thankyou', array($this,'woocommerce_thankyou'));
		add_filter('woocommerce_payment_successful_result', array( $this, 'woocommerce_payment_successful_result'), 10, 2);
		add_action('woocommerce_order_status_changed', array($this,'woocommerce_order_status_changed'),10,4);
		add_action('woocommerce_review_order_before_submit', array($this,'woocommerce_review_order_before_submit'));
		add_action('woocommerce_checkout_order_processed', array($this,'woocommerce_checkout_order_processed'),10,3);
		add_filter('woocommerce_product_get_price', array($this,'woocommerce_get_price'),10,2);
		add_filter('woocommerce_email_subject_new_order', array($this,'woocommerce_email_subject_new_order'),10,2);
//		add_filter('woocommerce_paypal_args', array($this,'woocommerce_paypal_args'),10,2);
		
//		add_filter('woocommerce_persistent_cart_enabled', '__return_false');
		add_action('wp_login', array($this,'woocom_remove_cart'));
		add_action('wp_logout', array($this,'woocom_remove_cart'));
		
		add_action('woocommerce_email_customer_details', array($this,'woocommerce_email_customer_details'),10,4);
		
		//disable some order emails
		add_filter('shopptickets_ticket_email_recipient', function ($to) {$to=[];return $to;});
		add_filter('edd_email_ticket_receipt', function ($send_it) {$send_it=false;return $send_it;});
		add_filter('tribe_tickets_rsvp_tickets_to_send', function ($to_send, $all_attendees, $order_id) {$to_send=false;return $to_send;},10,3);
		add_filter('wootickets-tickets-email-enabled', function ($enabled) {$enabled=false;return $enabled;});
		add_filter('woocommerce_email_enabled_wootickets', function ($enabled, $object) {$enabled=false;return $enabled;},10,2);
	}
	
	public function woocommerce_email_customer_details($order, $sent_to_admin, $plain_text, $email) {
		if ($sent_to_admin) {
			$order_id=$order->get_id();
			if ($tribe_tickets_meta = get_post_meta($order_id, '_tribe_tickets_meta', true)) {
				echo '<br><b>Event delegates</b>:<ul>';
				foreach ($tribe_tickets_meta as $tribe_tickets_meta_product_id => $delegate_details) {
					foreach ($delegate_details as $details) {
						foreach($details as $key=>$val) {
							echo '<li>'.ucfirst(str_replace('-', ' ', $key)).': '.$val.'</li>';
						}
					}
				}
				echo '</ul>';
			}
		}
		
	}
	public function woocom_remove_cart() {
		//clear the woocommerce cookies cart on user login/logout
		if (!($wc=WC()) || !$wc->session) return;
		$wc->session->set('cart', array());
	}
	public function woocommerce_email_subject_new_order($subject, $order) {
		$order_items = $order->get_items();
		foreach ($order_items as $order_item_id => $order_item_obj) {
			$product_id = $order_item_obj->get_product_id();
			if ($product_id && ($event_post_id=get_post_meta($product_id, '_tribe_wooticket_for_event', true))) {
				$event_post = get_post($event_post_id);
				$subject .=' (for Event: "'.$event_post->post_title.'")';
			}
		}
		return $subject;
	}
	/*
	public function woocommerce_paypal_args($args, $order) {
		return $args;
	}*/
	public function woocommerce_get_price($price, $product) {
	/*	if ($_SERVER['REMOTE_ADDR'] == '51.52.247.54' || $_SERVER['REMOTE_ADDR'] == '109.249.181.4' || $_SERVER['REMOTE_ADDR'] == '81.159.6.9' || $_SERVER['REMOTE_ADDR'] == '46.17.167.25' || $_SERVER['REMOTE_ADDR'] == '46.17.167.26') {
			return 0.01;
		}*/
		if (isset($product->id) && property_exists($product, 'post_type') && $product->post_type=='product' && ($product_pricing = get_post_meta($product->id, 'OOMI_PRODUCT_PRICING', true))) {
			if ($details = ioh_woocommerce::get_product_price_from_OOMI_PRODUCT_PRICING($product_pricing)) {
				list($Price,$VatAmount,$ShortDescription,$PriceTypeName,$VatRateName,$PriceType,$VatRate,$VatPercentage) = $details;
				$price = $Price;
			}
		}
		return $price;
	}
	public static function get_product_price_from_OOMI_PRODUCT_PRICING($product_pricing) {
		$return = null;
		if (is_user_logged_in() && ($wp_user_id = get_current_user_id()) && ($user_active_membership_type_titles = DD_memberpress_extension::dd_mepr_get_user_membership_types($wp_user_id, array('p.post_title')))) {
//			$registering_as_international = (bool)get_user_meta($wp_user_id, 'registering_as_international', true);
			foreach ($product_pricing as $details) {
				list($Price,$VatAmount,$ShortDescription,$PriceTypeName,$VatRateName,$PriceType,$VatRate,$VatPercentage) = $details;
				if (in_array($PriceTypeName, $user_active_membership_type_titles)) {
					$return = $details;
					break 1;
				}
			}
		}
		return $return;
	}
	public static function guid() {
		return sprintf('%04X%04X-%04X-%04X-%04X-%04X%04X%04X', mt_rand(0, 65535), mt_rand(0, 65535), mt_rand(0, 65535), mt_rand(16384, 20479), mt_rand(32768, 49151), mt_rand(0, 65535), mt_rand(0, 65535), mt_rand(0, 65535));
	}
	
	public function woocommerce_thankyou($order_id) {
		if (!$order_id) return;
		$order = wc_get_order($order_id);
		if ($order->get_total()=='0.00') $order->update_status('completed');
	}
	public function woocommerce_checkout_order_processed($order_id, $posted_data, $order) {
		/*if (isset($_POST['request_an_invoice']) && $_POST['request_an_invoice']==1) {
			$order->add_order_note('An Invoice has been requested for this order');
			update_post_meta($order_id, 'request_an_invoice', 1);
		}*/
		if (($wc=WC()) && $wc->session) {
			update_post_meta($order_id, 'i_will_attend_this_event_personally', $wc->session->get('i_will_attend_this_event_personally'));
			update_post_meta($order_id, 'where_did_you_hear_about_this_event', $wc->session->get('where_did_you_hear_about_this_event'));
		}
	}
	public function woocommerce_review_order_before_submit() { ?>
<style>
	div#payment label, div#payment input[type="radio"], div#payment input[type="checkbox"] {
		cursor: pointer;
	}
</style>
<!--	<label for="request_an_invoice"> <input id="request_an_invoice" class="input-checkbox" name="request_an_invoice" value="1" data-order_button_text="" type="checkbox"> Request an invoice to be sent to you</label>-->
	<?php
	}
	public function woocommerce_payment_successful_result( array $result, $order_id ) {
		$order = wc_get_order( $order_id );
		if ($order->get_total()=='0.00') $order->update_status('completed');
		return $result;
	}
	public function woocommerce_order_status_changed($order_id, $from_status, $to_status, $order) {
		$payment_method = $order->get_payment_method();
		if ($order->get_total()=='0.00' || ($payment_method == 'cod' && $to_status=='completed') || (($payment_method == 'paypal' || $payment_method == 'ppec_paypal') && ($to_status=='completed' || $to_status=='processing'))) {
			if (($payment_method == 'paypal' || $payment_method == 'ppec_paypal') && $to_status=='processing') {
				$order->update_status('completed');
			}
			$this->sync_woocommerce_order_oomi($order);
		}
	}
	private function sync_woocommerce_order_oomi($order) {
		$order_id=$order->get_id();
		if (get_post_meta($order_id, 'OOMI_order_successfuly_synced', true)) {
			return;
		}
		global $wpdb;
		$discount_code = '';
		if (($discount_codes = $order->get_used_coupons())) {
			$discount_codes[0] = strtolower($discount_codes[0]);
			$discount_code = (string)$wpdb->get_var('SELECT post_title FROM wp_posts WHERE (LOWER(post_title)=\''.esc_sql($discount_codes[0]).'\' OR LOWER(post_title)=\''.esc_sql(str_replace('&', '&amp;', $discount_codes[0])).'\') AND post_type=\'shop_coupon\' AND post_status=\'publish\'');
			$discount_code = str_replace('&amp;', '&', $discount_code);
		}
		$OOMI_order_not_successfuly_synced_reasons = array();
		$order_items = $order->get_items();
		$billing_first_name = $order->get_billing_first_name();
		$billing_last_name = $order->get_billing_last_name();
		$billing_address_1 = $order->get_billing_address_1();
		$billing_address_2 = $order->get_billing_address_2();
		$billing_city = $order->get_billing_city();
		$billing_postcode = $order->get_billing_postcode();
		$billing_email = $order->get_billing_email();
		$billing_phone = $order->get_billing_phone();
		$billing_company = $order->get_billing_company();
//		$order_total = $order->get_total();
		$billing_state = $order->get_billing_state();
		$billing_county_record_id = OOMI::GetOOMIEntityRecordId('COUNTY', $billing_state, 'Description');
		$billing_country = $order->get_billing_country();
		$billing_country_record_id = OOMI::GetOOMIEntityRecordId('COUNTRY', $billing_country);
		
		$shipping_address_1 = $order->get_shipping_address_1();
		$shipping_address_2 = $order->get_shipping_address_2();
		$shipping_city = $order->get_shipping_city();
		$shipping_postcode = $order->get_shipping_postcode();
		$shipping_state = $order->get_shipping_state();
		$shipping_county_record_id = OOMI::GetOOMIEntityRecordId('COUNTY', $shipping_state, 'Description');
		$shipping_country = $order->get_shipping_country();
		$shipping_country_record_id = OOMI::GetOOMIEntityRecordId('COUNTRY', $shipping_country);
		/*
		echo '<pre>';
		var_dump($order->get_billing_company());
		echo '<pre>';
		var_dump($order_items[11]->get_quantity());
		echo '<pre>';
		var_dump($order_items[11]->get_total());
		echo '<pre>';
		var_dump($order_items[11]->get_product_id());
		echo '<pre>';
		print_r(get_class_methods(get_Class($order_items[11])));
		echo '<pre>';
		var_dump($order->get_total());
		echo '<pre>';
		var_dump($order->get_customer_note());
//		echo '<pre>';
//		var_dump($order->get_formatted_order_total());
		echo '<pre>';
		var_dump($order->get_user_id());
		echo '<pre>';
		print_r(get_class_methods(get_Class($order)));
		echo '</pre>';
		exit;*/
		$OOMI_Contact_RecordId = 0;
		if (($wp_user_id = $order->get_user_id())) {
			if (!($OOMI_Contact_RecordId = get_user_meta($wp_user_id, 'OOMI_Contact_RecordId', true))) $OOMI_Contact_RecordId = 0;
		}
		$OOMI_event_delegate_RecordIds = $OOMI_Product_Sale_RecordIds = array();
		$events_in_order = $events_in_order_total = array();
		$is_user_logged_in = is_user_logged_in();
		foreach ($order_items as $order_item_id => $order_item_obj) {
			$product_id = $order_item_obj->get_product_id();
			if ($product_id && ($product_pricing = get_post_meta($product_id, 'OOMI_PRODUCT_PRICING', true)) && ($OOMI_PRODUCT_RecordId = get_post_meta($product_id, 'OOMI_PRODUCT_RecordId', true))) {
				$product_post = get_post($product_id);
				list($Price,$VatAmount,$ShortDescription,$PriceTypeName,$VatRateName,$PriceType,$VatRate,$VatPercentage) = array(null,null,null,null,null,null,null,null);
				if ($details = ioh_woocommerce::get_product_price_from_OOMI_PRODUCT_PRICING($product_pricing)) {
					list($Price,$VatAmount,$ShortDescription,$PriceTypeName,$VatRateName,$PriceType,$VatRate,$VatPercentage) = $details;
				}
				if (!$Price) $Price = get_post_meta($product_id, '_price', true);
				$guid = self::guid();
				$fields = array(
					'EntityName'=>'API_PRODUCT_SALE_DETAILS',
					'ShortDescription'=>$product_post->post_content,
					'Product'=>$OOMI_PRODUCT_RecordId,
					'PriceType'=>$PriceType,
					'NetAmount'=>$Price,
					'VatAmount'=>$VatAmount,
					'Quantity'=>$order_item_obj->get_quantity(),
					'DiscountAmount'=>0,
					'VatRate'=>$VatRate,
					'SaleId'=>$guid,
					'UnitPrice'=>$order_item_obj->get_total(),
					'GrossAmount'=>'',
					'VatPercentage'=>$VatPercentage,
				);
				$resp=OOMI::OomiRunAPI('InsertAPI', $fields);
				if (!$resp || $resp->Error->ErrorCode != 200) {
					$OOMI_order_not_successfuly_synced_reasons[]='API_PRODUCT_SALE_DETAILS failed';
				}
				$fields = array(
					'EntityName'=>'API_PRODUCT_SALE',
					'PromotionCode'=>$discount_code,
					'Contact'=>$OOMI_Contact_RecordId,
					'Product'=>$OOMI_PRODUCT_RecordId,
					'ShortDescription'=>$order_item_obj->get_name(),
					'AddressLine1'=>$billing_address_1,
					'AddressLine2'=>$billing_address_2,
					'AddressLine3'=>'',
					'BiilingAccountName'=>'',
					'BillingAddressLine1'=>$billing_address_1,
					'BillingAddressLine2'=>$billing_address_2,
					'BillingAddressLine3'=>'',
					'BillingCountry'=>$billing_country_record_id,
					'BillingCounty'=>$billing_county_record_id,
					'BillingJobTitle'=>'',
					'BillingName'=>'',
					'BillingPostcode'=>$billing_postcode,
					'BillingTown'=>$billing_city,
					'Country'=>$billing_country_record_id,
					'County'=>$billing_county_record_id,
					'DateOfBirth'=>'',
					'DeliveryAccountName'=>'',
					'DeliveryAdress1'=>$shipping_address_1,
					'DeliveryAdress2'=>$shipping_address_2,
					'DeliveryAdress3'=>'',
					'DeliveryCountry'=>$shipping_country_record_id,
					'DeliveryCounty'=>$shipping_county_record_id,
					'DeliveryJobTitle'=>'',
					'DeliveryName'=>'',
					'DeliveryPostcode'=>$shipping_postcode,
					'DeliveryTown'=>$shipping_city,
					'Email'=>$billing_email,
					'FirstName'=>$billing_first_name,
					'Initials'=>'',
					'LabelName'=>'',
					'LastName'=>$billing_last_name,
					'MemberCategory'=>'',
					'MemberModule'=>'',
					'MemberPayment'=>'',
					'MemberRate'=>'',
					'MemberReceivedAmount'=>'',
					'MemberSubscriptionBand'=>'',
					'Mobile'=>'',
					'NetAmount'=>$order_item_obj->get_total(),
					'PaymentFrequency'=>'',
					'Postcode'=>$billing_postcode,
					'Quantity'=>$order_item_obj->get_quantity(),
					'SaleId'=>$guid,
					'Telephone'=>$billing_phone,
					'Title'=>'',
					'TotalAmount'=>$order_item_obj->get_total(),
					'Town'=>$billing_city,
					'VatAmount'=>$VatAmount
				);
				$resp=OOMI::OomiRunAPI('InsertAPI', $fields);
				if (!$resp || $resp->Error->ErrorCode != 200) {
					$OOMI_order_not_successfuly_synced_reasons[]='API_PRODUCT_SALE failed';
				} else {
					$RecordId = json_decode($resp->Records);
					if (is_object($RecordId)) {
						$RecordId = $RecordId->RecordId;
					}
					$OOMI_Product_Sale_RecordIds[] = $RecordId;
				}
			}
			if ($product_id && ($event_post_id=get_post_meta($product_id, '_tribe_wooticket_for_event', true)) && ($OOMI_EVENT_RecordId=get_post_meta($event_post_id, 'OOMI_EVENT_RecordId', true))) {
				if (!array_key_exists($event_post_id, $events_in_order)) {
					$guid = self::guid();
					$events_in_order[$event_post_id] = $guid;
				}
				if (!array_key_exists($event_post_id, $events_in_order_total)) {
					$events_in_order_total[$event_post_id] = 0;
				}
				$events_in_order_total[$event_post_id] += $order_item_obj->get_total();
				$product_post = get_post($product_id);
				$event_post = get_post($event_post_id);
				$ShortDescription = '"'.$event_post->post_title.'", Ticket: "'.$product_post->post_title.'"';
				$tribe_tickets_meta = get_post_meta($order_id, '_tribe_tickets_meta', true);
				//if there is "Table of *number*" in the event ticket name - the *number* would be the new quantity
				if (($pos = stripos($product_post->post_title, 'Table of ')) !== false) {
					$current_number = $count = 0;$thenumber = '';
					while (is_numeric($current_number)) {
						$current_number = substr($product_post->post_title, $pos+strlen('Table of ')+$count, 1);
						if (is_numeric($current_number)) {
							$thenumber .= $current_number;
							$count++;
						}
					}
					if (is_numeric($thenumber)) {
						if (isset($tribe_tickets_meta[$product_id]) && count($tribe_tickets_meta[$product_id]) < $thenumber) {
							$tribe_tickets_meta[$product_id] = array_values($tribe_tickets_meta[$product_id]);
							for ($i=count($tribe_tickets_meta[$product_id]);$i<$thenumber;$i++) {
								$tribe_tickets_meta[$product_id][$i] = $tribe_tickets_meta[$product_id][0];
							}
						}
					}
				}
				foreach ($tribe_tickets_meta as $tribe_tickets_meta_product_id => $delegate_details) {
					if ($tribe_tickets_meta_product_id == $product_id) {
						$OOMI_EVENT_Rate_RateTypeName = get_post_meta($product_id, 'OOMI_EVENT_Rate_RateTypeName', true);
						$i=0;
						foreach ($delegate_details as $details) {
							$add_him = false;
							$Title = $TitleName = $first_name = $last_name = $job_title = $company_name = $main_address = $deleg_address = $deleg_email = $deleg_phone = $deleg_county_record_id = $deleg_county_name = $deleg_country_record_id = $deleg_country_name = $MembershipNumber = $dietary_requirements = $who_would_you_like_to_sit_with = '';
							if (in_array($OOMI_EVENT_Rate_RateTypeName, array('Webinar Non-Member','Seated Dining Event Non-Member','Non-Seated Dining Event Non-Member'))) {
								$add_him = true;
								$TitleName = $details['title'];
								$first_name = $details['first-name'];
								$last_name = $details['last-name'];
								if (strtolower($first_name) == strtolower($billing_first_name) && strtolower($last_name) == strtolower($billing_last_name)) {
									$deleg_email = $billing_email;
								} else if (($details['email'] ?? '') != '') {
									$deleg_email = $details['email'];
								} else if (($details['deleg-email'] ?? '') != '') {
									$deleg_email = $details['deleg-email'];
								}
								$job_title = $details['job-title'];
								$company_name= $details['company-name'];
								$dietary_requirements = isset($details['dietary-requirements']) ? $details['dietary-requirements'] : '';
								$who_would_you_like_to_sit_with = isset($details['who-would-you-like-to-sit-with']) ? $details['who-would-you-like-to-sit-with'] : '';
								if ($i==0) {
									$main_address = $deleg_address = $details['if-not-the-same-specify-address'];
								} else {
									if (isset($details['is-address-not-the-same-as-booker']) && $details['is-address-not-the-same-as-booker']=='Yes') {
										$deleg_address = $details['if-not-the-same-specify-address'];
									} else $deleg_address = $main_address;
								}
								if ($deleg_address) {
									$deleg_address = explode(' ', $deleg_address);
								}
								if ($TitleName) {
									$resp=OOMI::OomiRunAPI('GetEntity', array(
										'EntityName'=>'TITLE',
										'Fields'=>'RecordId,Deleted',
										'Criterias'=>[(object)["Field"=>"Active","Operator"=>"3","Rank"=>'1',"Value"=>'Y'], (object)["Field"=>"Description","Operator"=>"3","Rank"=>'2',"Value"=>$TitleName]],
										'Logic'=>'1 AND 2',
										'PageNo'=>1,
										'PageSize'=>'20'
									));
									if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 700)) {
										die('Oomi is down');
									}
									if ($resp->Records && $resp->Records[0]->Deleted!='Y') {
										$Title = $resp->Records[0]->RecordId;
									}
								}
							} else if (in_array($OOMI_EVENT_Rate_RateTypeName, array('Webinar Member','Seated Dining Event Member','Non-Seated Dining Event Member')) && isset($details['membership-number']) && isset($details['last-name'])) {
								$dietary_requirements = isset($details['dietary-requirements']) ? $details['dietary-requirements'] : '';
								$who_would_you_like_to_sit_with = isset($details['who-would-you-like-to-sit-with']) ? $details['who-would-you-like-to-sit-with'] : '';
								$add_him = false;
								$resp=OOMI::OomiRunAPI('GetEntity', array(
									'EntityName'=>'MEMBER',
									'Fields'=>'*',
									'Criterias'=>[(object)["Field"=>"MemberId","Operator"=>"3","Rank"=>"1","Value"=>$details['membership-number']], (object)["Field"=>"Archive","Operator"=>"4","Rank"=>"2","Value"=>'Y']],
									'Logic'=>'1 AND 2',
									'PageNo'=>1,
									'PageSize'=>'20'
								));
								if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 700)) {
									die('Oomi is down');
								}
								if ($resp->Records && $resp->Records[0]->Deleted!='Y') {
									$resp2=OOMI::OomiRunAPI('GetEntity', array(
										'EntityName'=>'CONTACT',
										'Fields'=>'*',
										'Criterias'=>[(object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$resp->Records[0]->Contact], (object)["Field"=>"LastName","Operator"=>"3","Rank"=>"2","Value"=>$details['last-name']]],
										'Logic'=>'1 AND 2',
										'PageNo'=>1,
										'PageSize'=>'20'
									));
									if (!$resp2 || ($resp2->Error->ErrorCode != 200 && $resp2->Error->ErrorCode != 700)) {
										die('Oomi is down');
									}
									if ($resp2->Records && $resp2->Records[0]->ContactStatusName=='Active' && $resp2->Records[0]->Deleted!='Y') {
										$add_him = true;
										$Title=$resp2->Records[0]->Title;
										$TitleName=$resp2->Records[0]->TitleName;
										$first_name=$details['first-name'] ? $details['first-name'] : $resp2->Records[0]->FirstName;
										$last_name=$details['last-name'];
										$job_title=$resp2->Records[0]->DirectoryJobTitle;
										$company_name=$resp2->Records[0]->CompanyName;
										$deleg_address=array($resp2->Records[0]->MailingAddressLine1, $resp2->Records[0]->MailingAddressLine2, $resp2->Records[0]->MailingAddressLine3, $resp2->Records[0]->MailingAddressTown, $resp2->Records[0]->MailingAddressPostcode);
										$deleg_email = $resp2->Records[0]->PrimaryEmail ? $resp2->Records[0]->PrimaryEmail : $resp2->Records[0]->SecondaryEmail;
										$deleg_phone = $resp2->Records[0]->PrimaryTelephone ? $resp2->Records[0]->PrimaryTelephone : $resp2->Records[0]->SecondaryTelephone;
										$deleg_county_record_id = $resp2->Records[0]->MailingAddressCounty;
										$deleg_county_name = $resp2->Records[0]->MailingAddressCountyName;
										$deleg_country_record_id = $resp2->Records[0]->MailingAddressCountry;
										$deleg_country_name = $resp2->Records[0]->MailingAddressCountryName;
										$MembershipNumber = $details['membership-number'];
									}
								}
							}
							if (!$add_him) continue;
							$fields = array(
								'EntityName'=>'API_EVENT_DELEGATE',
								'Title'=>$Title,
								'TitleName'=>$TitleName,
								'ShortDescription'=>$ShortDescription.($first_name || $last_name ? ', '.$first_name.' '.$last_name : ''),
								'Event'=>$OOMI_EVENT_RecordId,
								'Attended'=>'N',
								'Tba'=>'N',
								'FirstName'=>$first_name,
								'LastName'=>$last_name,
								'JobTitle'=>$job_title,
								'CompanyName'=>$company_name,
								'AddressLine1'=>$deleg_address && isset($deleg_address[0]) ? $deleg_address[0] : '',
								'AddressLine2'=>$deleg_address && isset($deleg_address[1]) ? $deleg_address[1] : '',
								'AddressLine3'=>$deleg_address && isset($deleg_address[2]) ? $deleg_address[2] : '',
								'Town'=>$deleg_address && isset($deleg_address[3]) ? $deleg_address[3] : '',
								'Postcode'=>$deleg_address && isset($deleg_address[4]) ? $deleg_address[4] : '',
								'Email'=>$deleg_email,
								'Telephone'=>$deleg_phone,
								'County'=>$deleg_county_record_id,
								'CountyName'=>$deleg_county_name,
								'Country'=>$deleg_country_record_id,
								'CountryName'=>$deleg_country_name,
								'MembershipNumber'=>$MembershipNumber,
								'SpecialDietaryRequirements'=>$dietary_requirements,
								'WhoWouldYouLikeToSitWith'=>$who_would_you_like_to_sit_with,
								'BookingId'=>$events_in_order[$event_post_id],
							);
							$resp=OOMI::OomiRunAPI('InsertAPI', $fields);
							if (!$resp || $resp->Error->ErrorCode != 200) {
								$OOMI_order_not_successfuly_synced_reasons[]='API_EVENT_DELEGATE failed';
							} else {
								$RecordId = json_decode($resp->Records);
								if (is_object($RecordId)) {
									$RecordId = $RecordId->RecordId;
								}
								$OOMI_event_delegate_RecordIds[] = $RecordId;
							}
							$i++;
						}
					}
				}
			}
		}
		if (!$events_in_order) {
			update_post_meta($order_id, 'OOMI_order_successfuly_synced', !$OOMI_order_not_successfuly_synced_reasons ? 1 : 0);
			if ($OOMI_order_not_successfuly_synced_reasons) update_post_meta($order_id, 'OOMI_order_not_successfuly_synced_reasons', $OOMI_order_not_successfuly_synced_reasons);
			if (!$OOMI_order_not_successfuly_synced_reasons) {
				update_post_meta($order_id, 'OOMI_Product_Sale_RecordIds', $OOMI_Product_Sale_RecordIds);
			}
		} else {
			$order_note = $order->get_customer_note();
			$now = date('Y-m-d');$OOMI_event_booking_RecordIds=array();
			$i_will_attend_this_event_personally = get_post_meta($order_id, 'i_will_attend_this_event_personally', true) ? 'Y' : 'N';
			$where_did_you_hear_about_this_event = get_post_meta($order_id, 'where_did_you_hear_about_this_event', true);
			$MarketingSourceName='';
			if ($where_did_you_hear_about_this_event && is_numeric($where_did_you_hear_about_this_event)) {
				$resp=OOMI::OomiRunAPI('GetEntity', array(
					'EntityName'=>'MARKETING_SOURCE',
					'Fields'=>'Description,Deleted',
					'Criterias'=>[(object)["Field"=>"Active","Operator"=>"3","Rank"=>'1',"Value"=>'Y'], (object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"2","Value"=>$where_did_you_hear_about_this_event]],
					'Logic'=>'1 AND 2',
					'PageNo'=>1,
					'PageSize'=>'20'
				));
				if (!$resp || $resp->Error->ErrorCode != 200) {
					$OOMI_order_not_successfuly_synced_reasons[]='MARKETING_SOURCE failed';
				}
				if ($resp && $resp->Records && $resp->Records[0]->Deleted!='Y') {
					$MarketingSourceName = $resp->Records[0]->Description;
				}
			}
			foreach ($events_in_order as $event_post_id => $guid) {
				if (!($OOMI_EVENT_RecordId=get_post_meta($event_post_id, 'OOMI_EVENT_RecordId', true))) continue;
				$event_post = get_post($event_post_id);
				$ShortDescription = '"'.$event_post->post_title.'" event booking';
				$ShortDescription .= $order_note ? ". ".$order_note : '';

				$fields = array(
					'EntityName'=>'API_EVENT_BOOKING',
					'PromotionCode'=>$discount_code,
					'Contact'=>$OOMI_Contact_RecordId,
					'ShortDescription'=>$ShortDescription,
					'AreYouAttendingThisEventInPerson'=>$i_will_attend_this_event_personally,
					'WhoWouldYouLikeToSitWith'=>'',
					'MarketingSource'=>$where_did_you_hear_about_this_event,
					'MarketingSourceName'=>$MarketingSourceName,
					'Event'=>$OOMI_EVENT_RecordId,
					'FirstName'=>$billing_first_name,
					'LastName'=>$billing_last_name,
					'AddressLine1'=>$billing_address_1,
					'AddressLine2'=>$billing_address_2,
					'Town'=>$billing_city,
					'Postcode'=>$billing_postcode,
					'Telephone'=>$billing_phone,
					'Country'=>$billing_country_record_id,
					'County'=>$billing_county_record_id,
					'Email'=>$billing_email,
					'BookingId'=>$guid,
					'BookingDate'=>$now,
					'CompanyName'=>$billing_company,
					'Payment'=>$events_in_order_total[$event_post_id],
					'AmountPaid'=>'Y',
				);
				$resp=OOMI::OomiRunAPI('InsertAPI', $fields);
				if (!$resp || $resp->Error->ErrorCode != 200) {
					$OOMI_order_not_successfuly_synced_reasons[]='API_EVENT_BOOKING failed - '.($resp ? print_r($resp->Error,true) : '');
				} else {
					$RecordId = json_decode($resp->Records);
					if (is_object($RecordId)) {
						$RecordId = $RecordId->RecordId;
					}
					$OOMI_event_booking_RecordIds[$event_post_id] = $RecordId;
				}
			}
			update_post_meta($order_id, 'OOMI_order_successfuly_synced', !$OOMI_order_not_successfuly_synced_reasons ? 1 : 0);
			if ($OOMI_order_not_successfuly_synced_reasons) update_post_meta($order_id, 'OOMI_order_not_successfuly_synced_reasons', $OOMI_order_not_successfuly_synced_reasons);
			if (!$OOMI_order_not_successfuly_synced_reasons) {
				update_post_meta($order_id, 'OOMI_event_delegate_RecordIds', $OOMI_event_delegate_RecordIds);
				update_post_meta($order_id, 'OOMI_Product_Sale_RecordIds', $OOMI_Product_Sale_RecordIds);
				update_post_meta($order_id, 'OOMI_event_booking_RecordIds', $OOMI_event_booking_RecordIds);
				if (($wc=WC()) && $wc->session) {
					$wc->session->set('i_will_attend_this_event_personally',0);
					$wc->session->set('where_did_you_hear_about_this_event','');
				}
			} else {
				$subj = 'Order #'.$order_id.' was not successfully synced with oomi';
				wp_mail(get_option('admin_email'), $subj, "Dear Admin,\n$subj.<ul><li>".implode('</li><li>',$OOMI_order_not_successfuly_synced_reasons)."</li></ul>\n\nBW,\n".get_option('blogname'));
			}
		}
		//check if there is Request an invoice
		/*if ($OOMI_order_successfuly_synced && get_post_meta($order_id, 'request_an_invoice', true)) {
			$site_name = get_option('blogname');
			$site_url = get_site_url();
			$message = 'Dear Admin,'."\n";
			$message .= 'for the following order #'.$order_id.' '.$site_url.'/wp-admin/post.php?post='.$order_id.'&action=edit there was a request for an invoice.';
			$message .= "\n\n".'BW,'."\n".$site_name;
			wp_mail(get_option('admin_email'), 'Request for an Invoice', $message);
		}*/
	}
	
	/** Singleton instance */
	public static function get_instance() {
		if ( ! isset( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}
}