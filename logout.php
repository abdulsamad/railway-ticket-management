<?php
	require __DIR__ . '/includes/app.php';

	$_SESSION = [];
	session_destroy();
	redirect('index.php');
