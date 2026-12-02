<?php
	require __DIR__ . '/includes/app.php';

	$error = '';
	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$uid = trim(post_string('uid'));
		$phone = trim(post_string('phone'));
		$password = post_string('password');

		if (!csrf_valid()) {
			$error = 'Your session expired. Please try again.';
		} elseif (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $uid)) {
			$error = 'Choose a username of 3-50 characters: letters, numbers, dot, dash or underscore.';
		} elseif (!preg_match('/^[0-9]{7,15}$/', $phone)) {
			$error = 'Enter a phone number of 7 to 15 digits, without spaces.';
		} elseif (strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
			// bcrypt reads only the first 72 bytes and rejects NUL characters.
			$error = 'Choose a password of 8 to 72 characters.';
		} else {
			// Sign-in accepts a username or a phone, so neither value may match any existing username or phone.
			$taken = $conn->execute_query('SELECT uid, phone FROM users WHERE uid IN (?, ?) OR phone IN (?, ?)', [$uid, $phone, $uid, $phone])->fetch_all(MYSQLI_ASSOC);
			$usernameTaken = array_filter($taken, fn ($user) => in_array($uid, [$user['uid'], $user['phone']], true));

			if ($usernameTaken) {
				$error = 'That username is taken. Choose a different one.';
			} elseif ($taken) {
				$error = 'That phone number is already registered. Sign in with it, or use a different number.';
			} else {
				$hash = password_hash($password, PASSWORD_DEFAULT);
				$trnDate = date('Y-m-d H:i:s');
				$stmt = $conn->prepare('INSERT INTO users (uid, password, phone, trn_date) VALUES (?, ?, ?, ?)');
				$stmt->bind_param('ssss', $uid, $hash, $phone, $trnDate);
				try {
					$stmt->execute();
					// Signed in straight away, with a new session id as at sign-in.
					session_regenerate_id(true);
					$_SESSION['uid'] = $uid;
					redirect('user?welcome=1');
				} catch (mysqli_sql_exception $e) {
					error_log('Registration failed: ' . $e->getMessage());
					$error = "Your account couldn't be created. Please try again.";
				}
			}
		}
	}
?>
<?php page_start('Create account'); ?>
	<section class="auth">
		<div class="container auth-grid">
			<div class="auth-intro">
				<?php echo signboard(CITY['tagline']) ?>
				<p>One account keeps every journey ticket and season pass you book, with its QR code ready on your phone.</p>
			</div>
			<div class="auth-card">
				<h1>Create account</h1>
				<p class="lede">It takes a few seconds.</p>
				<?php if ($error !== '') { ?>
				<div class="notice notice-error" role="alert"><?php echo icon('close') ?><span><?php echo e($error) ?></span></div>
				<?php } ?>
				<form action="register" method="POST" class="stack">
					<?php echo csrf_field() ?>
					<div>
						<div class="form-floating">
							<input type="text" class="form-control" id="uid" name="uid" placeholder="Username" value="<?php echo e(post_string('uid')) ?>" autocomplete="username" autocapitalize="none" spellcheck="false" pattern="[A-Za-z0-9_.\-]{3,50}" maxlength="50" aria-describedby="uid-hint" required>
							<label for="uid">Username</label>
						</div>
						<p class="field-hint" id="uid-hint">3-50 characters: letters, numbers, dot, dash or underscore.</p>
					</div>
					<div>
						<div class="form-floating">
							<input type="tel" class="form-control" id="phone" name="phone" placeholder="Phone number" value="<?php echo e(post_string('phone')) ?>" autocomplete="tel" inputmode="numeric" pattern="[0-9]{7,15}" maxlength="15" title="7 to 15 digits, without spaces or +" aria-describedby="phone-hint" required>
							<label for="phone">Phone number</label>
						</div>
						<p class="field-hint" id="phone-hint">Digits only, without spaces or a + country code. You can sign in with it too.</p>
					</div>
					<div>
						<div class="form-floating password-field">
							<input type="password" class="form-control" id="password" name="password" placeholder="Password" autocomplete="new-password" minlength="8" maxlength="72" aria-describedby="password-hint" required>
							<label for="password">Password</label>
							<button type="button" class="reveal" data-reveal="password" aria-pressed="false" aria-label="Show password"><?php echo icon('visibility') ?></button>
						</div>
						<p class="field-hint" id="password-hint">At least 8 characters.</p>
					</div>
					<button type="submit" class="btn btn-go w-100"><?php echo icon('person_add') ?>Create account</button>
				</form>
				<p class="auth-switch">Already registered? <a href="./">Sign in</a></p>
			</div>
		</div>
	</section>
<?php page_end(); ?>
