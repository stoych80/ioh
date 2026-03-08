<?php
defined('ABSPATH') || die('do not access this file directly');
//$_SERVER['REMOTE_ADDR'] == '63.143.42.246'; //this one is the https://uptimerobot.com call
date_default_timezone_set('Europe/London');

function theme_enqueue_styles() {
	$theme = wp_get_theme();
	$theme_version = $theme->get('Version');
	$stylesheet_directory_uri = get_stylesheet_directory_uri();
    wp_enqueue_style('child-style', $stylesheet_directory_uri . '/style.css', array('avada-stylesheet'), $theme_version.'.2.6');
    wp_enqueue_style('child-style2', $stylesheet_directory_uri . '/style2.css', array('avada-stylesheet'), $theme_version);
	
	//for jquery dialog
	wp_register_style('dd_cpd-jquery-ui', '//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css', [], $theme_version);
	wp_enqueue_style('dd_cpd-jquery-ui');
	wp_register_script('dd_cpd-jquery-ui', 'https://code.jquery.com/ui/1.12.1/jquery-ui.js', array('jquery'), $theme_version);
	wp_enqueue_script('dd_cpd-jquery-ui');
}
add_action('wp_enqueue_scripts', 'theme_enqueue_styles');

function avada_lang_setup() {
	$lang = get_stylesheet_directory() . '/languages';
	load_child_theme_textdomain( 'Avada', $lang );
}
add_action('after_setup_theme', 'avada_lang_setup' );
//$thing = main_image();

// Register Custom Post Type Program
// Post Type Key: program
function create_program_cpt() {

	$labels = array(
		'name' => __( 'Programs', 'Post Type General Name', 'textdomain' ),
		'singular_name' => __( 'Program', 'Post Type Singular Name', 'textdomain' ),
		'menu_name' => __( 'Programs', 'textdomain' ),
		'name_admin_bar' => __( 'Program', 'textdomain' ),
		'archives' => __( 'Program Archives', 'textdomain' ),
		'attributes' => __( 'Program Attributes', 'textdomain' ),
		'parent_item_colon' => __( 'Parent Program:', 'textdomain' ),
		'all_items' => __( 'All Programs', 'textdomain' ),
		'add_new_item' => __( 'Add New Program', 'textdomain' ),
		'add_new' => __( 'Add New', 'textdomain' ),
		'new_item' => __( 'New Program', 'textdomain' ),
		'edit_item' => __( 'Edit Program', 'textdomain' ),
		'update_item' => __( 'Update Program', 'textdomain' ),
		'view_item' => __( 'View Program', 'textdomain' ),
		'view_items' => __( 'View Programs', 'textdomain' ),
		'search_items' => __( 'Search Program', 'textdomain' ),
		'not_found' => __( 'Not found', 'textdomain' ),
		'not_found_in_trash' => __( 'Not found in Trash', 'textdomain' ),
		'featured_image' => __( 'Featured Image', 'textdomain' ),
		'set_featured_image' => __( 'Set featured image', 'textdomain' ),
		'remove_featured_image' => __( 'Remove featured image', 'textdomain' ),
		'use_featured_image' => __( 'Use as featured image', 'textdomain' ),
		'insert_into_item' => __( 'Insert into Program', 'textdomain' ),
		'uploaded_to_this_item' => __( 'Uploaded to this Program', 'textdomain' ),
		'items_list' => __( 'Programs list', 'textdomain' ),
		'items_list_navigation' => __( 'Programs list navigation', 'textdomain' ),
		'filter_items_list' => __( 'Filter Programs list', 'textdomain' ),
	);
	$args = array(
		'label' => __( 'Program', 'textdomain' ),
		'description' => __( '', 'textdomain' ),
		'labels' => $labels,
		'menu_icon' => 'dashicons-awards',
		'supports' => array(),
		'taxonomies' => array(),
		'public' => true,
		'show_ui' => true,
		'show_in_menu' => true,
		'menu_position' => 5,
		'show_in_admin_bar' => true,
		'show_in_nav_menus' => true,
		'can_export' => true,
		'has_archive' => false,
		'hierarchical' => false,
		'exclude_from_search' => false,
		'show_in_rest' => true,
		'publicly_queryable' => true,
		'capability_type' => 'post',
		/*'rewrite' => array('slug' => 'accreditation','with_front' => false),*/
	);
	register_post_type( 'program', $args );

}
add_action( 'init', 'create_program_cpt', 0 );


// Register Custom Post Type Business Partner
// Post Type Key: businesspartner
function create_businesspartner_cpt() {

	$labels = array(
		'name' => __( 'Business Partners', 'Post Type General Name', 'textdomain' ),
		'singular_name' => __( 'Business Partner', 'Post Type Singular Name', 'textdomain' ),
		'menu_name' => __( 'Business Partners', 'textdomain' ),
		'name_admin_bar' => __( 'Business Partner', 'textdomain' ),
		'archives' => __( 'Business Partner Archives', 'textdomain' ),
		'attributes' => __( 'Business Partner Attributes', 'textdomain' ),
		'parent_item_colon' => __( 'Parent Business Partner:', 'textdomain' ),
		'all_items' => __( 'All Business Partners', 'textdomain' ),
		'add_new_item' => __( 'Add New Business Partner', 'textdomain' ),
		'add_new' => __( 'Add New', 'textdomain' ),
		'new_item' => __( 'New Business Partner', 'textdomain' ),
		'edit_item' => __( 'Edit Business Partner', 'textdomain' ),
		'update_item' => __( 'Update Business Partner', 'textdomain' ),
		'view_item' => __( 'View Business Partner', 'textdomain' ),
		'view_items' => __( 'View Business Partners', 'textdomain' ),
		'search_items' => __( 'Search Business Partner', 'textdomain' ),
		'not_found' => __( 'Not found', 'textdomain' ),
		'not_found_in_trash' => __( 'Not found in Trash', 'textdomain' ),
		'featured_image' => __( 'Featured Image', 'textdomain' ),
		'set_featured_image' => __( 'Set featured image', 'textdomain' ),
		'remove_featured_image' => __( 'Remove featured image', 'textdomain' ),
		'use_featured_image' => __( 'Use as featured image', 'textdomain' ),
		'insert_into_item' => __( 'Insert into Business Partner', 'textdomain' ),
		'uploaded_to_this_item' => __( 'Uploaded to this Business Partner', 'textdomain' ),
		'items_list' => __( 'Business Partners list', 'textdomain' ),
		'items_list_navigation' => __( 'Business Partners list navigation', 'textdomain' ),
		'filter_items_list' => __( 'Filter Business Partners list', 'textdomain' ),
	);
	$args = array(
		'label' => __( 'Business Partner', 'textdomain' ),
		'description' => __( '', 'textdomain' ),
		'labels' => $labels,
		'menu_icon' => 'dashicons-money',
		'supports' => array(),
		'taxonomies' => array(),
		'public' => true,
		'show_ui' => true,
		'show_in_menu' => true,
		'menu_position' => 5,
		'show_in_admin_bar' => true,
		'show_in_nav_menus' => true,
		'can_export' => true,
		'has_archive' => true,
		'hierarchical' => false,
		'exclude_from_search' => false,
		'show_in_rest' => true,
		'publicly_queryable' => true,
		'capability_type' => 'post',
	);
	register_post_type( 'businesspartner', $args );

}
add_action( 'init', 'create_businesspartner_cpt', 0 );


