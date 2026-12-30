/**
 * WP my-site-hand — Admin JavaScript
 *
 * Core utilities: clipboard, cache clearing, danger actions, option saving,
 * log row expansion, and audit filter helpers.
 */

/* global mysitehandAdmin */

'use strict';

(function () {

	const cfg = window.mysitehandAdmin || {};
	const restUrl = cfg.restUrl || '';
	const restNonce = cfg.restNonce || '';
	const i18n = cfg.i18n || {};
	const __ = (window.wp && window.wp.i18n && window.wp.i18n.__) || ((text) => text);
	const sprintf = (window.wp && window.wp.i18n && window.wp.i18n.sprintf) || ((format) => format);

	/** -----------------------------------------------------------------------
	 * Core utilities
	 * ---------------------------------------------------------------------- */
	window.mysitehand = {
		/**
		 * Toggle an individual ability via AJAX.
		 * 
		 * @param {string} name - Ability name.
		 * @param {boolean} isEnabled - Toggle state.
		 */
		toggleAbility: function (name, isEnabled) {
			fetch(cfg.ajaxUrl, {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: new URLSearchParams({
					action: 'my_site_hand_toggle_ability',
					ability_name: name,
					is_enabled: isEnabled ? 1 : 0,
					nonce: cfg.nonce
				})
			})
			.then(r => r.json())
			.then(data => {
				if (data.success) {
					this._showToast(i18n.saved || 'Saved!');
				} else {
					this._showToast(data.data?.message || i18n.error || 'Error.', 'error');
				}
			})
			.catch(() => this._showToast(i18n.error || 'Error occurred.', 'error'));
		},

		/**
		 * Enable or disable all abilities on the page.
		 * 
		 * @param {boolean} enable - True to enable all, false to disable all.
		 */
		toggleAllAbilities: function (enable) {
			const switches = document.querySelectorAll('.msh-switch input[type="checkbox"]');
			switches.forEach(sw => {
				if (sw.checked !== enable) {
					sw.checked = enable;
					sw.dispatchEvent(new Event('change'));
				}
			});
		},

		/**
		 * Copy the text of an element to the clipboard.
		 *
		 * @param {string} elementId - ID of the element to copy.
		 */
		copyText: function (elementId) {
			const el = document.getElementById(elementId);
			if (!el) return;

			const text = el.tagName === 'INPUT' || el.tagName === 'TEXTAREA'
				? el.value
				: el.textContent;

			if (navigator.clipboard && window.isSecureContext) {
				navigator.clipboard.writeText(text).then(() => {
					this._showToast(i18n.copied || 'Copied!');
				}).catch(() => {
					this._fallbackCopy(text);
				});
			} else {
				this._fallbackCopy(text);
			}
		},

		/**
		 * Fallback copy method for non-secure contexts.
		 * 
		 * @param {string} text Text to copy.
		 */
		_fallbackCopy: function(text) {
			const ta = document.createElement('textarea');
			ta.value = text;
			ta.style.position = 'fixed';
			ta.style.opacity = '0';
			document.body.appendChild(ta);
			ta.select();
			try {
				document.execCommand('copy');
				this._showToast(i18n.copied || 'Copied!');
			} catch (err) {
				console.error('Fallback copy failed', err);
			}
			document.body.removeChild(ta);
		},

		/**
		 * Clear all my-site-hand caches via REST API.
		 */
		clearCache: function () {
			const btn = document.getElementById('msh-clear-cache-btn');
			const result = document.getElementById('msh-cache-result');

			if (btn) btn.disabled = true;
			if (result) { result.textContent = i18n.saving || 'Clearing…'; result.classList.add('msh-inline-result--visible'); }

			fetch(restUrl + 'cache/clear', {
				method: 'POST',
				headers: { 'X-WP-Nonce': restNonce }
			})
			.then(r => r.json())
			.then(data => {
				if (result) result.textContent = data.message || (i18n.cacheCleared || 'Cache cleared!');
				setTimeout(() => {
					if (result) result.classList.remove('msh-inline-result--visible');
				}, 3000);
			})
			.catch(() => {
				if (result) result.textContent = i18n.error || 'Error occurred.';
			})
			.finally(() => {
				if (btn) btn.disabled = false;
			});
		},

		/**
		 * Execute a danger-zone action with confirmation.
		 *
		 * @param {string} action - Action name (delete_tokens|delete_logs).
		 * @param {string} nonce  - Admin nonce.
		 */
		dangerAction: function (action, nonce) {
			const confirmMessages = {
				delete_tokens: __('Disconnect every AI app? They stop working right away, and you will have to connect each one again.', 'my-site-hand'),
				delete_logs: __('Delete the whole history? This cannot be undone.', 'my-site-hand'),
				reset_all: __('Start fresh? This disconnects every AI app and deletes the history and all settings of this plugin. It cannot be undone.', 'my-site-hand')
			};

			this.ask(confirmMessages[action] || __('Are you sure?', 'my-site-hand'), __('Yes, do it', 'my-site-hand')).then(yes => yes && this._danger(action, nonce));
		},

		/**
		 * Do a danger-zone action without asking again.
		 *
		 * @param {string} action - Action name.
		 * @param {string} nonce  - Admin nonce.
		 * @private
		 */
		_danger: function (action, nonce) {
			fetch(cfg.ajaxUrl, {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: new URLSearchParams({
					action: 'my_site_hand_danger_action',
					danger_action: action,
					nonce: nonce || cfg.nonce
				})
			})
			.then(r => r.json())
			.then(data => {
				if (data.success) {
					this._showToast(data.data?.message || 'Done.');
					setTimeout(() => window.location.reload(), 1500);
				} else {
					this._showToast(data.data?.message || i18n.error || 'Error.', 'error');
				}
			})
			.catch(() => this._showToast(i18n.error || 'Error occurred.', 'error'));
		},

		/**
		 * Ask before something that cannot be undone.
		 *
		 * @param {string} text - A question first, then what happens.
		 * @param {string} yes  - Words on the button that does it.
		 * @return {Promise<boolean>} Whether the person said yes.
		 */
		ask: function (text, yes) {
			const at = text.indexOf('?') + 1;
			const box = document.createElement('dialog');
			const part = (tag, words, name) => {
				const el = document.createElement(tag);
				el.textContent = words;
				if (name) el.className = name;
				return el;
			};
			const row = part('div', '', 'msh-actions');
			const go = part('button', yes, 'msh-btn msh-btn--danger');
			const no = part('button', __('Cancel', 'my-site-hand'), 'msh-btn');
			go.type = no.type = 'button';
			row.append(go, no);
			box.className = 'msh-ask';
			box.append(part('h2', text.slice(0, at) || text), part('p', at ? text.slice(at).trim() : ''), row);
			(document.querySelector('.msh-wrap') || document.body).append(box);

			return new Promise(resolve => {
				go.addEventListener('click', () => box.close('yes'));
				no.addEventListener('click', () => box.close());
				box.addEventListener('click', e => e.target === box && box.close());
				box.addEventListener('close', () => {
					box.remove();
					resolve(box.returnValue === 'yes');
				});
				box.showModal();
				no.focus();
			});
		},

		/**
		 * Save a single option via AJAX.
		 *
		 * @param {string} optionName  - Option key.
		 * @param {any} value - Option value.
		 * @return {Promise<Object|null>} The response data on success, null otherwise.
		 */
		saveOption: function (optionName, value) {
			return fetch(cfg.ajaxUrl, {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: new URLSearchParams({
					action: 'my_site_hand_save_option',
					option_name: optionName,
					option_value: value,
					nonce: cfg.nonce
				})
			}).then(r => r.json()).then(data => {
				if (data.success) {
					this._showToast(i18n.saved || 'Saved!');
					return data.data || {};
				}
				this._showToast(data.data?.message || i18n.error || 'Error.', 'error');
				return null;
			}).catch(() => {
				this._showToast(i18n.error || 'Error occurred.', 'error');
				return null;
			});
		},

		/**
		 * Toggle a module in the active list via AJAX.
		 * 
		 * @param {string} slug - Module slug.
		 * @param {boolean} isEnabled - Toggle state.
		 */
		toggleModule: function (slug, isEnabled) {
			fetch(cfg.ajaxUrl, {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: new URLSearchParams({
					action: 'my_site_hand_toggle_module',
					module_slug: slug,
					is_enabled: isEnabled ? 1 : 0,
					nonce: cfg.nonce
				})
			})
			.then(r => r.json())
			.then(data => {
				if (data.success) {
					this._showToast(i18n.saved || 'Saved!');
				} else {
					this._showToast(data.data?.message || i18n.error || 'Error.', 'error');
				}
			})
			.catch(() => this._showToast(i18n.error || 'Error occurred.', 'error'));
		},

		/**
		 * Toggle the details row of an audit log entry.
		 *
		 * @param {number} logId - Log row ID.
		 */
		expandLogRow: function (logId) {
			const row = document.getElementById('log-detail-' + logId);
			if (!row) return;
			const isVisible = row.style.display !== 'none';
			row.style.display = isVisible ? 'none' : 'table-row';
		},

		/**
		 * Display a brief floating toast notification.
		 *
		 * @param {string} message - Text to display.
		 * @param {string} type    - 'success' (default) or 'error'.
		 * @private
		 */
		_showToast: function (message, type = 'success') {
			const existing = document.getElementById('msh-toast');
			if (existing) existing.remove();

			const toast = document.createElement('div');
			toast.id = 'msh-toast';
			toast.textContent = message;
			toast.className = 'msh-toast' + (type === 'error' ? ' msh-toast--error' : '');
			toast.setAttribute('role', type === 'error' ? 'alert' : 'status');

			toast.addEventListener('click', () => toast.remove());
			document.body.appendChild(toast);

			setTimeout(() => {
				toast.style.opacity = '0';
				toast.style.transition = 'opacity 0.3s ease';
				setTimeout(() => toast.remove(), 300);
			}, 3000);
		}
	};

	/**
	 * Test the connection the way an AI app uses it: from outside and without
	 * a login. The browser does this, because a website that calls itself can
	 * run out of workers and report a fault that is not there.
	 *
	 * @param {string} test - 'endpoint' or 'signin'.
	 * @return {Promise<{ok: boolean, message: string}>} Result.
	 */
	window.mysitehand.testConnection = function (test) {
		const ask = (url, options) => fetch(url, Object.assign(
			{ credentials: 'omit', cache: 'no-store', signal: AbortSignal.timeout(15000) },
			options
		));
		const passed = { ok: true, message: __('Passed. This website answers the way AI apps expect.', 'my-site-hand') };
		const failed = message => ({ ok: false, message });

		if (test === 'endpoint') {
			// Without a key the right answer is 401. Anything else means that
			// something in between answers instead.
			return ask(cfg.mcpEndpoint, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: '{"jsonrpc":"2.0","id":1,"method":"ping"}'
			})
				.then(r => r.text().then(body => (r.status === 401 && body.includes('"jsonrpc"') ? passed : failed(sprintf(
					/* translators: %d: HTTP status code */
					__('Something else answered instead of My Site Hand (status %d). A security plugin or your host may block the REST API.', 'my-site-hand'),
					r.status
				)))))
				.catch(() => failed(__('The address for AI apps did not answer. Your host or a firewall may block it.', 'my-site-hand')));
		}

		if (cfg.signInBlocked) {
			return Promise.resolve(failed(cfg.signInBlocked === 'https'
				? __('Signing in needs https. Ask your host for a free certificate.', 'my-site-hand')
				: __('Signing in needs readable page addresses. Open Settings, Permalinks and choose any option except Plain.', 'my-site-hand')));
		}

		const read = (url, field, value) => ask(url)
			.then(r => r.json())
			.then(data => data[field] === value)
			.catch(() => false)
			.then(good => (good ? '' : url));

		return Promise.all([
			read(cfg.signInUrl + '/resource', 'resource', cfg.mcpEndpoint),
			read(cfg.signInUrl + '/.well-known/openid-configuration', 'issuer', cfg.signInUrl)
		]).then(bad => {
			const url = bad.find(Boolean);
			return url ? failed(sprintf(
				/* translators: %s: web address */
				__('Apps cannot read the sign-in details at %s. A security plugin or your host may block it. An access key still works.', 'my-site-hand'),
				url
			)) : passed;
		});
	};

	/**
	 * Run a connection test and show the result.
	 *
	 * @param {string} test - 'endpoint' or 'signin'.
	 */
	window.mysitehand.runDiagnostic = function (test) {
		this._showToast(__('Running the test…', 'my-site-hand'));
		this.testConnection(test).then(result => this._showToast(result.message, result.ok ? undefined : 'error'));
	};

	/**
	 * Run a fix action.
	 *
	 * @param {string} action - Action name.
	 */
	window.mysitehand.fixAction = function (action) {
		if (action === 'regen_cache') {
			this.clearCache();
			return;
		}
		this._showToast(__('Working on it…', 'my-site-hand'));
		fetch(cfg.ajaxUrl, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: new URLSearchParams({
				action: 'my_site_hand_fix_action',
				fix_action: action,
				nonce: cfg.nonce
			})
		})
		.then(r => r.json())
		.then(data => {
			if (data.success) {
				this._showToast(data.data?.message || 'Action completed.');
			} else {
				this._showToast(data.data?.message || i18n.error || 'Error.', 'error');
			}
		})
		.catch(() => this._showToast(i18n.error || 'Error occurred.', 'error'));
	};

	/** -----------------------------------------------------------------------
	 * DOM Ready
	 * ---------------------------------------------------------------------- */
	document.addEventListener('DOMContentLoaded', function () {
		// Keep the text beside each switch in sync with its state.
		document.querySelectorAll('.msh-switch-label').forEach(function (label) {
			const input = label.querySelector('input[type="checkbox"]');
			const text = label.querySelector('.msh-switch-text');
			if (!input || !text) return;

			const onLabel = text.getAttribute('data-on') || 'On';
			const offLabel = text.getAttribute('data-off') || 'Off';

			const sync = function () {
				text.textContent = input.checked ? onLabel : offLabel;
				text.style.color = input.checked ? 'var(--msh-c2)' : 'var(--msh-n6)';
			};

			input.addEventListener('change', sync);
			sync();
		});

		// Highlight the index entry for the section currently in view.
		const indexLinks = Array.prototype.slice.call(document.querySelectorAll('.msh-index-link[href^="#"]'));
		if (indexLinks.length) {
			const sections = indexLinks
				.map(function (link) {
					return document.getElementById(link.getAttribute('href').slice(1));
				})
				.filter(Boolean);

			const setActive = function (id) {
				indexLinks.forEach(function (link) {
					link.classList.toggle('msh-index-link--active', link.getAttribute('href') === '#' + id);
				});
			};

			indexLinks.forEach(function (link) {
				link.addEventListener('click', function (e) {
					const target = document.getElementById(link.getAttribute('href').slice(1));
					if (!target) return;
					e.preventDefault();
					setActive(target.id);
					target.scrollIntoView({ behavior: 'smooth', block: 'start' });
				});
			});

			if ('IntersectionObserver' in window && sections.length) {
				const observer = new IntersectionObserver(function (entries) {
					const visible = entries.filter(function (en) { return en.isIntersecting; });
					if (visible.length) {
						setActive(visible[0].target.id);
					}
				}, { rootMargin: '-80px 0px -65% 0px', threshold: 0 });

				sections.forEach(function (section) { observer.observe(section); });
			}
		}

		// Search and filter abilities.
		const searchInput = document.getElementById('msh-abilities-search');
		const filterSelect = document.getElementById('msh-abilities-filter');
		
		function filterAbilities() {
			const query = searchInput ? searchInput.value.toLowerCase() : '';
			const filter = filterSelect ? filterSelect.value : 'all';
			
			const cards = document.querySelectorAll('.msh-abilities-list-wrapper .msh-module-card-box');
			cards.forEach(card => {
				const moduleSlug = card.dataset.module;
				let hasVisibleRows = false;
				
				const rows = card.querySelectorAll('.msh-ability-row');
				rows.forEach(row => {
					const name = row.querySelector('.msh-ability-name-code').textContent.toLowerCase();
					const rawName = row.dataset.name ? row.dataset.name.toLowerCase() : '';
					const desc = row.querySelector('.msh-ability-description').textContent.toLowerCase();
					
					const matchesQuery = name.includes(query) || rawName.includes(query) || desc.includes(query);
					const matchesFilter = filter === 'all' || moduleSlug === filter;
					
					if (matchesQuery && matchesFilter) {
						row.style.display = 'grid';
						hasVisibleRows = true;
					} else {
						row.style.display = 'none';
					}
				});
				
				if (hasVisibleRows && (filter === 'all' || moduleSlug === filter)) {
					card.style.display = 'block';
				} else {
					card.style.display = 'none';
				}
			});
		}
		
		if (searchInput) searchInput.addEventListener('input', filterAbilities);
		if (filterSelect) filterSelect.addEventListener('change', filterAbilities);

		// Close modals on overlay click.
		document.addEventListener('click', function (e) {
			if (e.target && e.target.classList.contains('msh-modal-overlay')) {
				const modal = e.target;
				modal.style.display = 'none';
			}
		});

		// Close modals on Escape.
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') {
				const modal = document.querySelector('.msh-modal-overlay[style*="flex"], .msh-modal-overlay[style*="block"]');
				if (modal) modal.style.display = 'none';
			}
		});
	});

	/** -----------------------------------------------------------------------
	 * Home: welcome choice, site picture, ideas. AI apps: pause and resume.
	 * ---------------------------------------------------------------------- */
	document.addEventListener('click', function (e) {
		if (!e.target || !e.target.closest) return;

		// Picking an option, or skipping, also dismisses the welcome for this
		// user. keepalive lets the request finish while the page is leaving.
		const choice = e.target.closest('[data-msh-welcome], #msh-welcome-close');
		if (choice) {
			const done = fetch(restUrl + 'builder/welcome', {
				method: 'DELETE',
				credentials: 'same-origin',
				keepalive: true,
				headers: { 'X-WP-Nonce': restNonce }
			}).catch(() => {});

			// A click that opens a new tab stays the browser's business.
			if (e.metaKey || e.ctrlKey || e.shiftKey || e.button) return;

			e.preventDefault();
			// Skipping reloads Home, so the request has to land first.
			Promise.race([done, new Promise(r => setTimeout(r, 3000))])
				.then(() => { window.location.href = choice.href; });
			return;
		}

		const next = e.target.closest('[data-msh-next-idea]');
		if (next) {
			const box = next.closest('[data-msh-ideas]');
			const idea = document.getElementById('msh-idea');
			if (!box || !idea) return;
			const ideas = JSON.parse(box.dataset.mshIdeas);
			const at = (Number(box.dataset.mshIdeaAt || 0) + 1) % ideas.length;
			box.dataset.mshIdeaAt = at;
			idea.textContent = ideas[at];
			return;
		}

		const serve = e.target.closest('[data-msh-serve]');
		if (serve) {
			serve.disabled = true;
			window.mysitehand.saveOption('mysitehand_enabled', serve.dataset.mshServe).then(saved => {
				if (saved) {
					window.location.reload();
				} else {
					serve.disabled = false;
				}
			});
		}
	});

	// The real front page as a picture: no admin bar, scaled to the card. If
	// the browser may not show it, the site name behind it stays visible.
	window.mysitehand.showSitePic = function (pic) {
		const frame = pic && pic.querySelector('iframe');
		if (!frame) return;

		const fit = () => { frame.style.transform = 'scale(' + (pic.clientWidth / 1280) + ')'; };
		const ready = function () {
			let doc = null;
			try { doc = frame.contentDocument; } catch (err) { /* Another origin. */ }
			if (!doc || !doc.body || !doc.body.childElementCount) return;

			const style = doc.createElement('style');
			style.textContent = '#wpadminbar{display:none!important}html{margin-top:0!important;overflow:hidden!important}';
			doc.head.appendChild(style);
			fit();
			pic.classList.add('is-ready');
		};

		frame.addEventListener('load', ready);
		if (frame.contentDocument && frame.contentDocument.readyState === 'complete'
			&& frame.contentDocument.URL !== 'about:blank') ready();
		window.addEventListener('resize', fit);
	};

	document.addEventListener('DOMContentLoaded', function () {
		window.mysitehand.showSitePic(document.querySelector('[data-msh-sitepic]'));
	});

	// A link to a section inside a closed fold opens that fold.
	const openFold = function () {
		const id = window.location.hash.slice(1);
		const target = id ? document.getElementById(id) : null;
		const fold = target && target.closest('details');
		if (!fold || fold.open) return;
		fold.open = true;
		target.scrollIntoView();
	};
	document.addEventListener('DOMContentLoaded', openFold);
	window.addEventListener('hashchange', openFold);

}());
