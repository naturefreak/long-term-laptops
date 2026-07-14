<?php
require_once(__DIR__.'/../db/database-authentication.php');
require_once(__DIR__.'/../includes.php');

// Gets database entries for this period of time. As of 2026, periods were:
//		Summer
//		Academic Year - Fall through Spring
//
// Define the lending period start and end dates as strings below


// Add new long-term laptop lending periods to the end of this list as they occur
function getPeriod($today) {
	$periods = [
		["start" => "2025-08-05", "end" => "2026-05-10", "name" => "AY 26"],
		["start" => "2026-05-11", "end" => "2026-08-04", "name" => "Summer 26"],
		["start" => "2026-08-15", "end" => "2027-05-06", "name" => "AY 27"],
		["start" => "2027-05-11", "end" => "2027-08-04", "name" => "Summer 27"],
	];

	foreach($periods as $period) {
		$startDate = date_create($period["start"]);
		// echo "start date: " . date_format($startDate, "Y-m-d") . "<br>";
		$endDate = date_create($period["end"]);
		// echo "end date: " . date_format($endDate, "Y-m-d") . "<br>";
		if($today >= $startDate && $today <= $endDate) {
			return $period;
		}
	}
}

// Convert to ISO format because that's what DataTables likes. This includes time too, so strip out time info first
function convertDate($oldDate) {
	// Convert date object to timestamp
	$timestamp = strtotime($oldDate);	// Convert old date format to timestamp
	return date('Y-m-d', $timestamp);
}

// Get Date/Time object for current date using NAU's timezone
$timezone = date_default_timezone_set('America/Phoenix');
// For testing, you could force a date to test what might happen
// $today = date_create("2026-05-11");
$today = date_create();
$year = date_format($today, "Y");

// Determine which period we're in (returns start, end, and period name)
$period = getPeriod($today);
// print_r($period) . "<br>";
$start = $period["start"];
$end = $period["end"];
$period = $period["name"];

// Make sure we're looking at the right request (for this academic period), as they might have applied in previous years too
// Set date for query to search after the first day of current Academic period, because we're only looking for 
// this year's or term's requests. For example, there may be a summer-only period.
// Bind variables to avoid confusion of dealing with single quotes and variables in the SELECT statement.
$conn = oci_connect($dbUsername, $dbPassword, $dbDatabase);
if (!$conn) {
    $m = oci_error();
    $err = "get-db-this-year.php" . $m['message'] . "<br>";
	echo $err;
    exit;
} 

// Get applications from this year that have not been approved
// Order by OFFICE and then USER_ID:
// $query = "SELECT USER_ID,USER_NAME,OFFICE,CAMPUS,DATE_APPLIED,DATE_APPROVED,DATE_DENIED,REASON_DENIED,DATE_ALMA_HOLD,DATE_ALMA_LOAN FROM LTSADMIN.LTL WHERE DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD') ORDER BY OFFICE DESC, USER_ID ASC";
$query = "SELECT USER_ID,USER_NAME,CAMPUS,DATE_ALMA_LOAN,DATE_ALMA_RETURN FROM LTSADMIN.LTL WHERE DATE_ALMA_LOAN >= TO_DATE(:ay, 'YYYY-MM-DD') ORDER BY DATE_ALMA_LOAN DESC";

$stid = oci_parse($conn, $query);
// TO_DATE in the DB query expects a string, not a DateTime object
oci_bind_by_name($stid, ':ay', $start);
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
        'campus' => $tag['CAMPUS'],
        'loaned' => $tag['DATE_ALMA_LOAN'],
        'returned' => $tag['DATE_ALMA_RETURN'],
    ); }, $users);

// Make sure dates are all in ISO format, as Oracle likes to store them differently, e.g.,
// Oracle stores as 15-AUG-25 instead of the ISO 2025-08-15
array_walk_recursive($users, function(&$value, $key) {
	// if value is a date, make sure it's in ISO format
	if(strtotime($value) != false) {
		$value = convertDate($value);
	}
});

$result = json_encode($users);

oci_close($conn);

echo $result;

?>