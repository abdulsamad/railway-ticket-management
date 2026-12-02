// "Download ticket": draws the whole ticket or pass from the page's #ticket-data
// onto a canvas and saves it as a PNG. Without JS, or if drawing fails, the link
// still downloads the QR code image it points to.

const downloadLink = document.querySelector('[data-ticket-download]');
const ticketData = document.getElementById('ticket-data');

if (downloadLink && ticketData) {
	downloadLink.addEventListener('click', async (event) => {
		event.preventDefault();
		downloadLink.setAttribute('aria-busy', 'true');
		try {
			const canvas = await drawTicket(JSON.parse(ticketData.textContent));
			const blob = await new Promise((resolve, reject) => {
				canvas.toBlob((result) => (result ? resolve(result) : reject(new Error('PNG encoding failed'))), 'image/png');
			});
			const url = URL.createObjectURL(blob);
			saveFile(url, downloadLink.getAttribute('download'));
			setTimeout(() => URL.revokeObjectURL(url), 1000);
		} catch (error) {
			console.error('Could not draw the ticket, downloading the QR code instead.', error);
			saveFile(downloadLink.href, downloadLink.getAttribute('download'));
		} finally {
			downloadLink.removeAttribute('aria-busy');
		}
	});
}

function saveFile(href, name) {
	const anchor = document.createElement('a');
	anchor.href = href;
	anchor.download = name;
	document.body.append(anchor);
	anchor.click();
	anchor.remove();
}

// Layout in CSS pixels; the image is drawn at 2x.
const SCALE = 2;
const WIDTH = 760;
const MARGIN = 20;
const STUB = 230;
const HEADER = 68;
const FACT_ROW = 54;

