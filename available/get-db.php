<?php
require_once(__DIR__.'/../db/database-authentication.php');
require_once(__DIR__.'/../includes.php');


// What the request would look like if a user clicked on a column to order results:
//https://library.nau.edu/ltl/available/get-db.php?table=notloaned&draw=2&columns%5B0%5D%5Bdata%5D=id&columns%5B0%5D%5Bname%5D=&columns%5B0%5D%5Bsearchable%5D=true&columns%5B0%5D%5Borderable%5D=true&columns%5B0%5D%5Bsearch%5D%5Bvalue%5D=&columns%5B0%5D%5Bsearch%5D%5Bregex%5D=false&columns%5B1%5D%5Bdata%5D=name&columns%5B1%5D%5Bname%5D=&columns%5B1%5D%5Bsearchable%5D=true&columns%5B1%5D%5Borderable%5D=true&columns%5B1%5D%5Bsearch%5D%5Bvalue%5D=&columns%5B1%5D%5Bsearch%5D%5Bregex%5D=false&columns%5B2%5D%5Bdata%5D=office&columns%5B2%5D%5Bname%5D=&columns%5B2%5D%5Bsearchable%5D=true&columns%5B2%5D%5Borderable%5D=true&columns%5B2%5D%5Bsearch%5D%5Bvalue%5D=&columns%5B2%5D%5Bsearch%5D%5Bregex%5D=false&columns%5B3%5D%5Bdata%5D=campus&columns%5B3%5D%5Bname%5D=&columns%5B3%5D%5Bsearchable%5D=true&columns%5B3%5D%5Borderable%5D=true&columns%5B3%5D%5Bsearch%5D%5Bvalue%5D=&columns%5B3%5D%5Bsearch%5D%5Bregex%5D=false&columns%5B4%5D%5Bdata%5D=applied&columns%5B4%5D%5Bname%5D=&columns%5B4%5D%5Bsearchable%5D=true&columns%5B4%5D%5Borderable%5D=true&columns%5B4%5D%5Bsearch%5D%5Bvalue%5D=&columns%5B4%5D%5Bsearch%5D%5Bregex%5D=false&columns%5B5%5D%5Bdata%5D=approved&columns%5B5%5D%5Bname%5D=&columns%5B5%5D%5Bsearchable%5D=true&columns%5B5%5D%5Borderable%5D=true&columns%5B5%5D%5Bsearch%5D%5Bvalue%5D=&columns%5B5%5D%5Bsearch%5D%5Bregex%5D=false&columns%5B6%5D%5Bdata%5D=onhold&columns%5B6%5D%5Bname%5D=&columns%5B6%5D%5Bsearchable%5D=true&columns%5B6%5D%5Borderable%5D=true&columns%5B6%5D%5Bsearch%5D%5Bvalue%5D=&columns%5B6%5D%5Bsearch%5D%5Bregex%5D=false&order%5B0%5D%5Bcolumn%5D=0&order%5B0%5D%5Bdir%5D=asc&order%5B0%5D%5Bname%5D=&start=0&length=10&search%5Bvalue%5D=hk&search%5Bregex%5D=false&_=1727299019208



// Convert to ISO format because that's what DataTables likes. This includes time too, so strip out time info first
function convertDate($oldDate) {
	// Convert date object to timestamp
	$timestamp = strtotime($oldDate);	// Convert old date format to timestamp
	return date('Y-m-d', $timestamp);
}
// function buildWhereClause($request, $columns) {
// 	if(isset($request['search']) && $request['search']['value'] !== '') {
// 		$search = strtolower($request['search']['value']);
// 		$where = " AND (";
// 		foreach($columns as $column) {
// 			$where .= "LOWER({$column}) LIKE '%$search%' OR ";
// 		}
// 		// Remove the last 3 characters (" OR ") and add a closing parentheses for the OR conditions
// 		$where = substr($where, 0, -4) . ")";
// 	}
// 	else {
// 		$where = "";
// 		$search = "am";		//JACK TESTING ONLY **************************************************************************************
// 	}
// 	// echo $where . "<br>";
// 	return $where;
// }

