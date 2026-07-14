<?php
// This file returns the office that approved this user's request. Keep it in a separate file since it's 
// working with the Oracle database, not making Ex Libris API calls.
require 'includes.php';

// Constants need to be outside of functions

// Ex Libris API keys
define("APIKEY_USERS", 			"l8xxe19ae3359aae40f9b1d4a80841546266");	// Production - Alma renew loan - Users: Production R/W
define("APIKEY_BIBS", 			"l8xx55de9040b536401a8785bb2ae448f24a"); 	// Production - bib_update - Bibs: Production R/W

define("MMS_ID", "991009303568203842");

//NOTE: If I need to change cancel hold to use barcode instead of user ID, I might be able to use the Bib API "Retrieve user requests per item"
// It only requires bib, holdings, and PID, which we can get from the barcode API call. Specify "HOLD" also to only get hold requests.
// 	"/almaws/v1/bibs/{mms_id}/holdings/{holding_id}/items/{item_id}/requests"
// That would return a user request object, which includes: request_id
// Then do the API call "Cancel request" using the request_id we just obtained and specify some sort of reason code, 
//	 e.g., "CannotBeFulfilled", which is rather generic. Don't use something specific that might confuse the user when they get 
//	 the cancellation letter
//  /almaws/v1/bibs/{mmsId}/holdings/{holdingId}/items/{itemPid}/requests/{requestId} (DELETE)
// You can check for response code of 204, which indicates the request was successfully deleted
// 		

// These are defined in Alma
$libDesc['YUMA'] = 'Yuma Library';
$libDesc['NORTH_VALLEY'] = 'North Valley Library';
$libDesc['CLINE'] = 'Cline Library';
$libDeskCode['YUMA'] = 'yumaeq';
$libDeskCode['NORTH_VALLEY'] = 'northvaleq';
$libDeskCode['CLINE'] = 'medeq';
$libDeskDesc['YUMA'] = 'Yuma Service Desk';
$libDeskDesc['NORTH_VALLEY'] = 'North Valley Service Desk';
$libDeskDesc['CLINE'] = 'Main Desk Equipment';



/****************************************************************************
 * 
 * holdLaptop
 * 
 * params:
 * 	$studentId - alphanumeric student ID, e.g., abc123 (API expects them to be all lowercase)
 * 	$barcode - item barcode, e.g, A123456789
 * 	$locn - Location this function is running, e.g., NORTH_VALLEY
 * 
 * exit:
 * 	$return - "FAIL,Error" or "SUCCESS[,Message]"
 * 
 *	FYI, getApprovalOffice() checks that there's been an approval by looking in the database
 *
 */
function holdLaptop($studentId, $barcode, $locn)
{
	$office = "";	// Assume no approval office found

	// What if user is approved for pickup in Yuma and another library places a hold on it?
	// Not too likely, though, as we'll have a set of laptops assigned to each campus location, so even
	// if Flagstaff wanted to place a hold on a Yuma laptop, Alma won't allow it.

	//TODO: How do we know if this user's request has already been processed, i.e., they already have a hold or
	// a loan???
	// We could:
	//	1. Look for any holds or loans for this user--would require 2 API calls: Retrieve User Requests and
	//		Retrieve User Loans
	//  2. Add another field to database and set field if user has a hold or loan, e.g., field of LOAN could have
	//		values of ON_HOLD or ON_LOAN
	// #1 is probably safer, because Alma would know for sure about this user, whereas the database field might not get
	//	updated or reset


	// If we're outside of the application period, just let it happen without checking for approvals
	if (!inApplicationPeriod()) {
		// This indicates it wasn't approved by an NAU office
		$office = "Outside application period";
	} else {
		// If we're not in application period, bypass approval process, but allow the hold
		$result = getApprovalOffice($studentId);
		// Returns in comma-separated format: "SUCCESS|FAIL,office|ErrorMessage"

		// Put results into an array
		$results = explode(",", $result);

		if ($results[0] == "SUCCESS") {
			$office = $results[1];
		} else {
			// Exit with an error, we can't process the hold during the application period
			$failString = implode(",", $results);
			echo $failString;
			return;
		}
	}

	$currentLocn = $locn;

	$json = retrieveItemInfoUsingBarcode($barcode);

	// Decode JSON into something we can work with in PHP
	$decoded = json_decode($json);
	// nice_dump($decoded);

	// Variable to hold return string to caller
	$return = "";
	$mmsId = "";
	$holdingId = "";
	$itemId = "";

	// Check for errors in the call (can we detect bad barcode???)
	if (!empty($decoded->errorsExist)) {
		$return = "FAIL,";
		foreach ($decoded->errorList->error as $error) {
			$return .= $error->errorMessage;
		}
	} else {
		// Get location info
		$libraryCode = $decoded->item_data->library->value;
		$mmsId = $decoded->bib_data->mms_id;
		$holdingId = $decoded->holding_data->holding_id;
		$itemId = $decoded->item_data->pid;

		//TODO: Why is this comment here? Do we update the location ever?
		// If our library != library location in record, call update item information with correct location
		if ($libraryCode != $currentLocn) {
			$return = "FAIL,Cannot place hold from this location--Holds can only be placed from same location as item record";
			// Exit out of here because we can't place a hold
		} else {
			$xml = placeHoldRequest($studentId, $libraryCode, $holdingId, $itemId);

			// Variable to hold return string to caller
			$return = "";

			// Check for errors in the Place Hold Request call. This will prevent duplicate hold requests, among other things.
			if (!empty($xml->errorsExist)) {
				$return = "FAIL,";
				foreach ($xml->errorList as $error) {
					$return .= $error->error->errorMessage;
				}
			} else {
				// Request API will return with a request_id
				$requestId = $xml->request_id;

				// Scan-in item. RequestID required for scan-in of a hold
				$json = scanInItem($mmsId, $holdingId, $itemId, $locn, $requestId);
				$decoded = json_decode($json);

				// if( !isset($requestId) || empty($requestId) || is_null($requestId) ) {
				// 	$requestId = 0;
				// }

				if (!empty($decoded->errorsExist)) {
					$return = "FAIL,";
					//nice_dump("Errors in API call to scan in item!");
					foreach ($decoded->errorList->error as $error) {
						$return .= $error->errorMessage;
					}
					// Exit with error message
				} else {
					// Message looks like this:
					// Item's destination is: On Hold Shelf. Request/Process Type: Patron physical item request. Requester: Student, Another. Requester ID: D111111111. Place in Queue: 1
					$msg = $decoded->additional_info;
					if (stristr($msg, "hold shelf") === false) {
						$return = "FAIL,There was an error placing the hold.";
					} else {
						// Find the name between the strings "Requester: " and "."
						preg_match('/(?<=Requester: ).+?(?=\.)/i', $msg, $matches);
						// nice_dump("matches[0]: " . $matches[0]);
						if ($matches[0]) {
							// Requester could be in form "Firstname, Lastname". The comma could mess up our return data, so let's remove the comma.
							$fullName = '';
							if (strpos($matches[0], ',') > 0) {
								// Swap names between comma. First create an array of names
								$names = explode(',', $matches[0]);

								// Now reverse the order and add spaces between names except after the last name
								foreach (array_reverse($names) as $name) {
									$fullName .= $name . ' ';
								}
								$fullName = rtrim($fullName);
							} else {
								$fullName = $matches[0];
							}


							// Update Item Record with Office that is lending the laptop.
							$return = "SUCCESS,Hold placed for " . $fullName;	// Assume success

							// if($locn == "CLINE") {

							// Make sure we have the approval office before trying to update the item record
							if (!empty($office)) {
								// Update item data value so that we can write it back to item record
								// $xml->item_data->chronology_j = $office;
								$decoded->item_data->chronology_j = $office;
								$json = json_encode($decoded);
								$data = updateItemInfo($mmsId, $holdingId, $itemId, $json);

								// Check for errors
								$response = json_decode($data);
								if (!empty($response->errorsExist)) {
									$return = "FAIL,";
									foreach ($response->errorList->error as $error) {
										$return .= $error->errorMessage;
									}
								} else {
									// Write DATE hold was placed to database for this user using $studentId and today's date
									$result = updateHoldDate("today", $studentId);
									// Convert string into an array
									$results = explode(",", $result);
									if ($results[0] != "SUCCESS") {
										$return = "SUCCESS,Hold placed but database write failed for " . $studentId;
									}
								}
							} else {
								$return = "FAIL,Approval office not detected";
							}

							// }

						} else {
							$return = "FAIL,User name could not be identified";
						}
					}
				}
			} // end errors

		} // end incorrect library location

	} // end errors in 1st call

	// Return success or failure to caller
	echo $return;
} // END holdLaptop


