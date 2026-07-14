<?php
    // error_reporting(E_ALL);

	//TODO: Be sure to turn these two off before going live
	// ini_set("display_startup_errors", 1);
	// ini_set("display_errors", 1);	// to screen

    require_once 'db/database-authentication.php';
	require_once 'includes.php';

	// define('AY_START_DATE', '7/1');		// Start of academic year, more or less
    
	// Set string to date that is start of current academic year
	// Use date("Y"), date("m"), date("d") to get year, month, and day, then construct a string for start of academic year
	// Use the following ISO format: $ayStr = '2024-07-01';
	date_default_timezone_set('America/Phoenix');
	$today = new DateTime();
	// $today = new DateTime("7/2/2024");	// Hardcode if TESTING
	$currentYear = $today->format('Y');

	// // Create Date string and DateTime object from constant
	$arr = explode('-', AY_START_DATE);
	$ayStr = "{$currentYear}-{$arr[0]}-{$arr[1]}";
	$ayStart = date_create($ayStr);
	// echo $ayStart->format('Y-m-d H:i:s'); 	// For testing only

	// If calendar year has incremented but we're still in previous academic year, set correct start date of academic year
	if($today < $ayStart) {
		$currentYear--;
		$ayStr = "{$currentYear}-{$arr[0]}-{$arr[1]}";
	}


    // Select Production or Development database
	$conn = oci_connect($dbUsername, $dbPassword, $dbDatabase);
	if (!$conn) {
        $m = oci_error();
        $err = "is_user_in_db.php" . $m['message'] . "<br>";
		echo $err;
        exit;
    } 
        
    $userId = (!empty($_GET['userid'])) ? $_GET['userid'] : '';
	// echo "userId: ${userId} <br>";
    
	// DATE_APPLIED in Oracle is of data type 'DATE', so SELECT statement needs a DATE object. 
	// That can be done using TO_DATE() function in select statement.

	// Add check for current year. If user applied last year, they can still apply again the next year

	// Bind the variable so it can be used in the SELECT statement. This is valid:
	$query = "SELECT * FROM LTSADMIN.LTL WHERE USER_ID = :userid AND DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD')";

	$stid = oci_parse($conn, $query);
    oci_bind_by_name($stid, ':userid', $userId);
    oci_bind_by_name($stid, ':ay', $ayStr);
	oci_execute($stid);
	$nrows = oci_fetch_all($stid, $output);
	if($nrows > 0) {
		echo "TRUE, User ID already has a request for this academic year";
	} else {
		echo "FALSE, No request has been placed yet for this user";
	}    
	oci_close($conn);
?>