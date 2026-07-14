<?php
// Determine number of laptops for a given office using Alma API call, Retrieve items list, which 
// looks at the chron_j field in item records
// $office = "avail";
$office = $_GET['office'];

$url = "https://api-na.hosted.exlibrisgroup.com/almaws/v1/bibs/991009303568203842/holdings/22220499740003842/items?limit=10&offset=0&current_location=medeq&order_by=none&direction=desc&view=brief&apikey=l8xx55de9040b536401a8785bb2ae448f24a&q=chron_j~";
$url .= $office;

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
$json = curl_exec($ch) or die("cURL Error: " . curl_error($ch));
if( ! $json = curl_exec($ch)) {
	trigger_error(curl_error($ch));
}
// nice_dump('JSON data for item: ' . $json);
// Decode JSON into something we can work with in PHP
$decoded = json_decode($json);
// nice_dump($decoded);
curl_close($ch);

$num = $decoded->total_record_count;
// nice_dump("number returned: " . $num);
echo $num;


// For debug only
function nice_dump($x) {
	echo '<pre>';
	var_export($x);
	echo '</pre>';
}

// $ch = curl_init();
// $options = array(
// 	CURLOPT_URL				=> $url,
// 	CURLOPT_RETURNTRANSFER	=> true,		// return web page
// 	// CURLOPT_HEADER			=> false,		// don't return headers
// 	// CURLOPT_FOLLOWLOCATION	=> true,
// 	// CURLOPT_MAXREDIRS		=> 10,
// 	// CURLOPT_AUTOREFERER		=> true,
// 	// CURLOPT_CONNECTTIMEOUT	=> 120,
// 	// CURLOPT_TIMEOUT			=> 120
// );

// curl_setopt_array($ch, $options);
// $result = curl_exec($ch);
// // return $result;
// echo $result;
// curl_close($ch);

?>