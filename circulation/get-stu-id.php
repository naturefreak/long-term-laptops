<?php
require 'includes.php';

// Ex Libris API keys
define("APIKEY_USERS", "l8xxe19ae3359aae40f9b1d4a80841546266");	// Production - Alma renew loan - Users: Production R/W
define("APIKEY_BIBS", "l8xx55de9040b536401a8785bb2ae448f24a"); 	// Production - bib_update - Bibs: Production R/W

// // If standalone file, call with: library.nau.edu/ltl/circulation/get-stu-id.php?mms=991009303568203842&holdings=22220499740003842&item=23330681430003842
// // $mms = $_GET['mms'];
// // $holdings = $_GET['holdings'];
// // $item = $_GET['item'];

$mms = '991009303568203842';
$holdings = '22220499740003842';
$item = '23330681430003842';


// // Test: https://api-na.hosted.exlibrisgroup.com/almaws/v1/bibs/991009303568203842/holdings/22220499740003842/items/23330681430003842/loans?limit=10&offset=0&order_by=id&direction=asc&loan_status=Active&apikey=l7xx5aa681709c9442f4a7a7a9ea9ce88555&format=json
$url = 'https://api-na.hosted.exlibrisgroup.com/almaws/v1/bibs/' . $mms . '/holdings/' . $holdings . '/items/' . $item;
$url .= '/loans?order_by=id&direction=asc&loan_status=Active&format=json&apikey=' . APIKEY_BIBS;
// echo $url . "<br>";

$ch = curl_init();
curl_setopt_array($ch, array(
	CURLOPT_URL => $url,
	CURLOPT_RETURNTRANSFER => true,			// Return data
	CURLOPT_HTTPGET => true,				// In case the previous operation reset this
	CURLOPT_POST => false,					// In case the previous operation reset this
	CURLOPT_HTTPHEADER => array("accept: application/json")	// return data in JSON format
));
if (! $json = curl_exec($ch)) {
	trigger_error(curl_error($ch));
}

curl_close($ch);

$decoded = json_decode($json);

// If total_record_count == 0, return no user found
if ($decoded->total_record_count == 0) {
	echo "No loans found for user, returning no user found<br>";
	return "No loan found via API";
}

// Get numeric ID from item loan info
foreach ($decoded->item_loan as $loan) {
	$numericId = $loan->user_id;
	// If we find a value, exit the foreach loop
	if (!empty($numericId)) {
		break;
	}
}

echo "numericId: " . $numericId . "<br><br>";



// Get alphanumeric from numeric ID
// Test: https://api-na.hosted.exlibrisgroup.com/almaws/v1/users/003331554?user_id_type=all_unique&view=brief&expand=none&format=json&apikey=l7xx5aa681709c9442f4a7a7a9ea9ce88555
$url = 'https://api-na.hosted.exlibrisgroup.com/almaws/v1/users/' . $numericId . '?user_id_type=all_unique&view=brief&expand=none&format=json';
$url .= '&apikey=' . APIKEY_USERS;

$ch = curl_init();
curl_setopt_array($ch, array(
	CURLOPT_URL => $url,
	CURLOPT_RETURNTRANSFER => true,			// Return data
	CURLOPT_HTTPGET => true,				// In case the previous operation reset this
	CURLOPT_POST => false,					// In case the previous operation reset this
	CURLOPT_HTTPHEADER => array("accept: application/json")	// return data in JSON format
));
if (! $json = curl_exec($ch)) {
	trigger_error(curl_error($ch));
}

curl_close($ch);
$decoded = json_decode($json);

// If we assume it's first array value
// $userId = $decoded->user_identifier[0]->value . "<br>";

// It's safer to search all ids returned for a valid one. Assume we don't find a valid id.
$userId = '';
foreach ($decoded->user_identifier as $id) {
	$idString = $id->value;
	//Check if it consists of at least one alpha character followed by at least one number
	if (preg_match('/^[A-Za-z]+[0-9]+$/', $idString)) {
		echo 'we found a valid alphanumeric id<br>';
		$userId = $idString;
		break;
	} else {
		echo 'Not a valid alphanumeric id, keep looking...<br>';
	}
}
echo "userId: " . $userId;



// // return $json;
