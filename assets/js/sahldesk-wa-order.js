/**
 * SahlDesk 1-Click Order via WhatsApp
 *
 * @package SahlDesk
 */

(function ($) {
    'use strict';

    $(document).ready(function () {
        $(document).on('click', '#sahldesk-wa-order-btn', function (e) {
            e.preventDefault();

            var $btn = $(this);
            var config = window.sahldeskWaOrder || {};
            var phone = config.phone || '';

            if (!phone) {
                return;
            }

            // 1. Product title
            var title = $btn.attr('data-product-title') || $('.product_title, h1.entry-title').first().text().trim() || '';

            // 2. Quantity
            var $qtyInput = $('form.cart input.qty, form.cart input[name="quantity"]').first();
            var qty = $qtyInput.length && $qtyInput.val() ? $qtyInput.val() : '1';

            // 3. Price (check for active variation price first, then button data, then main price)
            var $varPrice = $('.woocommerce-variation-price .price').first();
            var price = '';
            if ($varPrice.length && $varPrice.text().trim()) {
                price = $varPrice.text().trim();
            } else if ($btn.attr('data-product-price')) {
                price = $btn.attr('data-product-price');
            } else {
                var $mainPrice = $('.summary .price').first();
                if ($mainPrice.length) {
                    price = $mainPrice.text().trim();
                }
            }
            price = price.replace(/\s+/g, ' ').trim();

            // 4. Product variation attributes (if variable product)
            var attributesLines = [];
            $('form.cart .variations select').each(function () {
                var $select = $(this);
                var val = $select.val();
                if (val) {
                    var attrName = $select.closest('tr').find('label').text().trim() ||
                                   $select.attr('data-attribute_name') ||
                                   $select.attr('name') || '';
                    attrName = attrName.replace(/[:：]$/, '').trim();
                    var selectedText = $select.find('option:selected').text().trim();
                    var displayVal = (selectedText && selectedText !== val) ? selectedText : val;
                    attributesLines.push('- ' + attrName + ': ' + displayVal);
                }
            });

            var attributesBlock = '';
            if (attributesLines.length > 0) {
                attributesBlock = attributesLines.join('\n') + '\n';
            }

            // 5. Current URL
            var currentUrl = $btn.attr('data-product-url') || window.location.href;

            // 6. Friendly message
            var greeting = config.msgGreeting || 'مرحباً، أود طلب المنتج:';
            var lblProduct = config.lblProduct || 'المنتج';
            var lblQty = config.lblQty || 'الكمية';
            var lblPrice = config.lblPrice || 'السعر';
            var lblLink = config.lblLink || 'الرابط';

            var messageParts = [
                greeting,
                '- ' + lblProduct + ': ' + title,
                '- ' + lblQty + ': ' + qty,
                '- ' + lblPrice + ': ' + price
            ];

            if (attributesBlock) {
                messageParts.push(attributesBlock.trim());
            }

            messageParts.push('- ' + lblLink + ': ' + currentUrl);

            var message = messageParts.join('\n');

            // 7. Merchant phone number sanitized to digits only
            var cleanPhone = phone.replace(/\D/g, '');

            // 8. Open WhatsApp URL in new window/tab
            var waUrl = 'https://wa.me/' + cleanPhone + '?text=' + encodeURIComponent(message);
            window.open(waUrl, '_blank');
        });
    });
})(jQuery);
