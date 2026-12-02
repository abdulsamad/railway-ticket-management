<?php
	require __DIR__ . '/includes/app.php';

	// Sign-out is a POST with the CSRF token (the nav's Sign out button), so no
	// other site can sign people out by linking here.
	if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
		$_SESSION = [];
		session_destroy();
	}
	redirect('./?signed-out');
