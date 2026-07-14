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


// Get applications from this year that have not been approved
$query = "SELECT USER_ID,USER_NAME,OFFICE,CAMPUS,DATE_APPLIED FROM LTSADMIN.LTL WHERE DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD') AND DATE_APPROVED IS NULL AND DATE_DENIED IS NULL";

$stid = oci_parse($conn, $query);
// TO_DATE in the DB query expects a string, not a DateTime object
oci_bind_by_name($stid, ':ay', $ayStr);
oci_execute($stid);

// Build an array of objects, not objects with arrays, which is what you get using oci_fetch_all()
$users[] = new stdClass;
// echo count($users) . "<br>";	// Watch out, this produces a 1 !!!
$index = 0;

// Convert values with valid dates to a more readable format
while(($row = oci_fetch_array($stid, OCI_ASSOC)) != false) {
	$users[$index]->id = $row['USER_ID'];
	$users[$index]->name = $row['USER_NAME'];
	$users[$index]->office = $row['OFFICE'];
	$users[$index]->campus = $row['CAMPUS'];
	$users[$index]->applied = isset($row['DATE_APPLIED']) ? convertDate($row['DATE_APPLIED']) : $row['DATE_APPLIED'];
	$users[$index]->approved = isset($row['DATE_APPROVED']) ? convertDate($row['DATE_APPROVED']) : $row['DATE_APPROVED'];
	$users[$index]->denied = isset($row['DATE_DENIED']) ? convertDate($row['DATE_DENIED']) : $row['DATE_DENIED'];
	$users[$index]->onhold = isset($row['DATE_ALMA_HOLD']) ? convertDate($row['DATE_ALMA_HOLD']) : $row['DATE_ALMA_HOLD'];
	$users[$index]->loaned = isset($row['DATE_ALMA_LOAN']) ? convertDate($row['DATE_ALMA_LOAN']) : $row['DATE_ALMA_LOAN'];
	$users[$index]->denyreason = $row['REASON_DENIED'];

	$index++;
}

// $users[] = new stdClass creates an empty object in the array, which messes things up. 
// Make sure we remove everything if no rows were returned from database
if( (count($users) <= 1) && (!isset($users[0]->id)) ) {
	$users = [];
	$users = (array) null;
} 

// $result = json_encode($users);
// Return data the way DataTables wants it
$dataTablesArray = array(
			"draw"            => isset ( $_REQUEST['draw'] ) ? intval( $_REQUEST['draw'] ) : 0,
			"recordsTotal"    => intval( count($users) ),
			"recordsFiltered" => intval( count($users) ),
			"data"            => $users
		);

echo json_encode($dataTablesArray);




oci_close($conn);

echo $result;

?>