<?php
	// Update the already existing row for a student with the date their request was denied and the reason.
    require_once 'db/database-authentication.php';
	require_once 'includes.php';


	// Set string to date that is start of current academic year
	// Use date("Y"), date("m"), date("d") to get year, month, and day, then construct a string for start of academic year
	// Use the following ISO format: $ayStr = '2024-07-01';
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
        $err = "db-update-no-laptops-at-office.php" . $m['message'] . "<br>";
		echo $err;
        exit;
    } 
        
    $userId = (!empty($_POST['userid'])) ? $_POST['userid'] : '';
    $office = (!empty($_POST['office'])) ? $_POST['office'] : '';

	// Note: Column in database holds max of 60 chars, as of 7/22/2024, so string cannot exceed this length!
	$reason = "No laptops remaining for $office";

	// Update existing row with DATE and REASON DENIED. TO_DATE() expects a string, not a Date/Time object
	// $query = "UPDATE LTSADMIN.LTL SET REASON_DENIED = :reason WHERE USER_ID = :userid AND DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD')";

	// Add office to UNAVAILABLE column. How to just append it to cell contents instead of overwriting? Need to read, modify, write???
	$query = "UPDATE LTSADMIN.LTL SET REASON_DENIED = :reason, DATE_DENIED = current_timestamp, UNAVAILABLE = :office WHERE USER_ID = :userid AND DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD')";
	$sqlUpdateRow = oci_parse($conn, $query);

	// If we bind these, it will use the bind variables instead of PHP variables, e.g., :userid instead of $userId
	oci_bind_by_name($sqlUpdateRow, ':userid', $userId);
	oci_bind_by_name($sqlUpdateRow, ':office', $office);
	oci_bind_by_name($sqlUpdateRow, ':reason', $reason);
	oci_bind_by_name($sqlUpdateRow, ':ay', $ayStr);
	if(oci_execute($sqlUpdateRow, OCI_COMMIT_ON_SUCCESS)) {
		$num = oci_num_rows($sqlUpdateRow);
		if($num == 0) {
			echo "FAIL, Unable to update request in database for user " . $userId;
		} else {
			echo "SUCCESS, Request updated to indicate why it could not be fulfilled for user " . $userId;
		}
	} else {
		echo "FAIL, Error updating row in database for user " . $userId;
	}
	oci_close($conn);

?>