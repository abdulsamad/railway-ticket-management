<?php
	require __DIR__ . '/includes/app.php';

	// Destroying All Sessions
	if(session_destroy()){
		header("Location: index.php");
	}
?>