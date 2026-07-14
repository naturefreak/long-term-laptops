<?php
require_once "includes.php";

// Send an email to the appropriate approving office for the long-term laptop program

// Set a default email if there isn't an appropriate office
$to = "Jack.Hallin@nau.edu";

// Keep these up to date. These determine who receives student requests for a laptop
// You may enter more than one email address per office, separating them with a comma
$officeEmails = array(
	"cie"=> "Dylan.Rust@nau.edu",
	"oiss"=> "Sharon.Doctor@nau.edu",
	"imq"=> "Destinee.King@nau.edu",
	"fgen"=> "Hilda.Ladner@nau.edu, Vidal.Mendoza@nau.edu",
	"dos"=> "Shannon.Clark@nau.edu"
);
// Abbreviations and full names of offices
$officeNames = array(
	"cie"=> "Center for International Education",
	"oiss"=> "Office of Indigenous Student Success",
	"imq"=> "Office of Inclusion",
	"fgen"=> "First Generation Programs",
	"dos"=> "Dean of Students CARE"
);

// Get the parameters that were passed in
$office = $_POST['office'];
$id = $_POST['userid'];
$name = $_POST['username'];
$campus = $_POST['campus'];	
$email = $_POST['useremail'];
$justification = $_POST['justification'];
$officeRemaining = $_POST['officerem'];
// $remaining = $_POST['allotment'];
// $campusRemaining = $_POST['campusrem'];

$to = $officeEmails[$office];

//JACK TESTING: Test using me as applicant, so don't send approval to office; send it to me instead
if($id == "jeh474") {
	$to = "Jack.Hallin@nau.edu";
}
//END JACK TESTING

// Include approving office name in subject of email:
$subject = "Long-term Laptop Request from Cline Library for $officeNames[$office]";

// Add user's email to parameters sent so that we know where to send the approval email if the office approves the request:
$url = "https://library.nau.edu/ltl/approval.html?uid=$id&email=$email&office=$office&campus=$campus";

// Is the URL failing to be constructed properly using variables? Try using {$var} instead?
// $url = "https://library.nau.edu/ltl/approval.html?uid={$id}&email={$email}&office={$office}&campus={$campus}";

// Email readers strip out CSS styling, so try an image instead for the button!

// Convert campus code to plain text version
$campusName = $campusLookup[$campus];

$message = "
<html>
<head>
<title>Long-term Laptop request from Cline Library</title>
</head>
<body>
<p>This message was sent in response to an application for a Cline Library long-term laptop.</p>
<p>Office to which student is applying: $officeNames[$office]</p>
<ul>
<li>Applicant's name: <strong>$name</strong></li>
<li>NAU user id: $id</li>
<li>NAU user email: $email</li>
<li>Pickup location: $campusName</li>
<li>Justification: $justification</li>
</ul>
<p>At the time of this email, there were $officeRemaining laptops remaining statewide for your office, $officeNames[$office].</p>
<p>If you would like to offer this user a laptop, click the Approve link below. </p>
<table>
<tr>
<td>
<a href=$url><img src='https://library.nau.edu/images/icons/approve_btn_300x100.png' alt='Approve Button'></a>
</td>
</tr>
</table>
</body>
</html>
";

// cc and bcc don't work. Spam filters might be filtering them.
$headers = 'From: Library.AskUs@nau.edu' . "\r\n";
$headers .= 'Reply-To: Library.AskUs@nau.edu' . "\r\n";
$headers .= 'X-Mailer: PHP/' . phpversion() . "\r\n";
$headers .= 'MIME-Version: 1.0' . "\r\n";
$headers .= 'Content-Type: text/html; charset=utf-8';

$response = mail($to, $subject, $message, $headers);

if($response) {
	echo "SUCCESS";
} else {
	echo "ERROR," . error_get_last()['message'];
}

?>