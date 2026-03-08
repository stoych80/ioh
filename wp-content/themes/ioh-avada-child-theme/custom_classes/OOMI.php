<?php
defined('ABSPATH') || die('do not access this file directly');
require_once 'GoCardlessFunctions.php';
class OOMI {
	// class instance
	private static $instance;
	const MAX_OOMI_PAGES_TO_RUN = 1; //to avoid script timeout
	private static $event_reg_additional_attendee_fields = array(
		//Member event rate types
		'Webinar Member'=>array(
			array('type'=>'text', 'required'=>'on', 'label'=>'First Name', 'slug'=>'first-name', 'extra'=>array()),
			array('type'=>'text', 'required'=>'on', 'label'=>'Last Name', 'slug'=>'last-name', 'extra'=>array()),
			array('type'=>'text', 'required'=>'on', 'label'=>'Membership Number', 'slug'=>'membership-number', 'extra'=>array())
		),
		'Seated Dining Event Member'=>array(
			array('type'=>'text', 'required'=>'on', 'label'=>'First Name', 'slug'=>'first-name', 'extra'=>array()),
			array('type'=>'text', 'required'=>'on', 'label'=>'Last Name', 'slug'=>'last-name', 'extra'=>array()),
			array('type'=>'text', 'required'=>'on', 'label'=>'Membership Number', 'slug'=>'membership-number', 'extra'=>array()),
			array('type'=>'text', 'required'=>'on', 'label'=>'Dietary Requirements', 'slug'=>'dietary-requirements', 'extra'=>array()),
			array('type'=>'text', 'required'=>'', 'label'=>'Who would you like to sit with?', 'slug'=>'who-would-you-like-to-sit-with', 'extra'=>array())
		),
		'Non-Seated Dining Event Member'=>array(
			array('type'=>'text', 'required'=>'on', 'label'=>'First Name', 'slug'=>'first-name', 'extra'=>array()),
			array('type'=>'text', 'required'=>'on', 'label'=>'Last Name', 'slug'=>'last-name', 'extra'=>array()),
			array('type'=>'text', 'required'=>'on', 'label'=>'Membership Number', 'slug'=>'membership-number', 'extra'=>array()),
			array('type'=>'text', 'required'=>'on', 'label'=>'Dietary Requirements', 'slug'=>'dietary-requirements', 'extra'=>array()),
		),
		//Non Member event rate types
		'Webinar Non-Member'=>array(
			array('type'=>'select', 'required'=>'', 'label'=>'Title', 'slug'=>'title', 'extra'=>array('options'=>array('dr'=>'Dr','mr'=>'Mr','mrs'=>'Mrs','miss'=>'Miss','ms'=>'Ms'))),
			array('type'=>'text', 'required'=>'on', 'label'=>'First Name', 'slug'=>'first-name', 'extra'=>array()),
			array('type'=>'text', 'required'=>'on', 'label'=>'Last Name', 'slug'=>'last-name', 'extra'=>array()),
			array('type'=>'text', 'required'=>'on', 'label'=>'Email', 'slug'=>'deleg-email', 'extra'=>array()),
			array('type'=>'text', 'required'=>'', 'label'=>'Job Title', 'slug'=>'job-title', 'extra'=>array()),
			array('type'=>'text', 'required'=>'', 'label'=>'Company Name', 'slug'=>'company-name', 'extra'=>array()),
			array('type'=>'checkbox', 'required'=>'', 'label'=>'Is address not the same as booker', 'slug'=>'is-address-not-the-same-as-booker', 'extra'=>array('options'=>array('Yes'))),
			array('type'=>'text', 'required'=>'', 'label'=>'if not the same, specify address', 'slug'=>'if-not-the-same-specify-address', 'extra'=>array('multiline'=>'yes'))
		),
		'Seated Dining Event Non-Member'=>array(
			array('type'=>'select', 'required'=>'', 'label'=>'Title', 'slug'=>'title', 'extra'=>array('options'=>array('dr'=>'Dr','mr'=>'Mr','mrs'=>'Mrs','miss'=>'Miss','ms'=>'Ms'))),
			array('type'=>'text', 'required'=>'on', 'label'=>'First Name', 'slug'=>'first-name', 'extra'=>array()),
			array('type'=>'text', 'required'=>'on', 'label'=>'Last Name', 'slug'=>'last-name', 'extra'=>array()),
			array('type'=>'text', 'required'=>'on', 'label'=>'Email', 'slug'=>'deleg-email', 'extra'=>array()),
			array('type'=>'text', 'required'=>'', 'label'=>'Job Title', 'slug'=>'job-title', 'extra'=>array()),
			array('type'=>'text', 'required'=>'', 'label'=>'Company Name', 'slug'=>'company-name', 'extra'=>array()),
			array('type'=>'checkbox', 'required'=>'', 'label'=>'Is address not the same as booker', 'slug'=>'is-address-not-the-same-as-booker', 'extra'=>array('options'=>array('Yes'))),
			array('type'=>'text', 'required'=>'', 'label'=>'if not the same, specify address', 'slug'=>'if-not-the-same-specify-address', 'extra'=>array('multiline'=>'yes')),
			array('type'=>'text', 'required'=>'on', 'label'=>'Dietary Requirements', 'slug'=>'dietary-requirements', 'extra'=>array()),
			array('type'=>'text', 'required'=>'', 'label'=>'Who would you like to sit with?', 'slug'=>'who-would-you-like-to-sit-with', 'extra'=>array()),
		),
		'Non-Seated Dining Event Non-Member'=>array(
			array('type'=>'select', 'required'=>'', 'label'=>'Title', 'slug'=>'title', 'extra'=>array('options'=>array('dr'=>'Dr','mr'=>'Mr','mrs'=>'Mrs','miss'=>'Miss','ms'=>'Ms'))),
			array('type'=>'text', 'required'=>'on', 'label'=>'First Name', 'slug'=>'first-name', 'extra'=>array()),
			array('type'=>'text', 'required'=>'on', 'label'=>'Last Name', 'slug'=>'last-name', 'extra'=>array()),
			array('type'=>'text', 'required'=>'on', 'label'=>'Email', 'slug'=>'deleg-email', 'extra'=>array()),
			array('type'=>'text', 'required'=>'', 'label'=>'Job Title', 'slug'=>'job-title', 'extra'=>array()),
			array('type'=>'text', 'required'=>'', 'label'=>'Company Name', 'slug'=>'company-name', 'extra'=>array()),
			array('type'=>'checkbox', 'required'=>'', 'label'=>'Is address not the same as booker', 'slug'=>'is-address-not-the-same-as-booker', 'extra'=>array('options'=>array('Yes'))),
			array('type'=>'text', 'required'=>'', 'label'=>'if not the same, specify address', 'slug'=>'if-not-the-same-specify-address', 'extra'=>array('multiline'=>'yes')),
			array('type'=>'text', 'required'=>'on', 'label'=>'Dietary Requirements', 'slug'=>'dietary-requirements', 'extra'=>array())
		)
	);

	public function __construct() {
		add_filter('manage_users_columns', array($this, 'manage_users_columns'), 20);
		add_filter('manage_users_custom_column',array($this, 'manage_users_custom_column'), 10, 3);
		add_action('show_user_profile', array($this, 'add_user_meta_fields'));
		add_action('edit_user_profile', array($this, 'add_user_meta_fields'));
		add_action('admin_menu', function () {
			add_menu_page('IOH OOMI sync Log', 'IOH', 'manage_options', 'ioh-oomi-sync-log', array($this,'ioh_oomi_sync_log'), 'dashicons-admin-home',3);
			add_submenu_page('ioh-oomi-sync-log', 'OOMI sync Log', 'OOMI sync Log', 'manage_options', 'ioh-oomi-sync-log', array($this,'ioh_oomi_sync_log'));
			add_submenu_page('ioh-oomi-sync-log', 'OOMI Api Log', 'OOMI Api Log', 'manage_options', 'ioh-oomi-runapi-log', array($this,'ioh_oomi_runapi_log'));
			add_submenu_page('ioh-oomi-sync-log', 'Welcome message', 'Welcome message', 'manage_options', 'ioh-welcome-message', array($this,'ioh_welcome_message'));
			add_submenu_page('ioh-oomi-sync-log', 'Send test email to user', 'Send test email to user', 'manage_options', 'ioh-send-test-email-to-user', array($this,'ioh_send_test_email_to_user'));
		});
		add_action('wp', array($this,'wp_oomi'));
		add_action('mepr_user_account_saved', array($this,'mepr_user_account_saved'));
		/*
		add_filter('cron_schedules', function($schedules) {
			$run_every_mins = 10;
			if(!isset($schedules["events_sync_oomi_ioh"])){
				$schedules["events_sync_oomi_ioh"] = array(
					'interval' => $run_every_mins*60,
					'display' => "Once every $run_every_mins minutes");
			}
			if(!isset($schedules["events_deleted_sync_oomi_ioh"])){
				$schedules["events_deleted_sync_oomi_ioh"] = array(
					'interval' => $run_every_mins*60,
					'display' => "Once every $run_every_mins minutes");
			}
			if(!isset($schedules["events_venues_sync_oomi_ioh"])){
				$schedules["events_venues_sync_oomi_ioh"] = array(
					'interval' => $run_every_mins*60,
					'display' => "Once every $run_every_mins minutes");
			}
			if(!isset($schedules["events_venues_deleted_sync_oomi_ioh"])){
				$schedules["events_venues_deleted_sync_oomi_ioh"] = array(
					'interval' => $run_every_mins*60,
					'display' => "Once every $run_every_mins minutes");
			}
			if(!isset($schedules["cpdentries_sync_oomi_ioh"])){
				$schedules["cpdentries_sync_oomi_ioh"] = array(
					'interval' => $run_every_mins*60,
					'display' => "Once every $run_every_mins minutes");
			}
			if(!isset($schedules["cpdentries_deleted_sync_oomi_ioh"])){
				$schedules["cpdentries_deleted_sync_oomi_ioh"] = array(
					'interval' => $run_every_mins*60,
					'display' => "Once every $run_every_mins minutes");
			}
			if(!isset($schedules["members_sync_oomi_ioh"])){
				$schedules["members_sync_oomi_ioh"] = array(
					'interval' => $run_every_mins*60,
					'display' => "Once every $run_every_mins minutes");
			}
			if(!isset($schedules["members_deleted_sync_oomi_ioh"])){
				$schedules["members_deleted_sync_oomi_ioh"] = array(
					'interval' => $run_every_mins*60,
					'display' => "Once every $run_every_mins minutes");
			}
			if(!isset($schedules["contacts_sync_oomi_ioh"])){
				$schedules["contacts_sync_oomi_ioh"] = array(
					'interval' => $run_every_mins*60,
					'display' => "Once every $run_every_mins minutes");
			}
			if(!isset($schedules["products_sync_oomi_ioh"])){
				$schedules["products_sync_oomi_ioh"] = array(
					'interval' => $run_every_mins*60,
					'display' => "Once every $run_every_mins minutes");
			}
			if(!isset($schedules["products_deleted_sync_oomi_ioh"])){
				$schedules["products_deleted_sync_oomi_ioh"] = array(
					'interval' => $run_every_mins*60,
					'display' => "Once every $run_every_mins minutes");
			}
			return $schedules;
		});*/
		/*global $wpdb;
		if (!$wpdb->query('CREATE TABLE IF NOT EXISTS `ioh_oomi_sync_log` (
				`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
				`item` VARCHAR(255) NOT NULL,
				`log_message` TEXT NOT NULL,
				`date_created` DATETIME NOT NULL,
				PRIMARY KEY (`id`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8;')) {
			die('ioh_oomi_sync_log query did not run ok');
		}
		if (!$wpdb->query('CREATE TABLE IF NOT EXISTS `ioh_oomi_runapi_log` (
				`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
				`api_type` VARCHAR(255) NOT NULL,
				`fields` MEDIUMTEXT NOT NULL,
				`date_created` DATETIME NOT NULL,
				PRIMARY KEY (`id`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8;')) {
			die('ioh_oomi_runapi_log query did not run ok');
		}*/
//		self::reruncron_schedules(true);
		
		/*
		add_action('events_sync_oomi_ioh', function() {
			$this->events_sync_oomi_ioh();
		});
		add_action('events_deleted_sync_oomi_ioh', function() {
			$this->events_deleted_sync_oomi_ioh();
		});
		add_action('events_venues_sync_oomi_ioh', function() {
			$this->events_venues_sync_oomi_ioh();
		});
		add_action('events_venues_deleted_sync_oomi_ioh', function() {
			$this->events_venues_deleted_sync_oomi_ioh();
		});
		add_action('cpdentries_sync_oomi_ioh', function() {
			$this->cpdentries_sync_oomi_ioh();
		});
		add_action('cpdentries_deleted_sync_oomi_ioh', function() {
			$this->cpdentries_deleted_sync_oomi_ioh();
		});
		add_action('members_sync_oomi_ioh', function() {
			$this->members_sync_oomi_ioh();
		});
		add_action('members_deleted_sync_oomi_ioh', function() {
			$this->members_deleted_sync_oomi_ioh();
		});
		add_action('contacts_sync_oomi_ioh', function() {
			$this->contacts_sync_oomi_ioh();
		});
		add_action('products_sync_oomi_ioh', function() {
			$this->products_sync_oomi_ioh();
		});
		add_action('products_deleted_sync_oomi_ioh', function() {
			$this->products_deleted_sync_oomi_ioh();
		});
		add_action('ioh_oomi_daily_sync', function() {
			$this->ioh_oomi_daily_sync();
		});*/
	}
	
	
	//The functions below are all the syncs, they are to be run by either the WP crons actions above or by server cron
	public function events_sync_oomi_ioh() {
		$this->syncOomiEvents();
		$this->syncOomiEventsRates();
	}
	public function events_deleted_sync_oomi_ioh() {
		$this->syncOomiDeleteEventsNoLongerInOOMI();
		$this->syncOomiDeleteEventsRatesNoLongerInOOMI();
	}
	public function events_venues_sync_oomi_ioh() {
		$this->syncOomiDiscountCodes();
		$this->syncOomiEventsVenues();
	}
	public function events_venues_deleted_sync_oomi_ioh() {
		$this->syncOomiDeleteDiscountCodesNoLongerInOOMI();
		$this->syncOomiDeleteEventsVenuesNoLongerInOOMI();
	}
	public function cpdentries_sync_oomi_ioh() {
		$this->syncOomiCPDEntries();
	}
	public function cpdentries_deleted_sync_oomi_ioh() {
		$this->syncOomiDeleteCPDEntriesNoLongerInOOMI();
	}
	public function members_sync_oomi_ioh() {
		$this->syncOomiMembershipTypes();
		$this->syncOomiMemberRates();
		$this->syncOomiMembers();
	}
	public function members_deleted_sync_oomi_ioh() {
		$this->syncOomiDeleteMemberRatesNoLongerInOOMI();
		$this->syncOomiDeleteMembershipTypesNoLongerInOOMI();
		$this->syncOomiDeleteMembersNoLongerInOOMI();
		$this->syncOomiDeleteContactsNoLongerInOOMI();
	}
	public function contacts_sync_oomi_ioh() {
		$this->syncOomiContacts();
	}
	public function products_sync_oomi_ioh() {
		$this->syncOomiProductsCategories();
		$this->syncOomiProductsSubCategories();
		$this->syncOomiProducts();
		$this->syncOomiProductsPricing();
	}
	public function products_deleted_sync_oomi_ioh() {
		$this->syncOomiDeleteProductsAndProductsCatsNoLongerInOOMI();
	}
	public function ioh_oomi_daily_sync() {
		$this->syncOomiVATRATES();
		$this->deleteExpiredOOMILogs();
		$this->syncGoCardQuarterlySubscrToOomi();
	}
	
	
	/**
	 * Use this function to restrict some cronjobs from running
	 * @return bool
	 */
	private static function can_thesync_cronjob_run() {
		$hour_without_leading_zero = date('G');
		return $hour_without_leading_zero >=0 && $hour_without_leading_zero<=7;
	}
	
	/*
	private static function reruncron_schedules($clear_schedules = false) {
		global $wpdb;
		//as we have disabled queue_delete_version_transients in wp-content/plugins/woocommerce/includes/class-wc-cache-helper.php (as it floods the cron list) clear all transients here.
		$wpdb->query("DELETE FROM `wp_options` WHERE `option_name` LIKE '%_transient_%'");
		if ($clear_schedules) {
			wp_clear_scheduled_hook('events_sync_oomi_ioh');
			wp_clear_scheduled_hook('events_deleted_sync_oomi_ioh');
			wp_clear_scheduled_hook('events_venues_sync_oomi_ioh');
			wp_clear_scheduled_hook('events_venues_deleted_sync_oomi_ioh');
			wp_clear_scheduled_hook('cpdentries_sync_oomi_ioh');
			wp_clear_scheduled_hook('cpdentries_deleted_sync_oomi_ioh');
			wp_clear_scheduled_hook('members_sync_oomi_ioh');
			wp_clear_scheduled_hook('members_deleted_sync_oomi_ioh');
			wp_clear_scheduled_hook('contacts_sync_oomi_ioh');
			wp_clear_scheduled_hook('products_sync_oomi_ioh');
			wp_clear_scheduled_hook('products_deleted_sync_oomi_ioh');
			wp_clear_scheduled_hook('ioh_oomi_daily_sync');
		}
		if (!wp_next_scheduled('events_sync_oomi_ioh')) {
			wp_schedule_event(strtotime('01:00:00'), 'events_sync_oomi_ioh', 'events_sync_oomi_ioh');
		}
		if (!wp_next_scheduled('events_deleted_sync_oomi_ioh')) {
			wp_schedule_event(strtotime('01:01:00'), 'events_deleted_sync_oomi_ioh', 'events_deleted_sync_oomi_ioh');
		}
		if (!wp_next_scheduled('events_venues_sync_oomi_ioh')) {
			wp_schedule_event(strtotime('01:02:00'), 'events_venues_sync_oomi_ioh', 'events_venues_sync_oomi_ioh');
		}
		if (!wp_next_scheduled('events_venues_deleted_sync_oomi_ioh')) {
			wp_schedule_event(strtotime('01:03:00'), 'events_venues_deleted_sync_oomi_ioh', 'events_venues_deleted_sync_oomi_ioh');
		}
		if (!wp_next_scheduled('cpdentries_sync_oomi_ioh')) {
			wp_schedule_event(strtotime('01:04:00'), 'cpdentries_sync_oomi_ioh', 'cpdentries_sync_oomi_ioh');
		}
		if (!wp_next_scheduled('cpdentries_deleted_sync_oomi_ioh')) {
			wp_schedule_event(strtotime('01:05:00'), 'cpdentries_deleted_sync_oomi_ioh', 'cpdentries_deleted_sync_oomi_ioh');
		}
		if (!wp_next_scheduled('members_sync_oomi_ioh')) {
			wp_schedule_event(strtotime('01:09:00'), 'members_sync_oomi_ioh', 'members_sync_oomi_ioh');
		}
		if (!wp_next_scheduled('members_deleted_sync_oomi_ioh')) {
			wp_schedule_event(strtotime('01:11:00'), 'members_deleted_sync_oomi_ioh', 'members_deleted_sync_oomi_ioh');
		}
		if (!wp_next_scheduled('contacts_sync_oomi_ioh')) {
			wp_schedule_event(strtotime('01:15:00'), 'contacts_sync_oomi_ioh', 'contacts_sync_oomi_ioh');
		}
		if (!wp_next_scheduled('products_sync_oomi_ioh')) {
			wp_schedule_event(strtotime('01:17:00'), 'products_sync_oomi_ioh', 'products_sync_oomi_ioh');
		}
		if (!wp_next_scheduled('products_deleted_sync_oomi_ioh')) {
			wp_schedule_event(strtotime('01:18:00'), 'products_deleted_sync_oomi_ioh', 'products_deleted_sync_oomi_ioh');
		}
		if (!wp_next_scheduled('ioh_oomi_daily_sync')) {
			wp_schedule_event(strtotime('01:19:00'), 'daily', 'ioh_oomi_daily_sync');
		}
	}*/
	
