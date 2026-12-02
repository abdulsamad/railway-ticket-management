// "Scan QR code" on the ticket check pages (admin/verify.php and check.php):
// reads a ticket's QR code with the camera through the browser's built-in
// BarcodeDetector, then checks that number. Where the browser has no QR
// reader, the button stays hidden and people type the number instead.

// After a check, move focus to the result, so screen readers read it out and
// keyboard users start from there.
document.getElementById('verdict-title')?.focus();

const scanButton = document.querySelector('[data-scan]');
const scanner = document.querySelector('[data-scanner]');
const verifyForm = document.querySelector('[data-verify-form]');

async function canScan() {
	if (!('BarcodeDetector' in window) || !navigator.mediaDevices?.getUserMedia) {
		return false;
	}
	try {
		return (await BarcodeDetector.getSupportedFormats()).includes('qr_code');
	} catch {
		return false;
	}
}

if (scanButton && scanner && verifyForm) {
	canScan().then((supported) => {
		scanButton.hidden = !supported;
	});

	scanButton.addEventListener('click', async () => {
		const video = scanner.querySelector('video');
		const status = scanner.querySelector('[data-scan-status]');
		const detector = new BarcodeDetector({ formats: ['qr_code'] });
		let stream = null;
		let scanning = true;

		const stop = () => {
			scanning = false;
			stream?.getTracks().forEach((track) => track.stop());
			video.srcObject = null;
		};
		scanner.addEventListener('close', stop, { once: true });
		status.textContent = "Point the camera at the ticket's QR code.";
		scanner.showModal();

		try {
			stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
		} catch {
			status.textContent = "The camera couldn't be opened. Allow camera access, or type the number instead.";
			return;
		}
		if (!scanning) {
			stop();
			return;
		}
		video.srcObject = stream;
		await video.play();

		const look = async () => {
			if (!scanning) {
				return;
			}
			try {
				const [code] = await detector.detect(video);
				if (code?.rawValue) {
					scanner.close();
					verifyForm.elements.no.value = code.rawValue.trim();
					verifyForm.requestSubmit();
					return;
				}
			} catch {
				// The video may not have a frame yet; try again.
			}
			setTimeout(look, 200);
		};
		look();
	});
}
