// Each checkout gets its own copy of the shared options so the ticket and pass
// handlers don't overwrite each other.
const rzp2 = new Razorpay(Object.assign({}, options, {
	handler: function (response) {
		document.getElementById('razorpay_payment_id_ticket').value = response.razorpay_payment_id;
		document.getElementById('razorpay_signature_ticket').value = response.razorpay_signature;

		document.razorpayticketform.submit();
	},
	modal: {
		ondismiss: function () {
			console.log('This code runs when the popup is closed');
		},
	},
}));

document.getElementById('rzp-ticket-button').onclick = function (ev) {
	ev.preventDefault();

	// Opening checkout skips the browser's form validation, so validate before taking payment.
	if (document.razorpayticketform.reportValidity()) {
		rzp2.open();
	}
};