function create_userextradata_shortcode() {

	if (strtok($_SERVER['REQUEST_URI'], '?')=='/account/' && is_user_logged_in()) {
		$wp_user_id = get_current_user_id();
		$OOMI_Member_MemberId = get_user_meta($wp_user_id, 'OOMI_Member_MemberId', true);
		$user_membership_type = $created_at = $expires_at = '';
		if (($results = DD_memberpress_extension::dd_mepr_get_user_membership_types($wp_user_id, array('p.post_title','t.created_at','t.expires_at'), false, array(MeprTransaction::$complete_str, MeprTransaction::$confirmed_str, MeprTransaction::$pending_str, MeprTransaction::$failed_str, MeprTransaction::$refunded_str), false))) {
			$user_membership_type = $results[0]->post_title;
			$created_at = $results[count($results)-1]->created_at;
			$expires_at = $results[0]->expires_at;
			if ($created_at) {
				$created_at = date('d/m/Y', strtotime($created_at));
			}
			if ($expires_at) {
				$expires_at = date('d/m/Y', strtotime($expires_at));
			}
		}
		$html = '';
		$OOMI_Member_TotalOutstanding = get_user_meta($wp_user_id, 'OOMI_Member_TotalOutstanding', true);
		$PaymentMethodName = get_user_meta($wp_user_id, 'OOMI_Member_PaymentMethodName', true);
		if ($OOMI_Member_MemberId && $OOMI_Member_TotalOutstanding >= 1 && strtolower($PaymentMethodName) == 'cash' && !get_user_meta($wp_user_id, 'ioh_send_gocard_payment_to_oomi1', true) && !get_user_meta($wp_user_id, 'ioh_send_gocard_payment_to_oomi2', true)) {
			$first_name = esc_js(get_user_meta($wp_user_id, 'first_name', true));
			$last_name = esc_js(get_user_meta($wp_user_id, 'last_name', true));
			$mepr_email = esc_js(get_user_meta($wp_user_id, 'mepr_email', true));
			$the_ren_year = date('Y', strtotime('+'.(in_array(date('m'), ['10','11','12']) ? 1 : 0).' years'));
			$the_ren_text = in_array(date('m'), ['10','11','12']) ? ' is due for payment by 31st December' : ' is now overdue';
			ob_start(); ?>
			<?php if (isset($_POST['submit_totaloutstanding_payment']) && $_POST['renewal_payment_option'] == 'paypal') { ?>
			<script src="https://www.paypal.com/sdk/js?client-id=<?=ioh_shortcodes::$paypal_client_auth['clientId'];?>&currency=GBP"></script>
			<?php } ?>
			<script type="text/javascript">
			jQuery(function ($) {
				$(document).on('change',"input[name=renewal_payment_option]",function() {
					if ($('input[name=renewal_payment_option]:checked').val() == 'invoice') {
						$('#renewal_payment_option_invoice_details').slideDown();
						$('#submit_totaloutstanding_payment11').val('Submit Invoice Request');
					} else {
						$('#renewal_payment_option_invoice_details').slideUp();
						$('#submit_totaloutstanding_payment11').val('Pay Now');
					}
				});
				$(document).on('submit',"#submit_totaloutstanding_payment_form",function() {
					if (!$('input[name=renewal_payment_option]:checked').length) {
						alert('Please choose one of the payment options.');
						return false;
					}
					if ($('input[name=renewal_payment_option]:checked').val() == 'invoice') {
						if ($('#invoice_company_name_and_address').val() == '' || $('#invoice_email_address').val() == '') {
							alert('Please fill in the required invoice fields.');
							return false;
						}
					}
					$("input[type='submit']", this)
					  .val("Please Wait...")
					  .attr('disabled', 'disabled');
					return true;
				});
				$(document).on('click',"#submit_totaloutstanding_payment_step1",function() {
					$('<div></div>').appendTo('body').html('<form method="POST" action="" id="submit_totaloutstanding_payment_form">\n\Dear <?=$first_name?>,<br>Thank you for choosing to renew your membership. Please select one of the payment options shown below. Choosing GoCardless will allow you to set up a Direct Debit. Or you can pay by credit/debit card using PayPal. Note you can download a receipt after you have paid. If you still need an invoice, please select the option below. Payment can take up to 48 hours to show on your account. If you have any queries, please email <a href="mailto:subscriptions@instituteofhospitality.org">subscriptions@instituteofhospitality.org</a><?php if ($OOMI_Member_TotalOutstanding >= 11) { ?><div style="margin-top:6px;"><span style="color: red;">A &pound;10 charitable donation to the Institute of Hospitality\'s Bursary Fund has been added this year. This will help us provide IoH membership to disadvantaged individuals whose circumstances stop them from accessing the wealth of resources and networking opportunities we offer, that could benefit their future careers. This is optional and if you do not wish to donate, please tick the box below.</span></div><label style="cursor:pointer;"><input style="cursor:pointer;" type="checkbox" name="opted_out_donation" value="1" /> I do not wish to donate to the Institute of Hospitality\'s Bursary Fund</label><?php } ?><div style="margin-top:8px;">Total Outstanding is now due: <strong>&pound;<?=$OOMI_Member_TotalOutstanding?></strong></div><div style="margin-bottom:5px;margin-top:5px;">Please choose one of the payment options: <span style="color:red;">*</span></div>\n\
						<div style="margin-bottom: 7px;"><label style="cursor: pointer;"><input style="cursor: pointer;" type="radio" name="renewal_payment_option" value="gocardless_annual" />GoCardless Annual payments</label></div>\n\
						<div style="margin-bottom: 7px;"><label style="cursor: pointer;"><input style="cursor: pointer;" type="radio" name="renewal_payment_option" value="gocardless_quarterly" />GoCardless Quarterly payments</label></div>\n\
						<div style="margin-bottom: 7px;"><label style="cursor: pointer;"><input style="cursor: pointer;" type="radio" name="renewal_payment_option" value="gocardless_monthly" />GoCardless Monthly payments</label></div>\n\
						<div style="margin-bottom: 7px;"><label style="cursor: pointer;"><input style="cursor: pointer;" type="radio" name="renewal_payment_option" value="paypal" />Credit/Debit Card Payments (PayPal)</label></div>\n\
						<div style="margin-bottom:12px;"><label style="cursor: pointer;"><input style="cursor: pointer;" type="radio" name="renewal_payment_option" value="invoice" />Invoice</label></div>\n\
						<div style="margin-bottom:12px;display:none;" id="renewal_payment_option_invoice_details"><b>Please fill in the following:</b><div class="container" style="width:100%;border: solid 1px #ccc;">\n\
						<div class="row" style="margin-bottom:10px;margin-top:10px;"><div class="col-sm-3">Membership Number:</div><div class="col-sm-9"><?=$OOMI_Member_MemberId?></div></div>\n\
						<div class="row" style="padding-bottom:10px;padding-top:10px;margin-bottom:10px;margin-top:10px;background-color:#eee;"><div class="col-sm-3">Member Name:</div><div class="col-sm-9"><?=$first_name .' '.$last_name?></div></div>\n\
						<div class="row" style="margin-bottom:10px;margin-top:10px;"><div class="col-sm-3">Company name and address to include on the invoice: <span style="color:red;">*</span></div><div class="col-sm-9"><textarea rows="5" style="width:100%;" name="invoice_company_name_and_address" id="invoice_company_name_and_address"></textarea></div></div>\n\
						<div class="row" style="padding-bottom:10px;padding-top:10px;margin-bottom:10px;margin-top:10px;background-color:#eee;"><div class="col-sm-3">Purchase order number:</div><div class="col-sm-9"><input type="text" style="width:100%;padding:5px;" name="invoice_purchase_order_number" id="invoice_purchase_order_number" /></div></div>\n\
						<div class="row" style="margin-bottom:10px;margin-top:10px;"><div class="col-sm-3">Your email address: <span style="color:red;">*</span></div><div class="col-sm-9"><input type="text" style="width:100%;padding:5px;" name="invoice_email_address" id="invoice_email_address" value="<?=$mepr_email?>" /></div></div>\n\
						<div class="row" style="padding-bottom:10px;padding-top:10px;margin-bottom:10px;margin-top:10px;background-color:#eee;"><div class="col-sm-3">Any other details:</div><div class="col-sm-9"><textarea rows="5" style="width:100%;" name="invoice_any_other_details" id="invoice_any_other_details"></textarea></div></div>\n\
						</div></div><!--end renewal_payment_option_invoice_details -->\n\
						<div style="margin-bottom: 7px;"><input type="hidden" name="submit_totaloutstanding_payment" value="1" /><input style="color: #fff;background-color: #f60;padding:6px;padding-left:10px;padding-right:10px;border:solid 1px #ccc;font-weight: bold;cursor: pointer;" type="submit" value="Pay Now" name="submit_totaloutstanding_payment11" id="submit_totaloutstanding_payment11" /></div></form>').dialog({
						modal: true,
						title: 'Please choose one of the following payment options',
						zIndex: 10000,
						autoOpen: true,
						width:'98%',
						position: { my: "center bottom", at: "center bottom"},
						resizable: false,
						closeOnEscape: true,
						buttons: {
						  Close: function() {
							$(this).dialog("close");
							$(this).dialog('destroy').remove();
						  }
						},
						close: function() {
							$(this).dialog("close");
							$(this).dialog('destroy').remove();
						}
					});
				});
				$('a.request-a-grading-assessment').parents('.fusion-builder-row.fusion-row').after('<div style="padding:10px;padding-left:16px;margin-bottom:20px;margin-top:20px;border: solid 1px #f60;text-align:left;width:100%;" id="totaloutstanding_payment_step1">Dear <?=$first_name?>,<br>Your membership renewal for <?=$the_ren_year.$the_ren_text;?>. Select the orange "Renew now" button below and follow the on screen instructions. If you have any queries please call us on +44 (0)20 8661 4900. Lines are open Monday-Friday 9am-5pm (GMT) or email <a href="mailto:subscriptions@instituteofhospitality.org">subscriptions@instituteofhospitality.org</a>.<br><br>Kind regards,<br>the Membership Team<div style="text-align:right;margin-top:10px;"><input style="color: #fff;background-color: #f60;padding:6px;padding-left:10px;padding-right:10px;border:solid 1px #ccc;font-weight: bold;cursor: pointer;" type="button" value="Renew Now" id="submit_totaloutstanding_payment_step1" /></div></div>');
				$('.fusion-column-wrapper').css({'padding-bottom':'0px'});
				<?php if (isset($_POST['submit_totaloutstanding_payment']) && $_POST['renewal_payment_option'] == 'paypal') {
				if (isset($_POST['opted_out_donation']) && $_POST['opted_out_donation']==1) {
					$OOMI_Member_TotalOutstanding-=10;
					if (!($OOMI_Member_TotalOutstanding > 0)) { ?>
						$('a.request-a-grading-assessment').parents('.fusion-builder-row.fusion-row').after('<div style="color:red;">No Total Outstanding to pay for.</div>');
					<?php
					}
				}
				if ($OOMI_Member_TotalOutstanding > 0) { ?>
					$('a.request-a-grading-assessment').parents('.fusion-builder-row.fusion-row').after('<div style="color:#ff6600;font-size:130%;margin-left: 10px;margin-bottom: 5px;">Renewal for membership "<?=esc_js($user_membership_type);?>".<div style="font-weight:bold;font-size: 120%;margin-top:10px;margin-bottom:25px;">Please click on the blue or the black button below to pay with either paypal account or debit/credit card.</div></div><div id="paypal-button-container"></div>');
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
									name:{given_name:'<?=$first_name;?>',surname:'<?=$last_name;?>'},
									email_address:'<?=$mepr_email;?>'
//									,address:{
//										address_line_1:'<?=esc_js(get_user_meta($wp_user_id, 'mepr-address-one', true));?>',
//										address_line_2:'<?=esc_js(get_user_meta($wp_user_id, 'mepr-address-two', true));?>',
//										admin_area_1:'<?=esc_js(get_user_meta($wp_user_id, 'mepr-address-state', true));?>',
//										admin_area_2:'<?=esc_js(get_user_meta($wp_user_id, 'mepr-address-city', true));?>',
//										postal_code:'<?=esc_js(get_user_meta($wp_user_id, 'mepr-address-zip', true));?>',
//										country_code:'<?=esc_js(get_user_meta($wp_user_id, 'mepr-address-country', true));?>'
//									}
								},
								purchase_units: [{
									description:'<?=substr('Renewal for membership "'.esc_js($user_membership_type).'" ('.$mepr_email.')',0,127);?>',
									amount: {
										currency_code: 'GBP',
										value:'<?=$OOMI_Member_TotalOutstanding;?>'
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
									data: {action: 'ioh_complete_paypal_ren_payment', orderID: data.orderID, opted_out_donation:<?=isset($_POST['opted_out_donation']) && $_POST['opted_out_donation']==1 ? 1 : 0;?>, wp_user_id:'<?=$wp_user_id?>', nonce:'<?=hash('sha256','RLDKb[kNe0gSXUl{?n+TJ1K6$d6Q87er?ykIGK7xbC1'.$wp_user_id.date('Y-m-d-H'));?>'}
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
				<?php
				}
				} ?>
			});
			</script>
			<?php
			$html .= ob_get_clean();
		}
		$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : false;
		if ($action!='mymentor' && $action!='mymentees') {
		$html .= 
		($PaymentMethodName ? '<div style="padding-left:16px;margin-bottom:10px;">Payment Method: <strong>'.$PaymentMethodName.'</strong></div>' : '')
		."<div class=\"user-main-info\"><div>Membership Number: <strong>".$OOMI_Member_MemberId."</strong></div>
		<div>Membership Level: <strong>".str_replace("'","\'",$user_membership_type)."</strong></div>
		<div>Member since: <strong>".str_replace("'","\'",$created_at)."</strong></div>
		<!--<div>Renewal Date: <strong>".str_replace("'","\'",$expires_at)."</strong></div>--></div>";
		}
		return $html;
	}

}
add_shortcode( 'userextradata', 'create_userextradata_shortcode' );



/**
 * Pre-populate Woocommerce checkout fields
 */
add_filter('woocommerce_checkout_get_value', function($input, $key ) {
	global $current_user;
//print_r(get_user_meta($current_user->ID));
	switch ($key) :
		case 'billing_first_name':
		case 'shipping_first_name':
			return $current_user->first_name;
		break;

		case 'billing_last_name':
		case 'shipping_last_name':
			return $current_user->last_name;
		break;
		case 'billing_email':
			return $current_user->user_email;
		break;
		case 'billing_company':
			return get_user_meta($current_user->ID, "billing_company",1);
		break;
		case 'billing_address_1':
			return get_user_meta($current_user->ID, "mepr-address-one",1);
		break;
		case 'billing_address_2':
			return get_user_meta($current_user->ID, "mepr-address-two",1);
		break;
		case 'billing_city':
			return get_user_meta($current_user->ID, "mepr-address-city",1);
		break;
		case 'billing_state':
			return get_user_meta($current_user->ID, "mepr-address-state",1);
		break;
		case 'billing_postcode':
			return get_user_meta($current_user->ID, "mepr-address-zip",1);
		break;
		case 'billing_phone':
			return get_user_meta($current_user->ID, "mepr_phone_number",1);
		break;

	endswitch;
}, 11, 2);



/* Woocommerce Order History */

function shortcode_my_orders( $atts ) {
    extract( shortcode_atts( array(
        'order_count' => -1
    ), $atts ) );

	$current_action = get_query_var('action');
	//echo "<script>alert('".$current_action."');</script>";
	if($current_action == "payments") {
		ob_start();
		wc_get_template( 'myaccount/my-orders.php', array(
			'current_user'  => get_user_by( 'id', get_current_user_id() ),
			'order_count'   => $order_count
		));
    	return ob_get_clean();
	} else {
		return "";
	}
}
add_shortcode('my_orders', 'shortcode_my_orders');


// Replace "CHANGE_ME" with the actual facet _name_[facetwp facet="webinar_online"]
add_filter( 'facetwp_index_row', function( $params, $class ) {
    if ( 'webinar_online' == $params['facet_name'] ) {
        if ( '' != $params['facet_value'] ) {
            $params['facet_value'] = 'yes';
            $params['facet_display_value'] = 'Watch Online Now';
        }
        else {
            $params['facet_value'] = 'no';
            $params['facet_display_value'] = 'Coming Soon';
        }
    }
    return $params;
}, 10, 2 );

/*Add default product PLACEHOLDER image*/

add_filter('woocommerce_placeholder_img_src', 'custom_woocommerce_placeholder_img_src');

function custom_woocommerce_placeholder_img_src( $src ) {
	$upload_dir = wp_upload_dir();
	$uploads = untrailingslashit( $upload_dir['baseurl'] );
	// replace with path to your image
	$src = $uploads . '/2018/06/small-square-logo.png';
	 
	return $src;
}

add_action( 'wp_head', 'prefix_add_og_image');
function prefix_add_og_image( $img ) {
    if( is_post_type_archive( 'tribe_events' ) ) {
	    echo '<meta property="og:image" content="https://www.instituteofhospitality.org/wp-content/uploads/2017/03/coffee-deli.jpg" />';
    }
}
add_action('wp_head', 'wp_head_custom',50);
add_action('login_head', 'wp_head_custom');
function wp_head_custom() { ?>
<style>
	div.dd_cpd-frontend-list-entries .wp-list-table tbody th {
		padding-left: 8px;
	}
</style>
<?php
	$nonce = wp_create_nonce("view_receipt_transactions_nonce593617");
	?>
	<script type="text/javascript">
	jQuery(function ($) {
	$(document).on("click",".view_receipt_transactions",function(e) {
		e.preventDefault();
		var Receipt_RecordId = $(this).attr('Receipt_RecordId'), Receipt_ReceiptId = $(this).attr('Receipt_ReceiptId');
		$('<div></div>').appendTo('body').html('<div id="view_receipt_transactions_result"><img id="view_receipt_transactions_loader" src="/wp-admin/images/spinner-2x.gif" align="absmiddle" /></div>').dialog({
			modal: true,
			title: 'View transactions for receipt: '+Receipt_ReceiptId,
			zIndex: 10000,
			autoOpen: true,
			width:'80%',
			resizable: false,
			closeOnEscape: true,
			buttons: {
			  Close: function() {
				$(this).dialog("close");
			  }
			},
			close: function() {$(this).dialog('destroy').remove();}
		});
		$.ajax({
			url:'<?=admin_url('admin-ajax.php');?>',
			type:'POST',
			cache : false,
			dataType:'html',
			data : {
				action:'view_receipt_transactions',
				Receipt_RecordId:Receipt_RecordId,
				nonce:'<?=$nonce?>'
			},
			success : function(data) {
				$('#view_receipt_transactions_loader').remove();
				$('#view_receipt_transactions_result').html(data);
			}
		});
	});
	});
	</script>
<?php
}

add_action("wp_ajax_view_receipt_transactions", function () {
	if (!isset($_POST['nonce']) || !wp_verify_nonce( $_POST['nonce'], 'view_receipt_transactions_nonce593617')) {
		die('nonce failed');
	}
	if (empty($_POST['Receipt_RecordId']) || !is_numeric($_POST['Receipt_RecordId'])) {
		die('wrong params');
	}
	if (!is_user_logged_in()) die('not logged in');
	$wp_user_id = get_current_user_id();
	if (!($OOMI_Contact_RecordId = get_user_meta($wp_user_id, 'OOMI_Contact_RecordId', true))) die('No valid OOMI_Contact_RecordId');
	if (!($OOMI_Member_RecordId = get_user_meta($wp_user_id, 'OOMI_Member_RecordId', true))) die('No valid OOMI_Member_RecordId');
	$fields = array(
		'EntityName'=>'RECEIPT_TRANSACTION',
		'Fields'=>'ReceiptTransactionId,ModuleName,Invoice,InvoiceName,MemberRateTypeName,Amount',
		'Criterias'=>array((object)["Field"=>"Receipt","Operator"=>"3","Rank"=>"1","Value"=>$_POST['Receipt_RecordId']], (object)["Field"=>"Contact","Operator"=>"3","Rank"=>"2","Value"=>$OOMI_Contact_RecordId]),
		'Logic'=>'1 AND 2',
		'PageNo'=>1,
		'PageSize'=>'20',
	);
	$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
	if ($resp2 && $resp2->Error->ErrorCode == 200 && $resp2->Records) { ?>
		<table style="width:100%;border:solid 1px #ccc;" cellpadding="6">
			<thead>
			  <tr>
				<th style="width:23%;text-align:left;">Receipt Transaction ID</th>
				<th style="width:18%;text-align:left;">Module</th>
				<th style="width:18%;text-align:left;">Invoice</th>
				<th style="width:18%;text-align:left;">Member Rate Type</th>
				<th style="width:10%;text-align:left;">VAT Amount</th>
				<th style="width:13%;text-align:left;">Amount</th>
			  </tr>
			</thead>
			<tbody>
	<?php
		foreach ($resp2->Records as $receipt_trans) {
			$receipt_trans_vat_amount = 0.00;
			if ($receipt_trans->ModuleName == 'Membership') {
				$fields = array(
					'EntityName'=>'MEMBER_RECEIPT',
					'Fields'=>'VatAmount',
					'Criterias'=>array((object)["Field"=>"Receipt","Operator"=>"3","Rank"=>"1","Value"=>$_POST['Receipt_RecordId']], (object)["Field"=>"Member","Operator"=>"3","Rank"=>"2","Value"=>$OOMI_Member_RecordId]),
					'Logic'=>'1 AND 2',
					'PageNo'=>1,
					'PageSize'=>'20',
				);
				$resp3=OOMI::OomiRunAPI('GetEntity', $fields);
				if ($resp3 && $resp3->Error->ErrorCode == 200 && $resp3->Records) {
					$receipt_trans_vat_amount = $resp3->Records[0]->VatAmount;
				}
			} else {
				$fields = array(
					'EntityName'=>'INVOICE',
					'Fields'=>'VatAmount',
					'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$receipt_trans->Invoice]),
					'Logic'=>'1',
					'PageNo'=>1,
					'PageSize'=>1
				);
				$resp3=OOMI::OomiRunAPI('GetEntity', $fields);
				if ($resp3 && $resp3->Error->ErrorCode == 200 && $resp3->Records) {
					$receipt_trans_vat_amount = $resp3->Records[0]->VatAmount;
				}
			}
			?>
			<tr>
			<td><?=$receipt_trans->ReceiptTransactionId; ?></td>
			<td><?=$receipt_trans->ModuleName; ?></td>
			<td><?=$receipt_trans->InvoiceName; ?></td>
			<td><?=$receipt_trans->MemberRateTypeName; ?></td>
			<td>&pound;<?=$receipt_trans_vat_amount; ?></td>
			<td>&pound;<?=$receipt_trans->Amount; ?></td>
			</tr>
		<?php } ?>
		</tbody>
		</table>
	<?php
	} else {
		die('No Transactions found.');
	}
	exit;
});
add_action("wp_ajax_nopriv_view_receipt_transactions", function () {die('Only allowed when logged in.');});

add_action('admin_head', function () {
	//Add Save button and func to /wp-admin/edit.php?page=tribe-common&tab=display&post_type=tribe_events
	if (isset($_GET['page']) && $_GET['page']=='tribe-common' && isset($_GET['tab']) && ($_GET['tab']=='display' || $_GET['tab']=='general') && isset($_GET['post_type']) && $_GET['post_type']=='tribe_events' && strtok($_SERVER['REQUEST_URI'], '?')=='/wp-admin/edit.php') { ?>
	<script type="text/javascript">
		jQuery(function ($) {
			$('div.tribe-settings-form form div.tribe-settings-form-wrap').append('<fieldset id="tribe-field-submit" class="tribe-field tribe-field-text tribe-size-small"><legend class="tribe-field-label">&nbsp;</legend><div class="tribe-field-wrap"><input type="submit" class="button-primary" name="submit_admin_area_tribe_events_tab_display" value="Save Changes" style="width:auto;cursor:pointer;font-size:16px;"></div></fieldset>');
		});
	</script>
	<?php
		if (isset($_POST['submit_admin_area_tribe_events_tab_display'])) {
			$options = Tribe__Settings_Manager::get_options();
			foreach ($options as $key=>$val) {
				if (isset($_POST[$key])) {
					$options[$key] = $_POST[$key];
				}
			}
			Tribe__Settings_Manager::set_options($options);
			wp_safe_redirect('/wp-admin/edit.php?page=tribe-common&tab='.$_GET['tab'].'&post_type=tribe_events');exit;
		}
	}
	if (isset($_GET['post_type']) && $_GET['post_type']=='product' && strtok($_SERVER['REQUEST_URI'], '?')=='/wp-admin/edit.php') { ?>
	<style>
		/*for the listgrid on http://iohdd.staging.wpengine.com/wp-admin/edit.php?post_type=product*/
		table.wp-list-table .column-name, .column-mepr-access {
			width: 8%;
		}
	</style>
	<?php
	}
	if (isset($_GET['post_type']) && $_GET['post_type']=='tribe_events' && strtok($_SERVER['REQUEST_URI'], '?')=='/wp-admin/edit.php') { ?>
	<style>
		/*for the listgrid on https://iohdd.staging.wpengine.com/wp-admin/edit.php?post_type=tribe_events*/
		.fixed .column-tags, .column-mepr-access {
			width: 8%;
		}
		.fixed .column-end-date {
			width: 10%;
		}
		.fixed .column-start-date {
			width: 11%;
		}
		.fixed .column-events-cats {
			width: 13%;
		}
	</style>
	<?php
	}
	if (isset($_GET['page']) && $_GET['page']=='wc-settings' && isset($_GET['tab']) && $_GET['tab']=='tax' && isset($_GET['section']) && strpos($_GET['section'],'oomi')!==false && strtok($_SERVER['REQUEST_URI'], '?')=='/wp-admin/admin.php') { ?>
		<script type="text/javascript">
			jQuery(function ($) {
				$('div.wrap.woocommerce form#mainform ul.subsubsub').prepend('<div class="updated inline" style="padding:7px;font-size:130%;"><b>WARNING</b>: Tax Rates are synced from OOMI (every night). Any changes made here will be overwritten by those coming from OOMI.</div>');
			});
		</script>
	<?php
	}
	if (strtok($_SERVER['REQUEST_URI'], '?')=='/wp-admin/user-edit.php' && isset($_GET['user_id'])) {
		$username='';
		if ($wp_user = get_user_by('id',$_GET['user_id'])) {
			$username=$wp_user->user_login;
		}
		?>
		<script type="text/javascript">
			jQuery(function ($) {
				var ft = $('.form-table.mepr-form table.form-table');
				ft.prev('h3').html('Active Oomi Membership');
				ft.children('tbody').children('tr').children('td').children('label').children('input[type="checkbox"]').hide();
				ft.children('tbody').children('tr').children('td').children('label').html('<a href="/wp-admin/admin.php?page=memberpress-trans&member=<?=urlencode($username);?>&status=complete" target="_blank">'+ft.children('tbody').children('tr').children('td').children('label').html().replace('ID:', 'Transaction ID:')+'</a>');
			});
		</script>
	<?php }
});

if (isset($_REQUEST['page']) && ($_REQUEST['page'] == 'dd_notification_templates' || $_REQUEST['page'] == 'dd_notification_templates_about' || $_REQUEST['page'] == 'dd_notification_templates_html_wrappers'))
	add_action('admin_enqueue_scripts', function () {
		wp_register_style(__CLASS__.'-jquery-ui', '//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css');
		wp_enqueue_style(__CLASS__.'-jquery-ui');

		wp_register_script(__CLASS__.'-jquery-ui', 'https://code.jquery.com/ui/1.12.1/jquery-ui.js');
		wp_enqueue_script(__CLASS__.'-jquery-ui');
	});
	
add_filter('login_redirect', function($redirect_to, $request, $user) {
	if (!is_wp_error($user)) {
		$wp_capabilities = get_user_meta($user->ID, 'wp_capabilities', true);
		if ((!is_array($wp_capabilities) || !array_key_exists('administrator', $wp_capabilities)) && DD_memberpress_extension::dd_mepr_get_user_membership_types($user->ID)) {
			$redirect_to = '/account/?ioh_welcome_message=1';
		}
	}
	return $redirect_to;
}, 10, 3);



//MEPR
add_filter('send_password_change_email', '__return_false');
add_action('mepr-membership-save-meta', function($product) {
	//update the extra IOH memberhip type fields (Admin Fee, VAT %, Constant) added in plugins/memberpress/app/views/admin/products/form.php
	foreach (array('IOH_international_mepr_product_price','IOH_mepr_product_admin_fee','IOH_mepr_product_vat','IOH_mepr_product_constant') as $meta_key) {
		update_post_meta($product->ID, $meta_key, isset($_POST[$meta_key]) ? stripslashes($_POST[$meta_key]) : '');
	}
});
add_filter('mepr_countries', function($countries,$prioritize_my_country) {
	if (isset($countries['GB'])) {
		$countries['GB']='United Kingdom';
	}
	if (isset($countries['US'])) {
		$countries['US']='United States';
	}
	return $countries;
}, 10, 2);
/*
add_filter('mepr-login-redirect-url', function($redirect_to) {
	$redirect_to = '/account/?ioh_welcome_message=1';
	return $redirect_to;
});
*/
add_action('mepr_account_payments', function($mepr_current_user) { ?>
<style>
	#mepr-account-payments-table, #mepr-payments-paging {
		display: none;
	}
</style>
<?php
if (($OOMI_Contact_RecordId = get_user_meta($mepr_current_user->ID, 'OOMI_Contact_RecordId', true)) && get_user_meta($mepr_current_user->ID, 'OOMI_Member_RecordId', true)) {
	//historic receipts from oomi
	$fields = array(
		'EntityName'=>'RECEIPT',
		'Fields'=>'ReceiptId,ModuleName,ReceiptDate,Amount,TotalOutstanding,ReceiptStatusName',
		'Criterias'=>array((object)["Field"=>"Archive","Operator"=>"4","Rank"=>"1","Value"=>"Y"], (object)["Field"=>"Contact","Operator"=>"3","Rank"=>"2","Value"=>$OOMI_Contact_RecordId]),
		'Logic'=>'1 AND 2',
		'PageNo'=>1,
		'PageSize'=>'20',
	);
	$resp=OOMI::OomiRunAPI('GetEntity', $fields);
	if ($resp && $resp->Error->ErrorCode == 200 && $resp->Records) { ?>
<h2>Historic Receipts</h2>
	<table style="width:100%;border:solid 1px #ccc;" cellpadding="8" class="historic_receipts">
		<thead>
		  <tr>
			<th style="width:13%;">Receipt ID</th>
			<th style="width:13%;">Module</th>
			<th style="width:15%;">Receipt Date</th>
			<th style="width:13%;">Amount</th>
			<th style="width:13%;">Total Outstanding</th>
			<th style="width:13%;">Receipt Status</th>
			<th>Action(s)</th>
		  </tr>
		</thead>
		<tbody>
		<?php
		$i=0;
		foreach ($resp->Records as $receipt) {
			$ReceiptDate_stamp = strtotime(str_replace('.000', '', $receipt->ReceiptDate)); ?>
		  <tr class="<?=$i%2 == 0 ? 'even' : 'odd'?>">
			<td><?=$receipt->ReceiptId; ?></td>
			<td><?=$receipt->ModuleName; ?></td>
			<td><?=$ReceiptDate_stamp ? date('d/m/Y H:i', $ReceiptDate_stamp) : ''; ?></td>
			<td>&pound;<?=$receipt->Amount; ?></td>
			<td><?=$receipt->TotalOutstanding; ?></td>
			<td><?=$receipt->ReceiptStatusName; ?></td>
			<td><ul>
				<li><a href="/account/?action=payments&download_receipt=<?=$receipt->RecordId?>" target="_blank">Download receipt</a></li>
				<li><a href="#" class="view_receipt_transactions" Receipt_ReceiptId="<?=$receipt->ReceiptId?>" Receipt_RecordId="<?=$receipt->RecordId?>">View Transactions</a></li>
				</ul></td>
		  </tr>
		<?php
			$i++;
		}
		?>
	</tbody>
	</table>
	<?php
	}
}
});
add_action('mepr-forgot-password-form', function() { ?>
<div><i>Once a password reset is requested here, you'll receive an email within 15 minutes. Please also check your junk folder for the email too. If the email doesn't arrive please contact us for help: <a href="mailto:membership@instituteofhospitality.org">membership@instituteofhospitality.org</a> or call +44 (0)20 8661 4900.</i></div>
<?php
});
add_action('mepr-account-home-before-name', function($mepr_current_user) {
	$billing_company = get_user_meta($mepr_current_user->ID, 'billing_company', true); ?>
	<div class="mp-form-row mepr_custom_field organisation_choice">
		<div class="col-md-12" style="padding-left: 0px;">
			Your current organisation: <strong><?=$billing_company;?></strong>
		</div>
		<div class="col-md-4" style="padding-left: 0px;">
			<label style="cursor: pointer;">
				<input type="radio" name="organisation_choice" value="" checked />
				No Organisation Change<br />
			</label>
		</div>
		<div class="col-md-5" style="padding-left: 0px;">
			<label style="cursor: pointer;">
				<input type="radio" name="organisation_choice" value="existing" />
				Select Another Existing Organisation<br />
			</label>
		</div>
		<div class="col-md-3" style="padding-left: 0px;">
			<label style="cursor: pointer;">
				<input type="radio" name="organisation_choice" value="new" />
				Create a new one
			</label>
		</div>
	</div>
	<div class="mp-form-row mepr_custom_field billing_company" id="search_existing_organisations_wrapper" style="display:none;">
		<input name="OOMI_Contact_MainAccount_RecordId" id="OOMI_Contact_MainAccount_RecordId" class="mepr-form-input " value="" type="hidden" />
		<div class="mp-form-label">
		  <label for="search_existing_organisations">Select Organisation:</label>
		</div>
		<input id="search_existing_organisations" autocomplete="off" placeholder="Start typing company name or postcode to search existing organisations (3 or more chrs)" class="mepr-form-input" value="" type="text" /><div id="search_existing_organisations_result" style="position: absolute;min-width:200px;max-height:200px;background-color:#FFF;overflow: auto;z-index: 1000;"></div><div id="search_existing_organisations_result_selected" style="overflow: auto;z-index:600;"></div>
	</div>
	<div class="mp-form-row mepr_custom_field billing_company" id="new_organisation_wrapper" style="display:none;">
		<div class="mp-form-label">
		  <label for="billing_company">New Organisation:</label>
		</div>
		<input name="billing_company" id="billing_company" class="mepr-form-input" value="" type="text" />
	</div>
<?php
});

//DD CPD
add_action('add_meta_boxes', 'add_meta_boxes',11);
function add_meta_boxes() {
	add_meta_box(
		__CLASS__.'dd-cpd-event_points',
		'OOMI CPD '.dd_cpd::get_dd_cpd_entry_field_label('points_or_hours'),
		'dd_cpd_events_meta_box', //Callback function
		'tribe_events',
		'side','high'
	);
}
function dd_cpd_events_meta_box($post) {
	$OOMI_CpdPoints = 0;
	if (($OOMI_CpdPoints = get_post_meta($post->ID, 'OOMI_CpdPoints', true))) {
		$OOMI_CpdPoints = dd_cpd::convert_seconds_to_h_m_format($OOMI_CpdPoints);
	}
	echo $OOMI_CpdPoints;
}
add_filter('dd_cpd_number_of_points_hours_needed_to_complete_cpd_cycle',function ($number_of_points_hours_needed_to_complete_cpd_cycle, $wp_user_id) {
	global $wpdb;
	//When a user joins in Half-2 of current year the CPD hours requirements must be reduced to 50% of annual requirement
	if (($user_registered = $wpdb->get_var("SELECT user_registered FROM wp_users WHERE ID=".absint($wp_user_id))) && ($stamp = strtotime($user_registered)) && date('Y',$stamp)==date('Y') && date('n',$stamp)>6) {
		$is_points_or_is_hours = dd_cpd::get_is_points_or_is_hours();
		if ($is_points_or_is_hours == 'hours') {
			$number_of_points_hours_needed_to_complete_cpd_cycle_is_valid_time_duration = dd_cpd::is_valid_h_m_format($number_of_points_hours_needed_to_complete_cpd_cycle);
			if ($number_of_points_hours_needed_to_complete_cpd_cycle_is_valid_time_duration) {
				$number_of_points_hours_needed_to_complete_cpd_cycle = dd_cpd::convert_h_m_format_to_seconds($number_of_points_hours_needed_to_complete_cpd_cycle);
				$number_of_points_hours_needed_to_complete_cpd_cycle = round($number_of_points_hours_needed_to_complete_cpd_cycle/2,2);
			}
		} else {
			$number_of_points_hours_needed_to_complete_cpd_cycle = round($number_of_points_hours_needed_to_complete_cpd_cycle/2,2);
		}
		if ($is_points_or_is_hours == 'hours' && $number_of_points_hours_needed_to_complete_cpd_cycle_is_valid_time_duration) {
			$number_of_points_hours_needed_to_complete_cpd_cycle = dd_cpd::convert_seconds_to_h_m_format($number_of_points_hours_needed_to_complete_cpd_cycle);
		}
	}
	return $number_of_points_hours_needed_to_complete_cpd_cycle;
},10,2);
add_filter('dd_cpd_get_points_hours_from_external_events',function ($external_points_hours, $wp_user_id) {
	//Disable for now
	return $external_points_hours;
	
	if (!($current_cycle = dd_cpd::get_current_cycle(['from_date','to_date'])) || !$current_cycle->from_date || !$current_cycle->to_date) {
		return $external_points_hours;
	}
	$current_cycle_from_date_stamp = strtotime($current_cycle->from_date);
	$current_cycle_to_date_stamp = strtotime($current_cycle->to_date);
	// Get all customer orders within the current cycle
    $customer_orders = get_posts( array(
        'numberposts' => -1,
        'date_query' => array(
			array(
				'before' => array(
					'year'  => date('Y',$current_cycle_to_date_stamp),
					'month' => date('m',$current_cycle_to_date_stamp),
					'day'   => date('d',$current_cycle_to_date_stamp)
				),
				'after' => array(
					'year'  => date('Y',$current_cycle_from_date_stamp),
					'month' => date('m',$current_cycle_from_date_stamp),
					'day'   => date('d',$current_cycle_from_date_stamp)
				),
				'inclusive' => true,
			),
		),
        'meta_key'    => '_customer_user',
        'meta_value'  => $wp_user_id,
        'post_type'   => ['shop_order'], //wc_get_order_types(),
        'post_status' =>['wc-completed'] //array_keys( wc_get_order_statuses() ),
    ));
	$events_whose_CpdPoints_are_used = [];
	foreach ($customer_orders as $thepost) {
		if (($tribe_tickets_meta = get_post_meta($thepost->ID, '_tribe_tickets_meta', true))) {
			foreach ($tribe_tickets_meta as $event_ticket_post_id => $delegates) {
				if (($event_ticket_post = get_post($event_ticket_post_id)) && $event_ticket_post->post_type == 'product' && $event_ticket_post->post_status == 'publish' && ($event_post_id = get_post_meta($event_ticket_post_id, '_tribe_wooticket_for_event', true)) && !in_array($event_post_id, $events_whose_CpdPoints_are_used) && ($event_CpdPoints = get_post_meta($event_post_id, 'OOMI_CpdPoints', true)) && ($event_post = get_post($event_post_id)) && $event_post->post_type == 'tribe_events' && $event_post->post_status == 'publish') {
					$events_whose_CpdPoints_are_used[] = $event_post_id;
					$external_points_hours+=$event_CpdPoints;
				}
			}
		}
	}
	//check if the user is a delegate in a booked event, if so we must add the event points too
	global $wpdb;
	if (($OOMI_Member_MemberId = get_user_meta($wp_user_id, 'OOMI_Member_MemberId', true)) && ($customer_orders = $wpdb->get_col('SELECT pm.post_id FROM `wp_postmeta` pm JOIN wp_posts p ON p.ID=pm.post_id WHERE pm.`meta_key` = \'_tribe_tickets_meta\' AND pm.meta_value LIKE \'%membership-number%\' AND pm.meta_value LIKE \'%'.esc_sql($OOMI_Member_MemberId).'%\' AND p.post_type=\'shop_order\' AND p.post_status=\'wc-completed\' AND p.post_date >= \''.$current_cycle->from_date.'\' AND p.post_date <= \''.$current_cycle->to_date.'\''))) {
		foreach ($customer_orders as $post_id) {
			if (($tribe_tickets_meta = get_post_meta($post_id, '_tribe_tickets_meta', true))) {
				foreach ($tribe_tickets_meta as $event_ticket_post_id => $delegates) {
					if (($event_ticket_post = get_post($event_ticket_post_id)) && $event_ticket_post->post_type == 'product' && $event_ticket_post->post_status == 'publish' && ($event_post_id = get_post_meta($event_ticket_post_id, '_tribe_wooticket_for_event', true)) && !in_array($event_post_id, $events_whose_CpdPoints_are_used) && ($event_CpdPoints = get_post_meta($event_post_id, 'OOMI_CpdPoints', true)) && ($event_post = get_post($event_post_id)) && $event_post->post_type == 'tribe_events' && $event_post->post_status == 'publish') {
						$events_whose_CpdPoints_are_used[] = $event_post_id;
						$external_points_hours+=$event_CpdPoints;
					}
				}
			}
		}
	}
	if (dd_cpd::get_is_points_or_is_hours() == 'hours') {
		$external_points_hours = dd_cpd::convert_seconds_to_h_m_format($external_points_hours);
	}
	return $external_points_hours;
},10,2);
add_filter('dd_cpd_add_admin_area_users_column',function ($add_it) {
	$add_it = false;
	return $add_it;
});
add_filter('dd_cpd_user_cpd_entries_grid_only_columns',function ($columns) {
	foreach (['point_year','reason','learning_outcome','work_completed'] as $f) {
		if (isset($columns[$f])) {
			unset($columns[$f]);
		}
	}
	return $columns;
});
/*
add_action('admin_menu', function () {
	add_submenu_page('dd_cpd', 'Push CPD Entries into Oomi', 'Push CPD Entries into Oomi', 'manage_options', 'ioh_push_cpd_entries_into_oomi', 'ioh_push_cpd_entries_into_oomi');
});
function ioh_push_cpd_entries_into_oomi() {
	global $wpdb;
	if (isset($_POST['submitit']) && !empty($_POST['cycle_id']) && is_numeric($_POST['cycle_id'])) {
		$cycle = $wpdb->get_row('SELECT title, from_date, to_date FROM dd_cpd_cycles WHERE cycle_id='.$_POST['cycle_id']);
		$results = $wpdb->get_results('SELECT * FROM dd_cpd_user_entries WHERE cycle_id='.$_POST['cycle_id'].' AND id NOT IN (SELECT user_entry_id FROM dd_cpd_user_entries_meta WHERE meta_key=\'OOMI_API_CONTACT_CPD_DETAIL_RecordId\' AND meta_value IS NOT NULL AND meta_value!=\'\') LIMIT 50');
		$count=0;
		foreach ($results as $result) {
			if (($OOMI_Contact_RecordId = get_user_meta($result->wp_user_id, 'OOMI_Contact_RecordId', true)) && $cycle && $cycle->from_date) {
				//CpdPoints in oomi will be the number of minutes from points_or_hours (which is hours)
				$CpdPoints = $result->points_or_hours;
				if (!dd_cpd::is_valid_h_m_format($CpdPoints)) $CpdPoints = '';
				else {
					$CpdPoints = dd_cpd::convert_h_m_format_to_seconds($CpdPoints);
					$CpdPoints = ceil($CpdPoints/60); //in mins
				}
				$fields = array(
					'EntityName'=>'API_CONTACT_CPD_DETAIL',
					'Contact'=>$OOMI_Contact_RecordId,
					'CpdPoints'=>$CpdPoints,
					'PointDate'=>$result->date,
					'PointYear'=>date('Y', strtotime($cycle->from_date)),
					'Reason'=>$result->reason,
					'LearningOutcome'=>$result->learning_outcome,
					'WorkCompleted'=>$result->work_completed,
					'ShortDescription'=>substr($result->title,0,100),
				);
				$resp=OOMI::OomiRunAPI('InsertAPI', $fields);
				if ($resp && $resp->Error->ErrorCode == 200) {
					$OOMI_API_CONTACT_CPD_DETAIL_RecordId = json_decode($resp->Records);
					if (is_object($OOMI_API_CONTACT_CPD_DETAIL_RecordId)) {
						$OOMI_API_CONTACT_CPD_DETAIL_RecordId = $OOMI_API_CONTACT_CPD_DETAIL_RecordId->RecordId;
					}
//					$OOMI_API_CONTACT_CPD_DETAIL_RecordId = null;
//					$attempts = 0;
//					while (!$OOMI_API_CONTACT_CPD_DETAIL_RecordId) {
//						$fields = array(
//							'EntityName'=>'CONTACT_CPD_DETAIL',
//							'Fields'=>'RecordId',
//							'Criterias'=>array((object)["Field"=>"Contact","Operator"=>"3","Rank"=>"1","Value"=>$OOMI_Contact_RecordId]),
//							'Logic'=>'1',
//							'PageNo'=>1,
//							'PageSize'=>1
//						);
//						$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
//						if ($resp2 && $resp2->Error->ErrorCode == 200) {
//							$OOMI_API_CONTACT_CPD_DETAIL_RecordId = $resp2->Records[0]->RecordId;
//						} else {
//							sleep(3);
//							$attempts++;
//						}
//						if ($attempts==11) {
//							break 1;
//						}
//					}
					dd_cpd::update_user_entry_meta($result->id, 'OOMI_API_CONTACT_CPD_DETAIL_RecordId', $OOMI_API_CONTACT_CPD_DETAIL_RecordId);
					$count++;
				} else {
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?dd_cpd_msg='.urlencode('API_CONTACT_CPD_DETAIL could not be created in OOMI - '.$resp->Error->ErrorDescription).'&is_error=1');exit;
				}
			}
		}
		wp_safe_redirect('/wp-admin/admin.php?page=ioh_push_cpd_entries_into_oomi&msg_dd_cpd='.urlencode($count.' CPD Entries have been pushed into oomi.'));exit;
	}
	$results = $wpdb->get_results('SELECT cycle_id, title, from_date, to_date FROM dd_cpd_cycles ORDER BY from_date DESC');
	?>
	<h2>Push CPD Entries into Oomi (max 50 at a time)</h2>
	<form action="" method="post" style="border: solid 1px #ccc;">
		<div class="container">
		<div class="row">
			<div class="col-sm-4" style="vertical-align: top;"><b>Select Cycle</b></div>
			<div class="col-sm-8">
				<?php
				foreach ($results as $result) {
					$count = $wpdb->get_var('SELECT COUNT(id) FROM dd_cpd_user_entries WHERE cycle_id='.$result->cycle_id.' AND id NOT IN (SELECT user_entry_id FROM dd_cpd_user_entries_meta WHERE meta_key=\'OOMI_API_CONTACT_CPD_DETAIL_RecordId\' AND meta_value IS NOT NULL AND meta_value!=\'\')');
				?>
				<label><input type="radio" name="cycle_id" value="<?=$result->cycle_id?>" /> <?=$result->title . ' ('.date('d/m/Y', strtotime($result->from_date)).' - '.date('d/m/Y', strtotime($result->to_date)).')'?></label> <?=$count?> CPD entries
				<?php
				}
				?>
			</div>
		</div>
		<div class="row">
			<div class="col-sm-4" style="vertical-align: top;"></div>
			<div class="col-sm-8"><input type="submit" name="submitit" value="Submit" /></div>
		</div>
		</div>
	</form>
<?php
}*/

add_action('dd_cpd_frontendentry_post_save',function ($entry_id) {
	//hook the cpd entry into oomi
	$wp_user_id = get_current_user_id();
	if (($OOMI_Contact_RecordId = get_user_meta($wp_user_id, 'OOMI_Contact_RecordId', true)) && ($current_cycle_from_date = dd_cpd::get_current_cycle(['from_date']))) {
		//CpdPoints in oomi will be the number of minutes from points_or_hours (which is hours)
		$CpdPoints = stripslashes($_POST['dd_cpd_entry_fields']['points_or_hours']);
		if (!dd_cpd::is_valid_h_m_format($CpdPoints)) $CpdPoints = '';
		else {
			$CpdPoints = dd_cpd::convert_h_m_format_to_seconds($CpdPoints);
			$CpdPoints = ceil($CpdPoints/60); //in mins
		}
		$fields = array(
			'EntityName'=>'API_CONTACT_CPD_DETAIL',
			'Contact'=>$OOMI_Contact_RecordId,
			'CpdPoints'=>$CpdPoints,
			'PointDate'=>stripslashes($_POST['dd_cpd_entry_fields']['date']),
			'PointYear'=>date('Y', strtotime($current_cycle_from_date)),
			'Reason'=>stripslashes($_POST['dd_cpd_entry_fields']['reason']),
			'LearningOutcome'=>stripslashes($_POST['dd_cpd_entry_fields']['learning_outcome']),
			'WorkCompleted'=>stripslashes($_POST['dd_cpd_entry_fields']['work_completed']),
			'ShortDescription'=>substr(stripslashes($_POST['dd_cpd_entry_fields']['title']),0,100),
		);
		if (!empty($_POST['ID']) && is_numeric($_POST['ID']) && ($OOMI_CONTACT_CPD_DETAIL_RecordId = dd_cpd::get_user_entry_meta($_POST['ID'], 'OOMI_CONTACT_CPD_DETAIL_RecordId'))) {
			$fields['ContactCpdRecordId'] = $OOMI_CONTACT_CPD_DETAIL_RecordId;
			$resp=OOMI::OomiRunAPI('InsertAPI', $fields);
			if ($resp && $resp->Error->ErrorCode == 200) {
			} else {
				wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?dd_cpd_msg='.urlencode('API_CONTACT_CPD_DETAIL could not be updated in OOMI - '.$resp->Error->ErrorDescription).'&is_error=1');exit;
			}
		} else {
			$resp=OOMI::OomiRunAPI('InsertAPI', $fields);
			if ($resp && $resp->Error->ErrorCode == 200) {
				$RecordId = json_decode($resp->Records);
				if (is_object($RecordId)) {
					$RecordId = $RecordId->RecordId;
				}
				$OOMI_CONTACT_CPD_DETAIL_RecordId = null;
				$attempts = 0;
				while (!$OOMI_CONTACT_CPD_DETAIL_RecordId) {
					$fields = array(
						'EntityName'=>'API_CONTACT_CPD_DETAIL',
						'Fields'=>'ContactCpdRecordId',
						'Criterias'=>array((object)["Field"=>"RecordId","Operator"=>"3","Rank"=>"1","Value"=>$RecordId]),
						'Logic'=>'1',
						'PageNo'=>1,
						'PageSize'=>1
					);
					$resp2=OOMI::OomiRunAPI('GetEntity', $fields);
					if ($resp2 && $resp2->Error->ErrorCode == 200) {
						$OOMI_CONTACT_CPD_DETAIL_RecordId = $resp2->Records[0]->ContactCpdRecordId;
					} else {
						sleep(3);
						$attempts++;
					}
					if ($attempts==11) {
						break 1;
					}
				}
				if (!$OOMI_CONTACT_CPD_DETAIL_RecordId) {
					wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?dd_cpd_msg='.urlencode('API_CONTACT_CPD_DETAIL ContactCpdRecordId could not be fetched from OOMI.').'&is_error=1');exit;
				}
				dd_cpd::update_user_entry_meta($entry_id, 'OOMI_CONTACT_CPD_DETAIL_RecordId', $OOMI_CONTACT_CPD_DETAIL_RecordId);
			} else {
				wp_safe_redirect(strtok($_SERVER['REQUEST_URI'], '?').'?dd_cpd_msg='.urlencode('API_CONTACT_CPD_DETAIL could not be created in OOMI - '.$resp->Error->ErrorDescription).'&is_error=1');exit;
			}
		}
	}
});
add_filter('dd_cpd_frontend_cpd_entries_list_class_file',function ($file) {
	return get_stylesheet_directory() .'/custom_classes/ioh_user_cpd_entries.php';
});
add_filter('dd_cpd_frontend_cpd_entries_list_class_name',function ($class_name) {
	return 'ioh_user_cpd_entries';
});
add_filter('dd_cpd_entry_fields',function ($dd_cpd_entry_fields) {
	if (isset($dd_cpd_entry_fields['point_year'])) return $dd_cpd_entry_fields;
	//loop thorugh the $default_fields to put the custom fields in the desired order
	$dd_cpd_entry_fields_new = [];
	foreach ($dd_cpd_entry_fields as $f_name => $details) {
		$dd_cpd_entry_fields_new[$f_name] = $details;
		if ($f_name == 'date') {
			$dd_cpd_entry_fields_new['point_year'] = array('title'=>'Point Year','type'=>'number','is_required'=>0);
			$dd_cpd_entry_fields_new['reason'] = array('title'=>'Reason','type'=>'textarea','is_required'=>0);
		}
	}
	return $dd_cpd_entry_fields_new;
});
add_filter('dd_cpd_export_frontend_entries_to_pdf_client_css',function ($css) {
	$now = time();
	return '
	@import url(/wp-content/plugins/memberpress/css/ui/theme.css?ver='.$now.');
	@import url(/wp-content/plugins/contact-form-7/includes/css/styles.css?ver='.$now.');
	@import url(/wp-content/plugins/event-tickets-plus/src/resources/css/tickets.css?ver='.$now.');
	@import url(/wp-content/plugins/the-events-calendar/src/resources/css/tribe-events-full.min.css?ver='.$now.');
	@import url(/wp-content/plugins/the-events-calendar/src/resources/css/tribe-events-full-mobile.min.css?ver='.$now.');
	@import url(/wp-content/plugins/the-events-calendar/src/resources/css/admin-menu.min.css?ver='.$now.');
	@import url(/wp-content/uploads/maxmegamenu/style.css?ver='.$now.');
	@import url(/wp-content/plugins/megamenu-pro/icons/fontawesome/css/font-awesome.min.css?ver='.$now.');
	@import url(/wp-content/plugins/megamenu-pro/icons/genericons/genericons/genericons.css?ver='.$now.');
	@import url(/wp-content/themes/Avada/assets/css/style.min.css?ver='.$now.');
	@import url(/wp-content/themes/ioh-avada-child-theme/style.css?ver='.$now.');
	@import url(/wp-content/themes/ioh-avada-child-theme/balloon.css-master/balloon.min.css?ver='.$now.');
	@import url(/wp-content/plugins/wordpress-seo/css/dist/adminbar-820.min.css?ver='.$now.');
	@import url(/wp-content/uploads/fusion-styles/fusion-106541.min.css?ver='.$now.');
	';
});
add_action('dd_cpd_client_db_upgrade',function () {
	global $wpdb;
	$client_db_version = get_option('dd_cpd_client_db_version','0.99.99');
	$client_version = '1.0.1';
	while (version_compare($client_db_version, $client_version) < 0) {
		if ($client_db_version == '0.99.99') {
			foreach (array('Work-based learning','Learning by doing','Case studies','Reflective practice','Audit of service users',
				'Coaching from others',
				'Discussions with colleagues',
				'Peer review',
				'Gaining and learning from experience',
				'Involvement in the wider, profession-related work of your employer (for example, being a representative on a committee)',
				'Work shadowing',
				'Secondments',
				'Job rotation',
				'Journal club',
				'In-service training',
				'Supervising staff or students',
				'Expanding your role',
				'Significant analysis of events',
				'Filling in self-assessment questionnaires',
				'Project work',

				'Professional activities','Involvement in a professional body, specialist-interest group or other groups','Lecturing or teaching','Mentoring',
				'Being an examiner',
				'Being a tutor',
				'Organising journal clubs or other specialist groups',
				'Maintaining or developing specialist skills (for example, musical skills)',
				'Being an expert witness',
				'Giving presentations at conferences',
				'Organising accredited courses',
				'Supervising research or students',
				'Being a national assessor',

				'Formal and educational','Courses','Further education','Research',
				'Attending conferences',
				'Writing articles or papers',
				'Going to seminars',
				'Distance or online learning',
				'Going on courses accredited by a professional body',
				'Planning or running a course',

				'Self-directed learning','Reading journals or articles','Reviewing books or articles',
				'Updating your knowledge through the internet or TV',
				'Keeping a file of your progress',

				'Other','Relevant public service or voluntary work') as $opt) {
					$is_group = in_array($opt, ['Work-based learning', 'Professional activities', 'Formal and educational', 'Self-directed learning', 'Other']) ? 1 : 0;
					if (!$wpdb->get_var($wpdb->prepare("SELECT id FROM dd_cpd_field_options WHERE field_name='activity_type' AND option_title=%s",$opt))) $wpdb->insert('dd_cpd_field_options',['field_name'=>'activity_type','option_title'=>$opt, 'is_group' => $is_group]);
			}
		}
		if ($client_db_version == '1.0.0') {
			if (
				$wpdb->query('ALTER TABLE `dd_cpd_user_entries` ADD `point_year` TEXT DEFAULT NULL AFTER `date`') === false
				|| $wpdb->query('ALTER TABLE `dd_cpd_user_entries` ADD `reason` TEXT DEFAULT NULL AFTER `point_year`') === false
			) {
				wp_die('client_db_version 1.0.0 failed - ' .$wpdb->last_error);
			}
		}
		$client_db_version=dd_cpd::increment_version($client_db_version);
	}
	update_option('dd_cpd_client_db_version', $client_db_version);
});

add_action('after_setup_theme', function () {
	//hide the admin menu on the frontend for non admins
	if (!current_user_can('administrator') && !current_user_can('editor') && !is_admin()) {
		show_admin_bar(false);
	}
	$dirname = get_stylesheet_directory();
	load_child_theme_textdomain('Avada', $dirname . '/languages');
	
	require_once $dirname.'/custom_classes/OOMI.php';
	OOMI::get_instance();
	require_once $dirname.'/custom_classes/ioh_woocommerce.php';
	ioh_woocommerce::get_instance();
	require_once $dirname.'/custom_classes/ioh_shortcodes.php';
	ioh_shortcodes::get_instance();
//	require_once $dirname.'/custom_classes/bp_hooks.php';
//	bp_hooks::get_instance();
	require_once $dirname.'/custom_classes/events_hooks.php';
	events_hooks::get_instance();
	require_once $dirname.'/custom_classes/ioh_mentors.php';
	ioh_mentors::get_instance();
	require_once $dirname.'/custom_classes/facetwp_hooks.php';
	facetwp_hooks::get_instance();
});