<?php
require_once "includes.php";


$id = $_POST['userid'];
$name = $_POST['username'];
$campus = $_POST['campus'];	


/******************************************************************************************************** */
$email = $_POST['useremail'];
//TESTING, FOR TESTING ONLY! Comment out line above and uncomment line below
// $email ='Jack.Hallin@nau.edu';

$to = $email;

$subject = "We've received your request for a Long-term Laptop from Cline Library";

// Email readers strip out CSS styling, so try an image instead for the button!

// Convert campus code to text version
$campusName = $campusLookup[$campus];

$flagstaffOption = "";
if($campus == "flagstaff") {
	$flagstaffOption = "<p>In the meantime, please visit Cline Library's <a href='https://nau.edu/library/laptops-equipment/'>Laptops and Equipment page</a> to view options for short-term laptop loans. </p>";
}


$message = "
<html>
<head>
<title>Long-term Laptop request from Cline Library</title>
</head>
<body>
<p>We have received your application for a long term laptop and it has been forwarded to the approving department. 
Please allow five (5) business days for the department to review your application and respond with a decision.</p>
$flagstaffOption
<ul>
<li>Applicant's name: <strong>$name</strong></li>
<li>NAU user id: $id</li>
<li>NAU user email: $email</li>
<li>Pickup location: $campusName</li>
</ul>
</body>
</html>
";


// Changed these to a common email address
$headers = 'From: Library.AskUs@nau.edu'       . "\r\n" .
            'Reply-To: Library.AskUs@nau.edu' . "\r\n" .
            'X-Mailer: PHP/' . phpversion() . "\r\n" .
			'Content-Type: text/html; charset=utf-8' . "\r\n";
		
$response = mail($to, $subject, $message, $headers);

if($response) {
	echo "SUCCESS";
} else {
	echo "ERROR," . error_get_last()['message'];
}

?>