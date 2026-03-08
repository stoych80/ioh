<?php
//this file is called every 1 min by a server cron

//if called externally - stop it
if (isset($_SERVER['REMOTE_ADDR'])) exit;

require_once '/home/u10-cwgroamja5tc/www/instituteofhospitality.org/public_html/wp-load.php';

require_once get_stylesheet_directory().'/custom_classes/OOMI.php';
$oomi = OOMI::get_instance();

$min_without_leading_zeros = intval(date('i'));
//the schedule here should be the same as the WP cron in OOMI.php
switch($min_without_leading_zeros) {
	case '0':case '20':case '40':
		$oomi->events_sync_oomi_ioh();
	break;
	case '1':case '21':case '41':
		$oomi->events_deleted_sync_oomi_ioh();
	break;
	case '2':case '22':case '42':
		$oomi->events_venues_sync_oomi_ioh();
	break;
	case '3':case '23':case '43':
		$oomi->events_venues_deleted_sync_oomi_ioh();
	break;
	case '4':case '24':case '44':
		$oomi->cpdentries_sync_oomi_ioh();
	break;
	case '5':case '25':case '45':
		$oomi->cpdentries_deleted_sync_oomi_ioh();
	break;
	case '9':case '19':case '29':case '39':case '49':case '59':
		$oomi->members_sync_oomi_ioh();
	break;
	case '11':case '31':case '51':
		$oomi->members_deleted_sync_oomi_ioh();
	break;
	case '6':case '15':case '26':case '35':case '46':case '55':
		$oomi->contacts_sync_oomi_ioh();
	break;
	case '17':case '37':case '57':
		$oomi->products_sync_oomi_ioh();
	break;
	case '18':case '38':case '58':
		$oomi->products_deleted_sync_oomi_ioh();
	break;
	case '16':
		if (date('G') == 22) { //hour_without_leading_zero
			$oomi->ioh_oomi_daily_sync();
		}
	break;
}
exit;
