// Each checkout gets its own copy of the shared options so the ticket and pass
// handlers don't overwrite each other.
const rzp1 = new Razorpay(Object.assign({}, options, {
	handler: function (response) {
		document.getElementById('razorpay_payment_id_pass').value = response.razorpay_payment_id;
		document.getElementById('razorpay_signature_pass').value = response.razorpay_signature;

		document.razorpaypassform.submit();
	},
	modal: {
		ondismiss: function () {
			console.log('This code runs when the popup is closed');
		},
	},
}));

document.getElementById('rzp-pass-button').onclick = function (ev) {
	ev.preventDefault();

	// Opening checkout skips the browser's form validation, so validate before taking payment.
	if (document.razorpaypassform.reportValidity()) {
		rzp1.open();
	}
};
