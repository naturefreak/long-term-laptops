<?php 
// This file returns the office that approved this user's request. Keep it in a separate file since it's 
// working with the Oracle database, not making Ex Libris API calls.
// require 'includes.php';

// Constants need to be outside of functions

// Ex Libris API keys
define("APIKEY_USERS", 			"l8xxe19ae3359aae40f9b1d4a80841546266");	// Production - Alma renew loan - Users: Production R/W
define("APIKEY_BIBS", 			"l8xx55de9040b536401a8785bb2ae448f24a"); 	// Production - bib_update - Bibs: Production R/W

define("MMS_ID", "991009303568203842");
// define("CLINE_HOLDING_ID", "22220499740003842");
// define("NORTHVALLEY_HOLDING_ID", "22229638490003842");
// define("YUMA_HOLDING_ID", "22234901620003842");
// define("CLINE_TEST_ITEM_ID", "23221549140003842");
// define("NORTHVALLEY_TEST_ITEM_ID", "23224989320003842");
// define("YUMA_TEST_ITEM_ID", "23336851600003842");


// Test with a barcode:
echo retrieveItemInfoUsingBarcode("TESTING-FLAGSTAFF");


/*********************************************************************
 * 
 * Get redirect URL to Retrieve Item and Label Printing Info using an item's barcode
 * 
 */
function retrieveItemInfoUsingBarcode($barcode) {
	$url = 'https://api-na.hosted.exlibrisgroup.com/almaws/v1/items?item_barcode=' . $barcode . '&apikey=' . APIKEY_BIBS;

	// Get redirect URL for this hidden API call
	$ch = curl_init();
	curl_setopt_array($ch, array(
		CURLOPT_URL => $url,
		CURLOPT_HEADER => true,
		CURLOPT_FOLLOWLOCATION => true,
		CURLOPT_RETURNTRANSFER => true
	));
	curl_exec($ch);
	$redirectUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
	curl_close($ch);	//TODO: Can we do this without closing and re-init'ing?

	// Get item information such as MMS ID, holding ID, item ID, locations, etc. (HTTP GET)
	$ch = curl_init();		// Re-init CURL object (TODO: is this necessary?)
	curl_setopt_array($ch, array(
		CURLOPT_URL => $redirectUrl,			// Use the redirect URL
		CURLOPT_HEADER => 0,					// For a GET
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_MAXREDIRS => 3,
		CURLOPT_TIMEOUT => 30,
		CURLOPT_HTTPHEADER => array(
			"accept: application/json"
		)
	));

	if( ! $json = curl_exec($ch)) {
		trigger_error(curl_error($ch));
	}
	// nice_dump('JSON data for item: ' . $json);

	// Decode JSON into something we can work with in PHP (PHP object)
	$decoded = json_decode($json);
	// nice_dump($decoded);

	curl_close($ch);

	// Return an Item object in JSON format ($json) or return individual values or a SUCCESS/FAIL message???
	return $json;

} // End retrieveItemInfoUsingBarcode




// For debug only
function nice_dump($x) {
	echo '<pre>';
	var_export($x);
	echo '</pre>';
}


?>