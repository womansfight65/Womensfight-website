(function () {
	'use strict';
	if (typeof wfaOa === 'undefined') { return; }

	function post(action, data) {
		var body = new FormData();
		body.append('action', action);
		body.append('nonce', wfaOa.nonce);
		for (var k in data) {
			if (Object.prototype.hasOwnProperty.call(data, k) && data[k] !== null && data[k] !== undefined) {
				body.append(k, data[k]);
			}
		}
		return fetch(wfaOa.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (r) { return r.json(); });
	}

	function formToObject(form) {
		var out = {};
		new FormData(form).forEach(function (value, key) { out[key] = value; });
		return out;
	}

	function formatMoney(n) {
		if (isNaN(n)) { n = 0; }
		return '৳' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
	}

	/* Recomputes the "মোট ব্যয়" / "মোট প্রফিট" preview live as staff
	   type — the actual authoritative totals are still recalculated
	   server-side on save, this is just instant feedback. */
	function recomputeLive(root) {
		var income = parseFloat(root.querySelector('input[name="total_income"]').value) || 0;
		var other = parseFloat(root.querySelector('input[name="other_expense"]').value) || 0;
		var ad = parseFloat(root.querySelector('input[name="ad_deposit"]').value) || 0;
		var expense = other + ad;
		var profit = income - expense;
		var expenseEl = root.querySelector('.oa-live-expense');
		var profitEl = root.querySelector('.oa-live-profit');
		if (expenseEl) { expenseEl.textContent = formatMoney(expense); }
		if (profitEl) {
			profitEl.textContent = formatMoney(profit);
			profitEl.style.color = (profit < 0) ? '#ff5c5c' : '';
		}
	}

	/* Expense-category field: toggle the free-text input when
	   "+ Custom" is picked, same pattern as Lead CRM's Course field. */
	function toggleCategoryCustom(root) {
		var sel = root.querySelector('.oa-category-select');
		var customInput = root.querySelector('.oa-category-custom');
		if (!sel || !customInput) { return; }
		customInput.style.display = (sel.value === '__custom__') ? 'block' : 'none';
	}

	function resolveCategoryCustom(data) {
		if (data.expense_category === '__custom__') {
			data.expense_category = data.expense_category_custom || '';
		}
		delete data.expense_category_custom;
		return data;
	}

	var overlay, drawer, tableRegion, statsRegion, breakdownRegion, adLedgerRegion;

	function refreshAdLedgerRegion(html, keepSearchFocus) {
		adLedgerRegion.outerHTML = html;
		adLedgerRegion = document.getElementById('oa-ad-ledger-section');
		if (keepSearchFocus) {
			var searchEl = document.getElementById('oa-ad-search');
			if (searchEl) {
				searchEl.focus();
				var v = searchEl.value;
				searchEl.value = '';
				searchEl.value = v;
			}
		}
	}

	function refreshAdLedger(keepSearchFocus) {
		var searchEl = document.getElementById('oa-ad-search');
		post('wfa_oa_search_ad_ledger', { search: searchEl ? searchEl.value : '' }).then(function (res) {
			if (res.success) { refreshAdLedgerRegion(res.data.html, keepSearchFocus); }
		});
	}

	var adSearchTimer;
	function debouncedAdSearch() {
		clearTimeout(adSearchTimer);
		adSearchTimer = setTimeout(function () { refreshAdLedger(true); }, 350);
	}

	function openDrawerWithHtml(html) {
		drawer.innerHTML = '<button type="button" class="oa-drawer-close" id="oa-drawer-close">&times;</button>' + html;
		overlay.classList.add('open');
		document.body.style.overflow = 'hidden';
		toggleCategoryCustom(drawer);
	}

	function closeDrawer() {
		overlay.classList.remove('open');
		document.body.style.overflow = '';
	}

	function loadOrder(orderId) {
		post('wfa_oa_get_drawer', { order_id: orderId }).then(function (res) {
			if (res.success) { openDrawerWithHtml(res.data.html); }
		});
	}

	function loadNewOrderForm() {
		post('wfa_oa_get_new_order_form', {}).then(function (res) {
			if (res.success) { openDrawerWithHtml(res.data.html); }
		});
	}

	function currentFilters() {
		return {
			search: document.getElementById('oa-f-search').value,
			year: document.getElementById('oa-f-year').value,
			month: document.getElementById('oa-f-month').value,
			category: document.getElementById('oa-f-category').value
		};
	}

	function refreshDashboard() {
		post('wfa_oa_get_dashboard', currentFilters()).then(function (res) {
			if (res.success) {
				statsRegion.innerHTML = res.data.stats;
				breakdownRegion.innerHTML = res.data.breakdown;
				tableRegion.innerHTML = res.data.table;
			}
		});
	}

	var filterTimer;
	function debouncedRefresh() {
		clearTimeout(filterTimer);
		filterTimer = setTimeout(refreshDashboard, 350);
	}

	document.addEventListener('DOMContentLoaded', function () {
		overlay = document.getElementById('oa-drawer-overlay');
		drawer = document.getElementById('oa-drawer');
		tableRegion = document.getElementById('oa-table-region');
		statsRegion = document.getElementById('oa-stats-region');
		breakdownRegion = document.getElementById('oa-breakdown-region');
		adLedgerRegion = document.getElementById('oa-ad-ledger-section');

		overlay.addEventListener('click', function (e) {
			if (e.target === overlay) { closeDrawer(); }
		});

		document.addEventListener('click', function (e) {
			if (e.target.id === 'oa-drawer-close') { closeDrawer(); }
			if (e.target.classList.contains('oa-open-order')) { loadOrder(e.target.getAttribute('data-order-id')); }
			if (e.target.id === 'oa-new-order') { loadNewOrderForm(); }
			if (e.target.classList.contains('oa-delete-order')) {
				var delId = e.target.getAttribute('data-order-id');
				if (!window.confirm('এই Order স্থায়ীভাবে মুছে যাবে, ফেরত আনা যাবে না। নিশ্চিত?')) { return; }
				post('wfa_oa_delete_order', { order_id: delId }).then(function (res) {
					if (res.success) { closeDrawer(); refreshDashboard(); }
					else { alert(res.data && res.data.message ? res.data.message : 'সমস্যা হয়েছে।'); }
				});
			}
			if (e.target.id === 'oa-new-ad-entry') {
				post('wfa_oa_get_ad_entry_form', {}).then(function (res) {
					if (res.success) { openDrawerWithHtml(res.data.html); }
				});
			}
			if (e.target.classList.contains('oa-settle-due')) {
				var owner = e.target.getAttribute('data-owner');
				var due = e.target.getAttribute('data-due');
				post('wfa_oa_get_ad_entry_form', {}).then(function (res) {
					if (!res.success) { return; }
					openDrawerWithHtml(res.data.html);
					var ownerInput = drawer.querySelector('input[name="owner_label"]');
					var amountInput = drawer.querySelector('input[name="amount"]');
					var typeSelect = drawer.querySelector('select[name="entry_type"]');
					var noteInput = drawer.querySelector('input[name="note"]');
					if (ownerInput) { ownerInput.value = owner; }
					if (amountInput) { amountInput.value = due; }
					if (typeSelect) { typeSelect.value = 'deposit'; }
					if (noteInput) { noteInput.value = 'বকেয়া সমাধান'; }
				});
			}
			if (e.target.classList.contains('oa-view-owner-history')) {
				post('wfa_oa_get_owner_history', { owner_label: e.target.getAttribute('data-owner') }).then(function (res) {
					if (res.success) { openDrawerWithHtml(res.data.html); }
				});
			}
			if (e.target.classList.contains('oa-edit-ad-entry')) {
				post('wfa_oa_get_ad_entry_edit_form', { entry_id: e.target.getAttribute('data-entry-id') }).then(function (res) {
					if (res.success) { openDrawerWithHtml(res.data.html); }
					else { alert(res.data && res.data.message ? res.data.message : 'সমস্যা হয়েছে।'); }
				});
			}
			if (e.target.classList.contains('oa-delete-ad-entry')) {
				var delEntryId = e.target.getAttribute('data-entry-id');
				if (!window.confirm('এই এন্ট্রি মুছে যাবে, নিশ্চিত?')) { return; }
				post('wfa_oa_delete_ad_entry', { entry_id: delEntryId }).then(function (res) {
					if (res.success) { closeDrawer(); refreshAdLedgerRegion(res.data.html); }
					else { alert(res.data && res.data.message ? res.data.message : 'সমস্যা হয়েছে।'); }
				});
			}
		});

		var searchEl = document.getElementById('oa-f-search');
		if (searchEl) { searchEl.addEventListener('input', debouncedRefresh); }
		['oa-f-year', 'oa-f-month', 'oa-f-category'].forEach(function (id) {
			var el = document.getElementById(id);
			if (el) { el.addEventListener('change', refreshDashboard); }
		});
		var clearBtn = document.getElementById('oa-f-clear');
		if (clearBtn) {
			clearBtn.addEventListener('click', function () {
				document.getElementById('oa-f-search').value = '';
				document.getElementById('oa-f-year').value = '';
				document.getElementById('oa-f-month').value = '';
				document.getElementById('oa-f-category').value = '';
				refreshDashboard();
			});
		}

		/* Live income/expense/profit recalculation as staff type. */
		document.addEventListener('input', function (e) {
			if (e.target.classList.contains('oa-live-input')) {
				recomputeLive(e.target.closest('.oa-drawer-inner'));
			}
			if (e.target.id === 'oa-ad-search') {
				debouncedAdSearch();
			}
		});

		document.addEventListener('change', function (e) {
			if (e.target.classList.contains('oa-category-select')) {
				toggleCategoryCustom(e.target.closest('.oa-drawer-inner'));
			}
			if (e.target.id === 'oa-usd-rate') {
				post('wfa_oa_update_usd_rate', { usd_rate: e.target.value }).then(function (res) {
					if (res.success) { refreshAdLedgerRegion(res.data.html); }
					else { alert(res.data && res.data.message ? res.data.message : 'সমস্যা হয়েছে।'); }
				});
			}
		});

		/* Delegated form submissions — the drawer's inner HTML is
		   replaced on every refresh, so listeners are attached to
		   `document` and matched by form id, not bound once to elements
		   that get thrown away. */
		document.addEventListener('submit', function (e) {
			var form = e.target;

			if (form.id === 'oa-new-order-form') {
				e.preventDefault();
				post('wfa_oa_create_order', resolveCategoryCustom(formToObject(form))).then(function (res) {
					if (res.success) { closeDrawer(); refreshDashboard(); }
					else { alert(res.data && res.data.message ? res.data.message : 'সমস্যা হয়েছে।'); }
				});
			}

			if (form.id === 'oa-order-info-form') {
				e.preventDefault();
				var orderId = form.closest('.oa-drawer-inner').getAttribute('data-order-id');
				post('wfa_oa_update_order', Object.assign({ order_id: orderId }, resolveCategoryCustom(formToObject(form)))).then(function (res) {
					if (res.success) { openDrawerWithHtml(res.data.html); refreshDashboard(); }
					else { alert(res.data && res.data.message ? res.data.message : 'সমস্যা হয়েছে।'); }
				});
			}

			if (form.id === 'oa-ad-entry-form') {
				e.preventDefault();
				post('wfa_oa_add_ad_entry', formToObject(form)).then(function (res) {
					if (res.success) { closeDrawer(); refreshAdLedgerRegion(res.data.html); }
					else { alert(res.data && res.data.message ? res.data.message : 'সমস্যা হয়েছে।'); }
				});
			}

			if (form.id === 'oa-ad-entry-edit-form') {
				e.preventDefault();
				post('wfa_oa_update_ad_entry', formToObject(form)).then(function (res) {
					if (res.success) { closeDrawer(); refreshAdLedgerRegion(res.data.html); }
					else { alert(res.data && res.data.message ? res.data.message : 'সমস্যা হয়েছে।'); }
				});
			}
		});
	});
})();
