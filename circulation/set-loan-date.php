<?php
require("Alma_webhook_class.php");
$webh = new almaWebhook('Secret'); // or $webh = new almaWebhook() if you place secret in class file directly;
if ($webh->result) {
    //your code (use $webh->res_obj to collect data; if you prefer arrays, use $dataray = (array)$webh->res_obj, $webh->result contains result as a string);
    $action = $webh->res_obj->action; // event type in Alma    
    $webh->addLog("this is happening"); // add info to log
  } 
file_put_contents("filelog.txt", $webh->log, FILE_APPEND); // save log to a file

require 'includes.php';

// Put functions in this file instead
// require 'ldap.php';

// Constants need to be outside of functions

// Ex Libris API keys
define("APIKEY_USERS", 			"l8xxe19ae3359aae40f9b1d4a80841546266");	// Production - Alma renew loan - Users: Production R/W
define("APIKEY_BIBS", 			"l8xx55de9040b536401a8785bb2ae448f24a"); 	// Production - bib_update - Bibs: Production R/W

define("MMS_ID", "991009303568203842");

// These are defined in Alma
$libDesc['YUMA'] = 'Yuma Library';
$libDesc['NORTH_VALLEY'] = 'North Valley Library';
$libDesc['CLINE'] = 'Cline Library';
$libDeskCode['YUMA'] = 'yumaeq';
$libDeskCode['NORTH_VALLEY'] = 'northvaleq';
$libDeskCode['CLINE'] = 'medeq';
$libDeskDesc['YUMA'] = 'Yuma Service Desk';
$libDeskDesc['NORTH_VALLEY'] = 'North Valley Service Desk';
$libDeskDesc['CLINE'] = 'Main Desk Equipment';


// Get user ID from payload, then call function

$userId = "jeh474";
setLoanDateInDb($userId);

/****************************************************************************
 * 
 * setLoanDateInDb($userId)
 * 
 * params:
 *  $userId	- alphanumeric student ID, e.g., abc123 (API expects them to be all lowercase)
 * 
 * exit:
 * 	$return - "FAIL,Error" or "SUCCESS,How it succeeded"
 * 
 *	setLoanDateInDb() updates the loan date column in the database, either by setting it to today's date
 *	or sestting it to the SQL keyword NULL. This can be used to determine if the remote circulation utility has
 *  updated the database when a laptop is loaned.
 */
function setLoanDateInDb($userId) {	

	include '../db/database-authentication.php';

	// Get a bit more user info so we can populate the database entry
	$user = getUserInfo($userId);
	// echo '<pre>'; print_r($user); echo '</pre>';

	if($user['result'] == 'SUCCESS') {
		$name = $user["name"];
		$email = $user["email"];
		$campus = $user["campus"];
		$office = $user["office"][0];		// just get the first one
	} else {
		$name = 'Unknown';
		$email = 'Unknown';
		$campus = 'Unknown';
		$office = 'Unknown';
	}

	// nice_dump($name);
	// nice_dump($email);
	// nice_dump($campus);
	// nice_dump($office);

	$conn = oci_connect($dbUsername, $dbPassword, $dbDatabase);
	if (!$conn) {
		$m = oci_error();
		$err = "setLoanDateInDb " . $m['message'] . "<br>";
		echo $err;
		$result = "FAIL,We were unable to access the database";
		return $result;
		exit;
	} 

	// $ayStr = getAcademicStart();

	// Add a row to the database for this new loan
	// $query = "INSERT INTO LTSADMIN.LTL (USER_ID,USER_NAME,USER_EMAIL,DATE_ALMA_LOAN,CAMPUS) VALUES(:userid,:username,:email,current_timestamp,:campus) RETURNING UNIQUE_ID INTO :record_id";
	$query = "INSERT INTO LTSADMIN.LTL (USER_ID,OFFICE,USER_NAME,USER_EMAIL,DATE_ALMA_LOAN,CAMPUS) VALUES(:userid,:office,:username,:email,current_timestamp,:campus) RETURNING UNIQUE_ID INTO :record_id";
	// nice_dump($query);

	$stid = oci_parse($conn, $query);

	// oci_bind_by_name($stid, ':ay', $ayStr);
	oci_bind_by_name($stid, ':userid', $userId);
	oci_bind_by_name($stid, ':username', $name);
	oci_bind_by_name($stid, ':email', $email);
	oci_bind_by_name($stid, ':campus', $campus);
	oci_bind_by_name($stid, ':office', $office);
	oci_bind_by_name($stid, ':record_id',$uniqueId, -1, SQLT_INT);
	// nice_dump($query);

	if(oci_execute($stid)) {
		$num = oci_num_rows($stid);
		if($num == 0) {
			$result = "FAIL, Unable to save loan into database for user " . $userId;
		} else {
			$result = "SUCCESS, Loan entered into database for user " . $userId;
		}
	} else {
		$result = "FAIL, Error inserting row into database for user " . $userId;
	}
	
	return $result;

} // END setLoanDateInDb

