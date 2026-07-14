<?php
// Determine if this user has an approval in the database, and if so, return SUCCESS
function get_approval_office($userId) {

	include '../db/database-authentication.php';
	include '../includes.php';

	$conn = oci_connect($dbUsername, $dbPassword, $dbDatabase);
	if (!$conn) {
		$m = oci_error();
		$err = "get_approval_office.php" . $m['message'] . "<br>";
		echo $err;
		$result = "FAIL,We were unable to access the database";
		return $result;
		exit;
	} 

	$today = new DateTime();
	// $today = new DateTime("7/31/2024");	// Hardcode if TESTING
	$currentYear = $today->format('Y');
	//TODO: Use the same start date constant as that used in remote-utils.php
	$ayStart = "${currentYear}-07-01";
	// $ayStart = "${currentYear}-04-15";			// Hardcode for TESTING: Note SYSDATE can't be manipulated.

	// Look for a row with given userid

	// Check for DATE_APPROVED, which should be >= DATE_APPLIED
	// Make sure variable references are surrounded by single quotes when building the string

	// Added check that submission date was in the current academic year
	// $query = "SELECT * FROM LTSADMIN.LTL WHERE USER_ID = '" . $userId . "' AND DATE_APPROVED >= DATE_APPLIED";
	$query = "SELECT * FROM LTSADMIN.LTL WHERE USER_ID = '" . $userId . "' AND DATE_APPROVED >= DATE_APPLIED AND DATE_APPLIED >= DATE '" . $ayStart . "'";

	// echo "query: " . $query . "<br>\n";
	$stid = oci_parse($conn, $query);
	oci_execute($stid);
	$nrows = oci_fetch_all($stid, $output);
	// Each entry in array is a column in the DB
	// echo "nrows: " . $nrows . "<br>\n";

	if($nrows == 1) {
		// There should only be 1 match for this academic year. If so, get the approving office
		$office = $output['OFFICE'][0];
		$result = "SUCCESS," . $office;
	}
	// Error Conditions
	else if($nrows > 1) {
		$result = "FAIL,Sorry we cannot process your approval: more than 1 entry was found for user " . $userId;
	} else if($nrows == 0) {
		$result = "FAIL,Sorry we cannot process your approval: Approval not found for user {$userId}";
	}

	// Return result of call
	return $result;

}


?>