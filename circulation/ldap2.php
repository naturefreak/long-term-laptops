<?php
// This file supercedes ldap.php, which couldn't get all the user's attributes properly.
// This one does two LDAP calls, one to get superuser status and the other to get the other attributes

// Define the LDAP value to determine what a superuser is
$superuserGroup = 'CLINE-ALMA-UBER';

// LDAP value that determines if a user is a Cline Library
$clineLibraryEmployee = 'Cline Library';

// Library Locations - put Cline Staff first in this list, as that will override the other locations
// Code will search down the list and stop looking when it finds a match
// Key = location	  Value = LDAP code
$alma['Cline Library'] ="CLINE-STAFF";
$alma['North Valley'] = "CLINE-NORTHVALLEY-ALMA";
$alma['Yuma'] = 		"CLINE-YUMA-ALMA";

// Define RDN and password for determining who's a superuser
$ldaprdn  = 'cn=Library Laptop Lending, ou=applications, dc=nau, dc=edu';
$ldappass = 'silica-preside-conduit-missile-generous-hear';  

//PRODUCTION: Use CAS ID
$login_uid = $_SERVER['REMOTE_USER'];

//TESTING: pass user ID as a parameter:
if(isset($_GET['uid'])) {
	$login_uid = $_GET['uid'];
};
// echo "login_uid: " . $login_uid . "<br>";

// Assume we don't find an eligible user or determine their location
$eligible_user = false;
$locn = '';

// If we do find an eligible user, assume they're a standard user, not a superuser
$user_type = 'user';

// Connect to ldap server
$ldapconn = ldap_connect("ldaps://ldap.nau.edu")
    or die("Could not connect to LDAP server.");

if ($ldapconn) {
    $ldapbind = ldap_bind($ldapconn, $ldaprdn, $ldappass);
    if ($ldapbind) {
		$result = ldap_search($ldapconn, "ou=people,dc=nau,dc=edu", "uid=" . $login_uid);
		$data = ldap_get_entries($ldapconn, $result);

		// Assume just one match
		$x = $data[0];
		// echo '<pre>'; print_r($x); echo '</pre>';

		// Get the groups that this user belongs to
		$groups = $x['nauedumemberof'];
		// echo '<pre>'; print_r($groups); echo '</pre>';

		// echo "count(groups): " . count($groups) . "<br>";

		if(count($groups) > 0) {

			// First, check if user is a superuser
			if( in_array($superuserGroup, $groups, true) ) {
				// echo "User is a superuser" . "<br>";
				$eligible_user = true;
				$user_type = 'superuser';
			} 

			// Next, try to determine user's location
			// Look for CLINE-STAFF first, then look for other locations
			foreach($alma as $key => $value) {
				if( in_array($value, $groups, true) ) {
					$eligible_user = true;
					$locn = $key;
					break;					// Exit loop if we find a match
				}
			}

		} 

		if(!$eligible_user) {
			// Many Cline student workers don't have 'nauedumemberof' attribute, so check 'ou' instead.
			$ou = $x['ou'];
			if(count($ou) > 0) {
				// Search array of Organizational Units for Cline Library
				if( in_array($clineLibraryEmployee, $ou, true) ) {
					$eligible_user = true;
					$locn = 'Cline Library';
				} else {
					$user_type = 'unknown';
					$error = "Couldn't find a valid Cline Library user";
				}

			} else {
				$error = "Couldn't find organizational unit for user";
			}
		}

    } else {
		$error = "LDAP bind failed";
    }

} else {
	$error = "LDAP Connect failed";
}

if($eligible_user) {
	echo "SUCCESS," . $locn . "," . $user_type;
} else {



/******************************************************************************************************* */
// Check again for valid user using Library Feed instead
// For some reason the Longterm Laptop feed doesn't return the full LDAP attributes properly

	// echo "Failed to find valid user on 1st try, trying 2nd method...<br>";

	// Define RDN and password for getting the most current LDAP attributes
	$ldaprdn  = 'cn=Library Feed, ou=Applications, dc=nau, dc=edu';
	$ldappass = 'nrGf63{,v+p5hi>?4aZ,J&few';  

	$eligible_user = false;
	$locn = '';

	// If we do find an eligible user, assume they're a standard user, not a superuser
	$user_type = 'user';

	// Connect to ldap server
	$ldapconn = ldap_connect("ldaps://ldap.nau.edu")
		or die("Could not connect to LDAP server.");

	if ($ldapconn) {
		$ldapbind = ldap_bind($ldapconn, $ldaprdn, $ldappass);
		if ($ldapbind) {
			// echo "LDAP bind successful for user " . $login_uid . "<br>";
			$result = ldap_search($ldapconn, "ou=people,dc=nau,dc=edu", "uid=" . $login_uid);
			$data = ldap_get_entries($ldapconn, $result);

			// Assume just one match
			$x = $data[0];
			// echo '<pre>'; print_r($x); echo '</pre>';

			$ou = $x['ou'];
			// echo "count(ou): " . count($ou) . "<br>";
			if(count($ou) > 0) {
				// If we can't find Cline Library, they're not a valid user
				if( in_array($clineLibraryEmployee, $ou, true) ) {
					$eligible_user = true;
					$locn = 'Cline Library';
				} else {
					$user_type = 'unknown';
					$error = "Couldn't find a valid Cline Library user";
				}
			} else {
				$error = "Couldn't find organizational unit for user";
			}

		} else {
			$error = "LDAP bind failed";
		}

	} else {
		$error = "LDAP Connect failed";
	}


	if($eligible_user) {
		echo "SUCCESS," . $locn . "," . $user_type;
	} else {
		echo "ERROR," . $error;
	}

}

function ddump($data) {
	foreach($data as $entry) {
		echo $entry . '<br>';
	}
}



?>