/****************************************************************************
 * 
 * cancelHoldLaptop
 * 
 * params:
 * 	$studentId - alphanumeric student ID, e.g., abc123 (API expects them to be all lowercase)
 * 	$locn - Location this function is running, e.g., NORTH_VALLEY
 * 
 * exit:
 * 	$return - "FAIL,Error" or "SUCCESS[,Message]"
 * 
 * A cancel hold does not remove it from the hold shelf too. We must also do a scan-in & mark it as Done
 */
function cancelHoldLaptop($studentId, $locn)
{
	// We need to get MMS, Holding & Item IDs, and chronology_j for item record, as well as Request ID to cancel request
	// GET barcode redirects to Retrieve item info & returns: MMS, Holding, Item ID, library, location, chronology_j
	// USER-Retrieve user requests returns Request ID and title to verify it's a long term laptop
	//	It also returns barcode, which we can use for undocumented call to get item info

	$requests = retrieveUserRequests($studentId);
	// nice_dump($requests);
	$decoded = json_decode($requests);
	// nice_dump($decoded);

	// echo "exit cancelHoldLaptopNew early";
	// exit;

	// Initialize variables
	$return = "FAIL,";
	$requestId = '';
	$barcode = '';

	// Check for errors in the call (can we detect bad barcode???)
	if (!empty($decoded->errorsExist)) {
		// nice_dump("Errors in API call to get item info!");
		foreach ($decoded->errorList->error as $error) {
			$return .= $error->errorMessage;
		}
	} else if (empty($decoded->user_request)) {
		// Make sure we found a user_request in the response
		$return .= "No user_request found!";
	} else {
		// Loop through requests to find the correct one
		foreach ($decoded->user_request as $request) {
			if (stripos($request->title, 'Laptop Long Term') !== false) {
				$requestId = $request->request_id;
				$barcode = $request->barcode;
				// nice_dump("request id: " . $requestId);
				// nice_dump("barcode: " . $barcode);
			}
		}

		// Cancel request if we successfully retrieved a request ID for this user
		// if($requestId != '' && $barcode != '') {
		if (!empty($requestId) &&  !empty($barcode)) {

			$result = cancelUserRequest($studentId, $requestId, $locn);
			// nice_dump("result of cancelUserRequest: " . $result);
			if (stripos($result, 'SUCCESS') !== false) {

				//TODO: We need to do a scan-in operation to get it off the hold shelf
				// Call retrieve item info to get MMS, Holding, and Item IDs
				$json = retrieveItemInfoUsingBarcode($barcode);
				$decoded = json_decode($json);
				if (!empty($decoded->errorsExist)) {
					$return = "FAIL,Unable to scan in item: ";
				} else {
					$mmsId = $decoded->bib_data->mms_id;
					$holdingId = $decoded->holding_data->holding_id;
					$itemId = $decoded->item_data->pid;
					// nice_dump("mmsid: " . $mmsId);
					// nice_dump("holdingid: " . $holdingId);
					// nice_dump("itemid: " . $itemId);

					$json = scanInItem($mmsId, $holdingId, $itemId, $locn);
					// nice_dump("result of scanInItem function call: " . $json);
					// scan-in returns an updated Item object, so let's use that one for the update item call
					$data = json_decode($json);	// Convert JSON to a PHP object
					// Check for errors. TODO: How to turn this into a common function to check for errors and somehow exit function with error if found???
					if (!empty($data->errorsExist)) {
						$return = "FAIL,Unable to scan in item: ";
						foreach ($data->errorList->error as $error) {
							$return .= $error->errorMessage;
						}
					} else {
						// Let's just clear out this field.
						$data->item_data->chronology_j = "";

						// nice_dump("updated data object: " . $data);
						// nice_dump("updated value of chron_j: " . $data->item_data->chronology_j);
						$json = json_encode($data);
						if ($json === false) {
							nice_dump("error: json_encode of updated data failed");
							$return .= " json_encode of updated item record data failed.";
						} else {
							// $json_result = updateItemInfo('991009303568203842', '22220499740003842', $itemId, $json);
							$json_result = updateItemInfo($mmsId, $holdingId, $itemId, $json);
							$data = json_decode($json_result);
							// Check if update had any errors
							if (!empty($data->errorsExist)) {
								$return = "FAIL,Unable to update item record's chronology_j field: ";
								foreach ($data->errorList->error as $error) {
									$return .= $error->errorMessage;
								}
							} else {
								// Remove the DATE from the database that the hold was placed
								$result = updateHoldDate("null", $studentId);
								// Convert string into an array
								$results = explode(",", $result);
								if ($results[0] != "SUCCESS") {
									$return = "SUCCESS,Hold canceled but database write failed for " . $studentId;
								} else {
									// Updated 2024-09-17 to add a denial to database if a laptop hold is canceled, specifying the reason it was denied
									$reason = "Student chose not to take laptop";
									$result = addDenial("today", $studentId, $reason);
									$results = explode(",", $result);
									if ($results[0] == "SUCCESS") {
										$return = "SUCCESS,Hold request canceled for user " . $studentId;
									} else {
										$return = "FAIL,Hold canceled but unable to update Denied info in database for user " . $studentId;
									}
								}
							}
						}
					}
				}
			}
		} else {
			$return .= "Unable to cancel request: requestId or barcode not found";
		}
	}

	echo $return;
} // END cancelHoldLaptop



/****************************************************************************
 * 
 * loanLaptop
 * 
 * params:
 * 	$studentId - alphanumeric student ID, e.g., abc123
 * 	$barcode - item barcode, e.g, A123456789
 * 	$locn - Location this function is running, e.g., NORTH_VALLEY
 * 
 * exit:
 * 	$return - "FAIL,Error" or "SUCCESS[,Message]"
 * 
 */
function loanLaptop($studentId, $barcode, $locn)
{
	//JACK TODO: This doesn't verify that user is already in database. Should it check that item is on hold?
	// Should it write to database even if user is not in database?

	//TODO: Add check that utility is not trying to lend a short-term laptop, 
	//	OR  check database for an application approval, like when placing a hold on a laptop

	// "Create user loan" API call, e.g., like this:
	// curl -X POST "https://api-na.hosted.exlibrisgroup.com/almaws/v1/users/jeh474/loans?user_id_type=all_unique&item_barcode=A10209095273&generate_linked_user=false&apikey=l8xxaa220be475154c679aeed20e5aed4120" -H  "accept: application/json" -H  "Content-Type: application/json" -d {"circ_desk":{"value":"DEFAULT_CIRC_DESK"},"library":{"value":"NORTH_VALLEY"},"request_id":{"value":""}}

	$url = 'https://api-na.hosted.exlibrisgroup.com/almaws/v1/users/';
	$url .= $studentId;
	$url .= '/loans?user_id_type=all_unique&item_barcode=';
	$url .= $barcode;
	$url .= '&generate_linked_user=false&apikey=' . APIKEY_USERS;

	// Send data in XML format for curl data
	// Currently defaults to DEFAULT_CIRC_DESK
	$library = $locn;
	// nice_dump($library);
	$curl_data = '<item_loan><circ_desk>DEFAULT_CIRC_DESK</circ_desk><library>' . $library . '</library><request_id></request_id></item_loan>';
	// nice_dump("curl_data: " . $curl_data);

	// Call the Ex Libris API to create user loan
	$ch = curl_init();
	curl_setopt_array($ch, array(
		CURLOPT_URL => $url,
		CURLOPT_RETURNTRANSFER => true,			// Return web page
		CURLOPT_ENCODING => "",
		CURLOPT_MAXREDIRS => 10,
		CURLOPT_TIMEOUT => 120,
		CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
		CURLOPT_POST => 1,						// I'm sending POST data
		CURLOPT_POSTFIELDS => $curl_data,		// These are the POST vars
		CURLOPT_HTTPHEADER => array(
			"cache-control: no-cache",
			"content-type: application/xml"
		)
	));

	$data = curl_exec($ch) or die("cURL Error: " . curl_error($ch));
	curl_close($ch);

	//Convert API response to XML Element
	$xml = new SimpleXMLElement($data);
	// nice_dump($xml);

	// Variable to hold return string to caller
	$return = "";

	// Check for errors in the Create loan call
	if (!empty($xml->errorsExist)) {
		// nice_dump("Errors in API call!");
		foreach ($xml->errorList as $error) {
			$return = "FAIL," . $error->error->errorMessage;
			// nice_dump("errorCode: " + $error->error->errorCode);
		}
	} else {
		// On successful checkout, write Loan Date to database using $studentId and today's date
		$result = updateLoanDate("today", $studentId);
		// Convert string into an array
		$results = explode(",", $result);
		if ($results[0] != "SUCCESS") {
			$return = "SUCCESS,Loan was successful but unable to write Loan date to database for " . $studentId;
		} else {
			$json = retrieveItemInfoUsingBarcode($barcode);
			$decoded = json_decode($json);
			// Check for errors in the call (can we detect bad barcode???)
			if (!empty($decoded->errorsExist)) {
				$return = "FAIL,";
				foreach ($decoded->errorList->error as $error) {
					$return .= $error->errorMessage;
				}
			} else {
				// If chronology_j is already set to the office, we're done, so exit with success
				if (isset($decoded->item_data->chronology_j) && $decoded->item_data->chronology_j !== '') {
					$return = "SUCCESS," . $xml->due_date;
				} else {
					// If chronology_j is empty, it may not have been put on hold properly, so set it here
					$mmsId = $decoded->bib_data->mms_id;
					$holdingId = $decoded->holding_data->holding_id;
					$itemId = $decoded->item_data->pid;

					// Get approving office from database so that we can set its value in the item record
					$result = getApprovalOffice($studentId);
					$results = explode(",", $result);
					if ($results[0] == "SUCCESS") {
						$office = $results[1];
						$decoded->item_data->chronology_j = $office;
						$data = json_encode($decoded);
						$json = updateItemInfo($mmsId, $holdingId, $itemId, $data);
						$return = "SUCCESS," . $xml->due_date;
					} else {
						$return = "SUCCESS,Loan successful but unable to update Office in Item record for " . $studentId;
					}
				}
			}
		}
		// $return = "SUCCESS," . $xml->due_date;
	}

	echo $return;
} // end loanLaptop



