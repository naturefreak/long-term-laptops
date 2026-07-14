// Defines used by more than one other file
// Note that naming convention has to be ALLOT_ + code-for-office
// where code-for-office is: oiss, imq, cie, fgen, dos

// Original allotments for FY24:
// const ALLOT_OISS = 25;
// const ALLOT_IMQ = 70;
// const ALLOT_CIE = 60;
// const ALLOT_FGEN = 70;
// const ALLOT_DOS = 85;

// Modified allotments, as of 8/23/2024:
// const ALLOT_OISS = 40;
// const ALLOT_IMQ = 70;
// const ALLOT_CIE = 60;
// const ALLOT_FGEN = 70;
// const ALLOT_DOS = 70;

// Modified allotments, as of 9/12/2024:
// const ALLOT_OISS = 50;
// const ALLOT_IMQ = 70;
// const ALLOT_CIE = 60;
// const ALLOT_FGEN = 60;
// const ALLOT_DOS = 70;

// Modified allotments, as of 8/14/2025:
const ALLOT_OISS = 50;
const ALLOT_IMQ = 85;
const ALLOT_CIE = 70;
const ALLOT_FGEN = 50;
const ALLOT_DOS = 65;


export {
	ALLOT_OISS,
	ALLOT_IMQ,
	ALLOT_CIE,
	ALLOT_FGEN,
	ALLOT_DOS,
}

// Appliations will only be allowed between start and end dates. If outside of those times, an info screen will display.
// The Open Start Date is the date in which the laptops will go on a first-come, first-served basis.
// Use Month/Day format (no year)
const APPN_START_DATE = '8/15';
const APPN_END_DATE = '9/30';
const OPEN_START_DATE = '10/1';
export { APPN_START_DATE, APPN_END_DATE, OPEN_START_DATE }


const MSG_TITLE_SUCCESS = "Laptop request received";
// const MSG_TITLE_FAIL = "Sorry, unable to place your request";
const MSG_TITLE_FAIL = "Unable to place your request";
const MSG_REQUEST_RECEIVED = "We have received your application for a long term laptop and it has been forwarded to the approving department.  Please allow five (5) business days for the department to review your application and respond with a decision.";
const MSG_NO_LAPTOPS = "<p>Thank you for applying. Unfortunately, due to high demand, we have no laptops available at this time.</p><p>Please visit the Cline Library's <a href='https://nau.edu/library/laptops-equipment/'>Laptops & Equipment</a> page to view options for short-term laptop loans. You may check back after October 1st to see if any long-term laptops have become available. Please contact the Cline Library Ask Us desk if you have any questions: (928) 523-2173</p>";
const MSG_NONE_AT_LOCATION = "<p>Thank you for applying. Unfortunately, we have no laptops available at your location.<p><p>Please contact the Cline Library Ask Us desk if you have any questions: (928) 523-2173</p>";
const MSG_GENERAL_ERROR = "There was an error processing your application. Please contact the Ask Us desk for assistance: (928) 523-2173";
const MSG_TIMEOUT_ERROR = "There was an error processing your application (timeout trying to get office counts). Please contact the Ask Us desk for assistance: (928) 523-2173";
const MSG_INVALID_STUDENT = "Our records indicate that you are not currently an enrolled NAU student. As such, you are unfortunately <strong>not</strong> eligible for this program.<br><br>Please contact the Cline Library Ask Us desk at (928) 523-2173 if you feel this is an error or for additional assistance.";
const MSG_DUPLICATE_REQUEST = "You appear to have already made a request for a long-term laptop. Your existing request will be processed in the order in which it came, and you will be notified shortly.";
const MSG_ACCT_NOT_FOUND = "Unfortunately, we were unable to find your account.<br><br>Please contact the Cline Library Ask Us desk at (928) 523-2173 for assistance.";
const MSG_INCOMPLETE_FORM = "All fields are required. Please fill in any missing values and limit description of laptop need to 1-2 sentences. Then, resubmit the form.";
const MSG_OUT_OF_STATE = "This program is only open to students living near one of the NAU campus pickup locations. It looks like you are not near one of the locations.<br><br>If this is an error, are you able to travel to one of the pickup locations in Arizona (Flagstaff, Yuma, or Phoenix North Valley)?";
const MSG_APPN_PERIOD_CLOSED = `
		<p>Sorry, the application period for long-term laptops is now closed.</p>
		<p>Applications are accepted from <strong>${APPN_START_DATE} to ${APPN_END_DATE}</strong>.</p>
		<p>Laptops may be available on a first-come, first-served basis from ${OPEN_START_DATE} through the end of the Spring Term. 
		To enquire about a long-term laptop loan outside of the application period:</p>
		<ul>
		<li>Flagstaff students may check availability by calling the <a href='https://nau.edu/library'>Cline Library Ask Us desk</a> at (928) 523-2173.</li>
		<li>Phoenix and Yuma students should send an email to <a href='mailto:laptoploans@nau.edu'>laptoploans@nau.edu</a>
		</ul>
		`;
