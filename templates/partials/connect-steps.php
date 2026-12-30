<?php
/**
 * Setup steps for someone who already has an access key.
 *
 * Expects $my_site_hand_copy_icon and $my_site_hand_svg_allowed from
 * templates/admin/tokens.php. Filled in by assets/js/dashboard-connect.js.
 *
 * @package MySiteHand
 */

defined('ABSPATH') || exit;
?>
<details class="msh-panel msh-fold" id="msh-dash-connect">
	<summary><?php esc_html_e('I already have an access key. Show me the setup steps.', 'my-site-hand'); ?><?php \MySiteHand\Admin\UI::icon('chevron', 20); ?></summary>
	<div class="msh-fold-body">
		<div class="msh-card-body--pad">
			<div class="msh-form-group">
				<label class="msh-field-label" for="msh-dash-token"><?php esc_html_e('Paste your access key', 'my-site-hand'); ?></label>
				<input type="password" id="msh-dash-token" class="msh-input" style="max-width: 440px;"
					placeholder="msh_pk_••••••••••••" />
				<p class="msh-hint"><?php esc_html_e('It only fills in the lines below. It is not stored or sent anywhere.', 'my-site-hand'); ?></p>
			</div>

			<div class="msh-form-group">
				<label class="msh-field-label"><?php esc_html_e('Your app', 'my-site-hand'); ?></label>
				<div class="msh-tab-nav">
					<button type="button" id="msh-dash-client-tab-claude" class="msh-tab-btn msh-tab-btn--active"
						onclick="mysitehandDash.switchClient('claude')"><?php \MySiteHand\Admin\UI::logo('claude', 18); ?> <?php esc_html_e('Claude Desktop', 'my-site-hand'); ?></button>
					<button type="button" id="msh-dash-client-tab-cursor" class="msh-tab-btn"
						onclick="mysitehandDash.switchClient('cursor')"><?php esc_html_e('Cursor / IDEs', 'my-site-hand'); ?></button>
				</div>
			</div>
		</div>

		<!-- Claude Desktop -->
		<div id="msh-dash-claude-panel">
			<div class="msh-setting-item" style="grid-template-columns: minmax(0, 1fr);">
				<div>
					<label class="msh-field-label"><?php esc_html_e('Your computer', 'my-site-hand'); ?></label>
					<div class="msh-os-tabs" style="width: fit-content;">
						<button type="button" id="msh-dash-os-tab-windows" class="msh-os-tab"
							onclick="mysitehandDash.switchOs('windows')"><?php esc_html_e('Windows', 'my-site-hand'); ?></button>
						<button type="button" id="msh-dash-os-tab-mac" class="msh-os-tab"
							onclick="mysitehandDash.switchOs('mac')"><?php esc_html_e('macOS', 'my-site-hand'); ?></button>
						<button type="button" id="msh-dash-os-tab-linux" class="msh-os-tab"
							onclick="mysitehandDash.switchOs('linux')"><?php esc_html_e('Linux', 'my-site-hand'); ?></button>
					</div>
				</div>
			</div>

			<div class="msh-connect-grid" style="border-top: 1px solid var(--msh-n2);">
				<div class="msh-connect-cell" style="grid-column: span 3;">
					<div class="msh-connection-steps">
						<div class="msh-step">
							<div class="msh-step-label">
								<span class="msh-step-num">1</span><?php esc_html_e('Paste this in a terminal and press Enter', 'my-site-hand'); ?>
							</div>
							<div class="msh-dash-step-input-group">
								<input type="text" id="msh-dash-claude-step-1" class="msh-token-value"
									readonly value="npm install -g mcp-remote" />
								<button type="button" class="msh-copy-btn"
									onclick="mysitehand.copyText('msh-dash-claude-step-1')">
									<?php echo wp_kses($my_site_hand_copy_icon, $my_site_hand_svg_allowed); ?>
									<?php esc_html_e('Copy', 'my-site-hand'); ?>
								</button>
							</div>
						</div>

						<div class="msh-step">
							<div class="msh-step-label">
								<span class="msh-step-num">2</span><?php esc_html_e('When it has finished, paste this one', 'my-site-hand'); ?>
							</div>
							<div class="msh-dash-step-input-group">
								<input type="text" id="msh-dash-claude-step-2" class="msh-token-value"
									readonly
									placeholder="<?php esc_attr_e('Paste your access key above first', 'my-site-hand'); ?>" />
								<button type="button" class="msh-copy-btn"
									onclick="mysitehand.copyText('msh-dash-claude-step-2')">
									<?php echo wp_kses($my_site_hand_copy_icon, $my_site_hand_svg_allowed); ?>
									<?php esc_html_e('Copy', 'my-site-hand'); ?>
								</button>
							</div>
						</div>
					</div>

					<div class="msh-node-note">
						<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
						<span><?php esc_html_e('Then close Claude Desktop and open it again.', 'my-site-hand'); ?>
							<?php
							printf(
								/* translators: %s: link to nodejs.org */
								esc_html__('This needs Node.js. If the first line fails, install the LTS version from %s and try again.', 'my-site-hand'),
								'<a href="https://nodejs.org/" target="_blank" rel="noopener">nodejs.org</a>'
							); ?></span>
					</div>
				</div>
			</div>
		</div>

		<!-- Cursor / IDEs -->
		<div id="msh-dash-cursor-panel" style="display: none;">
			<div class="msh-connect-grid" style="border-top: 1px solid var(--msh-n2);">
				<div class="msh-connect-cell">
					<label class="msh-field-label"><?php esc_html_e('Server URL', 'my-site-hand'); ?></label>
					<div class="msh-dash-step-input-group">
						<input type="text" id="msh-dash-cursor-url" class="msh-token-value" readonly
							value="<?php echo esc_url(rest_url('my-site-hand/v1/mcp/streamable')); ?>" />
						<button type="button" class="msh-copy-btn" onclick="mysitehand.copyText('msh-dash-cursor-url')">
							<?php esc_html_e('Copy', 'my-site-hand'); ?>
						</button>
					</div>
				</div>
				<div class="msh-connect-cell">
					<label class="msh-field-label"><?php esc_html_e('Type', 'my-site-hand'); ?></label>
					<div class="msh-dash-step-input-group">
						<input type="text" id="msh-dash-cursor-type" class="msh-token-value" readonly value="http" />
						<button type="button" class="msh-copy-btn" onclick="mysitehand.copyText('msh-dash-cursor-type')">
							<?php esc_html_e('Copy', 'my-site-hand'); ?>
						</button>
					</div>
				</div>
				<div class="msh-connect-cell">
					<label class="msh-field-label"><?php esc_html_e('Authorization header', 'my-site-hand'); ?></label>
					<div class="msh-dash-step-input-group">
						<input type="text" id="msh-dash-cursor-auth" class="msh-token-value" readonly
							placeholder="Bearer YOUR_TOKEN" />
						<button type="button" class="msh-copy-btn" onclick="mysitehand.copyText('msh-dash-cursor-auth')">
							<?php esc_html_e('Copy', 'my-site-hand'); ?>
						</button>
					</div>
				</div>
			</div>
			<div class="msh-setting-item" style="grid-template-columns: minmax(0, 1fr);">
				<p class="msh-hint" style="margin: 0;"><?php esc_html_e('In Cursor: Settings → Features → MCP Servers → Add new MCP server. Set Type to HTTP, then paste the URL and the Authorization header.', 'my-site-hand'); ?></p>
			</div>
		</div>
	</div>
</details>
