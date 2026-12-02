<?php
	require __DIR__ . '/../includes/app.php';

	if (isset($_SESSION['admin_uid'])) {
		redirect('dashboard');
	}

	$error = '';
	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		if (!csrf_valid()) {
			$error = 'Your session expired. Please try again.';
		} else {
			$adminUid = authenticate($conn, 'admin', trim(post_string('adminUidorPhone')), post_string('password'));
			if ($adminUid === null) {
				$error = "That username or phone number and password don't match. Check them and try again.";
			} else {
				// New session id on login prevents session fixation.
				session_regenerate_id(true);
				$_SESSION['admin_uid'] = $adminUid;
				redirect('dashboard');
			}
		}
	}
?>
<?php page_start('Admin sign in', ['base' => '../']); ?>
	<section class="auth">
		<div class="container auth-grid">
			<div class="auth-intro">
				<?php echo signboard('Station office') ?>
				<p>Staff sign in to see every journey ticket and season pass booked on <?php echo e(CITY['name']) ?>.</p>
			</div>
			<div class="auth-card">
				<h1>Admin sign in</h1>
				<p class="lede">Use your admin username or phone number.</p>
				<?php if ($error !== '') { ?>
				<div class="notice notice-error" role="alert"><?php echo icon('close') ?><span><?php echo e($error) ?></span></div>
				<?php } ?>
				<form action="./" method="POST" class="stack">
					<?php echo csrf_field() ?>
					<div class="form-floating">
						<input type="text" class="form-control" id="login" name="adminUidorPhone" placeholder="Username or phone" value="<?php echo e(post_string('adminUidorPhone')) ?>" autocomplete="username" autocapitalize="none" spellcheck="false" required>
						<label for="login">Username or phone</label>
					</div>
					<div class="form-floating password-field">
						<input type="password" class="form-control" id="password" name="password" placeholder="Password" autocomplete="current-password" required>
						<label for="password">Password</label>
						<button type="button" class="reveal" data-reveal="password" aria-pressed="false" aria-label="Show password"><?php echo icon('visibility') ?></button>
					</div>
					<button type="submit" class="btn btn-go w-100"><?php echo icon('login') ?>Sign in</button>
				</form>
				<p class="auth-switch">Booking a journey? <a href="../">Passenger sign in</a></p>
			</div>
		</div>
	</section>
<?php page_end(['base' => '../']); ?>
