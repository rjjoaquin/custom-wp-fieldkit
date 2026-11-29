(function () {
	'use strict';

	let nextItem = 0;

	function replaceNames(fragment, token, replacement) {
		for (const input of fragment.querySelectorAll('[name]')) {
			input.name = input.name.split(token).join(replacement);
		}
		for (const template of fragment.querySelectorAll('template')) {
			replaceNames(template.content, token, replacement);
		}
	}

	document.addEventListener('click', function (event) {
		const button = event.target.closest('[data-fieldkit-action]');
		if (!button) {
			return;
		}

		const list = button.closest('[data-fieldkit-list]');
		const items = list.querySelector(':scope > [data-fieldkit-items]');
		if (button.dataset.fieldkitAction === 'add') {
			const template = list.querySelector(':scope > [data-fieldkit-template]');
			const fragment = template.content.cloneNode(true);
			const newItem = fragment.querySelector('[data-fieldkit-item]');
			replaceNames(fragment, list.dataset.fieldkitToken, 'new_' + ++nextItem);
			items.append(fragment);
			newItem.querySelector('input:not([type=hidden]), textarea, select, button').focus();
			return;
		}

		const item = button.closest('[data-fieldkit-item]');
		const previous = item.previousElementSibling;
		const next = item.nextElementSibling;
		switch (button.dataset.fieldkitAction) {
			case 'remove':
				item.remove();
				list.querySelector(':scope > [data-fieldkit-action=add]').focus();
				break;
			case 'up':
				if (previous) {
					items.insertBefore(item, previous);
					button.focus();
				}
				break;
			case 'down':
				if (next) {
					items.insertBefore(next, item);
					button.focus();
				}
				break;
		}
	});

	document.addEventListener('change', function (event) {
		if (!event.target.matches('[data-fieldkit-type]')) {
			return;
		}

		const definition = event.target.closest('[data-fieldkit-definition]');
		const type = event.target.value;
		const choices = definition.querySelector(':scope > [data-fieldkit-choices]');
		const subfields = definition.querySelector(':scope > [data-fieldkit-subfields]');
		choices.hidden = type !== 'select' && type !== 'checkbox';
		choices.disabled = choices.hidden;
		if (subfields) {
			subfields.hidden = type !== 'repeater';
			subfields.disabled = subfields.hidden;
		}
	});

	document.addEventListener('click', function (event) {
		const button = event.target.closest('[data-fieldkit-image-action]');
		if (!button) {
			return;
		}

		const field = button.closest('[data-fieldkit-image]');
		const input = field.querySelector('input');
		const preview = field.querySelector('img');
		const remove = field.querySelector('[data-fieldkit-image-action=remove]');
		if (button.dataset.fieldkitImageAction === 'remove') {
			input.value = '';
			preview.removeAttribute('src');
			preview.hidden = true;
			remove.disabled = true;
			input.dispatchEvent(new Event('change', { bubbles: true }));
			return;
		}

		if (!window.wp || !window.wp.media) {
			return;
		}
		const frame = window.wp.media({ library: { type: 'image' }, multiple: false });
		frame.on('select', function () {
			const image = frame.state().get('selection').first().toJSON();
			input.value = image.id;
			preview.src = image.sizes && image.sizes.thumbnail ? image.sizes.thumbnail.url : image.url;
			preview.hidden = false;
			remove.disabled = false;
			input.dispatchEvent(new Event('change', { bubbles: true }));
		});
		frame.open();
	});
}());
