/**
 * WP my-site-hand — Token Manager JavaScript
 *
 * Handles the generate-token modal: opening, form submission,
 * token reveal, copy, confirmation checkbox, and token revocation.
 */

/* global mysitehandAdmin, msh */

'use strict';

(function () {

	const cfg = window.mysitehandAdmin || {};
	const restUrl = cfg.restUrl || '';
	const restNonce = cfg.restNonce || '';
	const i18n = cfg.i18n || {};

	// Strings written in this file go through wp.i18n so make-pot can find
	// them and the site locale applies. wp-i18n is a declared dependency of
	// this script; the fallbacks only cover a stripped page.
	const wpI18n = (window.wp && window.wp.i18n) || {};
	const __ = wpI18n.__ || ((text) => text);
	const sprintf = wpI18n.sprintf || ((format) => format);

	let generatedToken = null;

	// Auto-detect OS once on load.
	function detectOs() {
		const ua = (navigator.userAgentData?.platform || navigator.platform || navigator.userAgent || '').toLowerCase();
		if (ua.includes('mac') || ua.includes('darwin')) return 'mac';
		if (ua.includes('linux') || ua.includes('android')) return 'linux';
		return 'windows';
	}

	window.mshTokens = {

		selectedOs: detectOs(),

		/**
		 * Switch between AI clients (Claude, Cursor, etc.)
		 * 
		 * @param {string} client - 'claude', 'cursor'
		 */
		switchClientTab: function (client) {
			const tabs = ['claude', 'cursor'];
			tabs.forEach(t => {
				const el = document.getElementById('msh-client-tab-' + t);
				if (el) {
					if (t === client) el.classList.add('msh-os-tab--active');
					else el.classList.remove('msh-os-tab--active');
				}
			});

			const claudePanel = document.getElementById('msh-claude-panel');
			const cursorPanel = document.getElementById('msh-cursor-panel');

			if (client === 'claude') {
				if (claudePanel) claudePanel.style.display = 'block';
				if (cursorPanel) cursorPanel.style.display = 'none';
			} else {
				if (claudePanel) claudePanel.style.display = 'none';
				if (cursorPanel) cursorPanel.style.display = 'block';

				// Populate Cursor fields if token exists.
				if (generatedToken) {
					const urlInput = document.getElementById('msh-cursor-url');
					if (urlInput) urlInput.value = cfg.mcpEndpoint || '';

					const authInput = document.getElementById('msh-cursor-auth');
					if (authInput) authInput.value = 'Bearer ' + generatedToken;
				}
			}
		},


		/**
		 * Open the generate token modal.
		 */
		openGenerateModal: function () {
			const modal = document.getElementById('msh-generate-modal');
			if (!modal) return;

			// Reset form state.
			this._resetModal();

			modal.style.display = 'flex';

			// Focus the first control after the animation.
			setTimeout(() => {
				const first = document.getElementById('msh-token-label');
				if (first) first.focus();
			}, 150);
		},

		/**
		 * Close the access key modal.
		 */
		closeModal: function () {
			const modal = document.getElementById('msh-generate-modal');
			if (!modal) return;
			modal.style.display = 'none';

			// The new app is on the list now.
			if (generatedToken) {
				window.location.href = modal.dataset.done;
			}
		},

		/**
		 * Submit token generation request.
		 */
		generateToken: function () {
			const label = document.getElementById('msh-token-label')?.value?.trim();

			if (!label) {
				if (window.msh && window.msh._showToast) {
					window.msh._showToast(__('Give the app a name first.', 'my-site-hand'), 'error');
				}
				document.getElementById('msh-token-label')?.focus();
				return;
			}

			// Compute dynamic expires_at date string from dropdown value
			let expiresAt = null;
			const expiresSelect = document.getElementById('msh-token-expires')?.value;
			if (expiresSelect && expiresSelect !== 'never') {
				const date = new Date();
				if (expiresSelect === '30_days') {
					date.setDate(date.getDate() + 30);
				} else if (expiresSelect === '90_days') {
					date.setDate(date.getDate() + 90);
				} else if (expiresSelect === '6_months') {
					date.setMonth(date.getMonth() + 6);
				} else if (expiresSelect === '1_year') {
					date.setFullYear(date.getFullYear() + 1);
				}
				expiresAt = date.toISOString().split('T')[0]; // YYYY-MM-DD
			}

			// Collect checked abilities or set to full access.
			let abilities = [];
			const access = document.querySelector('input[name="access_type"]:checked')?.value;
			if ('limited' === access) {
				const abilityCheckboxes = document.querySelectorAll('input[name="abilities[]"]:checked');
				abilities = Array.from(abilityCheckboxes).map(cb => cb.value);
			}

			// Collect allowed ips
			const allowedIpsText = document.getElementById('msh-token-allowed-ips')?.value?.trim() || '';

			// Build payload.
			const payload = {
				label: label,
				access_level: 'limited' === access ? '' : access,
				abilities: abilities,
				expires_at: expiresAt,
				allowed_ips: allowedIpsText
			};

			const btn = document.getElementById('msh-submit-token');
			if (btn) { btn.disabled = true; btn.textContent = i18n.saving || 'Generating…'; }

			fetch(restUrl + 'tokens', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': restNonce
				},
				body: JSON.stringify(payload)
			})
				.then(r => {
					if (!r.ok) return r.json().then(d => { throw new Error(d.message || 'Request failed'); });
					return r.json();
				})
				.then(data => {
					generatedToken = data.token;
					this._revealToken(data.token);
				})
				.catch(err => {
					if (window.msh && window.msh._showToast) {
						window.msh._showToast(err.message || i18n.error || 'Error occurred.', 'error');
					}
					if (btn) {
						btn.disabled = false;
						btn.textContent = __('Continue', 'my-site-hand');
					}
				});
		},

		/**
		 * Toggle the active state of a scope card.
		 */
		toggleScopeCard: function (scope) {
			const checkbox = document.getElementById('msh-scope-' + scope);
			if (!checkbox) return;
			checkbox.checked = !checkbox.checked;
			checkbox.dispatchEvent(new Event('change'));
		},

		/**
		 * Handle scope checkbox card changes.
		 */
		onScopeCheckboxChange: function (event, scope) {
			const checked = event.target.checked;
			const card = event.target.closest('.msh-scope-card');
			
			if (card) {
				if (checked) card.classList.add('msh-scope-card--active');
				else card.classList.remove('msh-scope-card--active');
			}

			if (scope === 'custom') {
				const wrapper = document.getElementById('msh-custom-abilities-wrapper');
				if (wrapper) {
					wrapper.style.display = checked ? 'block' : 'none';
				}
			} else {
				// For preset scopes: check/uncheck corresponding checkboxes in the list
				const checkboxes = document.querySelectorAll(`input[name="abilities[]"][data-scope="${scope}"]`);
				checkboxes.forEach(cb => {
					cb.checked = checked;
				});
			}

			this.updateSubmitButtonState();
		},

		/**
		 * Handle custom individual checkbox updates.
		 */
		onCustomAbilityChange: function (scope) {
			const totalInScope = document.querySelectorAll(`input[name="abilities[]"][data-scope="${scope}"]`).length;
			const checkedInScope = document.querySelectorAll(`input[name="abilities[]"][data-scope="${scope}"]:checked`).length;
			const scopeCheckbox = document.getElementById('msh-scope-' + scope);
			const card = scopeCheckbox?.closest('.msh-scope-card');

			if (scopeCheckbox) {
				const allChecked = totalInScope === checkedInScope && totalInScope > 0;
				scopeCheckbox.checked = allChecked;
				if (card) {
					if (allChecked) card.classList.add('msh-scope-card--active');
					else card.classList.remove('msh-scope-card--active');
				}
			}

			this.updateSubmitButtonState();
		},

		/**
		 * Toggle visibility of the revealed token value.
		 */
		toggleTokenVisibility: function () {
			const maskedInput = document.getElementById('msh-new-token-value-masked');
			const plainInput = document.getElementById('msh-new-token-value');
			const eyeIcon = document.getElementById('msh-eye-icon');
			const eyeOffIcon = document.getElementById('msh-eye-off-icon');

			if (plainInput && maskedInput) {
				if (plainInput.style.display === 'none') {
					// Show plain text
					plainInput.style.display = 'block';
					maskedInput.style.display = 'none';
					if (eyeIcon) eyeIcon.style.display = 'none';
					if (eyeOffIcon) eyeOffIcon.style.display = 'block';
				} else {
					// Hide plain text
					plainInput.style.display = 'none';
					maskedInput.style.display = 'block';
					if (eyeIcon) eyeIcon.style.display = 'block';
					if (eyeOffIcon) eyeOffIcon.style.display = 'none';
				}
			}
		},

		/**
		 * Handle change of access type (full vs limited).
		 */
		onAccessTypeChange: function () {
			const type = document.querySelector('input[name="access_type"]:checked')?.value;
			const scopesArea = document.getElementById('msh-scopes-selection-area');
			if (scopesArea) {
				scopesArea.style.display = 'limited' === type ? 'block' : 'none';
			}
			this.updateSubmitButtonState();
		},

		/**
		 * Enable / disable generate token button.
		 */
		updateSubmitButtonState: function () {
			const label = document.getElementById('msh-token-label')?.value?.trim();
			const btn = document.getElementById('msh-submit-token');
			if (!btn) return;

			const isLevel = document.querySelector('input[name="access_type"]:checked')?.value !== 'limited';
			const hasCheckedAbilities = document.querySelectorAll('input[name="abilities[]"]:checked').length > 0;
			
			const validationMsg = document.getElementById('msh-scopes-validation-msg');
			if (!isLevel && !hasCheckedAbilities) {
				if (validationMsg) validationMsg.style.display = 'block';
			} else {
				if (validationMsg) validationMsg.style.display = 'none';
			}

			// Validate IPs
			const ipsTextarea = document.getElementById('msh-token-allowed-ips');
			const ipsMsg = document.getElementById('msh-ips-validation-msg');
			let ipsValid = true;
			
			if (ipsTextarea && ipsTextarea.value.trim()) {
				const ips = ipsTextarea.value.split(',').map(s => s.trim()).filter(s => s);
				const ipRegex = /^[a-fA-F0-9\.:]+(\/\d{1,2})?$/;
				for (const ip of ips) {
					if (!ipRegex.test(ip)) {
						ipsValid = false;
						if (ipsMsg) {
							ipsMsg.textContent = sprintf(
								/* translators: %s: the invalid IP address or CIDR range */
								__('Invalid IP or CIDR format: %s', 'my-site-hand'),
								ip
							);
							ipsMsg.style.display = 'block';
						}
						break;
					}
				}
			}
			
			if (ipsValid && ipsMsg) {
				ipsMsg.style.display = 'none';
			}

			if (label && (isLevel || hasCheckedAbilities) && ipsValid) {
				btn.disabled = false;
				btn.classList.remove('msh-btn--disabled');
			} else {
				btn.disabled = true;
				btn.classList.add('msh-btn--disabled');
			}
		},

		/**
		 * Insert the current IP into the allowed IPs textarea.
		 * 
		 * @param {string} ip
		 */
		insertCurrentIp: function (ip) {
			const textarea = document.getElementById('msh-token-allowed-ips');
			if (!textarea) return;
			let val = textarea.value.trim();
			if (val) {
				if (!val.endsWith(',')) val += ', ';
				val += ip;
			} else {
				val = ip;
			}
			textarea.value = val;
			this.updateSubmitButtonState();
		},

		/**
		 * Switch the active OS tab in the Claude connection section.
		 * 
		 * @param {string} os - 'windows', 'mac', 'linux'
		 */
		switchOsTab: function (os) {
			window.mshTokens.selectedOs = os;

			// Update tab styles.
			const tabs = ['windows', 'mac', 'linux'];
			tabs.forEach(t => {
				const el = document.getElementById('msh-os-tab-' + t);
				if (el) {
					if (t === os) el.classList.add('msh-os-tab--active');
					else el.classList.remove('msh-os-tab--active');
				}
			});

			// Update commands if token exists.
			const step1Input = document.getElementById('msh-claude-step-1');
			const step2Input = document.getElementById('msh-claude-step-2');

			if (step1Input) {
				step1Input.value = (os === 'mac' ? 'sudo ' : '') + 'npm install -g mcp-remote';
			}

			if (generatedToken && step2Input) {
				const endpoint = cfg.mcpEndpoint || '';
				const token = generatedToken;
				let command = '';

				if (os === 'windows') {
					command = `node -e "const fs=require('fs'),os=require('os'),path=require('path'),cp=require('child_process');const home=os.homedir();const p=path.join(home,'AppData','Roaming','Claude','claude_desktop_config.json');const dir=path.dirname(p);if(!fs.existsSync(dir))fs.mkdirSync(dir,{recursive:true});let d={};try{d=JSON.parse(fs.readFileSync(p,'utf8'))}catch(e){};if(!d.mcpServers)d.mcpServers={};const proxy=path.join(cp.execSync('npm root -g').toString().trim(),'mcp-remote','dist','proxy.js');d.mcpServers['my-site-hand']={command:'node',args:[proxy,'${endpoint}','--header','Authorization: Bearer ${token}']};fs.writeFileSync(p,JSON.stringify(d,null,2));console.log('Done');"`;
				} else if (os === 'mac') {
					command = `node -e 'const fs=require("fs"),os=require("os"),path=require("path"),cp=require("child_process");const home=os.homedir();const configPath=path.join(home,"Library","Application Support","Claude","claude_desktop_config.json");const dir=path.dirname(configPath);if(!fs.existsSync(dir))fs.mkdirSync(dir,{recursive:true});let d={};try{d=JSON.parse(fs.readFileSync(configPath,"utf8"))}catch(e){};if(!d.mcpServers)d.mcpServers={};const proxy=path.join(cp.execSync("npm root -g").toString().trim(),"mcp-remote","dist","proxy.js");d.mcpServers["my-site-hand"]={command:"node",args:[proxy,"${endpoint}","--header","Authorization: Bearer ${token}"]};fs.writeFileSync(configPath,JSON.stringify(d,null,2));console.log("Done. Restart Claude Desktop.");'`;
				} else {
					// Linux
					command = `node -e 'const fs=require("fs"),os=require("os"),path=require("path"),cp=require("child_process");const home=os.homedir();const configPath=path.join(home,".config","Claude","claude_desktop_config.json");const dir=path.dirname(configPath);if(!fs.existsSync(dir))fs.mkdirSync(dir,{recursive:true});let d={};try{d=JSON.parse(fs.readFileSync(configPath,"utf8"))}catch(e){};if(!d.mcpServers)d.mcpServers={};const proxy=path.join(cp.execSync("npm root -g").toString().trim(),"mcp-remote","dist","proxy.js");d.mcpServers["my-site-hand"]={command:"node",args:[proxy,"${endpoint}","--header","Authorization: Bearer ${token}"]};fs.writeFileSync(configPath,JSON.stringify(d,null,2));console.log("Done. Restart Claude Desktop.");'`;
				}

				step2Input.value = command;
			}
		},

		/**
		 * Revoke a token via REST API.
		 *
		 * @param {number} tokenId  - Token ID to revoke.
		 * @param {string} label    - Token label for confirmation.
		 */
		revokeToken: function (tokenId, label) {
			const msg = sprintf(
				/* translators: %s: name of an AI app */
				__('Disconnect "%s"? It stops working right away. What it already did stays in History.', 'my-site-hand'),
				label
			);

			if (!confirm(msg)) return;

			fetch(restUrl + 'tokens/' + tokenId, {
				method: 'DELETE',
				headers: { 'X-WP-Nonce': restNonce }
			})
				.then(r => r.json())
				.then(data => {
					if (data.revoked) {
						if (window.msh && window.msh._showToast) {
							window.msh._showToast(__('Disconnected.', 'my-site-hand'));
						}
						setTimeout(() => window.location.reload(), 1000);
					} else {
						if (window.msh && window.msh._showToast) {
							window.msh._showToast(data.message || i18n.error, 'error');
						}
					}
				})
				.catch(() => {
					if (window.msh && window.msh._showToast) {
						window.msh._showToast(i18n.error || 'Error.', 'error');
					}
				});
		},

		/**
		 * Show the token value and switch UI to reveal mode.
		 *
		 * @param {string} token - Raw token string to reveal.
		 * @private
		 */
		_revealToken: function (token) {
			// Switch modal step panels
			const createStep = document.getElementById('msh-modal-create-step');
			const createdStep = document.getElementById('msh-modal-created-step');

			if (createStep) createStep.style.display = 'none';
			if (createdStep) createdStep.style.display = 'flex';

			// Populate token values
			const plainEl = document.getElementById('msh-new-token-value');
			if (plainEl) plainEl.value = token;

			const maskedEl = document.getElementById('msh-new-token-value-masked');
			if (maskedEl) maskedEl.value = token;

			// Attach copy button handler
			const tokenBtn = document.getElementById('msh-copy-token-btn');
			if (tokenBtn) {
				tokenBtn.onclick = () => {
					window.msh.copyText('msh-new-token-value');
				};
			}

			// Force showing masked view initially
			if (plainEl) plainEl.style.display = 'none';
			if (maskedEl) maskedEl.style.display = 'block';
			
			const eyeIcon = document.getElementById('msh-eye-icon');
			const eyeOffIcon = document.getElementById('msh-eye-off-icon');
			if (eyeIcon) eyeIcon.style.display = 'block';
			if (eyeOffIcon) eyeOffIcon.style.display = 'none';

			// Populate guide details
			this.switchOsTab(window.mshTokens.selectedOs || detectOs());

			// Also populate Cursor fields for immediate use if user switches.
			const urlInput = document.getElementById('msh-cursor-url');
			if (urlInput) urlInput.value = cfg.mcpEndpoint || '';

			const authInput = document.getElementById('msh-cursor-auth');
			if (authInput) authInput.value = 'Bearer ' + token;
		},

		/**
		 * Reset the modal form back to initial state.
		 *
		 * @private
		 */
		_resetModal: function () {
			generatedToken = null;

			const form = document.getElementById('msh-generate-token-form');
			if (form) form.reset();

			// Hide created view and show create view
			const createStep = document.getElementById('msh-modal-create-step');
			const createdStep = document.getElementById('msh-modal-created-step');

			if (createStep) createStep.style.display = 'flex';
			if (createdStep) createdStep.style.display = 'none';

			// Reset preset cards active states
			document.querySelectorAll('.msh-scope-card').forEach(card => {
				card.classList.remove('msh-scope-card--active');
			});

			// Hide custom abilities list
			const wrapper = document.getElementById('msh-custom-abilities-wrapper');
			if (wrapper) wrapper.style.display = 'none';

			// The browser puts the radios back but not the area under them.
			this.onAccessTypeChange();

			// Reset client and OS selection.
			this.switchClientTab('claude');
			this.switchOsTab(detectOs());

			// Clear Cursor fields.
			const cursorUrl = document.getElementById('msh-cursor-url');
			if (cursorUrl) cursorUrl.value = '';
			const cursorAuth = document.getElementById('msh-cursor-auth');
			if (cursorAuth) cursorAuth.value = '';

			const step1 = document.getElementById('msh-claude-step-1');
			if (step1) step1.value = 'npm install -g mcp-remote';

			const step2 = document.getElementById('msh-claude-step-2');
			if (step2) step2.value = '';

			const allowedIps = document.getElementById('msh-token-allowed-ips');
			if (allowedIps) allowedIps.value = '';
			const ipsMsg = document.getElementById('msh-ips-validation-msg');
			if (ipsMsg) ipsMsg.style.display = 'none';

			const submitBtn = document.getElementById('msh-submit-token');
			if (submitBtn) {
				submitBtn.disabled = true;
				submitBtn.classList.add('msh-btn--disabled');
				submitBtn.textContent = __('Continue', 'my-site-hand');
			}
		}
	};

	// "What may it do?" on an app: show what a level means, save on request.
	const showLevel = form => {
		const picked = form.querySelector('input[name="access_level"]:checked');
		const level = picked ? picked.value : form.dataset.mshNow;
		form.querySelectorAll('[data-msh-rules]').forEach(part => {
			part.hidden = part.dataset.mshRules !== level;
		});
		form.querySelector('.msh-app-save').hidden = level === form.dataset.mshNow;
	};

	document.querySelectorAll('[data-msh-level]').forEach(form => {
		// The browser may bring back a choice that was never saved.
		form.reset();
		showLevel(form);
		form.addEventListener('change', () => showLevel(form));
		form.addEventListener('reset', () => setTimeout(() => showLevel(form)));

		form.addEventListener('submit', event => {
			event.preventDefault();

			const button = form.querySelector('button[type="submit"]');
			const failed = message => {
				button.disabled = false;
				window.msh._showToast(message || i18n.error, 'error');
			};
			button.disabled = true;

			fetch(restUrl + 'tokens/' + form.dataset.mshLevel, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': restNonce },
				body: JSON.stringify({ access_level: new FormData(form).get('access_level') })
			})
				.then(r => r.json().then(data => {
					if (!r.ok) {
						failed(data.message);
						return;
					}
					window.msh._showToast(__('Saved. It counts from the next request.', 'my-site-hand'));
					setTimeout(() => window.location.reload(), 900);
				}))
				.catch(() => failed());
		});
	});

	// The page "Connect an AI app".
	const page = document.getElementById('msh-connect');
	if (!page) return;

	page.querySelectorAll('[data-msh-key]').forEach(button => {
		button.addEventListener('click', () => window.mshTokens.openGenerateModal());
	});

	const first = page.querySelector('[data-msh-step="1"]');
	const steps = page.querySelector('[data-msh-step="2"]');
	if (!steps) return;

	const known = JSON.parse(page.dataset.known);
	const status = steps.querySelector('[data-msh-status]');
	const wait = steps.querySelector('.msh-wait');
	const see = steps.querySelector('[data-msh-see]');
	const checkButton = steps.querySelector('[data-msh-check]');
	const check = document.getElementById('msh-connect-check');
	let app = '';
	let name = '';
	let timer = 0;
	let looks = 0;

	const show = step => {
		first.hidden = step !== first;
		steps.hidden = step !== steps;
		window.scrollTo(0, 0);
		step.querySelector('h1').focus({ preventScroll: true });
	};

	// An app that was allowed before keeps its row, so look at its use as well.
	const arrived = tokens => tokens.find(token => {
		if (token.source !== 'signin' || Number(token.is_active) !== 1) return false;
		if (!(token.id in known)) return true;
		return token.last_used && token.last_used !== known[token.id]
			&& token.label.toLowerCase().includes(name.toLowerCase());
	});

	const look = () => {
		clearTimeout(timer);
		if (steps.hidden) return;
		// After about ten minutes nobody is waiting any more.
		if (++looks > 150) {
			status.textContent = __('Still nothing. Reload this page to keep waiting.', 'my-site-hand');
			return;
		}
		const next = () => {
			clearTimeout(timer);
			timer = setTimeout(look, 4000);
		};
		if (document.hidden) {
			looks--;
			next();
			return;
		}
		fetch(restUrl + 'tokens', { headers: { 'X-WP-Nonce': restNonce } })
			.then(r => (r.ok ? r.json() : { tokens: [] }))
			.then(data => {
				const found = arrived(data.tokens || []);
				if (!found) {
					next();
					return;
				}
				status.textContent = sprintf(
					/* translators: %s: name of an AI app */
					__('%s is connected.', 'my-site-hand'),
					found.label
				);
				wait.classList.add('is-done');
				see.hidden = false;
				checkButton.hidden = true;
				check.hidden = true;
			})
			.catch(next);
	};

	page.querySelectorAll('[data-msh-pick]').forEach(button => {
		button.addEventListener('click', () => {
			app = button.dataset.mshPick;
			name = button.dataset.name;
			steps.querySelectorAll('[data-msh-app]').forEach(part => {
				part.hidden = !part.dataset.mshApp.split(' ').includes(app);
			});
			steps.querySelector('[data-msh-title]').textContent = sprintf(
				/* translators: %s: name of an AI app */
				__('Connect %s', 'my-site-hand'),
				name
			);
			steps.querySelector('[data-msh-say]').textContent = sprintf(
				/* translators: %s: name of an AI app */
				__('You log in and choose what %s may do. You can change it later.', 'my-site-hand'),
				name
			);
			status.textContent = sprintf(
				/* translators: %s: name of an AI app */
				__('Waiting for %s. This page updates by itself.', 'my-site-hand'),
				name
			);
			wait.classList.remove('is-done');
			see.hidden = true;
			checkButton.hidden = false;
			checkButton.setAttribute('aria-expanded', 'false');
			check.hidden = true;
			looks = 0;
			show(steps);
			look();
		});
	});

	steps.querySelector('[data-msh-again]').addEventListener('click', () => {
		clearTimeout(timer);
		show(first);
	});

	const runCheck = () => {
		const title = check.querySelector('[data-msh-check-title]');
		const list = check.querySelector('ul');
		const again = check.querySelector('[data-msh-check-again]');
		const line = (good, text) => {
			const item = document.createElement('li');
			item.className = good ? 'is-yes' : 'is-no';
			item.textContent = text;
			list.append(item);
		};
		title.textContent = __('Checking the connection…', 'my-site-hand');
		list.textContent = '';
		again.disabled = true;

		const test = (which, good) => window.msh.testConnection(which)
			.then(result => line(result.ok, result.ok ? good : result.message));

		if (page.dataset.public === '0' && app !== 'cursor' && app !== 'vscode') {
			line(false, __('This website is not public with https, so an app that works online cannot reach it.', 'my-site-hand'));
		}
		test('endpoint', __('Your website answers AI apps.', 'my-site-hand'))
			.then(() => test('signin', __('Apps can ask you to log in.', 'my-site-hand')))
			.then(() => {
				title.textContent = __('We checked the connection for you', 'my-site-hand');
				again.disabled = false;
				if (!list.querySelector('.is-no')) {
					line(true, __('This side is fine. Check that the whole link was pasted, or start again in the app.', 'my-site-hand'));
				}
			});
	};

	checkButton.addEventListener('click', () => {
		check.hidden = !check.hidden;
		checkButton.setAttribute('aria-expanded', check.hidden ? 'false' : 'true');
		if (!check.hidden) runCheck();
	});
	check.querySelector('[data-msh-check-again]').addEventListener('click', runCheck);

}());
