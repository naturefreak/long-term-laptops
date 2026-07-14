/* **********************************************************************
 *	approval.js
 *
 * 	This runs for HTML file, approval.html
 * 	It calls the PHP file, process-approval.php, to process the approving office's approval
 *
 */
// Import constants from another file, as multiple files will need access to them
import { ALLOT_OISS,ALLOT_IMQ,ALLOT_CIE,ALLOT_FGEN,ALLOT_DOS } from './defines.js'
import { MSG_NO_OFFICES_AVAIL } from './defines.js'
import { APPN_START_DATE, APPN_END_DATE, OPEN_START_DATE } from './defines.js'


$(document).ready(function() {
	console.log("document.ready in approval.js");

	const queryString = window.location.search;
	console.log("queryString: " + queryString);

	const urlParams = new URLSearchParams(queryString);
	const userId = urlParams.get('uid');
	console.log("userID: " + userId);

	const email = urlParams.get('email');		// Applicant's email
	console.log("email: " + email);

	const office = urlParams.get('office');
	console.log("office: " + office);

	const campus = urlParams.get('campus');
	console.log("campus: " + campus);

	//TODO: Add check that all parameters are present. If not, display clear error message why and exit.

	var allotValue;
	var officeFound = false;

	// Before approving request, make sure there are still laptops available for the desired office
	// Office staff may not have approved the request immediately, allowing someone else to get laptop
	// We need to know quotas/allotment here, so centralize those equates 
	//
	$.get("get-office-counts.php")
		.done(function(data) {
			console.log("data from get-office-counts.php: " + data);
			// data looks like this:
			// {"cie":1,"dos":2,"imq":1,"oiss":0,"fgen":0,"flagstaff":350,"northvalley":20,"yuma":20}
			// Total is actually in the first spot, but we don't use it
			// {"":389,"cie":1,"dos":2,"imq":1,"oiss":0,"fgen":0,"flagstaff":350,"northvalley":20,"yuma":20}

			// Data is a JSON-encoded string, so parse it into something JavaScript understands
			const counts = JSON.parse(data);

			// Check that we have some number for the count, i.e., counts are not zero
			if(counts[campus] > 0) {

				// Find the office in the data that was passed back, and retrieve the count of those already in use
				let inUse = 0;

				// Check for campus location to make sure there are laptops at user's location
				console.log("Pickup locn from URL: " + campus);
				var campusLaptopsRemaining = 0;
				switch(campus) {
					case "flagstaff":
					case "northvalley":
					case "yuma":
						campusLaptopsRemaining = counts[campus] - counts[campus + "-inuse"];
						console.log("campusLaptopsRemaining: " + campusLaptopsRemaining);
						break;
				}

				// We can only lend a laptop if there are laptops remaining at desired pickup location
				if(campusLaptopsRemaining > 0) {

					// Iterate over keys to find the office, then get the count of those already in use for that office
					for(let key in counts) {
						if(key == office) {
							console.log("key: " + key);
							inUse = counts[key];
							console.log("inUse value: " + inUse);
							break;
						}
					}

					// What's the allotment for this office?

					//TODO: Move getAllotment to common code so application.js can also use it
					allotValue = getAllotment(office);
					console.log("allotValue: " + allotValue);
					
					// Compare those already in use with their allotments to see if we can fulfill the request
					if(inUse < allotValue) {
						console.log("Allotment still available for: " + office);
						// Set the flag first before we do the asynchronous approval call
						officeFound = true;

						// There are still laptops remaining. Call PHP file to process the approval
						$.get("process-approval.php", { uid: userId, email: email, office: office, campus: campus })
							.done(function(data) {
								console.log("We returned from process-approval.php");
								console.log("data: " + data);
								// Data is returned as "SUCCESS|FAIL,message"
								let successOrError = data.split(',')[0].trim();
								console.log("successOrError: " + successOrError);
								$("#approvalInProgress").html(successOrError);
								let msg = data.split(',')[1].trim();
								console.log("process-approval.php msg: " + msg);
								$("#approvalResult").html(msg);
						});
					} else {
						// Check if user has another office to try, keeping track of the ones we've tried.
						console.log("no laptops remaining from this office: " + office);

						// Get user's offices
						$.get("get-user-offices.php", {uid: userId})
							.done(function(data) {
								console.log("get-user-offices returned: " + data);
								data = JSON.parse(data);
								console.log("parsed get-user-offices returned: " + data);

								// get-user-offices returns: SUCCESS|FAIL,comma-separated-list-of-all-possible-offices 
								// 	e.g., if only one office: "SUCCESS,ALL_OFFICES,cie,UNAVAILABLE,"
								// It does NOT return the current office

								let results = data.split(",");
								console.log("results: " + results);

								if(results[0] == "SUCCESS") {
									console.log("Successfully read user's offices");
									results.shift(); 	// Remove the SUCCESS value

									// Get list of all offices and list of unavailable offices
									// Data comes back like: [ALL_OFFICES,imq,fgen,UNAVAILABLE,imq]
									var allIndex = results.indexOf('ALL_OFFICES');
									var unavailIndex = results.indexOf('UNAVAILABLE');
									// Use slice() to break this up into 2 arrays; one for ALL_OFFICES and one for UNAVAILABLE (which may be empty)
									var allArr = results.slice(allIndex + 1, unavailIndex);
									console.log("allArr: " + allArr);

									// If UNAVAILABLE has an empty string in it, pop it off the array
									if(results[results.length - 1] == "") {
										results.pop();
									}

									// Create array of unavailable offices
									var unavailArr = results.slice(unavailIndex + 1, results.length);
									console.log("unavailArr: " + unavailArr);

									// Add original office that just "failed" to list of UNAVAILABLE offices
									unavailArr.push(office);
									console.log("unavailArr after adding failing office: " + unavailArr);


									// Loop through the list of available offices in case user has more than 1 possible
									// for(let userOffice in allArr) {	// DO NOT USE "for in" for array values!
									for(const userOffice of allArr) {
										// Stop looking for alternate offices once we find one
										if(officeFound) {
											break;
										}
										// Skip original office, which we know does not have any laptops remaining
										if(userOffice != office) {
											console.log("we found a new office to check");

											// counts holds current laptops in use, so compare with allotment to make sure there are laptops remaining for this office
											// counts looks like this: {"cie":1,"dos":2,"imq":1,"oiss":0,"fgen":0}
											// userOffice holds office to check, so counts[userOffice] holds count for a particular office

											// Iterate over keys to find the office, then get the count of those already in use for that office
											for(let key in counts) {
												if(key == userOffice) {
													console.log("key2: " + key);
													inUse = counts[key];
													console.log("inUse2 value: " + inUse);
													break;
												}
											}

											// What's the allotment for this office?

											//TODO: Move getAllotment to common code so application.js can also use it
											allotValue = getAllotment(userOffice);
											console.log("allotValue: " + allotValue);
											
											// Compare those already in use with their allotments to see if we can fulfill the request
											//TODO: There is a problem with this logic: This code runs when a specific office is trying
											//		to approve a request. If we arrive here, it means that office has no laptops
											//		remaining, so we're switching to another office and approving it without actually
											//		contacting the other office to see if they want to approve it. Yikes. That means
											//		we need to treat it like in the application--if there are laptops remaining for this
											//		alternate office, send an email to the office. What kind of messaging should we do
											//		for user? Do we want to let them know if one office denies them but another approves
											//		them--all they really care about is whether they'll be approved or not, so only send
											//		the email to student after all offices are exhausted. Yikes. 
											//		We want to update the DB entry to change the OFFICE to the new one to try, add
											//		the previous office to the comma-separated UNAVAILABLE string, and email the new office.
											if(inUse < allotValue) {
												// Set flag before we make the async call
												officeFound = true;

												// Convert offices arrays to comma, separated strings first
												// let allOffices = offices.join();
												let unavailOffices = unavailArr.join();
												console.log("unavailOffices: " + unavailOffices);

												// Treat the alternate office as an application that needs approval of new office
												let remaining = allotValue - counts[userOffice] < 0 ? 0 : allotValue - counts[userOffice];
												console.log("remaining (for alternate office): " + remaining);
												$.post("try-alt-office.php", { userid: userId, office: userOffice, officeremaining: remaining, unavailable: unavailOffices })
													.done(function(data) {
														console.log("try-alt-office returned: " + data);
														let decoded = JSON.parse(data);
														console.log("JSON decoded: " + decoded);
														if(decoded.result == "SUCCESS") {
															console.log("we got the data back we need to send email to office");

															$("#approvalInProgress").html("ERROR");
															$("#approvalResult").html("There were no laptops remaining for the student in your office. However, they may qualify for another office. Their application has been forwarded to that office.");
															
															// Email needs to be done from the PHP server, not from the client.
															$.post("send-email-to-office.php", { office: userOffice, userid: decoded.userid, username: decoded.username, useremail: decoded.useremail, campus: decoded.campus, justification: decoded.justification, officerem: remaining })
																.done(function(data) {
																	console.log("data returned by send-email-to-office.php: " + data);
															});
														} else {
															//TODO: What to do if alternate office fails?
															$("#approvalInProgress").html(decoded.result);
															let html = "We were unable to approve your request";
															$("#approvalResult").html(decoded.reason);
														}
												});

											} else {
												// Add to list of UNAVAILABLE offices
												unavailArr.push(userOffice);
											}

										}
									} //END for loop of alternate offices to check

									if(!officeFound) {
										// We've tried everywhere but there are no laptops remaining for any of the student's offices
										let unavailOffices = unavailArr.join();
										$.post("db-update-no-laptops-at-office.php", { userid: userId, office: office, unavailable: unavailOffices })
											.done(function(data) {
												console.log("data returned by db-update-no-laptops-at-office.php: " + data);
												$("#approvalInProgress").html("ERROR");		// Clear out in progress message and insert a heading
												$("#approvalResult").html(MSG_NO_OFFICES_AVAIL);
												console.log("no laptops remaining for office: " + office);
											});
									}


								} else {
									// We couldn't obtain a list of user's offices
									console.log("Error reading user's approved offices");
									$("#approvalInProgress").html("");
									$("#approvalResult").html(data);
								}

						});

					}
				
				} else {
					//TODO: Write to DB DENIAL fields if denied due to no laptops at pickup location
					$.post("db-update-no-laptops-at-campus.php", { userid: userId, campus: campus })
						.done(function(data) {
							console.log("data returned by db-update-no-laptops-at-campus.php: " + data);
							$("#approvalInProgress").html("ERROR");
							$("#approvalResult").html("Sorry, there are no longer any laptops available at your location. Please contact the Cline Library Ask Us desk at (928)523-2173 for assistance.");
							console.log("no laptops remaining at campus: " + campus);
						});

				}

			} else {
				// No counts for laptops, display error message
				console.log("get-office-counts.php returned no counts for this location, which means there was probably an API error.");
				$("#approvalInProgress").html("ERROR");
				$("#approvalResult").html("Sorry, there was an error processing your approval. Please wait a moment and then try again. If you continue to receive this error, please contact the Ask Us desk at (928) 523-2173 for assistance.");

			}

			// Remove loading indicator animation, as we should have already displayed a result
			$(".loading-indicator").css("visibility", "hidden");

	});

}); // END document.ready()

function getAllotment(office) {
	var allotment = 0;
	switch(office.toLowerCase()) {
		case "cie":
			allotment = ALLOT_CIE;
			break;
		case "oiss":
			allotment = ALLOT_OISS;
			break;
		case "imq":
			allotment = ALLOT_IMQ;
			break;
		case "fgen":
			allotment = ALLOT_FGEN;
			break;
		case "dos":
			allotment = ALLOT_DOS;
			break;
	}
	return allotment;
}