function buildWhereClause($request, $searchCols, $isnull, $isnotnull) {
	// We always search in the current year
	$where = "WHERE DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD')";
	foreach($isnull as $col) {
		$where .= " AND {$col} IS NULL";
	}
	foreach($isnotnull as $col) {
		$where .= " AND {$col} IS NOT NULL";
	}

	// Add the search string to the query if present. Ignore case.
	if(isset($request['search']) && $request['search']['value'] !== '') {
		$search = strtolower($request['search']['value']);
		// $where = "WHERE DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD') AND (";
		$where .= " AND (";
		foreach($searchCols as $col) {
			$where .= "LOWER({$col}) LIKE '%$search%' OR ";
		}
		// Remove the last 3 characters (" OR ") and add a closing parentheses for the OR conditions
		$where = substr($where, 0, -4) . ")";
	}
	//JACK TESTING ONLY START **************************************************************************************
	else {
		$search = "am";		
		$where .= " AND (";
		foreach($searchCols as $col) {
			$where .= "LOWER({$col}) LIKE '%$search%' OR ";
		}
		// Remove the last 3 characters (" OR ") and add a closing parentheses for the OR conditions
		$where = substr($where, 0, -4) . ")";
	}
	//JACK TESTING ONLY END **************************************************************************************

	// echo $where . "<br>";
	return $where;
}
function buildLimitClause($request) {
	$limit = "";

	//JACK TESTING ONLY START *******************************************************************************
	$request['start'] = 0;
	$request['length'] = 10;
	//JACK TESTING ONLY END *******************************************************************************

	if ( isset($request['start']) && $request['length'] != -1 ) {
		// $limit = "LIMIT ".intval($request['start']).", ".intval($request['length']);	//MySQL version
		if(intval($request['start']) > 0) {
			$limit .= "OFFSET ".intval($request['start'])." ROWS ";
		}
		$limit .= "FETCH NEXT ".intval($request['length'])." ROWS ONLY";
	}
	// echo "limit: $limit<br>";
	return $limit;
}

//TODO: What columns do they want here? I think they want the DB column names and corresponding DataTables column names
function order ( $request, $columns ) {
	$order = '';
	if ( isset($request['order']) && count($request['order']) ) {
		$orderBy = array();
		$dtColumns = self::pluck( $columns, 'dt' );
		for ( $i=0, $ien=count($request['order']) ; $i<$ien ; $i++ ) {
			// Convert the column index into the column data property
			$columnIdx = intval($request['order'][$i]['column']);
			$requestColumn = $request['columns'][$columnIdx];
			$columnIdx = array_search( $requestColumn['data'], $dtColumns );
			$column = $columns[ $columnIdx ];
			if ( $requestColumn['orderable'] == 'true' ) {
				$dir = $request['order'][$i]['dir'] === 'asc' ?
					'ASC' :
					'DESC';
				$orderBy[] = '`'.$column['db'].'` '.$dir;
			}
		}
		if ( count( $orderBy ) ) {
			$order = 'ORDER BY '.implode(', ', $orderBy);
		}
	}
	return $order;
}
function buildQuery($request, $displayCols, $where, $limit) {
	$query = "SELECT ";
	foreach($displayCols as $col) {
		$query .= $col . ",";
	}
	$query = substr($query, 0, -1);		// Remove the last comma

	$query.= " FROM LTSADMIN.LTL {$where} {$limit}";

	return $query;
}

// Get array of parameters filled in by caller
$request = $_GET;


$limit = "";
$where = "";

//TODO: Add sorting
//Look at what I did in dtLaptopsEquip.php, where I added limit, sort, filter routines. I don't know how to do the ordering within the SQL.

// echo $where . "<br>";
$table = $request['table'];
// echo "table: $table<br>";
$searchCols = ['USER_ID','USER_NAME','OFFICE','CAMPUS'];
switch($table) {
	case 'unapproved':
		$where = buildWhereClause($request, ['USER_ID','USER_NAME','OFFICE','CAMPUS']);
		$query = "SELECT USER_ID,USER_NAME,OFFICE,CAMPUS,DATE_APPLIED FROM LTSADMIN.LTL WHERE DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD') AND DATE_APPROVED IS NULL AND DATE_DENIED IS NULL {$where} ORDER BY DATE_APPLIED";
		break;
	case 'nohold':
		$where = buildWhereClause($request, ['USER_ID','USER_NAME','OFFICE','CAMPUS']);
		$query = "SELECT USER_ID,USER_NAME,OFFICE,CAMPUS,DATE_APPROVED FROM LTSADMIN.LTL WHERE DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD') AND DATE_APPROVED IS NOT NULL AND DATE_ALMA_HOLD IS NULL AND DATE_DENIED IS NULL {$where} ORDER BY DATE_APPROVED";
		break;
	case 'notloaned':
		$where = buildWhereClause($request, ['USER_ID','USER_NAME','OFFICE','CAMPUS']);
		$query = "SELECT USER_ID,USER_NAME,OFFICE,CAMPUS,DATE_APPLIED,DATE_APPROVED,DATE_ALMA_HOLD FROM LTSADMIN.LTL WHERE DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD') AND DATE_APPROVED IS NOT NULL AND DATE_ALMA_LOAN IS NULL AND DATE_DENIED IS NULL {$where} ORDER BY DATE_ALMA_HOLD";
		break;
	case 'loaned':
		$isnull = ['DATE_DENIED'];
		$isnotnull = ['DATE_APPROVED','DATE_ALMA_LOAN'];
		$displayCols = ['USER_ID','USER_NAME','OFFICE','CAMPUS','DATE_APPLIED','DATE_APPROVED','DATE_ALMA_HOLD','DATE_ALMA_LOAN'];
		$where = buildWhereClause($request, $searchCols, $isnull, $isnotnull);
		$notLimited = buildQuery($request, $displayCols, $where, "");
		$limit = buildLimitClause($request);
		$query = buildQuery($request, $displayCols, $where, $limit);
		// $query = "SELECT USER_ID,USER_NAME,OFFICE,CAMPUS,DATE_APPLIED,DATE_APPROVED,DATE_ALMA_HOLD,DATE_ALMA_LOAN FROM LTSADMIN.LTL WHERE DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD') AND DATE_APPROVED IS NOT NULL AND DATE_ALMA_LOAN IS NOT NULL AND DATE_DENIED IS NULL {$where} ORDER BY DATE_ALMA_LOAN DESC {$limit}";
		break;
	case 'denied':
		$where = buildWhereClause($request, ['USER_ID','USER_NAME','OFFICE','CAMPUS']);
		$query = "SELECT USER_ID,USER_NAME,OFFICE,CAMPUS,DATE_APPLIED,DATE_APPROVED,DATE_ALMA_HOLD,DATE_ALMA_LOAN FROM LTSADMIN.LTL WHERE DATE_APPLIED >= TO_DATE(:ay, 'YYYY-MM-DD') AND DATE_DENIED IS NOT NULL {$where} ORDER BY USER_ID";
		break;
	default:
		die("get-db.php Error: incomplete URL");
		break;
}

