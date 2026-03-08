<?php
if (!class_exists( 'WP_List_Table' ) ) {
	require_once( ABSPATH . 'wp-admin/includes/class-wp-list-table.php' );
}
class ioh_oomi_runapi_log_list extends WP_List_Table {
	private static $filters=[];
	
	/** Class constructor */
	public function __construct() {
		parent::__construct( array(
			'singular' => 'IOH OOMI api Log', //singular name of the listed records
			'plural'   => 'IOH OOMI api Logs', //plural name of the listed records
			'ajax'     => false,
			'screen' => 'ioh_oomi_runapi_log'
		));
		if (isset($_POST['ioh_oomi_runapi_log_filter_submit'])) {
			if (!empty($_POST['ioh_oomi_runapi_log_filter_api_type'])) {
				self::$filters[] = "`api_type` = '".esc_sql(stripslashes($_POST['ioh_oomi_runapi_log_filter_api_type']))."'";
			}
			if (!empty($_POST['ioh_oomi_runapi_log_filter_fields_submitted_contain'])) {
				self::$filters[] = "`fields` LIKE '%".esc_sql(stripslashes($_POST['ioh_oomi_runapi_log_filter_fields_submitted_contain']))."%'";
			}
			if (!empty($_POST['ioh_oomi_runapi_log_filter_date_created_between_1']) && !empty($_POST['ioh_oomi_runapi_log_filter_date_created_between_2'])) {
				self::$filters[] = "date_created BETWEEN '".esc_sql(stripslashes($_POST['ioh_oomi_runapi_log_filter_date_created_between_1']))."' AND '".esc_sql(stripslashes($_POST['ioh_oomi_runapi_log_filter_date_created_between_2']))."'";
			}
		}
	}

	/**
	 * Retrieve users data from the database
	 *
	 * @param int $per_page
	 * @param int $page_number
	 *
	 * @return mixed
	 */
	public static function get_items( $per_page =10, $page_number = 1 ) {

		global $wpdb;
		$sql = "SELECT id,api_type,`fields`,date_created FROM `ioh_oomi_runapi_log`";
		if (self::$filters) {
			$sql .=' WHERE '. implode(' AND ',self::$filters);
		}
		if (!empty($_REQUEST['orderby']) && ($_REQUEST['orderby'] == 'api_type' || $_REQUEST['orderby'] == 'date_created')) {
			$sql .= ' ORDER BY ' . esc_sql( $_REQUEST['orderby'] );
			$sql .= ! empty( $_REQUEST['order'] ) ? ' ' . esc_sql( $_REQUEST['order'] ) : ' ASC';
		} else {
			$sql .= ' ORDER BY date_created DESC';
		}

		$sql .= " LIMIT $per_page";
		$sql .= ' OFFSET ' . ( $page_number - 1 ) * $per_page;

		$result = $wpdb->get_results( $sql, ARRAY_A);
		return $result;
	}

	/** Text displayed when no user data is available */
	public function no_items() {
		echo 'No IOH OOMI api Logs';
	}

	/**
	 * Render a column when no column specific method exist.
	 *
	 * @param array $item
	 * @param string $column_name
	 *
	 * @return mixed
	 */
	public function column_default( $item, $column_name ) {
		/*switch ( $column_name ) {
			case 'address':
			case 'city':
				return $item[ $column_name ];
			default:
				return print_r( $item, true ); //Show the whole array for troubleshooting purposes
		}*/
	}

	/**
	 * Render the bulk edit checkbox
	 *
	 * @param array $item
	 *
	 * @return string
	 */
//	function column_cb( $item ) {
//		return sprintf('<input type="checkbox" name="bulk-ids[]" value="%d" />', $item['id']);
//	}

	/**
	 * Method for name column
	 *
	 * @param array $item an array of DB data
	 *
	 * @return string
	 */
	public function column_api_type( $item ) {
		return '<strong>'.$item['api_type'].'</strong>';
	}
	public function column_fields($item) {
		return $item['fields'];
	}
	public function column_date_created($item) {
		return date('d/m/Y H:i:s',  strtotime($item['date_created']));
	}

	/**
	 *  Associative array of columns
	 * @return array
	 */
	public function get_columns() {
		$columns = array(
//			'cb'      => '<input type="checkbox" />',
			'api_type'    => 'Api Type',
			'fields'    => 'Fields submitted',
			'date_created' => 'Date Created'
		);
		return $columns;
	}


	/**
	 * Columns to make sortable.
	 *
	 * @return array
	 */
	public function get_sortable_columns() {
		$sortable_columns = array(
			'api_type' => array( 'api_type', true ),
			'date_created' => array( 'date_created', true ),
		);
		return $sortable_columns;
	}

	/**
	 * Handles data query and filter, sorting, and pagination.
	 */
	public function prepare_items() {

		$this->_column_headers = $this->get_column_info();

		/** Process bulk action */
		$this->process_bulk_action();

		$per_page     = 20;// $this->get_items_per_page( 'events_per_page', 20 );
		$current_page = $this->get_pagenum();
		$total_items  = $this->record_count();

		$this->set_pagination_args(array(
			'total_items' => $total_items, //WE have to calculate the total number of items
			'per_page'    => $per_page //WE have to determine how many items to show on a page
		));

		$this->items = self::get_items( $per_page, $current_page );
	}
	public function record_count() {
		global $wpdb;
		$sql = "SELECT COUNT(id) FROM `ioh_oomi_runapi_log`";
		if (self::$filters) {
			$sql .=' WHERE '. implode(' AND ',self::$filters);
		}
		return $wpdb->get_var($sql);
	}
}