	public function ioh_oomi_sync_log() {
		require_once dirname(__FILE__).'/ioh_oomi_sync_log_list.php';
		$ioh_oomi_sync_log_list = new ioh_oomi_sync_log_list(); ?>
		<h3 style="margin-bottom:0px;">IOH OOMI sync Log</h3><br>
		<span style="color:red;">Items here will be kept for upto 3 weeks</span>
		<form method="post" action="">
		<?php
		$ioh_oomi_sync_log_list->prepare_items();
		$ioh_oomi_sync_log_list->display(); ?>
		</form>
	<?php
	}
	public function ioh_oomi_runapi_log() {
		require_once dirname(__FILE__).'/ioh_oomi_runapi_log_list.php';
		$ioh_oomi_runapi_log_list = new ioh_oomi_runapi_log_list(); ?>
		<h3 style="margin-bottom:0px;">IOH OOMI Api Log</h3><br>
		<span style="color:red;">Items here will be kept for upto 3 weeks</span>
		<form method="post" action="">
			<h2 style="margin-bottom:0px;">Filters</h2>
			<div class="container">
				<div class="row">
					<div class="col-sm-6" style="width:49%;display:inline;margin-right:25px;">Api Type: 
						<?php
						global $wpdb;
						$results = $wpdb->get_col('SELECT api_type FROM `ioh_oomi_runapi_log` GROUP BY api_type');
						?>
						<select name="ioh_oomi_runapi_log_filter_api_type">
							<option value="">-- Please Select --</option>
							<?php
							foreach ($results as $api_type) { ?>
							<option value="<?=$api_type?>"<?=isset($_POST['ioh_oomi_runapi_log_filter_api_type']) && $_POST['ioh_oomi_runapi_log_filter_api_type']==$api_type ? ' selected' : '' ?>><?=$api_type?></option>
							<?php
							}
							?>
						</select>
					</div>
				</div>
				<div class="row">
					<div class="col-sm-6" style="width:49%;display:inline;margin-right:25px;">"Fields submitted" contain: <input type="text" name="ioh_oomi_runapi_log_filter_fields_submitted_contain" value="<?=isset($_POST['ioh_oomi_runapi_log_filter_fields_submitted_contain']) ? stripslashes($_POST['ioh_oomi_runapi_log_filter_fields_submitted_contain']) : '' ?>" />
					</div>
					<div class="col-sm-6" style="width:49%;display:inline;">"Date Created" between: <input type="datetime-local" name="ioh_oomi_runapi_log_filter_date_created_between_1" value="<?=isset($_POST['ioh_oomi_runapi_log_filter_date_created_between_1']) ? $_POST['ioh_oomi_runapi_log_filter_date_created_between_1'] : '' ?>" /> and <input type="datetime-local" name="ioh_oomi_runapi_log_filter_date_created_between_2" value="<?=isset($_POST['ioh_oomi_runapi_log_filter_date_created_between_2']) ? $_POST['ioh_oomi_runapi_log_filter_date_created_between_2'] : '' ?>" />
					</div>
				</div>
				<div class="row">
					<div class="col-sm-12" style="width:99%;display:inline;"><input type="submit" value="Submit" name="ioh_oomi_runapi_log_filter_submit" style="cursor: pointer;" /></div>
				</div>
			</div>
		</form>
		<form method="post" action="">
		<?php
		$ioh_oomi_runapi_log_list->prepare_items();
		$ioh_oomi_runapi_log_list->display(); ?>
		</form>
	<?php
	}
	public function ioh_welcome_message() {
		if (isset($_POST['submita'])) {
			update_option('ioh_welcome_message', stripslashes_deep($_POST['ioh_welcome_message']));
			wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?page=ioh-welcome-message&success_save=1');exit;
		}
		if (isset($_GET['success_save']) && $_GET['success_save']==1) { ?>
		<div class="updated" style="padding:10px;margin: 0px;">Welcome Message Saved</div>
		<?php
		}
		$ioh_welcome_message = get_option('ioh_welcome_message','');
		?>
		<h2 style="margin-bottom:0px;">Welcome Message</h2><br>
		<h3 style="margin-top:10px;">The message shown when users login.</h3>
		<form method="post" action="">
			<?php
			 wp_editor($ioh_welcome_message, 'ioh-welcome-message',array(
				'_content_editor_dfw' => false,
				'drag_drop_upload' => false,
				'media_buttons'    => false,
				'tabfocus_elements' => 'content-html,save-post',
				'editor_height' => 250,
				'textarea_name'    => 'ioh_welcome_message',
				'teeny'            => true,
				'tinymce' => array(
					'resize' => false,
					'wp_autoresize_on' => false,
					'add_unload_trigger' => false,
					'plugins'            => 'textcolor,wplink,hr,charmap,wordpress,wpautoresize',
					'toolbar1'			 => 'bold,italic,underline,blockquote,strikethrough,bullist,numlist,alignleft,aligncenter,alignright,alignjustify,outdent,indent,removeformat,link,unlink,undo,redo,formatselect,forecolor,backcolor,hr,charmap,wp_help',
				),
			));
			?>
			<input type="submit" name="submita" value="Save" style="cursor:pointer;margin-top:20px;font-size:20px;" />
		</form>
	<?php
	}
	public function ioh_send_test_email_to_user() {
		if (isset($_POST['submita'])) {
			if (!empty($_POST['theemail'])) {
				wp_mail($_POST['theemail'], 'test email from IOH', 'test email from IOH');
				wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?page=ioh-send-test-email-to-user&success_save=1');exit;
			} else {
				wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?page=ioh-send-test-email-to-user&email_empty=1');exit;
			}
		}
		if (isset($_GET['success_save']) && $_GET['success_save']==1) { ?>
		<div class="updated" style="padding:10px;margin: 0px;font-size:18px;">Email Sent</div>
		<?php
		}
		if (isset($_GET['email_empty']) && $_GET['email_empty']==1) { ?>
		<div class="error" style="padding:10px;margin: 0px;font-size:18px;">Please specify email.</div>
		<?php
		}
		?>
		<h2 style="margin-bottom:0px;">Send test email to user</h2><br>
		The email you specify will receive an email with subject and body "test email from IOH"
		<form method="post" action="">
			Email:<span style="color:red;">*</span> <input type="email" name="theemail" value="" />
			<input type="submit" name="submita" value="Send" style="cursor:pointer;margin-top:20px;font-size:18px;" />
		</form>
	<?php
	}
	private function syncGoCardQuarterlySubscrToOomi() {
		GoCardlessFunctions::loadGoCardlessClient();
		if (!GoCardlessFunctions::$gocardless_client) {
			exit;
		}
		global $wpdb;
		if (!class_exists('ioh_shortcodes')) {
			require_once 'ioh_shortcodes.php';
		}
		for ($i=0;$i<=2;$i++)
		if (($results = $wpdb->get_results("SELECT um.user_id,um.meta_value as gp, um2.meta_value as gocardless_subscription FROM wp_usermeta um 
JOIN wp_usermeta um2 ON um.user_id=um2.user_id AND um.meta_key='ioh_send_gocard_payment_to_oomi$i' AND um2.meta_key='gocardless_subscription' ORDER BY um.user_id"))) {
			foreach ($results as $result) {
				if ($result->gp && ($result->gp = maybe_unserialize($result->gp))) {
					$gp = GoCardlessFunctions::$gocardless_client->payments()->get($result->gp['gc_id']);
					if ($gp->status == 'paid_out') {
						ioh_shortcodes::InsertAPI_PAYMENTForMembershipRenewal($result->user_id,[
							'PaymentMethodName' => 'Go Cardless',
							'ShortDescription' => $result->gp['description'],
							'Amount' => round($result->gp['amount']/100, 2) //the amount is stored in pence
						]+($i>0 ? ['OptedOutDonation' => get_user_meta($result->user_id, 'ioh_renewal_opted_out_donation', true)==1 ? 'Y' : 'N'] : []), false);
					}
					$result->gp['gc_status'] = $gp->status;
					$result->gp['last_updated'] = date('Y-m-d H:i:s');
					update_user_meta($result->user_id, 'ioh_send_gocard_payment_to_oomi'.$i, $result->gp);
					if ($gp->status == 'paid_out' || date('Y-m-d',strtotime($gp->created_at.' +4 weeks')) < date('Y-m-d')) {
						$wpdb->query("UPDATE wp_usermeta SET meta_key='ioh_send_gocard_payment_to_oomi".$i."__processed' WHERE user_id=$result->user_id AND meta_key='ioh_send_gocard_payment_to_oomi$i'");
					}
				}
			}
		}
		if (($results = $wpdb->get_results("SELECT um.user_id,um.meta_value as amount, um2.meta_value as charge_date, um3.meta_value as gocardless_subscription FROM wp_usermeta um 
JOIN wp_usermeta um2 ON um.user_id=um2.user_id AND um.meta_key='ioh_send_gocard_quarterly_payment_to_oomi_amount' AND um2.meta_key='ioh_send_gocard_quarterly_payment_to_oomi_charge_date' AND um2.meta_value<='".date('Y-m-d')."'
JOIN wp_usermeta um3 ON um.user_id=um3.user_id AND um3.meta_key='gocardless_subscription' ORDER BY um.user_id"))) {
			foreach ($results as $result) {
				$membership_type = null;
				if (!$result->amount || !is_numeric($result->amount)) {
					delete_user_meta($result->user_id, 'ioh_send_gocard_quarterly_payment_to_oomi_amount');
					continue;
				}
				//send to oomi only the payments with status = paid_out
				$payment_amount = false;
				try {
					$payments = GoCardlessFunctions::$gocardless_client->payments()->list([
						'params'=>['subscription'=>$result->gocardless_subscription]
					]);
				} catch (Exception $e) {$payments=null;}
				if ($payments && $payments->records)
				for ($i=0;$i<count($payments->records) && $i<5;$i++) {
					if (in_array($payments->records[$i]->charge_date, [date('Y-m-d',strtotime($result->charge_date.' +0 days')), date('Y-m-d',strtotime($result->charge_date.' +1 day')), date('Y-m-d',strtotime($result->charge_date.' +2 days')), date('Y-m-d',strtotime($result->charge_date.' +3 days')), date('Y-m-d',strtotime($result->charge_date.' +4 days')), date('Y-m-d',strtotime($result->charge_date.' +5 days'))])) {
						if ($payments->records[$i]->status=='paid_out') {
							$payment_amount=$payments->records[$i]->amount;
						} else if (date('Y-m-d',strtotime($payments->records[$i]->charge_date.' +4 weeks')) < date('Y-m-d')) {
							delete_user_meta($result->user_id, 'ioh_send_gocard_quarterly_payment_to_oomi_amount');
						}
						break 1;
					}
				}
				if ($payment_amount) {
					if (($membership_types = DD_memberpress_extension::dd_mepr_get_user_membership_types($result->user_id, 'p.post_title'))) {
						$membership_type = $membership_types[0];
					}
					ioh_shortcodes::InsertAPI_PAYMENTForMembershipRenewal($result->user_id,array(
						'PaymentMethodName' => 'Go Cardless',
						'ShortDescription' => 'Instalment for renewal'.($membership_type ? ' of membership "'.$membership_type.'"' : ''),
						'Amount' => round($payment_amount/100, 2), //the amount is in pence
						'OptedOutDonation' => get_user_meta($result->user_id, 'ioh_renewal_opted_out_donation', true)==1 ? 'Y' : 'N'
					), false);
					delete_user_meta($result->user_id, 'ioh_send_gocard_quarterly_payment_to_oomi_amount');
				}
			}
		}
		$failed_syncs = [];$ioh_syncGoCardQuarterly_due_arr = [];
		if (($results = $wpdb->get_results("SELECT user_id,meta_value FROM wp_usermeta WHERE meta_key='gocardless_subscription' ORDER BY user_id"))) {
			$now_plus_8_days_stamp = strtotime('+8 days');$now_plus_30_days_stamp = strtotime('+30 days');
			foreach ($results as $result) {
				if (($mandate=get_user_meta($result->user_id, 'gocardless_mandate', true)) && ($subscription = $result->meta_value)) {
					try {
						//check if the direct debit mandate and the subscription are still active
						$mandate = GoCardlessFunctions::$gocardless_client->mandates()->get($mandate);
						$gocardless_subscription2 = GoCardlessFunctions::$gocardless_client->subscriptions()->get($subscription);
						if (!isset($mandate) || !$mandate || !isset($gocardless_subscription2) || !$gocardless_subscription2) {
							continue;
						} else if ($mandate->status=='cancelled' || $gocardless_subscription2->status=='cancelled') {
							$wp_user = get_user_by('id', $result->user_id);
							wp_mail(get_option('admin_email'),"A user has cancelled their direct debit.","Dear Admin,\nthe user ".$wp_user->display_name." (".$wp_user->user_email."), Membership Number: ".((string) get_user_meta($result->user_id, 'OOMI_Member_MemberId', true))." has cancelled their direct debit. You may want to set their Contact status to not active in OOMI in order for them to lose access to the website.\n\nBW,\nIOH");
							if ($mandate->status=='cancelled') {
								delete_user_meta($result->user_id, 'gocardless_mandate');
								delete_user_meta($result->user_id, 'gocardless_subscription');
								update_user_meta($result->user_id, 'gocardless_mandate_cancelled_on', date('Y-m-d H:i:s'));
							} else if ($gocardless_subscription2->status=='cancelled') {
								delete_user_meta($result->user_id, 'gocardless_subscription');
								update_user_meta($result->user_id, 'gocardless_subscription_cancelled_on', date('Y-m-d H:i:s'));
							}
						} else if ($gocardless_subscription2->status == 'active' && $gocardless_subscription2->upcoming_payments) {
							if (($charge_date_stamp = strtotime($gocardless_subscription2->upcoming_payments[0]->charge_date)) && $gocardless_subscription2->upcoming_payments[0]->charge_date != get_user_meta($result->user_id, 'ioh_send_gocard_quarterly_payment_to_oomi_charge_date', true) && $charge_date_stamp <= $now_plus_8_days_stamp && $charge_date_stamp+(60*60*24*9) > $now_plus_8_days_stamp) {
								update_user_meta($result->user_id, 'ioh_send_gocard_quarterly_payment_to_oomi_charge_date', $gocardless_subscription2->upcoming_payments[0]->charge_date);
								update_user_meta($result->user_id, 'ioh_send_gocard_quarterly_payment_to_oomi_amount', $gocardless_subscription2->upcoming_payments[0]->amount);
							}
							if ($charge_date_stamp && $charge_date_stamp <= $now_plus_30_days_stamp) {
								$wp_user = get_user_by('id', $result->user_id);
								$ioh_syncGoCardQuarterly_due_arr[$charge_date_stamp.'_'.$result->user_id] = $wp_user->display_name.', '.$wp_user->user_email.', OOMI_MemberId: '.get_user_meta($result->user_id, 'OOMI_Member_MemberId', true).', <b>Charge date: '.date('d/m/Y',$charge_date_stamp).'</b>, Flagged to be sent: '.($gocardless_subscription2->upcoming_payments[0]->charge_date == get_user_meta($result->user_id, 'ioh_send_gocard_quarterly_payment_to_oomi_charge_date', true) ? '<span style="color:green;">Yes</span>' : '<span style="color:red;">No</span>').', GC subscr: '.$subscription;
							}
						}
					} catch (Exception $e) {
						$failed_syncs[] = [$subscription, $e->getMessage(), $e->getTraceAsString()];
					}
				}
			}
			if ($ioh_syncGoCardQuarterly_due_arr) ksort($ioh_syncGoCardQuarterly_due_arr,SORT_NUMERIC);
		}
		if ($failed_syncs) {
			wp_mail('errors@douglassdigital.com','Failed syncGoCardQuarterlySubscrToOomi',print_r($failed_syncs, true));
		}
		update_option('ioh_syncGoCardQuarterlySubscrToOomi_last_run', date('Y-m-d H:i:s'));
		update_option('ioh_syncGoCardQuarterly_due_html', $ioh_syncGoCardQuarterly_due_arr ? '<ol><li>'.implode('</li><li>',$ioh_syncGoCardQuarterly_due_arr).'</li></ol>' : '');
	}
	private function deleteExpiredOOMILogs() {
		global $wpdb;
		$wpdb->query('DELETE FROM ioh_oomi_sync_log WHERE date_created < DATE_ADD(NOW(), INTERVAL -3 WEEK)');
		$wpdb->query('DELETE FROM ioh_oomi_runapi_log WHERE date_created < DATE_ADD(NOW(), INTERVAL -3 WEEK)');
		$wpdb->query("DELETE FROM wp_mepr_events WHERE event!='login' AND evt_id_type!='users' AND created_at < DATE_ADD(NOW(), INTERVAL -4 WEEK)");
		$wpdb->query("DELETE FROM wp_mepr_events WHERE event='login' AND evt_id_type='users' AND created_at < DATE_ADD(NOW(), INTERVAL -12 MONTH)");
	}
	
	private function syncOomiDeleteProductsAndProductsCatsNoLongerInOOMI() {
		if (!self::can_thesync_cronjob_run()) return;
		global $wpdb;
		$identifier = 'ProductsDeleted';
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'PRODUCT',
						'DateType'=>'DateDeleted',
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'PRODUCT',
				'DateType'=>'DateDeleted',
				'FromDate'=>$last_sync_started_at != '1970-01-01 00:00:00' ? $last_sync_started_at : date('Y-m-d H:i:s', strtotime('-20 mins')),
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_item) {
				if (!($post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_PRODUCT_RecordId\' AND meta_value=%d',$oomi_item->RecordId)))) {
					continue;
				}
				if (!wp_delete_post($post_id, true)) {
					$delete_failed_arr[] = 'post_id: '.$post_id.', RecordId:'.$oomi_item->RecordId;
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now, $delete_failed_arr);
		
		$identifier = 'ProductsPricingDeleted';
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'PRODUCT_PRICING',
						'DateType'=>'DateDeleted',
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'PRODUCT_PRICING',
				'DateType'=>'DateDeleted',
				'FromDate'=>$last_sync_started_at != '1970-01-01 00:00:00' ? $last_sync_started_at : date('Y-m-d H:i:s', strtotime('-20 mins')),
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_item) {
				if (!($product_post_id=$wpdb->get_var('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_PRODUCT_PRICING\' AND meta_value LIKE \'%:'.$oomi_item->RecordId.';%\''))) {
					continue;
				}
				$product_pricing = get_post_meta($product_post_id, 'OOMI_PRODUCT_PRICING', true);
				unset($product_pricing[$oomi_item->RecordId]);
				update_post_meta($product_post_id, 'OOMI_PRODUCT_PRICING', $product_pricing);
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now, $delete_failed_arr);
		
		
		$identifier = 'ProductsCategoriesDeleted';
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'PRODUCT_CATEGORY',
						'DateType'=>'DateDeleted',
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'PRODUCT_CATEGORY',
				'DateType'=>'DateDeleted',
				'FromDate'=>$last_sync_started_at != '1970-01-01 00:00:00' ? $last_sync_started_at : date('Y-m-d H:i:s', strtotime('-20 mins')),
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_item) {
				if (!($term_id=$wpdb->get_var($wpdb->prepare('SELECT term_id FROM wp_termmeta WHERE meta_key=\'OOMI_PRODUCTCategory_RecordId\' AND meta_value=%d',$oomi_item->RecordId)))) {
					continue;
				}
				if (!wp_delete_term($term_id,'product_cat')) {
					$delete_failed_arr[] = 'term_id: '.$term_id.', RecordId:'.$oomi_item->RecordId;
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now, $delete_failed_arr);
		
		$identifier = 'ProductsSubCategoriesDeleted';
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'PRODUCT_SUB_CATEGORY',
						'DateType'=>'DateDeleted',
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'PRODUCT_SUB_CATEGORY',
				'DateType'=>'DateDeleted',
				'FromDate'=>$last_sync_started_at != '1970-01-01 00:00:00' ? $last_sync_started_at : date('Y-m-d H:i:s', strtotime('-20 mins')),
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_item) {
				if (!($term_id=$wpdb->get_var($wpdb->prepare('SELECT term_id FROM wp_termmeta WHERE meta_key=\'OOMI_PRODUCTSubCategory_RecordId\' AND meta_value=%d',$oomi_item->RecordId)))) {
					continue;
				}
				if (!wp_delete_term($term_id,'product_cat')) {
					$delete_failed_arr[] = 'term_id: '.$term_id.', RecordId:'.$oomi_item->RecordId;
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now, $delete_failed_arr);
	}
	private function syncOomiProductsCategories() {
		if (!self::can_thesync_cronjob_run()) return;
		$this->syncOomiProductsCategoriesRun('ProductsCategoriesModified', 'DateModified');
		$this->syncOomiProductsCategoriesRun('ProductsCategoriesCreated', 'DateCreated');
	}
	private function syncOomiProductsCategoriesRun($identifier, $DateType) {
		global $wpdb;
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		if ($last_sync_started_at == '1970-01-01 00:00:00' && $DateType=='DateModified') {
			$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, false, $insert_failed_arr, $update_failed_arr, $now);
			return;
		}
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'PRODUCT_CATEGORY',
						'DateType'=>$DateType,
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'PRODUCT_CATEGORY',
				'DateType'=>$DateType,
				'FromDate'=>$last_sync_started_at,
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_product_category) {
				$fields = array(
					'EntityName'=>'PRODUCT_CATEGORY',
					'Fields'=>'*',
					'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$oomi_product_category->RecordId]),
					'Logic'=>'1',
					'PageNo'=>1,
					'PageSize'=>'1',
				);
				$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
				if (!$resp2 || $resp2->Error->ErrorCode != 200) {
					continue;
				}
				$oomi_product_category = $resp2->Records[0];
				$term_id=false;
				if(!($term_id = $wpdb->get_var($wpdb->prepare('SELECT term_id FROM wp_termmeta WHERE meta_key=\'OOMI_PRODUCTCategory_RecordId\' AND meta_value=%d',$oomi_product_category->RecordId)))) {
					if ($oomi_product_category->Deleted!='Y' && $oomi_product_category->Active=='Y') {
						$term_id = wp_insert_term($oomi_product_category->Description,'product_cat',array('description'=>$oomi_product_category->Description));
						if (is_wp_error($term_id)) {
							$insert_failed_arr[] = 'ProductCategory: '.$oomi_product_category->Description. ' (RecordId: '.$oomi_product_category->RecordId.') - ' . $term_id->get_error_message();
							$term_id=false;
						} else {
							$term_id = $term_id['term_id'];
						}
					}
				} else {
					if ($oomi_product_category->Deleted!='Y' && $oomi_product_category->Active=='Y') {
						$term_id = wp_update_term($term_id, 'product_cat',array('description'=>$oomi_product_category->Description));
						if (is_wp_error($term_id)) {
							$update_failed_arr[] = 'ProductCategory: '.$oomi_product_category->Description. ' (RecordId: '.$oomi_product_category->RecordId.') - ' . $term_id->get_error_message();
							$term_id=false;
						} else {
							$term_id = $term_id['term_id'];
						}
					} else {
						wp_delete_term($term_id,'product_cat');
						$term_id=false;
					}
				}
				if ($term_id) {
					update_term_meta($term_id, 'OOMI_last_sync', $now);
					update_term_meta($term_id, 'OOMI_PRODUCTCategory_RecordId', $oomi_product_category->RecordId);
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now);
	}
	private function syncOomiProductsSubCategories() {
		if (!self::can_thesync_cronjob_run()) return;
		$this->syncOomiProductsSubCategoriesRun('ProductsSubCategoriesModified', 'DateModified');
		$this->syncOomiProductsSubCategoriesRun('ProductsSubCategoriesCreated', 'DateCreated');
	}
	private function syncOomiProductsSubCategoriesRun($identifier, $DateType) {
		if (get_option('ioh_OOMI_ProductsCategoriesCreated_last_PageNo')!=1 || get_option('ioh_OOMI_ProductsCategoriesModified_last_PageNo')!=1) return; //if there is ProductsCategories pending sync, wait for it to finish
		global $wpdb;
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		if ($last_sync_started_at == '1970-01-01 00:00:00' && $DateType=='DateModified') {
			$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, false, $insert_failed_arr, $update_failed_arr, $now);
			return;
		}
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'PRODUCT_SUB_CATEGORY',
						'DateType'=>$DateType,
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'PRODUCT_SUB_CATEGORY',
				'DateType'=>$DateType,
				'FromDate'=>$last_sync_started_at,
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_product_subcategory) {
				$fields = array(
					'EntityName'=>'PRODUCT_SUB_CATEGORY',
					'Fields'=>'*',
					'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$oomi_product_subcategory->RecordId]),
					'Logic'=>'1',
					'PageNo'=>1,
					'PageSize'=>'1',
				);
				$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
				if (!$resp2 || $resp2->Error->ErrorCode != 200) {
					continue;
				}
				$oomi_product_subcategory = $resp2->Records[0];
				$term_id=false;
				if(!($term_id = $wpdb->get_var($wpdb->prepare('SELECT term_id FROM wp_termmeta WHERE meta_key=\'OOMI_PRODUCTSubCategory_RecordId\' AND meta_value=%d',$oomi_product_subcategory->RecordId)))) {
					if ($oomi_product_subcategory->Deleted!='Y' && $oomi_product_subcategory->Active=='Y') {
						if(!($parent_term_id = $wpdb->get_var($wpdb->prepare('SELECT term_id FROM wp_termmeta WHERE meta_key=\'OOMI_PRODUCTCategory_RecordId\' AND meta_value=%d',$oomi_product_subcategory->Category)))) $parent_term_id = 0;
						$term_id = wp_insert_term($oomi_product_subcategory->Description,'product_cat',array('description'=>$oomi_product_subcategory->Description, 'parent'=>$parent_term_id));
						if (is_wp_error($term_id)) {
							$insert_failed_arr[] = 'ProductSubCategory: '.$oomi_product_subcategory->Description. ' (RecordId: '.$oomi_product_subcategory->RecordId.') - ' . $term_id->get_error_message();
							$term_id=false;
						} else {
							$term_id = $term_id['term_id'];
						}
					}
				} else {
					if ($oomi_product_subcategory->Deleted!='Y' && $oomi_product_subcategory->Active=='Y') {
						if(!($parent_term_id = $wpdb->get_var($wpdb->prepare('SELECT term_id FROM wp_termmeta WHERE meta_key=\'OOMI_PRODUCTCategory_RecordId\' AND meta_value=%d',$oomi_product_subcategory->Category)))) $parent_term_id = 0;
						$term_id = wp_update_term($term_id, 'product_cat',array('description'=>$oomi_product_subcategory->Description, 'parent'=>$parent_term_id));
						if (is_wp_error($term_id)) {
							$update_failed_arr[] = 'ProductSubCategory: '.$oomi_product_subcategory->Description. ' (RecordId: '.$oomi_product_subcategory->RecordId.') - ' . $term_id->get_error_message();
							$term_id=false;
						} else {
							$term_id = $term_id['term_id'];
						}
					} else {
						wp_delete_term($term_id,'product_cat');
						$term_id=false;
					}
				}
				if ($term_id) {
					update_term_meta($term_id, 'OOMI_last_sync', $now);
					update_term_meta($term_id, 'OOMI_PRODUCTSubCategory_RecordId', $oomi_product_subcategory->RecordId);
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now);
	}
	private function syncOomiProductsPricing() {
		if (!self::can_thesync_cronjob_run()) return;
		$this->syncOomiProductsPricingRun('ProductsPricingModified', 'DateModified');
		$this->syncOomiProductsPricingRun('ProductsPricingCreated', 'DateCreated');
	}
	private function syncOomiProductsPricingRun($identifier, $DateType) {
		if (get_option('ioh_OOMI_ProductsCreated_last_PageNo')!=1 || get_option('ioh_OOMI_ProductsModified_last_PageNo')!=1) return; 
		global $wpdb;
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		if ($last_sync_started_at == '1970-01-01 00:00:00' && $DateType=='DateModified') {
			$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, false, $insert_failed_arr, $update_failed_arr, $now);
			return;
		}
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'PRODUCT_PRICING',
						'DateType'=>$DateType,
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'PRODUCT_PRICING',
				'DateType'=>$DateType,
				'FromDate'=>$last_sync_started_at,
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_product_pricing) {
				$fields = array(
					'EntityName'=>'PRODUCT_PRICING',
					'Fields'=>'*',
					'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$oomi_product_pricing->RecordId]),
					'Logic'=>'1',
					'PageNo'=>1,
					'PageSize'=>'1',
				);
				$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
				if (!$resp2 || $resp2->Error->ErrorCode != 200) {
					continue;
				}
				$oomi_product_pricing = $resp2->Records[0];
				if (!($product_post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_PRODUCT_RecordId\' AND meta_value=%d',$oomi_product_pricing->Product)))) {
					continue; //if no product assoc - skip it
				}
				if (!($product_pricing = get_post_meta($product_post_id, 'OOMI_PRODUCT_PRICING', true))) $product_pricing = array();
				if ($oomi_product_pricing->Deleted!='Y') {
					$VatPercentage = 0;
					$fields = array(
						'EntityName'=>'VAT_RATE',
						'Fields'=>'Percentage,Deleted',
						'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$oomi_product_pricing->VatRate]),
						'Logic'=>'1',
						'PageNo'=>1,
						'PageSize'=>'20',
					);
					$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
					if (!$resp2 || ($resp2->Error->ErrorCode != 200 && $resp2->Error->ErrorCode != 700)) {
						continue;
					}
					if ($resp2->Records && $resp2->Records[0]->Deleted!='Y') {
						$VatPercentage = $resp2->Records[0]->Percentage;
					}
					$product_pricing[$oomi_product_pricing->RecordId]=array($oomi_product_pricing->Price,$oomi_product_pricing->VatAmount,$oomi_product_pricing->ShortDescription,$oomi_product_pricing->PriceTypeName,$oomi_product_pricing->VatRateName,$oomi_product_pricing->PriceType,$oomi_product_pricing->VatRate,$VatPercentage);
				} else {
					if (array_key_exists($oomi_product_pricing->RecordId, $product_pricing)) unset($product_pricing[$oomi_product_pricing->RecordId]);
				}
				update_post_meta($product_post_id, 'OOMI_PRODUCT_PRICING', $product_pricing);
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now);
	}
	private function syncOomiProducts() {
		if (!self::can_thesync_cronjob_run()) return;
		$this->syncOomiProductsRun('ProductsModified', 'DateModified');
		$this->syncOomiProductsRun('ProductsCreated', 'DateCreated');
	}
	private function syncOomiProductsRun($identifier, $DateType) {
		if (get_option('ioh_OOMI_ProductsCategoriesCreated_last_PageNo')!=1 || get_option('ioh_OOMI_ProductsCategoriesModified_last_PageNo')!=1 || get_option('ioh_OOMI_ProductsSubCategoriesCreated_last_PageNo')!=1 || get_option('ioh_OOMI_ProductsSubCategoriesModified_last_PageNo')!=1) return; //if there is ProductsCategories pending sync, wait for it to finish
		global $wpdb;
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		if ($last_sync_started_at == '1970-01-01 00:00:00' && $DateType=='DateModified') {
			$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, false, $insert_failed_arr, $update_failed_arr, $now);
			return;
		}
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'PRODUCT',
						'DateType'=>$DateType,
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'PRODUCT',
				'DateType'=>$DateType,
				'FromDate'=>$last_sync_started_at,
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_product) {
				$fields = array(
					'EntityName'=>'PRODUCT',
					'Fields'=>'*',
					'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$oomi_product->RecordId]),
					'Logic'=>'1',
					'PageNo'=>1,
					'PageSize'=>'1',
				);
				$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
				if (!$resp2 || $resp2->Error->ErrorCode != 200) {
					continue;
				}
				$oomi_product = $resp2->Records[0];
				$product_post_id=false;
				if ($oomi_product->Deleted!='Y') {
					$DateModified = $oomi_product->DateModified ? DateTime::createFromFormat('d/m/Y H:i:s', $oomi_product->DateModified)->format('Y-m-d H:i:s') : $now;
					if (!($product_post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_PRODUCT_RecordId\' AND meta_value=%d',$oomi_product->RecordId)))) {
						$DateCreated = $oomi_product->DateCreatedOn ? DateTime::createFromFormat('d/m/Y H:i:s', $oomi_product->DateCreatedOn)->format('Y-m-d H:i:s') : $now;
						$product_post_id = wp_insert_post(array(
							'post_author'=>4, //stoycho_admin
							'post_date'=>$DateCreated,
							'post_date_gmt'=>$DateCreated,
							'post_title'=>wp_strip_all_tags($oomi_product->ProductName),
							'post_content'=>$oomi_product->PromotionalRemarks,
							'post_excerpt'=>$oomi_product->Remarks,
							'post_status'=>$oomi_product->Active=='Y' && $oomi_product->ShowOnWeb=='Y' ? 'publish' : 'pending',
							'post_modified'   => $DateModified,
							'post_modified_gmt' => $DateModified,
							'post_type' => 'product'
						), true);
						if (is_wp_error($product_post_id)) {
							$insert_failed_arr[]= 'ProductName: '.$oomi_product->ProductName. ' (RecordId: '.$oomi_product->RecordId.') - ' . $product_post_id->get_error_message();
							$product_post_id=false;
						} else {
							wp_update_post(array(
								'ID'=>$product_post_id,
								'post_name'   => wp_unique_post_slug(sanitize_title($oomi_product->ProductName), $product_post_id,$oomi_product->Active=='Y' && $oomi_product->ShowOnWeb=='Y' ? 'publish' : 'pending','product',0)
							));
						}
					} else {
						$product_post_id = wp_update_post(array(
							'ID'=>$product_post_id,
							'post_title'=>wp_strip_all_tags($oomi_product->ProductName),
							'post_content'=>$oomi_product->PromotionalRemarks,
							'post_excerpt'=>$oomi_product->Remarks,
							'post_status'=>$oomi_product->Active=='Y' && $oomi_product->ShowOnWeb=='Y' ? 'publish' : 'pending',
							'post_name'   => wp_unique_post_slug(sanitize_title($oomi_product->ProductName), $product_post_id,$oomi_product->Active=='Y' && $oomi_product->ShowOnWeb=='Y' ? 'publish' : 'pending','product',0),
							'post_modified'   => $DateModified,
							'post_modified_gmt' => $DateModified,
							'post_type'   => 'product'
						), true);
						if (is_wp_error($product_post_id)) {
							$update_failed_arr[]= 'ProductName: '.$oomi_product->ProductName. ' (RecordId: '.$oomi_product->RecordId.') - ' . $product_post_id->get_error_message();
							$product_post_id=false;
						}
					}
				} else {
					wp_delete_post($product_post_id, true);
					continue;
				}
				if ($product_post_id) {
					update_post_meta($product_post_id, 'OOMI_last_sync', $now);
					update_post_meta($product_post_id, 'OOMI_PRODUCT_RecordId', $oomi_product->RecordId);
					$product_pricing = array();
					$fields = array(
						'EntityName'=>'PRODUCT_PRICING',
						'Fields'=>'Deleted,Price,VatAmount,ShortDescription,PriceTypeName,VatRateName,PriceType,VatRate',
						'Criterias'=>array((object)["Field"=>"Product","Operator"=>"3","Rank"=>"1","Value"=>$oomi_product->RecordId]),
						'Logic'=>'1',
						'PageNo'=>1,
						'PageSize'=>'20',
					);
					$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
					if (!$resp2 || ($resp2->Error->ErrorCode != 200 && $resp2->Error->ErrorCode != 700)) {
						continue;
					}
					foreach ($resp2->Records as $oomi_product_pricing) {
						if ($oomi_product_pricing->Deleted!='Y') {
							$VatPercentage = 0;
							$fields = array(
								'EntityName'=>'VAT_RATE',
								'Fields'=>'Percentage,Deleted',
								'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$oomi_product_pricing->VatRate]),
								'Logic'=>'1',
								'PageNo'=>1,
								'PageSize'=>'20',
							);
							$resp3=OOMI::OomiRunAPI('GetEntity', $fields);
							if (!$resp3 || ($resp3->Error->ErrorCode != 200 && $resp3->Error->ErrorCode != 700)) {
								continue;
							}
							if ($resp3->Records && $resp3->Records[0]->Deleted!='Y') {
								$VatPercentage = $resp3->Records[0]->Percentage;
							}
							$product_pricing[$oomi_product_pricing->RecordId]=array($oomi_product_pricing->Price,$oomi_product_pricing->VatAmount,$oomi_product_pricing->ShortDescription,$oomi_product_pricing->PriceTypeName,$oomi_product_pricing->VatRateName,$oomi_product_pricing->PriceType,$oomi_product_pricing->VatRate,$VatPercentage);
						}
					}
					update_post_meta($product_post_id, 'OOMI_PRODUCT_PRICING', $product_pricing);
					
					update_post_meta($product_post_id, '_regular_price', $oomi_product->CostPrice);
					update_post_meta($product_post_id, '_price', $oomi_product->CostPrice);
					update_post_meta($product_post_id, '_sku', $oomi_product->ProductId);
					update_post_meta($product_post_id, '_manage_stock', 'yes');
					update_post_meta($product_post_id, '_stock', $oomi_product->QuantityInHand);
					update_post_meta($product_post_id, '_stock_status', $oomi_product->OutOfStock!='Y' ? 'instock' : 'outofstock');
					update_post_meta($product_post_id, '_weight', $oomi_product->Weight);
					if ($oomi_product->VatRate && ($tax_rate_class = $wpdb->get_var('SELECT tax_rate_class FROM wp_woocommerce_tax_rates WHERE OOMI_VAT_RATE_RecordId='.$oomi_product->VatRate))) {
						update_post_meta($product_post_id, '_tax_status', 'taxable');
						update_post_meta($product_post_id, '_tax_class', $tax_rate_class);
					} else {
						delete_post_meta($product_post_id, '_tax_status');
						delete_post_meta($product_post_id, '_tax_class');
					}
					$product_attributes = $terms = array();$position=1;
					if ($oomi_product->ProductType && $oomi_product->ProductTypeName) {
						update_post_meta($product_post_id, 'OOMI_PRODUCT_ProductType', $oomi_product->ProductType);
						$product_attributes['type']=array('name'=>'Type','value'=>$oomi_product->ProductTypeName,'position'=>$position,'is_visible'=>1,'is_variation'=>0,'is_taxonomy'=>0);
						$position++;
					}
					if ($oomi_product->ProductColour && $oomi_product->ProductColourName) {
						update_post_meta($product_post_id, 'OOMI_PRODUCT_ProductColour', $oomi_product->ProductColour);
						$product_attributes['colour']=array('name'=>'Colour','value'=>$oomi_product->ProductColourName,'position'=>$position,'is_visible'=>1,'is_variation'=>0,'is_taxonomy'=>0);
						$position++;
					}
					if ($oomi_product->ProductSize && $oomi_product->ProductSizeName) {
						update_post_meta($product_post_id, 'OOMI_PRODUCT_ProductSize', $oomi_product->ProductSize);
						$product_attributes['size']=array('name'=>'Size','value'=>$oomi_product->ProductSizeName,'position'=>$position,'is_visible'=>1,'is_variation'=>0,'is_taxonomy'=>0);
					}
					update_post_meta($product_post_id, '_product_attributes', $product_attributes);
					if($oomi_product->ProductCategory && ($term_slug = $wpdb->get_var($wpdb->prepare('SELECT t.slug FROM wp_termmeta tm JOIN wp_terms t ON t.term_id=tm.term_id WHERE tm.meta_key=\'OOMI_PRODUCTCategory_RecordId\' AND tm.meta_value=%d',$oomi_product->ProductCategory)))) $terms[] = $term_slug;
					if($oomi_product->ProductSubCategory && ($term_slug = $wpdb->get_var($wpdb->prepare('SELECT t.slug FROM wp_termmeta tm JOIN wp_terms t ON t.term_id=tm.term_id WHERE tm.meta_key=\'OOMI_PRODUCTSubCategory_RecordId\' AND tm.meta_value=%d',$oomi_product->ProductSubCategory)))) $terms[] = $term_slug;
					$ret=wp_set_object_terms($product_post_id, $terms, 'product_cat');
					if (is_wp_error($ret)) {
						$update_failed_arr[]= 'ProductName: '.$oomi_product->ProductName. ' (RecordId: '.$oomi_product->RecordId.', product_post_id: '.$product_post_id.'). Product categories could not be set - ' . $ret->get_error_message();
					}
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now);
	}
	
	private function syncOomiDeleteDiscountCodesNoLongerInOOMI() {
		global $wpdb;
		$identifier = 'DiscountCodesDeleted';
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'DISCOUNT_CODE',
						'DateType'=>'DateDeleted',
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'DISCOUNT_CODE',
				'DateType'=>'DateDeleted',
				'FromDate'=>$last_sync_started_at != '1970-01-01 00:00:00' ? $last_sync_started_at : date('Y-m-d H:i:s', strtotime('-20 mins')),
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_item) {
				if (!($post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_DISCOUNT_CODE_RecordId\' AND meta_value=%d',$oomi_item->RecordId)))) {
					continue;
				}
				if (!wp_delete_post($post_id, true)) {
					$delete_failed_arr[] = 'post_id: '.$post_id.', RecordId:'.$oomi_item->RecordId;
				} else {
					//clear the meta of the events that use this venue
					$wpdb->query($wpdb->prepare('DELETE FROM wp_postmeta WHERE meta_key=\'_EventVenueID\' AND meta_value=%d',$post_id));
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now, $delete_failed_arr);
	}
	private function syncOomiDiscountCodes() {
		$this->syncOomiDiscountCodesRun('DiscountCodesModified', 'DateModified');
		$this->syncOomiDiscountCodesRun('DiscountCodesCreated', 'DateCreated');
	}
	private function syncOomiDiscountCodesRun($identifier, $DateType) {
		global $wpdb;
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		if ($last_sync_started_at == '1970-01-01 00:00:00' && $DateType=='DateModified') {
			$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, false, $insert_failed_arr, $update_failed_arr, $now);
			return;
		}
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'DISCOUNT_CODE',
						'DateType'=>$DateType,
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'DISCOUNT_CODE',
				'DateType'=>$DateType,
				'FromDate'=>$last_sync_started_at,
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_discount_code) {
				$fields = array(
					'EntityName'=>'DISCOUNT_CODE',
					'Fields'=>'*',
					'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$oomi_discount_code->RecordId]),
					'Logic'=>'1',
					'PageNo'=>1,
					'PageSize'=>'1',
				);
				$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
				if (!$resp2 || $resp2->Error->ErrorCode != 200) {
					continue;
				}
				$oomi_discount_code = $resp2->Records[0];
				$DateModified = $oomi_discount_code->DateModified ? DateTime::createFromFormat('d/m/Y H:i:s', $oomi_discount_code->DateModified)->format('Y-m-d H:i:s') : $now;
				if (!($discount_code_post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_DISCOUNT_CODE_RecordId\' AND meta_value=%d',$oomi_discount_code->RecordId)))) {
					if ($oomi_discount_code->Module=='Membership') {
						continue;
					}
					$DateCreated = $oomi_discount_code->DateCreatedOn ? DateTime::createFromFormat('d/m/Y H:i:s', $oomi_discount_code->DateCreatedOn)->format('Y-m-d H:i:s') : $now;
					$discount_code_post_id = wp_insert_post(array(
						'post_author'=>4, //stoycho_admin
						'post_date'=>$DateCreated,
						'post_date_gmt'=>$DateCreated,
						'post_content'=>'',
						'post_title'=>wp_strip_all_tags($oomi_discount_code->Description),
						'post_excerpt'=>'',
						'post_status'=>$oomi_discount_code->Active=='Y' ? 'publish' : 'pending',
						'post_modified'   => $DateModified,
						'post_modified_gmt' => $DateModified,
						'post_type' => 'shop_coupon'
					), true);
					if (is_wp_error($discount_code_post_id)) {
						$insert_failed_arr[]= 'DiscountCodeName: '.$oomi_discount_code->Description. ' (RecordId: '.$oomi_discount_code->RecordId.') - ' . $discount_code_post_id->get_error_message();
						$discount_code_post_id=false;
					} else {
						wp_update_post(array(
							'ID'=>$discount_code_post_id,
							'post_name'   => wp_unique_post_slug(sanitize_title($oomi_discount_code->Description), $discount_code_post_id,$oomi_discount_code->Active=='Y' ? 'publish' : 'pending','shop_coupon',0)
						));
					}
				} else {
					if ($oomi_discount_code->Module=='Membership') {
						//it was changed from other type to 'Membership', delete it.
						if (!wp_delete_post($discount_code_post_id, true)) {
							$insert_failed_arr[] = 'deletion failed of discount_code_post_id: '.$discount_code_post_id.', RecordId:'.$oomi_discount_code->RecordId;
						} else {
							//clear the meta of the events that use this venue
							$wpdb->query($wpdb->prepare('DELETE FROM wp_postmeta WHERE meta_key=\'_EventVenueID\' AND meta_value=%d',$discount_code_post_id));
						}
						continue;
					}
					$discount_code_post_id = wp_update_post(array(
						'ID'=>$discount_code_post_id,
						'post_content'=>'',
						'post_title'=>wp_strip_all_tags($oomi_discount_code->Description),
						'post_excerpt'=>'',
						'post_status'=>$oomi_discount_code->Active=='Y' ? 'publish' : 'pending',
						'post_name'   => wp_unique_post_slug(sanitize_title($oomi_discount_code->Description), $discount_code_post_id,$oomi_discount_code->Active=='Y' ? 'publish' : 'pending','shop_coupon',0),
						'post_modified'   => $DateModified,
						'post_modified_gmt' => $DateModified,
						'post_type'   => 'shop_coupon'
					), true);
					if (is_wp_error($discount_code_post_id)) {
						$update_failed_arr[]= 'DiscountCodeName: '.$oomi_discount_code->Description. ' (RecordId: '.$oomi_discount_code->RecordId.') - ' . $discount_code_post_id->get_error_message();
						$discount_code_post_id=false;
					}
				}
				if ($discount_code_post_id) {
					update_post_meta($discount_code_post_id, 'OOMI_last_sync', $now);
					update_post_meta($discount_code_post_id, 'OOMI_DISCOUNT_CODE_RecordId', $oomi_discount_code->RecordId);
					update_post_meta($discount_code_post_id, 'individual_use', 'yes');
					foreach (array('discount_type','coupon_amount','expiry_date','usage_limit','usage_count') as $meta_key) {
						switch($meta_key) {
							case 'discount_type':
								if ($oomi_discount_code->DiscountInPercentage=='Y') {
									$value = 'percent';
								} else {
									$value = 'fixed_cart'; //or fixed_product ?
								}
							break;
							case 'coupon_amount':
								$value =$oomi_discount_code->DiscountInPercentage=='Y' ? $oomi_discount_code->DiscountPercentage : $oomi_discount_code->DiscountAmount;
							break;
							case 'expiry_date':
								$value = str_replace('.000', '', $oomi_discount_code->ExpiryDate);
								update_post_meta($discount_code_post_id, 'date_expires', strtotime($value));
							break;
							case 'usage_limit':
								$value = (int) $oomi_discount_code->UsageLimit;
							break;
							case 'usage_count':
								$value = (int) $oomi_discount_code->NumberOfUsage;
							break;
						}
						update_post_meta($discount_code_post_id, $meta_key, $value);
					}
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now);
	}
	
	private function syncOomiDeleteEventsRatesNoLongerInOOMI() {
		global $wpdb;
		$identifier = 'Events_RatesDeleted';
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'EVENT_RATE',
						'DateType'=>'DateDeleted',
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'EVENT_RATE',
				'DateType'=>'DateDeleted',
				'FromDate'=>$last_sync_started_at != '1970-01-01 00:00:00' ? $last_sync_started_at : date('Y-m-d H:i:s', strtotime('-20 mins')),
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_item) {
				if (!($post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_EVENT_Rate_RecordId\' AND meta_value=%d',$oomi_item->RecordId)))) {
					continue;
				}
				if (!wp_delete_post($post_id, true)) {
					$delete_failed_arr[] = 'post_id: '.$post_id.', RecordId:'.$oomi_item->RecordId;
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now, $delete_failed_arr);
	}
	private function syncOomiEventsRates() {
		$this->syncOomiEventsRatesRun('Events_RatesModified', 'DateModified');
		$this->syncOomiEventsRatesRun('Events_RatesCreated', 'DateCreated');
	}
	private function syncOomiEventsRatesRun($identifier, $DateType) {
		if (get_option('ioh_OOMI_EventsCreated_last_PageNo')!=1 || get_option('ioh_OOMI_EventsModified_last_PageNo')!=1) return; //if there is Events pending sync, wait for it to finish
		global $wpdb;
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		if ($last_sync_started_at == '1970-01-01 00:00:00' && $DateType=='DateModified') {
			$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, false, $insert_failed_arr, $update_failed_arr, $now);
			return;
		}
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'EVENT_RATE',
						'DateType'=>$DateType,
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'EVENT_RATE',
				'DateType'=>$DateType,
				'FromDate'=>$last_sync_started_at,
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_event_rate) {
				$fields = array(
					'EntityName'=>'EVENT_RATE',
					'Fields'=>'*',
					'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$oomi_event_rate->RecordId]),
					'Logic'=>'1',
					'PageNo'=>1,
					'PageSize'=>'1',
				);
				$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
				if (!$resp2 || $resp2->Error->ErrorCode != 200) {
					continue;
				}
				$oomi_event_rate = $resp2->Records[0];
				if (!($event_post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_EVENT_RecordId\' AND meta_value=%d',$oomi_event_rate->Event)))) {
					continue; //if no event assoc - skip it
				}
				$event_rate_post_id=false;
				$event_post = get_post($event_post_id);
				$DateModified = $oomi_event_rate->DateModified ? DateTime::createFromFormat('d/m/Y H:i:s', $oomi_event_rate->DateModified)->format('Y-m-d H:i:s') : $now;
				if (!($event_rate_post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_EVENT_Rate_RecordId\' AND meta_value=%d',$oomi_event_rate->RecordId)))) {
					$DateCreated = $oomi_event_rate->DateCreatedOn ? DateTime::createFromFormat('d/m/Y H:i:s', $oomi_event_rate->DateCreatedOn)->format('Y-m-d H:i:s') : $now;
					$event_rate_post_id = wp_insert_post(array(
						'post_author'=>4, //stoycho_admin
						'post_date'=>$DateCreated,
						'post_date_gmt'=>$DateCreated,
						'post_content'=>'',
						'post_title'=>wp_strip_all_tags($oomi_event_rate->ShortDescription.' for '.$event_post->post_title),
						'post_excerpt'=>'',
						'post_status'=>'publish',
						'post_modified'   => $DateModified,
						'post_modified_gmt' => $DateModified,
						'post_type' => 'product'
					), true);
					if (is_wp_error($event_rate_post_id)) {
						$insert_failed_arr[]= 'EventRateName: '.$oomi_event_rate->ShortDescription.' for '.$event_post->post_title. ' (RecordId: '.$oomi_event_rate->RecordId.') - ' . $event_rate_post_id->get_error_message();
						$event_rate_post_id=false;
					} else {
						wp_update_post(array(
							'ID'=>$event_rate_post_id,
							'post_name'   => wp_unique_post_slug(sanitize_title($oomi_event_rate->ShortDescription.' for '.$event_post->post_title), $event_rate_post_id,'publish','product',0)
						));
					}
				} else {
					$event_rate_post_id = wp_update_post(array(
						'ID'=>$event_rate_post_id,
						'post_content'=>'',
						'post_title'=>wp_strip_all_tags($oomi_event_rate->ShortDescription.' for '.$event_post->post_title),
						'post_excerpt'=>'',
						'post_status'=>'publish',
						'post_name'   => wp_unique_post_slug(sanitize_title($oomi_event_rate->ShortDescription.' for '.$event_post->post_title), $event_rate_post_id,'publish','product',0),
						'post_modified'   => $DateModified,
						'post_modified_gmt' => $DateModified,
						'post_type'   => 'product'
					), true);
					if (is_wp_error($event_rate_post_id)) {
						$update_failed_arr[]= 'EventRateName: '.$oomi_event_rate->ShortDescription.' for '.$event_post->post_title. ' (RecordId: '.$oomi_event_rate->RecordId.') - ' . $event_rate_post_id->get_error_message();
						$event_rate_post_id=false;
					}
				}
				if ($event_rate_post_id) {
					update_post_meta($event_rate_post_id, 'OOMI_last_sync', $now);
					update_post_meta($event_rate_post_id, 'OOMI_EVENT_Rate_RecordId', $oomi_event_rate->RecordId);
					update_post_meta($event_rate_post_id, 'OOMI_EVENT_Rate_MEMBER_Category_RecordId', $oomi_event_rate->MemberCategory);
					update_post_meta($event_rate_post_id, 'OOMI_EVENT_Rate_DelegateType_RecordId', $oomi_event_rate->DelegateType);
					update_post_meta($event_rate_post_id, 'OOMI_EVENT_Rate_DelegateType_Name', $oomi_event_rate->DelegateTypeName);
					update_post_meta($event_rate_post_id, 'OOMI_EVENT_Rate_RateTypeName', $oomi_event_rate->RateTypeName);
					update_post_meta($event_rate_post_id, 'OOMI_EVENT_Rate_RateType_RecordId', $oomi_event_rate->RateType);
					update_post_meta($event_rate_post_id, '_tribe_wooticket_for_event', $event_post_id);
					update_post_meta($event_rate_post_id, '_regular_price', $oomi_event_rate->RateAmount);
					update_post_meta($event_rate_post_id, '_price', $oomi_event_rate->RateAmount);
					if (!in_array($oomi_event_rate->RateAmount, get_post_meta($event_post_id, '_EventCost'))) {
						add_post_meta($event_post_id, '_EventCost', $oomi_event_rate->RateAmount);
					}
					update_post_meta($event_rate_post_id, '_global_stock_mode', 'global');
					update_post_meta($event_rate_post_id, '_global_stock_cap', 0);
					$SeatsAvailable = get_post_meta($event_post_id, '_tribe_ticket_global_stock_level', true);
					if ($SeatsAvailable>0) update_post_meta($event_rate_post_id, '_stock_status', 'instock');
					update_post_meta($event_rate_post_id, '_stock', $SeatsAvailable);
					update_post_meta($event_rate_post_id, '_manage_stock', 'yes');
					if (isset(self::$event_reg_additional_attendee_fields[$oomi_event_rate->RateTypeName])) {
						update_post_meta($event_rate_post_id, '_tribe_tickets_meta_enabled', 1);
						update_post_meta($event_rate_post_id, '_tribe_tickets_meta', self::$event_reg_additional_attendee_fields[$oomi_event_rate->RateTypeName]);
					} else {
						update_post_meta($event_rate_post_id, '_tribe_tickets_meta_enabled', 0);
						update_post_meta($event_rate_post_id, '_tribe_tickets_meta', array());
					}
					if ($oomi_event_rate->VatApplicable=='Y' && $oomi_event_rate->VatInclusive!='Y' && $oomi_event_rate->VatRate && ($tax_rate_class = $wpdb->get_var('SELECT tax_rate_class FROM wp_woocommerce_tax_rates WHERE OOMI_VAT_RATE_RecordId='.$oomi_event_rate->VatRate))) {
						update_post_meta($event_rate_post_id, '_tax_status', 'taxable');
						update_post_meta($event_rate_post_id, '_tax_class', $tax_rate_class);
					} else {
						delete_post_meta($event_rate_post_id, '_tax_status');
						delete_post_meta($event_rate_post_id, '_tax_class');
					}
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now);
	}
	private function syncOomiDeleteEventsVenuesNoLongerInOOMI() {
		global $wpdb;
		$identifier = 'Events_VenuesDeleted';
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'ACCOUNT',
						'DateType'=>'DateDeleted',
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'ACCOUNT',
				'DateType'=>'DateDeleted',
				'FromDate'=>$last_sync_started_at != '1970-01-01 00:00:00' ? $last_sync_started_at : date('Y-m-d H:i:s', strtotime('-20 mins')),
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_item) {
				if (!($post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_EVENT_Venue_RecordId\' AND meta_value=%d',$oomi_item->RecordId)))) {
					continue;
				}
				if (!wp_delete_post($post_id, true)) {
					$delete_failed_arr[] = 'post_id: '.$post_id.', RecordId:'.$oomi_item->RecordId;
				} else {
					//clear the meta of the events that use this venue
					$wpdb->query($wpdb->prepare('DELETE FROM wp_postmeta WHERE meta_key=\'_EventVenueID\' AND meta_value=%d',$post_id));
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now, $delete_failed_arr);
	}
	private function syncOomiEventsVenues() {
		$this->syncOomiEventsVenuesRun('Events_VenuesModified', 'DateModified');
		$this->syncOomiEventsVenuesRun('Events_VenuesCreated', 'DateCreated');
	}
	private function syncOomiEventsVenuesRun($identifier, $DateType) {
		if (get_option('ioh_OOMI_EventsCreated_last_PageNo')!=1 || get_option('ioh_OOMI_EventsModified_last_PageNo')!=1) return; //if there is Events pending sync, wait for it to finish
		global $wpdb;
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		if ($last_sync_started_at == '1970-01-01 00:00:00' && $DateType=='DateModified') {
			$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, false, $insert_failed_arr, $update_failed_arr, $now);
			return;
		}
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'ACCOUNT',
						'DateType'=>$DateType,
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'ACCOUNT',
				'DateType'=>$DateType,
				'FromDate'=>$last_sync_started_at,
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_event_venue) {
				$fields = array(
					'EntityName'=>'ACCOUNT',
					'Fields'=>'*',
					'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$oomi_event_venue->RecordId]),
					'Logic'=>'1',
					'PageNo'=>1,
					'PageSize'=>'1',
				);
				$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
				if (!$resp2 || $resp2->Error->ErrorCode != 200) {
					continue;
				}
				$oomi_event_venue = $resp2->Records[0];
				$there_are_still_records2 = true;$PageNo_2=1;$this_venue_event_post_ids = array();
				while ($there_are_still_records2) {
					$fields = array(
						'EntityName'=>'EVENT',
						'Fields'=>'RecordId',
						'Criterias'=>array((object)["Field"=>"Venue","Operator"=>"3","Rank"=>"1","Value"=>$oomi_event_venue->RecordId]),
						'Logic'=>'1',
						'PageNo'=>$PageNo_2,
						'PageSize'=>'20',
					);
					$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
					if (!$resp2 || ($resp2->Error->ErrorCode != 200 && $resp2->Error->ErrorCode != 700)) {
						continue;
					}
					if ($resp2->Details->TotalPages <= $PageNo_2) {
						$there_are_still_records2 = false;
					}
					$PageNo_2++;
					foreach ($resp2->Records as $oomi_event) {
						if (($event_post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_EVENT_RecordId\' AND meta_value=%d',$oomi_event->RecordId)))) $this_venue_event_post_ids[]=$event_post_id;
					}
				}
				if (!$this_venue_event_post_ids) {
					continue; //skip if this venue has no events
				}
				$venue_post_id=false;
				if ($oomi_event_venue->Deleted!='Y') {
					$DateModified = $oomi_event_venue->DateModified ? DateTime::createFromFormat('d/m/Y H:i:s', $oomi_event_venue->DateModified)->format('Y-m-d H:i:s') : $now;
					if (!($venue_post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_EVENT_Venue_RecordId\' AND meta_value=%d',$oomi_event_venue->RecordId)))) {
						$DateCreated = $oomi_event_venue->DateCreated ? DateTime::createFromFormat('d/m/Y H:i:s', $oomi_event_venue->DateCreated)->format('Y-m-d H:i:s') : $now;
						$venue_post_id = wp_insert_post(array(
							'post_author'=>4, //stoycho_admin
							'post_date'=>$DateCreated,
							'post_date_gmt'=>$DateCreated,
							'post_content'=>'',
							'post_title'=>wp_strip_all_tags($oomi_event_venue->AccountFullName),
							'post_excerpt'=>'',
							'post_status'=>'publish',
							'post_modified'   => $DateModified,
							'post_modified_gmt' => $DateModified,
							'post_type' => 'tribe_venue'
						), true);
						if (is_wp_error($venue_post_id)) {
							$insert_failed_arr[]= 'VenueName: '.$oomi_event_venue->AccountFullName. ' (RecordId: '.$oomi_event_venue->RecordId.') - ' . $venue_post_id->get_error_message();
							$venue_post_id=false;
						} else {
							wp_update_post(array(
								'ID'=>$venue_post_id,
								'post_name'   => wp_unique_post_slug(sanitize_title($oomi_event_venue->AccountFullName), $venue_post_id,'publish','tribe_venue',0)
							));
						}
					} else {
						$venue_post_id = wp_update_post(array(
							'ID'=>$venue_post_id,
							'post_content'=>'',
							'post_title'=>wp_strip_all_tags($oomi_event_venue->AccountFullName),
							'post_excerpt'=>'',
							'post_status'=>'publish',
							'post_name'   => wp_unique_post_slug(sanitize_title($oomi_event_venue->AccountFullName), $venue_post_id,'publish','tribe_venue',0),
							'post_modified'   => $DateModified,
							'post_modified_gmt' => $DateModified,
							'post_type'   => 'tribe_venue'
						), true);
						if (is_wp_error($venue_post_id)) {
							$update_failed_arr[]= 'VenueName: '.$oomi_event_venue->AccountFullName. ' (RecordId: '.$oomi_event_venue->RecordId.') - ' . $venue_post_id->get_error_message();
							$venue_post_id=false;
						}
					}
				}
				if ($venue_post_id) {
					update_post_meta($venue_post_id, 'OOMI_last_sync', $now);
					update_post_meta($venue_post_id, 'OOMI_EVENT_Venue_RecordId', $oomi_event_venue->RecordId);
					foreach ($this_venue_event_post_ids as $event_post_id) update_post_meta($event_post_id, '_EventVenueID', $venue_post_id);
					foreach (array('_VenueAddress','_VenueCity','_VenueCountry','_VenueProvince','_VenueStateProvince','_VenueZip','_VenuePhone','_VenueURL') as $meta_key) {
						switch($meta_key) {
							case '_VenueAddress':
								$value = '';
								for ($i=1;$i<=4;$i++) {
									$value .= $value && $oomi_event_venue->{'MailingAddressLine'.$i} ? ', ' : '';
									$value .= $oomi_event_venue->{'MailingAddressLine'.$i};
								}
							break;
							case '_VenueCity':
								$value = $oomi_event_venue->MailingAddressTown;
							break;
							case '_VenueCountry':
								$value = $oomi_event_venue->MailingAddressCountryName;
							break;
							case '_VenueProvince':
							case '_VenueStateProvince':
								$value = $oomi_event_venue->MailingAddressCountyName;
							break;
							case '_VenueZip':
								$value = $oomi_event_venue->MailingAddressPostcode;
								update_post_meta($venue_post_id, '_EventShowMap', $value ? 1 : 'false');
								update_post_meta($venue_post_id, '_EventShowMapLink', $value ? 1 : 'false');
								update_post_meta($venue_post_id, '_VenueShowMap', $value ? 1 : 'false');
								update_post_meta($venue_post_id, '_VenueShowMapLink', $value ? 1 : 'false');
							break;
							case '_VenuePhone':
								if (!($value = $oomi_event_venue->Telephone1)) $value = $oomi_event_venue->Telephone2;
							break;
							case '_VenueURL':
								$value = $oomi_event_venue->Website;
							break;
						}
						update_post_meta($venue_post_id, $meta_key, $value);
					}
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now);
	}
	private function syncOomiDeleteEventsNoLongerInOOMI() {
		global $wpdb;
		$identifier = 'EventsDeleted';
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'EVENT',
						'DateType'=>'DateDeleted',
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'EVENT',
				'DateType'=>'DateDeleted',
				'FromDate'=>$last_sync_started_at != '1970-01-01 00:00:00' ? $last_sync_started_at : date('Y-m-d H:i:s', strtotime('-20 mins')),
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_item) {
				if (!($post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_EVENT_RecordId\' AND meta_value=%d',$oomi_item->RecordId)))) {
					continue;
				}
				if (!wp_delete_post($post_id, true)) {
					$delete_failed_arr[] = 'post_id: '.$post_id.', RecordId:'.$oomi_item->RecordId;
				} else {
					//delete the related tickects (i.e. woocommerce products)
					foreach ($wpdb->get_col($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'_tribe_wooticket_for_event\' AND meta_value=%d',$post_id)) as $post_id_ticket_del) {
						wp_delete_post($post_id_ticket_del, true);
					}
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now, $delete_failed_arr);
	}
	private function syncOomiEvents() {
		$this->syncOomiEventsRun('EventsModified', 'DateModified');
		$this->syncOomiEventsRun('EventsCreated', 'DateCreated');
	}
	private function syncOomiEventsRun($identifier, $DateType) {
		global $wpdb;
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		if ($last_sync_started_at == '1970-01-01 00:00:00' && $DateType=='DateModified') {
			$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, false, $insert_failed_arr, $update_failed_arr, $now);
			return;
		}
		$insert_events_venues_failed_arr = $update_events_venues_failed_arr = array();
		$insert_events_rates_failed_arr = $update_events_rates_failed_arr = array();
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'EVENT',
						'DateType'=>$DateType,
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'EVENT',
				'DateType'=>$DateType,
				'FromDate'=>$last_sync_started_at,
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_event) {
				$fields = array(
					'EntityName'=>'EVENT',
					'Fields'=>'*',
					'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$oomi_event->RecordId]),
					'Logic'=>'1',
					'PageNo'=>1,
					'PageSize'=>'1',
				);
				$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
				if (!$resp2 || $resp2->Error->ErrorCode != 200) {
					continue;
				}
				$oomi_event = $resp2->Records[0];
				$venue_post_id=false;
				if ($oomi_event->Venue) {
					$fields = array(
						'EntityName'=>'ACCOUNT',
						'Fields'=>'*',
						'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$oomi_event->Venue]),
						'Logic'=>'1',
						'PageNo'=>1,
						'PageSize'=>'20',
					);
					$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
					if (!$resp2 || ($resp2->Error->ErrorCode != 200 && $resp2->Error->ErrorCode != 700)) {
						continue;
					}
					if ($resp2->Records && $resp2->Records[0]->Deleted!='Y') { //if found it will be 1 record based on the Criterias above
						$DateModified = $resp2->Records[0]->DateModified ? DateTime::createFromFormat('d/m/Y H:i:s', $resp2->Records[0]->DateModified)->format('Y-m-d H:i:s') : $now;
						if (!($venue_post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_EVENT_Venue_RecordId\' AND meta_value=%d',$oomi_event->Venue)))) {
							$DateCreated = $resp2->Records[0]->DateCreated ? DateTime::createFromFormat('d/m/Y H:i:s', $resp2->Records[0]->DateCreated)->format('Y-m-d H:i:s') : $now;
							$venue_post_id = wp_insert_post(array(
								'post_author'=>4, //stoycho_admin
								'post_date'=>$DateCreated,
								'post_date_gmt'=>$DateCreated,
								'post_content'=>'',
								'post_title'=>wp_strip_all_tags($oomi_event->VenueName),
								'post_excerpt'=>'',
								'post_status'=>'publish',
								'post_modified'   => $DateModified,
								'post_modified_gmt' => $DateModified,
								'post_type' => 'tribe_venue'
							), true);
							if (is_wp_error($venue_post_id)) {
								$insert_events_venues_failed_arr[]= 'VenueName: '.$oomi_event->VenueName. ' (RecordId: '.$oomi_event->Venue.') - ' . $venue_post_id->get_error_message();
								$venue_post_id=false;
							} else {
								wp_update_post(array(
									'ID'=>$venue_post_id,
									'post_name'   => wp_unique_post_slug(sanitize_title($oomi_event->VenueName), $venue_post_id,'publish','tribe_venue',0)
								));
							}
						} else {
							$venue_post_id = wp_update_post(array(
								'ID'=>$venue_post_id,
								'post_content'=>'',
								'post_title'=>wp_strip_all_tags($oomi_event->VenueName),
								'post_excerpt'=>'',
								'post_status'=>'publish',
								'post_name'   => wp_unique_post_slug(sanitize_title($oomi_event->VenueName), $venue_post_id,'publish','tribe_venue',0),
								'post_modified'   => $DateModified,
								'post_modified_gmt' => $DateModified,
								'post_type'   => 'tribe_venue'
							), true);
							if (is_wp_error($venue_post_id)) {
								$update_events_venues_failed_arr[]= 'VenueName: '.$oomi_event->VenueName. ' (RecordId: '.$oomi_event->Venue.') - ' . $venue_post_id->get_error_message();
								$venue_post_id=false;
							}
						}
					}
					if ($venue_post_id) { //it will be not false only if $resp2->Records are found
						update_post_meta($venue_post_id, 'OOMI_last_sync', $now);
						update_post_meta($venue_post_id, 'OOMI_EVENT_Venue_RecordId', $oomi_event->Venue);
						foreach (array('_VenueAddress','_VenueCity','_VenueCountry','_VenueProvince','_VenueStateProvince','_VenueZip','_VenuePhone','_VenueURL') as $meta_key) {
							switch($meta_key) {
								case '_VenueAddress':
									$value = '';
									for ($i=1;$i<=4;$i++) {
										$value .= $value && $resp2->Records[0]->{'MailingAddressLine'.$i} ? ', ' : '';
										$value .= $resp2->Records[0]->{'MailingAddressLine'.$i};
									}
								break;
								case '_VenueCity':
									$value = $resp2->Records[0]->MailingAddressTown;
								break;
								case '_VenueCountry':
									$value = $resp2->Records[0]->MailingAddressCountryName;
								break;
								case '_VenueProvince':
								case '_VenueStateProvince':
									$value = $resp2->Records[0]->MailingAddressCountyName;
								break;
								case '_VenueZip':
									$value = $resp2->Records[0]->MailingAddressPostcode;
									update_post_meta($venue_post_id, '_EventShowMap', $value ? 1 : 'false');
									update_post_meta($venue_post_id, '_EventShowMapLink', $value ? 1 : 'false');
									update_post_meta($venue_post_id, '_VenueShowMap', $value ? 1 : 'false');
									update_post_meta($venue_post_id, '_VenueShowMapLink', $value ? 1 : 'false');
								break;
								case '_VenuePhone':
									if (!($value = $resp2->Records[0]->Telephone1)) $value = $resp2->Records[0]->Telephone2;
								break;
								case '_VenueURL':
									$value = $resp2->Records[0]->Website;
								break;
							}
							update_post_meta($venue_post_id, $meta_key, $value);
						}
					}
				}
				
				$event_post_id=false;
				$format_to_try = 'Y-m-d H:i:s.000';
				if (!DateTime::createFromFormat($format_to_try, $oomi_event->StartDate)) {
					$format_to_try = 'Y-m-d H:i:s';
				}
				$oomi_event_StartDate = $oomi_event->StartDate ? DateTime::createFromFormat($format_to_try, $oomi_event->StartDate)->format('Y-m-d') : false;
				$oomi_event_StartTime = $oomi_event->StartTime ? DateTime::createFromFormat('H:i', $oomi_event->StartTime)->format('H:i:s') : false;
				$format_to_try = 'Y-m-d H:i:s.000';
				if (!DateTime::createFromFormat($format_to_try, $oomi_event->EndDate)) {
					$format_to_try = 'Y-m-d H:i:s';
				}
				$oomi_event_EndDate = $oomi_event->EndDate ? DateTime::createFromFormat($format_to_try, $oomi_event->EndDate)->format('Y-m-d') : false;
				$oomi_event_EndTime = $oomi_event->EndTime ? DateTime::createFromFormat('H:i', $oomi_event->EndTime)->format('H:i:s') : false;
				$oomi_event_DateModified = $oomi_event->DateModified ? DateTime::createFromFormat('d/m/Y H:i:s', $oomi_event->DateModified)->format('Y-m-d H:i:s') : $now;
				if (!($event_post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_EVENT_RecordId\' AND meta_value=%d',$oomi_event->RecordId)))) {
					$oomi_event_DateCreated = $oomi_event->DateCreated ? DateTime::createFromFormat('d/m/Y H:i:s', $oomi_event->DateCreated)->format('Y-m-d H:i:s') : $now;
					$event_post_id = wp_insert_post(array(
						'post_author'=>4, //stoycho_admin
						'post_date'=>$oomi_event_DateCreated,
						'post_date_gmt'=>$oomi_event_DateCreated,
						'post_content'=>$oomi_event->LongDescription,
						'post_title'=>wp_strip_all_tags($oomi_event->EventName),
						'post_excerpt'=>$oomi_event->Remarks,
						'post_status'=>$oomi_event->Active=='Y' && $oomi_event->ShowOnWeb=='Y' && $oomi_event->Archive!='Y' ? 'publish' : 'pending',
						'post_modified'   => $oomi_event_DateModified,
						'post_modified_gmt' => $oomi_event_DateModified,
						'post_type'   => 'tribe_events'
					), true);
					if (is_wp_error($event_post_id)) {
						$insert_failed_arr[]= 'EventName: '.$oomi_event->EventName. ' (RecordId: '.$oomi_event->RecordId.') - ' . $event_post_id->get_error_message();
						$event_post_id=false;
					} else {
						wp_update_post(array(
							'ID'=>$event_post_id,
							'post_name'   => wp_unique_post_slug(sanitize_title($oomi_event->EventName), $event_post_id,$oomi_event->Active=='Y' && $oomi_event->ShowOnWeb=='Y' && $oomi_event->Archive!='Y' ? 'publish' : 'pending','tribe_events',0)
						));
					}
				} else {
					//Stoycho - the $event_row below - keep the event descr - as a result of the event booking oomi updates the event's SeatsAvailable and marks it as modified (by updating its DateModified). As a result of this the website picks it up and updates the whole event which overwrites the local modifications made (i.e. title description) in the website.
					if (!($event_row = $wpdb->get_row('SELECT post_excerpt,post_content FROM wp_posts WHERE ID='.$event_post_id))) {
						$update_failed_arr[]= 'EventName: '.$oomi_event->EventName. ' (RecordId: '.$oomi_event->RecordId.') - Could not find the existing $event_post_id - ' . $event_post_id;
						$event_post_id=false;
					} else {
						$event_post_id = wp_update_post(array(
							'ID'=>$event_post_id,
							'post_content'=>$event_row->post_content, //$oomi_event->LongDescription,
							'post_title'=>wp_strip_all_tags($oomi_event->EventName),
							'post_excerpt'=>$event_row->post_excerpt, //$oomi_event->Remarks,
							'post_status'=>$oomi_event->Active=='Y' && $oomi_event->ShowOnWeb=='Y' && $oomi_event->Archive!='Y' ? 'publish' : 'pending',
							'post_name'   => wp_unique_post_slug(sanitize_title($oomi_event->EventName), $event_post_id,$oomi_event->Active=='Y' && $oomi_event->ShowOnWeb=='Y' && $oomi_event->Archive!='Y' ? 'publish' : 'pending','tribe_events',0),
							'post_modified'   => $oomi_event_DateModified,
							'post_modified_gmt' => $oomi_event_DateModified,
							'post_type'   => 'tribe_events'
						), true);
						if (is_wp_error($event_post_id)) {
							$update_failed_arr[]= 'EventName: '.$oomi_event->EventName. ' (RecordId: '.$oomi_event->RecordId.') - ' . $event_post_id->get_error_message();
							$event_post_id=false;
						}
					}
				}
				if ($event_post_id) {
					update_post_meta($event_post_id, 'OOMI_last_sync', $now);
					update_post_meta($event_post_id, 'OOMI_EVENT_RecordId', $oomi_event->RecordId);
					update_post_meta($event_post_id, 'OOMI_EventId', $oomi_event->EventId);
					//$oomi_event->CpdPoints is a number of minutes, store it in seconds
					update_post_meta($event_post_id, 'OOMI_CpdPoints', ceil($oomi_event->CpdPoints)*60);
					if ($oomi_event_StartDate && $oomi_event_StartTime) {
						update_post_meta($event_post_id, '_EventStartDate', $oomi_event_StartDate.' '.$oomi_event_StartTime);
						update_post_meta($event_post_id, '_EventStartDateUTC', $oomi_event_StartDate.' '.$oomi_event_StartTime);
					}
					if ($oomi_event_EndDate && $oomi_event_EndTime) {
						update_post_meta($event_post_id, '_EventEndDate', $oomi_event_EndDate.' '.$oomi_event_EndTime);
						update_post_meta($event_post_id, '_EventEndDateUTC', $oomi_event_EndDate.' '.$oomi_event_EndTime);
					}
					update_post_meta($event_post_id, '_tribe_ticket_use_global_stock', 1);
					update_post_meta($event_post_id, '_tribe_ticket_global_stock_level', $oomi_event->SeatsAvailable);
					update_post_meta($event_post_id, '_EventVenueID', $venue_post_id ? $venue_post_id : null);
					update_post_meta($event_post_id, '_EventShowMap', $venue_post_id ? 1 : 0);
					//import the venue tickets - this is the EVENT_RATE in oomi
					$there_are_still_records2 = true;$PageNo_2=1;
					while ($there_are_still_records2) {
						$fields = array(
							'EntityName'=>'EVENT_RATE',
							'Fields'=>'*',
							'Criterias'=>array((object)["Field"=>"Event","Operator"=>"3","Rank"=>"1","Value"=>$oomi_event->RecordId]),
							'Logic'=>'1',
							'PageNo'=>$PageNo_2,
							'PageSize'=>'20',
						);
						$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
						if (!$resp2 || ($resp2->Error->ErrorCode != 200 && $resp2->Error->ErrorCode != 700)) {
							continue;
						}
						if ($resp2->Details->TotalPages <= $PageNo_2) {
							$there_are_still_records2 = false;
						}
						$PageNo_2++;
						foreach ($resp2->Records as $oomi_event_rate) {
							$event_rate_post_id = false;
							$DateModified = $oomi_event_rate->DateModified ? DateTime::createFromFormat('d/m/Y H:i:s', $oomi_event_rate->DateModified)->format('Y-m-d H:i:s') : $now;
							if (!($event_rate_post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_EVENT_Rate_RecordId\' AND meta_value=%d',$oomi_event_rate->RecordId)))) {
								$DateCreated = $oomi_event_rate->DateCreatedOn ? DateTime::createFromFormat('d/m/Y H:i:s', $oomi_event_rate->DateCreatedOn)->format('Y-m-d H:i:s') : $now;
								$event_rate_post_id = wp_insert_post(array(
									'post_author'=>4, //stoycho_admin
									'post_date'=>$DateCreated,
									'post_date_gmt'=>$DateCreated,
									'post_content'=>'',
									'post_title'=>wp_strip_all_tags($oomi_event_rate->ShortDescription.' for '.$oomi_event->EventName),
									'post_excerpt'=>'',
									'post_status'=>'publish',
									'post_modified'   => $DateModified,
									'post_modified_gmt' => $DateModified,
									'post_type' => 'product'
								), true);
								if (is_wp_error($event_rate_post_id)) {
									$insert_events_rates_failed_arr[]= 'EventName: '.$oomi_event->EventName. ' (RecordId: '.$oomi_event->RecordId.'), EventRateName: '.$oomi_event_rate->ShortDescription. ' (RecordId: '.$oomi_event_rate->RecordId.') - ' . $event_rate_post_id->get_error_message();
									$event_rate_post_id = false;
								} else {
									wp_update_post(array(
										'ID'=>$event_rate_post_id,
										'post_name'   => wp_unique_post_slug(sanitize_title($oomi_event_rate->ShortDescription.' for '.$oomi_event->EventName), $event_rate_post_id,'publish','product',0)
									));
								}
							} else {
								$event_rate_post_id = wp_update_post(array(
									'ID'=>$event_rate_post_id,
									'post_content'=>'',
									'post_title'=>wp_strip_all_tags($oomi_event_rate->ShortDescription.' for '.$oomi_event->EventName),
									'post_excerpt'=>'',
									'post_status'=>'publish',
									'post_name'   => wp_unique_post_slug(sanitize_title($oomi_event_rate->ShortDescription.' for '.$oomi_event->EventName), $event_rate_post_id,'publish','product',0),
									'post_modified'   => $DateModified,
									'post_modified_gmt' => $DateModified,
									'post_type'   => 'product'
								), true);
								if (is_wp_error($event_rate_post_id)) {
									$update_events_rates_failed_arr[]= 'EventName: '.$oomi_event->EventName. ' (RecordId: '.$oomi_event->RecordId.'), EventRateName: '.$oomi_event_rate->ShortDescription. ' (RecordId: '.$oomi_event_rate->RecordId.') - ' . $event_rate_post_id->get_error_message();
									$event_rate_post_id = false;
								}
							}
							if ($event_rate_post_id) {
								update_post_meta($event_rate_post_id, 'OOMI_last_sync', $now);
								update_post_meta($event_rate_post_id, 'OOMI_EVENT_Rate_RecordId', $oomi_event_rate->RecordId);
								update_post_meta($event_rate_post_id, 'OOMI_EVENT_Rate_RateTypeName', $oomi_event_rate->RateTypeName);
								update_post_meta($event_rate_post_id, 'OOMI_EVENT_Rate_RateType_RecordId', $oomi_event_rate->RateType);
								update_post_meta($event_rate_post_id, '_tribe_wooticket_for_event', $event_post_id);
								update_post_meta($event_rate_post_id, '_regular_price', $oomi_event_rate->RateAmount);
								update_post_meta($event_rate_post_id, '_price', $oomi_event_rate->RateAmount);
								if (!in_array($oomi_event_rate->RateAmount, get_post_meta($event_post_id, '_EventCost'))) {
									add_post_meta($event_post_id, '_EventCost', $oomi_event_rate->RateAmount);
								}
								update_post_meta($event_rate_post_id, '_global_stock_mode', 'global');
								update_post_meta($event_rate_post_id, '_global_stock_cap', 0);
								if ($oomi_event->SeatsAvailable>0) update_post_meta($event_rate_post_id, '_stock_status', 'instock');
								update_post_meta($event_rate_post_id, '_stock', $oomi_event->SeatsAvailable);
								update_post_meta($event_rate_post_id, '_manage_stock', 'yes');
								if (isset(self::$event_reg_additional_attendee_fields[$oomi_event_rate->RateTypeName])) {
									update_post_meta($event_rate_post_id, '_tribe_tickets_meta_enabled', 1);
									update_post_meta($event_rate_post_id, '_tribe_tickets_meta', self::$event_reg_additional_attendee_fields[$oomi_event_rate->RateTypeName]);
								} else {
									update_post_meta($event_rate_post_id, '_tribe_tickets_meta_enabled', 0);
									update_post_meta($event_rate_post_id, '_tribe_tickets_meta', array());
								}
								if ($oomi_event_rate->VatApplicable=='Y' && $oomi_event_rate->VatInclusive!='Y' && $oomi_event_rate->VatRate && ($tax_rate_class = $wpdb->get_var('SELECT tax_rate_class FROM wp_woocommerce_tax_rates WHERE OOMI_VAT_RATE_RecordId='.$oomi_event_rate->VatRate))) {
									update_post_meta($event_rate_post_id, '_tax_status', 'taxable');
									update_post_meta($event_rate_post_id, '_tax_class', $tax_rate_class);
								} else {
									delete_post_meta($event_rate_post_id, '_tax_status');
									delete_post_meta($event_rate_post_id, '_tax_class');
								}
							}
						}
					}
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now);
		if ($insert_events_venues_failed_arr || $update_events_venues_failed_arr || $insert_events_rates_failed_arr || $update_events_rates_failed_arr) {
			$site_name = get_option('blogname');
			$message = 'Dear Admin,'."\n";
			if ($insert_events_venues_failed_arr) {
				$message .= 'the following event venues were not inserted as part of the OOMI sync:'."\n";
				$message .= implode("\n", $insert_events_venues_failed_arr);
			}
			if ($update_events_venues_failed_arr) {
				$message .= 'the following event venues were not updated as part of the OOMI sync:'."\n";
				$message .= implode("\n", $update_events_venues_failed_arr);
			}
			if ($insert_events_rates_failed_arr) {
				$message .= 'the following event rates were not inserted as part of the OOMI sync:'."\n";
				$message .= implode("\n", $insert_events_rates_failed_arr);
			}
			if ($update_events_rates_failed_arr) {
				$message .= 'the following event rates were not updated as part of the OOMI sync:'."\n";
				$message .= implode("\n", $update_events_rates_failed_arr);
			}
			$wpdb->insert('ioh_oomi_sync_log', array('item'=>'Events','log_message'=>$message,'date_created'=>$now));
			$message .= "\n\n\n".'BW,'."\n".$site_name;
			wp_mail(get_option('admin_email'), 'OOMI Events sync failed', $message);
		}
	}
	
	
	private function syncOomiDeleteMembershipTypesNoLongerInOOMI() {
		if (!self::can_thesync_cronjob_run()) return;
		global $wpdb;
		$identifier = 'MembershipTypesDeleted';
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'MEMBER_CATEGORY',
						'DateType'=>'DateDeleted',
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'MEMBER_CATEGORY',
				'DateType'=>'DateDeleted',
				'FromDate'=>$last_sync_started_at != '1970-01-01 00:00:00' ? $last_sync_started_at : date('Y-m-d H:i:s', strtotime('-20 mins')),
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_item) {
				if (!($post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_MEMBER_Category_RecordId\' AND meta_value=%d',$oomi_item->RecordId)))) {
					continue;
				}
				if (!wp_delete_post($post_id, true)) {
					$delete_failed_arr[] = 'post_id: '.$post_id.', RecordId:'.$oomi_item->RecordId;
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now, $delete_failed_arr);
	}
	private function syncOomiMembershipTypes() {
		if (!self::can_thesync_cronjob_run()) return;
		$this->syncOomiMembershipTypesRun('MembershipTypesModified', 'DateModified');
		$this->syncOomiMembershipTypesRun('MembershipTypesCreated', 'DateCreated');
	}
	private function syncOomiMembershipTypesRun($identifier, $DateType) {
		global $wpdb;
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		if ($last_sync_started_at == '1970-01-01 00:00:00' && $DateType=='DateModified') {
			$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, false, $insert_failed_arr, $update_failed_arr, $now);
			return;
		}
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'MEMBER_CATEGORY',
						'DateType'=>$DateType,
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'MEMBER_CATEGORY',
				'DateType'=>$DateType,
				'FromDate'=>$last_sync_started_at,
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_membership_type) {
				$fields = array(
					'EntityName'=>'MEMBER_CATEGORY',
					'Fields'=>'*',
					'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$oomi_membership_type->RecordId]),
					'Logic'=>'1',
					'PageNo'=>1,
					'PageSize'=>'1',
				);
				$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
				if (!$resp2 || $resp2->Error->ErrorCode != 200) {
					continue;
				}
				$oomi_membership_type = $resp2->Records[0];
				$membership_type_post_id=false;
				if ($oomi_membership_type->Deleted!='Y') {
					$DateModified = $oomi_membership_type->DateModified ? DateTime::createFromFormat('d/m/Y H:i:s', $oomi_membership_type->DateModified)->format('Y-m-d H:i:s') : $now;
					if (!($membership_type_post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_MEMBER_Category_RecordId\' AND meta_value=%d',$oomi_membership_type->RecordId)))) {
						$DateCreated = $oomi_membership_type->DateCreated ? DateTime::createFromFormat('d/m/Y H:i:s', $oomi_membership_type->DateCreated)->format('Y-m-d H:i:s') : $now;
						$membership_type_post_id = wp_insert_post(array(
							'post_author'=>4, //stoycho_admin
							'post_date'=>$DateCreated,
							'post_date_gmt'=>$DateCreated,
							'post_content'=>'',
							'post_title'=>wp_strip_all_tags($oomi_membership_type->Description),
							'post_excerpt'=>'',
							'post_status'=>$oomi_membership_type->Active=='Y' ? 'publish' : 'pending',
							'post_modified'   => $DateModified,
							'post_modified_gmt' => $DateModified,
							'post_type' => 'memberpressproduct'
						), true);
						if (is_wp_error($membership_type_post_id)) {
							$insert_failed_arr[]= 'CategoryName: '.$oomi_membership_type->Description. ' (RecordId: '.$oomi_membership_type->RecordId.') - ' . $membership_type_post_id->get_error_message();
							$membership_type_post_id=false;
						} else {
							wp_update_post(array(
								'ID'=>$membership_type_post_id,
								'post_name'   => wp_unique_post_slug(sanitize_title($oomi_membership_type->Description), $membership_type_post_id,$oomi_membership_type->Active=='Y' ? 'publish' : 'pending','memberpressproduct',0)
							));
						}
					} else {
						$membership_type_post_id = wp_update_post(array(
							'ID'=>$membership_type_post_id,
							'post_content'=>'',
							'post_title'=>wp_strip_all_tags($oomi_membership_type->Description),
							'post_excerpt'=>'',
							'post_status'=>$oomi_membership_type->Active=='Y' ? 'publish' : 'pending',
							'post_name'   => wp_unique_post_slug(sanitize_title($oomi_membership_type->Description), $membership_type_post_id,$oomi_membership_type->Active=='Y' ? 'publish' : 'pending','memberpressproduct',0),
							'post_modified'   => $DateModified,
							'post_modified_gmt' => $DateModified,
							'post_type'   => 'memberpressproduct'
						), true);
						if (is_wp_error($membership_type_post_id)) {
							$update_failed_arr[]= 'CategoryName: '.$oomi_membership_type->Description. ' (RecordId: '.$oomi_membership_type->RecordId.') - ' . $membership_type_post_id->get_error_message();
							$membership_type_post_id=false;
						}
					}
				}
				if ($membership_type_post_id) {
					$fields = array(
						'EntityName'=>'MEMBER_RATE',
						'Fields'=>'*',
						'Criterias'=>array((object)["Field"=>"MemberCategory","Operator"=>"3","Rank"=>"1","Value"=>$oomi_membership_type->RecordId], (object)["Field"=>"NumericFiscalPeriod","Operator"=>"3","Rank"=>'2',"Value"=>date('Y').'01']),
						'Logic'=>'1 AND 2',
						'PageNo'=>1,
						'PageSize'=>'20',
					);
					$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
					if (!$resp2 || ($resp2->Error->ErrorCode != 200 && $resp2->Error->ErrorCode != 700)) {
						continue;
					}
					$oomi_membership_type_VAT_price = 0.00;$oomi_membership_type_all_prices = array();
					foreach ($resp2->Records as $oomi_membership_type_rate) {
						$oomi_membership_type_all_prices[] = array($oomi_membership_type_rate->RateAmount, $oomi_membership_type_rate->AdminFee, $oomi_membership_type_rate->VatApplicable, $oomi_membership_type_rate->VatInclusive, $oomi_membership_type_rate->VatRate, $oomi_membership_type_rate->VatRateName, $oomi_membership_type_rate->RecordId);
						//get the VAT price by default
						if ($oomi_membership_type_rate->VatApplicable=='Y') {
							$oomi_membership_type_VAT_price = $oomi_membership_type_rate->RateAmount;
							if ($oomi_membership_type_rate->VatInclusive!='Y' && $oomi_membership_type_rate->VatRate && ($tax_rate = $wpdb->get_var('SELECT tax_rate FROM wp_woocommerce_tax_rates WHERE OOMI_VAT_RATE_RecordId='.$oomi_membership_type_rate->VatRate))) {
								$oomi_membership_type_VAT_price += ($oomi_membership_type_VAT_price*$tax_rate)/100;
							}
						}
						if ($oomi_membership_type_rate->AdminFee) $oomi_membership_type_VAT_price += $oomi_membership_type_rate->AdminFee;
					}
					update_post_meta($membership_type_post_id, 'OOMI_last_sync', $now);
					update_post_meta($membership_type_post_id, 'OOMI_MEMBER_Category_RecordId', $oomi_membership_type->RecordId);
					update_post_meta($membership_type_post_id, '_mepr_product_ALLprices', $oomi_membership_type_all_prices);
					//for now do not update the membership price from oomi
					foreach (array(/*'_mepr_product_price',*/'_mepr_product_period','_mepr_product_period_type','_mepr_product_pricing_title','_mepr_product_pricing_display','_mepr_product_pricing_button_text','_mepr_thank_you_page_type','_mepr_expire_type','_mepr_allow_renewal','_mepr_custom_template','_mepr_cannot_purchase_message','_mepruserroles_enabled','') as $meta_key) {
						switch($meta_key) {
							//for now do not update the membership price from oomi
							/*case '_mepr_product_price':
								$value = $oomi_membership_type_VAT_price;
							break;*/
							case '_mepr_product_period':
								$value = 1;
							break;
							case '_mepr_product_period_type':
								$value = 'lifetime';
							break;
							case '_mepr_product_pricing_title':
								$value = wp_strip_all_tags($oomi_membership_type->Description);
							break;
							case '_mepr_product_pricing_display':
								$value = 'auto';
							break;
							case '_mepr_product_pricing_button_text':
								$value = 'Sign Up';
							break;
							case '_mepr_thank_you_page_type':
								$value = 'message';
							break;
							case '_mepr_expire_type':
								$value = 'none';
							break;
							case '_mepr_allow_renewal':
								$value = 1;
							break;
							case '_mepr_custom_template':
								$value = 'page_archive.php';
							break;
							case '_mepr_cannot_purchase_message':
								$value = 'You don\'t have access to purchase this item.';
							break;
							case '_mepruserroles_enabled':
								$value = 0;
							break;
						}
						update_post_meta($membership_type_post_id, $meta_key, $value);
					}
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now);
	}
	
	private function syncOomiDeleteMemberRatesNoLongerInOOMI() {
		if (!self::can_thesync_cronjob_run()) return;
		global $wpdb;
		$identifier = 'Member_RatesDeleted';
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'MEMBER_RATE',
						'DateType'=>'DateDeleted',
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'MEMBER_RATE',
				'DateType'=>'DateDeleted',
				'FromDate'=>$last_sync_started_at != '1970-01-01 00:00:00' ? $last_sync_started_at : date('Y-m-d H:i:s', strtotime('-20 mins')),
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_membership_type_rate) {
				if (!($membership_type_post_id=$wpdb->get_var('SELECT post_id FROM wp_postmeta WHERE meta_key=\'_mepr_product_ALLprices\' AND meta_value LIKE \'%"'.$oomi_membership_type_rate->RecordId.'"%\''))) {
					continue; //if no membership_type assoc - skip it
				}
				$ALLprices = (array) get_post_meta($membership_type_post_id, '_mepr_product_ALLprices', true);$ALLprices_new = array();
				foreach ($ALLprices as $pr) {
					list($RateAmount, $AdminFee, $VatApplicable, $VatInclusive, $VatRate, $VatRateName, $RecordId) = $pr;
					if ($oomi_membership_type_rate->RecordId != $RecordId) $ALLprices_new[] = $pr;
				}
				update_post_meta($membership_type_post_id, '_mepr_product_ALLprices', $ALLprices_new);
				//for now do not update the membership price from oomi
				/*
				if ($ALLprices_new) {
					$oomi_membership_type_VAT_price=0.00;
					foreach ($ALLprices_new as $pr) {
						list($RateAmount, $AdminFee, $VatApplicable, $VatInclusive, $VatRate, $VatRateName, $RecordId) = $pr;
						//get the VAT price by default
						if ($VatApplicable == 'Y') {
							$oomi_membership_type_VAT_price = $RateAmount;
							if ($VatInclusive!='Y' && $VatRate && ($tax_rate = $wpdb->get_var('SELECT tax_rate FROM wp_woocommerce_tax_rates WHERE OOMI_VAT_RATE_RecordId='.$VatRate))) {
								$oomi_membership_type_VAT_price += ($oomi_membership_type_VAT_price*$tax_rate)/100;
							}
							if ($AdminFee) $oomi_membership_type_VAT_price += $AdminFee;
						}
					}
					update_post_meta($membership_type_post_id, '_mepr_product_price', $oomi_membership_type_VAT_price);
				} else {
					update_post_meta($membership_type_post_id, '_mepr_product_price', 0.00);
				}*/
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now, $delete_failed_arr);
	}
	private function syncOomiMemberRates() {
		if (!self::can_thesync_cronjob_run()) return;
		$this->syncOomiMemberRatesRun('Member_RatesModified', 'DateModified');
		$this->syncOomiMemberRatesRun('Member_RatesCreated', 'DateCreated');
	}
	private function syncOomiMemberRatesRun($identifier, $DateType) {
		if (get_option('ioh_OOMI_MembershipTypesCreated_last_PageNo')!=1 || get_option('ioh_OOMI_MembershipTypesModified_last_PageNo')!=1) return; //if there is MembershipTypes pending sync, wait for it to finish
		global $wpdb;
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		if ($last_sync_started_at == '1970-01-01 00:00:00' && $DateType=='DateModified') {
			$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, false, $insert_failed_arr, $update_failed_arr, $now);
			return;
		}
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'MEMBER_RATE',
						'DateType'=>$DateType,
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'MEMBER_RATE',
				'DateType'=>$DateType,
				'FromDate'=>$last_sync_started_at,
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			$oomi_membership_type_all_prices = array();
			foreach ($resp->Records as $oomi_membership_type_rate) {
				$fields = array(
					'EntityName'=>'MEMBER_RATE',
					'Fields'=>'*',
					'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$oomi_membership_type_rate->RecordId]),
					'Logic'=>'1',
					'PageNo'=>1,
					'PageSize'=>'1',
				);
				$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
				if (!$resp2 || $resp2->Error->ErrorCode != 200) {
					continue;
				}
				$oomi_membership_type_rate = $resp2->Records[0];
				if ($oomi_membership_type_rate->NumericFiscalPeriod != date('Y').'01' || !($membership_type_post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_MEMBER_Category_RecordId\' AND meta_value=%d',$oomi_membership_type_rate->MemberCategory)))) {
					continue; //if no membership_type assoc - skip it
				}
				if (!isset($oomi_membership_type_all_prices[$membership_type_post_id])) $oomi_membership_type_all_prices[$membership_type_post_id] = (array)get_post_meta($membership_type_post_id, '_mepr_product_ALLprices', true);
				$already_exists = false;
				for ($i=0;$i<count($oomi_membership_type_all_prices[$membership_type_post_id]);$i++) {
					list($RateAmount, $AdminFee, $VatApplicable, $VatInclusive, $VatRate, $VatRateName, $RecordId) = $oomi_membership_type_all_prices[$membership_type_post_id][$i];
					if ($RecordId == $oomi_membership_type_rate->RecordId) {
						$oomi_membership_type_all_prices[$membership_type_post_id][$i] = array($oomi_membership_type_rate->RateAmount, $oomi_membership_type_rate->AdminFee, $oomi_membership_type_rate->VatApplicable, $oomi_membership_type_rate->VatInclusive, $oomi_membership_type_rate->VatRate, $oomi_membership_type_rate->VatRateName, $oomi_membership_type_rate->RecordId);
						$already_exists = true;break 1;
					}
				}
				if (!$already_exists) $oomi_membership_type_all_prices[$membership_type_post_id][] = array($oomi_membership_type_rate->RateAmount, $oomi_membership_type_rate->AdminFee, $oomi_membership_type_rate->VatApplicable, $oomi_membership_type_rate->VatInclusive, $oomi_membership_type_rate->VatRate, $oomi_membership_type_rate->VatRateName, $oomi_membership_type_rate->RecordId);
			}
			foreach ($oomi_membership_type_all_prices as $membership_type_post_id => $ALLprices) {
				update_post_meta($membership_type_post_id, '_mepr_product_ALLprices', $ALLprices);
				//for now do not update the membership price from oomi
				/*
				if ($ALLprices) {
					$oomi_membership_type_VAT_price=0.00;
					foreach ($ALLprices as $pr) {
						list($RateAmount, $AdminFee, $VatApplicable, $VatInclusive, $VatRate, $VatRateName) = $pr;
						//get the VAT price by default
						if ($VatApplicable == 'Y') {
							$oomi_membership_type_VAT_price = $RateAmount;
							if ($VatInclusive!='Y' && $VatRate && ($tax_rate = $wpdb->get_var('SELECT tax_rate FROM wp_woocommerce_tax_rates WHERE OOMI_VAT_RATE_RecordId='.$VatRate))) {
								$oomi_membership_type_VAT_price += ($oomi_membership_type_VAT_price*$tax_rate)/100;
							}
							if ($AdminFee) $oomi_membership_type_VAT_price += $AdminFee;
						}
					}
					update_post_meta($membership_type_post_id, '_mepr_product_price', $oomi_membership_type_VAT_price);
				} else {
					update_post_meta($membership_type_post_id, '_mepr_product_price', 0.00);
				}*/
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now);
	}
	private function syncOomiDeleteMembersNoLongerInOOMI() {
		global $wpdb;
		$identifier = 'MembersDeleted';
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		require_once(ABSPATH.'wp-admin/includes/user.php');
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'MEMBER',
						'DateType'=>'DateDeleted',
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'MEMBER',
				'DateType'=>'DateDeleted',
				'FromDate'=>$last_sync_started_at != '1970-01-01 00:00:00' ? $last_sync_started_at : date('Y-m-d H:i:s', strtotime('-20 mins')),
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_item) {
				if (!($wp_user_id=$wpdb->get_var($wpdb->prepare('SELECT user_id FROM wp_usermeta WHERE meta_key=\'OOMI_Member_RecordId\' AND meta_value=%d',$oomi_item->RecordId)))) {
					continue;
				}
				$member = new MeprUser($wp_user_id);
				$member->ID=$wp_user_id;
				if (!$member->delete_member_data() || !wp_delete_user($wp_user_id)) {
					$first_name = get_user_meta($wp_user_id, 'first_name', true);
					$last_name = get_user_meta($wp_user_id, 'last_name', true);
					$mepr_email = get_user_meta($wp_user_id, 'mepr_email', true);
					$MemberId = get_user_meta($wp_user_id, 'OOMI_Member_MemberId', true);
					$delete_failed_arr[] = $first_name.' '.$last_name.', Email: '.$mepr_email.', user_id: '.$wp_user_id.', MemberId: '.$MemberId.', OOMI_Member_RecordId='.$oomi_item->RecordId;
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now, $delete_failed_arr);
	}
	private function syncOomiMembers() {
		$this->syncOomiMembersRun('MembersModified', 'DateModified');
		$this->syncOomiMembersRun('MembersCreated', 'DateCreated');
	}
	private function syncOomiMembersRun($identifier, $DateType) {
		if (get_option('ioh_OOMI_MembershipTypesCreated_last_PageNo')!=1 || get_option('ioh_OOMI_MembershipTypesModified_last_PageNo')!=1) return; //if there is MembershipTypes pending sync, wait for it to finish
		global $wpdb;
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		if ($last_sync_started_at == '1970-01-01 00:00:00' && $DateType=='DateModified') {
			$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, false, $insert_failed_arr, $update_failed_arr, $now);
			return;
		}
		add_filter('send_email_change_email', function ($send_it, $user, $userdata) {
			$send_it=false;
			return $send_it;
		},10,3);
		add_filter('send_password_change_email', function ($send_it, $user, $userdata) {
			$send_it=false;
			return $send_it;
		},10,3);
		$all_countries = null;
		$all_counties = null;
		require_once(ABSPATH.'wp-admin/includes/user.php');
		if (!class_exists('ioh_shortcodes')) {
			require_once 'ioh_shortcodes.php';
		}
		while ($there_are_still_records) {
			if ($count_pages > ($last_sync_started_at == '1970-01-01 00:00:00' ? 2 : self::MAX_OOMI_PAGES_TO_RUN)) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo_last_sync', $now);
//				$wpdb->insert('ioh_oomi_sync_log', array('item'=>'Member','log_message'=>'Page '.$PageNo.' from batch import has just been completed.','date_created'=>$now));
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'MEMBER',
						'DateType'=>$DateType,
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			if ($last_sync_started_at == '1970-01-01 00:00:00') {
				$fields = array(
					'EntityName'=>'MEMBER',
					'Fields'=>'*',
					'Criterias'=>array((object)["Field"=>"Archive","Operator"=>"4","Rank"=>"1","Value"=>'Y']),
					'Logic'=>'1',
					'PageNo'=>$PageNo,
					'PageSize'=>15,
				);
				$resp=OOMI::OomiRunAPI('GetEntity', $fields);
			} else {
				$fields=array(
					'EntityName'=>'MEMBER',
					'DateType'=>$DateType,
					'FromDate'=>$last_sync_started_at,
					'ToDate'=>$now,
					'PageNo'=>$PageNo,
					'PageSize'=>30
				);
				$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			}
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 700 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo_last_sync', null);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_member) {
				if ($last_sync_started_at != '1970-01-01 00:00:00') {
					$fields = array(
						'EntityName'=>'MEMBER',
						'Fields'=>'*',
						'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$oomi_member->RecordId]),
						'Logic'=>'1',
						'PageNo'=>1,
						'PageSize'=>'1',
					);
					$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
					if (!$resp2 || $resp2->Error->ErrorCode != 200) {
						continue;
					}
					$oomi_member = $resp2->Records[0];
				}
				$fields = array(
					'EntityName'=>'CONTACT',
					'Fields'=>'*',
					'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$oomi_member->Contact]),
					'Logic'=>'1',
					'PageNo'=>1,
					'PageSize'=>1
				);
				$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
				if (!$resp2 || ($resp2->Error->ErrorCode != 200 && $resp2->Error->ErrorCode != 700)) {
					continue;
				}
				if (!$resp2->Records) { //no assoc contact to this member
					$insert_failed_arr[] = 'wp_user_id=, OOMI_Member_RecordId='.$oomi_member->RecordId.', MemberId: '.$oomi_member->MemberId.', OOMI_Contact_RecordId=, Error: The user could not be processed as the oomi member does not have a contact affiliated to him.';
					continue;
				}
				$oomi_contact = $resp2->Records[0];
				if (!$oomi_contact->LoginUserName || (!($oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail)) && !($oomi_contact->SecondaryEmail && is_email($oomi_contact->SecondaryEmail)))) {
					$insert_failed_arr[] = $oomi_contact->FirstName.' '.$oomi_contact->LastName.', LoginUserName: '.$oomi_contact->LoginUserName.', Email: '.($oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail) ? $oomi_contact->PrimaryEmail : ($oomi_contact->SecondaryEmail && is_email($oomi_contact->SecondaryEmail) ? $oomi_contact->SecondaryEmail : $oomi_contact->PrimaryEmail)).', wp_user_id=, OOMI_Member_RecordId='.$oomi_member->RecordId.', MemberId: '.$oomi_member->MemberId.', OOMI_Contact_RecordId='.$oomi_contact->RecordId.', Error: The user could not be processed as the oomi contact does not have valid LoginUserName and/or PrimaryEmail/SecondaryEmail';
					continue;
				}
				if (!($wp_user_id=$wpdb->get_var($wpdb->prepare("SELECT um.user_id FROM wp_usermeta um
LEFT JOIN wp_usermeta um2 ON um.user_id=um2.user_id AND um2.meta_key='ioh_member_reg_complete_theprocess_after_API_JOIN_MEMBER' AND um2.meta_value=1
LEFT JOIN wp_usermeta um3 ON um.user_id=um3.user_id AND um3.meta_key='ioh_student_reg_complete_theprocess_after_API_JOIN_MEMBER' AND um3.meta_value=1
WHERE um.meta_key='OOMI_Member_RecordId' AND um.meta_value=%d AND um2.user_id IS NULL AND um3.user_id IS NULL",$oomi_member->RecordId))) && !($wp_user_id=$wpdb->get_var($wpdb->prepare("SELECT um.user_id FROM wp_usermeta um
LEFT JOIN wp_usermeta um2 ON um.user_id=um2.user_id AND um2.meta_key='ioh_member_reg_complete_theprocess_after_API_JOIN_MEMBER' AND um2.meta_value=1
LEFT JOIN wp_usermeta um3 ON um.user_id=um3.user_id AND um3.meta_key='ioh_student_reg_complete_theprocess_after_API_JOIN_MEMBER' AND um3.meta_value=1
WHERE um.meta_key='OOMI_Contact_RecordId' AND um.meta_value=%d AND um2.user_id IS NULL AND um3.user_id IS NULL",$oomi_contact->RecordId)))) {
					//make attempt to fetch it from API_JOIN_MEMBER. May be when the member was created via API_JOIN_MEMBER the Member or the Contact was not created immidietely an dthey are not in the meta
					$fields = array(
						'EntityName'=>'API_JOIN_MEMBER',
						'Fields'=>'RecordId',
						'Criterias'=>array((object)["Field"=>"ContactSeqId","Operator"=>"3","Rank"=>"1","Value"=>$oomi_contact->RecordId]),
						'Logic'=>'1',
						'PageNo'=>1,
						'PageSize'=>1,
					);
					$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
					if ($resp2 && $resp2->Records && $resp2->Error->ErrorCode == 200) {
						$OOMI_api_join_member_RecordId = $resp2->Records[0]->RecordId;
						$wp_user_id = $wpdb->get_var($wpdb->prepare('SELECT user_id FROM wp_usermeta WHERE meta_key=\'OOMI_API_JOIN_MEMBER_RecordId\' AND meta_value=%d',$OOMI_api_join_member_RecordId));
						//now check if it is not registration that needs finishing due to ContgactSeqId not fetched from API_JOIN_MEMBER
						if (($wp_user_id2 = $wpdb->get_var($wpdb->prepare('SELECT u.ID FROM wp_users u JOIN wp_usermeta um ON um.user_id=u.ID WHERE u.user_email=%s AND um.meta_key=\'ioh_student_reg_complete_theprocess_after_API_JOIN_MEMBER\' AND um.meta_value=1',$oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail) ? $oomi_contact->PrimaryEmail : $oomi_contact->SecondaryEmail)))) {
							$wp_user_id = $wp_user_id2;
							$title_name = ucfirst(get_user_meta($wp_user_id, 'mepr_title_name', true));
							$first_name = get_user_meta($wp_user_id, 'first_name', true);
							$last_name = get_user_meta($wp_user_id, 'last_name', true);
							ioh_shortcodes::student_reg_complete_theprocess_after_API_JOIN_MEMBER([
								'label_name' => $title_name. ' ' .substr($first_name,0,1) . ' ' . $last_name,
								'ContactSeqId' => $oomi_contact->RecordId,
								'personal_email' => get_user_meta($wp_user_id, 'mepr_email', true),
								'secondary_email' => get_user_meta($wp_user_id, 'billing_email', true),
								'mobile_number' => get_user_meta($wp_user_id, 'mepr_mobile', true),
								'oomi_univ_Salutation' => get_user_meta($wp_user_id, 'oomi_univ_Salutation', true),
								'oomi_Contact_RecordId' => get_user_meta($wp_user_id, 'oomi_univ_Contact_RecordId', true),
								'title_name' => $title_name,
								'first_name' => $first_name,
								'last_name' => $last_name,
								'OOMI_api_join_member_RecordId' => $OOMI_api_join_member_RecordId,
								'Member_RecordId' => $oomi_member->RecordId,
								'MemberId' => $oomi_member->MemberId
							], $wp_user_id, ['Telephone'=>get_user_meta($wp_user_id, 'mepr_phone_number', true), 'SecondaryTelephone'=>get_user_meta($wp_user_id, 'mepr_business_telephone', true)]);
							update_user_meta($wp_user_id, 'wp_capabilities', array(get_option('default_role','subscriber')=>true));
							delete_user_meta($wp_user_id, 'ioh_student_reg_complete_theprocess_after_API_JOIN_MEMBER');
						} else if (($wp_user_id2 = $wpdb->get_var($wpdb->prepare('SELECT u.ID FROM wp_users u JOIN wp_usermeta um ON um.user_id=u.ID WHERE u.user_email=%s AND um.meta_key=\'ioh_member_reg_complete_theprocess_after_API_JOIN_MEMBER\' AND um.meta_value=1',$oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail) ? $oomi_contact->PrimaryEmail : $oomi_contact->SecondaryEmail)))) {
							$wp_user_id = $wp_user_id2;
							if (($title = get_user_meta($wp_user_id, 'mepr_title_name', true))) $title=ucfirst($title);
							$first_name = get_user_meta($wp_user_id, 'first_name', true);
							$last_name = get_user_meta($wp_user_id, 'last_name', true);
							$label_name = $title. ' ' .substr($first_name,0,1) . ' ' . $last_name;
							$mepr_preferred_name = get_user_meta($wp_user_id, 'mepr_preferred_name', true);
							$mepr_email = get_user_meta($wp_user_id, 'mepr_email', true);
							$mepr_business_email = get_user_meta($wp_user_id, 'mepr_business_email', true);
							$mepr_preferred_email = get_user_meta($wp_user_id, 'mepr_preferred_email', true);
							$addr1 = get_user_meta($wp_user_id, 'mepr-address-one', true);
							$addr2 = get_user_meta($wp_user_id, 'mepr-address-two', true);
							$addr3 = get_user_meta($wp_user_id, 'mepr_address_line_3', true);
							$city = get_user_meta($wp_user_id, 'mepr-address-city', true);
							$zip = get_user_meta($wp_user_id, 'mepr-address-zip', true);
							$county = get_user_meta($wp_user_id, 'mepr-address-state', true);
							$county_record_id = OOMI::GetOOMIEntityRecordId('COUNTY', $county, 'Description');
							$country = get_user_meta($wp_user_id, 'mepr-address-country', true);
							$country_record_id = OOMI::GetOOMIEntityRecordId('COUNTRY', $country);
							$mepr_preferred_telephone = get_user_meta($wp_user_id, 'mepr_preferred_telephone', true);
							$mepr_phone_number = get_user_meta($wp_user_id, 'mepr_phone_number', true);
							$mepr_business_telephone = get_user_meta($wp_user_id, 'mepr_business_telephone', true);
							$mepr_mobile = get_user_meta($wp_user_id, 'mepr_mobile', true);
							$b_addr1 = get_user_meta($wp_user_id, 'mepr_business_address_1', true);
							$b_addr2 = get_user_meta($wp_user_id, 'mepr_business_address_2', true);
							$b_addr3 = get_user_meta($wp_user_id, 'mepr_business_address_3', true);
							$b_city = get_user_meta($wp_user_id, 'mepr_business_town', true);
							$b_zip = get_user_meta($wp_user_id, 'mepr_business_postcode', true);
							$b_county = get_user_meta($wp_user_id, 'mepr_business_county', true);
							$b_county_record_id = OOMI::GetOOMIEntityRecordId('COUNTY', $b_county, 'Description');
							$b_country = get_user_meta($wp_user_id, 'mepr_business_country', true);
							$b_country_record_id = OOMI::GetOOMIEntityRecordId('COUNTRY', $b_country);
							$mepr_preferred_address = get_user_meta($wp_user_id, 'mepr_preferred_address', true);
							$directory_job_title = get_user_meta($wp_user_id, 'mepr_job_title', true);
							if (!($thepost=get_page_by_title(ioh_shortcodes::$default_reg_membership_type, OBJECT, 'memberpressproduct'))) {
								die(ioh_shortcodes::$default_reg_membership_type.' membership not found');
							}
							$membership_price_after_discount_code = get_user_meta($wp_user_id, 'membership_price_after_discount_code', true);
							$membership_price=is_numeric($membership_price_after_discount_code) ? $membership_price_after_discount_code : ioh_shortcodes::getMembershipTypeFullPrice(ioh_shortcodes::$default_reg_membership_type, (bool)!get_user_meta($wp_user_id, 'registering_as_international', true));
							if (!($wp_user = get_user_by('id', $wp_user_id))) {
								die('$wp_user from ID: '.$wp_user_id.' not found');
							}
							ioh_shortcodes::member_reg_complete_theprocess_after_API_JOIN_MEMBER([
								'title' => $title,
								'first_name' => $first_name,
								'last_name' => $last_name,
								'label_name' => $label_name,
								'mepr_preferred_name' => $mepr_preferred_name,
								'mepr_email' => $mepr_email,
								'mepr_business_email' => $mepr_business_email,
								'mepr_preferred_email' => $mepr_preferred_email,
								'addr1' => $addr1,
								'addr2' => $addr2,
								'addr3' => $addr3,
								'city' => $city,
								'zip' => $zip,
								'county' => $county,
								'county_record_id' => $county_record_id,
								'country' => $country,
								'country_record_id' => $country_record_id,
								'mepr_preferred_telephone' => $mepr_preferred_telephone,
								'mepr_phone_number' => $mepr_phone_number,
								'mepr_business_telephone' => $mepr_business_telephone,
								'mepr_mobile' => $mepr_mobile,
								'b_addr1' => $b_addr1,
								'b_addr2' => $b_addr2,
								'b_addr3' => $b_addr3,
								'b_city' => $b_city,
								'b_zip' => $b_zip,
								'b_county' => $b_county,
								'b_county_record_id' => $b_county_record_id,
								'b_country' => $b_country,
								'b_country_record_id' => $b_country_record_id,
								'mepr_preferred_address' => $mepr_preferred_address,
								'directory_job_title' => $directory_job_title,
								'thepost' => $thepost,
								'membership_price' => $membership_price,
								'wp_user' => $wp_user,
								'ContactSeqId' => $oomi_contact->RecordId,
								'OOMI_api_join_member_RecordId' => $OOMI_api_join_member_RecordId,
								'Member_RecordId' => $oomi_member->RecordId,
								'MemberId' => $oomi_member->MemberId
							],$wp_user_id);
							delete_user_meta($wp_user_id, 'ioh_member_reg_complete_theprocess_after_API_JOIN_MEMBER');
						}
					}
				}
				if ($oomi_member->Archive=='Y') {
					if ($wp_user_id) {
						$member = new MeprUser($wp_user_id);
						$member->ID=$wp_user_id;
						if (!$member->delete_member_data() || !wp_delete_user($wp_user_id)) {
							$update_failed_arr[] = 'Failed to delete archived oomi Member - '.$oomi_contact->FirstName.' '.$oomi_contact->LastName.', Email: '.($oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail) ? $oomi_contact->PrimaryEmail : ($oomi_contact->SecondaryEmail && is_email($oomi_contact->SecondaryEmail) ? $oomi_contact->SecondaryEmail : $oomi_contact->PrimaryEmail)).', user_id: '.$wp_user_id.', MemberId: '.$oomi_member->MemberId.', OOMI_Member_RecordId='.$oomi_member->RecordId.', OOMI_Contact_RecordId='.$oomi_contact->RecordId;
						}
					}
					continue;
				}
				$member = new MeprUser($wp_user_id);
				if ($wp_user_id) $member->ID=$wp_user_id;
				//always use the personal email
				$member->load_from_array(array('user_login'=>$oomi_contact->LoginUserName, 'user_email'=>$oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail) ? $oomi_contact->PrimaryEmail : ($oomi_contact->SecondaryEmail && is_email($oomi_contact->SecondaryEmail) ? $oomi_contact->SecondaryEmail : $oomi_contact->PrimaryEmail), 'first_name'=>$oomi_contact->FirstName, 'last_name'=>$oomi_contact->LastName));
				$member->send_notification = false;
				//Import users passwords only on initial import
				if ($last_sync_started_at == '1970-01-01 00:00:00' && $DateType=='DateCreated') {
					$member->password = $oomi_contact->LoginPassword;
					$member->set_password($oomi_contact->LoginPassword);
				}
				if (!($membership_type_post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_MEMBER_Category_RecordId\' AND meta_value=%d',$oomi_member->Category)))) $membership_type_post_id=0;
				$NextRenewalDate = str_replace('.000', '', $oomi_member->NextRenewalDate);
				$transaction = new MeprTransaction();
				if ($wp_user_id && (($trans_row = $wpdb->get_row($wpdb->prepare('SELECT t.id,t.created_at,t.expires_at FROM wp_mepr_transactions t JOIN wp_posts p ON p.ID=t.product_id WHERE t.user_id=%d AND t.status IN (\''.implode('\',\'', array(MeprTransaction::$complete_str, MeprTransaction::$confirmed_str)).'\') AND t.expires_at=\''.MeprUtils::db_lifetime().'\' AND p.post_status=\'publish\' ORDER BY t.expires_at DESC LIMIT 1',$wp_user_id))) || ($trans_row = $wpdb->get_row($wpdb->prepare('SELECT id,created_at,expires_at FROM wp_mepr_transactions WHERE user_id=%d AND status IN (\''.implode('\',\'', array(MeprTransaction::$complete_str, MeprTransaction::$confirmed_str)).'\') ORDER BY expires_at DESC LIMIT 1',$wp_user_id))) || ($trans_row = $wpdb->get_row($wpdb->prepare('SELECT id,created_at,expires_at FROM wp_mepr_transactions WHERE user_id=%d ORDER BY id DESC LIMIT 1',$wp_user_id))))) {
					if (($trans_row->expires_at=='0000-00-00 00:00:00' && ($NextRenewalDate=='0000-00-00 00:00:00' || $NextRenewalDate=='')) || ($trans_row->expires_at!='0000-00-00 00:00:00' && $NextRenewalDate!='0000-00-00 00:00:00' && $NextRenewalDate!='' && strtotime($NextRenewalDate) <= strtotime($trans_row->expires_at) + (in_array(date('m'), ['11','12']) ? 60*60*24*366 : 0))) {
						$transaction->id = $trans_row->id;
						$created_at = $trans_row->created_at;
					} else {
						if ($trans_row->expires_at != MeprUtils::db_lifetime()) $created_at = $trans_row->expires_at; else $created_at = $now;
					}
				} else {
					$created_at = str_replace('.000', '', $oomi_member->JoinDate);
				}
				$transaction->load_from_array(array('product_id'=>$membership_type_post_id, 'amount'=>$oomi_member->LastPaymentAmount, 'total'=>$oomi_member->LastPaymentAmount, 'status'=>'complete', 'gateway'=>'manual', 'created_at'=>$created_at, 'expires_at'=>$NextRenewalDate));
				$transaction->send_welcome = false;
				try {
					$is_update = $wp_user_id;
					$wp_user_id = $member->store();
					$transaction->user_id = $member->ID;
					$transaction->store();
				} catch(Exception $e) {
					if ($wp_user_id) {
						$update_failed_arr[] = $oomi_contact->FirstName.' '.$oomi_contact->LastName.', Email: '.($oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail) ? $oomi_contact->PrimaryEmail : ($oomi_contact->SecondaryEmail && is_email($oomi_contact->SecondaryEmail) ? $oomi_contact->SecondaryEmail : $oomi_contact->PrimaryEmail)).', wp_user_id='.$wp_user_id.', OOMI_Member_RecordId='.$oomi_member->RecordId.', MemberId: '.$oomi_member->MemberId.', OOMI_Contact_RecordId='.$oomi_contact->RecordId.', Error: ' . $e->getMessage();
					} else {
						$insert_failed_arr[] = $oomi_contact->FirstName.' '.$oomi_contact->LastName.', Email: '.($oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail) ? $oomi_contact->PrimaryEmail : ($oomi_contact->SecondaryEmail && is_email($oomi_contact->SecondaryEmail) ? $oomi_contact->SecondaryEmail : $oomi_contact->PrimaryEmail)).', wp_user_id=, OOMI_Member_RecordId='.$oomi_member->RecordId.', MemberId: '.$oomi_member->MemberId.', OOMI_Contact_RecordId='.$oomi_contact->RecordId.', Error: ' . $e->getMessage();
					}
				}
				if (is_wp_error($wp_user_id)) {
					if ($wp_user_id) {
						$update_failed_arr[] = $oomi_contact->FirstName.' '.$oomi_contact->LastName.', Email: '.($oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail) ? $oomi_contact->PrimaryEmail : ($oomi_contact->SecondaryEmail && is_email($oomi_contact->SecondaryEmail) ? $oomi_contact->SecondaryEmail : $oomi_contact->PrimaryEmail)).', wp_user_id='.$wp_user_id.', OOMI_Member_RecordId='.$oomi_member->RecordId.', MemberId: '.$oomi_member->MemberId.', OOMI_Contact_RecordId='.$oomi_contact->RecordId.', Error: ' . $wp_user_id->get_error_message();
					} else {
						$insert_failed_arr[] = $oomi_contact->FirstName.' '.$oomi_contact->LastName.', Email: '.($oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail) ? $oomi_contact->PrimaryEmail : ($oomi_contact->SecondaryEmail && is_email($oomi_contact->SecondaryEmail) ? $oomi_contact->SecondaryEmail : $oomi_contact->PrimaryEmail)).', wp_user_id=, OOMI_Member_RecordId='.$oomi_member->RecordId.', MemberId: '.$oomi_member->MemberId.', OOMI_Contact_RecordId='.$oomi_contact->RecordId.', Error: ' . $wp_user_id->get_error_message();
					}
					$wp_user_id=false;
				}
				if ($wp_user_id) {
					if (!$all_countries) $all_countries = MeprUtils::countries();
					if (!$all_counties) $all_counties = MeprUtils::states();
					$sql = $wpdb->prepare("SELECT SUM(t.total) FROM wp_mepr_transactions t WHERE t.user_id = %d AND t.status IN (%s,%s)", $wp_user_id, MeprTransaction::$complete_str, MeprTransaction::$confirmed_str);
					$total_spent = MeprUtils::format_float($wpdb->get_var($sql));
					$wpdb->query($wpdb->prepare('UPDATE wp_mepr_members SET created_at=%s, updated_at=%s, total_spent=%f WHERE user_id=%d',$oomi_member->DateCreated ? DateTime::createFromFormat('d/m/Y H:i:s', $oomi_member->DateCreated)->format('Y-m-d H:i:s') : $now, $oomi_member->DateModified ? DateTime::createFromFormat('d/m/Y H:i:s', $oomi_member->DateModified)->format('Y-m-d H:i:s') : $now, $total_spent, $wp_user_id));
					//we want to build insert sql for a large imports to avoid script timeout
					if (!$is_update) $insert_sql = 'INSERT INTO wp_usermeta (user_id, meta_key, meta_value) VALUES ';
					else {
						if ($oomi_member->PaymentMethodName == 'Go Cardless' && $oomi_member->TotalOutstandingManuallyChanged == 'Y' && $oomi_member->TotalOutstanding >=1 && ($gocardless_mandate=get_user_meta($wp_user_id, 'gocardless_mandate', true))) {
							GoCardlessFunctions::loadGoCardlessClient();
							if (GoCardlessFunctions::$gocardless_client) {
								if (!($gocardless_subscription = get_user_meta($wp_user_id, 'gocardless_subscription', true))) {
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
								if ($gocardless_subscription) {
								try {
									$gocardless_subscription2 = GoCardlessFunctions::$gocardless_client->subscriptions()->get($gocardless_subscription);
								} catch (Exception $e) {
									$update_failed_arr[] = $oomi_contact->FirstName.' '.$oomi_contact->LastName.', Email: '.($oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail) ? $oomi_contact->PrimaryEmail : ($oomi_contact->SecondaryEmail && is_email($oomi_contact->SecondaryEmail) ? $oomi_contact->SecondaryEmail : $oomi_contact->PrimaryEmail)).', wp_user_id='.$wp_user_id.', OOMI_Member_RecordId='.$oomi_member->RecordId.', MemberId: '.$oomi_member->MemberId.', OOMI_Contact_RecordId='.$oomi_contact->RecordId.', Error: GoCardless subscription '.$gocardless_subscription.' not found - '.$e->getMessage();
								}
								if ($gocardless_subscription2 && $gocardless_subscription2->status=='active' && $gocardless_subscription2->amount!=round(($oomi_member->TotalOutstanding*100) / ($gocardless_subscription2->interval_unit == 'yearly' ? 1 : ($gocardless_subscription2->interval_unit == 'monthly' && $gocardless_subscription2->interval==3 ? 4 : 12)))) {
									try {
										GoCardlessFunctions::$gocardless_client->subscriptions()->update($gocardless_subscription, ['params' => ['name'=>'Renewal for membership "'.$oomi_member->CategoryName.'"',"amount"=>round(($oomi_member->TotalOutstanding*100) / ($gocardless_subscription2->interval_unit == 'yearly' ? 1 : ($gocardless_subscription2->interval_unit == 'monthly' && $gocardless_subscription2->interval==3 ? 4 : 12)))]]);
									} catch (Exception $e) {
										$update_failed_arr[] = $oomi_contact->FirstName.' '.$oomi_contact->LastName.', Email: '.($oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail) ? $oomi_contact->PrimaryEmail : ($oomi_contact->SecondaryEmail && is_email($oomi_contact->SecondaryEmail) ? $oomi_contact->SecondaryEmail : $oomi_contact->PrimaryEmail)).', wp_user_id='.$wp_user_id.', OOMI_Member_RecordId='.$oomi_member->RecordId.', MemberId: '.$oomi_member->MemberId.', OOMI_Contact_RecordId='.$oomi_contact->RecordId.', Error GoCardless update subscription: ' . $e->getMessage() .' - '.print_r($e,true);
									}
								}
								}
							}
						}
					}
					$arr = array(
						'OOMI_last_sync'=>$now,
						'OOMI_Member_RecordId'=>$oomi_member->RecordId,
						'OOMI_Member_MemberId'=>$oomi_member->MemberId,
						'OOMI_Member_TotalOutstanding'=>$oomi_member->TotalOutstanding,
						'OOMI_Member_PaymentMethodName'=>$oomi_member->PaymentMethodName,
						'OOMI_Member_LastPaymentMethodName'=>$oomi_member->LastPaymentMethodName,
						'OOMI_Member_ProformaInvoiceUrl'=>$oomi_member->ProformaInvoiceUrl,
						'ioh_course_end_date'=>str_replace('.000', '',$oomi_member->CourseEndDate),
						'OOMI_Contact_RecordId'=>$oomi_contact->RecordId,
						'OOMI_Contact_MainAccount_RecordId'=>$oomi_contact->MainAccount,
						'OOMI_Contact_DesignatoryLetters'=>$oomi_contact->DesignatoryLetters,
						'mepr_title_name'=>strtolower($oomi_contact->TitleName),
						'mepr_phone_number'=>$oomi_contact->PrimaryTelephone ? $oomi_contact->PrimaryTelephone : $oomi_contact->SecondaryTelephone,
						'mepr_email'=>$oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail) ? $oomi_contact->PrimaryEmail : ($oomi_contact->SecondaryEmail && is_email($oomi_contact->SecondaryEmail) ? $oomi_contact->SecondaryEmail : $oomi_contact->PrimaryEmail),
						'mepr_mobile'=>$oomi_contact->Mobile,
						'mepr_middle_name'=>$oomi_contact->MiddleName,
						'mepr_preferred_name'=>$oomi_contact->PrefferedName,
						'mepr_fax'=>$oomi_contact->Fax,
						
						'billing_company'=>$oomi_contact->MainAccountName,
						'mepr_business_telephone'=>$oomi_contact->PrimaryTelephone ? $oomi_contact->PrimaryTelephone : ($oomi_contact->SecondaryTelephone ? $oomi_contact->SecondaryTelephone : $oomi_contact->Mobile),
						'mepr_business_fax'=>$oomi_contact->Fax,
						'mepr_business_email'=>$oomi_contact->PreferredBusinessEmail=='Y' && $oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail) ? $oomi_contact->PrimaryEmail : ($oomi_contact->SecondaryEmail && is_email($oomi_contact->SecondaryEmail) ? $oomi_contact->SecondaryEmail : $oomi_contact->PrimaryEmail),
						'mepr_job_title'=>$oomi_contact->DirectoryJobTitle,
						'mepr_date_of_birth'=>str_replace('.000', '', $oomi_contact->DateOfBirth),
						'mepr_user_message'=>$oomi_contact->CreditControlNote,
						'mepr_preferred_address'=>$oomi_contact->PreferredBusinessAddress=='Y' ? 'business' : 'personal',
						'mepr_preferred_email'=>$oomi_contact->PreferredBusinessEmail=='Y' ? 'business' : 'personal',
						'mepr_fellows_directory_opt_in'=>$oomi_contact->DirectoryOptIn=='Y' ? 'on' : ''
					);
					$append_mailing_addr = true;
					$append_billing_addr = true;
					/*if ($is_update) {
						if ($oomi_contact->PreferredPersonalAddress!='Y') {
							$append_mailing_addr = false;
						}
						if ($oomi_contact->PreferredBusinessAddress!='Y') {
							$append_billing_addr = false;
						}
					}*/
					if ($append_mailing_addr) {
						$arr = array_merge($arr, array(
							'mepr-address-one'=>$oomi_contact->MailingAddressLine1,
							'mepr-address-two'=>$oomi_contact->MailingAddressLine2,
							'mepr_address_line_3'=>$oomi_contact->MailingAddressLine3,
							'mepr_address_line_4'=>$oomi_contact->MailingAddressLine4,
							'mepr-address-city'=>$oomi_contact->MailingAddressTown,
							'mepr-address-country'=>$oomi_contact->MailingAddressCountryName,
							'mepr-address-state'=>$oomi_contact->MailingAddressCountyName,
							'mepr-address-zip'=>$oomi_contact->MailingAddressPostcode,
						));
					}
					if ($append_billing_addr) {
						$arr = array_merge($arr, array(
							'mepr_business_postcode'=>$oomi_contact->BillingAddressPostcode,
							'mepr_business_address_1'=>$oomi_contact->BillingAddressLine1,
							'mepr_business_address_2'=>$oomi_contact->BillingAddressLine2,
							'mepr_business_address_3'=>$oomi_contact->BillingAddressLine3.($oomi_contact->BillingAddressLine4 ? ', '.$oomi_contact->BillingAddressLine4 : ''),
							'mepr_business_town'=>$oomi_contact->BillingAddressTown,
							'mepr_business_country'=>$oomi_contact->BillingAddressCountryName,
							'mepr_business_county'=>$oomi_contact->BillingAddressCountyName,
						));
					}
					foreach ($arr as $meta_key =>$value) {
						if ($meta_key=='mepr-address-country') {
							$key_country=false;
							if ($oomi_contact->MailingAddressCountryName && ($key_country=array_search($oomi_contact->MailingAddressCountryName, $all_countries))!==false) {
								$value = $key_country;
							}
						}
						if ($meta_key=='mepr-address-state') {
							if ($oomi_contact->MailingAddressCountyName && $key_country && array_key_exists($key_country, $all_counties) && ($key_county=array_search($oomi_contact->MailingAddressCountyName, $all_counties[$key_country]))!==false) {
								$value = $key_county;
							}
						}
						if ($meta_key=='mepr_business_country') {
							$key_country=false;
							if ($oomi_contact->BillingAddressCountryName && ($key_country=array_search($oomi_contact->BillingAddressCountryName, $all_countries))!==false) {
								$value = $key_country;
							}
						}
						if ($meta_key=='mepr_business_county') {
							if ($oomi_contact->BillingAddressCountyName && $key_country && array_key_exists($key_country, $all_counties) && ($key_county=array_search($oomi_contact->BillingAddressCountyName, $all_counties[$key_country]))!==false) {
								$value = $key_county;
							}
						}
						if (!$is_update) {
							if (!is_numeric($value)) $value = "'".esc_sql($value)."'";
							$insert_sql .= "($wp_user_id,'$meta_key',$value),";
						} else {
							update_user_meta($wp_user_id, $meta_key, $value);
						}
					}
					if (!$is_update) {
						$insert_sql = substr($insert_sql,0,-1);
						$wpdb->query($insert_sql);
					}
					if ($oomi_contact->ContactStatusName!='Active') {
						$wp_capabilities = get_user_meta($wp_user_id, 'wp_capabilities', true);
						$wp_capabilities['archived']=true;
						update_user_meta($wp_user_id, 'wp_capabilities', $wp_capabilities);
					} else {
						$wp_capabilities = get_user_meta($wp_user_id, 'wp_capabilities', true);
						if (!$wp_capabilities) {
							update_user_meta($wp_user_id, 'wp_capabilities', array(get_option('default_role','subscriber')=>true));
						} else if (array_key_exists('archived', $wp_capabilities) && $wp_capabilities['archived']) {
							$wp_capabilities['archived']=false;
							update_user_meta($wp_user_id, 'wp_capabilities', $wp_capabilities);
						}
					}
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now);
	}
	private function syncOomiDeleteContactsNoLongerInOOMI() {
		global $wpdb;
		$identifier = 'ContactsDeleted';
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		require_once(ABSPATH.'wp-admin/includes/user.php');
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'CONTACT',
						'DateType'=>'DateDeleted',
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'CONTACT',
				'DateType'=>'DateDeleted',
				'FromDate'=>$last_sync_started_at != '1970-01-01 00:00:00' ? $last_sync_started_at : date('Y-m-d H:i:s', strtotime('-20 mins')),
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_item) {
				if (!($wp_user_id=$wpdb->get_var($wpdb->prepare('SELECT user_id FROM wp_usermeta WHERE meta_key=\'OOMI_Contact_RecordId\' AND meta_value=%d',$oomi_item->RecordId)))) {
					continue;
				}
				$member = new MeprUser($wp_user_id);
				$member->ID=$wp_user_id;
				if (!$member->delete_member_data() || !wp_delete_user($wp_user_id)) {
					$first_name = get_user_meta($wp_user_id, 'first_name', true);
					$last_name = get_user_meta($wp_user_id, 'last_name', true);
					$mepr_email = get_user_meta($wp_user_id, 'mepr_email', true);
					$MemberId = get_user_meta($wp_user_id, 'OOMI_Member_MemberId', true);
					$delete_failed_arr[] = $first_name.' '.$last_name.', Email: '.$mepr_email.', user_id: '.$wp_user_id.', MemberId: '.$MemberId.', OOMI_Contact_RecordId='.$oomi_item->RecordId;
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now, $delete_failed_arr);
	}
	private function syncOomiContacts() {
		//Contacts are only updated, new Contacts are inserted from the above Members sync
		$this->syncOomiContactsRun('ContactsModified', 'DateModified');
	}
	private function syncOomiContactsRun($identifier, $DateType) {
		global $wpdb;
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		if ($last_sync_started_at == '1970-01-01 00:00:00' && $DateType=='DateModified') {
			$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, false, $insert_failed_arr, $update_failed_arr, $now);
			return;
		}
		add_filter('send_email_change_email', function ($send_it, $user, $userdata) {
			$send_it=false;
			return $send_it;
		},10,3);
		add_filter('send_password_change_email', function ($send_it, $user, $userdata) {
			$send_it=false;
			return $send_it;
		},10,3);
		$all_countries = null;
		$all_counties = null;
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'CONTACT',
						'DateType'=>$DateType,
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'CONTACT',
				'DateType'=>$DateType,
				'FromDate'=>$last_sync_started_at,
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>30
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_contact) {
				$fields = array(
					'EntityName'=>'CONTACT',
					'Fields'=>'*',
					'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$oomi_contact->RecordId]),
					'Logic'=>'1',
					'PageNo'=>1,
					'PageSize'=>1
				);
				$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
				if (!$resp2 || $resp2->Error->ErrorCode != 200) {
					continue;
				}
				if (!$resp2->Records) continue;
				$oomi_contact = $resp2->Records[0];
				if (!$oomi_contact->LoginUserName || (!($oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail)) && !($oomi_contact->SecondaryEmail && is_email($oomi_contact->SecondaryEmail)))) {
					$insert_failed_arr[] = $oomi_contact->FirstName.' '.$oomi_contact->LastName.', LoginUserName: '.$oomi_contact->LoginUserName.', Email: '.($oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail) ? $oomi_contact->PrimaryEmail : ($oomi_contact->SecondaryEmail && is_email($oomi_contact->SecondaryEmail) ? $oomi_contact->SecondaryEmail : $oomi_contact->PrimaryEmail)).', wp_user_id=, OOMI_Contact_RecordId='.$oomi_contact->RecordId.', Error: The user could not be processed as the oomi contact does not have valid LoginUserName and/or PrimaryEmail/SecondaryEmail';
					continue;
				}
				$oomi_member=null;
				$wp_user_id=$wpdb->get_var($wpdb->prepare('SELECT user_id FROM wp_usermeta WHERE meta_key=\'OOMI_Contact_RecordId\' AND meta_value=%d',$oomi_contact->RecordId));
				if ($oomi_contact->MemberId) {
					$fields = array(
						'EntityName'=>'MEMBER',
						'Fields'=>'*',
						'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$oomi_contact->MemberId], (object)["Field"=>"Archive","Operator"=>"4","Rank"=>"2","Value"=>'Y']),
						'Logic'=>'1 AND 2',
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
					if (!$resp2 || ($resp2->Error->ErrorCode != 200 && $resp2->Error->ErrorCode != 700)) {
						continue;
					}
					if ($resp2->Records) { //the assoc member to this contact
						$oomi_member=$resp2->Records[0];
					}
				}
				$member = new MeprUser($wp_user_id);
				if ($wp_user_id) $member->ID=$wp_user_id;
				//always use the personal email
				$member->load_from_array(array('user_login'=>$oomi_contact->LoginUserName, 'user_email'=>$oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail) ? $oomi_contact->PrimaryEmail : ($oomi_contact->SecondaryEmail && is_email($oomi_contact->SecondaryEmail) ? $oomi_contact->SecondaryEmail : $oomi_contact->PrimaryEmail), 'first_name'=>$oomi_contact->FirstName, 'last_name'=>$oomi_contact->LastName));
				$member->send_notification = false;
				$transaction = null;
				if ($oomi_member) {
					if (!($membership_type_post_id=$wpdb->get_var($wpdb->prepare('SELECT post_id FROM wp_postmeta WHERE meta_key=\'OOMI_MEMBER_Category_RecordId\' AND meta_value=%d',$oomi_member->Category)))) $membership_type_post_id=0;
					$NextRenewalDate = str_replace('.000', '', $oomi_member->NextRenewalDate);
					$transaction = new MeprTransaction();
					if ($wp_user_id && (($trans_row = $wpdb->get_row($wpdb->prepare('SELECT t.id,t.created_at,t.expires_at FROM wp_mepr_transactions t JOIN wp_posts p ON p.ID=t.product_id WHERE t.user_id=%d AND t.status IN (\''.implode('\',\'', array(MeprTransaction::$complete_str, MeprTransaction::$confirmed_str)).'\') AND t.expires_at=\''.MeprUtils::db_lifetime().'\' AND p.post_status=\'publish\' ORDER BY t.expires_at DESC LIMIT 1',$wp_user_id))) || ($trans_row = $wpdb->get_row($wpdb->prepare('SELECT id,created_at,expires_at FROM wp_mepr_transactions WHERE user_id=%d AND status IN (\''.implode('\',\'', array(MeprTransaction::$complete_str, MeprTransaction::$confirmed_str)).'\') ORDER BY expires_at DESC LIMIT 1',$wp_user_id))) || ($trans_row = $wpdb->get_row($wpdb->prepare('SELECT id,created_at,expires_at FROM wp_mepr_transactions WHERE user_id=%d ORDER BY id DESC LIMIT 1',$wp_user_id))))) {
						if (($trans_row->expires_at=='0000-00-00 00:00:00' && ($NextRenewalDate=='0000-00-00 00:00:00' || $NextRenewalDate=='')) || ($trans_row->expires_at!='0000-00-00 00:00:00' && $NextRenewalDate!='0000-00-00 00:00:00' && $NextRenewalDate!='' && strtotime($NextRenewalDate) <= strtotime($trans_row->expires_at) + (in_array(date('m'), ['11','12']) ? 60*60*24*366 : 0))) {
							$transaction->id = $trans_row->id;
							$created_at = $trans_row->created_at;
						} else {
							if ($trans_row->expires_at != MeprUtils::db_lifetime()) $created_at = $trans_row->expires_at; else $created_at = $now;
						}
					} else {
						$created_at = str_replace('.000', '', $oomi_member->JoinDate);
					}
					$transaction->load_from_array(array('product_id'=>$membership_type_post_id, 'amount'=>$oomi_member->LastPaymentAmount, 'total'=>$oomi_member->LastPaymentAmount, 'status'=>'complete', 'gateway'=>'manual', 'created_at'=>$created_at, 'expires_at'=>$NextRenewalDate));
					$transaction->send_welcome = false;
				}
				try {
					$is_update = $wp_user_id;
					$wp_user_id = $member->store();
					//$member->store() - for update uses wp_update_user -> wp_insert_user with ID - which on update does not update user_login hence we update it here
					if ($is_update) {
						$wpdb->update('wp_users', ['user_login'=>$oomi_contact->LoginUserName],['ID'=>$wp_user_id]);
					}
					if ($transaction) {
						$transaction->user_id = $member->ID;
						$transaction->store();
					}
				} catch(Exception $e) {
					if ($wp_user_id) {
						$update_failed_arr[] = $oomi_contact->FirstName.' '.$oomi_contact->LastName.', Email: '.($oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail) ? $oomi_contact->PrimaryEmail : ($oomi_contact->SecondaryEmail && is_email($oomi_contact->SecondaryEmail) ? $oomi_contact->SecondaryEmail : $oomi_contact->PrimaryEmail)).', wp_user_id='.$wp_user_id.', OOMI_Contact_RecordId='.$oomi_contact->RecordId.', Error: ' . $e->getMessage();
					} else {
						$insert_failed_arr[] = $oomi_contact->FirstName.' '.$oomi_contact->LastName.', Email: '.($oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail) ? $oomi_contact->PrimaryEmail : ($oomi_contact->SecondaryEmail && is_email($oomi_contact->SecondaryEmail) ? $oomi_contact->SecondaryEmail : $oomi_contact->PrimaryEmail)).', wp_user_id=, OOMI_Contact_RecordId='.$oomi_contact->RecordId.', Error: ' . $e->getMessage();
					}
				}
				if (is_wp_error($wp_user_id)) {
					if ($wp_user_id) {
						$update_failed_arr[] = $oomi_contact->FirstName.' '.$oomi_contact->LastName.', Email: '.($oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail) ? $oomi_contact->PrimaryEmail : ($oomi_contact->SecondaryEmail && is_email($oomi_contact->SecondaryEmail) ? $oomi_contact->SecondaryEmail : $oomi_contact->PrimaryEmail)).', wp_user_id='.$wp_user_id.', OOMI_Contact_RecordId='.$oomi_contact->RecordId.', Error: ' . $wp_user_id->get_error_message();
					} else {
						$insert_failed_arr[] = $oomi_contact->FirstName.' '.$oomi_contact->LastName.', Email: '.($oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail) ? $oomi_contact->PrimaryEmail : ($oomi_contact->SecondaryEmail && is_email($oomi_contact->SecondaryEmail) ? $oomi_contact->SecondaryEmail : $oomi_contact->PrimaryEmail)).', wp_user_id=, OOMI_Contact_RecordId='.$oomi_contact->RecordId.', Error: ' . $wp_user_id->get_error_message();
					}
					$wp_user_id=false;
				}
				if ($wp_user_id) {
					if (!$all_countries) $all_countries = MeprUtils::countries();
					if (!$all_counties) $all_counties = MeprUtils::states();
					if ($oomi_member) {
						$sql = $wpdb->prepare("SELECT SUM(t.total) FROM wp_mepr_transactions t WHERE t.user_id = %d AND t.status IN (%s,%s)", $wp_user_id, MeprTransaction::$complete_str, MeprTransaction::$confirmed_str);
						$total_spent = MeprUtils::format_float($wpdb->get_var($sql));
						$wpdb->query($wpdb->prepare('UPDATE wp_mepr_members SET created_at=%s, updated_at=%s, total_spent=%f WHERE user_id=%d',$oomi_member->DateCreated ? DateTime::createFromFormat('d/m/Y H:i:s', $oomi_member->DateCreated)->format('Y-m-d H:i:s') : $now, $oomi_member->DateModified ? DateTime::createFromFormat('d/m/Y H:i:s', $oomi_member->DateModified)->format('Y-m-d H:i:s') : $now, $total_spent, $wp_user_id));
					}
					//we want to build insert sql for a large imports to avoid script timeout
					if (!$is_update) $insert_sql = 'INSERT INTO wp_usermeta (user_id, meta_key, meta_value) VALUES ';
					$arr = array(
						'OOMI_last_sync'=>$now,
						'OOMI_Contact_RecordId'=>$oomi_contact->RecordId,
						'OOMI_Contact_MainAccount_RecordId'=>$oomi_contact->MainAccount,
						'OOMI_Contact_DesignatoryLetters'=>$oomi_contact->DesignatoryLetters,
						'mepr_title_name'=>strtolower($oomi_contact->TitleName),
						'mepr_phone_number'=>$oomi_contact->PrimaryTelephone ? $oomi_contact->PrimaryTelephone : $oomi_contact->SecondaryTelephone,
						'mepr_email'=>$oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail) ? $oomi_contact->PrimaryEmail : ($oomi_contact->SecondaryEmail && is_email($oomi_contact->SecondaryEmail) ? $oomi_contact->SecondaryEmail : $oomi_contact->PrimaryEmail),
						'mepr_mobile'=>$oomi_contact->Mobile,
						'mepr_middle_name'=>$oomi_contact->MiddleName,
						'mepr_preferred_name'=>$oomi_contact->PrefferedName,
						'mepr_fax'=>$oomi_contact->Fax,
						
						'billing_company'=>$oomi_contact->MainAccountName,
						'mepr_business_telephone'=>$oomi_contact->PrimaryTelephone ? $oomi_contact->PrimaryTelephone : ($oomi_contact->SecondaryTelephone ? $oomi_contact->SecondaryTelephone : $oomi_contact->Mobile),
						'mepr_business_fax'=>$oomi_contact->Fax,
						'mepr_business_email'=>$oomi_contact->PreferredBusinessEmail=='Y' && $oomi_contact->PrimaryEmail && is_email($oomi_contact->PrimaryEmail) ? $oomi_contact->PrimaryEmail : ($oomi_contact->SecondaryEmail && is_email($oomi_contact->SecondaryEmail) ? $oomi_contact->SecondaryEmail : $oomi_contact->PrimaryEmail),
						'mepr_job_title'=>$oomi_contact->DirectoryJobTitle,
						'mepr_date_of_birth'=>str_replace('.000', '', $oomi_contact->DateOfBirth),
						'mepr_user_message'=>$oomi_contact->CreditControlNote,
						'mepr_preferred_address'=>$oomi_contact->PreferredBusinessAddress=='Y' ? 'business' : 'personal',
						'mepr_preferred_email'=>$oomi_contact->PreferredBusinessEmail=='Y' ? 'business' : 'personal',
						'mepr_fellows_directory_opt_in'=>$oomi_contact->DirectoryOptIn=='Y' ? 'on' : ''
					);
					if ($oomi_member) {
						$arr['OOMI_Member_RecordId']=$oomi_member->RecordId;
						$arr['OOMI_Member_MemberId']=$oomi_member->MemberId;
//						$arr['OOMI_Member_TotalOutstanding']=$oomi_member->TotalOutstanding; //Update it only from the Member so the GC sub amount is updated as well
						$arr['OOMI_Member_PaymentMethodName']=$oomi_member->PaymentMethodName;
						$arr['OOMI_Member_LastPaymentMethodName']=$oomi_member->LastPaymentMethodName;
						$arr['OOMI_Member_ProformaInvoiceUrl']=$oomi_member->ProformaInvoiceUrl;
						$arr['ioh_course_end_date']=str_replace('.000', '',$oomi_member->CourseEndDate);
					}
					$append_mailing_addr = true;
					$append_billing_addr = true;
					/*if ($oomi_contact->PreferredPersonalAddress!='Y') {
						$append_mailing_addr = false;
					}
					if ($oomi_contact->PreferredBusinessAddress!='Y') {
						$append_billing_addr = false;
					}*/
					if ($append_mailing_addr) {
						$arr = array_merge($arr, array(
							'mepr-address-one'=>$oomi_contact->MailingAddressLine1,
							'mepr-address-two'=>$oomi_contact->MailingAddressLine2,
							'mepr_address_line_3'=>$oomi_contact->MailingAddressLine3,
							'mepr_address_line_4'=>$oomi_contact->MailingAddressLine4,
							'mepr-address-city'=>$oomi_contact->MailingAddressTown,
							'mepr-address-country'=>$oomi_contact->MailingAddressCountryName,
							'mepr-address-state'=>$oomi_contact->MailingAddressCountyName,
							'mepr-address-zip'=>$oomi_contact->MailingAddressPostcode,
						));
					}
					if ($append_billing_addr) {
						$arr = array_merge($arr, array(
							'mepr_business_postcode'=>$oomi_contact->BillingAddressPostcode,
							'mepr_business_address_1'=>$oomi_contact->BillingAddressLine1,
							'mepr_business_address_2'=>$oomi_contact->BillingAddressLine2,
							'mepr_business_address_3'=>$oomi_contact->BillingAddressLine3.($oomi_contact->BillingAddressLine4 ? ', '.$oomi_contact->BillingAddressLine4 : ''),
							'mepr_business_town'=>$oomi_contact->BillingAddressTown,
							'mepr_business_country'=>$oomi_contact->BillingAddressCountryName,
							'mepr_business_county'=>$oomi_contact->BillingAddressCountyName,
						));
					}
					foreach ($arr as $meta_key =>$value) {
						if ($meta_key=='mepr-address-country') {
							$key_country=false;
							if ($oomi_contact->MailingAddressCountryName && ($key_country=array_search($oomi_contact->MailingAddressCountryName, $all_countries))!==false) {
								$value = $key_country;
							}
						}
						if ($meta_key=='mepr-address-state') {
							if ($oomi_contact->MailingAddressCountyName && $key_country && array_key_exists($key_country, $all_counties) && ($key_county=array_search($oomi_contact->MailingAddressCountyName, $all_counties[$key_country]))!==false) {
								$value = $key_county;
							}
						}
						if ($meta_key=='mepr_business_country') {
							$key_country=false;
							if ($oomi_contact->BillingAddressCountryName && ($key_country=array_search($oomi_contact->BillingAddressCountryName, $all_countries))!==false) {
								$value = $key_country;
							}
						}
						if ($meta_key=='mepr_business_county') {
							if ($oomi_contact->BillingAddressCountyName && $key_country && array_key_exists($key_country, $all_counties) && ($key_county=array_search($oomi_contact->BillingAddressCountyName, $all_counties[$key_country]))!==false) {
								$value = $key_county;
							}
						}
						if (!$is_update) {
							if (!is_numeric($value)) $value = "'".esc_sql($value)."'";
							$insert_sql .= "($wp_user_id,'$meta_key',$value),";
						} else {
							update_user_meta($wp_user_id, $meta_key, $value);
						}
					}
					if (!$is_update) {
						$insert_sql = substr($insert_sql,0,-1);
						$wpdb->query($insert_sql);
					}
					if ($oomi_contact->ContactStatusName!='Active') {
						$wp_capabilities = get_user_meta($wp_user_id, 'wp_capabilities', true);
						$wp_capabilities['archived']=true;
						update_user_meta($wp_user_id, 'wp_capabilities', $wp_capabilities);
					} else if (!$is_update) {
						$wp_capabilities = get_user_meta($wp_user_id, 'wp_capabilities', true);
						if (!$wp_capabilities) {
							update_user_meta($wp_user_id, 'wp_capabilities', array(get_option('default_role','subscriber')=>true));
						} else if (array_key_exists('archived', $wp_capabilities) && $wp_capabilities['archived']) {
							$wp_capabilities['archived']=false;
							update_user_meta($wp_user_id, 'wp_capabilities', $wp_capabilities);
						}
					}
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now);
	}
	private function syncOomiVATRATES() {
		$this->syncOomiVATRATESRun('VATRATESModified', 'DateModified');
		$this->syncOomiVATRATESRun('VATRATESCreated', 'DateCreated');
	}
	private function syncOomiVATRATESRun($identifier, $DateType) {
		global $wpdb;
		$woocommerce_tax_classes = get_option('woocommerce_tax_classes');
		if (!$woocommerce_tax_classes) $woocommerce_tax_classes = array(); else $woocommerce_tax_classes = explode("\n",$woocommerce_tax_classes);
		//remove all OOMI classes, then add them back if they still exist in OOMI
		$thecount = count($woocommerce_tax_classes);
		for ($i=0;$i<$thecount;$i++) {
			if (strpos($woocommerce_tax_classes[$i], 'OOMI') !== false) {
				unset($woocommerce_tax_classes[$i]);
			}
		}
		$results = $wpdb->get_results("SELECT tax_rate_id,tax_rate_name FROM wp_woocommerce_tax_rates WHERE OOMI_VAT_RATE_RecordId IS NULL OR OOMI_VAT_RATE_RecordId=''");
		foreach ($results as $result) {
			WC_Tax::_delete_tax_rate($result->tax_rate_id);
			WC_Tax::delete_tax_class_by('name', $result->tax_rate_name);
		}
		$results = $wpdb->get_results("SELECT tax_rate_id,tax_rate_name,OOMI_VAT_RATE_RecordId FROM wp_woocommerce_tax_rates WHERE OOMI_VAT_RATE_RecordId IS NOT NULL AND OOMI_VAT_RATE_RecordId!=''");
		foreach ($results as $result) {
			$fields = array(
				'EntityName'=>'VAT_RATE',
				'Fields'=>'ShortDescription',
				'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$result->OOMI_VAT_RATE_RecordId]),
				'Logic'=>'1',
				'PageNo'=>1,
				'PageSize'=>'20',
			);
			$resp=OOMI::OomiRunAPI('GetEntity', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 700)) {
				continue;
			}
			if (!$resp->Records) { //the tax rate no longer exist in oomi
				WC_Tax::_delete_tax_rate($result->tax_rate_id);
				WC_Tax::delete_tax_class_by('name', $result->tax_rate_name);
			} else {
				$woocommerce_tax_classes[]='OOMI '.$resp->Records[0]->ShortDescription;
			}
		}
		//no need for check here if there newly modified records meantime. Highly unlikely
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		if ($last_sync_started_at == '1970-01-01 00:00:00' && $DateType=='DateModified') {
			$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, false, $insert_failed_arr, $update_failed_arr, $now);
			return;
		}
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				break;
			}
			$fields=array(
				'EntityName'=>'VAT_RATE',
				'DateType'=>$DateType,
				'FromDate'=>$last_sync_started_at,
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			//foreach oomi vat rate create one new tax class with one vat rate (as VAT rates in oomi are not split by location as they in woocommerce)
			foreach ($resp->Records as $oomi_vatrate) {
				$fields = array(
					'EntityName'=>'VAT_RATE',
					'Fields'=>'*',
					'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$oomi_vatrate->RecordId]),
					'Logic'=>'1',
					'PageNo'=>1,
					'PageSize'=>'1',
				);
				$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
				if (!$resp2 || $resp2->Error->ErrorCode != 200) {
					continue;
				}
				$oomi_vatrate = $resp2->Records[0];
				if (!in_array('OOMI '.$oomi_vatrate->ShortDescription,$woocommerce_tax_classes)) $woocommerce_tax_classes[] = 'OOMI '.$oomi_vatrate->ShortDescription;
				
				$current_class = 'OOMI '.$oomi_vatrate->ShortDescription;
				if (!$wpdb->get_var("SELECT tax_rate_class_id FROM wp_wc_tax_rate_classes WHERE name='".esc_sql($current_class)."'")) {
					$resp=WC_Tax::create_tax_class($current_class);
					if (!is_wp_error($resp)) $current_class=$resp['name'];
				} else  $current_class = WC_Tax::format_tax_rate_class($current_class);
				$data = array(
					'tax_rate'=>wc_format_decimal($oomi_vatrate->Percentage),
					'tax_rate_name'=>'OOMI '.$oomi_vatrate->ShortDescription,
					'tax_rate_class'=>$current_class
				);
				if (!($tax_rate_id=$wpdb->get_var('SELECT tax_rate_id FROM wp_woocommerce_tax_rates WHERE OOMI_VAT_RATE_RecordId='.$oomi_vatrate->RecordId))) {
					$data['tax_rate_country']='';
					$data['tax_rate_state']='';
					$data['tax_rate_priority']=1;
					$data['tax_rate_compound']=0;
					$data['tax_rate_shipping']=1;
					$data['tax_rate_order']=0;
					$data['OOMI_VAT_RATE_RecordId']=$oomi_vatrate->RecordId;
				}
				//code below copied from wp-content/plugins/woocommerce/includes/class-wc-ajax.php
				if (!$tax_rate_id) {
					$tax_rate_id = WC_Tax::_insert_tax_rate($data);
				} else {
					WC_Tax::_update_tax_rate($tax_rate_id, $data);
				}
				/*
				if ( isset( $data['postcode'] ) ) {
					$postcode = array_map( 'wc_clean', $data['postcode'] );
					$postcode = array_map( 'wc_normalize_postcode', $postcode );
					WC_Tax::_update_tax_rate_postcodes( $tax_rate_id, $postcode );
				}
				if ( isset( $data['city'] ) ) {
					WC_Tax::_update_tax_rate_cities( $tax_rate_id, array_map( 'wc_clean', $data['city'] ) );
				}*/
			}
		}
		update_option('woocommerce_tax_classes', $woocommerce_tax_classes ? implode("\n",array_values($woocommerce_tax_classes)) : '');
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now);
	}
	
	private function syncOomiDeleteCPDEntriesNoLongerInOOMI() {
		if (!self::can_thesync_cronjob_run()) return;
		global $wpdb;
		$identifier = 'CPDEntriesDeleted';
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'CONTACT_CPD_DETAIL',
						'DateType'=>'DateDeleted',
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'CONTACT_CPD_DETAIL',
				'DateType'=>'DateDeleted',
				'FromDate'=>$last_sync_started_at != '1970-01-01 00:00:00' ? $last_sync_started_at : date('Y-m-d H:i:s', strtotime('-20 mins')),
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_item) {
				if (!($user_entry_id=$wpdb->get_var($wpdb->prepare('SELECT user_entry_id FROM dd_cpd_user_entries_meta WHERE meta_key=\'OOMI_CONTACT_CPD_DETAIL_RecordId\' AND meta_value=%d',$oomi_item->RecordId)))) {
					continue;
				}
				if (!$wpdb->query('DELETE FROM dd_cpd_user_entries WHERE id='.$user_entry_id)) {
					$delete_failed_arr[] = 'user_entry_id: '.$user_entry_id.', RecordId:'.$oomi_item->RecordId.' - DB delete failed - '.$wpdb->last_error;
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now, $delete_failed_arr);
	}
	private function syncOomiCPDEntries() {
		if (!self::can_thesync_cronjob_run()) return;
		$this->syncOomiCPDEntriesRun('CPDEntriesModified', 'DateModified');
		$this->syncOomiCPDEntriesRun('CPDEntriesCreated', 'DateCreated');
	}
	private function syncOomiCPDEntriesRun($identifier, $DateType) {
		global $wpdb;
		$pre_sync_vars = $this->oomi_pre_sync_vars($identifier);
		extract($pre_sync_vars);
		if ($last_sync_started_at == '1970-01-01 00:00:00' && $DateType=='DateModified' || !($current_cycle_id = dd_cpd::get_current_cycle(['cycle_id']))) {
			$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, false, $insert_failed_arr, $update_failed_arr, $now);
			return;
		}
		while ($there_are_still_records) {
			if ($count_pages > self::MAX_OOMI_PAGES_TO_RUN) {
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', $PageNo);
				//check if there newly modified records meantime
				if ($PageNo>$count_pages && $last_sync_ran_at && !get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at')) {
					$fields=array(
						'EntityName'=>'CONTACT_CPD_DETAIL',
						'DateType'=>$DateType,
						'FromDate'=>$last_sync_ran_at,
						'ToDate'=>$now,
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
					if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
						$are_all_oomi_queries_successful = false;break;
					}
					if ($resp->Records) { //there are newly modified records
						update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at', $last_sync_ran_at);
					}
				}
				break;
			}
			$fields=array(
				'EntityName'=>'CONTACT_CPD_DETAIL',
				'DateType'=>$DateType,
				'FromDate'=>$last_sync_started_at,
				'ToDate'=>$now,
				'PageNo'=>$PageNo,
				'PageSize'=>40
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 800)) {
				$are_all_oomi_queries_successful = false;break;
			}
			if ($resp->Details->TotalPages <= $PageNo) {
				$there_are_still_records = false;
				update_option('ioh_OOMI_'.$identifier.'_last_PageNo', 1);
			}
			$PageNo++;$count_pages++;
			foreach ($resp->Records as $oomi_item) {
				$fields = array(
					'EntityName'=>'CONTACT_CPD_DETAIL',
					'Fields'=>'*',
					'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$oomi_item->RecordId]),
					'Logic'=>'1',
					'PageNo'=>1,
					'PageSize'=>'1',
				);
				$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
				if (!$resp2 || $resp2->Error->ErrorCode != 200) {
					continue;
				}
				$oomi_item = $resp2->Records[0];
				if (!($wp_user_id = $wpdb->get_var('SELECT user_id FROM wp_usermeta WHERE meta_key=\'OOMI_Contact_RecordId\' AND meta_value=\''.$oomi_item->Contact.'\''))) {
					//this contact does not exist yet in the website
					$insert_failed_arr[]= 'CPD entry ShortDescription: "'.$oomi_item->ShortDescription. '" (RecordId: '.$oomi_item->RecordId.') - its contact: '.$oomi_item->ContactName.' ('.$oomi_item->Contact.') was not found in the website';
					continue;
				}
				
				$user_entry_id=false;
				$DateModified = $oomi_item->DateModified ? DateTime::createFromFormat('d/m/Y H:i:s', $oomi_item->DateModified)->format('Y-m-d H:i:s') : $now;
				//$oomi_item->CpdHours is a number of minutes
				$points_or_hours = dd_cpd::convert_seconds_to_h_m_format(ceil($oomi_item->CpdHours)*60);
				if (!($user_entry_id=$wpdb->get_var($wpdb->prepare('SELECT user_entry_id FROM dd_cpd_user_entries_meta WHERE meta_key=\'OOMI_CONTACT_CPD_DETAIL_RecordId\' AND meta_value=%d',$oomi_item->RecordId)))) {
					$DateCreated = $oomi_item->DateCreatedOn ? DateTime::createFromFormat('d/m/Y H:i:s', $oomi_item->DateCreatedOn)->format('Y-m-d H:i:s') : $now;
					if ($wpdb->get_var($wpdb->prepare('SELECT id FROM dd_cpd_user_entries WHERE title=%s AND wp_user_id=%d',$oomi_item->ShortDescription,$wp_user_id))) {
						$wp_user = get_user_by('id', $wp_user_id);
						$insert_failed_arr[]= 'CPD entry ShortDescription: "'.$oomi_item->ShortDescription. '" (RecordId: '.$oomi_item->RecordId.') already exists for contact: '.$oomi_item->ContactName.' ('.$oomi_item->Contact.'), email: '.$wp_user->user_email.', wp_user_id: '.$wp_user_id;
						continue;
					}
					if (!$wpdb->insert('dd_cpd_user_entries', ['cycle_id'=>$current_cycle_id, 'wp_user_id'=>$wp_user_id, 'date_created'=>$DateCreated, 'date_modified'=>$DateModified, 'title'=>$oomi_item->ShortDescription, 'activity_type'=>null, 'points_or_hours'=>$points_or_hours, 'date'=>str_replace('.000', '', $oomi_item->DateAwarded), 'reason'=>$oomi_item->Reason, 'learning_outcome'=>$oomi_item->WhatDidIAchieve, 'work_completed'=>$oomi_item->WhatDidIDo])) {
						$wp_user = get_user_by('id', $wp_user_id);
						$insert_failed_arr[]= 'CPD entry ShortDescription: "'.$oomi_item->ShortDescription. '" (RecordId: '.$oomi_item->RecordId.'), contact: '.$oomi_item->ContactName.' ('.$oomi_item->Contact.'), email: '.$wp_user->user_email.', wp_user_id: '.$wp_user_id.' - DB insert failed - '.$wpdb->last_error;
						$user_entry_id=false;
					} else {
						$user_entry_id=$wpdb->insert_id;
					}
				} else {
					if ($wpdb->get_var($wpdb->prepare('SELECT id FROM dd_cpd_user_entries WHERE title=%s AND wp_user_id=%d AND id!=%d',$oomi_item->ShortDescription,$wp_user_id,$user_entry_id))) {
						$wp_user = get_user_by('id', $wp_user_id);
						$update_failed_arr[]= 'CPD entry ShortDescription: "'.$oomi_item->ShortDescription. '" (RecordId: '.$oomi_item->RecordId.') already exists for contact: '.$oomi_item->ContactName.' ('.$oomi_item->Contact.'), email: '.$wp_user->user_email.', wp_user_id: '.$wp_user_id;
						continue;
					}
					if ($wpdb->update('dd_cpd_user_entries', ['date_modified'=>$DateModified, 'title'=>$oomi_item->ShortDescription, 'points_or_hours'=>$points_or_hours, 'date'=>str_replace('.000', '', $oomi_item->DateAwarded), 'reason'=>$oomi_item->Reason, 'learning_outcome'=>$oomi_item->WhatDidIAchieve, 'work_completed'=>$oomi_item->WhatDidIDo], ['cycle_id'=>$current_cycle_id, 'wp_user_id'=>$wp_user_id, 'id'=>$user_entry_id]) === false) {
						$wp_user = get_user_by('id', $wp_user_id);
						$update_failed_arr[]= 'CPD entry ShortDescription: "'.$oomi_item->ShortDescription. '" (RecordId: '.$oomi_item->RecordId.'), contact: '.$oomi_item->ContactName.' ('.$oomi_item->Contact.'), email: '.$wp_user->user_email.', wp_user_id: '.$wp_user_id.' - DB update failed - '.$wpdb->last_error;
						$user_entry_id=false;
					}
				}
				if ($user_entry_id) {
					dd_cpd::update_user_entry_meta($user_entry_id, 'OOMI_CONTACT_CPD_DETAIL_RecordId', $oomi_item->RecordId);
				}
			}
		}
		$this->oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now);
	}
	private function oomi_pre_sync_vars($identifier) {
		if (!($PageNo = get_option('ioh_OOMI_'.$identifier.'_last_PageNo'))) $PageNo = 1;
		if (!($last_sync_started_at = get_option('ioh_OOMI_'.$identifier.'_last_sync_started_at'))) $last_sync_started_at = '1970-01-01 00:00:00';
		return array(
			'insert_failed_arr'=>array(),
			'update_failed_arr'=>array(),
			'delete_failed_arr'=>array(),
			'there_are_still_records'=>true,
			'now'=>date('Y-m-d H:i:s'),
			'are_all_oomi_queries_successful'=>true,
			'PageNo'=>$PageNo,
			'count_pages'=>1,
			'last_sync_started_at'=>$last_sync_started_at,
			'last_sync_ran_at'=>get_option('ioh_OOMI_'.$identifier.'_last_sync_ran_at'),
		);
	}
	private function oomi_post_sync_actions($identifier, $are_all_oomi_queries_successful, $there_are_still_records, $insert_failed_arr, $update_failed_arr, $now, $delete_failed_arr=array()) {
		if ($are_all_oomi_queries_successful) {
			if (!$there_are_still_records) {
				update_option('ioh_OOMI_'.$identifier.'_last_sync_ran_at',null);
				$last_sync_rerun_at = get_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at');
				update_option('ioh_OOMI_'.$identifier.'_last_sync_started_at',$last_sync_rerun_at ? $last_sync_rerun_at : $now);
				update_option('ioh_OOMI_'.$identifier.'_last_sync_rerun_at',null);
			} else {
				update_option('ioh_OOMI_'.$identifier.'_last_sync_ran_at',$now);
			}
		}
		if ($insert_failed_arr || $update_failed_arr || $delete_failed_arr) {
			global $wpdb;
			$site_name = get_option('blogname');
			$message = 'Dear Admin,';
			if ($insert_failed_arr) {
				$message .= "\n\n".'the following '.$identifier.' were not inserted as part of the OOMI sync:'."\n";
				$message .= implode("\n", $insert_failed_arr);
			}
			if ($update_failed_arr) {
				$message .= "\n\n".'the following '.$identifier.' were not updated as part of the OOMI sync:'."\n";
				$message .= implode("\n", $update_failed_arr);
			}
			if ($delete_failed_arr) {
				$message .= "\n\n".'the following '.$identifier.' were not deleted as part of the OOMI sync:'."\n";
				$message .= implode("\n", $delete_failed_arr);
			}
			$wpdb->insert('ioh_oomi_sync_log', array('item'=>$identifier,'log_message'=>$message,'date_created'=>$now));
			$message .= "\n\n\n".'BW,'."\n".$site_name;
			wp_mail(get_option('admin_email'), 'OOMI '.$identifier.' sync failed', $message);
		}
	}
	
	/**
	 * Runs Oomi Get or Insert api and returns the response
	 * @param string $Api_type
	 * @param assoc array $fields
	 * @return string (the response in json format)
	 * @throws Exception
	 */
	public static function OomiRunAPI($Api_type, array $fields) {
		if (!in_array($Api_type, array('GetEntity','GetByTracking','InsertAPI'))) {
			throw new Exception('Incorect $Api_type provided');
		}
		global $wpdb;
		//log in our DB the request we sent to oomi
		$backtrace = debug_backtrace();
		$wpdb->insert('ioh_oomi_runapi_log', array('api_type'=>$Api_type, 'fields'=>'<pre>Location: '.($backtrace ? print_r($backtrace[0], true) : '').'</pre><pre>Fields: '.print_r($fields, true).'</pre>','date_created'=>date('Y-m-d H:i:s')));
		$dateTime = date('Y-m-d H:i:s');
		$ch = curl_init();
		$fields2 = (object) $fields;
		$fields2 = json_encode($fields2);
		curl_setopt($ch, CURLOPT_URL, 'https://iohapi.oomi.co.uk/api/oomi/'.$Api_type);
		curl_setopt($ch, CURLOPT_POST, 1);
		curl_setopt($ch, CURLOPT_HTTPHEADER, array(
			'Accept: application/json; charset=utf-8',
			'Content-type: application/json; charset=utf-8',
			'AccessId: '.(dd_on_every_client::$is_staging ? '***' : '***'),
			'Signature: '.base64_encode(hash_hmac("sha256", $dateTime, dd_on_every_client::$is_staging ? '***' : '***', true)),
			'CurrentDateTime: '.$dateTime,
			'Access-Control-Allow-Headers: x-requested-with'
		));
		curl_setopt($ch, CURLOPT_POSTFIELDS, $fields2);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30); //The number of seconds to wait while trying to connect. Use 0 to wait indefinitely.
		curl_setopt($ch, CURLOPT_TIMEOUT, 30); //The maximum number of seconds to allow cURL functions to execute.
		$resp = curl_exec($ch);
		curl_close($ch);
		return json_decode($resp);
	}
	/**
	 * It does a lookup for oomi RecordId for a given Entity
	 * @param string $EntityName - i.e. County or Country
	 * @param string $value - i.e. UK
	 * @param string $primary_search_field
	 * @param bool $only_active
	 * @param bool $exclude_deleted
	 */
	public static function GetOOMIEntityRecordId($EntityName, $value, $primary_search_field='Description', $only_active=true, $exclude_deleted=true) {
		if (strtoupper($EntityName) == 'COUNTRY') {
			$all_countries = MeprUtils::countries();
			if (isset($all_countries[$value])) {
				$value = $all_countries[$value];
			} else {
				if ($value=='GB') $value='UK';
				$primary_search_field='GeographicalArea';
			}
		}
		$record_id = '';
		if (!$EntityName || !$value) {
			return $record_id;
		}
		$Criterias = array((object)["Field"=>$primary_search_field,"Operator"=>"3","Rank"=>"1","Value"=>$value]);
		if ($only_active) {
			$Criterias[] = (object)["Field"=>"Active","Operator"=>"3","Rank"=>"2","Value"=>'Y'];
		}
		$Logic = '1';
		for ($i=2;$i<=count($Criterias);$i++) {
			$Logic .= ' AND '.$i;
		}
		$resp=OOMI::OomiRunAPI('GetEntity', array(
			'EntityName'=>$EntityName,
			'Fields'=>'RecordId,Deleted',
			'Criterias'=>$Criterias,
			'Logic'=>$Logic,
			'PageNo'=>1,
			'PageSize'=>'20'
		));
		if (!$resp || ($resp->Error->ErrorCode != 200 && $resp->Error->ErrorCode != 700)) {
			die('Oomi is down');
		}
		if ($resp && $resp->Records) {
			if ($exclude_deleted) {
				if ($resp->Records[0]->Deleted!='Y') $record_id = $resp->Records[0]->RecordId;
			} else $record_id = $resp->Records[0]->RecordId;
		}
		return $record_id;
	}
	
	
	
	public function manage_users_columns($defaults) {
		global $wpdb;
		$dd_cpd_inslatted = $wpdb->get_var("SHOW TABLES LIKE 'dd_cpd_user_entries'");
		$defaults['oomi_details'] = ($dd_cpd_inslatted ? 'CPD<hr>' : '').'OOMI details';
		return $defaults;
	}
	public function manage_users_custom_column($value, $column_name, $id) {
		if ('oomi_details' == $column_name) {
			global $wpdb;
			$dd_cpd_inslatted = $wpdb->get_var("SHOW TABLES LIKE 'dd_cpd_user_entries'");
			if ($dd_cpd_inslatted) $cpd_user_entries_num = (int) $wpdb->get_var("SELECT COUNT(id) FROM `dd_cpd_user_entries` WHERE wp_user_id=$id");
			return ($dd_cpd_inslatted ? 'CPD entries / Total '.dd_cpd::get_dd_cpd_entry_field_label('points_or_hours').': <b>'.$cpd_user_entries_num.' / '.dd_cpd::get_user_all_points_hours_from_current_cycle($id).'</b>'.($cpd_user_entries_num>0 ? '<br>Click <a href="/wp-admin/admin.php?page=dd_cpd&dd_cpd_view_user_cpd_entries='.$id.'" target="_blank" style="text-decoration:underline;">here</a> to see the CPD entries.' : '').'<hr>' : '').
			self::get_oomi_details($id);
		}
	}
	public function add_user_meta_fields($user) {
		if ( ! current_user_can( 'administrator' ) ) {
			return;
		} ?>
		<hr>
		<h2>OOMI details</h2>
		<?=self::get_oomi_details($user->ID);?>
		<hr>
		<h2>Grade Assessment</h2>
		<?php
		$user_dir = ABSPATH . 'wp-content/uploads/cvs/'.$user->ID.'_'.md5($user->ID.USER_CVS_FOLDER_HASH.$user->ID);
		$user_dir_url = get_site_url() . '/wp-content/uploads/cvs/'.$user->ID.'_'.md5($user->ID.USER_CVS_FOLDER_HASH.$user->ID);
		$html = '';
		if (($ioh_course_end_date = get_user_meta($user->ID, 'ioh_course_end_date', true)) && ($stamp=strtotime($ioh_course_end_date))) {
			$html .= '<li>Course End Date: '.date('d/m/Y', $stamp).'</li>';
		}
		if (is_dir($user_dir)) {
			$dir = new DirectoryIterator($user_dir);
			foreach ($dir as $fileinfo) {
				if ($fileinfo->isDot()) continue;
				if (substr($fileinfo->getFilename(),0,2) == 'CV') {
					$html .= '<li><a href="'.$user_dir_url.'/'.$fileinfo->getFilename().'" target="_blank" style="text-decoration:underline;">'.$fileinfo->getFilename().'</a></li>';
				}
				if (substr($fileinfo->getFilename(),0,2) == 'QU') {
					$html .= '<li><a href="'.$user_dir_url.'/'.$fileinfo->getFilename().'" target="_blank" style="text-decoration:underline;">'.$fileinfo->getFilename().'</a></li>';
				}
			}
		}
		echo $html ? '<ul style="margin:0px;">'.$html.'</ul>' : '';
		?><hr>
	<?php
	}
	private static function get_oomi_details($wp_user_id) {
		$html = '';
		if (($val = get_user_meta($wp_user_id, 'OOMI_last_sync', true)) && ($val = strtotime($val))) $html .='<li><b>Last OOMI Sync</b>: '. date('d/m/Y H:i',$val).'<li>';
		if (($val = get_user_meta($wp_user_id, 'OOMI_Member_MemberId', true))) $html .='<li><b>OOMI Member Id</b>: '. $val.'<li>';
//			if (($val = get_user_meta($id, 'OOMI_Contact_RecordId', true))) $html .='<li><b>OOMI Contact_RecordId</b>: '. $val.'<li>';
//			if (($val = get_user_meta($id, 'OOMI_Member_RecordId', true))) $html .='<li><b>OOMI Member_RecordId</b>: '. $val.'<li>';
		if (($val = get_user_meta($wp_user_id, 'OOMI_Contact_MainAccount_RecordId', true))) $html .='<li><b>OOMI MainAccount_RecordId</b>: '. $val.'<li>';
		if (($val = get_user_meta($wp_user_id, 'billing_company', true))) $html .='<li><b>OOMI MainAccount Name</b>: '. $val.'<li>';
		return $html ? '<ul style="margin:0px;">'.$html.'</ul>' : '';
	}
	
	
	
	public function mepr_user_account_saved($wp_user) {
		//sync to oomi
//		echo '<pre>';
//		var_dump($wp_user->rec, $_POST);
//		exit;
		global $wpdb;
		if ($wp_user->rec->user_email!=$wp_user->user_login) $wpdb->update('wp_users',array('user_login'=>$wp_user->rec->user_email),array('ID'=>$wp_user->ID),array('%s'),array('%d'));
		update_user_meta($wp_user->ID, 'mepr_email', $wp_user->rec->user_email);
		if (!($OOMI_Contact_RecordId = get_user_meta($wp_user->ID, 'OOMI_Contact_RecordId', true))) return;
		$mepr_title_name = (string) get_user_meta($wp_user->ID, 'mepr_title_name', true);
		if ($mepr_title_name) $mepr_title_name = ucfirst($mepr_title_name);
		$mepr_title_record_id = OOMI::GetOOMIEntityRecordId('TITLE', $mepr_title_name, 'Description');
		$first_name = get_user_meta($wp_user->ID, 'first_name', true);
		$last_name = get_user_meta($wp_user->ID, 'last_name', true);
		$addr1 = get_user_meta($wp_user->ID, 'mepr-address-one', true);
		$addr2 = get_user_meta($wp_user->ID, 'mepr-address-two', true);
		$addr3 = get_user_meta($wp_user->ID, 'mepr_address_line_3', true);
		$city = get_user_meta($wp_user->ID, 'mepr-address-city', true);
		$county = get_user_meta($wp_user->ID, 'mepr-address-state', true);
		$country = get_user_meta($wp_user->ID, 'mepr-address-country', true);
		$county_record_id = OOMI::GetOOMIEntityRecordId('COUNTY', $county, 'Description');
		$country_record_id = OOMI::GetOOMIEntityRecordId('COUNTRY', $country);
		$all_countries = MeprUtils::countries();
		if (isset($all_countries[$country])) $country = $all_countries[$country];
		$zip = get_user_meta($wp_user->ID, 'mepr-address-zip', true);
		$mepr_phone_number = get_user_meta($wp_user->ID, 'mepr_phone_number', true);
		$mepr_mobile = get_user_meta($wp_user->ID, 'mepr_mobile', true);

		$mepr_business_email = get_user_meta($wp_user->ID, 'mepr_business_email', true);
		$mepr_business_telephone = get_user_meta($wp_user->ID, 'mepr_business_telephone', true);
		$mepr_business_address_1 = get_user_meta($wp_user->ID, 'mepr_business_address_1', true);
		$mepr_business_address_2 = get_user_meta($wp_user->ID, 'mepr_business_address_2', true);
		$mepr_business_address_3 = get_user_meta($wp_user->ID, 'mepr_business_address_3', true);
		$mepr_business_town = get_user_meta($wp_user->ID, 'mepr_business_town', true);
		$mepr_business_postcode = get_user_meta($wp_user->ID, 'mepr_business_postcode', true);
		$b_county = get_user_meta($wp_user->ID, 'mepr_business_county', true);
		$b_county_record_id = $b_county ? OOMI::GetOOMIEntityRecordId('COUNTY', $b_county, 'Description') : '';
		$b_country = get_user_meta($wp_user->ID, 'mepr_business_country', true);
		$b_country_record_id = OOMI::GetOOMIEntityRecordId('COUNTRY', $b_country);
		if (isset($all_countries[$b_country])) $b_country = $all_countries[$b_country];
		$mepr_preferred_name = get_user_meta($wp_user->ID, 'mepr_preferred_name', true);
		$mepr_preferred_address = get_user_meta($wp_user->ID, 'mepr_preferred_address', true);
		$mepr_preferred_email = get_user_meta($wp_user->ID, 'mepr_preferred_email', true);
		$mepr_preferred_telephone = (string) get_user_meta($wp_user->ID, 'mepr_preferred_telephone', true);
		$mepr_job_title = trim($_POST['mepr_job_title']);
		$mepr_fellows_directory_opt_in = get_user_meta($wp_user->ID, 'mepr_fellows_directory_opt_in', true);
		$Branch = $BranchName = $DirectoryAccountName = $DirectoryPrimaryEmail = '';
		$resp=OOMI::OomiRunAPI('GetEntity', array(
			'EntityName'=>'CONTACT',
			'Fields'=>'Area1,Area1Name,DirectoryAccountName,DirectoryPrimaryEmail,DirectorySecondaryEmail',
			'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$OOMI_Contact_RecordId]),
			'Logic'=>1,
			'PageNo'=>1,
			'PageSize'=>1
		));
		if ($resp && $resp->Error->ErrorCode == 200 && $resp->Records) {
			$Branch = $resp->Records[0]->Area1;
			$BranchName = $resp->Records[0]->Area1Name;
			$DirectoryAccountName = $resp->Records[0]->DirectoryAccountName;
			$DirectoryPrimaryEmail = $resp->Records[0]->DirectoryPrimaryEmail ? $resp->Records[0]->DirectoryPrimaryEmail : $resp->Records[0]->DirectorySecondaryEmail;
		}
		$fields_api_contact = array(
			'EntityName'=>'API_CONTACT',
			'TitleName'=>$mepr_title_name,
			'Title'=>$mepr_title_record_id,
			'LabelName'=>$first_name.' '.$last_name.(($val=get_user_meta($wp_user->ID, 'OOMI_Contact_DesignatoryLetters', true)) ? ' '.$val : ''),
			'Contact'=>$OOMI_Contact_RecordId,
			'PreferredName'=>$mepr_preferred_name,
			'PersonalEmail'=>$wp_user->rec->user_email,
			'BusinessEmail'=>$mepr_business_email,
			'PreferredPersonalEmail'=>$mepr_preferred_email=='personal' ? 'Y' : 'N',
			'PreferredBusinessEmail'=>$mepr_preferred_email=='business' ? 'Y' : 'N',
			'Branch'=>$Branch,
			'BranchName'=>$BranchName,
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
			'Telephone'=>$mepr_preferred_telephone=='personal' || $mepr_preferred_telephone=='' ? $mepr_phone_number : $mepr_business_telephone,
			'SecondaryTelephone'=>$mepr_preferred_telephone=='business' ? $mepr_phone_number : $mepr_business_telephone,
			'Mobile'=>$mepr_mobile,
			'BillingAddressLine1'=>$mepr_business_address_1,
			'BillingAddressLine2'=>$mepr_business_address_2,
			'BillingAddressLine3'=>$mepr_business_address_3,
			'BillingTown'=>$mepr_business_town,
			'BillingPostcode'=>$mepr_business_postcode,
			'BillingCounty'=>$b_county_record_id,
			'BillingCountyName'=>$b_county,
			'BillingCountry'=>$b_country_record_id,
			'BillingCountryName'=>$b_country,
			'PreferredPersonalAddress'=>$mepr_preferred_address=='personal' ? 'Y' : 'N',
			'PreferredBusinessAddress'=>$mepr_preferred_address=='business' ? 'Y' : 'N',
			'ModifySection2'=>'Y',
			'AccountName'=>(string)get_user_meta($wp_user->ID, 'billing_company', true),
			'Account'=>(string)get_user_meta($wp_user->ID, 'OOMI_Contact_MainAccount_RecordId', true),
			'JobTitle'=>$mepr_job_title,
			'ModifySection4'=>'Y'
		);
		if (!empty($_POST['organisation_choice']) && ($_POST['organisation_choice'] == 'new' || $_POST['organisation_choice'] == 'existing') && ($organisation_name = trim($_POST['billing_company']))) {
			$OOMI_Contact_MainAccount_RecordId = trim($_POST['OOMI_Contact_MainAccount_RecordId']);
			if ($_POST['organisation_choice'] == 'new') {
				$MainContactName = $first_name . ($first_name ? ' '.$last_name : $last_name);
				//create the company in OOMI and get the RecordId
				$fields = array(
					'EntityName'=>'ACCOUNT',
					'AccountFullName'=>$organisation_name,
					'AccountName'=>$organisation_name,
					'MailingAddressLine1'=>$mepr_business_address_1,
					'MailingAddressLine2'=>$mepr_business_address_2,
					'MailingAddressLine3'=>$mepr_business_address_3,
					'MailingAddressTown'=>$mepr_business_town,
					'MailingAddressCounty'=>$b_county_record_id,
					'MailingAddressCountyName'=>$b_county,
					'MailingAddressCountry'=>$b_country_record_id,
					'MailingAddressCountryName'=>$b_country,
					'MailingAddressPostcode'=>$mepr_business_postcode,
					'EmailAddress'=>$mepr_business_email,
					'Telephone1'=>$mepr_business_telephone,
					'MobileNumber'=>'',
					'MainContact'=>  $OOMI_Contact_RecordId,
					'MainContactName'=> $MainContactName,
					'MainContactEmailAddress'=>$wp_user->rec->user_email,
					'MainContactJobTitle'=>$mepr_job_title
				);
				$resp=OOMI::OomiRunAPI('InsertAPI', $fields);
				if ($resp && $resp->Error->ErrorCode == 200) {
					$OOMI_Contact_MainAccount_RecordId = json_decode($resp->Records);
					if (is_object($OOMI_Contact_MainAccount_RecordId)) {
						$OOMI_Contact_MainAccount_RecordId = $OOMI_Contact_MainAccount_RecordId->RecordId;
					}
				} else {
					wp_die('Company could not be created in OOMI');
				}
			}
			if ($OOMI_Contact_MainAccount_RecordId) {
				$fields_api_contact['AccountName'] = $organisation_name;
				$fields_api_contact['Account'] = $OOMI_Contact_MainAccount_RecordId;
				update_user_meta($wp_user->ID, 'OOMI_Contact_MainAccount_RecordId', $OOMI_Contact_MainAccount_RecordId);
				update_user_meta($wp_user->ID, 'billing_company', $organisation_name);
			}
		}
		$resp=OOMI::OomiRunAPI('InsertAPI', $fields_api_contact);
		if ($resp && $resp->Error->ErrorCode == 200) {
			$fields = array(
				'EntityName'=>'API_DIRECTORY_DETAILS',
				'ContactRecordId'=>$OOMI_Contact_RecordId,
				'DirectoryJobTitle'=>$mepr_job_title,
				'DirectoryAccountName'=>$DirectoryAccountName,
				'DirectoryEmail'=>$DirectoryPrimaryEmail,
				'FellowDirectoryOptIn'=>$mepr_fellows_directory_opt_in=='on' ? 'Y' : 'N'
			);
			$resp=OOMI::OomiRunAPI('InsertAPI', $fields);
			if (!$resp || $resp->Error->ErrorCode != 200) {
				wp_die('DirectoryJobTitle could not be updated in OOMI');
			}
			
			$fields = array(
				'EntityName'=>'MAILING',
				'Fields'=>'RecordId',
				'Criterias'=>array((object)["Field"=>"Active","Operator"=>"3","Rank"=>"1","Value"=>"Y"], (object)["Field"=>"ShowOnWeb","Operator"=>"3","Rank"=>"2","Value"=>"Y"]),
				'Logic'=>'1 AND 2',
				'PageNo'=>1,
				'PageSize'=>'20',
			);
			$resp=OOMI::OomiRunAPI('GetEntity', $fields);
			if ($resp && $resp->Error->ErrorCode == 200 && $resp->Records) {
				foreach ($resp->Records as $mailing) {
					$fields = array(
						'EntityName'=>'API_MAILING_SUBSCRIBE',
						'ContactRecordId'=>$OOMI_Contact_RecordId,
						'MailingRecordId'=>$mailing->RecordId,
						'SubscribeAction'=>isset($_POST['gdpr_'.$mailing->RecordId]) && $_POST['gdpr_'.$mailing->RecordId] == $mailing->RecordId ? 'Opt In' : 'Opt Out',
					);
					$resp2=OOMI::OomiRunAPI('InsertAPI', $fields);
					if (!$resp2 || $resp2->Error->ErrorCode != 200) {
						wp_die('API_MAILING_SUBSCRIBE could not be updated in OOMI');
					} else {
						update_user_meta($wp_user->ID, 'OOMI_gdpr_'. $mailing->RecordId, isset($_POST['gdpr_'.$mailing->RecordId]) && $_POST['gdpr_'.$mailing->RecordId] == $mailing->RecordId ? 1 : 0);
					}
				}
				update_user_meta($wp_user->ID, 'OOMI_gdpr_date_cache', date('Y-m'));
			}
			
			$fields = array(
				'EntityName'=>'PROFILE_PICKLIST',
				'Fields'=>'RecordId',
				'Criterias'=>array((object)["Field"=>"Description","Operator"=>"3","Rank"=>"1","Value"=>"HQ Digital Opt-".(isset($_POST['mepr_receive_a_print_version_of_the_hq_magazine']) ? 'In' : 'Out')], (object)["Field"=>"Active","Operator"=>"3","Rank"=>"2","Value"=>"Y"]),
				'Logic'=>'1 AND 2',
				'PageNo'=>1,
				'PageSize'=>1,
			);
			$resp=OOMI::OomiRunAPI('GetEntity', $fields);
			if ($resp && $resp->Error->ErrorCode == 200 && $resp->Records) {
				$fields = array(
					'EntityName'=>'PROFILE',
					'Fields'=>'RecordId',
					'Criterias'=>array((object)["Field"=>"CrmProfilePicklistSeqId","Operator"=>"3","Rank"=>"1","Value"=>$resp->Records[0]->RecordId], (object)["Field"=>"ParentSeqId","Operator"=>"3","Rank"=>"2","Value"=>$OOMI_Contact_RecordId]),
					'Logic'=>'1 AND 2',
					'PageNo'=>1,
					'PageSize'=>1,
				);
				$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
				if ($resp2 && $resp2->Error->ErrorCode == 200 && $resp2->Records) {
					$fields = array(
						'EntityName'=>'API_PROFILE_DELETE',
						'ProfileSeqId'=>$resp2->Records[0]->RecordId,
						'CrmProfilePicklistSeqId'=>$resp->Records[0]->RecordId,
						'ParentSeqId'=>$OOMI_Contact_RecordId
					);
					$resp3=OOMI::OomiRunAPI('InsertAPI', $fields);
					if (!$resp3 || $resp3->Error->ErrorCode != 200) {
						wp_die('API_PROFILE_DELETE could not be run in OOMI');
					}
				}
			}
			$fields = array(
				'EntityName'=>'PROFILE_PICKLIST',
				'Fields'=>'CrmProfilePicklistSeqId',
				'Criterias'=>array((object)["Field"=>"Description","Operator"=>"3","Rank"=>"1","Value"=>"HQ Digital Opt-".(!isset($_POST['mepr_receive_a_print_version_of_the_hq_magazine']) ? 'In' : 'Out')], (object)["Field"=>"Active","Operator"=>"3","Rank"=>"2","Value"=>"Y"]),
				'Logic'=>'1 AND 2',
				'PageNo'=>1,
				'PageSize'=>1,
			);
			$resp=OOMI::OomiRunAPI('GetEntity', $fields);
			if ($resp && $resp->Error->ErrorCode == 200 && $resp->Records) {
				foreach (array($resp->Records[0]->CrmProfilePicklistSeqId, $resp->Records[0]->RecordId) as $CrmProfilePicklistSeqId) {
					$fields = array(
						'EntityName'=>'API_PROFILE_INSERT',
						'CrmProfilePicklistSeqId'=>$CrmProfilePicklistSeqId,
						'ParentSeqId'=>$OOMI_Contact_RecordId
					);
					$resp2=OOMI::OomiRunAPI('InsertAPI', $fields);
					if (!$resp2 || $resp2->Error->ErrorCode != 200) {
						wp_die('API_PROFILE_INSERT could not be run in OOMI');
					}
				}
			}
//			wp_safe_redirect('/account/?msg='.urlencode('Your account details have been saved.'));exit;
		} else {
			wp_die('Contact could not be updated in OOMI');
		}
	}
	
	public function wp_oomi() {
		
		if (isset($_GET['testoomi_get'])) {
			/*$fields = array(
				'EntityName'=>'CONTACT',
				'Fields'=>'DateModified',
				'Criterias'=>array((object)["Field"=>"DateModified","Operator"=>"10","Rank"=>"1","Value"=>'2018-07-02 15:55:10']), //"Operator"=>"10" is GreaterThanOrEqual
				'Logic'=>'1',
				'PageNo'=>1,
				'PageSize'=>'15',
			);
			$resp=OOMI::OomiRunAPI('GetEntity', $fields);
			echo '<pre>';
			var_dump($resp);
			$fields=array(
				'EntityName'=>'CONTACT',
				'DateType'=>'DateModified',
//				'FromDate'=>date('Y-m-d H:i:s', strtotime('-10 mins')),
				'FromDate'=>'2018-07-02 15:30:10',
				'ToDate'=>'2018-07-02 15:55:10',
				'PageNo'=>1,
				'PageSize'=>1000
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			echo '<pre>';
			var_dump($resp);
			exit;*/
			
			if (isset($_GET['RecordId']) && is_numeric($_GET['RecordId'])) {
				$Criterias = array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$_GET['RecordId']]);
			} else if (isset($_GET['DateModified']) && strtotime($_GET['DateModified'])) {
				$Criterias = array((object)["Field"=>"DateModified","Operator"=>"10","Rank"=>"1","Value"=>urlencode($_GET['DateModified'])]);
			} else if (isset($_GET['Deleted'])) {
				$Criterias = array((object)["Field"=>"Deleted","Operator"=>"3","Rank"=>"1","Value"=>$_GET['Deleted']]);
			} else if (isset($_GET['other']) && isset($_GET['value'])) {
				$Criterias = array((object)["Field"=>$_GET['other'],"Operator"=>"3","Rank"=>"1","Value"=>$_GET['value']]);
			} else {
				$Criterias = [];
			}
