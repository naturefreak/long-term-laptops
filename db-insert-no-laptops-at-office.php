<?php
    require_once 'db/database-authentication.php';
	// require_once 'includes.php';


    // Select Production or Development database
	$conn = oci_connect($dbUsername, $dbPassword, $dbDatabase);
	if (!$conn) {
        $m = oci_error();
        $err = "db-insert-no-laptops-at-office.php" . $m['message'] . "<br>";
		echo $err;
        exit;
    } 
        
    $userId = (!empty($_POST['userid'])) ? $_POST['userid'] : '';
    $name = (!empty($_POST['name'])) ? $_POST['name'] : '';
    $email = (!empty($_POST['email'])) ? $_POST['email'] : '';
    $office = (!empty($_POST['office'])) ? $_POST['office'] : '';
    $justification = (!empty($_POST['justification'])) ? $_POST['justification'] : '';
    $campus = (!empty($_POST['campus'])) ? $_POST['campus'] : '';

	// Comma-separated lists of values:
	$allOffices = (!empty($_POST['alloffices'])) ? $_POST['alloffices'] : '';
	$unavailable = (!empty($_POST['unavailable'])) ? $_POST['unavailable'] : '';

	// Note: Column in database holds max of 60 chars, as of 7/22/2024, so string cannot exceed this length!
	// $reason = 'No laptops remaining for ' . $allOffices;
	$reason = 'No laptops remaining for ' . $office;

	// TO_DATE() expects a string, not a Date/Time object
	// We don't need to explicitly use a database sequence for generating the UNIQUE_ID, because we defined it when we created the table
	$query = "INSERT INTO LTSADMIN.LTL (USER_ID,USER_NAME,USER_EMAIL,OFFICE,JUSTIFICATION,DATE_APPLIED,DATE_DENIED,REASON_DENIED,ALL_OFFICES,UNAVAILABLE,CAMPUS) 
	VALUES(:userid,:username,:email,:office,:justification,current_timestamp,current_timestamp,:reason,:alloffices,:unavailable,:campus) 
	RETURNING UNIQUE_ID INTO :record_id";


	$sqlAddRow = oci_parse($conn, $query);
	
	// If we bind these, the INSERT VALUES should use the bind variables instead of PHP variables, e.g., :userid instead of $userId
	oci_bind_by_name($sqlAddRow, ':userid', $userId);
	oci_bind_by_name($sqlAddRow, ':username', $name);
	oci_bind_by_name($sqlAddRow, ':email', $email);
	oci_bind_by_name($sqlAddRow, ':office', $office);
	oci_bind_by_name($sqlAddRow, ':justification', $justification);
	oci_bind_by_name($sqlAddRow, ':campus', $campus);
	oci_bind_by_name($sqlAddRow, ':alloffices', $allOffices);
	oci_bind_by_name($sqlAddRow, ':unavailable', $unavailable);
	oci_bind_by_name($sqlAddRow, ':reason', $reason);
	oci_bind_by_name($sqlAddRow,':record_id',$uniqueId, -1, SQLT_INT);
	if(oci_execute($sqlAddRow, OCI_COMMIT_ON_SUCCESS)) {
		$num = oci_num_rows($sqlAddRow);
		if($num == 0) {
			$result = "FAIL, Unable to save request into database for user " . $userId;
		} else {
			$result = "SUCCESS, Unsuccessful request entered into database for user " . $userId;
		}
	} else {
		$result = "FAIL, Error inserting row into database for user " . $userId;
	}
	// echo $result;
	echo json_encode($result);

	oci_close($conn);

?>