<?php
define("MMSID_LONGTERM_LAPTOP", "991009303568203842");

$numLaptops = 0;
// Each array holds information for a particular "campus", and each laptop has its own MMSID
$laptops = array(
	array(
		"mmsid" => "MMSID_LONGTERM_LAPTOP",
		"library_code" => "CLINE",
		"location_code" => "medeq",
		"location" => "Flagstaff",
		"available" => 0,
		"loans" => 0,
		"lost" => 0,
		"holds" => 0,
		"repairs" => 0,
		"unknown" => 0,
		"chronology_j" => array(
			"cie" => 0,
			"oiss" => 0,
			"imq" => 0,
			"fgen" => 0,
			"dos" => 0,
			"repair" => 0,
			"available" => 0,
			"unknown" => 0
		)
	),
	array(
		"mmsid" => "MMSID_LONGTERM_LAPTOP",
		"library_code" => "NORTH_VALLEY",
		"location_code" => "northvaleq",
		"location" => "Phoenix North Valley",
		"available" => 0,
		"loans" => 0,
		"lost" => 0,
		"holds" => 0,
		"repairs" => 0,
		"unknown" => 0,
		"chronology_j" => array(
			"cie" => 0,
			"oiss" => 0,
			"imq" => 0,
			"fgen" => 0,
			"dos" => 0,
			"repair" => 0,
			"available" => 0,
			"unknown" => 0
		)
	),
	array(
		"mmsid" => "MMSID_LONGTERM_LAPTOP",
		"library_code" => "YUMA",
		"location_code" => "yumaeq",
		"location" => "Yuma",
		"available" => 0,
		"loans" => 0,
		"lost" => 0,
		"holds" => 0,
		"repairs" => 0,
		"unknown" => 0,
		"chronology_j" => array(
			"cie" => 0,
			"oiss" => 0,
			"imq" => 0,
			"fgen" => 0,
			"dos" => 0,
			"repair" => 0,
			"available" => 0,
			"unknown" => 0
		)
	)
);

// $num = $laptops[$numLaptops];

$iteration = $_GET['i'];


global $laptops;
// This makes multiple API calls because there are over 100 items and the API can only get 100 at a time. 
// It uses the data returned to build an array based on location and status of laptops
// Assume 1 MMS ID for all locations
$mmsId = MMSID_LONGTERM_LAPTOP;
$limit = 100;	// Number of records to fetch at once, based on API limitations
$offset = $iteration * $limit;
$baseurl = 'https://api-na.hosted.exlibrisgroup.com/almaws/v1/bibs/' . $mmsId;
$baseurl .= '/holdings/ALL/items?order_by=none&direction=desc&view=brief&apikey=l7xx5aa681709c9442f4a7a7a9ea9ce88555&limit=';
$baseurl .= $limit . '&offset=';
$url = $baseurl . $offset;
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
curl_close($ch);
$json = json_decode($data);
foreach($json->item as $item) {
	$status = strtolower($item->item_data->process_type->value);
	// Get location code, e.g., medeq, northvaleq, etc.
	$locnCode = $item->item_data->location->value;
	// Use it to set index into $laptops array
	$index = getLaptopLocnFromArray($locnCode, $laptops);
	// nice_dump("index (location): " . $index);
	switch($status) {
		case 'loan':
			$laptops[$index]['loans']++;
			break;
		case 'missing':
		case 'lost_loan':
			$laptops[$index]['lost']++;
			break;
		case 'holdshelf':
			$laptops[$index]['holds']++;
			break;
		case 'work_order_department':
			$laptops[$index]['repairs']++;
			break;
		case '':
			$laptops[$index]['available']++;
			break;
		default:
			$laptops[$index]['unknown']++;
			// Echoing anything here will break the table display
			// echo "Invalid status";
			break;
	}

	// Now get the office info from chronology_j
	$office = strtolower($item->item_data->chronology_j);
	switch($office) {
		case 'cie':
		case 'oiss':
		case 'imq':
		case 'fgen':
		case 'dos':	
			$laptops[$index]['chronology_j'][$office]++;
			break;
		case '':
			$laptops[$index]['chronology_j']['available']++;
			break;
		default:
			$laptops[$index]['chronology_j']['unknown']++;
			break;
	}

}

echo json_encode($laptops);


/****************************************************************************
 *  Get index into $laptops array
 * 
 *  Pass in:
 * 		$locnCode - value Alma uses for location, e.g., medeq, northvaleq
 * 
 * 	Returns:
 * 		String that is the associative index into the correct portion of $laptops array
 */
function getLaptopLocnFromArray($locnCode, $laptops) {
	$locns = array_keys($laptops);
	foreach($locns as $locn) {
		// Look for $locnCode in this array
		if(array_search($locnCode, $laptops[$locn]) == 'location_code') {
			// nice_dump("location: " . $locn);
			return $locn;
		}
	}
}

// Return it as a JSON string
// $laptops = getAllLaptopData($laptops);
// echo json_encode($laptops);

function nice_dump($x) {
	echo '<pre>';
	var_export($x);
	echo '</pre>';
}

?>
