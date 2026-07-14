<?php
require_once(__DIR__.'/../db/database-authentication.php');
require_once(__DIR__.'/../includes.php');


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

// Make sure we're looking at the right request (for this academic year), as they might have applied in previous years too
// Set date for query to search after the first day of current Academic Year, because we're only looking for 
// this year's requests.
// Bind variables to avoid confusion of dealing with single quotes and variables in the SELECT statement.
// Select Production or Development database
$conn = oci_connect($dbUsername, $dbPassword, $dbDatabase);
if (!$conn) {
    $m = oci_error();
    $err = "get-db-this-year.php" . $m['message'] . "<br>";
	echo $err;
    exit;
} 


// Get applications from this year that have not yet been approved
// Sort by OFFICE in reverse alphabetical order, to push CIE applications to the bottom
$query = "SELECT USER_ID,USER_NAME,OFFICE,CAMPUS,DATE_APPLIED,DATE_APPROVED,DATE_DENIED,REASON_DENIED FROM LTSADMIN.LTL WHERE DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD') AND DATE_APPROVED IS NULL ORDER BY OFFICE DESC";

$stid = oci_parse($conn, $query);
// TO_DATE in the DB query expects a string, not a DateTime object
oci_bind_by_name($stid, ':ay', $ayStr);
oci_execute($stid);

// Build an array of objects, not objects with arrays, which is what you get using oci_fetch_all()
$users[] = new stdClass;
// echo count($users) . "<br>";	// Watch out, this produces a 1 !!!
$index = 0;
while(($row = oci_fetch_array($stid, OCI_ASSOC)) != false) {
	$users[$index]->id = $row['USER_ID'];
	$users[$index]->name = $row['USER_NAME'];
	$users[$index]->office = $row['OFFICE'];
	$users[$index]->campus = $row['CAMPUS'];
	$users[$index]->applied = $row['DATE_APPLIED'];
	$users[$index]->approved = $row['DATE_APPROVED'];
	$users[$index]->denied = $row['DATE_DENIED'];
	$users[$index]->denyreason = $row['REASON_DENIED'];
	// $users[$index]->onhold = $row['DATE_ALMA_HOLD'];
	// $users[$index]->loaned = $row['DATE_ALMA_LOAN'];

	$index++;
}

// $users[] = new stdClass creates an empty object in the array, which messes things up. 
// Make sure we remove everything if no rows were returned from database
if( (count($users) <= 1) && (!isset($users[0]->id)) ) {
	$users = [];
	$users = (array) null;
} 

$result = json_encode($users);

oci_close($conn);

echo $result;
?>