<?php
require_once( ABSPATH . '/wp-content/plugins/dd_cpd/list_classes/user_cpd_entries.php' );
class ioh_user_cpd_entries extends user_cpd_entries {
//	the functions for the custom fields in the listgrid
	
	public function column_point_year( $item ) {
		return $item['point_year'];
	}
	public function column_reason( $item ) {
		return $item['reason'];
	}
}