<?php
//TODO: Be sure to turn these two off before going live
// ini_set("display_startup_errors", 1);
// ini_set("display_errors", 1);	// to screen

    require_once 'db/database-authentication.php';
	require_once 'includes.php';


	date_default_timezone_set('America/Phoenix');
	$today = new DateTime();
	$currentYear = $today->format('Y');
	// Create Date string and DateTime object from constant
	$arr = explode('-', AY_START_DATE);
	$ayStr = "{$currentYear}-{$arr[0]}-{$arr[1]}";
	$ayStart = date_create($ayStr);
	// If calendar year has incremented but we're still in previous academic year, set correct start date of academic year
	if($today < $ayStart) {
		$currentYear--;
		$ayStr = "{$currentYear}-{$arr[0]}-{$arr[1]}";
	}



	// Select Production or Development database
	$conn = oci_connect($dbUsername, $dbPassword, $dbDatabase);
	if (!$conn) {
		$m = oci_error();
		$err = "get-user-offices.php" . $m['message'] . "<br>";
		$result = "ERROR, We were unable to access the database, " . $err;
		echo $result;
		exit;
	} 

	// Look for a row with given userid
	$userId = $_GET['uid'];

	$query = "SELECT ALL_OFFICES, UNAVAILABLE FROM LTSADMIN.LTL WHERE USER_ID = :userid AND DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD')";
	$stid = oci_parse($conn, $query);
	oci_bind_by_name($stid, ':userid', $userId);
	oci_bind_by_name($stid, ':ay', $ayStr);
	oci_execute($stid);
	$nrows = oci_fetch_all($stid, $output);
	// Each entry in array is a column in the DB
	if($nrows == 1) {
		// There should only be 1 match for this academic year. If so, get the approving office
		//CHANGED: Only get possible offices
		// $office = $output['OFFICE'][0];
		// There should only be 1 match for this academic year. If so, get all the possible offices this user qualifies for
		$allOffices = $output['ALL_OFFICES'][0];
		$unavailOffices = empty($output['UNAVAILABLE'][0]) ? '' : $output['UNAVAILABLE'][0]; 
		$result = "SUCCESS,ALL_OFFICES," . $allOffices . ",UNAVAILABLE," . $unavailOffices;
	}
	// Error Conditions
	else if($nrows > 1) {
		$result = "ERROR, Sorry we cannot process your approval: more than 1 row was found for user " . $userId;
	} else if($nrows == 0) {
		$result = "ERROR, Sorry we cannot process your approval: No matches found for user " . $userId;
	}

	// Return result of call
	echo json_encode($result);

?>