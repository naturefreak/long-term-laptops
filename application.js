// Import constants from another file, as multiple files will need access to them
//TODO: Is there a better way to put all defines in one file? this requires importing every one here,
// which is prone to error if you add one to defines.js and then forget to import it here
import { ALLOT_OISS, ALLOT_IMQ, ALLOT_CIE, ALLOT_FGEN, ALLOT_DOS } from './defines.js'
import { MSG_TITLE_SUCCESS, MSG_TITLE_FAIL, MSG_REQUEST_RECEIVED, MSG_NO_LAPTOPS, MSG_NONE_AT_LOCATION, MSG_GENERAL_ERROR, MSG_TIMEOUT_ERROR, MSG_INVALID_STUDENT, MSG_DUPLICATE_REQUEST, MSG_ACCT_NOT_FOUND, MSG_INCOMPLETE_FORM, MSG_OUT_OF_STATE, MSG_APPN_TOO_EARLY, MSG_APPN_TOO_LATE } from './defines.js'
import { MSG_APPN_PERIOD_CLOSED, APPN_START_DATE, APPN_END_DATE, OPEN_START_DATE } from './defines.js'

// JavaScript for application.html
//
// Get LDAP info for user, which determines possible approval offices
// Check if user is already in the database, indicating that they've already submitted an applicaton for this period
// If user isn't in DB, check laptop item records' chronology_j field to see how many laptops are still available for
// that office. Compare that with allotments for that office to know if we can approve their application.
// If we approve it, send an email to the office to get their approval, by sending them a link to approval.html for that user
// Also, send the applicant a confirmation email that they submitted an application.

//TODO for security
//	Sanitize user input
//	See article at: https://www.wordfence.com/learn/how-to-write-secure-php-code/
// 	Validate, Sanitize, and Escape
//
// Also, see: https://stackoverflow.com/questions/24816/escaping-html-strings-with-jquery
// 	for how to do it in JS/jquery
//
// So, make this a PHP file that can require logging in using CAS via htaccess
// Then make the query.php LDAP call to get array of attributes via LDAP
// Prepopulate form with user info like name, email, phone, but make inputs editable



// Global variables - empty until we populate them with data
var id, fullName, email, phone, campus, justification;
var waitInterval;
const INTERVAL_TIMER = 1000; // msec to wait between interval
const INTERVAL_TIMEOUT = 30; // sec to wait before giving up
var timeoutCounter = 0;
var offices = [];
var requestPlaced = false;	// Flag letting modal know if request was successfully placed

var officeCountsDone = false;
var invalidUser = false;

// Associative arrays are set up as objects in JavaScript
var officeCounts = {};
var officeLookup = {
	"oiss": "Office of Indigenous Student Success",
	"imq": "Office of Inclusion",
	"cie": "Center for International Education",
	"fgen": "First Generation Programs",
	"dos": "Dean of Students CARE"
};


function displayError() {
	$("#error").text("Please correct the errors before submitting the form.");
}
function hideError() {
	$("#error").hide();
}
function clearForm() {
	$("input").val("").removeClass("redOutline");
}
function enableForm() {
	$("form button").removeClass("invisible");
}
function disableForm() {
	//TODO: Add disabling all input fields? 
	$("#name").val("");
	$("#email").val("");
	$("#phone").val("");
	$("#justification").val("");
	$("form button").addClass("invisible");
	$(".loading-indicator").addClass("invisible");
}


// function sendEmailToOffice(officeName, id, name, email, campus, reason, officeRemaining, campusRemaining) {
function sendEmailToOffice(officeName, id, name, email, campus, justification, officeRemaining) {
	console.log("sendemail function called for: " + officeName);

	// Email needs to be done from the PHP server, not from the client.
	$.post("send-email-to-office.php", { office: officeName, userid: id, username: name, useremail: email, campus: campus, justification: justification, officerem: officeRemaining })
		.done(function (data) {
			console.log("data returned by send-email-to-office.php: " + data);
		});
}

