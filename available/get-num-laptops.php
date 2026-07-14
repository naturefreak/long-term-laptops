<?php
define("MMSID_LONGTERM_LAPTOP", "991009303568203842");


/****************************************************************************
 *  Get laptop counts, including numbers of long term laptops that are:
 * 
 * 	Possible statuses:
 * 		Available
 * 		Loaned or Loaned but late
 * 		On Hold Shelf
 * 		In Equipment Repair
 */
	global $laptops;

	// This makes multiple API calls because there are over 100 items and the API can only get 100 at a time. 
	// It uses the data returned to build an array based on location and status of laptops

	// Assume 1 MMS ID for all locations
	$mmsId = MMSID_LONGTERM_LAPTOP;

	// $limit = 10;	// Number of records to fetch at once, based on API limitations
	// $offset = $iteration * $limit;
	$url = 'https://api-na.hosted.exlibrisgroup.com/almaws/v1/bibs/' . $mmsId;
	$url .= '/holdings/ALL/items?order_by=none&direction=desc&view=brief&apikey=l7xx5aa681709c9442f4a7a7a9ea9ce88555&limit=10&offset=0';

	$ch = curl_init();
	curl_setopt_array($ch, array(
		CURLOPT_URL => $url,
		CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_CUSTOMREQUEST => "GET",
		CURLOPT_HTTPHEADER => array(
			"accept: application/json"
		),
	));
	$data = curl_exec($ch) or die("cURL Error: " . curl_error($ch));

	//DEBUGGING ONLY:
	// displayDebuggingInfo($ch);

	curl_close($ch);
	$json = json_decode($data);
	$numLaptops = $json->total_record_count;

	echo $numLaptops;




function displayDebuggingInfo($ch) {
	$info =  curl_getinfo($ch);
	echo 'Took ', $info['total_time'], ' seconds to send request<br>';
	echo 'Took ', $info['namelookup_time'], ' seconds for namelookup_time<br>';
	echo 'Took ', $info['connect_time'], ' seconds for connect_time<br>';
	echo 'Took ', $info['pretransfer_time'], ' seconds for pretransfer_time<br>';
	echo 'Took ', $info['starttransfer_time'], ' seconds for starttransfer_time<br>';
	echo 'Took ', $info['filetime'], ' seconds for filetime<br>';
	echo 'redirect_count: ', $info['redirect_count'], ' <br>';
	echo 'size_upload: ', $info['size_upload'], ' <br>';
	echo 'size_download: ', $info['size_download'], ' <br>';
}

function nice_dump($x) {
	echo '<pre>';
	var_export($x);
	echo '</pre>';
}

?>