/****************************************************************************
 * 
 * loanCharger
 * 
 * params:
 * 	$studentId - alphanumeric student ID, e.g., abc123
 * 	$barcode - charger barcode, e.g, A123456789
 * 	$locn - Location this function is running, e.g., NORTH_VALLEY
 * 
 * exit:
 * 	$return - "FAIL,Error" or "SUCCESS[,Message]"
 * 
 *  loanCharger attempts to create a loan in Alma for a given charger barcode, and if successful
 *  will also attempt to change its due date to the end of the academic year.
 */
function loanCharger($studentId, $barcode, $locn)
{
	//JACK: TODO: ADD SUPPORT FOR LENDING A CHARGER AND CHANGING ITS DUE DATE TO END OF ACADEMIC YEAR
	// Try: 1. Create user loan
	//		2. Change loan due date
	//
	// CURL for 1: curl -X POST "https://api-na.hosted.exlibrisgroup.com/almaws/v1/users/jeh474/loans?user_id_type=all_unique&item_barcode=A10212235476&generate_linked_user=false&apikey=l8xx69e2a62371d84d46b689232ae97f34c6" -H  "accept: application/json" -H  "Content-Type: application/json" -d {"circ_desk":{"value":"DEFAULT_CIRC_DESK"},"return_circ_desk":{"value":"DEFAULT_CIRC_DESK"},"library":{"value":"CLINE"},"request_id":{"value":""}}
	// Get loan ID 56769286360003842
	// 
	// Curl for 2: curl -X PUT "https://api-na.hosted.exlibrisgroup.com/almaws/v1/users/jeh474/loans/56769286360003842?notify_user=false&apikey=l7xx5aa681709c9442f4a7a7a9ea9ce88555" -H  "accept: application/json" -H  "Content-Type: application/json" -d {"due_date":"2026-05-31T14:00:00Z","request_id":{"value":""}}
	// Change due date expects a due date and a blank request id

	$response = createLoan($studentId, $barcode, $locn);

	$results = explode(',', $response);
	if ($results[0] == "SUCCESS") {
		$loanId = $results[1];
		// This should work until 2030 if we can trust ABOR dates
		$dateStr = getAcademicEnd();
		$dateTimeStr = $dateStr . "T19:00:00Z";
		// Update due date based on calculated end of academic year
		$response = changeDueDate($dateTimeStr, $studentId, $loanId);
		// $response = changeDueDate('2026-05-08T19:00:00Z', $studentId, $loanId);
	}

	// If success, return "SUCCESS,due_date"; else "FAIL,failure"
	echo $response;
} // end loanCharger

// Get last day of session for the academic year for the current date
// Returns a string in format 'YYYY-MM-DD'
function getAcademicEnd()
{
	//Table of academic year and end date of academic year, as obtained from ABOR on 2025-08-21
	$ayEnd = array(
		"2026" => "2026-05-08",
		"2027" => "2027-05-07",
		"2028" => "2028-05-05",
		"2029" => "2029-05-04",
		"2030" => "2030-05-03"
	);

	date_default_timezone_set('America/Phoenix');
	$today = date_create();
	$currentYear = date_format($today, "Y");
	$academicYear = $currentYear + 1;
	$ayStart = date_create($currentYear . "-" . AY_START_DATE);
	// Adjust academic year if it's the first half of the year
	if ($today < $ayStart) {
		$academicYear--;
	}
	// Get end date of academic year using academic year
	$endDate = $ayEnd[$academicYear];
	return $endDate;
}


/****************************************************************************
 * 
 * returnLaptop
 * 
 * params:
 * 	$barcode - item barcode, e.g, A123456789
 * 	$locn - Location this function is running, e.g., NORTH_VALLEY
 * 
 * exit:
 * 	$return - "FAIL,Error" or "SUCCESS[,Message]"
 * 
 */
function returnLaptop($barcode, $locn)
{

	global  $libDesc, $libDeskCode,  $libDeskDesc;

	/**************************************************************
	 * SKIP location check for now

	// List of valid locations to look for:
	// $validLocnCodes = array('NORTH_VALLEY', 'CLINE');
	// $currentLocn = $locn;
	// nice_dump('location passed in: ' . $location);

	// Check if location passed in matches one in our list
	$currentLocn = "Unknown Location";

	// Ignore case, spaces, underscores, dashes
	$location = preg_replace('/[\s_-]/', '', $location);
	nice_dump('location after preg_replace: ' . $location);

	foreach($validLocnCodes as $locn) {
		$locnCopy = $locn;
		$locnCopy = preg_replace('/[\s_-]/', '', $locnCopy);
		// strcasecmp is case-insensitive compare
		if( strcasecmp($location, $locnCopy) == 0 ) {
			//nice_dump('Match found');
			$currentLocn = $locn;
			break;
		};
	}
	//nice_dump('currentLocn: ' . $currentLocn);

	if($currentLocn === "Unknown Location") {
		echo "Unknown location. We cannot continue.";
		//TODO: Return to caller with a FAIL condition
		// $return = "FAIL,Unknown location. We cannot continue.";
		die();
	} 
	 *********************************************************************/

	$currentLocn = $locn;
	$return = '';

	// Get item info using barcode
	$json = retrieveItemInfoUsingBarcode($barcode);
	$data = json_decode($json);
	if (!empty($data->errorsExist)) {
		$return = "FAIL,Unable to retrieve item info using barcode " . $barcode;
	} else {
		$mmsId = $data->bib_data->mms_id;
		$holdingId = $data->holding_data->holding_id;
		$itemId = $data->item_data->pid;

		// Make sure field is cleared
		$data->item_data->chronology_j = "";

		// check if location changed
		$libraryCode = $data->item_data->library->value;		// e.g., NORTH_VALLEY
		$libraryDesc = $data->item_data->library->desc;		// e.g., North Valley Library
		$locationCode = $data->item_data->location->value;	// e.g., northvaleq
		$locationDesc = $data->item_data->location->desc;	// e.g., North Valley Service Desk

		// If our library != library location in record, call update item information with correct location
		$locationChanged = false;
		$newLocation = '';
		if ($libraryCode != $currentLocn) {
			$locationChanged = true;
			$data->item_data->library->value = $currentLocn;

			// Changed this to use dynamic values instead of hardcoding it to North Valley values
			$data->item_data->library->desc = $libDesc[$currentLocn];
			$data->item_data->location->value = $libDeskCode[$currentLocn];
			$data->item_data->location->desc = $libDeskDesc[$currentLocn];

			// Use this to pass info back to user
			$newLocation = $libDesc[$currentLocn];
		}
		$json = json_encode($data);
		if ($json === false) {
			$return .= " json_encode of updated item record data failed.";
		} else {
			// Update item record with new info
			$json_result = updateItemInfo($mmsId, $holdingId, $itemId, $json);
			// updateItemInfo will return an updated Item object, which we can use to do the scan in
			$data = json_decode($json_result);
			if (!empty($data->errorsExist)) {
				$return = "FAIL,Unable to update item record: ";
				foreach ($data->errorList->error as $error) {
					$return .= $error->errorMessage;
				}
			} else {
				// Make sure we have the correct holding ID if location changed
				if ($locationChanged) {
					$holdingId = $data->holding_data->holding_id;
				}

				// Get student ID from MMS, Holdings, & Item ID BEFORE we return the item. Once it's returned, 
				// that data is lost. We'll need it later if the scan in operation works properly
				$studentId = getStudentIdFromLoan($mmsId, $holdingId, $itemId);

				// Scan in the item to return it, using updated holding ID if necessary
				$json_result = scanInItem($mmsId, $holdingId, $itemId, $locn);
				$data = json_decode($json_result);
				if (!empty($data->errorsExist)) {
					$return = "FAIL,Unable to scan in item for return: ";
					foreach ($data->errorList->error as $error) {
						$return .= $error->errorMessage;
					}
				} else {
					$return = "SUCCESS,Item returned successfully!";
					// Add a message if location was updated automatically
					if ($locationChanged) {
						$return .= ", Current item location is: " . $newLocation;
					}

					// On successful return, write Loan Date to database using $studentId and todays date
					if (!empty($studentId)) {
						$result = updateReturnDate("today", $studentId);
						// Check if database write occurred successfully or not
						$results = explode(",", $result);
						if ($results[0] != "SUCCESS") {
							$return = "FAIL,Item was returned but there was an error writing return date to database";
						}
					} else {
						$return = "FAIL,Item was returned but there was an error writing return date to database because student ID was not found in loan info";
					}

					// Do not clear out Loan Date on Return because we may want to keep a record of loans
				}
			}
		}
	}

	// curl_close($ch);

	// Return success or failure to caller
	echo $return;
} // end returnLaptop()



