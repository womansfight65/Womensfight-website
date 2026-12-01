(function () {
	'use strict';
	if (typeof wfaCrm === 'undefined') { return; }

	function post(action, data) {
		var body = new FormData();
		body.append('action', action);
		body.append('nonce', wfaCrm.nonce);
		for (var k in data) {
			if (Object.prototype.hasOwnProperty.call(data, k) && data[k] !== null && data[k] !== undefined) {
				body.append(k, data[k]);
			}
		}
		return fetch(wfaCrm.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (r) { return r.json(); });
	}

	function formToObject(form) {
		var out = {};
		new FormData(form).forEach(function (value, key) { out[key] = value; });
		return out;
	}

	var overlay, drawer, tableRegion, cardsRegion;

	/* "Course Interested" field: show only the options matching the
	   currently selected Lead Type, and toggle the free-text input when
	   "+ Custom" is picked. Runs once right after the drawer/new-lead
	   form HTML is injected, and again on every lead_type/course change. */
	function filterCourseOptions(root) {
		var typeSel = root.querySelector('select[name="lead_type"]');
		var courseSel = root.querySelector('.crm-course-select');
		if (!typeSel || !courseSel) { return; }
		var type = typeSel.value;
		var selectedStillVisible = false;
		Array.prototype.forEach.call(courseSel.options, function (opt) {
			if (!opt.hasAttribute('data-lead-type')) { return; }
			var show = (opt.getAttribute('data-lead-type') === type);
			opt.hidden = !show;
			if (show && opt.selected) { selectedStillVisible = true; }
		});
		if (!selectedStillVisible && courseSel.value !== '' && courseSel.value !== '__custom__') {
			courseSel.value = '';
		}
	}

	function toggleCourseCustom(root) {
		var courseSel = root.querySelector('.crm-course-select');
		var customInput = root.querySelector('.crm-course-custom');
		if (!courseSel || !customInput) { return; }
		customInput.style.display = (courseSel.value === '__custom__') ? 'block' : 'none';
	}

	function initCourseField(root) {
		filterCourseOptions(root);
		toggleCourseCustom(root);
	}

	/* course_interested is submitted as the sentinel "__custom__" when
	   that option is chosen — swap it for the free-text value before
	   the AJAX post, and never send the helper field itself. */
	function resolveCourseCustom(data) {
		if (data.course_interested === '__custom__') {
			data.course_interested = data.course_interested_custom || '';
		}
		delete data.course_interested_custom;
		return data;
	}

	function openDrawerWithHtml(html) {
		drawer.innerHTML = '<button type="button" class="crm-drawer-close" id="crm-drawer-close">&times;</button>' + html;
		overlay.classList.add('open');
		document.body.style.overflow = 'hidden';
		initCourseField(drawer);
	}

	function closeDrawer() {
		overlay.classList.remove('open');
		document.body.style.overflow = '';
	}

	function loadLead(leadId) {
		post('wfa_crm_get_drawer', { lead_id: leadId }).then(function (res) {
			if (res.success) { openDrawerWithHtml(res.data.html); }
		});
	}

	function loadNewLeadForm() {
		post('wfa_crm_get_new_lead_form', {}).then(function (res) {
			if (res.success) { openDrawerWithHtml(res.data.html); }
		});
	}

	function currentFilters() {
		return {
			search: document.getElementById('crm-f-search').value,
			date_from: document.getElementById('crm-f-from').value,
			date_to: document.getElementById('crm-f-to').value,
			source: document.getElementById('crm-f-source').value,
			course: document.getElementById('crm-f-course').value,
			counselor: document.getElementById('crm-f-counselor').value,
			status: document.getElementById('crm-f-status').value,
			lead_type: document.getElementById('crm-f-type').value
		};
	}

	function refreshDashboard() {
		post('wfa_crm_get_dashboard', currentFilters()).then(function (res) {
			if (res.success) {
				cardsRegion.outerHTML = res.data.stats;
				cardsRegion = document.querySelector('.crm-cards');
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
		overlay = document.getElementById('crm-drawer-overlay');
		drawer = document.getElementById('crm-drawer');
		tableRegion = document.getElementById('crm-table-region');
		cardsRegion = document.querySelector('.crm-cards');

		overlay.addEventListener('click', function (e) {
			if (e.target === overlay) { closeDrawer(); }
		});

		document.addEventListener('click', function (e) {
			if (e.target.id === 'crm-drawer-close') { closeDrawer(); }
			if (e.target.classList.contains('crm-open-lead')) { loadLead(e.target.getAttribute('data-lead-id')); }
			if (e.target.id === 'crm-new-lead') { loadNewLeadForm(); }
			if (e.target.id === 'crm-f-clear') {
				document.getElementById('crm-f-search').value = '';
				document.getElementById('crm-f-from').value = '';
				document.getElementById('crm-f-to').value = '';
				document.getElementById('crm-f-source').value = '';
				document.getElementById('crm-f-course').value = '';
				document.getElementById('crm-f-counselor').value = '';
				document.getElementById('crm-f-status').value = '';
				document.getElementById('crm-f-type').value = '';
				refreshDashboard();
			}
			if (e.target.classList.contains('crm-fu-complete')) {
				post('wfa_crm_complete_followup', { followup_id: e.target.getAttribute('data-fu-id') }).then(function (res) {
					if (res.success) { openDrawerWithHtml(res.data.html); refreshDashboard(); }
				});
			}
			if (e.target.classList.contains('crm-delete-lead')) {
				var delLeadId = e.target.getAttribute('data-lead-id');
				if (!window.confirm('এই Lead এবং এর সব হিস্ট্রি (কথোপকথন, ফলো-আপ) স্থায়ীভাবে মুছে যাবে, ফেরত আনা যাবে না। নিশ্চিত?')) { return; }
				post('wfa_crm_delete_lead', { lead_id: delLeadId }).then(function (res) {
					if (res.success) { closeDrawer(); refreshDashboard(); }
					else { alert(res.data && res.data.message ? res.data.message : 'সমস্যা হয়েছে।'); }
				});
			}
		});

		/* Lead Type / Course Interested live filtering, delegated the
		   same way since both forms get replaced on every drawer load. */
		document.addEventListener('change', function (e) {
			if (e.target.matches('.crm-drawer-inner select[name="lead_type"]')) {
				filterCourseOptions(e.target.closest('.crm-drawer-inner'));
			}
			if (e.target.classList.contains('crm-course-select')) {
				toggleCourseCustom(e.target.closest('.crm-drawer-inner'));
			}
		});

		['crm-f-search', 'crm-f-from', 'crm-f-to', 'crm-f-source', 'crm-f-course', 'crm-f-counselor', 'crm-f-status', 'crm-f-type'].forEach(function (id) {
			var el = document.getElementById(id);
			if (el) { el.addEventListener('input', debouncedRefresh); el.addEventListener('change', debouncedRefresh); }
		});

		/* Delegated form submissions — the drawer's inner HTML is
		   replaced on every refresh, so listeners are attached to
		   `document` and matched by form id, not bound once to elements
		   that get thrown away. */
		document.addEventListener('submit', function (e) {
			var form = e.target;

			if (form.id === 'crm-new-lead-form') {
				e.preventDefault();
				post('wfa_crm_create_lead', resolveCourseCustom(formToObject(form))).then(function (res) {
					if (res.success) { closeDrawer(); refreshDashboard(); }
					else { alert(res.data && res.data.message ? res.data.message : 'সমস্যা হয়েছে।'); }
				});
			}

			if (form.id === 'crm-lead-info-form') {
				e.preventDefault();
				var leadId = form.closest('.crm-drawer-inner').getAttribute('data-lead-id');
				post('wfa_crm_save_lead_info', Object.assign({ lead_id: leadId }, resolveCourseCustom(formToObject(form)))).then(function (res) {
					if (res.success) { openDrawerWithHtml(res.data.html); refreshDashboard(); }
				});
			}

			if (form.id === 'crm-status-form') {
				e.preventDefault();
				var lid1 = form.closest('.crm-drawer-inner').getAttribute('data-lead-id');
				post('wfa_crm_change_status', Object.assign({ lead_id: lid1 }, formToObject(form))).then(function (res) {
					if (res.success) { openDrawerWithHtml(res.data.html); refreshDashboard(); }
				});
			}

			if (form.id === 'crm-conversation-form') {
				e.preventDefault();
				var lid2 = form.closest('.crm-drawer-inner').getAttribute('data-lead-id');
				post('wfa_crm_add_conversation', Object.assign({ lead_id: lid2 }, formToObject(form))).then(function (res) {
					if (res.success) { openDrawerWithHtml(res.data.html); refreshDashboard(); }
				});
			}

			if (form.id === 'crm-followup-form') {
				e.preventDefault();
				var lid3 = form.closest('.crm-drawer-inner').getAttribute('data-lead-id');
				post('wfa_crm_add_followup', Object.assign({ lead_id: lid3 }, formToObject(form))).then(function (res) {
					if (res.success) { openDrawerWithHtml(res.data.html); refreshDashboard(); }
				});
			}

			if (form.id === 'crm-admission-form') {
				e.preventDefault();
				var lid4 = form.closest('.crm-drawer-inner').getAttribute('data-lead-id');
				post('wfa_crm_convert_admission', Object.assign({ lead_id: lid4 }, formToObject(form))).then(function (res) {
					if (res.success) { openDrawerWithHtml(res.data.html); refreshDashboard(); }
					else { alert(res.data && res.data.message ? res.data.message : 'সমস্যা হয়েছে।'); }
				});
			}

			if (form.id === 'crm-commission-pay-form') {
				e.preventDefault();
				var lid5 = form.closest('.crm-drawer-inner').getAttribute('data-lead-id');
				if (!confirm('Commission পরিশোধ হয়েছে নিশ্চিত করছেন? এটা Accounts-এ Expense হিসেবে যোগ হবে।')) { return; }
				post('wfa_crm_pay_commission', Object.assign({ lead_id: lid5 }, formToObject(form))).then(function (res) {
					if (res.success) { openDrawerWithHtml(res.data.html); }
				});
			}
		});
	});
})();