echo $query . "<br>";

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
// echo "ayStr: $ayStr<br>";

// Make sure we're looking at the right request (for this academic year), as they might have applied in previous years too
// Set date for query to search after the first day of current Academic Year, because we're only looking for 
// this year's requests.
// Bind variables to avoid confusion of dealing with single quotes and variables in the SELECT statement.
// Select Production or Development database
$conn = oci_connect($dbUsername, $dbPassword, $dbDatabase);
if (!$conn) {
    $m = oci_error();
    $err = "get-db.php" . $m['message'] . "<br>";
	echo $err;
    exit;
} 


// Main query to get the data, which will be filtered and ordered and limited, as we don't need to display all the data at once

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

$numRows = oci_num_rows($stid);
echo "filtered rows: {$numRows}<br>";

// $users[] = new stdClass creates an empty object in the array, which messes things up. 
// Make sure we remove everything if no rows were returned from database
if( (count($users) <= 1) && (!isset($users[0]->id)) ) {
	$users = [];
	$users = (array) null;
} 

// If table is using paging and searching, order, filter, and limit results
// $ordered = order($request, $users);
// $filtered = filter($request, $ordered);
// $limited = limit($request, $filtered);

// Get record count for total data set using COUNT and the query we saved earlier for this table
$query = "SELECT COUNT(*) AS NUMROWS FROM ({$notLimited})";
// $query = "SELECT COUNT(*) AS NUMROWS FROM (SELECT * FROM LTSADMIN.LTL WHERE DATE_DENIED IS NULL AND DATE_APPROVED IS NOT NULL AND DATE_ALMA_LOAN IS NOT NULL)";
echo "notLimited query COUNT: {$query}<br>";
$stid = oci_parse($conn, $query);
oci_bind_by_name($stid, ':ay', $ayStr);
oci_define_by_name($stid, 'NUMROWS', $numrows);
oci_execute($stid);
oci_fetch($stid);
echo "notLimited num rows: {$numrows}<br>";




// $result = json_encode($users);
// Return data the way DataTables wants it
$result = array(
			"draw"            => isset ( $_REQUEST['draw'] ) ? intval( $_REQUEST['draw'] ) : 0,
			"recordsTotal"    => intval( $numrows ),
			"recordsFiltered" => intval( count($users) ),
			"data"            => $users
		);


oci_close($conn);
echo json_encode($result);




// function filter($request, $equipArray) {
// 	$filtered = array();
// 	if( isset($request['search']) && $request['search']['value'] != '' ) {
// 		// Get search value
// 		$needle = $request['search']['value'];
// 		foreach($equipArray as $key => $equip) {
// 			$haystack = $equip['equip_type'];
// 			// Look for the needle in the haystack
// 			if(stripos($haystack, $needle) === false) {
// 				// If not found, remove element from array
// 				unset($equipArray[$key]);
// 			}
// 		}

// 		// Re-index array
// 		$filtered = array_values($equipArray);
		
// 		return $filtered;
// 	}
// 	return $equipArray;
// } // end function filter()

// function limit($request, $equipArray) {
// 	$all = range(0, count($equipArray) - 1);
// 	if ( isset($request['start']) && isset($request['length']) ) {
// 		$start = $request['start'];
// 		$length = $request['length'];

// 		if(isset($request['limit'])) {
// 			$length = $request['limit'];
// 		} 
// 		if($length != -1) {
// 			$end = $start + $length - 1;

// 			$desired = range($start, $end);
// 			$undesired = array_diff($all, $desired);

// 			foreach($undesired as $elem) {
// 				unset($equipArray[$elem]);
// 			}
// 			// Re-index array
// 			$equipArray = array_values($equipArray);
// 		}
// 	}
// 	return $equipArray;
// } // end function limit()

?>