/****************************************************************************
 * 
 * repairLaptop - Place the laptop into Equipment Repair status at the given location
 * 
 * Be sure to set the $cmd parameter to know whether to place the laptop into 
 * Equipment repair or remove it from Equipment repair (mark as done)
 * 
 * params:
 * 	$cmd - 'REPAIR' OR 'REPAIR-DONE'
 * 	$barcode - item barcode, e.g, A123456789
 * 	$locn - Location this function is running, e.g., NORTH_VALLEY
 * 
 * exit:
 * 	$return - "FAIL,Error" or "SUCCESS[,Message]"
 * 
 */
function repairLaptop($barcode, $locn, $cmd)
{
	$currentLocn = $locn;

	// Get MMS ID, Holding ID, and Item PID for this laptop's barcode
	$json = retrieveItemInfoUsingBarcode($barcode);

	// Decode JSON into something we can work with in PHP
	$decoded = json_decode($json);
	// nice_dump($decoded);

	// Variable to hold return string to caller
	$return = "";
	$mmsId = "";
	$holdingId = "";
	$itemId = "";

	// Check for errors in the call (can we detect bad barcode???)
	if (!empty($decoded->errorsExist)) {
		$return = "FAIL,";
		foreach ($decoded->errorList->error as $error) {
			$return .= $error->errorMessage;
		}
	} else {
		// nice_dump("No errors in call to get item info");

		// Get location info
		$libraryCode = $decoded->item_data->library->value;		// e.g., CLINE, NORTH_VALLEY, YUMA
		$mmsId = $decoded->bib_data->mms_id;
		$holdingId = $decoded->holding_data->holding_id;
		$itemId = $decoded->item_data->pid;

		//	On repair done, set chronology_j = "" -- this makes it easier to check for the presence of anything in the chron_j field
		// Scan-in operation should return an item object, which should include chronology_j field, but how do I then write it back?
		// // Just call my function 'updateItemInfo', which expects an item object, something like this:
		// 	$data = updateItemInfo($mmsId, $holdingId, $itemId, $json);
		if ($cmd == 'REPAIR') {
			$json = scanInRepairItem($mmsId, $holdingId, $itemId, $libraryCode, $workOrder = 'REPAIR');
			// Update chronology_j field in item record to indicate that it's not available
			$decoded = json_decode($json);
			// $decoded->item_data->chronology_j = 'repair';
			$decoded->item_data->chronology_j = '';
			$data = json_encode($decoded);
			$json = updateItemInfo($mmsId, $holdingId, $itemId, $data);
		} else if ($cmd == 'REPAIR-DONE') {
			$json = scanInRepairItem($mmsId, $holdingId, $itemId, $libraryCode, $workOrder = 'REPAIR-DONE');
			// Update chronology_j field in item record to indicate that it's available again
			$decoded = json_decode($json);
			$decoded->item_data->chronology_j = '';
			$data = json_encode($decoded);
			$json = updateItemInfo($mmsId, $holdingId, $itemId, $data);
		} else {
			//ERROR, Exit function
			echo "ERROR,Could not process Equipment Repair";
			return false;
		}

		// If scan-in was successful, check the result to make sure there were no errors
		$data = json_decode($json);	// Convert JSON to a PHP object
		// TODO: How to turn this into a common function to check for errors and somehow exit function with error if found???
		if (!empty($data->errorsExist)) {
			$return = "FAIL,Unable to process Equipment Repair: ";
			// $return = "FAIL,Unable to put item into Repair status: ";
			foreach ($data->errorList->error as $error) {
				$return .= $error->errorMessage;
			}
		} else {
			if ($cmd == 'REPAIR') {
				$return = "SUCCESS,Item in Equipment Repair!,Barcode {$barcode} was successfully placed into Equipment Repair status";
			} else if ($cmd == 'REPAIR-DONE') {
				$return = "SUCCESS,Equipment Repair is Done!,Barcode {$barcode} was successfully taken out of Equipment Repair status";
			}
		}
	}

	echo $return;
} //END repairLaptop




/****************************************************************************
 * 
 * Other Helper Functions:
 * 		getStudentIdFromLoan - GET - Get item loan object to get user ID, then use that to get user's alphanumeric ID
 *		retrieveUserRequests - GET - use CURLOPT_HTTPGET to make sure it hasn't been changed to POST or PUT or something else
 *		retrieveItemInfo - GET - use CURLOPT_HTTPGET
 *		updateItemInfo - PUT - use CUSTOMREQUEST = PUT with POSTFIELDS (use httpbuildquery if you have a key/value array, don't if you built the string)
 * 		scanInItem - POST - use CURLOPT_POST and CURLOPT_POSTFIELDS
 * 		cancelUserRequest - DELETE - use CURLOPT_CUSTOMREQUEST
 * 		createLoan - POST - Create a loan given the item's barcode, location, and student ID
 * 		changeDueDate - PUT - Change item due date to end of term for long-term laptop charger
 * 
 */


/*********************************************************************
 * 
 *  getStudentIdFromLoan - Get alphanumeric student ID from item loaned info
 * 
 *  Requires making 2 API calls:
 * 
 *	1. Get the Item Loan object for the given item
 *  2. Get alphanumeric user ID from user's numeric ID
 * 
 *  Parameters: mms id, holdings id, item pid
 *
 *  Returns: alphanumeric student ID, e.g., abc123
 *
 */
