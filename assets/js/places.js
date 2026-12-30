/**
 * History, Settings and Help: the small things these pages do.
 *
 * @package MySiteHand
 */

/* global mysitehandAdmin */

'use strict';

(function () {

	const cfg = window.mysitehandAdmin || {};
	const wpI18n = (window.wp && window.wp.i18n) || {};
	const __ = wpI18n.__ || (text => text);
	const _n = wpI18n._n || ((one, many, n) => (n === 1 ? one : many));
	const sprintf = wpI18n.sprintf || (format => format);

	/* History: put a change back, or do it again. */
	document.addEventListener('click', event => {
		const button = event.target.closest && event.target.closest('[data-msh-swap]');
		if (!button) return;

		const row = button.closest('.msh-ev');
		const undone = row.classList.contains('is-undone');
		button.disabled = true;

		fetch(cfg.restUrl + 'history/' + button.dataset.mshSwap + '/swap', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.restNonce },
			body: JSON.stringify({ undone: !undone })
		})
			.then(r => r.json().then(data => {
				if (!r.ok) throw new Error(data.message || '');
				const words = data.undone ? button.dataset.again : button.dataset.back;
				row.classList.toggle('is-undone', data.undone);
				button.textContent = words;
				button.setAttribute('aria-label', words + ': ' + row.querySelector('b').textContent);
				window.mysitehand._showToast((data.undone ? __('Put back.', 'my-site-hand') : __('Done again.', 'my-site-hand')) + (data.kept ? ' ' + sprintf(
					/* translators: %d: number of items somebody edited later */
					_n('%d was changed later and stayed as it is.', '%d were changed later and stayed as they are.', data.kept, 'my-site-hand'),
					data.kept
				) : ''));
			}))
			.catch(error => window.mysitehand._showToast(error.message || __('That did not work. Reload the page and try again.', 'my-site-hand'), 'error'))
			.finally(() => {
				button.disabled = false;
				button.focus();
			});
	});

	/* Settings: every change inside a sentence saves by itself. */
	document.addEventListener('change', event => {
		const field = event.target;
		if (!field.matches || !field.matches('[data-msh-save]')) return;

		if (!field.checkValidity() || field.value.trim() === '') {
			window.mysitehand._showToast(field.validationMessage || __('This cannot be empty.', 'my-site-hand'), 'error');
			field.value = field.defaultValue;
			return;
		}

		window.mysitehand.saveOption(field.name, field.value).then(saved => {
			if (saved) {
				field.defaultValue = field.value;
			}
		});

		const box = document.getElementById('msh-set-reports');
		if (field.name === 'mysitehand_report_frequency') box.classList.toggle('is-never', field.value === 'never');
		if (field.name === 'mysitehand_weekly_report_enabled') box.classList.toggle('is-quiet', field.value === '0');
	});

	/* Help: copy an example. */
	document.addEventListener('click', event => {
		const ask = event.target.closest && event.target.closest('[data-msh-copy]');
		if (!ask) return;
		ask.id = ask.id || 'msh-ask-' + Math.random().toString(36).slice(2);
		window.mysitehand.copyText(ask.id);
	});

	/* Help: test the connection right there. */
	document.addEventListener('click', event => {
		const button = event.target.closest && event.target.closest('[data-msh-test]');
		if (!button) return;

		const list = button.closest('details').querySelector('.msh-wait-check');
		const line = (good, text) => {
			const item = document.createElement('li');
			item.className = good ? 'is-yes' : 'is-no';
			item.textContent = text;
			list.append(item);
		};
		list.textContent = '';
		list.hidden = false;
		button.disabled = true;

		const test = (which, good) => window.mysitehand.testConnection(which)
			.then(result => line(result.ok, result.ok ? good : result.message));

		test('endpoint', __('Your website answers AI apps.', 'my-site-hand'))
			.then(() => test('signin', __('Apps can ask you to log in.', 'my-site-hand')))
			.then(() => { button.disabled = false; });
	});

}());
