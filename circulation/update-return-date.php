<?php
require 'includes.php';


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
// function updateReturnDate($date, $userId) {	

$date = 'today';
$userId = 'jeh474';

	// include '../db/database-authentication.php';
	include '../db/database-authentication-dev.php';

	$conn = oci_connect($dbUsername, $dbPassword, $dbDatabase);
	if (!$conn) {
		$m = oci_error();
		$err = "updateReturnDate " . $m['message'] . "<br>";
		echo $err;
		$result = "FAIL,We were unable to access the database";
		return $result;
		exit;
	} 

	// Get Date/Time object for current date using NAU's timezone
	$timezone = date_default_timezone_set('America/Phoenix');
	$today = date_create();
	$year = date_format($today, "Y");
	// Set month-day in string below to define the start of the academic year
	// Date format needs to be YYYY-mm-dd so that's why there's an extra dash before the month
	// $ay should be a date string, NOT a DateTime object!!!
	$ayStart = AY_START_DATE;
	$ayStr = $year . "-" . $ayStart;
	$ay = date_create($ayStr);
	// If it's not yet the start of the academic year, roll it back to the previous academic year
	if($today < $ay) {
		$year--;
		$ayStr = $year . "-" . $ayStart;
	}

	// Look for a row with given userid according to the following criteria, then update the ALMA loan date with the appropriate value
	// Check that application date was in the current academic year
	switch(strtolower($date)) {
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
	// oci_execute($stid);
	// oci_fetch_all doesn't appear to return the number of rows on UPDATE queries, so don't check for it
	// $nrows = oci_fetch_all($stid, $output);
	//TODO: You might be able to check $output, though (each entry in array would be a column in the DB)
	// oci_fetch_all($stid, $output);
	// $result = "SUCCESS,We successfully updated return date for one row in database for user {$userId}";

	// We don't need to fetch anything. Just check for a true condition, which is returned if it executes correctly
	if(oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
		$result = "SUCCESS,We successfully updated return date in database for user {$userId}";
	} else {
		$result = "FAIL,Unable to update return date in database for user {$userId}";
	}

	// return $result;
	echo $result;

// } // END updateReturnDate


?>
