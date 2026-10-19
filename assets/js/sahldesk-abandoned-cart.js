/**
 * SahlDesk Abandoned Cart Client-Side Capture
 *
 * Listens to checkout billing fields and captures contact info via debounced AJAX.
 */
(function ($) {
    'use strict';

    if (typeof sahldeskCartCapture === 'undefined') {
        return;
    }

    var debounceTimer = null;
    var lastCapturedData = '';

    function captureCart() {
        var phoneEl = $('#billing_phone');
        var emailEl = $('#billing_email');
        var firstEl = $('#billing_first_name');
        var lastEl = $('#billing_last_name');

        var phone = phoneEl.length && phoneEl.val() ? $.trim(phoneEl.val()) : '';
        var email = emailEl.length && emailEl.val() ? $.trim(emailEl.val()) : '';
        var firstName = firstEl.length && firstEl.val() ? $.trim(firstEl.val()) : '';
        var lastName = lastEl.length && lastEl.val() ? $.trim(lastEl.val()) : '';

        // Verify at least phone or email is provided before firing
        if (!phone && !email) {
            return;
        }

        var currentPayload = JSON.stringify({
            phone: phone,
            email: email,
            first_name: firstName,
            last_name: lastName
        });

        // Avoid firing identical duplicate payloads
        if (currentPayload === lastCapturedData) {
            return;
        }

        lastCapturedData = currentPayload;

        $.ajax({
            url: sahldeskCartCapture.ajaxUrl,
            type: 'POST',
            data: {
                action: 'sahldesk_capture_abandoned_cart',
                nonce: sahldeskCartCapture.nonce,
                billing_phone: phone,
                billing_email: email,
                billing_first_name: firstName,
                billing_last_name: lastName
            },
            dataType: 'json'
        });
    }

    $(document).ready(function () {
        var inputSelectors = '#billing_phone, #billing_email, #billing_first_name, #billing_last_name';

        $(document).on('blur', inputSelectors, function () {
            if (debounceTimer) {
                clearTimeout(debounceTimer);
            }
            debounceTimer = setTimeout(function () {
                captureCart();
            }, 800);
        });
    });
})(jQuery);