function getStudentIdFromLoan($mms, $holdings, $item)
{

	// Initialize variable and assume no ID will be found
	$userId = '';

	// STEP 1: Get numeric ID from item loan info (User alphanumeric key not available)

	// TestURL: https://api-na.hosted.exlibrisgroup.com/almaws/v1/bibs/991009303568203842/holdings/22220499740003842/items/23330681430003842/loans?limit=10&offset=0&order_by=id&direction=asc&loan_status=Active&apikey=l7xx5aa681709c9442f4a7a7a9ea9ce88555&format=json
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

	// If total_record_count > 0, we found a loan item object
	if ($decoded->total_record_count > 0) {

		// Get numeric ID from item loan info
		$foundNumericId = false;	// Assume failure
		foreach ($decoded->item_loan as $loan) {
			$numericId = $loan->user_id;
			// Break out of for loop when we find a value
			if (!empty($numericId)) {
				$foundNumericId = true;
				break;
			}
		}

		if ($foundNumericId) {

			// STEP 2: Get alphanumeric from numeric ID

			// Test URL: https://api-na.hosted.exlibrisgroup.com/almaws/v1/users/003331554?user_id_type=all_unique&view=brief&expand=none&format=json&apikey=l7xx5aa681709c9442f4a7a7a9ea9ce88555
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

			// Look for a valid alphanumeric ID
			foreach ($decoded->user_identifier as $id) {
				$idString = $id->value;
				//Check if it consists of at least one alpha character followed by at least one number
				if (preg_match('/^[A-Za-z]+[0-9]+$/', $idString)) {
					$userId = $idString;
					break;
				}
			}
		}
	}
	return $userId;
} //END getStudentIdFromLoan


/*********************************************************************
 * 
 *  retrieveItemInfo - get the Item object for the given item
 * 
 *	This is a GET, so it doesn't need to pass JSON data, but it does return data in JSON
 *
 */
function retrieveItemInfo($mms, $holdings, $item)
{
	$url = 'https://api-na.hosted.exlibrisgroup.com/almaws/v1/bibs/' . $mms . '/holdings/' . $holdings . '/items/' . $item;
	$url .= '?view=brief&format=json&apikey=' . APIKEY_BIBS;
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
	// $xml = new SimpleXMLElement($data); 
	curl_close($ch);
	return $json;
} // End retrieveItemInfo


/*********************************************************************
 * 
 * Get redirect URL to Retrieve Item and Label Printing Info using an item's barcode
 * 
 */
function retrieveItemInfoUsingBarcode($barcode)
{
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

	if (! $json = curl_exec($ch)) {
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



/*********************************************************************
 * 
 *  updateItemInfo - update the item by passing a complete Item object for a given item
 * 
 *	This call is a PUT and it's taking an Item object, so we do need to JSON encode it before calling this function
 *	The generate_description and apikey can be put in the URL according to the Ex Libris API documentation
 *  It also returns an Item object, so JSON encode that as well
 *
 */
function updateItemInfo($mms, $holding, $item, $data)
{
	$return = "SUCCESS";
	$url = 'https://api-na.hosted.exlibrisgroup.com/almaws/v1/bibs/' . $mms . '/holdings/' . $holding . '/items/' . $item;
	$url .= '?generate_description=false&format=json&apikey=' . APIKEY_BIBS;
	// This is an associative array
	// $query = array('generate_description'=>'false','apikey'=>APIKEY_BIBS);
	// http_build_query could take this associative array and create a URL-encoded string. Why json_encode instead of build query???
	// Why POSTFIELDS instead of building the URL yourself?
	// $query_json = json_encode($query);
	$ch = curl_init();
	curl_setopt_array($ch, array(
		CURLOPT_URL => $url,
		CURLOPT_RETURNTRANSFER => true,			// Return data
		CURLOPT_CUSTOMREQUEST => "PUT",			// I'm PUTting data
		CURLOPT_POSTFIELDS => $data,			// These are the POST vars to pass the PUT data. Encoded as JSON string if content-type is set to JSON
		CURLOPT_HTTPHEADER => array(
			"content-type: application/json;charset=utf-8",	// Content type of request
			"accept: application/json"			// Type of response from server
		)
	));
	if (! $json = curl_exec($ch)) {
		trigger_error(curl_error($ch));
	}
	curl_close($ch);

	return $json;
} // End updateItemInfo


/*********************************************************************
 * 
 *  scanInItem - Alma Scan-in operation for a given item
 * 
 *	$requestId not necessary for a scan-in of a canceled laptop
 *	The API returns an Item object, so we also pass that back to the caller as a JSON encoded string
 *
 */
function scanInItem($mms, $holdings, $item, $library, $requestId = '')
{
	$url = 'https://api-na.hosted.exlibrisgroup.com/almaws/v1/bibs/' . $mms . '/holdings/' . $holdings . '/items/' . $item;
	$url .= '?op=scan&library=' . $library . '&circ_desk=DEFAULT_CIRC_DESK';
	$url .= '&work_order_type=LOCATE1&done=true&auto_print_slip=false&place_on_hold_shelf=false&format=json';
	$url .= '&confirm=true&apikey=' . APIKEY_BIBS;

	if ($requestId != '') {
		$url .= '&request_id=' . $requestId;
	}
	// nice_dump("URL before scan in item: " . $url);

	$ch = curl_init();
	$dummy_array = array();

	$headers = ['accept: application/json'];
	curl_setopt($ch, CURLOPT_URL, $url);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_POST, true);
	// This doesn't work:
	// curl_setopt($ch, CURLOPT_POSTFIELDS, $query);
	curl_setopt($ch, CURLOPT_POSTFIELDS, $dummy_array);
	curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

	if (! $json = curl_exec($ch)) {
		trigger_error(curl_error($ch));
	}
	// Convert API response to XML Element
	// $xml = new SimpleXMLElement($data); 
	// nice_dump("Scan in item called, returned with: " . $xml);

	// $data = json_decode($json);
	// nice_dump("JSON data after scan-in: " . $json);

	curl_close($ch);

	// Return data, or errors if it couldn't get data
	return $json;
} // End scanInItem


function scanInRepairItem($mms, $holdings, $item, $library, $workOrder = '')
{
	$url = 'https://api-na.hosted.exlibrisgroup.com/almaws/v1/bibs/' . $mms . '/holdings/' . $holdings . '/items/' . $item;
	$url .= '?op=scan&library=' . $library . '&circ_desk=DEFAULT_CIRC_DESK&auto_print_slip=false&place_on_hold_shelf=false&format=json&apikey=' . APIKEY_BIBS;

	if ($workOrder == 'REPAIR') {
		$url .= '&work_order_type=REPAIR&done=false';
	} else if ($workOrder == 'REPAIR-DONE') {
		$url .= '&work_order_type=REPAIR&done=true';
	} else {
		return "ERROR setting Repair work order status";
	}

	$ch = curl_init();
	$dummy_array = array();

	$headers = ['accept: application/json'];
	curl_setopt($ch, CURLOPT_URL, $url);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_POST, true);
	curl_setopt($ch, CURLOPT_POSTFIELDS, $dummy_array);
	curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

	if (! $json = curl_exec($ch)) {
		trigger_error(curl_error($ch));
	}

	curl_close($ch);

	// Return data, or errors if it couldn't get data
	return $json;
} // End scanInRepairItem


/*********************************************************************
 * 
 * Place a HOLD request on item
 * 
 * Create an item-level user request using Alma API
 * 
 * 	We're placing the parameters in the URL
 * 
 * This was URL when it failed:
 * https://api-na.hosted.exlibrisgroup.com/almaws/v1/users/jeh474/requests?user_id_type=all_unique&item_pid=23221549140003842&allow_same_request=false&apikey=l8xxe19ae3359aae40f9b1d4a80841546266
 */
function placeHoldRequest($userId, $libraryCode, $holdingId, $itemId)
{
	$url = "https://api-na.hosted.exlibrisgroup.com/almaws/v1/users/" . $userId . "/requests?user_id_type=all_unique&item_pid=";
	$url .= $itemId . "&allow_same_request=false&apikey=";
	$url .= APIKEY_USERS;
	// nice_dump("hold request url: " . $url);
	$curl_data = "<?xml version='1.0' encoding='UTF-8'?>";
	$curl_data .= "<user_request><request_type>HOLD</request_type><description></description><holding_id>" . $holdingId;
	$curl_data .= "</holding_id><pickup_location_type>LIBRARY</pickup_location_type><pickup_location_library>" . $libraryCode;
	$curl_data .= "</pickup_location_library><pickup_location_circulation_desk>DEFAULT_CIRC_DESK</pickup_location_circulation_desk></user_request>";
	$ch = curl_init();		// Re-init CURL object
	curl_setopt_array($ch, array(
		CURLOPT_URL => $url,
		CURLOPT_RETURNTRANSFER => true,			// Return data
		CURLOPT_POST		=> true,			// POST data
		CURLOPT_POSTFIELDS => $curl_data,
		CURLOPT_HTTPHEADER => array(
			"content-type: application/xml"
		)
	));
	if (! $data = curl_exec($ch)) {
		trigger_error(curl_error($ch));
	}
	curl_close($ch);

	//Convert API response to XML Element
	$xml = new SimpleXMLElement($data);
	// nice_dump($xml);

	return $xml;
}




