/**
 * Rich text for starter site fields: bold, italic, links and line breaks.
 *
 * Shared by the editor's form and by editing on the page. The server runs the
 * same allowlist through wp_kses, so this cleaning is for the user's benefit,
 * not for safety.
 */
(function () {
	'use strict';

	const KEEP = { b: 'strong', strong: 'strong', i: 'em', em: 'em', a: 'a', br: 'br' };

	/** Parse HTML into nodes keeping only strong, em, a[href], br and text. */
	function cleanNodes(html) {
		const doc = new DOMParser().parseFromString('<div>' + (html || '') + '</div>', 'text/html');
		const out = [];
		const walk = (node, parent) => {
			node.childNodes.forEach((child) => {
				if (3 === child.nodeType) {
					parent.push(document.createTextNode(child.textContent));
					return;
				}
				if (1 !== child.nodeType) {
					return;
				}
				const tag = child.tagName.toLowerCase();
				if (KEEP[tag]) {
					const clean = document.createElement(KEEP[tag]);
					if ('a' === tag) {
						const href = child.getAttribute('href') || '';
						if (!/^(https?:\/\/|mailto:|tel:|\/)/i.test(href)) {
							walk(child, parent);
							return;
						}
						clean.setAttribute('href', href);
					}
					const kids = [];
					walk(child, kids);
					clean.append(...kids);
					parent.push(clean);
				} else {
					// Block-level wrappers from contenteditable become line breaks.
					if (('div' === tag || 'p' === tag) && parent.length) {
						parent.push(document.createElement('br'));
					}
					walk(child, parent);
				}
			});
		};
		walk(doc.body.firstChild, out);
		return out;
	}

	/** The clean HTML of an editable area. */
	function serialize(area) {
		const holder = document.createElement('div');
		holder.append(...cleanNodes(area.innerHTML));
		return holder.innerHTML.replace(/<br>$/, '').trim();
	}

	window.mysitehandRichText = { cleanNodes, serialize };
})();
