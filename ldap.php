<?php
// Define variables and functions
$name = '';
$possibleEthnicities = ['AMIND','ASIAN','BLACK','HISPA','PACIF'];
// $possibleGroups = ['FGEN','INTI'];
$possibleGroups = ['FGEN','INTI','F1J1','IEA'];

$amind = false;
$asian = false;
$black = false;
$hispanic = false;
$pacific = false;
$fgen = false;
$inti = false;
$office = [];

//TODO: Move the logic to the application. This file should just return the facts, not choose what to do with them.
// Maybe we can translate it to standard values?
$campusLocns = array(
	"NVLLY"=>"northvalley",
	"PHBIO"=>"northvalley",
	"FLGMT"=>"flagstaff",
	"YUMA"=>"yuma",
	"DISLN"=>"online",
	"PERSL"=>"personallearn",
);

// Examples for emergency approvals:
// https://library.nau.edu/ltl/approval.html?uid=ma4549&email=ma4549@nau.edu&office=cie&campus=flagstaff
// https://library.nau.edu/ltl/approval.html?uid=cc2684&email=cc2684@nau.edu&office=fgen&campus=northvalley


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



// Define RDN and password for LDAP bind
$ldaprdn  = 'cn=Library Feed, ou=applications, dc=nau, dc=edu';
$ldappass = 'nrGf63{,v+p5hi>?4aZ,J&few';  

// FOR TESTING ONLY, TO TEST DIFFERENT TYPES OF USERS
// 1. Define $testuid below for a specific user
// 2. Add uid=reh94 to URL string for a specific user
// 3. Use user id of person that has CAS authenticated 

if(isset($testuid)) {
	$login_uid = $testuid;
} else if(isset($_GET['uid'])) {
	$login_uid = $_GET['uid'];
} 
else {
	$login_uid = $_SERVER['REMOTE_USER'];
}
// END TESTING CODE

// FOR TESTING WITH A SPECIFIC USER:
// $login_uid = 'jeh474';	// Me
// $login_uid = 'aaa4444444';	// Invalid user

// Connect to ldap server
$ldapconn = ldap_connect("ldaps://ldap.nau.edu")
    or die("Could not connect to LDAP server.");

