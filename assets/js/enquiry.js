/**
 * Product Enquiry for WooCommerce — Digitrix.
 * Opens the shared enquiry modal, submits via AJAX without a page reload.
 * No dependencies (vanilla JS).
 */
(function () {
	'use strict';

	var modal = null;
	var form = null;
	var statusEl = null;
	var submitBtn = null;
	var lastFocused = null;

	function openModal(button) {
		if (!modal) {
			return;
		}
		lastFocused = document.activeElement;

		var productId = button.getAttribute('data-dpew-product-id') || '';
		var productName = button.getAttribute('data-dpew-product-name') || '';
		var message = button.getAttribute('data-dpew-message') || '';

		document.getElementById('dpew-product-id').value = productId;
		document.getElementById('dpew-modal-product').textContent = productName;
		document.getElementById('dpew-message').value = message;
		setStatus('', false);

		modal.hidden = false;
		document.body.classList.add('dpew-modal-open');

		var firstField = document.getElementById('dpew-name');
		if (firstField) {
			firstField.focus();
		}
	}

	function closeModal() {
		if (!modal) {
			return;
		}
		modal.hidden = true;
		document.body.classList.remove('dpew-modal-open');
		if (lastFocused && typeof lastFocused.focus === 'function') {
			lastFocused.focus();
		}
	}

	function setStatus(text, isError) {
		if (!statusEl) {
			return;
		}
		statusEl.textContent = text || '';
		statusEl.classList.toggle('dpew-status-error', !!isError);
		statusEl.classList.toggle('dpew-status-success', !!text && !isError);
	}

	function onSubmit(event) {
		event.preventDefault();

		var data = new FormData(form);
		data.append('action', 'dpew_submit_enquiry');
		data.append('nonce', (window.dpewData && window.dpewData.nonce) || '');

		submitBtn.disabled = true;
		setStatus((window.dpewData && window.dpewData.i18n.sending) || 'Sending…', false);

		fetch((window.dpewData && window.dpewData.ajaxUrl) || '/wp-admin/admin-ajax.php', {
			method: 'POST',
			credentials: 'same-origin',
			body: data
		})
			.then(function (response) {
				return response.json();
			})
			.then(function (result) {
				if (result && result.success) {
					setStatus(
						(result.data && result.data.message) ||
							(window.dpewData && window.dpewData.i18n.success) ||
							'Thank you — your enquiry has been sent.',
						false
					);
					form.reset();
				} else {
					setStatus(
						(result && result.data && result.data.message) ||
							(window.dpewData && window.dpewData.i18n.error) ||
							'Something went wrong. Please try again.',
						true
					);
				}
			})
			.catch(function () {
				setStatus(
					(window.dpewData && window.dpewData.i18n.error) ||
						'Something went wrong. Please try again.',
					true
				);
			})
			.finally(function () {
				submitBtn.disabled = false;
			});
	}

	document.addEventListener('DOMContentLoaded', function () {
		modal = document.getElementById('dpew-modal');
		form = document.getElementById('dpew-enquiry-form');
		statusEl = document.getElementById('dpew-form-status');
		submitBtn = document.getElementById('dpew-submit');

		document.addEventListener('click', function (event) {
			var openBtn = event.target.closest ? event.target.closest('.dpew-enquiry-button') : null;
			if (openBtn) {
				openModal(openBtn);
				return;
			}
			var closeEl = event.target.closest ? event.target.closest('[data-dpew-close]') : null;
			if (closeEl) {
				closeModal();
			}
		});

		document.addEventListener('keydown', function (event) {
			if (modal && !modal.hidden && event.key === 'Escape') {
				closeModal();
			}
		});

		if (form) {
			form.addEventListener('submit', onSubmit);
		}
	});
})();
