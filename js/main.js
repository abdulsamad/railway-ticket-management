// Small page behaviours shared by every page. Bootstrap's own JS handles the
// navbar collapse and the tabs.

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

// Material press ripple on buttons.
document.addEventListener('pointerdown', (event) => {
	const button = event.target.closest('.btn');
	if (!button || reduceMotion.matches) {
		return;
	}
	const rect = button.getBoundingClientRect();
	const size = Math.hypot(rect.width, rect.height) * 2;
	const ripple = document.createElement('span');
	ripple.className = 'ripple';
	ripple.style.width = ripple.style.height = `${size}px`;
	ripple.style.left = `${event.clientX - rect.left - size / 2}px`;
	ripple.style.top = `${event.clientY - rect.top - size / 2}px`;
	ripple.addEventListener('animationend', () => ripple.remove());
	button.append(ripple);
});

// Show or hide a password field's text.
document.querySelectorAll('[data-reveal]').forEach((toggle) => {
	const input = document.getElementById(toggle.dataset.reveal);
	toggle.addEventListener('click', () => {
		const show = input.type === 'password';
		input.type = show ? 'text' : 'password';
		toggle.setAttribute('aria-pressed', String(show));
		toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
	});
});

// Swap the From and To stations, and keep them different (the server checks too).
document.querySelectorAll('[data-swap]').forEach((button) => {
	const [from, to] = button.dataset.swap.split(',').map((id) => document.getElementById(id));
	const checkRoute = () => {
		to.setCustomValidity(from.value !== '' && from.value === to.value ? "From and To can't be the same station." : '');
	};
	from.addEventListener('change', checkRoute);
	to.addEventListener('change', checkRoute);
	button.addEventListener('click', () => {
		[from.value, to.value] = [to.value, from.value];
		// Let the page react as if the passenger changed both stations: the form
		// updates the fare once (from bubbles), each dropdown shows its new value.
		from.dispatchEvent(new Event('change', { bubbles: true }));
		to.dispatchEvent(new Event('change'));
	});
});

// Booking tabs follow the URL hash (#ticket, #pass) so the nav links and the
// back button open the right form.
const bookingTabs = document.querySelectorAll('[data-hash-tab]');

function showTabFromHash(scroll) {
	const tab = document.querySelector(`[data-hash-tab="${location.hash.slice(1)}"]`);
	if (!tab) {
		return;
	}
	bootstrap.Tab.getOrCreateInstance(tab).show();
	if (scroll) {
		tab.closest('section').scrollIntoView({ behavior: reduceMotion.matches ? 'auto' : 'smooth' });
	}
}

function markCurrentNavLink(hash) {
	document.querySelectorAll('.app-bar .nav-link[href*="#"]').forEach((link) => {
		if (link.hash === hash) {
			link.setAttribute('aria-current', 'page');
		} else {
			link.removeAttribute('aria-current');
		}
	});
}

if (bookingTabs.length) {
	bookingTabs.forEach((tab) => {
		tab.addEventListener('shown.bs.tab', () => {
			const hash = `#${tab.dataset.hashTab}`;
			history.replaceState(null, '', hash);
			markCurrentNavLink(hash);
		});
	});
	showTabFromHash(location.hash !== '');
	window.addEventListener('hashchange', () => showTabFromHash(true));

	document.querySelectorAll('.app-bar .nav-link[href*="#"]').forEach((link) => {
		link.addEventListener('click', () => {
			// Clicking the current hash again fires no hashchange, so scroll here.
			if (link.hash === location.hash) {
				showTabFromHash(true);
			}
			// The collapsed mobile menu stays open after a same-page link; close it.
			const menu = document.getElementById('app-nav');
			if (menu.classList.contains('show')) {
				bootstrap.Collapse.getOrCreateInstance(menu).hide();
			}
		});
	});
}