async function drawTicket(data) {
	const css = getComputedStyle(document.documentElement);
	const token = (name) => css.getPropertyValue(name).trim();
	const isPass = data.kind === 'pass';
	const theme = isPass
		? { card: token('--night'), text: '#ffffff', muted: 'rgb(255 255 255 / 0.7)', icon: token('--board') }
		: { card: token('--paper'), text: token('--ink'), muted: token('--muted'), icon: token('--muted') };

	await Promise.all([
		document.fonts.load('700 38px "Roboto Condensed"'),
		document.fonts.load('500 16px Roboto'),
		document.fonts.load('400 13px Roboto'),
		document.fonts.load('500 12px "Roboto Mono"'),
	]);
	const qr = new Image();
	qr.src = data.qr;
	await qr.decode();

	const cardW = WIDTH - MARGIN * 2;
	const factRows = Math.ceil(data.facts.length / 2);
	const cardH = HEADER + 108 + factRows * FACT_ROW + 24;
	const x = MARGIN;
	const y = MARGIN;
	const mainX = x + 32;
	const mainW = cardW - STUB - 64;
	const stubX = x + cardW - STUB;

	const canvas = document.createElement('canvas');
	canvas.width = WIDTH * SCALE;
	canvas.height = (cardH + MARGIN * 2) * SCALE;
	const ctx = canvas.getContext('2d');
	ctx.scale(SCALE, SCALE);

	// Concourse background and the card with a soft drop shadow.
	ctx.fillStyle = token('--concourse');
	ctx.fillRect(0, 0, WIDTH, cardH + MARGIN * 2);
	ctx.save();
	ctx.shadowColor = 'rgb(15 26 51 / 0.28)';
	ctx.shadowBlur = 18;
	ctx.shadowOffsetY = 6;
	ctx.fillStyle = theme.card;
	ctx.beginPath();
	ctx.roundRect(x, y, cardW, cardH, 18);
	ctx.fill();
	ctx.restore();

	// Header: yellow band on a pass, a ruled line on a ticket.
	let headerText = theme.text;
	if (isPass) {
		ctx.save();
		ctx.beginPath();
		ctx.roundRect(x, y, cardW, cardH, 18);
		ctx.clip();
		ctx.fillStyle = token('--board');
		ctx.fillRect(x, y, cardW, HEADER - 8);
		ctx.restore();
		headerText = '#1d1b16';
	} else {
		ctx.fillStyle = token('--night');
		ctx.fillRect(mainX, y + HEADER, mainW, 2);
	}
	const headerY = y + (isPass ? 39 : 44);
	drawIcon(ctx, data.brandIcon, mainX, headerY - 20, 24, isPass ? headerText : token('--night'));
	ctx.fillStyle = isPass ? headerText : token('--night');
	ctx.font = '700 24px "Roboto Condensed", sans-serif';
	ctx.textAlign = 'left';
	ctx.fillText(data.brand, mainX + 32, headerY);
	ctx.fillStyle = isPass ? headerText : theme.muted;
	ctx.font = `${isPass ? '700 20px "Roboto Condensed"' : '500 15px Roboto'}, sans-serif`;
	ctx.textAlign = 'right';
	ctx.fillText(data.title, (isPass ? x + cardW - 32 : mainX + mainW), headerY, mainW - 160);

	// Route: From (left), icon, To (right).
	const routeY = y + HEADER + 32;
	const columnW = (mainW - 56) / 2;
	[[data.from, mainX, 'left'], [data.to, mainX + mainW, 'right']].forEach(([[label, station], left, align]) => {
		ctx.textAlign = align;
		ctx.fillStyle = theme.muted;
		ctx.font = '400 13px Roboto, sans-serif';
		ctx.fillText(label, left, routeY);
		ctx.fillStyle = theme.text;
		fitFont(ctx, station, '700', '"Roboto Condensed", sans-serif', 38, columnW);
		ctx.fillText(station, left, routeY + 40, columnW);
	});
	drawIcon(ctx, data.routeIcon, mainX + mainW / 2 - 14, routeY + 12, 28, theme.icon);

	// Facts in two columns.
	const factsY = y + HEADER + 108;
	ctx.textAlign = 'left';
	data.facts.forEach(([label, value], index) => {
		const factX = mainX + (index % 2) * (mainW / 2);
		const factY = factsY + Math.floor(index / 2) * FACT_ROW;
		ctx.fillStyle = theme.muted;
		ctx.font = '400 13px Roboto, sans-serif';
		ctx.fillText(label, factX, factY);
		ctx.fillStyle = theme.text;
		ctx.font = '500 16px Roboto, sans-serif';
		ctx.fillText(value, factX, factY + 22, mainW / 2 - 12);
	});

	// Ticket stub: perforation and punched notches, then the QR and number.
	if (!isPass) {
		ctx.save();
		ctx.strokeStyle = '#cfc8b6';
		ctx.lineWidth = 2;
		ctx.setLineDash([7, 6]);
		ctx.beginPath();
		ctx.moveTo(stubX, y + 18);
		ctx.lineTo(stubX, y + cardH - 18);
		ctx.stroke();
		ctx.restore();
		ctx.fillStyle = token('--concourse');
		[y, y + cardH].forEach((notchY) => {
			ctx.beginPath();
			ctx.arc(stubX, notchY, 14, 0, Math.PI * 2);
			ctx.fill();
		});
	}
	const qrBox = 182;
	const qrX = stubX + (STUB - qrBox) / 2;
	const qrY = y + (isPass ? HEADER - 8 : 0) + (cardH - (isPass ? HEADER - 8 : 0) - qrBox - 28) / 2;
	ctx.fillStyle = '#ffffff';
	ctx.beginPath();
	ctx.roundRect(qrX, qrY, qrBox, qrBox, 10);
	ctx.fill();
	ctx.imageSmoothingEnabled = false;
	ctx.drawImage(qr, qrX + 8, qrY + 8, qrBox - 16, qrBox - 16);
	ctx.fillStyle = theme.text;
	ctx.font = '500 12px "Roboto Mono", monospace';
	ctx.textAlign = 'center';
	ctx.fillText(data.number, stubX + STUB / 2, qrY + qrBox + 24, STUB - 16);

	return canvas;
}

// Shrinks the font until the text fits, down to 14px.
function fitFont(ctx, text, weight, family, size, maxWidth) {
	let current = size;
	do {
		ctx.font = `${weight} ${current}px ${family}`;
	} while (ctx.measureText(text).width > maxWidth && --current > 14);
}

// Fills a 24x24 Material icon path at the given position and size.
function drawIcon(ctx, path, left, top, size, color) {
	ctx.save();
	ctx.translate(left, top);
	ctx.scale(size / 24, size / 24);
	ctx.fillStyle = color;
	ctx.fill(new Path2D(path));
	ctx.restore();
}
