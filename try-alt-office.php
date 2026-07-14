<?php
    require_once 'db/database-authentication.php';
	require_once 'includes.php';

        
    $userId = (!empty($_POST['userid'])) ? $_POST['userid'] : '';
    $office = (!empty($_POST['office'])) ? $_POST['office'] : '';
    $officeRemaining = (!empty($_POST['officeremaining'])) ? $_POST['officeremaining'] : '';
	// This is a comma-separated list of values
	$unavailable = (!empty($_POST['unavailable'])) ? $_POST['unavailable'] : '';

	$result = tryAltOffice($userId, $office, $officeRemaining, $unavailable, $dbUsername, $dbPassword, $dbDatabase);

	// JSON-encode the result since it contains an array
	echo json_encode($result);



// Update existing row with new OFFICE and UNAVAILABLE offices. TO_DATE() expects a string, not a Date/Time object
// This should also send an email to the new office with all of the necessary student info
function tryAltOffice($userId, $office, $officeRemaining, $unavailable, $dbUsername, $dbPassword, $dbDatabase) {
	date_default_timezone_set('America/Phoenix');
	$today = new DateTime();
	$currentYear = $today->format('Y');
	// Create Date string and DateTime object from constant
	$arr = explode('-', AY_START_DATE);
	$ayStr = "{$currentYear}-{$arr[0]}-{$arr[1]}";
	// $ayStr = $currentYear.'-'.$arr[0].'-'.$arr[1];
	$ayStart = date_create($ayStr);
	// If calendar year has incremented but we're still in previous academic year, set correct start date of academic year
	if($today < $ayStart) {
		$currentYear--;
		$ayStr = "{$currentYear}-{$arr[0]}-{$arr[1]}";
		// $ayStr = $currentYear.'-'.$arr[0].'-'.$arr[1];
	}

	$conn = oci_connect($dbUsername, $dbPassword, $dbDatabase);
	if (!$conn) {
        $m = oci_error();
        $err = "try-alt-office.php" . $m['message'] . "<br>";
		echo $err;
        exit;
    } 


	//TODO: Get row first, so we have all the user info for emailing, update the relevant info, then write the row back
	$query = "SELECT * FROM LTSADMIN.LTL WHERE USER_ID = :userid AND DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD')";

	$stid = oci_parse($conn, $query);
    oci_bind_by_name($stid, ':userid', $userId);
	// TO_DATE expects a string, not a DateTime object
    oci_bind_by_name($stid, ':ay', $ayStr);
	oci_execute($stid);
	// Each entry in array is a column in the DB
	$nrows = oci_fetch_all($stid, $output);

	// There will be only one row for a user for a given year. 
	// Get their parameters so we can send a complete email to alternate office for approval.
	if($nrows == 1) {
		$uniqueId = $output['UNIQUE_ID'][0];
		$userName = $output['USER_NAME'][0];
		$userEmail = $output['USER_EMAIL'][0];
		$campus = $output['CAMPUS'][0];
		$justification = $output['JUSTIFICATION'][0];
		$allOffices = $output['ALL_OFFICES'][0];
		// echo "office: " . $office . "<br>\n";
		// echo "unavailable: " . $unavailable . "<br>\n";
		// echo "unique id: " . $uniqueId . "<br>\n";
		// echo "user name: " . $userName . "<br>\n";
		// echo "user email: " . $userEmail . "<br>\n";
		// echo "campus: " . $campus . "<br>\n";
		// echo "justificaiton: " . $justification . "<br>\n";
		// echo "allOffices: " . $allOffices . "<br>\n";

		// Bind variables to simplify use of variables.
		$query = "UPDATE LTSADMIN.LTL SET OFFICE = :office, UNAVAILABLE = :unavailable WHERE UNIQUE_ID = :uniqueid";
		$stid = oci_parse($conn, $query);
	    oci_bind_by_name($stid, ':office', $office);
	    oci_bind_by_name($stid, ':unavailable', $unavailable);
	    oci_bind_by_name($stid, ':uniqueid', $uniqueId);

		// $queryResult = oci_execute($stid);
		// oci_execute returns true if successful, false if not, so make sure it returned true before continuing
		// echo "queryResult: " . $queryResult . "<br>\n";
		if(oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
			$num = oci_num_rows($stid);
			if($num == 0) {
				$result = "FAIL, Unable to update request in database for user " . $userId;
			} else {
				// Update was successful, return parameters necessary for JS code to send an email to new office
				$result = [
					"result"=>"SUCCESS",
					"userid"=>$userId,
					"username"=>$userName,
					"useremail"=>$userEmail,
					"office"=>$office,
					"campus"=>$campus,
					"justification"=>$justification,
					"officerem"=>$officeRemaining
				];
			}
		} else {
			$result = ["result"=>"FAIL", "reason"=>"Error updating row in database for user " . $userId];
		}
				
	} else {
		$result = ["result"=>"FAIL", "reason"=>"Could not find row in database for user " . $userId];
	}

	oci_close($conn);

	return $result;

} // END function

?>