/****************************************************************************
 * 
 * LDAP functions to get user information
 * 
 */
function getUserInfo($userId) {
	// Define variables and functions
	$name = '';
	$possibleEthnicities = ['AMIND','ASIAN','BLACK','HISPA','PACIF'];
	$possibleGroups = ['FGEN','INTI','F1J1','IEA'];

	$amind = false;
	$asian = false;
	$black = false;
	$hispanic = false;
	$pacific = false;
	$fgen = false;
	$inti = false;
	$office = [];

	$campusLocns = array(
		"NVLLY"=>"northvalley",
		"PHBIO"=>"northvalley",
		"FLGMT"=>"flagstaff",
		"YUMA"=>"yuma",
		"DISLN"=>"online",
		"PERSL"=>"personallearn",
	);

	// Define RDN and password for LDAP bind
	$ldaprdn  = 'cn=Library Feed, ou=applications, dc=nau, dc=edu';
	$ldappass = 'nrGf63{,v+p5hi>?4aZ,J&few';  

	$login_uid = $userId;

	// Connect to ldap server
	$ldapconn = ldap_connect("ldaps://ldap.nau.edu")
			or die("Could not connect to LDAP server.");

	if ($ldapconn) {
		$ldapbind = ldap_bind($ldapconn, $ldaprdn, $ldappass);
		if ($ldapbind) {
			$result = ldap_search($ldapconn, "ou=people,dc=nau,dc=edu", "uid=" . $login_uid);
			$data = ldap_get_entries($ldapconn, $result);

			// Assume just one match, since user ids are unique
			$x = $data[0];
			// echo '<pre>'; print_r($x); echo '</pre>' . "<br>";

			// Check for empty or null results
			if( count($x) > 0 ) {

				// Determine a campus location based on user's LDAP info
				// Physical campuses allowed for pickup are:
				//		northvalley
				//		yuma
				//		flagstaff

				// Convert LDAP campus codes to our own codes (flagstaff, northvalley, yuma)
				// echo "campuscode: " . $x['naueducampuscode'][0] . "<br>";
				$campus = getCampus( $x['naueducampuscode'][0] );

				/***********************************************************************************************************************************
				 * 
				 * TEMPORARILY CHANGE MY CAMPUS SO I CAN TEST DIFFERENT LOCATIONS !!!!
				 *  
				 */				
				if($login_uid == 'jeh474') {
					// Choose a campus to test:
					// $campus = 'yuma';
					// $campus = 'northvalley';
					$campus = 'flagstaff';
				}

				// Determine geographic location based on LDAP info
				// You can add more arguments to these calls if you want to check for more possible LDAP attributes
				$country = checkIfCountryIsUSA( $x['nauedupostalcountry'][0], $x['naueduprefmailingcountry'][0] );
				$state = checkIfStateIsAZ( $x['st'][0], $x['nauedupostalstate'][0] );

				if($country != 'USA') {
					if(strlen($country) > 0) {
						$country = 'NON-USA';
						$state = '';
					} else {
						$country = 'UNKNOWN';
					}
				} else {
					if($state != 'AZ') {
						if(strlen($state) > 0) {
							// Allow California addresses for Yuma students, since they might live nearby
							//TODO: To make it smarter, we could use the ZIPcodeAPI to calculate distance between student's zip and Yuma zip.
							if($campus == 'yuma' && $state == 'CA') {
								$state = 'AZ';
							} else {
								$state = 'NON-AZ';
							}
						} else {
							$state = 'UNKNOWN';
						}
					}
				}

				// Get user's eligibility
				// We're checking that the value of one of these attributes is set to 'student', which means they're enrolled students
				// edupersonaffiliation, edupersonprimaryaffiliation
				if( in_array('student', $x['edupersonaffiliation']) || in_array('student', $x['edupersonprimaryaffiliation']) ) {
					$eligible = 'true';
				} else {
					$eligible = 'false';
				}

				/***********************************************************************************************************************************
				 * 
				 * TEMPORARILY HARDCODE THIS TO LET ME TEST NON-STUDENTS LIKE MYSELF !!!!
				 *  
				 */				
				if($login_uid == 'jeh474') {
					$eligible = 'true';
				}

				// Everything's in an array, so be sure to access values as such
				// This one gets their full name
				$name = $x['cn'][0];

				// Get user's email
				$email = $x['mail'][0];

				// Get user's phone number using various phone fields in LDAP
				$phone = "";	// Assume we don't find any phone numbers
				if(isset($x['mobile'][0])) {
					$phone = $x['mobile'][0];
				} else if(isset($x['homephone'][0])) {
					$phone = $x['homephone'][0];
				} else if(isset($x['telephonenumber'][0])) {
					$phone = $x['telephonenumber'][0];
				} 

				// Reformat it for input mask plugin (XXX-XXX-XXXX)
				$result = preg_match('/(\+?[1]?)[ -]*([0-9]{3})[ -]*([0-9]{3})[ -]*([0-9]{4})/i', $phone, $matches);

				// This currently only allows U.S. phone numbers
				if($matches[1] != '+1') {
					$phone = '';
				} else {
					$phone = $matches[2] . '-' . $matches[3] . '-' . $matches[4];
				}

				$ethnicities = $x['nauedupssisstudentethnicitycode'];
				$studentGroups = $x['nauedupssisstudentgroupcode'];

				// Check if this user is a member of an eligible group
				if (isset($ethnicities)) {
					foreach($ethnicities as $group) {
						if( in_array($group, $possibleEthnicities) ) {
							switch(trim($group)) {
								case 'AMIND':
									$amind = true;
									break;
								case 'ASIAN':
									$asian = true;
									break;
								case 'BLACK':
									$black = true;
									break;
								case 'HISPA':
									$hispanic = true;
									break;
								case 'PACIF':
									$pacific = true;
									break;
							}
						}
					}
				}

				if (isset($studentGroups)) {
					foreach($studentGroups as $group) {
						if( in_array($group, $possibleGroups) ) {
							switch(trim($group)) {
								case 'FGEN':
									$fgen = true;
									break;
								case 'INTI':
								case 'F1J1':
								case 'IEA':
									$inti = true;
									break;
							}
						}
					}
				}

				// Now determine the office(s). International students can only have one office; do NOT put them in the DOS bucket too.
				if($inti) {
					$office[] = 'cie';
				} else {
					if($amind) {
						$office[] = 'oiss';
					} 

					// Only set the IMQ flag once, regardless of how many attributes they have
					if($asian || $black || $hispanic || $pacific) {
						$office[] = 'imq';
					}

					if($fgen) {
						$office[] = 'fgen';
					}

					// Allow other offices (oiss,imq,fgen but NOT cie) to include the DOS bucket too, so for example,
					// a student that qualifies for OISS and IMQ would have ['oiss', 'imq', 'dos']
					// If no office was found, place in remaining bucket (Dean of Students)
					$office[] = 'dos';
				}


				// Return user info to caller, converting to JSON first
				$user = array(
					"result"=>"SUCCESS",
					"eligible"=>$eligible,
					"id"=>$login_uid,
					"name"=>$name,
					"email"=>$email,
					"phone"=>$phone,
					"office"=>$office,
					"campus"=>$campus,
					"country"=>$country,
					"state"=>$state,
					"error"=>""
				);
				// echo '<pre>'; print_r($user); echo '</pre>';
				// echo json_encode($user);
				return $user;

			} else {
				$error = "Could not find user in LDAP";
				$user = array(
					"result"=>"ERROR",
					"eligible"=>$eligible,
					"id"=>$login_uid,
					"name"=>$name,
					"email"=>$email,
					"phone"=>$phone,
					"office"=>$office,
					"campus"=>$campus,
					"country"=>$country,
					"state"=>$state,
					"error"=>$error
				);
				// echo json_encode($user);
				return $user;
			}

		} else {
			$error = "LDAP bind failed";
		}

	} else {
		$error = "LDAP Connect failed";
	}
}


// Return campus text string for a given campus code
// e.g., getCampus("PHBIO");
function getCampus($campusCode) {
	global $campusLocns;
	// If campus not found, return UNKNOWN
	$campus = 'UNKNOWN';
	if(isset($campusCode)) {
		foreach($campusLocns as $code => $locn) {
			if(strtoupper($campusCode) == $code) {
				$campus = $locn;
				break;
			}
		}
	}
	return $campus;
}

function checkIfCountryIsUSA(... $countries) {
	$ctry = '';
	foreach($countries as $country) {
		if(isset($country)) {
			if($country == 'USA') {
				return 'USA';
			} else {
				$ctry = $country;	
			}
		} 
	}
	// Return the non-USA country
	return $ctry;
}

function checkIfStateIsAZ(... $states) {
	$st = '';
	foreach($states as $state) {
		if(isset($state)) {
			if($state == 'AZ') {
				return 'AZ';
			} else {
				$st = $state;	
			}
		} 
	}
	// Return the non-AZ state
	return $st;
}

// For debug only
function nice_dump($x) {
	echo '<pre>';
	var_export($x);
	echo '</pre>';
}


?>