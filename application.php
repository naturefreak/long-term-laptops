<!DOCTYPE html>
<html lang="en">
<head>
	<title>Long-term Laptop Application Form </title>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<!-- Prevent cached copies of code with next 3 lines: -->
	<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
	<meta http-equiv="Pragma" content="no-cache">
	<meta http-equiv="Expires" content="0">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link rel="shortcut icon" href="favicon.ico" type="image/x-icon">
  	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
	<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.4/jquery.min.js"></script>
	<!-- Moved the JavaScript reference to the bottom of the file  -->
	<!-- inputmask plugin is to help users format their phone number properly -->
	<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.inputmask/3.1.62/jquery.inputmask.bundle.js"></script>
</head>
<style>
.redOutline {
	border-color: red;
	border-width: medium;
}
.loading-indicator { 
	visibility: hidden;
}
</style>
<body>
<div class="container mt-3">
	<h1>Apply for a Long-term Laptop</h1>
	<p>In partnership with the Cline Library, Information Technology Services, and the Office of Student Affairs, 
		students may apply for a Dell Latitude 3410 laptop to be loaned for an academic year (due May 30). 
		Applications are reviewed and approved through the Office of Student affairs and will be selected based on 
		individual circumstance and/or financial need.
	</p>

	<!-- Warning card explaining that this is not a delivery service -->
	<div class="row">
		<div class="col-md-6">
			<div class="card text-dark bg-warning mb-3">
				<div class="card-header">
					<h4>Arizona pickup required!</h4>
				</div>
				<div class="card-body">
					<p class="card-text">You may only receive a laptop if you are able to physically travel to one of the Arizona locations in the dropdown menu.
					If you live outside of Arizona or any of the pickup locations, this service is not available to you. This is NOT a delivery service.
					</p>
				</div>
			</div>
		</div>
	</div>
	

	<p>All fields are required.</p>

	<form id="applicationForm" action="#" method="POST" role="form" class="form-horizontal">
		<div id="error"></div>
		<!-- Location selection goes here -->
		<div>
			<select class="form-select mb-4" id="campus-select" aria-label="Select pickup location" autofocus>
				<option value="unknown" selected>Pickup location (you must be able to pick up and drop off laptop at chosen location)</option>
				<option value="flagstaff">Cline Library @ NAU Flagstaff</option>
				<option value="northvalley">NAU Phoenix North Valley</option>
				<option value="yuma">NAU Yuma</option>
			</select>
		</div>
		<!-- END Location selection -->
		<div class="form-floating mb-3 mt-3">
			<input type="text" class="form-control" id="name" placeholder="Enter Name" name="name">
			<label for="name">Name</label>
		</div>
		<div class="form-floating mb-3 mt-3">
			<input type="text" class="form-control" id="id" placeholder="Enter Student ID" name="id">
			<label for="name">Student ID (abc123)</label>
		</div>
		<div class="form-floating mb-3 mt-3">
			<input type="text" class="form-control" id="email" placeholder="Enter email" name="email">
			<label for="email">Email (abc123@nau.edu)</label>
		</div>
		<div class="form-floating mb-3 mt-3">
			<input type="text" class="form-control" id="phone" placeholder="Enter U.S. phone number" name="phone">
			<label for="phone">Phone (U.S. only)</label>
		</div>
		<div class="form-floating mb-3 mt-3">
			<input type="text" class="form-control" id="justification" placeholder="Tell us why you need a long-term laptop" name="justification">
			<label for="phone">Describe why you need a long-term laptop</label>
		</div>

		<div class="mb-4">
			<button id="submit" type="submit" class="btn btn-primary invisible">Submit</button>
			<span class="ms-2 loading-indicator">Processing. It may take a moment for this to process...</span>
			<img src="loading-icon.gif" class="ms-2 loading-indicator">
		</div>
	</form>

</div>

<?php $user = $_SERVER['REMOTE_USER']; ?>


<!-- Modal goes here to provide feedback to user -->
<!-- Can we reuse anything in these modals? -->

<div id="requestModal" class="modal" tabindex="-1" aria-labelledby="requestModal" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 id="requestModalTitle" class="modal-title">Long-term Laptop Request</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p id="requestModalText">Placeholder</p>
      </div>
      <div id="cline-modal-footer-1" class="modal-footer">
        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!-- Hide the close button for this modal, as we want users to choose one of the answers -->
<!-- Disable clicking outside of the modal or hitting Esc key, because we want user to answer the question -->
<div id="requestModalWithLocn" class="modal" tabindex="-1" data-bs-keyboard="false" data-bs-backdrop="static" aria-labelledby="requestModalWithLocn" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 id="requestModalWithLocnTitle" class="modal-title">Long-term Laptop Request</h5>
      </div>
      <div class="modal-body">
        <p id="requestModalWithLocnText">Placeholder</p>
      </div>
      <div id="cline-modal-footer-2" class="modal-footer">
        <button type="button" class="btn btn-primary cline-pickup-no" data-bs-dismiss="modal">No, I don't live near one of the locations</button>
        <button type="button" class="btn btn-secondary cline-pickup-flagstaff" data-bs-dismiss="modal">Yes, I can pick it up in Flagstaff, Arizona</button>
        <button type="button" class="btn btn-secondary cline-pickup-northvalley" data-bs-dismiss="modal">Yes, I can pick it up at Phoenix North Valley Campus, Arizona</button>
        <button type="button" class="btn btn-secondary cline-pickup-yuma" data-bs-dismiss="modal">Yes, I can pick it up in Yuma, Arizona</button>
      </div>
    </div>
  </div>
</div>

<script>
	var currentUser = '<?php echo $user;?>';
	console.log("userId of current user: " + currentUser);
</script>

<!-- module is required to allow JS to import other JS files -->
<script type="module" src="application.js"></script>

</body>
</html>