function sendEmailToUser(id, name, email, campus) {
	console.log("sendemail function called for: " + name);

	// Email needs to be done from the PHP server, not from the client.
	$.post("send-email-to-user.php", { userid: id, username: name, useremail: email, campus: campus })
		.done(function (data) {
			console.log("data returned by send-email-to-user.php: " + data);
		});
}

function getAllotment(office) {
	var allotment = 0;
	switch (office.toLowerCase()) {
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

function redirectToCline() {
	// Force the screen to clear to give redirect time to complete
	// replace prevents back button from working
	document.body.innerHTML = `<h4>Please wait while we redirect you to the Cline Library...</h4> `
	window.location.replace('https://nau.edu/library');
}

function displayDialog(success, msgTitle, msgText, redirectOnClose = false) {
	console.log("displayDialog fired with success = " + success + ", msgTitle = " + msgTitle + ", msgText = " + msgText);

	// Hide the loading icon
	$('.loading-indicator').css('visibility', 'hidden');

	$("#requestModalTitle").text(msgTitle);
	$("#requestModalText").html(msgText);

	// var modalObj = new bootstrap.Modal(document.getElementById('requestModal'));
	const modalObj = new bootstrap.Modal('#requestModal');

	// Save success value in global var for later when modal closes
	requestPlaced = success;

	// Set up for closing it ahead of time
	$('#requestModal').on('hidden.bs.modal', function (e) {
		console.log("modal hidden fired");

		// If request was placed, take them back to library home page when modal closes, so they don't submit it again by accident or on purpose
		if (requestPlaced) {
			redirectToCline();
			// Force the screen to clear to give redirect time to complete
			// replace prevents back button from working
			// document.body.innerHTML = `<h4>Please wait while we redirect you to the Cline Library...</h4> `
			// window.location.replace('https://nau.edu/library');
		}

		// Check if we're asked to force a redirect to the Cline Library home page
		if (redirectOnClose) {
			redirectToCline();
		} else {
			console.log("disposing of modal");
			modalObj.dispose();
		}

	});

	// Display modal
	modalObj.show();
} //END displayDialog()

// Just for displaying modal for location choice
function displayLocationDialog(success, msgTitle, msgText, redirectOnClose = false) {
	console.log("displayLocationDialog fired with success = " + success + ", msgTitle = " + msgTitle + ", msgText = " + msgText);

	// Hide the loading icon
	$('.loading-indicator').css('visibility', 'hidden');

	$("#requestModalWithLocnTitle").text(msgTitle);
	$("#requestModalWithLocnText").html(msgText);

	// Disable clicking outside of the modal or hitting Esc key, because we want user to answer the question 
	var modalObj = new bootstrap.Modal(document.getElementById('requestModalWithLocn'));


	// Set up click handlers for its buttons
	// Trigger a campus-select change event in order to remove the red border from field
	$(".cline-pickup-flagstaff").on("click", function () {
		console.log("user clicked FLAGSTAFF");
		enableForm();
		$("#campus-select").val("flagstaff").trigger("change");
	});
	$(".cline-pickup-northvalley").on("click", function () {
		console.log("user clicked North Valley");
		enableForm();
		$("#campus-select").val("northvalley").trigger("change");
	});
	$(".cline-pickup-yuma").on("click", function () {
		console.log("user clicked Yuma");
		enableForm();
		$("#campus-select").val("yuma").trigger("change");
	});
	$(".cline-pickup-no").on("click", function () {
		console.log("user clicked NO");
		disableForm();
		redirectToCline();
	});


	// Do this when modal is closed
	$('#requestModalWithLocn').on('hidden.bs.modal', function (e) {
		console.log("modal hidden fired for Location Modal");

		// Check if we're asked to force a redirect to the Cline Library home page
		if (redirectOnClose) {
			redirectToCline();
		} else {
			console.log("disposing of modal");
			modalObj.dispose();
		}

	});

	// Display modal
	modalObj.show();
} //END displayLocationDialog


// It takes a long time to get real-time data, so this function keeps checking until the data is ready
// We have pickup location info too, so make sure there are laptops available at this location
// It uses global variables: offices, officeCounts, id, fullName, email, phone, campus
// Don't process requests for userids already in DB

//TODO: Move all the message titles and text strings to defines.js
function processRequestWhenArraysPopulated() {
	if (!invalidUser) {
		console.log("processRequest called for: " + offices);

		// Valid data if flag has been set indicating we've received response from API about laptop availability
		if (offices.length == 0 || officeCountsDone != true) {
			console.log("Arrays haven't been populated yet");

			// Display loading icons while we wait for AJAX calls to complete
			$('.loading-indicator').css('visibility', 'visible');

			timeoutCounter++;
			if (timeoutCounter > INTERVAL_TIMEOUT) {
				console.log("Timeout occurred before arrays were populated");
				//TODO:  Display error dialog & kill timer
				clearInterval(waitInterval);	// Disable the timer
				// Force a redirect when user closes modal, to prevent them from trying to re-submit
				// displayDialog(false, MSG_TITLE_FAIL, MSG_GENERAL_ERROR, true);
				displayDialog(false, MSG_TITLE_FAIL, MSG_TIMEOUT_ERROR, true);
				disableForm();
			}
		} else {
			console.log("Arrays are ready, process the request");
			clearInterval(waitInterval);	// Disable the timer

			// Initialize some variables
			var msgTitle = "Laptop Request Failed";
			var msgText = "Please contact the Cline Library Ask Us desk for help: (928) 523-2173";
			var success = false;
			var lendingOffice = "";
			var unavailableOffices = [];
			var allotment = 0;
			var officeFound = false;
			var allOffices = "";
			var unavailOffices = "";

			/***************************************************************************** */
			// First, check that laptops are available at user's campus location
			//
			// User's campus is saved in global var, campus, which was normalized to:
			// 		flagstaff, northvalley, yuma
			/***************************************************************************** */
			console.log("global campus var: " + campus);
			var campusRemaining = 0;
			switch (campus) {
				case "flagstaff":
				case "northvalley":
				case "yuma":
					campusRemaining = officeCounts[campus] - officeCounts[campus + "-inuse"];
					console.log("campusRemaining: " + campusRemaining);
					break;
			}

			/*************************************************************************************** */
			// DEBUG TESTING
			// 
			// Force zero laptops at location/campus
			// campusRemaining = 0;
			// console.log("For DEBUG, campusRemaining: " + campusRemaining);
			// 
			/*************************************************************************************** */

			// We can only lend a laptop if there are laptops remaining at desired pickup location
			if (campusRemaining > 0) {

				// Loop through user's offices, then check the used counts to see if there are any left to lend
				// by comparing them to allotments
				for (lendingOffice of offices) {
					console.log("Checking office for availability: " + lendingOffice);
					// Look up how many are already lent for this office (assumes lower case keys coming from PHP)
					let inUse = officeCounts[lendingOffice];
					console.log("laptops already in use by this office: " + inUse);
					// Determine if any are available from this office's allotment
					allotment = getAllotment(lendingOffice);
					console.log("Allotment for office: " + allotment);

					if (inUse < allotment) {
						officeFound = true;
						console.log("officeFound = true fired because inUse < allotment");
						// If laptops are available for this office, no need to keep looping
						break;
					} else {
						// Not enough laptops available for this office. Add it to array of offices without available laptops
						console.log("Laptops not available for office: " + lendingOffice);
						unavailableOffices.push(lendingOffice);
					}
				}

				// Convert offices arrays to comma, separated strings first
				allOffices = offices.join();
				console.log("allOffices: " + allOffices);
				unavailOffices = unavailableOffices.join();

				// If an office was found to satisfy the request, write the request to the database and email the appropriate office
				// lendingOffice holds the office that was found
				if (officeFound) {
					// Make sure the AJAX calls don't run in the loop above or they won't happen fast enough for the loop
					// Save all possible offices to DB for this user, in case we need to try another one later

					// Call is-user-in-db.php again just to make sure they don't already have a requst
					$.when($.get("is-user-in-db.php", { userid: id })).then(function (data) {
						console.log("is-user-in-db.php finished. Returned: " + data);
						var result = data.split(',')[0].trim();
						// console.log("data split to show TRUE/FALSE result too: " + result);
						if (result.toLowerCase() == 'true') {
							// User is already in DB for this year, so don't allow the request
							invalidUser = true;
							disableForm();
							displayDialog(false, MSG_TITLE_FAIL, MSG_DUPLICATE_REQUEST, true);
						} else {
							// User is not in DB yet, so continue with the request
							$.post("db.php", { userid: id, name: fullName, email: email, office: lendingOffice, campus: campus, justification: justification, alloffices: allOffices, unavailable: unavailOffices })
								.done(function (data) {
									let result = JSON.parse(data);
									console.log("data returned by db.php: " + result);
									// Get success or failure
									// let success = result.split(',')[0].trim();
									// Why index 0???
									let success = result.split(',')[0];
									if (success.toLowerCase() == 'success') {
										// We don't want allotment/quota, as that's not what's in use, we want officeCounts[office] & campusRemaining
										let officeRemaining = allotment - officeCounts[lendingOffice] < 0 ? 0 : allotment - officeCounts[lendingOffice];
										console.log("count of laptops left for office " + lendingOffice + " : " + officeRemaining);
										sendEmailToOffice(lendingOffice, id, fullName, email, campus, justification, officeRemaining, campusRemaining);

										// Send email to user notifying them that we are evaluating their application
										sendEmailToUser(id, fullName, email, campus);

										// Should we write to chron_j field here? No, how could we? We don't have a hold yet. chron_j is in the item record.
										// the only way we could keep track of submissions is to use a separate database.
										// Or, maybe using LTL database, look at all the DATE_APPLIED fields and OFFICE fields for a given fiscal year?
										// get-office-counts.php could look at them instead of chron_j fields in Alma? How would it handle requests that
										// aren't approved or requests that aren't picked up by the user? Add a DENY button for offices, which would remove
										// them from the DB? Cancel hold in Remote Circ Utility would have to do the same thing.

										success = true;
										msgTitle = MSG_TITLE_SUCCESS;
										msgText = MSG_REQUEST_RECEIVED;
										console.log("Laptop request placed with office: " + lendingOffice);
									} else {
										success = false;
										msgTitle = MSG_TITLE_FAIL;
										msgText = MSG_GENERAL_ERROR;
										console.log("db.php returned an Error");
									}

									// We have the lending office, msg strings will hold appropriate values
									console.log("lendingOffice outside of for loop: " + lendingOffice);
									displayDialog(success, msgTitle, msgText);
								});
						}
					});
				} else {
					// No office was found to satisfy the request
					let allOffices = offices.join(',');
					console.log("no office was found for request, allOffices: " + allOffices);

					//JACK: Add a check so we don't keep writing the same user to database. 
					// If we've rejected them for the current year, we shouldn't keep adding them.
					$.when($.get("is-user-in-db.php", { userid: id })).then(function (data) {
						console.log("is-user-in-db.php called when no offices found, returned: " + data);
						var result = data.split(',')[0].trim();
						if (result.toLowerCase() == 'true') {
							// User is already in DB for this year, so don't add any more entries for them
							invalidUser = true;
							lendingOffice = "";
							disableForm();
							// displayDialog(false, MSG_TITLE_FAIL, MSG_DUPLICATE_REQUEST, true);
							displayDialog(false, MSG_TITLE_FAIL, MSG_NO_LAPTOPS, true);
						} else {
							// User not yet in database, write to DB indicating no laptops were available for student's office
							$.post("db-insert-no-laptops-at-office.php", { userid: id, name: fullName, email: email, office: lendingOffice, justification: justification, campus: campus, alloffices: allOffices, unavailable: unavailOffices })
								.done(function (data) {
									let result = JSON.parse(data);
									console.log("data returned by db-insert-no-laptops-at-office.php: " + result);
									lendingOffice = "";
									displayDialog(false, MSG_TITLE_FAIL, MSG_NO_LAPTOPS);
								});

						}
					});

					// Write to database indicating no laptops were available for student's office
					// console.log("justification before db-insert-no-laptops-at-office: " + justification);
					// $.post("db-insert-no-laptops-at-office.php", { userid: id, name: fullName, email: email, office: lendingOffice, justification: justification, campus: campus, alloffices: allOffices, unavailable: unavailOffices })
					// 	.done(function(data) {
					// 		let result = JSON.parse(data);
					// 		console.log("data returned by db-insert-no-laptops-at-office.php: " + result);
					// 		lendingOffice = "";
					// 		displayDialog(false, MSG_TITLE_FAIL, MSG_NO_LAPTOPS);
					// 	});

				}

			} else {
				// We can't lend a laptop if there aren't any remaining at user's desired pickup location

				// Convert array to string of comma-separated values
				let allOffices = offices.join(',');

				// Write to database with a Denial indicating no laptops at campus/location
				console.log("justification before db-insert-no-laptops-at-campus: " + justification);
				$.post("db-insert-no-laptops-at-campus.php", { userid: id, name: fullName, email: email, office: offices[0], justification: justification, campus: campus, alloffices: allOffices })
					.done(function (data) {
						let result = JSON.parse(data);
						console.log("data returned by db-insert-no-laptops-at-campus.php: " + result);
						displayDialog(false, MSG_TITLE_FAIL, MSG_NONE_AT_LOCATION);
					});

			}
		}
	}
}


// validateForm()
//	Make sure all the fields are filled out
//  If a field is not filled out, highlight it in red and display an error message to user
// Returns:
//	false - form is not valid
//  true - form is valid
function validateForm() {
	var isTooLong = $("#justification").val().length > 450 ? true : false;
	if ($("#name").val() == "" || $("#id").val() == "" || $("#email").val() == "" || $("#phone").val() == "" || $("#campus-select").val() == "unknown" || $("#justification").val() == "") {

		// Set red outline if input field is missing
		$("input[type=text]").each(function (i) {
			if ($(this).val() == "") {
				$(this).addClass("redOutline");
			}
		});

		// Also set red outline on pickup location if it's not selected
		// This sometimes get set if user is prompted to verify they can pick up a laptop in AZ
		if ($("#campus-select").val() == "unknown") {
			$("#campus-select").addClass("redOutline");
		}
		return false;
	} else {
		if (isTooLong) {
			$("#justification").addClass("redOutline");
			return false;
		}
		return true;
	}
}

// This validates a date in the format Year-Month-Day, where 1 or 2 digit months and days are allowed
String.prototype.isValidDate = function () {
	var YmdDateRe = new RegExp("^([0-9]{4})-([0-9]{1,2})-([0-9]{1,2})$");
	var matches = YmdDateRe.exec(this);
	if (!matches) return false;

	var composedDate = new Date(matches[1], (matches[2] - 1), matches[3]);
	return ((composedDate.getMonth() == (matches[2] - 1)) &&
		(composedDate.getDate() == matches[3]) &&
		(composedDate.getFullYear() == matches[1]));
}

$(document).ready(function () {
	// Disable this code
	disableForm();
	return false;


	clearForm();

	// Block the form outside of the application dates

	var userId = '';

	// Get current date
	var today = new Date();
	var todayString = today.toLocaleDateString('en-US');
	console.log("Today's date: " + todayString); 		// displays like this: 9/19/2023
	var year = today.getFullYear();

	// Determine the allowable timeframe for applying using the default dates and the current year
	// NOTE: If it needs to use academic year instead of calendar year, change this code so that it
	// knows which academic year we're in.
	var startMo = APPN_START_DATE.split('/')[0];
	var startDay = APPN_START_DATE.split('/')[1];

	// JavaScript months are zero-based in Date object
	// If you specify the time, it will set the date/time using local time; else, it will use midnight UTC, which could be different date in AZ
	// var startDate = new Date(year, startMo-1, startDay, 12, 0, 0);

	//JACK: Change start time
	var startDate = new Date(year, startMo - 1, startDay, 8, 0, 0);

	var endMo = APPN_END_DATE.split('/')[0];
	var endDay = APPN_END_DATE.split('/')[1];

	//JACK: Change End time
	// var endDate = new Date(year, endMo-1, endDay, 12, 0, 0);
	var endDate = new Date(year, endMo - 1, endDay, 17, 0, 0);

	console.log("calculated startDate: " + startDate);
	console.log("calculated endDate: " + endDate);


	//JACK: START OF DATE OVERRIDES
	// FOR TESTING DATE and other OVERRIDES in the URL, e.g., start=2023-06-20&end=2023-10-01
	// why didn't I just set an override flag?, e.g., override=true  
	const urlSearchParams = new URLSearchParams(window.location.search);
	const params = Object.fromEntries(urlSearchParams.entries());
	// var overrideStartDate = params['start'];
	// var overrideEndDate = params['end'];
	var overrideUserId = params['test123uid'];
	// console.log("overrideUserId: " + overrideUserId);
	// console.log("overrideStartDate: " + overrideStartDate);
	// console.log("overrideEndDate: " + overrideEndDate);

	// // If start dates were defined, override defaults in this file with URL parameters
	// if( typeof overrideStartDate !== 'undefined' && typeof overrideEndDate !== 'undefined' ) {
	// 	console.log("URL parameters are defined to override the dates");
	// 	if( overrideStartDate.isValidDate() && overrideEndDate.isValidDate() ) {
	// 		// Add time so that Date object takes into account local time
	// 		startDate = new Date(overrideStartDate + " 08:00:00");
	// 		endDate = new Date(overrideEndDate + " 17:00:00");
	// 	} else {
	// 		console.log("Invalid date, using defaults");
	// 	}
	// }
	// Display updated start and end dates
	// console.log("startDate: " + startDate); 	// displays like this: Fri Aug 15 2025
	// console.log("endDate: " + endDate); 		// displays like this: Tue Sep 30 2025
	//END OF DATE OVERRIDES


	// JACK: FOR TESTING ONLY: Use user id defined in URL parameter
	if (typeof overrideUserId !== 'undefined') {
		console.log("user id: " + userId);
		userId = overrideUserId;
	} else {
		console.log("userId of current user: " + currentUser);
		userId = currentUser;
	}
	// END OF DATE OVERRIDE TESTING


	// currentUser was captured from user's CAS authentication in application.php
	// userId = currentUser;

	// Make sure date is within the correct timeframe

	// We no longer check to see whether it's before or after the application period, but just display\
	// the same message in either case.
	//
	// if(today < startDate) {
	// 	console.log("Sorry, you applied before the application period begins.");
	// 	displayDialog(false, MSG_TITLE_FAIL, MSG_APPN_TOO_EARLY, true);
	// 	disableForm();
	// 	clearInterval(waitInterval);	// Disable the timer
	// } else if (today > endDate) {
	// 	// I'm not sure if this is necessary, but in case the form is still open, people will get this error.
	// 	console.log("Sorry, the application period has ended.");
	// 	displayDialog(false, MSG_TITLE_FAIL, MSG_APPN_TOO_LATE, true);
	// 	disableForm();
	// 	clearInterval(waitInterval);	// Disable the timer
	// } else {

	if (today < startDate || today > endDate) {
		console.log("User applied outside the application window");
		displayDialog(false, MSG_TITLE_FAIL, MSG_APPN_PERIOD_CLOSED, true);
		disableForm();
		clearInterval(waitInterval);	// Disable the timer
	} else {
		console.log("You're in the correct application timeframe");

		// Get user info via LDAP
		$.get("ldap.php", { uid: userId })
			.done(function (data) {
				console.log("data from ldap.php: " + data);
				var user = JSON.parse(data);
				console.log("user['offices']: " + user['offices']);

				// Very that ldap.php returned success. Otherwise, user data is not valid.
				if (user['result'] == 'SUCCESS') {

					// Pre-fill fields with LDAP info
					id = user['id'];
					fullName = user['name'];
					email = user['email'];
					phone = user['phone'];
					let error = user['error'];
					campus = user['campus'].toLowerCase();
					$("#name").val(fullName);
					$("#id").val(id);
					$("#email").val(email);
					$("#phone").val(phone);
					$("#justification").val(justification);

					// Try to guess user's location:
					// Make user choose a location if we don't detect one of the available pickup locations
					if (campus === "flagstaff" || campus === "northvalley" || campus === "yuma") {
						$("#campus-select").val(campus);
					} else {
						$("#campus-select").val("unknown");
					}
					console.log("id: " + id);
					console.log("fullName: " + fullName);
					console.log("email: " + email);
					console.log("phone: " + phone);
					console.log("justification: " + justification);
					console.log("error: " + error);
					console.log("campus: " + campus);

					offices = user['offices'];
					if (offices.length == 0) {
						console.log("error: cannot process request");
						throw 'Cannot process request';
					}
					console.log("user belongs to these offices: " + offices);

					/********************************************************************** */
					//JACK: Temporarily check if CIE/international and block applications
					// offices holds an array of strings. CIE should just have one string, "cie"
					// if(offices.includes("cie")) {
					// 	console.log("No laptops remaining (CIE)");
					// 	//exit with error
					// 	disableForm();
					// 	displayDialog(false, MSG_TITLE_FAIL, MSG_NO_LAPTOPS, true);
					// }

					// Check if userid is already in database
					// Check only for this year, so we don't exclude previous year requests: added change to "is-user-in-db.php"
					$.when($.get("is-user-in-db.php", { userid: id })).then(function (data) {
						console.log("is-user-in-db.php finished. Returned: " + data);
						var result = data.split(',')[0].trim();
						// console.log("data split to show TRUE/FALSE result too: " + result);
						if (result.toLowerCase() == 'true') {
							invalidUser = true;
							disableForm();
							displayDialog(false, MSG_TITLE_FAIL, MSG_DUPLICATE_REQUEST, true);
						} else {
							// User is not in DB yet, so continue with the request

							// Check if user is an eligible student. If not, display error and exit.
							if (user['eligible'] === 'false') {
								console.log("user is not an eligible student");
								disableForm();
								displayDialog(false, MSG_TITLE_FAIL, MSG_INVALID_STUDENT, true);

								// Check if user is out of state and if so, display message and exit
							} else if (user['country'] != 'USA' || user['state'] != 'AZ') {
								console.log("user is out of state");
								// disableForm();
								// Allow modal to come back after running:
								displayLocationDialog(false, MSG_TITLE_FAIL, MSG_OUT_OF_STATE, false);
								// displayLocationDialog(false, MSG_TITLE_FAIL, MSG_OUT_OF_STATE, true);

								// User says they can pick up the laptop at an NAU location
								enableForm();

							} else {
								// User is eligible and within AZ, continue processing form
								enableForm();
							}

						}
					});


					// Get current year laptops in use by office
					$.when($.get("get-office-counts.php")).then(function (officeCountsJson) {
						// The API is super slow and has to do 4 iterations, so it may take 15 seconds!
						console.log("# in use by offices (JSON): " + officeCountsJson);
						officeCounts = JSON.parse(officeCountsJson);
						officeCountsDone = true;						// Set flag letting timer function know we have valid data
					});

				} else {
					// Error: couldn't get user info via LDAP
					// Display an error and disable the form--we cannot get user's info without their LDAP info
					// On close, return to Cline home page
					disableForm();
					displayDialog(false, MSG_TITLE_FAIL, MSG_ACCT_NOT_FOUND, true);
				}
			})
			.fail(function () {
				// Can't read user info from LDAP
				disableForm();
			})
			.always(function () {
				// In case there's anything we need to do all the time
			});

	} // end of get ldap


	$("#campus-select").on("blur", function () {
		if ($(this).val() == "" || $(this).val() == "unknown") {
			$(this).addClass("redOutline");
		} else {
			$(this).removeClass("redOutline");
		}
	});
	$("#campus-select").on("change", function () {
		campus = $(this).val();
		if ($(this).val() == "" || $(this).val() == "unknown") {
			$(this).addClass("redOutline");
		} else {
			$(this).removeClass("redOutline");
		}
		console.log("campus changed to: " + campus);
	});

	// Combine all input fields but email, because we'll check for a proper email address format,
	// and phone because we'll handle area code-prefix-number format
	$("#name, #id, #justification, #phone").on("blur", function () {
		if ($(this).val() == "") {
			$(this).addClass("redOutline");
		} else {
			$(this).removeClass("redOutline");
		}
	});

	$("#email").on("blur", function () {
		var email = new RegExp('^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,4}$');
		if (email.test(this.value)) {
			$(this).removeClass("redOutline");
		} else {
			$(this).addClass("redOutline");
		}
	});

	//
	// We need to have already determined which offices user is eligible for and how many laptops have already
	// been doled out to each office, so:
	// Global Variables as Input: 
	// 	offices
	//  officeCounts
	//	fullName
	//	id
	//	email
	//	justification
	//	phone
	//	campus
	//
	$("#submit").on("click", function (e) {
		e.preventDefault();
		console.log("submit button fired");

		//TODO: Don't allow submit unless all fields have values
		if (!validateForm()) {
			console.log("validateForm failed!");

			//TODO: block the submission from continuing
			displayDialog(false, MSG_TITLE_FAIL, MSG_INCOMPLETE_FORM, false);

		} else {

			// Get latest values that user might have entered
			id = $("#id").val();
			fullName = $("#name").val();
			email = $("#email").val();
			phone = $("#phone").val();
			justification = $("#justification").val();

			// Get the selected item from a select dropdown
			campus = $("#campus-select").val();
			// campus = $("#campus-select :selected").text();	// This gets text value, not code

			//TODO: Make sure form values are up to date. User may have altered form inputs
			console.log("id: " + id);
			console.log("fullName: " + fullName);
			console.log("email: " + email);
			console.log("phone: " + phone);
			console.log("justifiication: " + justification);
			console.log("campus: " + campus);

			// Check whether arrays have been populated
			// Make this a timer, and give it a long time before giving up
			// waitInterval = setInterval(processRequestWhenArraysPopulated, INTERVAL_TIMER);
		}
	});



	// This is a simpler version that just takes digits without dashes
	// $("input[name='phone']").keyup(function() {
	// 	$(this).val($(this).val().replace(/^(\d{3})(\d{3})(\d+)$/, "$1-$2-$3"));
	// });

	// Using inputmaask plugin
	var phones = [{ "mask": "###-###-####" }, { "mask": "###-###-####" }];
	$('#phone').inputmask({
		mask: phones,
		greedy: false,
		definitions: { '#': { validator: "[0-9]", cardinality: 1 } }
	});

	$("#phone").on("blur", function () {
		var phone = new RegExp('^[0-9]{3}-[0-9]{3}-[0-9]{4}$');
		if (phone.test(this.value)) {
			$(this).removeClass("redOutline");
		} else {
			$(this).addClass("redOutline");
		}
	});

	// Don't display error until user hits submit


});
