<?php
require_once(__DIR__.'/../db/database-authentication.php');
require_once(__DIR__.'/../includes.php');


// Convert to ISO format because that's what DataTables likes. This includes time too, so strip out time info first
function convertDate($oldDate) {
	// Convert date object to timestamp
	$timestamp = strtotime($oldDate);	// Convert old date format to timestamp
	return date('Y-m-d', $timestamp);
}



// Get Date/Time object for current date using NAU's timezone
$timezone = date_default_timezone_set('America/Phoenix');
$today = date_create();
$year = date_format($today, "Y");
// Set month-day in string below to define the start of the academic year
// Date format needs to be YYYY-mm-dd so that's why there's an extra dash before the month
// $ay should be a date string, NOT a DateTime object!!!
// $ayStart = AY_START_DATE;
$ayStart = '07-01';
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

// Get applications from this year that have not been approved
// Order by OFFICE and then USER_ID:
$query = "SELECT USER_ID,USER_NAME,OFFICE,CAMPUS,DATE_APPLIED,DATE_APPROVED,DATE_DENIED,REASON_DENIED,DATE_ALMA_HOLD,DATE_ALMA_LOAN FROM LTSADMIN.LTL WHERE DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD') ORDER BY OFFICE DESC, USER_ID ASC";

$stid = oci_parse($conn, $query);
// TO_DATE in the DB query expects a string, not a DateTime object
oci_bind_by_name($stid, ':ay', $ayStr);
oci_execute($stid);

// Build an array of objects, not objects with arrays, which is what you get using oci_fetch_all()
// echo count($users) . "<br>";	// Watch out, this produces a 1 !!!
$index = 0;

$users = array();
// while(($row = oci_fetch_array($stid)) != false) {
while(($row = oci_fetch_assoc($stid)) != false) {
	$users[] = $row;
}
// echo '<pre>'; print_r($users); echo '</pre>';


// Convert the database keys to those used by the Javascript caller
$users = array_map(function($tag) {
    return array(
        'id' => $tag['USER_ID'],
        'name' => $tag['USER_NAME'],
        'office' => $tag['OFFICE'],
        'campus' => $tag['CAMPUS'],
        'applied' => $tag['DATE_APPLIED'],
        'approved' => $tag['DATE_APPROVED'],
        'denied' => $tag['DATE_DENIED'],
        'onhold' => $tag['DATE_ALMA_HOLD'],
        'loaned' => $tag['DATE_ALMA_LOAN'],
        'denyreason' => $tag['REASON_DENIED'],
    ); }, $users);

// Make sure dates are all in ISO format, as Oracle likes to store them differently, e.g.,
// Oracle stores as 15-AUG-25 instead of the ISO 2025-08-15
array_walk_recursive($users, function(&$value, $key) {
	// if value is a date, make sure it's in ISO format
	if(strtotime($value) != false) {
		$value = convertDate($value);
	}
});


// This no longer applies:
// $users[] = new stdClass creates an empty object in the array, which messes things up. 
// Make sure we remove everything if no rows were returned from database
// if( (count($users) <= 1) && (!isset($users[0]->id)) ) {
// 	$users = [];
// 	$users = (array) null;
// } 

$result = json_encode($users);

oci_close($conn);

echo $result;

?>