function retrieveUserRequests($userId)
{
	$url = 'https://api-na.hosted.exlibrisgroup.com/almaws/v1/users/' . $userId;
	$url .= '/requests?request_type=HOLD&apikey=' . APIKEY_USERS;
	// nice_dump($url);

	$ch = curl_init();
	curl_setopt_array($ch, array(
		CURLOPT_URL => $url,
		CURLOPT_HEADER => 0,					// For a GET
		CURLOPT_HTTPGET => true,				// Required for GET after another type of request?
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_HTTPHEADER => array(
			"accept: application/json"
		)
	));

	if (! $json = curl_exec($ch)) {
		trigger_error(curl_error($ch));
	}

	curl_close($ch);

	// Return a JSON-encoded Requests object
	return $json;
}




function cancelUserRequest($userId, $requestId, $locn)
{
	global $libDesc;
	$return = "FAIL,";		// Assume failure

	//NOTE: If we remove the note from the cancel (if we fix the letters to reflect location), 
	//		we may not need to worry about url encoding and setting to plain text instead of html
	// URL encode the following string because it has spaces, which can't exist in the URL we're going to create
	// $noteMsg = rawurlencode('Your location is '. $libDesc[$locn]);

	$url = 'https://api-na.hosted.exlibrisgroup.com/almaws/v1/users/' . $userId . '/requests/';
	$url .= $requestId . '?apikey=l7xx5aa681709c9442f4a7a7a9ea9ce88555';

	//NOTE: Be careful what follows '&' in URL because if it's an HTML entity like '&not' it will be replaced with the entity (a space)
	// The workaround is to use &amp; as the separator instead of '&', but this prevents the API from getting the parameters properly, 
	// so it's better to just set CURL header to plain text so that it doesn't think it's HTML.

	// Remove reason and note for cancelling, as we handle location in Alma Letters
	// $url .= '&note=' . $noteMsg . '&reason=PatronNotInterested&notify_user=true';
	$url .= '&reason=PatronNotInterested&notify_user=true';

	// Set up cURL
	$ch = curl_init($url);

	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

	// Get headers but we don't need the body
	curl_setopt($ch, CURLOPT_HEADER, true);

	// Set up DELETE request
	curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "DELETE");

	// Set to plain text so that the URL isn't misinterpreted, 
	// e.g., &note=blahblah has its &not HTML entity converted to a minus sign if it's set to HTML
	curl_setopt(
		$ch,
		CURLOPT_HTTPHEADER,
		array(
			'Content-Type: text/plain; charset=utf-8'
		)
	);

	// Send the request
	$response = curl_exec($ch);

	// Check for errors
	if ($response === false) {
		$return .= "CURL request failed";
	} else {
		// Get return code
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

		// Check for HTTP response code of 204, which means request was successfully deleted
		if ($httpCode !== 204) {
			$return .= "CURL delete request failed with return code " . $httpCode;
		} else {
			$return = "SUCCESS,Hold request canceled for " . $userId;
		}
	}
	curl_close($ch);
	return $return;
} // End cancelUserRequest




/****************************************************************************
 * 
 * getApprovalOffice
 * 
 * params:
 * 	$userId - alphanumeric student ID, e.g., abc123 (API expects them to be all lowercase)
 * 
 * exit:
 * 	$return - "FAIL,Error" or "SUCCESS,ApprovingOffice"
 * 
 *	getApprovalOffice() checks that there's been an approval by looking in the database
 *	If we're outside the application period, return SUCCESS to allow checkouts and just return the
 *	value for being outside the application period.
 *
 */
function getApprovalOffice($userId)
{

	// Both of these work:
	include '../db/database-authentication.php';
	// include $_SERVER['DOCUMENT_ROOT']."/ltl/db/database-authentication.php";

	if (!inApplicationPeriod()) {
		// $result = "SUCCESS," . "Outside application period";
		$result = "SUCCESS," . OUTSIDE_APPN_PERIOD;
	} else {

		$conn = oci_connect($dbUsername, $dbPassword, $dbDatabase);
		if (!$conn) {
			$m = oci_error();
			$err = "getApprovalOffice " . $m['message'] . "<br>";
			echo $err;
			$result = "FAIL,We were unable to access the database";
			return $result;
			exit;
		}

		$ayStart = getAcademicStart();
		// $today = new DateTime();
		// // $today = new DateTime("7/31/2024");	// Hardcode if TESTING
		// $currentYear = $today->format('Y');
		// // Create an ISO string for Oracle SQL, e.g., 2024-04-22
		// $arr = explode('-', AY_START_DATE);
		// $ayStart = "{$currentYear}-{$arr[0]}-{$arr[1]}";

		// Look for a row with given userid

		// Added check that submission date was in the current academic year
		$query = "SELECT * FROM LTSADMIN.LTL WHERE USER_ID = :userid AND DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD')";

		// echo "query: " . $query . "<br>\n";
		$stid = oci_parse($conn, $query);
		oci_bind_by_name($stid, ':userid', $userId);
		oci_bind_by_name($stid, ':ay', $ayStart);
		oci_execute($stid);
		$nrows = oci_fetch_all($stid, $output);
		// Each entry in array is a column in the DB
		// echo "nrows: " . $nrows . "<br>\n";

		if ($nrows == 1) {
			// There should only be 1 match for this academic year. If so, get the approving office
			$office = $output['OFFICE'][0];
			$result = "SUCCESS," . $office;
		}
		// Error Conditions
		else if ($nrows > 1) {
			$result = "FAIL,Sorry we cannot process your approval: more than 1 entry was found for user " . $userId;
		} else if ($nrows == 0) {
			$result = "FAIL,Sorry we cannot process your approval: Approval not found for user {$userId}";
		}
	}
	// Return result of call
	return $result;
} // END getApprovalOffice


/****************************************************************************
 * 
 * addDenial($date, $userId)
 * 
 * params:
 * $date	- "TODAY" - write current date (does not currently support other date options)
 * 			- "NULL" - remove date from field using SQLs NULL keyword (not a string)
 * $userId	- alphanumeric student ID, e.g., abc123 (API expects them to be all lowercase)
 * $reason	- Reason for Denial message
 * 
 * exit:
 * 	$return - "FAIL,Error" or "SUCCESS,How it succeeded"
 * 
 *	addDenial() updates the denied date column in the database, either by setting it to today's date
 *	or sestting it to NULL. This can be used to determine if the remote circulation utility has
 *  updated the database when a laptop is placed on hold.
 *
 */
function addDenial($date, $userId, $reason)
{

	include '../db/database-authentication.php';

	$conn = oci_connect($dbUsername, $dbPassword, $dbDatabase);
	if (!$conn) {
		$m = oci_error();
		$err = "addDenial " . $m['message'] . "<br>";
		echo $err;
		$result = "FAIL,We were unable to access the database";
		return $result;
		exit;
	}

	$ayStr = getAcademicStart();
	// $timezone = date_default_timezone_set('America/Phoenix');
	// $today = date_create();
	// $year = date_format($today, "Y");
	// $ayStart = AY_START_DATE;
	// $ayStr = $year . "-" . $ayStart;
	// $ay = date_create($ayStr);
	// if($today < $ay) {
	// 	$year--;
	// 	$ayStr = $year . "-" . $ayStart;
	// }

	// Look for a row with given userid according to the following criteria, then update the Denied date and Reason with the appropriate values
	// Check that application date was in the current academic year
	switch (strtolower($date)) {
		case "today":
			$query = "UPDATE LTSADMIN.LTL SET DATE_DENIED = current_timestamp, REASON_DENIED = :reason WHERE USER_ID = :userid AND DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD')";
			break;
		case "null":
			$query = "UPDATE LTSADMIN.LTL SET DATE_DENIED = NULL, REASON_DENIED = NULL WHERE USER_ID = :userid AND DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD')";
			break;
		default:
			// Exit without executing the command
			return "FAIL,Unable to update Database-Invalid date passed to addDenial";
	}

	$stid = oci_parse($conn, $query);
	oci_bind_by_name($stid, ':userid', $userId);
	oci_bind_by_name($stid, ':ay', $ayStr);
	oci_bind_by_name($stid, ':reason', $reason);
	oci_execute($stid);

	// We don't need to fetch anything. Just check for a true condition, which is returned if it executes correctly
	if (oci_execute($stid)) {
		$result = "SUCCESS,We successfully updated Denied info in database for user {$userId}";
	} else {
		$result = "FAIL,Unable to update Denied info in database for user {$userId}";
	}

	return $result;
} // END addDenial




