document.addEventListener('DOMContentLoaded', function () {
    // Remove legacy widget HTML if it was loaded from page cache
    var legacyBtn = document.getElementById('ts-guest-widget-btn');
    if (legacyBtn) legacyBtn.remove();
    var legacyPopup = document.getElementById('ts-guest-widget-popup');
    if (legacyPopup) legacyPopup.remove();

    if (typeof sahldeskWidgetData === 'undefined') return;

    var apiBase = sahldeskWidgetData.apiBase || '';
    var isStaging = apiBase.indexOf('staging-api') !== -1;
    var appDomain = isStaging ? 'https://staging-app.sahldesk.com' : 'https://app.sahldesk.com';
    var widgetUrl = appDomain + '/widget?api_key=' + encodeURIComponent(sahldeskWidgetData.apiKey) + 
                    '&lang=' + encodeURIComponent(sahldeskWidgetData.apiLanguage) + 
                    '&color=' + encodeURIComponent(sahldeskWidgetData.color);

    var iframe = document.createElement('iframe');
    iframe.id = 'ts-guest-widget-iframe';
    iframe.src = widgetUrl;
    iframe.style.position = 'fixed';
    iframe.style.bottom = '20px';
    iframe.style.right = '20px';
    iframe.style.width = '80px';
    iframe.style.height = '80px';
    iframe.style.border = 'none';
    iframe.style.background = 'transparent';
    iframe.style.zIndex = '999999';
    iframe.title = 'SahlDesk Support Widget';
    // pointer-events: none on the iframe container breaks clicks on the button inside the iframe if not careful.
    // but WidgetPage handles pointer-events. The iframe itself should have pointer events so we can click the button.
    
    document.body.appendChild(iframe);

    // Listen for events from the React app
    window.addEventListener('message', function (event) {
        if (event.data && event.data.type === 'SAHLDESK_EXPAND') {
            var wrappers = document.querySelectorAll('.sahldesk-login-wrapper, .sahldesk-create-ticket-wrapper, .sahldesk-register-wrapper');
            for (var i = 0; i < wrappers.length; i++) {
                wrappers[i].style.maxWidth = '100%';
            }
            return;
        }

        if (event.origin !== appDomain) return;
        
        if (event.data && event.data.type === 'SAHLDESK_RESIZE') {
            iframe.style.width = event.data.width + 'px';
            iframe.style.height = event.data.height + 'px';
        }
    });
});
