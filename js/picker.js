// Bootstrap dropdowns in place of <select data-picker> fields. The <select>
// stays in the form, hidden, and still holds the value and its validation
// rules: the dropdown lists the options, sets the select and fires "change",
// so the rest of the page (the fare, the route check) reacts as usual.
// data-picker-search="Search stations" adds a search box to a long list;
// typing a letter on any list jumps to the first match.
// data-picker-other="source" leaves out the station chosen in that select, so
// To can't repeat From.

const touchScreen = window.matchMedia('(pointer: coarse)');

// A key that types a character, not a shortcut, Space or a named key.
const printable = (event) => event.key.length === 1 && event.key !== ' ' && !event.ctrlKey && !event.metaKey && !event.altKey;

function element(tag, className, attributes = {}) {
	const node = document.createElement(tag);
	node.className = className;
	for (const [name, value] of Object.entries(attributes)) {
		node.setAttribute(name, value);
	}
	return node;
}

document.querySelectorAll('select[data-picker]').forEach((select) => {
	const label = document.querySelector(`label[for="${select.id}"]`);
	label.id ||= `${select.id}-label`;

	const toggle = element('button', 'form-select picker-toggle', {
		type: 'button',
		id: `${select.id}-picker`,
		'data-bs-toggle': 'dropdown',
		'aria-haspopup': 'listbox',
		'aria-expanded': 'false',
	});
	const value = element('span', 'picker-value', { id: `${select.id}-value` });
	toggle.setAttribute('aria-labelledby', `${label.id} ${value.id}`);
	toggle.append(value);

	const menu = element('div', 'dropdown-menu picker-menu');
	const list = element('ul', 'picker-list', { id: `${select.id}-list`, role: 'listbox', 'aria-labelledby': label.id });
	const empty = element('p', 'picker-empty', { hidden: '' });
	empty.textContent = 'Nothing matches.';
	let search = null;
	if (select.dataset.pickerSearch) {
		search = element('input', 'form-control picker-search', {
			type: 'search',
			id: `${select.id}-search`,
			placeholder: select.dataset.pickerSearch,
			'aria-label': select.dataset.pickerSearch,
			'aria-controls': list.id,
			autocomplete: 'off',
			spellcheck: 'false',
		});
		menu.append(search);
	}
	menu.append(list, empty);

	const error = element('p', 'picker-error', { id: `${select.id}-error`, hidden: '' });
	// A hint under the field (aria-describedby on the select) describes the toggle.
	const hint = select.getAttribute('aria-describedby');
	if (hint) {
		toggle.setAttribute('aria-describedby', hint);
	}
	const other = document.getElementById(select.dataset.pickerOther ?? '');
	const otherLabel = other && document.querySelector(`label[for="${other.id}"]`).textContent.trim();

	select.hidden = true;
	select.after(toggle);
	label.after(menu, error);

	const dropdown = new bootstrap.Dropdown(toggle, {
		offset: [0, 6],
		// Fixed, so the menu can reach past cards that clip their content.
		popperConfig: (config) => ({ ...config, strategy: 'fixed' }),
	});

	const items = () => [...list.querySelectorAll('[role="option"]:not(:disabled)')].filter((item) => !item.parentElement.hidden);

	function render() {
		const option = select.selectedOptions[0];
		value.textContent = option?.text ?? '';
		toggle.classList.toggle('is-placeholder', !option || (option.value === '' && option.disabled));
	}

	// Rebuilt each time the menu opens, so it shows the options as they are now
	// (the boarding times change with the day). Options are reached with the
	// arrow keys, not Tab, so Tab moves on to the next field like a select.
	function build() {
		const options = [...select.options].filter((option) => !option.hidden && !(option.value === '' && option.disabled));
		list.replaceChildren(...options.map((option) => {
			const item = element('li', '', { role: 'none' });
			const button = element('button', 'dropdown-item', {
				type: 'button',
				role: 'option',
				tabindex: '-1',
				'aria-selected': String(option.selected),
				'data-value': option.value,
			});
			const taken = other && option.value !== '' && option.value === other.value;
			button.textContent = taken ? `${option.text} (${otherLabel})` : option.text;
			button.disabled = option.disabled || taken;
			item.append(button);
			return item;
		}));
	}

	function filter() {
		const query = search.value.trim().toLowerCase();
		let matches = 0;
		for (const item of list.children) {
			item.hidden = !item.textContent.toLowerCase().includes(query);
			matches += item.hidden ? 0 : 1;
		}
		empty.hidden = matches > 0;
		dropdown.update();
	}

	function choose(item) {
		select.value = item.dataset.value;
		select.dispatchEvent(new Event('change', { bubbles: true }));
		dropdown.hide();
		toggle.focus();
	}

	function clearError() {
		error.hidden = true;
		toggle.classList.remove('picker-invalid');
		toggle.removeAttribute('aria-invalid');
		if (hint) {
			toggle.setAttribute('aria-describedby', hint);
		} else {
			toggle.removeAttribute('aria-describedby');
		}
	}

	toggle.addEventListener('show.bs.dropdown', () => {
		// On a phone, bring the field up first so the list opens below it
		// instead of over the fields above.
		if (touchScreen.matches) {
			toggle.scrollIntoView({ block: 'start' });
		}
		build();
		menu.style.minWidth = `${toggle.offsetWidth}px`;
		if (search) {
			search.value = '';
			filter();
		}
	});

	toggle.addEventListener('shown.bs.dropdown', () => {
		const current = list.querySelector('[aria-selected="true"]:not(:disabled)') ?? items()[0];
		if (current) {
			list.scrollTop = current.offsetTop - (list.clientHeight - current.offsetHeight) / 2;
		}
		// Open at the chosen option, like a select. Deferred because when an arrow
		// key opens the menu, Bootstrap then focuses the first or last option.
		// Not on phones: a focus ring there reads as a choice, and focusing the
		// search box would pop up the keyboard straight away.
		const key = typedOnToggle;
		typedOnToggle = '';
		if (key) {
			queueMicrotask(() => {
				if (search) {
					search.value = key;
					filter();
					search.focus({ preventScroll: true });
				} else {
					jump(key);
				}
			});
		} else if (!touchScreen.matches) {
			queueMicrotask(() => (search ?? current)?.focus({ preventScroll: true }));
		}
	});

	// Typing a letter on the closed field opens it at the first match, as a
	// select does.
	let typedOnToggle = '';
	toggle.addEventListener('keydown', (event) => {
		if (printable(event) && toggle.getAttribute('aria-expanded') !== 'true') {
			event.preventDefault();
			typedOnToggle = event.key;
			dropdown.show();
		}
	});

	list.addEventListener('click', (event) => {
		const item = event.target.closest('[role="option"]');
		if (item && !item.disabled) {
			choose(item);
		}
	});

	// Typing a few letters quickly finds the first option that starts with them.
	let typed = '';
	let typedAt = 0;
	function jump(key) {
		typed = performance.now() - typedAt < 700 ? typed + key.toLowerCase() : key.toLowerCase();
		typedAt = performance.now();
		items().find((item) => item.textContent.toLowerCase().startsWith(typed))?.focus();
	}

	// Home and End, type-to-jump, and ArrowUp from the first option back to the
	// search box. Bootstrap handles the other arrow keys and Escape.
	list.addEventListener('keydown', (event) => {
		const enabled = items();
		if (event.key === 'Home' || event.key === 'End') {
			event.preventDefault();
			(event.key === 'Home' ? enabled[0] : enabled.at(-1))?.focus();
			return;
		}
		if (event.key === 'ArrowUp' && search && event.target === enabled[0]) {
			search.focus();
			return;
		}
		if (!printable(event)) {
			return;
		}
		if (search) {
			search.focus();
			return;
		}
		jump(event.key);
	});

	search?.addEventListener('input', filter);
	search?.addEventListener('keydown', (event) => {
		if (event.key === 'ArrowDown') {
			event.preventDefault();
			items()[0]?.focus();
		} else if (event.key === 'Enter') {
			// Choose the first match instead of submitting the form.
			event.preventDefault();
			const first = items()[0];
			if (first) {
				choose(first);
			}
		}
	});

	// The hidden select can't show the browser's message, so show it here.
	select.addEventListener('invalid', (event) => {
		event.preventDefault();
		const placeholder = select.querySelector('option[value=""]');
		error.textContent = select.validity.valueMissing && placeholder ? `${placeholder.text}.` : select.validationMessage;
		error.hidden = false;
		toggle.classList.add('picker-invalid');
		toggle.setAttribute('aria-invalid', 'true');
		toggle.setAttribute('aria-describedby', hint ? `${error.id} ${hint}` : error.id);
		if (select.form?.querySelector('input:invalid, select:invalid, textarea:invalid') === select) {
			toggle.focus();
		}
	});

	select.addEventListener('change', render);
	// Changing another field can make this one valid (From and To must differ).
	select.form?.addEventListener('change', () => {
		if (!error.hidden && select.validity.valid) {
			clearError();
		}
	});

	render();
});
