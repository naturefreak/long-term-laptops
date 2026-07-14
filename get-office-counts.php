<?php
// Determine number of laptops for a given office using Alma API call, Retrieve items list, which 
// looks at the chronology_j field in item records
// $url .= "&current_location=medeq&order_by=none&direction=desc&view=brief&apikey=l8xx55de9040b536401a8785bb2ae448f24a&q=chron_j~";
// $office = "dos";
// $office = $_GET['office'];

//PROBLEM: This call took 23 seconds!!!!!!!!!!!!!!!!!!!!!!!!!!!!!


// These are the Bibliographic and Holdings records for Long-term Laptops in Alma:
$MMS_ID = "991009303568203842";
$HOLDING_ID = "22220499740003842";		// Flagstaff holdings ID

// $HOLDING_ID = "22229638490003842";		// North Valley holdings ID
// $HOLDING_ID = "22234901620003842";		// Yuma holdings ID

//TODO: Add zero counts if we find no value in chron_j field for a particular office
$possibleOffices = array(
	"cie"=> 0,
	"oiss"=> 0,
	"imq"=> 0,
	"fgen"=> 0,
	"dos"=> 0
);

//TODO: We could probably move this to includes.php
// Translate Ex Libris API value of library to campus values
$library2campus = [
	"CLINE" => "flagstaff",
	"NORTH_VALLEY" => "northvalley",
	"YUMA" => "yuma"
];

$offset = 0;
$numRecordsPerCall = 100;
$chron_j_values = [];
$locn_values = [];
$locn_totals = [
	"flagstaff" => 0,
	"northvalley" => 0,
	"yuma" => 0
];
// Make code start with standard library codes: CLINE, YUMA, NORTH_VALLEY
$locn_inuse = [
	"flagstaff-inuse" => 0,
	"northvalley-inuse" => 0,
	"yuma-inuse" => 0
];

// do...while will always execute first call, which will get total count, then we can set while condition

// Get 100 at a time (max API count), add counts to array after each 100, then return the array with the total counts for each office
do {
	// This gets only Cline Library LTL laptops:
	// $url = "https://api-na.hosted.exlibrisgroup.com/almaws/v1/bibs/991009303568203842/holdings/22220499740003842/items?current_location=medeq&order_by=none&direction=desc&view=brief&apikey=l8xx55de9040b536401a8785bb2ae448f24a";
	$url = "https://api-na.hosted.exlibrisgroup.com/almaws/v1/bibs/";
	// This gets all LTL laptops:
	// $url = "https://api-na.hosted.exlibrisgroup.com/almaws/v1/bibs/991009303568203842/holdings/ALL/items?order_by=none&direction=desc&view=brief&apikey=l8xx55de9040b536401a8785bb2ae448f24a";
	// $url .=  $MMS_ID . "/holdings/" . $HOLDING_ID . "/items?current_location=medeq&order_by=none&direction=desc&view=brief&apikey=l8xx55de9040b536401a8785bb2ae448f24a";

	// Change API call to get ALL laptops, not just those at Cline
	$url .=  $MMS_ID . "/holdings/ALL/items?order_by=none&direction=desc&view=brief&apikey=l8xx55de9040b536401a8785bb2ae448f24a";

	$url .= "&limit=" . $numRecordsPerCall;
	$url .= "&offset=" . $offset;

	// nice_dump("url: " . $url);

	$ch = curl_init();		// Re-init CURL object (TODO: is this necessary?)
	curl_setopt_array($ch, array(
		CURLOPT_URL => $url,
		CURLOPT_HEADER => 0,					// For a GET
		CURLOPT_RETURNTRANSFER => true,			// API returns data to us
		CURLOPT_HTTPHEADER => array(
			"cache-control: no-cache",
			"accept: application/json"
		)
	));

	if( ! $json = curl_exec($ch)) {
		trigger_error(curl_error($ch));
	}
	// Decode JSON into something we can work with in PHP
	$decoded = json_decode($json);
	// nice_dump($decoded) . "<br>";
	// nice_dump("total record count: " . $decoded->total_record_count);
	curl_close($ch);

	// Set total count of records to loop through on first iteration of loop
	$totalCount = $decoded->total_record_count;

/**************************************************************************************************** */
	//TESTING: Force a zero record count
	// $totalCount = 0;
/**************************************************************************************************** */

	// Check for valid data, and bail out if no data
	if($totalCount == 0) {
		break;
	}

	foreach($decoded->item as $item) {

		// This saves just the chronology_j values for each item
		$chron_j_values[] = strtolower($item->item_data->chronology_j);

		// Get location of laptop & number in use at each location.
		$library = $item->item_data->library->value;

		// Convert Ex Libris library values to normalized campus values (CLINE->flagstaff,NORTH_VALLEY->northvalley,YUMA->yuma)
		$campus = $library2campus[$library];
		// Add campus value to array
		$locn_values[] = $campus;

		// If base_status is 0, it's not in place, so add it to count of those in use at that location
		if($item->item_data->base_status->value == 0) {
			// Construct string to save "in use" numbers
			$str = $campus . "-inuse";
			$locn_inuse[$str] += 1;
		} 

	} //END foreach loop over each laptop item

	// Prepare offset to get next batch of records
	$offset += $numRecordsPerCall;

} while($offset < $totalCount);


// Check for error reading counts
if($totalCount == 0) {
	// format like this: {"":0,"cie":0,"dos":0,"imq":0,"oiss":0,"fgen":0,"flagstaff":0,"northvalley":0,"yuma":0}
	$completeCounts = [""=>0,"cie"=>0, "dos"=>0,"imq"=>0,"oiss"=>0,"fgen"=>0,"flagstaff"=>0,"northvalley"=>0,"yuma"=>0];
	// nice_dump("completeCounts: " . $completeCounts);

} else {

	// Get office counts of ALL laptops based on chronology_j values
	$counts = array_count_values($chron_j_values);		// Assign unique values as keys with values for number of occurrences of each key
	// echo '<pre>'; print_r($counts); echo '</pre>';

	// Do the same for locations (gives total laptops at each location). We already have total in use at each location.
	$locns = array_count_values($locn_values);
	// echo '<pre>'; print_r($locns); echo '</pre>';
	// echo '<pre>'; print_r($locn_inuse); echo '</pre>';


	// If key is blank, it indicates the total number of laptops available, so let's return them for now. The code below would remove that entry:
	// foreach($counts as $key => $value) {
	// 	if($key == '') {
	// 		unset($counts['']);
	// 	}
	// }


	// This does an alphabetical sort but even that probably isn't necessary.
	ksort($counts);
	// echo '<pre>'; print_r($counts); echo '</pre>';

	// We should have a value for all possible offices:
		// 1. CIE
		// 2. OISS
		// 3. IMQ
		// 4. FGEN
		// 5. DOS (Dean of Students CARE)

	// Add offices not found and set their values to zero.
	// If you use + array union operator, it will append 2nd array to 1st and NOT overwrite the first array,
	// so put the real data FIRST. 
	// $completeCounts = array_merge($counts + $possibleOffices);
	$completeCounts = array_merge($counts + $possibleOffices + $locns + $locn_inuse);
}

// nice_dump($completeCounts);

// Return data to caller
echo json_encode($completeCounts);



// For debug only
function nice_dump($x) {
	echo '<pre>';
	var_export($x);
	echo '</pre>';
}

?>