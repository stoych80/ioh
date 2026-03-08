<?php
require_once WP_CONTENT_DIR . '/uploads/paypal_sdk/vendor/autoload.php';

use PayPalCheckoutSdk\Core\PayPalHttpClient;
use PayPalCheckoutSdk\Core\SandboxEnvironment;
use PayPalCheckoutSdk\Core\ProductionEnvironment;
use PayPalCheckoutSdk\Orders\OrdersGetRequest;

class paypal_client_for_sdk {
	private static $is_sandbox = true;
	
	public static function setIsSandbox($is_sandbox) {
		self::$is_sandbox = $is_sandbox;
	}
	private static function client() {
		if (self::$is_sandbox) {
			return new PayPalHttpClient(new SandboxEnvironment(ioh_shortcodes::$paypal_client_auth['clientId'], ioh_shortcodes::$paypal_client_auth['clientSecret']));
		} else {
			return new PayPalHttpClient(new ProductionEnvironment(ioh_shortcodes::$paypal_client_auth['clientId'], ioh_shortcodes::$paypal_client_auth['clientSecret']));
		}
    }
	
	public static function getOrder($orderId) {
		$client = self::client();
		$response = $client->execute(new OrdersGetRequest($orderId));
		return $response;
		/*
		print "Status Code: {$response->statusCode}\n";
		print "Status: {$response->result->status}\n";
		print "Order ID: {$response->result->id}\n";
		print "Intent: {$response->result->intent}\n";
		print "Links:\n";
		foreach($response->result->links as $link)
		{
		  print "\t{$link->rel}: {$link->href}\tCall Type: {$link->method}\n";
		}
		print "Gross Amount: {$response->result->purchase_units[0]->amount->currency_code} {$response->result->purchase_units[0]->amount->value}\n";*/
	}
}