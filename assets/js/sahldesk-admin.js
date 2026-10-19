function sahldeskInitAdmin() {

    // 1. Setup Wizard Fallback Form Toggle
    var showFallbackBtn = document.getElementById('sahldesk-show-fallback-form');
    if (showFallbackBtn) {
        showFallbackBtn.addEventListener('click', function(e) {
            e.preventDefault();
            var fallbackForm = document.getElementById('sahldesk_fallback_form');
            var registerForm = document.getElementById('sahldesk_register_form');
            
            if (fallbackForm) fallbackForm.style.display = 'block';
            if (registerForm) registerForm.style.display = 'none';
            this.style.display = 'none';
        });
    }

    // 2. Settings API Key Password Toggle
    var toggleApiBtn = document.getElementById('sahldesk-toggle-api-key');
    if (toggleApiBtn) {
        toggleApiBtn.addEventListener('click', function(e) {
            e.preventDefault();
            var input = document.getElementById('sahldesk_tenant_api_key_input');
            if (input) {
                if (input.type === 'password') {
                    input.type = 'text';
                    this.textContent = typeof sahldeskAdminData !== 'undefined' ? sahldeskAdminData.i18n.hide : 'Hide';
                } else {
                    input.type = 'password';
                    this.textContent = typeof sahldeskAdminData !== 'undefined' ? sahldeskAdminData.i18n.show : 'Show';
                }
            }
        });
    }

    // 3. Billing Cycle Toggles (Upgrade Page)
    var annualBtn = document.getElementById('sahldesk-annual-toggle');
    var monthlyBtn = document.getElementById('sahldesk-monthly-toggle');
    
    if (annualBtn && monthlyBtn) {
        annualBtn.addEventListener('click', function() {
            sahldeskSetBilling('annual');
        });
        
        monthlyBtn.addEventListener('click', function() {
            sahldeskSetBilling('monthly');
        });
    }

    function sahldeskSetBilling(cycle) {
        if (typeof sahldeskAdminData === 'undefined' || !sahldeskAdminData.pricing) {
            return;
        }
        
        var upgradeBtn  = document.getElementById('sahldesk-upgrade-btn');
        var priceVal    = document.getElementById('sahldesk-price-value');
        var priceSub    = document.getElementById('sahldesk-price-sub');

        var data = sahldeskAdminData.pricing;

        if (cycle === 'annual') {
            annualBtn.style.background  = '#2563eb';
            annualBtn.style.color       = '#ffffff';
            annualBtn.style.boxShadow   = '0 1px 3px rgba(37,99,235,0.3)';
            annualBtn.style.fontWeight  = '700';

            monthlyBtn.style.background = 'transparent';
            monthlyBtn.style.color      = '#64748b';
            monthlyBtn.style.boxShadow  = 'none';
            monthlyBtn.style.fontWeight = '600';

            if (upgradeBtn) upgradeBtn.href = data.annualUrl;
            if (priceVal)   priceVal.innerText = data.currency + data.annualMonthly;
            if (priceSub) {
                priceSub.innerText   = data.currency + data.annualTotal + ' ' + data.i18n.billedAnnually;
                priceSub.style.color = '#10b981';
            }
        } else {
            monthlyBtn.style.background = '#2563eb';
            monthlyBtn.style.color      = '#ffffff';
            monthlyBtn.style.boxShadow  = '0 1px 3px rgba(37,99,235,0.3)';
            monthlyBtn.style.fontWeight = '700';

            annualBtn.style.background  = 'transparent';
            annualBtn.style.color       = '#64748b';
            annualBtn.style.boxShadow   = 'none';
            annualBtn.style.fontWeight  = '600';

            if (upgradeBtn) upgradeBtn.href = data.monthlyUrl;
            if (priceVal)   priceVal.innerText = data.currency + data.monthlyTotal;
            if (priceSub) {
                priceSub.innerText   = data.i18n.billedMonthly;
                priceSub.style.color = '#64748b';
            }
        }
    }

    // 4. BYO WABA Expandable Fields Toggle
    var byoCheckbox = document.getElementById('sahldesk_enable_byo_waba');
    if (byoCheckbox) {
        byoCheckbox.addEventListener('change', function() {
            var fields = document.querySelectorAll('.sahldesk-byo-waba-field');
            for (var i = 0; i < fields.length; i++) {
                fields[i].style.display = this.checked ? '' : 'none';
            }
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', sahldeskInitAdmin);
} else {
    sahldeskInitAdmin();
}
