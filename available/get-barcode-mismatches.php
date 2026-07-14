<?php
/****************************************************************************
 *  Get barcodes for laptops that are on hold or checked out but whose chronology_j field was not set
 *  in its item record. This normally happens if staff did not use the remote circulation utility to
 *  place a laptop on hold for a student
 * 
 * Try this for testing:
 * https://api-na.hosted.exlibrisgroup.com/almaws/v1/bibs/991009303568203842/holdings/ALL/items?order_by=none&direction=desc&view=brief&apikey=l7xx5aa681709c9442f4a7a7a9ea9ce88555&limit=100&offset=0
 * 
 * 
 */
	$mismatches = [];
	$inUse = 0;

	$finished = false;
	$limit = 100;	// Number of records to fetch at once, based on API limitations
	$offset = 0;
	$mmsId = "991009303568203842";
	$baseurl = 'https://api-na.hosted.exlibrisgroup.com/almaws/v1/bibs/';
	$baseurl .= $mmsId;
	$baseurl .= '/holdings/ALL/items?order_by=none&direction=desc&view=brief&apikey=l7xx5aa681709c9442f4a7a7a9ea9ce88555&limit=';
	$baseurl .= $limit . '&offset=';

	while(!$finished) {
		$url = $baseurl . $offset;
		// echo $url . "<br>";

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

		// Look for laptops that have a value in chronology_j field but whose process_type is not LOAN or HOLDSHELF.
		// These laptops should not have a value in chronology_j, so display a list of these barcodes to the screen

		foreach($json->item as $item) {
			$chron_j = $item->item_data->chronology_j;
			if(isset($chron_j) && $chron_j !== '') {
				// echo "chron_j: " . $chron_j . "<br>";
				// If there's a value, check if it's on hold or loan
				$status = strtolower($item->item_data->process_type->value);
				$barcode = $item->item_data->barcode;
				if($status === 'loan' || $status === 'holdshelf') {
					// echo "barcode $barcode is OK<br>";
				} else {
					// Save barcode
					// echo "barcode of mismatch: " . $barcode . "<br>";
					// array_push($statuses, $status);
					array_push($mismatches, (object)[
						'barcode' => $barcode,
						'status' => $status
					]);
				}
			}


			// Get location code, e.g., medeq, northvaleq, etc.
			// $locnCode = $item->item_data->location->value;

			// Use it to set index into $laptops array
			// $index = getLaptopLocnFromArray($locnCode, $laptops);
			// nice_dump("index (location): " . $index);

		}

		// Check for next iteration. API call can only get 100 max at a time, so if we have
		// more than 100 laptops, it will need to make another API call with offset adjusted
		$offset += 100;
		if($offset >= $json->total_record_count) {
			$finished = true;
			curl_close($ch);

			echo json_encode($mismatches);

			// if($mismatches.len == 0) {
			// 	echo "No mismatches found, laptop records are all good!<br>";
			// } else {
			// 	foreach($mismatches as $mismatch) {
			// 		foreach($mismatch as $key => $value) {
			// 			echo "$key: $value, ";
			// 		}
			// 		echo "<br>";
			// 	}
			// }

		}
	} // end while !finished loop
?>