/****************************************************************************
 * 
 * updateHoldDate($date, $userId)
 * 
 * params:
 * $date	- "TODAY" - write current date (does not currently support other date options)
 * 			- "NULL" - remove date from field using SQLs NULL keyword (not a string)
 * $userId	- alphanumeric student ID, e.g., abc123 (API expects them to be all lowercase)
 * 
 * exit:
 * 	$return - "FAIL,Error" or "SUCCESS,How it succeeded"
 * 
 *	updateHoldDate() updates the hold date column in the database, either by setting it to today's date
 *	or sestting it to NULL. This can be used to determine if the remote circulation utility has
 *  updated the database when a laptop is placed on hold.
 *
 */
function updateHoldDate($date, $userId)
{

	include '../db/database-authentication.php';

	$conn = oci_connect($dbUsername, $dbPassword, $dbDatabase);
	if (!$conn) {
		$m = oci_error();
		$err = "updateHoldDate " . $m['message'] . "<br>";
		echo $err;
		$result = "FAIL,We were unable to access the database";
		return $result;
		exit;
	}

	$ayStr = getAcademicStart();
	// $timezone = date_default_timezone_set('America/Phoenix');
	// $today = date_create();
	// $year = date_format($today, "Y");
	// // Set month-day in string below to define the start of the academic year
	// // Date format needs to be YYYY-mm-dd so that's why there's an extra dash before the month
	// // $ay should be a date string, NOT a DateTime object!!!
	// $ayStart = AY_START_DATE;
	// $ayStr = $year . "-" . $ayStart;
	// $ay = date_create($ayStr);
	// // If it's not yet the start of the academic year, roll it back to the previous academic year
	// if($today < $ay) {
	// 	$year--;
	// 	$ayStr = $year . "-" . $ayStart;
	// }

	// Look for a row with given userid according to the following criteria, then update the ALMA loan date with the appropriate value
	// Check for DATE_APPROVED, which should be >= DATE_APPLIED and application date was in the current academic year
	switch (strtolower($date)) {
		case "today":
			$query = "UPDATE LTSADMIN.LTL SET DATE_ALMA_HOLD = current_timestamp WHERE USER_ID = :userid AND DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD') AND DATE_APPROVED >= DATE_APPLIED";
			break;
		case "null":
			$query = "UPDATE LTSADMIN.LTL SET DATE_ALMA_HOLD = NULL WHERE USER_ID = :userid AND DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD') AND DATE_APPROVED >= DATE_APPLIED";
			break;
		default:
			// Exit without executing the command
			return "FAIL,Unable to update Database-Invalid date passed to updateHoldDate";
	}

	$stid = oci_parse($conn, $query);
	oci_bind_by_name($stid, ':userid', $userId);
	oci_bind_by_name($stid, ':ay', $ayStr);
	oci_execute($stid);
	// oci_fetch_all doesn't return the number of rows on UPDATE queries, so don't check for it
	// oci_fetch_all($stid, $output);
	// $result = "SUCCESS,We successfully updated one row in database for user {$userId}";

	// We don't need to fetch anything. Just check for a true condition, which is returned if it executes correctly
	if (oci_execute($stid)) {
		$result = "SUCCESS,We successfully updated hold date in database for user {$userId}";
	} else {
		$result = "FAIL,Unable to update hold date in database for user {$userId}";
	}

	return $result;
} // END updateHoldDate


/****************************************************************************
 * 
 * updateLoanDate($date, $userId)
 * 
 * params:
 * $date	- "TODAY" - write current date (does not currently support other date options)
 * 			- "NULL" - remove date from field using SQL NULL keyword (not a string)
 * $userId	- alphanumeric student ID, e.g., abc123 (API expects them to be all lowercase)
 * 
 * exit:
 * 	$return - "FAIL,Error" or "SUCCESS,How it succeeded"
 * 
 *	updateLoanDate() updates the loan date column in the database, either by setting it to today's date
 *	or sestting it to the SQL keyword NULL. This can be used to determine if the remote circulation utility has
 *  updated the database when a laptop is loaned.
 */
function updateLoanDate($date, $userId)
{

	include '../db/database-authentication.php';

	$conn = oci_connect($dbUsername, $dbPassword, $dbDatabase);
	if (!$conn) {
		$m = oci_error();
		$err = "updateLoanDate " . $m['message'] . "<br>";
		echo $err;
		$result = "FAIL,We were unable to access the database";
		return $result;
		exit;
	}

	$ayStr = getAcademicStart();
	// $timezone = date_default_timezone_set('America/Phoenix');
	// $today = date_create();
	// $year = date_format($today, "Y");
	// $ayStart = AY_START_DATE;
	// $ayStr = $year . "-" . $ayStart;
	// $ay = date_create($ayStr);
	// if($today < $ay) {
	// 	$year--;
	// 	$ayStr = $year . "-" . $ayStart;
	// }

	// Look for a row with given userid according to the following criteria, then update the ALMA loan date with the appropriate value
	// Make sure application date was in the current academic year
	switch (strtolower($date)) {
		case "today":
			$query = "UPDATE LTSADMIN.LTL SET DATE_ALMA_LOAN = current_timestamp WHERE USER_ID = :userid AND DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD') AND DATE_APPROVED >= DATE_APPLIED";
			break;
		case "null":
			$query = "UPDATE LTSADMIN.LTL SET DATE_ALMA_LOAN = NULL WHERE USER_ID = :userid AND DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD') AND DATE_APPROVED >= DATE_APPLIED";
			break;
		default:
			// Exit without executing the command
			return "FAIL,Unable to update Database-Invalid date passed to updateLoanDate";
	}

	$stid = oci_parse($conn, $query);
	oci_bind_by_name($stid, ':userid', $userId);
	oci_bind_by_name($stid, ':ay', $ayStr);
	oci_execute($stid);

	// oci_fetch_all doesn't return the number of rows on UPDATE queries, so don't check for it
	// Just check for a true condition, which is returned if it executes correctly
	if (oci_execute($stid)) {
		$result = "SUCCESS,We successfully updated loan date in database for user {$userId}";
	} else {
		$result = "FAIL,Unable to update loan date in database for user {$userId}";
	}
	return $result;
} // END updateLoanDate


/****************************************************************************
 * 
 * updateReturnDate($date, $userId)
 * 
 * params:
 * $date	- "TODAY" - write current date (does not currently support other date options)
 * 			- "NULL" - remove date from field using SQL NULL keyword (not a string)
 * $userId	- alphanumeric student ID, e.g., abc123 (API expects them to be all lowercase)
 * 
 * exit:
 * 	$return - "FAIL,Error" or "SUCCESS,How it succeeded"
 * 
 *	updateLoanDate() updates the loan date column in the database, either by setting it to today's date
 *	or sestting it to the SQL keyword NULL. This can be used to determine if the remote circulation utility has
 *  updated the database when a laptop is loaned.
 */
function updateReturnDate($date, $userId)
{

	include '../db/database-authentication.php';

	$conn = oci_connect($dbUsername, $dbPassword, $dbDatabase);
	if (!$conn) {
		$m = oci_error();
		$err = "updateReturnDate " . $m['message'] . "<br>";
		echo $err;
		$result = "FAIL,We were unable to access the database";
		return $result;
		exit;
	}

	$ayStr = getAcademicStart();
	// $timezone = date_default_timezone_set('America/Phoenix');
	// $today = date_create();
	// $year = date_format($today, "Y");
	// $ayStart = AY_START_DATE;
	// $ayStr = $year . "-" . $ayStart;
	// $ay = date_create($ayStr);
	// if($today < $ay) {
	// 	$year--;
	// 	$ayStr = $year . "-" . $ayStart;
	// }

	// Look for a row with given userid according to the following criteria, then update the ALMA loan date with the appropriate value
	// Check that application date was in the current academic year
	switch (strtolower($date)) {
		case "today":
			$query = "UPDATE LTSADMIN.LTL SET DATE_ALMA_RETURN = current_timestamp WHERE USER_ID = :userid AND DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD')";
			break;
		case "null":
			$query = "UPDATE LTSADMIN.LTL SET DATE_ALMA_RETURN = NULL WHERE USER_ID = :userid AND DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD')";
			break;
		default:
			// Exit without executing the command
			return "FAIL,Unable to update Database-Invalid date passed to updateReturnDate";
	}

	$stid = oci_parse($conn, $query);
	oci_bind_by_name($stid, ':userid', $userId);
	oci_bind_by_name($stid, ':ay', $ayStr);
	if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
		$result = "SUCCESS,We successfully updated return date in database for user {$userId}";
	} else {
		$result = "FAIL,Unable to update return date in database for user {$userId}";
	}

	return $result;
} // END updateReturnDate


