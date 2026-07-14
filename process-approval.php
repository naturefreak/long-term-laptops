<?php
    require_once 'db/database-authentication.php';
	require_once 'includes.php';


// Make sure user id and office are set before proceeding
$userId = (!empty($_GET['uid'])) ? $_GET['uid'] : '';
$email = (!empty($_GET['email'])) ? $_GET['email'] : '';
$office = (!empty($_GET['office'])) ? $_GET['office'] : '';
$campus = (!empty($_GET['campus'])) ? $_GET['campus'] : '';

// Get campus name from the campus code
$campusName = $campusLookup[$campus]; 

if($userId == '' || $office == '' || $campus == '') {
	$result = "ERROR,Error trying to process your approval.";
} else {
	// Add user email so we know where to send the approval notice if the office approves the request
	$result = processApproval($userId, $email, $office, $campus, $campusName, $dbUsername, $dbPassword, $dbDatabase);
}
echo $result;


// Use campus or campusName to determine which email to send it to, i.e.,
//	Campus		Campus Name			Email
//	flagstaff	Cline Library		Library.AskUs@nau.edu
//	northvalley	NAU North Valley	laptoploans@nau.edu (was Brandy Gilles when this program began)
//	yuma		NAU Yuma			laptoploans@nau.edu
function sendEmailToStaff($userId, $nameOfUser, $campus, $campusName) {
	//TODO: TESTING code for me 

	if($campus == "flagstaff") {
		//JACK TESTING: Send my applications to myself instead of to Ask Us desk (only for Flagstaff)
		if($userId == "jeh474") {
			$to = "Jack.Hallin@nau.edu";
		} else {
			$to = "Library.AskUs@nau.edu";
		}
		//END JACK TESTING

		$toSalutation = "Ask Us desk staff";
		$subject = 'Long-term Laptop approved for user ' . $userId;
		$remoteCircUtil = "<a href='https://library.nau.edu/ltl/circulation/remote.html'>Long-term Laptop Circulation Utility</a>";
	} else {
		$to = "laptoploans@nau.edu";
		$toSalutation = "Statewide IT Support Staff";
		// $subject = 'Cline Library Long-term Laptop approved for ' . $userId . ' at ' $campusName;
		$subject = "Cline Library Long-term Laptop approved for $userId at $campusName";
		$remoteCircUtil = "Cline Library Long-term Laptop Circulation Utility";
	}


	// $headers = 'From: Library.AskUs@nau.edu'       . "\r\n" .
    //         'Reply-To: Library.AskUs@nau.edu' . "\r\n" .
    //         'X-Mailer: PHP/' . phpversion() . "\r\n" .
	// 		'Content-Type: text/html; charset=utf-8' . "\r\n";
	$headers = 'From: Library.AskUs@nau.edu' . "\r\n";
	$headers .= 'Reply-To: Library.AskUs@nau.edu' . "\r\n";
	$headers .= 'X-Mailer: PHP/' . phpversion() . "\r\n";
	$headers .= 'MIME-Version: 1.0' . "\r\n";
	$headers .= 'Content-Type: text/html; charset=utf-8';
		

	//JACK: Change message to staff so it doesn't include the staff URL, because Statewide ITS includes this message in emails to students.
	$message = "
	<h2>Hi $toSalutation,</h2>
	<p>Please use the $remoteCircUtil to place a hold for the following user:</p>
	<ul><li>User ID: $userId</li><li>Name: $nameOfUser</li><li>Laptop pickup location: $campusName</li></ul>
	";
		
	$response = mail($to, $subject, $message, $headers);

	// HTML isn't working in the response to the caller, so just put it into a  string
	if($response) {
		// Change message based on which campus, e.g., Flagstaff = Ask Us desk, Yuma and North Valley something else
		if($campus == 'flagstaff') {
			$staffMsg = 'Cline Library Ask Us desk staff';
		} else {
			$staffMsg = 'NAU IT Support staff (on behalf of Cline Library)';
		}

		$respMsg = "SUCCESS,$staffMsg will begin processing a laptop for the following applicant:<br><br>\n";
		$respMsg .= "<ul><li>User ID: $userId</li><li>Name: $nameOfUser</li><li>Pickup Location: $campusName</li></ul>";
	} else {
		$err1 = error_get_last()['message'];
		$respMsg = "ERROR,$err1";
	}

	return $respMsg;
}

