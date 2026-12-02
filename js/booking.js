// Booking forms: shows the fare as the passenger chooses, then pays through
// Razorpay Checkout. order.php prices the booking on the server and creates the
// payment order; the form is only submitted after a successful payment.

document.querySelectorAll('form[data-booking]').forEach((form) => {
	const amount = form.querySelector('[data-fare]');
	const note = form.querySelector('[data-fare-note]');
	const button = form.querySelector('[data-pay]');
	const buttonLabel = form.querySelector('[data-pay-label]');
	const error = form.querySelector('[data-pay-error]');
	const errorText = form.querySelector('[data-pay-error-text]');
	const passengers = form.elements.number;
	let pendingQuote = null;

	// The fare, or with no fare, what to fix first: a problem reads in red under
	// the amount, so "Choose a route" never stands in for another mistake.
	function showFare(fareText, noteText = '', problem = false) {
		amount.textContent = fareText ?? (problem ? 'No fare yet' : 'Choose a route');
		amount.classList.toggle('is-empty', !fareText);
		note.textContent = noteText;
		note.classList.toggle('is-error', problem);
		buttonLabel.textContent = fareText ? `Pay ${fareText} and book` : 'Pay and book';
	}

	function showError(message) {
		errorText.textContent = message;
		error.hidden = !message;
	}

	async function updateFare() {
		const fields = new URLSearchParams(new FormData(form));
		['csrf_token', 'razorpay_order_id', 'razorpay_payment_id', 'razorpay_signature'].forEach((key) => fields.delete(key));
		const source = fields.get('source');
		const destination = fields.get('destination');
		if (!source || !destination) {
			showFare(null);
			return;
		}
		if (source === destination) {
			showFare(null, "From and To can't be the same station.", true);
			return;
		}

		pendingQuote?.abort();
		pendingQuote = new AbortController();
		try {
			const response = await fetch(`fare?${fields}`, { signal: pendingQuote.signal, headers: { Accept: 'application/json' } });
			const quote = await response.json();
			if (response.ok) {
				showFare(quote.fareText, quote.note);
			} else {
				showFare(null, quote.error, true);
			}
		} catch (failure) {
			if (failure.name !== 'AbortError') {
				showFare(null, "Couldn't load the fare. Check your connection.", true);
			}
		}
	}

	// Any change can change the fare, or when the ticket is valid (the boarding
	// day and time).
	form.addEventListener('change', updateFare);
	passengers?.addEventListener('input', () => {
		passengers.setAttribute('aria-invalid', String(!passengers.validity.valid));
		updateFare();
	});
	updateFare();

	// The boarding day and time dropdowns fill the boarding_time field. Times
	// before now, or past the booking window on its last day, are left out.
	const boarding = form.elements.boarding_time;
	const day = form.querySelector('[data-boarding-day]');
	const clock = form.querySelector('[data-boarding-clock]');
	if (boarding && day && clock) {
		const join = () => {
			boarding.value = `${day.value}T${clock.value}`;
		};
		const limitTimes = () => {
			for (const option of clock.options) {
				const at = `${day.value}T${option.value}`;
				option.disabled = option.hidden = at < boarding.dataset.min || at > boarding.dataset.max;
			}
			if (clock.selectedOptions[0]?.disabled) {
				clock.value = [...clock.options].find((option) => !option.disabled).value;
				clock.dispatchEvent(new Event('change'));
			}
			join();
		};
		day.addEventListener('change', limitTimes);
		clock.addEventListener('change', join);
		limitTimes();
	}

	button.addEventListener('click', async (event) => {
		event.preventDefault();
		showError('');
		// Checkout skips the browser's form validation, so validate before paying.
		if (!form.reportValidity()) {
			return;
		}
		if (typeof Razorpay === 'undefined') {
			showError("The payment window couldn't load. Check your connection and try again.");
			return;
		}

		button.disabled = true;
		button.setAttribute('aria-busy', 'true');
		try {
			const response = await fetch('order', { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
			const order = await response.json();
			if (!response.ok) {
				showError(order.error);
				return;
			}
			showFare(order.fareText, note.textContent);

			const checkout = new Razorpay({
				...order.checkout,
				handler(payment) {
					form.elements.razorpay_order_id.value = payment.razorpay_order_id;
					form.elements.razorpay_payment_id.value = payment.razorpay_payment_id;
					form.elements.razorpay_signature.value = payment.razorpay_signature;
					form.submit();
				},
			});
			checkout.on('payment.failed', (failure) => {
				showError(failure.error?.description || "The payment didn't go through. Nothing was booked.");
			});
			checkout.open();
		} catch {
			showError("Payment couldn't be started. Check your connection and try again.");
		} finally {
			button.disabled = false;
			button.removeAttribute('aria-busy');
		}
	});
});