/****************************************************************************
 * 
 * createLoan($studentId, $barcode, $locn)
 * 
 * params:
 * $studentId	- alphanumeric student ID, e.g., abc123 (API expects them to be all lowercase)
 * $barcode 	- barcode of item to loan
 * $locn		- library location, i.e., CLINE, NORTH_VALLEY, or YUMA
 * 
 * exit:
 * 	$return - "FAIL,Error" or "SUCCESS,loan_id"
 * 
 *	createLoan() creates a loan in Alma using the Users API and if successful returns
 *	the loan_id returned by Alma.
 */
function createLoan($studentId, $barcode, $locn)
{
	$url = 'https://api-na.hosted.exlibrisgroup.com/almaws/v1/users/';
	$url .= $studentId;
	$url .= '/loans?user_id_type=all_unique&item_barcode=';
	$url .= $barcode;
	$url .= '&generate_linked_user=false&apikey=' . APIKEY_USERS;

	$library = $locn;

	// Create user loan API expects a Loan object
	$data = array(
		"circ_desk" => array("value" => "DEFAULT_CIRC_DESK"),
		"library" => array("value" => $library),
		"request_id" => array("value" => "")
	);

	// Pass it to the API as JSON
	$curl_data = json_encode($data);

	// Call the Ex Libris API to create user loan
	$ch = curl_init();
	curl_setopt_array($ch, array(
		CURLOPT_URL => $url,
		CURLOPT_RETURNTRANSFER => true,			// Return web page
		CURLOPT_POST => 1,						// I'm sending POST data
		CURLOPT_POSTFIELDS => $curl_data,		// These are the POST vars
		CURLOPT_HTTPHEADER => array(
			"cache-control: no-cache",
			"content-type: application/json",	// type of data in request
			"accept: application/json"			// response type
		)
	));

	if (! $json = curl_exec($ch)) {
		trigger_error(curl_error($ch));
	}
	curl_close($ch);

	$decoded = json_decode($json);

	$return = "FAIL,Unable to create loan";
	// // Check for errors in the Create loan call
	if (!empty($decoded->errorsExist)) {
		// nice_dump("Errors in API call!");
		foreach ($decoded->errorList as $error) {
			$return = "FAIL," . $error->error->errorMessage;
			// nice_dump("errorCode: " + $error->error->errorCode);
		}
	} else {
		$return = "SUCCESS," . $decoded->loan_id;
	}

	return $return;
}

/****************************************************************************
 * 
 * changeDueDate($dateTimeStr, $studentId, $loanId)
 * 
 * params:
 * $studentId	- alphanumeric student ID, e.g., abc123 (API expects them to be all lowercase)
 * $dateTimeStr	- ISO 8601 date-time string but given in UTC time
 * $loanId		- Alma loan ID whose date will be changed
 * 
 * exit:
 * 	$return - "FAIL,Error" or "SUCCESS,new_due_date"
 * 
 *	changeDueDate() attempts to update the due date for a given loan ID, and if successful returns
 *	the new due date returned by Alma.
 */
function changeDueDate($dateTimeStr, $studentId, $loanId)
{
	$url = 'https://api-na.hosted.exlibrisgroup.com/almaws/v1/users/' . $studentId;
	$url .= '/loans/' . $loanId . '?notify_user=false';
	$url .= '&apikey=' . APIKEY_USERS;

	// Change loan date API expects an Item Loan object
	// If you just pass the date, the API will set it to 00:00:00 UTC, i.e., 2026-05-31T00:00:00Z
	// where T starts the time and Z represents UTC
	$data = array(
		"due_date" => $dateTimeStr,
		"request_id" => array("value" => "")
	);

	// Pass it to the API as JSON
	$json = json_encode($data);

	// Call the Ex Libris API to create user loan
	$ch = curl_init();
	curl_setopt_array($ch, array(
		CURLOPT_URL => $url,
		CURLOPT_RETURNTRANSFER => true,			// Return web page
		CURLOPT_CUSTOMREQUEST => "PUT",			// I'm PUTting data
		CURLOPT_POSTFIELDS => $json,			// If content-type is set to JSON, pass the data in JSON format
		CURLOPT_HTTPHEADER => array(
			"cache-control: no-cache",
			"content-type: application/json",	// type of data in request
			"accept: application/json"			// response type
		)
	));

	if (! $response = curl_exec($ch)) {
		trigger_error(curl_error($ch));
	}
	curl_close($ch);

	$decoded = json_decode($response);

	// Check for errors in the API call
	$return = "FAIL,Unable to change due date";
	if (!empty($decoded->errorsExist)) {
		foreach ($decoded->errorList as $error) {
			$return = "FAIL," . $error->error->errorMessage;
		}
	} else {
		// Return due date if success. NOTE: It's a UTC date time 
		$return = "SUCCESS," . $decoded->due_date;
	}

	return $return;
}



//
// Determine if today is within the application period. Returns true or false.
// 
function inApplicationPeriod()
{
	// Get today's date (we only need month and day of month)
	date_default_timezone_set('America/Phoenix');

	$today = new DateTime();
	$currentYear = $today->format('Y');
	// echo $today->format('Y-m-d H:i:s') . "\r\n";

	// // Create DateTime object from constant
	$arr = explode('-', APPN_START_DATE);
	// $startDtStr = "{$arr[0]}/{$arr[1]}/{$currentYear} 00:00:01";
	$startDtStr = "{$currentYear}-{$arr[0]}-{$arr[1]} 00:00:01";
	$startDt = date_create($startDtStr);
	// echo "startDt: " . $startDt->format('Y-m-d H:i:s') . "\r\n";

	// // Create DateTime object from constant
	$arr = explode('-', APPN_END_DATE);
	// $endDtStr = "{$arr[0]}/{$arr[1]}/{$currentYear} 23:59:59";
	$endDtStr = "{$currentYear}-{$arr[0]}-{$arr[1]} 23:59:59";
	$endDt = date_create($endDtStr);
	// echo "endDt: " . $endDt->format('Y-m-d H:i:s') . "\r\n";

	// $inAppnPeriod = ($today < $startDt || $today > $endDt) ? true : false;
	// return $inAppnPeriod;

	if ($today < $startDt || $today > $endDt) {
		return false;
	} else {
		return true;
	}
}


//
// Determine start of Academic Year based on today's date. 
// Use AY_START_DATE as month and day of start of academic year
// Returns a string in ISO format: YYYY-MM-DD
// 
function getAcademicStart()
{
	date_default_timezone_set('America/Phoenix');
	$today = date_create();
	$year = date_format($today, "Y");
	$ay = date_create($year . "-" . AY_START_DATE);
	// If it's not yet the start of the academic year, roll it back to the previous academic year
	if ($today < $ay) {
		$year--;
	}
	$ayStart = $year . "-" . AY_START_DATE;

	return $ayStart;

	// Get today's date (we only need month and day of month)
	// date_default_timezone_set('America/Phoenix');
	// $today = new DateTime();
	// $currentYear = $today->format('Y');
	// // echo $today->format('Y-m-d H:i:s') . "\r\n";

	// // // Create DateTime object from constant
	// $arr = explode('-', AY_START_DATE);
	// $startDtStr = "{$arr[0]}/{$arr[1]}/{$currentYear} 08:00:00";
	// $ay = date_create($startDtStr);
	// // echo "startDt: " . $startDt->format('Y-m-d H:i:s') . "\r\n";

	// // If it's not yet the start of the academic year, roll it back to the previous academic year
	// if($today < $ay) {
	// 	$year--;
	// 	$ayStr = $year . "-" . $ayStart;
	// }
	// // Create DateTime object from constant
	// $arr = explode('-', APPN_END_DATE);
	// $endDtStr = "{$arr[0]}/{$arr[1]}/{$currentYear} 23:59:59";
	// $endDt = date_create($endDtStr);
	// echo "endDt: " . $endDt->format('Y-m-d H:i:s') . "\r\n";

}

// For debug only
function nice_dump($x)
{
	echo '<pre>';
	var_export($x);
	echo '</pre>';
}
