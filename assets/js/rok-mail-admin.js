/* Rok Mailer admin scripts (vanilla JS, no dependencies). */
(function () {
	'use strict';

	var cfg = window.rokMail || { i18n: {} };
	var t = cfg.i18n;

	function $(sel, ctx) { return (ctx || document).querySelector(sel); }
	function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

	function post(action, data) {
		var fd = new FormData();
		fd.append('action', action);
		fd.append('nonce', cfg.nonce);
		Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
		return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd }).then(function (r) { return r.json(); });
	}

	function toast(msg, isError) {
		var el = $('#rm-toast');
		if (!el) { return; }
		el.textContent = msg;
		el.className = 'rm-toast' + (isError ? ' is-error' : '');
		el.hidden = false;
		clearTimeout(toast.timer);
		toast.timer = setTimeout(function () { el.hidden = true; }, 4000);
	}

	/* ---- Mailer logo cards + their panels --------------------------------- */
	function syncSlot(slot) {
		var checked = $('.rm-mailer-radio:checked', slot);
		var key = checked && checked.value !== '' ? checked.value : 'none';

		$$('.rm-mailer-card', slot).forEach(function (card) {
			var radio = $('.rm-mailer-radio', card);
			card.classList.toggle('is-selected', !!(radio && radio.checked));
		});

		// Panels of other mailers are hidden AND disabled, so their (same-named) inputs are not submitted.
		$$('[data-rm-show]', slot).forEach(function (panel) {
			var show = panel.getAttribute('data-rm-show').split(/\s+/);
			var visible = show.indexOf(key) !== -1;
			panel.hidden = !visible;
			$$('input, select, textarea', panel).forEach(function (el) {
				if (el.hasAttribute('data-rm-locked')) { return; }
				el.disabled = !visible;
			});
		});
	}
	$$('.rm-slot').forEach(syncSlot);
	document.addEventListener('change', function (e) {
		if (e.target && e.target.classList && e.target.classList.contains('rm-mailer-radio')) {
			var slot = e.target.closest('.rm-slot');
			if (slot) { syncSlot(slot); }
		}
	});

	/* ---- Settings panes ---------------------------------------------------- */
	var panes = $$('.rm-pane');
	function showPane(id) {
		if (!panes.length) { return; }
		var exists = panes.some(function (p) { return p.getAttribute('data-rm-pane-id') === id; });
		if (!exists) { id = 'general'; }
		panes.forEach(function (p) { p.hidden = p.getAttribute('data-rm-pane-id') !== id; });
		$$('.rm-subtab').forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-rm-pane') === id); });
		var field = $('#rm-pane-field');
		if (field) { field.value = id; }
	}
	if (panes.length) {
		$$('.rm-subtab').forEach(function (b) {
			b.addEventListener('click', function () {
				var id = b.getAttribute('data-rm-pane');
				showPane(id);
				if (window.history && window.history.replaceState) { window.history.replaceState(null, '', '#' + id); }
			});
		});
		document.addEventListener('click', function (e) {
			var go = e.target.closest ? e.target.closest('[data-rm-goto]') : null;
			if (go) {
				var id = go.getAttribute('data-rm-goto');
				showPane(id);
				if (window.history && window.history.replaceState) { window.history.replaceState(null, '', '#' + id); }
				window.scrollTo({ top: 0, behavior: 'smooth' });
			}
		});
		showPane((window.location.hash || '').replace('#', '') || 'general');
		window.addEventListener('hashchange', function () { showPane((window.location.hash || '').replace('#', '') || 'general'); });
	}

	/* ---- Repeatable rows (additional connections, routing rules) ---------- */
	function uid() {
		var id = Math.random().toString(36).replace(/[^a-z0-9]/g, '').slice(0, 8);
		return id.length >= 5 ? id : ('x' + Date.now().toString(36)).slice(0, 8);
	}
	$$('[data-rm-add]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var kind = btn.getAttribute('data-rm-add');
			var tpl = $('#rm-tpl-' + kind);
			var list = $('#rm-' + kind + '-list');
			if (!tpl || !list) { return; }
			var id = (kind === 'connection' ? 'c' : 'n') + uid();
			var wrap = document.createElement('div');
			wrap.innerHTML = tpl.innerHTML.replace(/__ID__/g, id);
			var item = wrap.firstElementChild;
			if (!item) { return; }
			list.appendChild(item);
			$$('.rm-slot', item).forEach(syncSlot);
		});
	});
	document.addEventListener('click', function (e) {
		var rm = e.target.closest ? e.target.closest('[data-rm-remove]') : null;
		if (rm) {
			var item = rm.closest('[data-rm-item]');
			if (item && item.parentNode) { item.parentNode.removeChild(item); }
		}
	});

	/* ---- Alert tests -------------------------------------------------------- */
	$$('[data-rm-alert-test]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var label = btn.textContent;
			btn.disabled = true;
			btn.textContent = t.working;
			post('rok_mail_alert_test', { channel: btn.getAttribute('data-rm-alert-test') }).then(function (res) {
				toast((res.data && res.data.message) || (res.success ? t.alertSent : t.error), !res.success);
			}).catch(function () { toast(t.error, true); }).then(function () {
				btn.disabled = false;
				btn.textContent = label;
			});
		});
	});

	/* ---- Copy to clipboard ------------------------------------------------ */
	$$('[data-rm-copy]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var input = $(btn.getAttribute('data-rm-copy'));
			if (!input) { return; }
			input.select();
			var done = function () { btn.textContent = t.copied; };
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(input.value).then(done);
			} else {
				document.execCommand('copy');
				done();
			}
		});
	});

	/* ---- Confirm dialogs on forms ---------------------------------------- */
	$$('form[data-rm-confirm]').forEach(function (form) {
		form.addEventListener('submit', function (e) {
			if (!window.confirm(form.getAttribute('data-rm-confirm'))) { e.preventDefault(); }
		});
	});

	/* ---- Log list: select all + bulk actions ------------------------------ */
	var all = $('#rm-check-all');
	if (all) {
		all.addEventListener('change', function () {
			$$('input[name="log_ids[]"]').forEach(function (c) { c.checked = all.checked; });
		});
	}
	$$('[data-rm-bulk]').forEach(function (btn) {
		btn.addEventListener('click', function (e) {
			var any = $$('input[name="log_ids[]"]').some(function (c) { return c.checked; });
			if (!any) {
				e.preventDefault();
				toast(t.selectLogs, true);
				return;
			}
			if (!window.confirm(btn.getAttribute('data-rm-bulk'))) { e.preventDefault(); }
		});
	});

	/* ---- Test email ------------------------------------------------------- */
	var testForm = $('#rm-test-form');
	if (testForm) {
		testForm.addEventListener('submit', function (e) {
			e.preventDefault();
			var btn = $('#rm-test-btn');
			var box = $('#rm-test-result');
			var original = btn.textContent;
			btn.disabled = true;
			btn.textContent = t.sending;
			box.hidden = true;

			post('rok_mail_send_test', {
				to: $('#rm-test-to').value,
				html: $('#rm-test-html').checked ? '1' : ''
			}).then(function (res) {
				var data = res.data || {};
				box.className = 'rm-result ' + (res.success ? 'is-success' : 'is-error');
				$('.rm-result-msg', box).textContent = data.message || t.error;

				var hints = $('.rm-result-hints', box);
				hints.innerHTML = '';
				(data.hints || []).forEach(function (h) {
					var li = document.createElement('li');
					li.textContent = h;
					hints.appendChild(li);
				});

				var details = $('.rm-result-debug', box);
				if (data.debug) {
					$('pre', details).textContent = data.debug;
					details.hidden = false;
				} else {
					details.hidden = true;
				}
				box.hidden = false;
			}).catch(function () {
				box.className = 'rm-result is-error';
				$('.rm-result-msg', box).textContent = t.error;
				box.hidden = false;
			}).then(function () {
				btn.disabled = false;
				btn.textContent = original;
			});
		});
	}

	/* ---- Log modal / resend ---------------------------------------------- */
	var modal = $('#rm-modal');
	var currentId = 0;

	function closeModal() { if (modal) { modal.hidden = true; } }

	function addMeta(dl, label, value) {
		var dt = document.createElement('dt');
		var dd = document.createElement('dd');
		dt.textContent = label;
		dd.textContent = value;
		dl.appendChild(dt);
		dl.appendChild(dd);
	}

	function openModal(id) {
		post('rok_mail_log_view', { id: id }).then(function (res) {
			if (!res.success) { toast((res.data && res.data.message) || t.error, true); return; }
			var d = res.data;
			currentId = d.id;

			var dl = $('#rm-modal-meta');
			dl.innerHTML = '';
			addMeta(dl, t.labelDate, d.date);
			addMeta(dl, t.labelTo, d.to);
			addMeta(dl, t.labelSubject, d.subject);
			addMeta(dl, t.labelMailer, d.mailer);
			addMeta(dl, t.labelSource, d.source);
			addMeta(dl, t.labelStatus, d.status);
			if (d.opens || d.clicks) {
				addMeta(dl, t.labelTracking, d.opens + ' ' + t.opens + ' · ' + d.clicks + ' ' + t.clicks);
			}
			if (d.files && d.files.length) {
				addMeta(dl, t.labelFiles, d.files.map(function (f) {
					return f.name + (f.size ? ' (' + f.size + ')' : '') + (f.stored ? '' : ' — ' + t.notStored);
				}).join(', '));
			}

			var err = $('#rm-modal-error');
			if (d.error) { err.textContent = d.error; err.hidden = false; } else { err.hidden = true; }

			var eml = $('#rm-modal-eml');
			if (eml) { eml.href = d.eml_url; eml.hidden = false; }

			var holder = $('#rm-modal-content');
			holder.innerHTML = '';
			if (!d.message) {
				holder.textContent = t.noContent;
			} else if (d.is_html) {
				// Sandboxed iframe: no scripts, no same-origin access.
				var frame = document.createElement('iframe');
				frame.setAttribute('sandbox', '');
				frame.setAttribute('referrerpolicy', 'no-referrer');
				frame.srcdoc = d.message;
				holder.appendChild(frame);
			} else {
				var pre = document.createElement('pre');
				pre.textContent = d.message;
				holder.appendChild(pre);
			}
			modal.hidden = false;
		}).catch(function () { toast(t.error, true); });
	}

	function resend(id, btn) {
		if (!window.confirm(t.confirmResend)) { return; }
		var label = btn ? btn.textContent : '';
		if (btn) { btn.disabled = true; btn.textContent = t.working; }
		post('rok_mail_log_resend', { id: id }).then(function (res) {
			toast((res.data && res.data.message) || (res.success ? t.resent : t.error), !res.success);
			if (res.success) { setTimeout(function () { window.location.reload(); }, 1200); }
		}).catch(function () { toast(t.error, true); }).then(function () {
			if (btn) { btn.disabled = false; btn.textContent = label; }
		});
	}

	$$('[data-rm-view]').forEach(function (b) {
		b.addEventListener('click', function () { openModal(b.getAttribute('data-rm-view')); });
	});
	$$('[data-rm-resend]').forEach(function (b) {
		b.addEventListener('click', function () { resend(b.getAttribute('data-rm-resend'), b); });
	});
	$$('[data-rm-close]').forEach(function (b) { b.addEventListener('click', closeModal); });
	var modalResend = $('#rm-modal-resend');
	if (modalResend) { modalResend.addEventListener('click', function () { resend(currentId, modalResend); }); }
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeModal(); } });

	/* ---- DNS check -------------------------------------------------------- */
	function addLine(list, state, text) {
		var icons = { ok: '✓', warn: '!', bad: '✕' };
		var li = document.createElement('li');
		li.className = 'rm-check-item rm-check-' + state;
		var icon = document.createElement('span');
		icon.className = 'rm-check-icon';
		icon.textContent = icons[state];
		var span = document.createElement('span');
		span.textContent = text;
		li.appendChild(icon);
		li.appendChild(span);
		list.appendChild(li);
	}

	var dnsForm = $('#rm-dns-form');
	if (dnsForm) {
		dnsForm.addEventListener('submit', function (e) {
			e.preventDefault();
			var list = $('#rm-dns-result');
			list.innerHTML = '';
			list.hidden = false;
			addLine(list, 'warn', t.checking);

			post('rok_mail_dns_check', { domain: $('#rm-dns-domain').value }).then(function (res) {
				list.innerHTML = '';
				if (!res.success) { addLine(list, 'bad', (res.data && res.data.message) || t.error); return; }
				var d = res.data;
				addLine(list, d.spf ? 'ok' : 'bad', 'SPF — ' + (d.spf ? t.found + ': ' + d.spf : t.missing));
				addLine(list, d.dkim.length ? 'ok' : 'warn', 'DKIM — ' + (d.dkim.length ? t.found + ': ' + d.dkim.join(', ') : t.missing));
				addLine(list, d.dmarc ? 'ok' : 'bad', 'DMARC — ' + (d.dmarc ? t.found + ': ' + d.dmarc : t.missing));
			}).catch(function () {
				list.innerHTML = '';
				addLine(list, 'bad', t.error);
			});
		});
	}
})();