/******************************************************************************************************** */
function sendEmailToUser($userId, $email, $nameOfUser, $campus, $campusName) {
	$to = $email;
	//TESTING: To test without emailing users, comment line above and uncomment line below
	// $to = "Jack.Hallin@nau.edu";
	$toSalutation = $nameOfUser;

	$subject = 'Long-term Laptop approved for user ' . $userId;

	// $headers = 'From: Library.AskUs@nau.edu'       . "\r\n" .
	// 		'Reply-To: Library.AskUs@nau.edu' . "\r\n" .
	// 		'X-Mailer: PHP/' . phpversion() . "\r\n" .
	// 		'Content-Type: text/html; charset=utf-8' . "\r\n";
	$headers = 'From: Library.AskUs@nau.edu' . "\r\n";
	$headers .= 'Reply-To: Library.AskUs@nau.edu' . "\r\n";
	$headers .= 'X-Mailer: PHP/' . phpversion() . "\r\n";
	$headers .= 'MIME-Version: 1.0' . "\r\n";
	$headers .= 'Content-Type: text/html; charset=utf-8';

	if($campus != 'flagstaff') {
		// Tell user that ITS will send a message with instructions on how to pick up the laptop
		$message = "
		<h2>Hi $toSalutation,</h2>
		<p>Good news! You have been approved for a long term laptop loan.</p>
		<p>Please watch your NAU student email for a message from 'ITS ServiceNow' with information on how
		and when to pick up your laptop.</p>
		";
	} else {
		$message = "
		<h2>Hi $toSalutation,</h2>
		<p>Good news! You have been approved for a long term laptop loan. You may now go over to <a href='https://nau.edu/library'>Cline Library</a> 
		to pick up your long-term laptop loan (if applicable, please bring back any short-term laptop that you may have).</p>
		<p>Remember to bring your NAU ID and backpack or bag to carry the items.</p>
		<p>Once inside Cline, you will go to the Ask Us! Service Desk and present this email to staff who will check your laptop out to you.</p>
		<p>The laptop will be held for you for one week from the date of this email.  Laptops not picked up will be 
		returned and available for other students to request.  If you need a longer amount of time, 
		please <a href='https://nau.edu/library'>contact the Cline Library</a>.<p>
		<p>After you receive the laptop, you will go down the hall to the Student Technology Center desk for a final set up of your laptop. </p>
		";
	}

	// Send the message
	$response = mail($to, $subject, $message, $headers);
}


function processApproval($userId, $email, $office, $campus, $campusName, $dbUsername, $dbPassword, $dbDatabase) {
    // Select Production or Development database
	$conn = oci_connect($dbUsername, $dbPassword, $dbDatabase);
	if (!$conn) {
        $m = oci_error();
        $err = "process-approval.php" . $m['message'] . "<br>";
		echo $err;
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


	// Application has been approved. We're just looking for user's submit request in the DB so that we can add the approval date.
	// Make sure we're looking at the right request (for this academic year), as they might have applied in previous years too

	// Bind variables to avoid confusion of dealing with single quotes and variables in the SELECT statement.
	$query = "SELECT * FROM LTSADMIN.LTL WHERE USER_ID = :userid AND DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD')";

	$stid = oci_parse($conn, $query);
    oci_bind_by_name($stid, ':userid', $userId);
	// TO_DATE expects a string, not a DateTime object
    oci_bind_by_name($stid, ':ay', $ayStr);
	oci_execute($stid);
	// Each entry in array is a column in the DB
	$nrows = oci_fetch_all($stid, $output);

	// Look for a row with given userid
	if($nrows == 1) {
		// Check that the request hasn't already been approved
		$approvalDate = $output['DATE_APPROVED'][0];
		// echo "DATE_APPROVED: " . $approvalDate . "<br>\n";
		// echo "type: " . gettype($approvalDate) . "<br>\n";

		if(!isset($approvalDate) || (gettype($approvalDate) == "NULL")) {
			// Write approval date in DB for this user
			$uniqueId = $output['UNIQUE_ID'][0];
			$userName = $output['USER_NAME'][0];
			// echo "unique id: " . $uniqueId . "<br>\n";
			// echo "user name: " . $userName . "<br>\n";

			// Use current_timestamp to enter today's date as approval date
			// Bind variables to simplify use of variables.
			$query = "UPDATE LTSADMIN.LTL SET DATE_APPROVED = current_timestamp, OFFICE = :office WHERE UNIQUE_ID = :uniqueid";
			$stid = oci_parse($conn, $query);
		    oci_bind_by_name($stid, ':office', $office);
		    oci_bind_by_name($stid, ':uniqueid', $uniqueId);

			$queryResult = oci_execute($stid);
			// oci_execute returns true if successful, false if not, so make sure it returned true before continuing
			// echo "queryResult: " . $queryResult . "<br>\n";
			if($queryResult) {
				// Send email to Ask Us desk so that they can put the laptop on hold for the user
				$result = sendEmailToStaff($userId, $userName, $campus, $campusName);

				// Send email to applicant notifying them that they have been approved. TODO: Make sure $result includes success.
				// if(stripos($result, 'SUCCESS') !== false) {
				// 	sendEmailToUser($userId, $email, $userName, $campus, $campusName);
				// } else {
				// 	$result = "ERROR,Error sending email to staff<br>\n";
				// }
				
				// Skip the error check and just send the email
				sendEmailToUser($userId, $email, $userName, $campus, $campusName);
				
			} else {
				$result = "ERROR,Error updating database with date approved<br>\n";
			}
				
		} else {
			// This is in case the approving office hits the APPROVE button more than once

			// Convert date to a more traditional format before displaying it, e.g., 5/22/2024
			$dt1 = DateTime::createFromFormat('d-M-y', $approvalDate);
			$newDateString = $dt1->format('n/j/Y');

			$userId = $output['USER_ID'][0];
			$result = "ERROR,A request for the user " . $userId . " has already been approved.<br>\n";
			$result .= "It was approved on: " . $newDateString . "<br><br>\n";
			$result .= "Your student's request is being processed. No further action on your part is required.";
		}

	}
	
	// Error Conditions
	else if($nrows > 1) {
		$result = "ERROR, Sorry we cannot process your approval: more than 1 row was found for user " . $userId;
	} else if($nrows == 0) {
		$result = "ERROR,Sorry we cannot process your approval. No matches found for user " . $userId;
	}


    oci_close($conn);

	return $result;
}
?>