//			$Criterias[] = (object)["Field"=>"LoginUserName","Operator"=>"4","Rank"=>"2","Value"=>''];
//			$Criterias[] = (object)["Field"=>"Deleted","Operator"=>"4","Rank"=>count($Criterias)+1,"Value"=>'Y'];
//			$Criterias[] = (object)["Field"=>"Active","Operator"=>"3","Rank"=>count($Criterias)+1,"Value"=>'Y'];
			$Logic = '1';
			for ($i=2;$i<=count($Criterias);$i++) {
				$Logic .= ' AND '.$i;
			}
			$fields = array(
				'EntityName'=>$_GET['testoomi_get'],
//				'Fields'=>'RecordId,Active,Deleted',
				'Fields'=> isset($_GET['Fields']) ? $_GET['Fields'] : '*',
				'Criterias'=>$Criterias,
//				'Criterias'=>array((object)["Field"=>"GeographicalArea","Operator"=>"3","Rank"=>"1","Value"=>"UK"]),
				'Logic'=>$Logic,
				'PageNo'=>isset($_GET['page']) && absint($_GET['page'])>0 ? $_GET['page'] : 1,
				'PageSize'=>'20',
			);
			$resp=OOMI::OomiRunAPI('GetEntity', $fields);
			echo '<pre>';
			var_dump($resp);
			exit;
		}
		if (isset($_GET['testoomi_getbytracking'])) {
			$fields=array(
				'EntityName'=>$_GET['testoomi_getbytracking'],
				'DateType'=>isset($_GET['DateType']) ? $_GET['DateType'] : 'DateModified',
				'FromDate'=>isset($_GET['FromDate']) ? $_GET['FromDate'] : date('Y-m-d H:i:s', strtotime('-1 week')),
				'ToDate'=>isset($_GET['ToDate']) ? $_GET['ToDate'] : date('Y-m-d H:i:s'),
				'PageNo'=>isset($_GET['page']) && absint($_GET['page'])>0 ? $_GET['page'] : 1,
				'PageSize'=>500
			);
			$resp=OOMI::OomiRunAPI('GetByTracking', $fields);
			echo '<pre>';
			var_dump($resp);
			exit;
		}
	}
	
	
	/** Singleton instance */
	public static function get_instance() {
		if ( ! isset( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}
}