const MSG_APPN_TOO_EARLY = `
		<p>Sorry, the application period has not yet begun. Please come back during the application window, 
		${APPN_START_DATE} to ${APPN_END_DATE} </p>
		<p>Please visit the <a href='https://nau.edu/library/long-term-laptop-loans/'>Long-term Laptop info page</a>
		or contact the <a href='https://nau.edu/library'>Cline Library Ask Us desk</a> if you need further assistance: (928) 523-2173</p>
		`;
const MSG_APPN_TOO_LATE = `
		<p>Sorry, the application period ended on ${APPN_END_DATE}. If there are any laptops remaining, they will be available on a first-come, 
		first serve basis after ${OPEN_START_DATE}. To enquire about a long-term laptop loan after ${OPEN_START_DATE}:</p>
		<ul>
		<li>Flagstaff students should visit the <a href='https://nau.edu/library'>Cline Library Ask Us desk</a> during open hours.</li>
		<li>Statewide students should send an email to <a href='mailto:laptoploans@nau.edu'></a>
		</ul>
		<p>Please contact the <a href='https://nau.edu/library'>Ask Us desk</a> if you need further assistance: (928) 523-2173</p>
		`;
// const MSG_APPN_TOO_LATE = `
// 		<p>Sorry, the application period has ended. If there are any laptops remaining, they will be available on a first-come, 
// 		first serve basis at the Cline Library Ask Us desk beginning ${OPEN_START_DATE}. See our <a href='https://nau.edu/library'>website</a> for open hours.</p>
// 		<p>Please contact the Ask Us desk if you need further assistance: (928) 523-2173</p>
// 		`;
const MSG_NO_OFFICES_AVAIL = `
		<p>Sorry, there are no laptops remaining. Please refer the student to the Cline Library's <a href='https://nau.edu/library/laptops-equipment/'>Laptops & Equipment</a> 
		page to view options for short-term (3-day) laptop loans. They may also check back after ${OPEN_START_DATE} to see if any long-term laptops 
		have become available. Otherwise, ask them to contact the Cline Library Ask Us desk if they have any questions: (928) 523-2173</p>
		`;

export {
	MSG_TITLE_SUCCESS,
	MSG_TITLE_FAIL,
	MSG_REQUEST_RECEIVED,
	MSG_NO_LAPTOPS,
	MSG_NONE_AT_LOCATION,
	MSG_GENERAL_ERROR,
	MSG_TIMEOUT_ERROR,
	MSG_INVALID_STUDENT, 
	MSG_DUPLICATE_REQUEST,
	MSG_ACCT_NOT_FOUND,
	MSG_INCOMPLETE_FORM, 
	MSG_OUT_OF_STATE, 
	MSG_APPN_PERIOD_CLOSED,
	MSG_APPN_TOO_EARLY,
	MSG_APPN_TOO_LATE,
	MSG_NO_OFFICES_AVAIL,
}