if ($ldapconn) {
    $ldapbind = ldap_bind($ldapconn, $ldaprdn, $ldappass);
    if ($ldapbind) {
    	// echo "LDAP bind successful for user " . $login_uid . "<br>";
		
		$result = ldap_search($ldapconn, "ou=people,dc=nau,dc=edu", "uid=" . $login_uid);
		$data = ldap_get_entries($ldapconn, $result);

		// Assume just one match, since user ids are unique
		$x = $data[0];
		// echo '<pre>'; print_r($x); echo '</pre>' . "<br>";

		// Check for empty or null results
		// if($x != "") {
		// echo "count(x): " . count($x) . "<br>";
		if( count($x) > 0 ) {

			// Determine a campus location based on user's LDAP info
			// Physical campuses allowed for pickup are:
			//		northvalley
			//		yuma
			//		flagstaff

			// Convert LDAP campus codes to our own codes (flagstaff, northvalley, yuma)
			// echo "campuscode: " . $x['naueducampuscode'][0] . "<br>";
			$campus = getCampus( $x['naueducampuscode'][0] );

			// Just get the code for now
			// $campusCode = $x['naueducampuscode'][0];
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
			// if($login_uid == 'als32') {
			// 	$campus = 'yuma';
			// }
			// if($login_uid == 'imh2') {
			// 	$campus = 'northvalley';
			// }
			// if($login_uid == 'ifp2') {
			// 	$campus = 'flagstaff';
			// }
			// if($login_uid == 'met28') {
			// 	$campus = 'flagstaff';
			// }
/***********************************************************************************************************************************
 * 
 * END OF TEMPORARY CODE !!!!
 *  
 */				

			// If user's campus is one of the following, check their state & country to make sure they're not out of state residents:
			// 		PERSL - Personalized Learning
			//		DISLN - Online
			//		OGPDO - Org Partnership Online (at least 50% out of state)

			// Or, maybe just check the other way, look for students whose campus is Flag, Yuma, or North Valley and skip the check for them
			//		NON-AZ		(Application can block these users from program?)
			//		NON-USA		(Application can block these users from program?)
			//		UNKNOWN		(Application can allow users to select their location)

			// That won't work either. A student with FLGMT campus could be an online student!
			// So, check everyone!
			// If user's campus is not one of the values below, check for user's address to make sure they're not out of state
			// if( array_search($campus, array('flagstaff', 'yuma', 'northvalley')) === false) {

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
						// echo '<pre>'; print_r($state); echo '</pre>' . "<br>";
						if(strlen($state) > 0) {
							// Allow California addresses for Yuma students, since they might live nearby
							//TODO: To make it smarter, we could use the ZIPcodeAPI to calculate distance between student's zip and Yuma zip.
							// If API fails, just default to generous option.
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

				/***********************************************************************************************************************************
				 * TEMPORARILY HARDCODE THIS FOR TESTING!!!
				 */				
				// if($login_uid == 'jeh474') {
					// $state = 'NON-AZ';
					// $state = 'NON-USA';
					// $state = 'AZ';
				// }
				/***********************************************************************************************************************************
				 * END OF TEMPORARY CODE !!!!
				 */				


			// } // END check for student's campus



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
			// if($login_uid == 'imh2') {
			// 	$eligible = 'true';
			// }
			// if($login_uid == 'ifp2') {
			// 	$eligible = 'true';
			// }
			// if($login_uid == 'als32') {
			// 	$eligible = 'true';
			// }
			// if($login_uid == 'met28') {
			// 	$eligible = 'true';
			// }
/***********************************************************************************************************************************
 * 
 * END OF TEMPORARY CODE !!!!
 *  
 */				


			// Everything's in an array, so be sure to access values as such
			// This one gets their full name
			$name = $x['cn'][0];
			// echo 'name: '; echo '<pre>'; print_r($name); echo '</pre>';

			// Get user's email
			$email = $x['mail'][0];
			// echo 'email: '; echo '<pre>'; print_r($email); echo '</pre>';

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
			// echo 'phone before replace: '; echo '<pre>'; print_r($phone); echo '</pre>';
			$result = preg_match('/(\+?[1]?)[ -]*([0-9]{3})[ -]*([0-9]{3})[ -]*([0-9]{4})/i', $phone, $matches);
			// $phone = trim($phone);

			// This currently only allows U.S. phone numbers
			if($matches[1] != '+1') {
				$phone = '';
			} else {
				$phone = $matches[2] . '-' . $matches[3] . '-' . $matches[4];
			}
			// echo 'phone after replace: '; echo '<pre>'; print_r($phone); echo '</pre>';

			$ethnicities = $x['nauedupssisstudentethnicitycode'];
			// echo '<pre>'; print_r($ethnicities); echo '</pre>';

			$studentGroups = $x['nauedupssisstudentgroupcode'];
			// echo '<pre>'; print_r($studentGroups); echo '</pre>';


/***********************************************************************************************************************************
 * 
 * TEMPORARILY HARDCODE THIS TO SET ETHNICITIES AND USER GROUPS FOR TESTING !!!!
 *  
 */				
				if($login_uid == 'jeh474') {
					//JACK: Test me as an international student
					$studentGroups = ['INTI'];
					// $studentGroups = ['F1J1'];
					// $studentGroups = ['INTI','FGEN'];
					// $ethnicities = ['HISPA'];
				}
				// if($login_uid == 'ifp2') {
				// 	$ethnicities = ['HISPA'];
				// }
				// if($login_uid == 'imh2') {
				// 	$studentGroups = ['FGEN'];
				// }
				// if($login_uid == 'als32') {
				// 	$ethnicities = ['AMIND'];
				// }
/***********************************************************************************************************************************
 * 
 * END OF TEMPORARY CODE !!!!
 *  
 */				


			// Check if this user is a member of an eligible group
			if (isset($ethnicities)) {
				foreach($ethnicities as $group) {
					// $key = array_search($group, $possibleEthnicities, true);
					// if($key) {
					if( in_array($group, $possibleEthnicities) ) {
						// echo 'Found an ethnicity: ' . $group . '<br>';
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
						// echo 'found a group: ' . $group . '<br>';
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
				$office[] = 'dos';
			}

			// If no office was found, place in remaining bucket (Dean of Students)

			//TODO: Should we allow other offices (oiss,imq,fgen but NOT cie) to include the DOS bucket too? What effect will that have on other code?
			// if (count($office) == 0) {
			// 	$office[] = 'dos';
			// }
			// echo '<pre>'; print_r($office); echo '</pre>' . "<br>";

			// Return user info to caller, converting to JSON first
			$user = array(
				"result"=>"SUCCESS",
				"eligible"=>$eligible,
				"id"=>$login_uid,
				"name"=>$name,
				"email"=>$email,
				"phone"=>$phone,
				"offices"=>$office,
				"campus"=>$campus,
				"country"=>$country,
				"state"=>$state,
				"error"=>""
			);
			// echo '<pre>'; print_r($user); echo '</pre>';
			echo json_encode($user);

		} else {
			$error = "Could not find user in LDAP";
			$user = array(
				"result"=>"ERROR",
				"eligible"=>$eligible,
				"id"=>$login_uid,
				"name"=>$name,
				"email"=>$email,
				"phone"=>$phone,
				"offices"=>$office,
				"campus"=>$campus,
				"country"=>$country,
				"state"=>$state,
				"error"=>$error
			);
			echo json_encode($user);
		}

    } else {
		$error = "LDAP bind failed";
    }

} else {
	$error = "LDAP Connect failed";
}


?>
