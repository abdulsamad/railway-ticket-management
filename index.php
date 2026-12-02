<?php
	require __DIR__ . '/includes/app.php';

	if (isset($_SESSION['uid'])) {
		redirect('user');
	}

	$error = '';
	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		if (!csrf_valid()) {
			$error = 'Your session expired. Please try again.';
		} else {
			$uid = authenticate($conn, 'users', trim(post_string('uidorPhone')), post_string('password'));
			if ($uid === null) {
				$error = "That username or phone number and password don't match. Check them and try again.";
			} else {
				// New session id on login prevents session fixation.
				session_regenerate_id(true);
				$_SESSION['uid'] = $uid;
				redirect('user');
			}
		}
	}
?>
<?php page_start('Sign in'); ?>
	<section class="auth">
		<div class="container auth-grid">
			<div class="auth-intro">
				<?php echo signboard(CITY['tagline']) ?>
				<p>Book a journey ticket or a season pass before you reach the station, then show its QR code to the ticket checker.</p>
			</div>
			<div class="auth-card">
				<h1>Sign in</h1>
				<p class="lede">Use your username or phone number.</p>
				<?php if ($error === '' && isset($_GET['signed-out'])) { ?>
				<div class="notice notice-success" role="status"><?php echo icon('check') ?><span>You've signed out.</span></div>
				<?php } ?>
				<?php if ($error !== '') { ?>
				<div class="notice notice-error" role="alert"><?php echo icon('close') ?><span><?php echo e($error) ?></span></div>
				<?php } ?>
				<form action="./" method="POST" class="stack">
					<?php echo csrf_field() ?>
					<div class="form-floating">
						<input type="text" class="form-control" id="login" name="uidorPhone" placeholder="Username or phone" value="<?php echo e(post_string('uidorPhone')) ?>" autocomplete="username" autocapitalize="none" spellcheck="false" required>
						<label for="login">Username or phone</label>
					</div>
					<div class="form-floating password-field">
						<input type="password" class="form-control" id="password" name="password" placeholder="Password" autocomplete="current-password" required>
						<label for="password">Password</label>
						<button type="button" class="reveal" data-reveal="password" aria-pressed="false" aria-label="Show password"><?php echo icon('visibility') ?></button>
					</div>
					<button type="submit" class="btn btn-go w-100"><?php echo icon('login') ?>Sign in</button>
				</form>
				<p class="auth-switch">New to <?php echo e(CITY['name']) ?>? <a href="register">Create an account</a></p>
				<p class="auth-switch">Have a ticket number? <a href="check">Check a ticket</a></p>
			</div>
		</div>
	</section>
<?php page_end(); ?>
