<?php

/**
 * Plugin Name: SahlDesk
 * Plugin URI: https://sahldesk.com/
 * Description: The complete ticketing system, help desk, AI inbox, and customer support solution.
 * Version: 1.7.21
 * Author: SahlDesk
 * Text Domain: sahldesk
 * License: GPLv2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 5.9
 * Requires PHP: 7.4
 *
 * @package SahlDesk
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
// -----------------------------------------------------------------------------
// Freemius Dual-Build Lifecycle Handler
// -----------------------------------------------------------------------------
$sahldesk_is_premium = false;
/* @fs_premium_only */
$sahldesk_is_premium = true;
/* @fs_end_premium_only */
if ( function_exists( 'sahldesk_fs' ) ) {
    sahldesk_fs()->set_basename( $sahldesk_is_premium, __FILE__ );
    return;
} else {
    // DO NOT REMOVE THIS IF, IT IS ESSENTIAL FOR THE DUAL-CODE LOAD HANDLING.
    if ( !function_exists( 'sahldesk_fs' ) ) {
        function sahldesk_fs() {
            global $sahldesk_fs;
            if ( !isset( $sahldesk_fs ) ) {
                require_once dirname( __FILE__ ) . '/vendor/freemius/start.php';
                $sahldesk_fs = fs_dynamic_init( array(
                    'id'               => '23268',
                    'slug'             => 'sahldesk',
                    'type'             => 'plugin',
                    'public_key'       => 'pk_22da665e521f5fdea813737e64420',
                    'is_premium'       => false,
                    'is_premium_only'  => false,
                    'has_addons'       => false,
                    'has_paid_plans'   => true,
                    'is_org_compliant' => true,
                    'menu'             => array(
                        'slug'       => 'sahldesk_settings_page',
                        'first-path' => 'admin.php?page=sahldesk_settings_page',
                        'contact'    => false,
                        'support'    => false,
                    ),
                    'is_live'          => true,
                ) );
            }
            return $sahldesk_fs;
        }

        sahldesk_fs();
        // Hide native Pricing page, and hide Account page if Free
        sahldesk_fs()->add_filter(
            'is_submenu_visible',
            function ( $is_visible, $submenu_id ) {
                if ( 'pricing' === $submenu_id ) {
                    return false;
                }
                if ( 'account' === $submenu_id && !sahldesk_fs()->can_use_premium_code() ) {
                    return false;
                }
                return $is_visible;
            },
            10,
            2
        );
        // Pass current WordPress admin locale and language to Freemius checkout
        sahldesk_fs()->add_filter( 'checkout_url', function ( $url ) {
            $user_locale = ( function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale() );
            $checkout_lang = ( 0 === strpos( $user_locale, 'ar' ) ? 'ar' : 'en' );
            return add_query_arg( array(
                'locale'   => $checkout_lang,
                'language' => $checkout_lang,
            ), $url );
        } );
        do_action( 'sahldesk_fs_loaded' );
    }
}
// -----------------------------------------------------------------------------
// Constants
// -----------------------------------------------------------------------------
if ( !defined( 'SAHLDESK_PLUGIN_VERSION' ) ) {
    define( 'SAHLDESK_PLUGIN_VERSION', '1.7.21' );
}
if ( !defined( 'SAHLDESK_VERSION' ) ) {
    define( 'SAHLDESK_VERSION', '1.7.21' );
}
if ( !defined( 'SAHLDESK_PLUGIN_DIR' ) ) {
    define( 'SAHLDESK_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}
if ( !defined( 'SAHLDESK_PLUGIN_URL' ) ) {
    define( 'SAHLDESK_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}
if ( !defined( 'SAHLDESK_API_BASE_URL' ) ) {
    $sahldesk_api_base = get_option( 'sahldesk_tenant_domain', 'https://api.sahldesk.com/api/v1' );
    define( 'SAHLDESK_API_BASE_URL', rtrim( $sahldesk_api_base, '/' ) );
}
if ( !defined( 'SAHLDESK_PORTAL_URL' ) ) {
    $sahldesk_default_portal = ( defined( 'SAHLDESK_STAGING' ) && SAHLDESK_STAGING ? 'https://staging-app.sahldesk.com' : 'https://app.sahldesk.com' );
    define( 'SAHLDESK_PORTAL_URL', get_option( 'sahldesk_portal_url', $sahldesk_default_portal ) );
}
// -----------------------------------------------------------------------------
// Core Utilities & Localization
// -----------------------------------------------------------------------------
if ( !function_exists( 'sahldesk_get_auth_token' ) ) {
    function sahldesk_get_auth_token() {
        return ( isset( $_COOKIE['sahldesk_auth'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['sahldesk_auth'] ) ) : '' );
    }

}
add_filter(
    'gettext_sahldesk',
    'sahldesk_translate_arabic',
    10,
    3
);
if ( !function_exists( 'sahldesk_translate_arabic' ) ) {
    function sahldesk_translate_arabic(  $translation, $text, $domain  ) {
        if ( 'sahldesk' !== $domain ) {
            return $translation;
        }
        $locale = ( function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale() );
        if ( strpos( $locale, 'ar' ) !== 0 && strpos( get_locale(), 'ar' ) !== 0 ) {
            return $translation;
        }
        $dict = sahldesk_get_arabic_dictionary();
        if ( isset( $dict[$text] ) ) {
            return $dict[$text];
        }
        return $translation;
    }

}
if ( !function_exists( 'sahldesk_translate_api_error' ) ) {
    function sahldesk_translate_api_error(  $msg  ) {
        $locale = ( function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale() );
        if ( strpos( $locale, 'ar' ) === 0 || strpos( get_locale(), 'ar' ) === 0 ) {
            $dict = sahldesk_get_arabic_dictionary();
            if ( isset( $dict[$msg] ) ) {
                return $dict[$msg];
            }
        }
        return $msg;
    }

}
if ( !function_exists( 'sahldesk_get_arabic_dictionary' ) ) {
    function sahldesk_get_arabic_dictionary() {
        return array(
            'SahlDesk'                                                                                                                               => 'SahlDesk',
            'SahlDesk Setup'                                                                                                                         => 'إعداد SahlDesk',
            'Inbox'                                                                                                                                  => 'صندوق الوارد',
            'Categories'                                                                                                                             => 'التصنيفات',
            'Reports'                                                                                                                                => 'التقارير',
            'Canned Responses'                                                                                                                       => 'الردود الجاهزة',
            'Sub-Statuses'                                                                                                                           => 'الحالات الفرعية',
            'User Roles'                                                                                                                             => 'أدوار المستخدمين',
            'Settings'                                                                                                                               => 'الإعدادات',
            'Upgrade'                                                                                                                                => 'الترقية',
            'SahlDesk Configuration'                                                                                                                 => 'إعدادات SahlDesk',
            'General Settings'                                                                                                                       => 'الإعدادات العامة',
            'Configure your SahlDesk API credentials and widget appearance. These settings control how SahlDesk interacts with your WordPress site.' => 'قم بتهيئة بيانات اعتماد واجهة برمجة تطبيقات SahlDesk ومظهر أداة الدعم. تتحكم هذه الإعدادات في كيفية تفاعل SahlDesk مع موقع ووردبريس الخاص بك.',
            'License / API Key'                                                                                                                      => 'مفتاح الترخيص / API',
            'Your unique API key from the SahlDesk portal.'                                                                                          => 'مفتاح API الفريد الخاص بك من بوابة SahlDesk.',
            'Show/Hide API Key'                                                                                                                      => 'إظهار/إخفاء مفتاح API',
            'Widget Theme Color'                                                                                                                     => 'لون مظهر أداة الدعم',
            'Select the primary color for the floating support widget.'                                                                              => 'اختر اللون الأساسي لأداة الدعم الفني العائمة.',
            'Allow Guest Tickets'                                                                                                                    => 'السماح بتذاكر الزوار',
            'Show'                                                                                                                                   => 'عرض',
            'Hide'                                                                                                                                   => 'إخفاء',
            'Enable passwordless guest tickets via Magic Links.'                                                                                     => 'تفعيل تذاكر الزوار بدون كلمة مرور عبر الروابط السحرية.',
            'Save Configuration'                                                                                                                     => 'حفظ الإعدادات',
            'Settings saved.'                                                                                                                        => 'تم حفظ الإعدادات بنجاح.',
            'Security check failed.'                                                                                                                 => 'فشل التحقق الأمني.',
            'SahlDesk Setup Wizard'                                                                                                                  => 'معالج إعداد SahlDesk',
            'Company Name'                                                                                                                           => 'اسم الشركة',
            'e.g. Acme Corp'                                                                                                                         => 'مثال: شركة النور',
            'Support Email Handle'                                                                                                                   => 'معرف بريد الدعم',
            'Admin Name'                                                                                                                             => 'اسم المسؤول',
            'Admin Email'                                                                                                                            => 'البريد الإلكتروني للمسؤول',
            'Password'                                                                                                                               => 'كلمة المرور',
            'Create Account & Connect'                                                                                                               => 'إنشاء حساب والربط',
            'Already have an account? Enter API Key'                                                                                                 => 'لديك حساب بالفعل؟ أدخل مفتاح API',
            'SahlDesk License Key'                                                                                                                   => 'مفتاح ترخيص SahlDesk',
            'Connect API Key'                                                                                                                        => 'ربط مفتاح API',
            'Registration failed. Please try again.'                                                                                                 => 'فشل التسجيل. يرجى المحاولة مرة أخرى.',
            'This email handle is already taken. Please choose another one.'                                                                         => 'معرف البريد الإلكتروني هذا مستخدم بالفعل. يرجى اختيار معرف آخر.',
            'Invalid email handle provided.'                                                                                                         => 'معرف البريد الإلكتروني غير صالح.',
            'An account with this email already exists.'                                                                                             => 'يوجد حساب مسجل بالفعل بهذا البريد الإلكتروني.',
            'Email already exists.'                                                                                                                  => 'البريد الإلكتروني مستخدم بالفعل.',
            'Missing required fields.'                                                                                                               => 'يرجى ملء جميع الحقول المطلوبة.',
            'Company registered successfully!'                                                                                                       => 'تم تسجيل الشركة بنجاح!',
            'Connection failed. Please check your API key.'                                                                                          => 'فشل الاتصال. يرجى التحقق من مفتاح API الخاص بك.',
            'Failed to connect to SahlDesk API.'                                                                                                     => 'فشل الاتصال بخوادم SahlDesk.',
            'Something went wrong. Please try again.'                                                                                                => 'حدث خطأ ما. يرجى المحاولة مرة أخرى.',
            'Support'                                                                                                                                => 'الدعم الفني',
            'Name (Optional)'                                                                                                                        => 'الاسم (اختياري)',
            'Email'                                                                                                                                  => 'البريد الإلكتروني',
            'Phone Number'                                                                                                                           => 'رقم الهاتف',
            'How can we help?'                                                                                                                       => 'كيف يمكننا مساعدتك؟',
            'Choose File'                                                                                                                            => 'اختر ملفاً',
            'No file chosen'                                                                                                                         => 'لم يتم اختيار ملف',
            'Send Message'                                                                                                                           => 'إرسال الرسالة',
            'Ticket Created'                                                                                                                         => 'تم إنشاء التذكرة',
            'A confirmation email has been sent.'                                                                                                    => 'تم إرسال بريد إلكتروني للتأكيد.',
            'Please fill out this field.'                                                                                                            => 'يرجى تعبئة هذا الحقل.',
            'Please fill out your email and issue.'                                                                                                  => 'يرجى كتابة البريد الإلكتروني وتفاصيل المشكلة.',
            'File must be under 5MB.'                                                                                                                => 'يجب أن يكون حجم الملف أقل من 5 ميجابايت.',
            'Return Item / Support'                                                                                                                  => 'إرجاع المنتج / الدعم',
            'Category'                                                                                                                               => 'التصنيف',
            'No ticket specified.'                                                                                                                   => 'لم يتم تحديد تذكرة.',
            'Please select a ticket from your support portal to view its details.'                                                                   => 'يرجى اختيار تذكرة من بوابة الدعم الفني للاطلاع على تفاصيلها.',
            'Go to Support Portal'                                                                                                                   => 'الانتقال إلى بوابة الدعم الفني',
            'Automatically create default support pages (/submit-ticket and /support-portal)'                                                        => 'إنشاء صفحات الدعم الافتراضية تلقائياً (/submit-ticket و /support-portal)',
            'Frontend Pages & Shortcodes'                                                                                                            => 'صفحات الموقع والأكواد القصيرة (Shortcodes)',
            'You can embed SahlDesk forms and portals anywhere on your site using shortcodes, or automatically generate default pages.'              => 'يمكنك تضمين نماذج وبوابات SahlDesk في أي مكان بموقعك باستخدام الأكواد القصيرة، أو إنشاء الصفحات الافتراضية تلقائياً.',
            'Generate / Restore Default Support Pages'                                                                                               => 'إنشاء / استعادة صفحات الدعم الافتراضية',
            'Default support pages created successfully.'                                                                                            => 'تم إنشاء صفحات الدعم الافتراضية بنجاح.',
            'Support pages already exist.'                                                                                                           => 'صفحات الدعم موجودة بالفعل.',
            'Available Shortcodes'                                                                                                                   => 'الأكواد القصيرة المتاحة',
            'Shortcode'                                                                                                                              => 'الكود القصير',
            'Description'                                                                                                                            => 'الوصف',
            'Default Slug'                                                                                                                           => 'الرابط الافتراضي',
            'Embeds the ticket submission form where customers or guests can open a new ticket.'                                                     => 'تضمين نموذج إرسال التذاكر حيث يمكن للعملاء أو الزوار فتح تذكرة جديدة.',
            'Embeds the customer support portal where users can view and reply to their tickets.'                                                    => 'تضمين بوابة دعم العملاء حيث يمكن للمستخدمين استعراض تذاكرهم والرد عليها.',
            'Embeds single ticket details (requires ?ticket_id=ID in the URL).'                                                                      => 'تضمين تفاصيل تذكرة محددة (يتطلب ?ticket_id=ID في الرابط).',
            'Embeds the standalone customer login form.'                                                                                             => 'تضمين نموذج تسجيل دخول العملاء المستقل.',
            'Embeds the standalone customer registration form.'                                                                                      => 'تضمين نموذج تسجيل حساب جديد للعملاء المستقل.',
            'Submit a Ticket'                                                                                                                        => 'إرسال تذكرة',
            'Support Portal'                                                                                                                         => 'بوابة الدعم',
            'Upgrade to SahlDesk Pro'                                                                                                                => 'الترقية إلى SahlDesk Pro',
            'Supercharge your customer support with AI automation, agent roles, canned responses, advanced reporting, and custom statuses.'          => 'ارتقِ بخدمة عملائك مع الأتمتة الذكية، أدوار فريق العمل، الردود الجاهزة، التقارير المتقدمة، والحالات المخصصة.',
            'Billed Annually'                                                                                                                        => 'الدفع السنوي',
            'Billed Monthly'                                                                                                                         => 'الدفع الشهري',
            'Save 20%'                                                                                                                               => 'وفر 20%',
            'Free'                                                                                                                                   => 'مجاناً',
            'Free Plan'                                                                                                                              => 'الخطة المجانية',
            'Pro Plan'                                                                                                                               => 'خطة Pro',
            'Current Active Plan'                                                                                                                    => 'خطتك الحالية النشطة',
            'Active Plan'                                                                                                                            => 'الخطة الحالية',
            'Unlimited Tickets'                                                                                                                      => 'تذاكر غير محدودة',
            'Ticket Categories'                                                                                                                      => 'تصنيفات التذاكر',
            'Floating Support Widget'                                                                                                                => 'أداة الدعم الفني العائمة',
            'Enable floating support widget on website frontend.'                                                                                    => 'تفعيل أداة الدعم الفني العائمة في واجهة الموقع.',
            'Display the floating support launcher on the frontend of your website.'                                                                 => 'إظهار زر نافذة الدعم العائم في أسفل صفحات موقعك.',
            'Embeddable Support Shortcodes'                                                                                                          => 'أكواد الدعم القصيرة القابلة للتضمين',
            'Guest Tickets & Magic Links'                                                                                                            => 'تذاكر الزوار والروابط السحرية',
            'Instant Email Notifications'                                                                                                            => 'إشعارات البريد الإلكتروني الفورية',
            'WooCommerce Order History Sync'                                                                                                         => 'مزامنة سجل طلبات ووكومرس',
            'Everything in Free, plus:'                                                                                                              => 'كل ميزات الخطة المجانية، بالإضافة إلى:',
            'Inbound Email-to-Ticket Conversion'                                                                                                     => 'تحويل رسائل البريد الإلكتروني إلى تذاكر تلقائياً',
            'AI-Powered Inbox & Smart Drafts'                                                                                                        => 'صندوق الوارد الذكي والمسودات التلقائية بالذكاء الاصطناعي',
            'Agent Roles & Permissions'                                                                                                              => 'أدوار وكلاء الدعم وإدارة الصلاحيات',
            'Canned Responses & Quick Replies'                                                                                                       => 'الردود الجاهزة والمسبقة لتسريع الخدمة',
            'Custom Ticket Sub-Statuses'                                                                                                             => 'حالات التذاكر الفرعية ومراحل العمل',
            'Advanced Analytics & Reports'                                                                                                           => 'تقارير متقدمة وتحليلات الأداء',
            '1-Click WooCommerce RMA Return Button'                                                                                                  => 'زر إرجاع الطلبات بضغطة زر لمتجر ووكومرس',
            'Priority Email & Ticket Support'                                                                                                        => 'أولوية الدعم الفني عبر البريد والتذاكر',
            'Start 14-Day Free Trial'                                                                                                                => 'ابدأ التجربة المجانية (14 يوماً)',
            'Upgrade to Pro'                                                                                                                         => 'الترقية إلى Pro',
            'Money Back Guarantee'                                                                                                                   => 'ضمان استرداد الأموال',
            '14-Day Money Back Guarantee'                                                                                                            => 'ضمان استرداد الأموال لمدة 14 يوماً',
            'Cancel anytime in 1-click'                                                                                                              => 'إلغاء الاشتراك في أي وقت بضغطة واحدة',
            'Secure checkout powered by Freemius'                                                                                                    => 'دفع آمن ومحمي بواسطة Freemius',
            'per month'                                                                                                                              => 'شهرياً',
            'billed annually'                                                                                                                        => 'تدفع سنوياً',
            'billed monthly'                                                                                                                         => 'تدفع شهرياً',
            'Dashboard'                                                                                                                              => 'لوحة التحكم',
            'SahlDesk Unified Support Portal'                                                                                                        => 'بوابة الدعم الموحدة لـ SahlDesk',
            'Access your unified inbox, customer tickets, and live WooCommerce order history directly in the cloud web application.'                 => 'قم بالوصول إلى صندوق الوارد الموحد وتذاكر العملاء وسجل طلبات ووكومرس المباشر من خلال تطبيق الويب السحابي.',
            'Open SahlDesk Inbox ↗'                                                                                                                => 'فتح صندوق وارد SahlDesk ↗',
            'Documentation & Guides ↗'                                                                                                             => 'التوثيق والأدلة ↗',
            'Connected to SahlDesk Cloud'                                                                                                            => 'متصل بسحابة SahlDesk',
            'Connect your WordPress / WooCommerce site to SahlDesk cloud helpdesk in 30 seconds.'                                                    => 'اربط موقع ووردبريس أو متجر ووكومرس بمنصة الدعم السحابية SahlDesk خلال 30 ثانية.',
        );
    }

}
// -----------------------------------------------------------------------------
// Activation & HPOS
// -----------------------------------------------------------------------------
register_activation_hook( __FILE__, 'sahldesk_activate' );
if ( !function_exists( 'sahldesk_activate' ) ) {
    function sahldesk_activate() {
        add_role( 'sahldesk_agent', 'SahlDesk Agent', array(
            'read' => true,
        ) );
    }

}
// Seamlessly map old ts_ options to new sahldesk_ options if the new ones don't exist yet
add_filter( 'default_option_sahldesk_tenant_api_key', function ( $default ) {
    return get_option( 'ts_tenant_api_key', $default );
} );
add_filter( 'default_option_sahldesk_setup_wizard_completed', function ( $default ) {
    return get_option( 'ts_setup_wizard_completed', $default );
} );
add_filter( 'default_option_sahldesk_tenant_domain', function ( $default ) {
    return get_option( 'ts_tenant_domain', $default );
} );
add_filter( 'default_option_sahldesk_portal_url', function ( $default ) {
    return get_option( 'ts_portal_url', $default );
} );
add_filter( 'default_option_sahldesk_widget_color', function ( $default ) {
    return get_option( 'ts_widget_color', $default );
} );
add_filter( 'default_option_sahldesk_enable_floating_widget', function ( $default ) {
    return get_option( 'ts_enable_floating_widget', $default );
} );
add_filter( 'default_option_sahldesk_allow_guest_tickets', function ( $default ) {
    return get_option( 'ts_allow_guest_tickets', $default );
} );
add_action( 'before_woocommerce_init', 'sahldesk_hpos_declare' );
if ( !function_exists( 'sahldesk_hpos_declare' ) ) {
    function sahldesk_hpos_declare() {
        if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        }
    }

}
// -----------------------------------------------------------------------------
// Admin Init & Enqueue
// -----------------------------------------------------------------------------
add_action( 'admin_init', 'sahldesk_handle_setup_wizard_post' );
if ( !function_exists( 'sahldesk_handle_setup_wizard_post' ) ) {
    function sahldesk_handle_setup_wizard_post() {
        if ( !current_user_can( 'manage_options' ) ) {
            return;
        }
        if ( isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['sahldesk_setup_nonce'] ) ) {
            if ( !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sahldesk_setup_nonce'] ) ), 'sahldesk_setup' ) ) {
                wp_die( esc_html__( 'Security check failed.', 'sahldesk' ) );
            }
            // Handle Fallback (Explicit API Key)
            if ( isset( $_POST['fallback_api_key'] ) && !empty( $_POST['fallback_api_key'] ) ) {
                $key = sanitize_text_field( wp_unslash( $_POST['fallback_api_key'] ) );
                update_option( 'sahldesk_tenant_api_key', $key );
                update_option( 'sahldesk_setup_wizard_completed', '1' );
                if ( !empty( $_POST['create_default_pages'] ) ) {
                    sahldesk_create_default_pages();
                }
                wp_remote_post( SAHLDESK_API_BASE_URL . '/plugin/complete-setup', array(
                    'headers' => array(
                        'X-Api-Key' => $key,
                    ),
                    'timeout' => 15,
                    'body'    => array(
                        'site_url' => get_site_url(),
                    ),
                ) );
                wp_safe_redirect( admin_url( 'admin.php?page=sahldesk_settings_page' ) );
                exit;
            }
            // Handle Registration
            if ( isset( 
                $_POST['reg_company_name'],
                $_POST['reg_admin_email'],
                $_POST['reg_admin_name'],
                $_POST['reg_admin_pass']
             ) ) {
                $company_name = sanitize_text_field( wp_unslash( $_POST['reg_company_name'] ) );
                $handle = ( isset( $_POST['reg_handle'] ) ? sanitize_text_field( wp_unslash( $_POST['reg_handle'] ) ) : '' );
                $admin_name = sanitize_text_field( wp_unslash( $_POST['reg_admin_name'] ) );
                $admin_email = sanitize_email( wp_unslash( $_POST['reg_admin_email'] ) );
                $admin_pass = sanitize_text_field( wp_unslash( $_POST['reg_admin_pass'] ) );
                $payload = array(
                    'CompanyName'   => $company_name,
                    'EmailHandle'   => $handle,
                    'AdminName'     => $admin_name,
                    'AdminEmail'    => $admin_email,
                    'AdminPassword' => $admin_pass,
                );
                $response = wp_remote_post( SAHLDESK_API_BASE_URL . '/Companies/register', array(
                    'headers' => array(
                        'Content-Type' => 'application/json',
                    ),
                    'body'    => wp_json_encode( $payload ),
                    'timeout' => 20,
                ) );
                if ( is_wp_error( $response ) ) {
                    $error_msg = $response->get_error_message();
                    add_action( 'admin_notices', function () use($error_msg) {
                        echo '<div class="notice notice-error"><p>' . esc_html( sahldesk_translate_api_error( $error_msg ) ) . '</p></div>';
                    } );
                } else {
                    $code = wp_remote_retrieve_response_code( $response );
                    $body = json_decode( wp_remote_retrieve_body( $response ), true );
                    if ( $code >= 200 && $code < 300 && isset( $body['apiKey'] ) ) {
                        update_option( 'sahldesk_tenant_api_key', sanitize_text_field( $body['apiKey'] ) );
                        update_option( 'sahldesk_setup_wizard_completed', '1' );
                        update_option( 'sahldesk_company_name', $company_name );
                        if ( !empty( $_POST['create_default_pages'] ) ) {
                            sahldesk_create_default_pages();
                        }
                        wp_remote_post( SAHLDESK_API_BASE_URL . '/plugin/complete-setup', array(
                            'headers' => array(
                                'X-Api-Key' => sanitize_text_field( $body['apiKey'] ),
                            ),
                            'timeout' => 15,
                            'body'    => array(
                                'site_url' => get_site_url(),
                            ),
                        ) );
                        wp_safe_redirect( admin_url( 'admin.php?page=sahldesk_settings_page' ) );
                        exit;
                    } else {
                        $err = ( isset( $body['message'] ) ? $body['message'] : __( 'Registration failed. Please try again.', 'sahldesk' ) );
                        add_action( 'admin_notices', function () use($err) {
                            echo '<div class="notice notice-error"><p>' . esc_html( sahldesk_translate_api_error( $err ) ) . '</p></div>';
                        } );
                    }
                }
            }
        }
    }

}
add_action( 'admin_enqueue_scripts', 'sahldesk_admin_enqueue_scripts' );
if ( !function_exists( 'sahldesk_admin_enqueue_scripts' ) ) {
    function sahldesk_admin_enqueue_scripts(  $hook  ) {
        if ( strpos( $hook, 'sahldesk_settings_page' ) === false && strpos( $hook, 'sahldesk_settings_subpage' ) === false && strpos( $hook, 'sahldesk_upgrade_page' ) === false ) {
            return;
        }
        wp_enqueue_script(
            'sahldesk-admin-js',
            SAHLDESK_PLUGIN_URL . 'assets/js/sahldesk-admin.js',
            array(),
            SAHLDESK_PLUGIN_VERSION,
            true
        );
        $data = array(
            'i18n' => array(
                'show' => __( 'Show', 'sahldesk' ),
                'hide' => __( 'Hide', 'sahldesk' ),
            ),
        );
        if ( function_exists( 'sahldesk_get_freemius_pricing_data' ) && strpos( $hook, 'sahldesk_upgrade_page' ) !== false ) {
            $pricing = sahldesk_get_freemius_pricing_data();
            $fs = ( function_exists( 'sahldesk_fs' ) ? sahldesk_fs() : null );
            if ( $fs ) {
                $user_locale = ( function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale() );
                $checkout_lang = ( 0 === strpos( $user_locale, 'ar' ) ? 'ar' : 'en' );
                $checkout_args = array(
                    'locale'   => $checkout_lang,
                    'language' => $checkout_lang,
                );
                $annual_url = $fs->checkout_url( 'annual', false, $checkout_args );
                $monthly_url = $fs->checkout_url( 'monthly', false, $checkout_args );
                $data['pricing'] = array(
                    'annualUrl'     => $annual_url,
                    'monthlyUrl'    => $monthly_url,
                    'currency'      => $pricing['currency_symbol'],
                    'annualMonthly' => number_format( $pricing['annual_monthly_equiv'], 2 ),
                    'annualTotal'   => number_format( $pricing['annual_price'], 2 ),
                    'monthlyTotal'  => number_format( $pricing['monthly_price'], 2 ),
                    'i18n'          => array(
                        'billedAnnually' => __( 'billed annually', 'sahldesk' ),
                        'billedMonthly'  => __( 'billed monthly', 'sahldesk' ),
                    ),
                );
            }
        }
        wp_localize_script( 'sahldesk-admin-js', 'sahldeskAdminData', $data );
    }

}
// -----------------------------------------------------------------------------
// Admin Menus & Bridge
// -----------------------------------------------------------------------------
add_action( 'admin_menu', 'sahldesk_register_all_admin_menus', 10 );
if ( !function_exists( 'sahldesk_register_all_admin_menus' ) ) {
    function sahldesk_register_all_admin_menus() {
        $completed = get_option( 'sahldesk_setup_wizard_completed', false );
        $api_key = get_option( 'sahldesk_tenant_api_key', '' );
        if ( !$completed || empty( $api_key ) ) {
            add_menu_page(
                __( 'SahlDesk Setup', 'sahldesk' ),
                __( 'SahlDesk', 'sahldesk' ),
                'manage_options',
                'sahldesk_settings_page',
                'sahldesk_render_setup_wizard_page',
                'dashicons-tickets-alt',
                30
            );
            return;
        }
        add_menu_page(
            __( 'SahlDesk', 'sahldesk' ),
            __( 'SahlDesk', 'sahldesk' ),
            'manage_options',
            'sahldesk_settings_page',
            'sahldesk_inbox_page',
            'dashicons-tickets-alt',
            30
        );
        add_submenu_page(
            'sahldesk_settings_page',
            __( 'Dashboard', 'sahldesk' ),
            __( 'Dashboard', 'sahldesk' ),
            'manage_options',
            'sahldesk_settings_page',
            'sahldesk_inbox_page'
        );
        add_submenu_page(
            'sahldesk_settings_page',
            __( 'Settings', 'sahldesk' ),
            __( 'Settings', 'sahldesk' ),
            'manage_options',
            'sahldesk_settings_subpage',
            'sahldesk_render_settings_page'
        );
        // Show our custom Upgrade page to free/trial users only.
        $show_upgrade = function_exists( 'sahldesk_fs' ) && !sahldesk_fs()->can_use_premium_code();
        if ( $show_upgrade ) {
            add_submenu_page(
                'sahldesk_settings_page',
                __( 'Upgrade', 'sahldesk' ) . ' ⭐',
                __( 'Upgrade', 'sahldesk' ) . ' ⭐',
                'manage_options',
                'sahldesk_upgrade_page',
                'sahldesk_render_custom_upgrade_page'
            );
        }
    }

}
if ( !function_exists( 'sahldesk_inbox_page' ) ) {
    function sahldesk_inbox_page() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading URL query parameter for display.
        if ( isset( $_GET['sahldesk_wizard'] ) && current_user_can( 'manage_options' ) ) {
            sahldesk_render_setup_wizard_page();
            return;
        }
        $api_key = get_option( 'sahldesk_tenant_api_key', '' );
        $token = sahldesk_get_auth_token();
        $current_user = wp_get_current_user();
        $admin_email = $current_user->user_email;
        $admin_name = $current_user->display_name;
        $wp_lang = substr( get_user_locale(), 0, 2 );
        $wp_admin = admin_url( 'admin.php?page=sahldesk_settings_page' );
        $is_pro = ( function_exists( 'sahldesk_fs' ) && sahldesk_fs()->can_use_premium_code() ? '1' : '0' );
        $company_name = get_option( 'sahldesk_company_name', '' );
        $portal_url = SAHLDESK_PORTAL_URL . '/inbox?api_key=' . urlencode( $api_key ) . '&admin_email=' . urlencode( $admin_email ) . '&admin_name=' . urlencode( $admin_name ) . (( !empty( $token ) ? '&token=' . urlencode( $token ) : '' )) . '&is_pro=' . $is_pro . '&lang=' . urlencode( $wp_lang ) . '&wp_admin=' . urlencode( $wp_admin );
        $plan_badge = ( $is_pro ? '<span style="background: #eef2ff; color: #4f46e5; padding: 4px 10px; border-radius: 9999px; font-size: 12px; font-weight: 600;">⭐ ' . esc_html__( 'SahlDesk Pro Active', 'sahldesk' ) . '</span>' : '<span style="background: #f1f5f9; color: #475569; padding: 4px 10px; border-radius: 9999px; font-size: 12px; font-weight: 600;">' . esc_html__( 'Free Plan', 'sahldesk' ) . '</span> <a href="' . esc_url( admin_url( 'admin.php?page=sahldesk_upgrade_page' ) ) . '" style="margin-left: 8px; font-size: 13px; text-decoration: none; color: #2563eb;">' . esc_html__( 'Upgrade', 'sahldesk' ) . '</a>' );
        ?>
        <div class="wrap" style="max-width: 800px; margin-top: 20px;">
            <div class="postbox" style="border-radius: 8px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);">
                <div style="background: #f8fafc; padding: 15px 20px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <div style="width: 10px; height: 10px; background: #22c55e; border-radius: 50%;"></div>
                        <span style="font-weight: 600; color: #0f172a; font-size: 14px;"><?php 
        esc_html_e( 'Connected to SahlDesk Cloud', 'sahldesk' );
        ?></span>
                        <?php 
        if ( !empty( $company_name ) ) {
            ?>
                            <span style="color: #64748b; font-size: 13px; margin-left: 6px;">(<?php 
            echo esc_html( $company_name );
            ?>)</span>
                        <?php 
        }
        ?>
                    </div>
                    <div>
                        <?php 
        echo wp_kses_post( $plan_badge );
        ?>
                    </div>
                </div>
                <div class="inside" style="padding: 40px; text-align: center;">
                    <h2 style="font-size: 24px; font-weight: 700; color: #0f172a; margin-top: 0; margin-bottom: 16px;"><?php 
        esc_html_e( 'SahlDesk Unified Support Portal', 'sahldesk' );
        ?></h2>
                    <p style="font-size: 16px; color: #475569; line-height: 1.6; max-width: 600px; margin: 0 auto 30px;">
                        <?php 
        esc_html_e( 'Access your unified inbox, customer tickets, and live WooCommerce order history directly in the cloud web application.', 'sahldesk' );
        ?>
                    </p>
                    <a href="<?php 
        echo esc_url( $portal_url );
        ?>" target="_blank" rel="noopener noreferrer" class="button button-primary button-hero" style="font-size: 16px; padding: 10px 24px; border-radius: 6px; background: #2563eb; border-color: #2563eb;"><?php 
        esc_html_e( 'Open SahlDesk Inbox ↗', 'sahldesk' );
        ?></a>
                    
                    <div style="margin-top: 40px; padding-top: 30px; border-top: 1px solid #e2e8f0;">
                        <a href="https://sahldesk.com/blog" target="_blank" rel="noopener noreferrer" class="button" style="text-decoration: none;"><?php 
        esc_html_e( 'Documentation & Guides ↗', 'sahldesk' );
        ?></a>
                    </div>
                </div>
            </div>
        </div>
        <?php 
    }

}
// -----------------------------------------------------------------------------
// Freemius Dynamic Pricing Helper
// -----------------------------------------------------------------------------
if ( !function_exists( 'sahldesk_get_freemius_pricing_data' ) ) {
    function sahldesk_get_freemius_pricing_data() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading URL query parameter for display.
        $force_refresh = isset( $_GET['refresh_pricing'] );
        $cached = ( $force_refresh ? false : get_transient( 'sahldesk_freemius_pricing_data' ) );
        if ( false !== $cached && is_array( $cached ) ) {
            return $cached;
        }
        $pricing = array(
            'monthly_price'        => 19.99,
            'annual_price'         => 191.88,
            'annual_monthly_equiv' => 15.99,
            'currency_symbol'      => '$',
            'discount_pct'         => 20,
            'plan_title'           => 'SahlDesk Pro',
        );
        if ( function_exists( 'sahldesk_fs' ) ) {
            try {
                $fs = sahldesk_fs();
                $api = $fs->get_api_plugin_scope();
                $data = $api->get( 'pricing.json?is_enriched=true' );
                if ( is_object( $data ) && !empty( $data->plans ) ) {
                    foreach ( $data->plans as $plan ) {
                        if ( $plan->name !== 'free' && isset( $data->all_plans_single_site_pricing->{$plan->id} ) ) {
                            $p = $data->all_plans_single_site_pricing->{$plan->id};
                            $m_price = ( isset( $p->monthly_price->usd ) ? floatval( $p->monthly_price->usd ) : 19.99 );
                            $a_price = ( isset( $p->annual_price->usd ) ? floatval( $p->annual_price->usd ) : 191.88 );
                            $pricing['monthly_price'] = round( $m_price, 2 );
                            $pricing['annual_price'] = round( $a_price, 2 );
                            $pricing['annual_monthly_equiv'] = round( $a_price / 12, 2 );
                            if ( $m_price > 0 ) {
                                $pricing['discount_pct'] = max( 0, round( (1 - $a_price / ($m_price * 12)) * 100 ) );
                            }
                            $pricing['plan_title'] = ( !empty( $plan->title ) ? $plan->title : 'SahlDesk Pro' );
                            break;
                        }
                    }
                    set_transient( 'sahldesk_freemius_pricing_data', $pricing, 12 * HOUR_IN_SECONDS );
                }
            } catch ( Exception $e ) {
                // Fall back to defaults
            }
        }
        return $pricing;
    }

}
// -----------------------------------------------------------------------------
// Native In-Dashboard Upgrade View
// -----------------------------------------------------------------------------
if ( !function_exists( 'sahldesk_render_custom_upgrade_page' ) ) {
    function sahldesk_render_custom_upgrade_page() {
        if ( !current_user_can( 'manage_options' ) ) {
            return;
        }
        $user_locale = ( function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale() );
        $checkout_lang = ( 0 === strpos( $user_locale, 'ar' ) ? 'ar' : 'en' );
        $checkout_args = array(
            'locale'   => $checkout_lang,
            'language' => $checkout_lang,
        );
        $annual_url = ( function_exists( 'sahldesk_fs' ) ? sahldesk_fs()->checkout_url( 'annual', false, $checkout_args ) : '#' );
        $monthly_url = ( function_exists( 'sahldesk_fs' ) ? sahldesk_fs()->checkout_url( 'monthly', false, $checkout_args ) : '#' );
        $pricing = sahldesk_get_freemius_pricing_data();
        $curr = $pricing['currency_symbol'];
        $annual_monthly = number_format( $pricing['annual_monthly_equiv'], 2 );
        $annual_total = number_format( $pricing['annual_price'], 2 );
        $monthly_val = number_format( $pricing['monthly_price'], 2 );
        $plan_display_title = ( !empty( $pricing['plan_title'] ) && $pricing['plan_title'] !== 'Free' ? $pricing['plan_title'] : 'SahlDesk Pro' );
        ?>
        <div class="wrap" style="max-width: 980px; margin: 30px auto; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
            <!-- Header -->
            <div style="text-align: center; margin-bottom: 35px;">
                <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 14px; border-radius: 9999px; font-size: 13px; font-weight: 700; background: #e0e7ff; color: #4338ca; margin-bottom: 14px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                    ⭐ <?php 
        echo esc_html( $plan_display_title );
        ?>
                </span>
                <h1 style="font-size: 32px; font-weight: 800; color: #0f172a; margin: 0 0 12px; line-height: 1.25;">
                    <?php 
        echo esc_html__( 'Upgrade to SahlDesk Pro', 'sahldesk' );
        ?>
                </h1>
                <p style="font-size: 16px; color: #64748b; max-width: 660px; margin: 0 auto; line-height: 1.6;">
                    <?php 
        echo esc_html__( 'Supercharge your customer support with AI automation, agent roles, canned responses, advanced reporting, and custom statuses.', 'sahldesk' );
        ?>
                </p>

                <!-- Billing Cycle Switcher -->
                <div style="margin-top: 24px; display: inline-flex; align-items: center; background: #f1f5f9; padding: 5px; border-radius: 9999px; border: 1px solid #e2e8f0; gap: 6px;">
                    <button type="button" id="sahldesk-annual-toggle" style="padding: 7px 18px; border-radius: 9999px; border: none; font-size: 13px; font-weight: 700; cursor: pointer; transition: all 0.2s ease; background: #2563eb; color: #ffffff; box-shadow: 0 1px 3px rgba(37,99,235,0.3);">
                        <?php 
        echo esc_html__( 'Billed Annually', 'sahldesk' );
        ?>
                        <span style="display: inline-block; margin-inline-start: 6px; padding: 2px 7px; border-radius: 9999px; font-size: 11px; background: #dcfce7; color: #166534;">
                            <?php 
        echo esc_html__( 'Save 20%', 'sahldesk' );
        ?>
                        </span>
                    </button>
                    <button type="button" id="sahldesk-monthly-toggle" style="padding: 7px 18px; border-radius: 9999px; border: none; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s ease; background: transparent; color: #64748b;">
                        <?php 
        echo esc_html__( 'Billed Monthly', 'sahldesk' );
        ?>
                    </button>
                </div>
            </div>

            <!-- Comparison Cards -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px; align-items: stretch; margin-bottom: 35px;">
                <!-- Free Card -->
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 32px 28px; display: flex; flex-direction: column; justify-content: space-between; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                    <div>
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                            <h3 style="font-size: 20px; font-weight: 700; color: #0f172a; margin: 0;">
                                <?php 
        echo esc_html__( 'Free Plan', 'sahldesk' );
        ?>
                            </h3>
                            <span style="font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 9999px; background: #f1f5f9; color: #475569;">
                                <?php 
        echo esc_html__( 'Current Active Plan', 'sahldesk' );
        ?>
                            </span>
                        </div>
                        <div style="margin-bottom: 24px;">
                            <span style="font-size: 36px; font-weight: 800; color: #0f172a;"><?php 
        echo esc_html( $curr );
        ?>0</span>
                            <span style="color: #64748b; font-size: 14px;">/ <?php 
        echo esc_html__( 'per month', 'sahldesk' );
        ?></span>
                        </div>
                        <ul style="list-style: none; margin: 0 0 28px 0; padding: 0; display: flex; flex-direction: column; gap: 14px;">
                            <li style="display: flex; align-items: center; gap: 10px; font-size: 14px; color: #334155;">
                                <span style="color: #10b981; font-weight: bold;">✓</span>
                                <?php 
        echo esc_html__( 'Unlimited Tickets', 'sahldesk' );
        ?>
                            </li>
                            <li style="display: flex; align-items: center; gap: 10px; font-size: 14px; color: #334155;">
                                <span style="color: #10b981; font-weight: bold;">✓</span>
                                <?php 
        echo esc_html__( 'Ticket Categories', 'sahldesk' );
        ?>
                            </li>
                            <li style="display: flex; align-items: center; gap: 10px; font-size: 14px; color: #334155;">
                                <span style="color: #10b981; font-weight: bold;">✓</span>
                                <?php 
        echo esc_html__( 'Floating Support Widget', 'sahldesk' );
        ?>
                            </li>
                            <li style="display: flex; align-items: center; gap: 10px; font-size: 14px; color: #334155;">
                                <span style="color: #10b981; font-weight: bold;">✓</span>
                                <?php 
        echo esc_html__( 'Instant Email Notifications', 'sahldesk' );
        ?>
                            </li>
                            <li style="display: flex; align-items: center; gap: 10px; font-size: 14px; color: #334155;">
                                <span style="color: #10b981; font-weight: bold;">✓</span>
                                <?php 
        echo esc_html__( 'WooCommerce Order History Sync', 'sahldesk' );
        ?>
                            </li>
                            <li style="display: flex; align-items: center; gap: 10px; font-size: 14px; color: #334155;">
                                <span style="color: #10b981; font-weight: bold;">✓</span>
                                <?php 
        echo esc_html__( 'Guest Tickets & Magic Links', 'sahldesk' );
        ?>
                            </li>
                            <li style="display: flex; align-items: center; gap: 10px; font-size: 14px; color: #334155;">
                                <span style="color: #10b981; font-weight: bold;">✓</span>
                                <?php 
        echo esc_html__( 'Embeddable Support Shortcodes', 'sahldesk' );
        ?>
                            </li>
                        </ul>
                    </div>
                    <button type="button" disabled="disabled" style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #cbd5e1; background: #f8fafc; color: #94a3b8; font-weight: 600; font-size: 14px; cursor: not-allowed; text-align: center;">
                        <?php 
        echo esc_html__( 'Active Plan', 'sahldesk' );
        ?>
                    </button>
                </div>

                <!-- Pro Card (Featured) -->
                <div style="background: #ffffff; border: 2px solid #2563eb; border-radius: 14px; padding: 32px 28px; display: flex; flex-direction: column; justify-content: space-between; position: relative; box-shadow: 0 10px 25px -5px rgba(37,99,235,0.1), 0 8px 10px -6px rgba(37,99,235,0.05);">
                    <div style="position: absolute; top: -14px; right: 28px; background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); color: #ffffff; padding: 4px 14px; border-radius: 9999px; font-size: 12px; font-weight: 700; box-shadow: 0 2px 6px rgba(37,99,235,0.3);">
                        ⭐ <?php 
        echo esc_html__( 'Pro Plan', 'sahldesk' );
        ?>
                    </div>
                    <div>
                        <div style="margin-bottom: 12px;">
                            <h3 style="font-size: 20px; font-weight: 700; color: #0f172a; margin: 0;">
                                <?php 
        echo esc_html( $plan_display_title );
        ?>
                            </h3>
                        </div>
                        <div style="margin-bottom: 24px;">
                            <span id="sahldesk-price-value" style="font-size: 38px; font-weight: 800; color: #0f172a;"><?php 
        echo esc_html( $curr . $annual_monthly );
        ?></span>
                            <span style="color: #64748b; font-size: 14px;">/ <?php 
        echo esc_html__( 'per month', 'sahldesk' );
        ?></span>
                            <div id="sahldesk-price-sub" style="font-size: 12px; color: #10b981; font-weight: 600; margin-top: 4px;">
                                <?php 
        echo esc_html( $curr . $annual_total . ' ' );
        echo esc_html__( 'billed annually', 'sahldesk' );
        ?>
                            </div>
                        </div>

                        <ul style="list-style: none; margin: 0 0 28px 0; padding: 0; display: flex; flex-direction: column; gap: 14px;">
                            <li style="display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 600; color: #1e293b;">
                                <span style="color: #2563eb; font-weight: bold;">✓</span>
                                <?php 
        echo esc_html__( 'Everything in Free, plus:', 'sahldesk' );
        ?>
                            </li>
                            <li style="display: flex; align-items: center; gap: 10px; font-size: 14px; color: #334155;">
                                <span style="color: #10b981; font-weight: bold;">✓</span>
                                <?php 
        echo esc_html__( 'Inbound Email-to-Ticket Conversion', 'sahldesk' );
        ?>
                            </li>
                            <li style="display: flex; align-items: center; gap: 10px; font-size: 14px; color: #334155;">
                                <span style="color: #10b981; font-weight: bold;">✓</span>
                                <?php 
        echo esc_html__( 'AI-Powered Inbox & Smart Drafts', 'sahldesk' );
        ?>
                            </li>
                            <li style="display: flex; align-items: center; gap: 10px; font-size: 14px; color: #334155;">
                                <span style="color: #10b981; font-weight: bold;">✓</span>
                                <?php 
        echo esc_html__( 'Agent Roles & Permissions', 'sahldesk' );
        ?>
                            </li>
                            <li style="display: flex; align-items: center; gap: 10px; font-size: 14px; color: #334155;">
                                <span style="color: #10b981; font-weight: bold;">✓</span>
                                <?php 
        echo esc_html__( 'Canned Responses & Quick Replies', 'sahldesk' );
        ?>
                            </li>
                            <li style="display: flex; align-items: center; gap: 10px; font-size: 14px; color: #334155;">
                                <span style="color: #10b981; font-weight: bold;">✓</span>
                                <?php 
        echo esc_html__( 'Custom Ticket Sub-Statuses', 'sahldesk' );
        ?>
                            </li>
                            <li style="display: flex; align-items: center; gap: 10px; font-size: 14px; color: #334155;">
                                <span style="color: #10b981; font-weight: bold;">✓</span>
                                <?php 
        echo esc_html__( 'Advanced Analytics & Reports', 'sahldesk' );
        ?>
                            </li>
                            <li style="display: flex; align-items: center; gap: 10px; font-size: 14px; color: #334155;">
                                <span style="color: #10b981; font-weight: bold;">✓</span>
                                <?php 
        echo esc_html__( '1-Click WooCommerce RMA Return Button', 'sahldesk' );
        ?>
                            </li>
                            <li style="display: flex; align-items: center; gap: 10px; font-size: 14px; color: #334155;">
                                <span style="color: #10b981; font-weight: bold;">✓</span>
                                <?php 
        echo esc_html__( 'Priority Email & Ticket Support', 'sahldesk' );
        ?>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <a id="sahldesk-upgrade-btn" href="<?php 
        echo esc_url( $annual_url );
        ?>" style="display: block; width: 100%; box-sizing: border-box; text-decoration: none; text-align: center; padding: 14px 20px; border-radius: 8px; background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); color: #ffffff; font-weight: 700; font-size: 15px; box-shadow: 0 4px 12px rgba(37,99,235,0.25); transition: all 0.2s ease;">
                            <?php 
        echo esc_html__( 'Upgrade to Pro', 'sahldesk' );
        ?> →
                        </a>
                        <div style="text-align: center; margin-top: 10px; font-size: 12px; color: #64748b;">
                            <?php 
        echo esc_html__( 'Money Back Guarantee', 'sahldesk' );
        ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Trust / Guarantee Footer -->
            <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 28px; padding-top: 20px; border-top: 1px solid #e2e8f0; color: #64748b; font-size: 13px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span>🛡️</span>
                    <span><?php 
        echo esc_html__( 'Money Back Guarantee', 'sahldesk' );
        ?></span>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span>⚡</span>
                    <span><?php 
        echo esc_html__( 'Cancel anytime in 1-click', 'sahldesk' );
        ?></span>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span>🔒</span>
                    <span><?php 
        echo esc_html__( 'Secure checkout powered by Freemius', 'sahldesk' );
        ?></span>
                </div>
            </div>
        </div>
        <?php 
    }

}
// -----------------------------------------------------------------------------
// Default Pages Creator
// -----------------------------------------------------------------------------
if ( !function_exists( 'sahldesk_create_default_pages' ) ) {
    function sahldesk_create_default_pages() {
        $pages_created = 0;
        $is_ar = strpos( get_locale(), 'ar' ) === 0 || function_exists( 'get_user_locale' ) && strpos( get_user_locale(), 'ar' ) === 0;
        // 1. Submit Ticket Page
        $submit_slug = 'submit-ticket';
        $existing_submit = get_page_by_path( $submit_slug, OBJECT, 'page' );
        if ( $existing_submit && 'trash' === $existing_submit->post_status ) {
            wp_untrash_post( $existing_submit->ID );
            wp_publish_post( $existing_submit->ID );
            $pages_created++;
        } elseif ( !$existing_submit ) {
            $submit_title = ( $is_ar ? 'إرسال تذكرة' : 'Submit a Ticket' );
            wp_insert_post( array(
                'post_title'     => $submit_title,
                'post_name'      => $submit_slug,
                'post_content'   => '<!-- wp:shortcode -->[sahldesk_create_ticket]<!-- /wp:shortcode -->',
                'post_status'    => 'publish',
                'post_type'      => 'page',
                'comment_status' => 'closed',
            ) );
            $pages_created++;
        }
        // 2. Customer Support Portal Page
        $portal_slug = 'support-portal';
        $existing_portal = get_page_by_path( $portal_slug, OBJECT, 'page' );
        if ( $existing_portal && 'trash' === $existing_portal->post_status ) {
            wp_untrash_post( $existing_portal->ID );
            wp_publish_post( $existing_portal->ID );
            $pages_created++;
        } elseif ( !$existing_portal ) {
            $portal_title = ( $is_ar ? 'بوابة الدعم' : 'Support Portal' );
            wp_insert_post( array(
                'post_title'     => $portal_title,
                'post_name'      => $portal_slug,
                'post_content'   => '<!-- wp:shortcode -->[sahldesk_dashboard]<!-- /wp:shortcode -->',
                'post_status'    => 'publish',
                'post_type'      => 'page',
                'comment_status' => 'closed',
            ) );
            $pages_created++;
        }
        return $pages_created;
    }

}
// -----------------------------------------------------------------------------
// Setup Wizard (POST /plugin/complete-setup)
// -----------------------------------------------------------------------------
if ( !function_exists( 'sahldesk_render_setup_wizard_page' ) ) {
    function sahldesk_render_setup_wizard_page() {
        if ( !current_user_can( 'manage_options' ) ) {
            return;
        }
        $nonce = wp_create_nonce( 'sahldesk_setup' );
        $current_user = wp_get_current_user();
        $default_handle = sanitize_title( get_bloginfo( 'name' ) );
        $default_handle = preg_replace( '/[^a-z0-9]/', '', strtolower( $default_handle ) );
        if ( empty( $default_handle ) ) {
            $default_handle = 'support';
        }
        ?>
        <div class="wrap" style="max-width: 600px; margin: 40px auto; background: #fff; padding: 40px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
            <h1 style="text-align:center; font-size: 24px; color: #1e293b; margin-bottom: 30px;"><?php 
        echo esc_html__( 'SahlDesk Setup Wizard', 'sahldesk' );
        ?></h1>
            <p style="text-align: center; color: #64748b; font-size: 14px; margin-top: -15px; margin-bottom: 25px;"><?php 
        echo esc_html__( 'Connect your WordPress / WooCommerce site to SahlDesk cloud helpdesk in 30 seconds.', 'sahldesk' );
        ?></p>
            
            <form method="POST" id="sahldesk_register_form">
                <input type="hidden" name="sahldesk_setup_nonce" value="<?php 
        echo esc_attr( $nonce );
        ?>" />
                
                <div style="margin-bottom: 15px;">
                    <label style="display:block; margin-bottom:5px; font-weight:600;"><?php 
        echo esc_html__( 'Company Name', 'sahldesk' );
        ?></label>
                    <input type="text" name="reg_company_name" required style="width:100%; padding: 8px;" value="<?php 
        echo esc_attr( get_bloginfo( 'name' ) );
        ?>" placeholder="<?php 
        echo esc_attr__( 'e.g. Acme Corp', 'sahldesk' );
        ?>" />
                </div>

                <div style="margin-bottom: 15px;">
                    <label style="display:block; margin-bottom:5px; font-weight:600;"><?php 
        echo esc_html__( 'Support Email Handle', 'sahldesk' );
        ?></label>
                    <div dir="ltr" style="display:flex; align-items:center;">
                        <input type="text" name="reg_handle" dir="ltr" style="flex:1; padding: 8px; border-top-right-radius:0; border-bottom-right-radius:0; text-align: left;" value="<?php 
        echo esc_attr( $default_handle );
        ?>" placeholder="help" />
                        <span dir="ltr" style="background: #f1f5f9; border: 1px solid #8c8f94; border-left: none; padding: 8px 12px; color: #475569; border-top-left-radius:0; border-bottom-left-radius:0; border-top-right-radius:4px; border-bottom-right-radius:4px;">@sahldesk.com</span>
                    </div>
                </div>

                <input type="hidden" name="reg_admin_name" value="<?php 
        echo esc_attr( $current_user->display_name );
        ?>" />

                <div style="margin-bottom: 15px;">
                    <label style="display:block; margin-bottom:5px; font-weight:600;"><?php 
        echo esc_html__( 'Admin Email', 'sahldesk' );
        ?></label>
                    <input type="email" name="reg_admin_email" value="<?php 
        echo esc_attr( $current_user->user_email );
        ?>" required style="width:100%; padding: 8px; text-align: <?php 
        echo ( is_rtl() ? 'right' : 'left' );
        ?>;" />
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display:block; margin-bottom:5px; font-weight:600;"><?php 
        echo esc_html__( 'Password', 'sahldesk' );
        ?></label>
                    <input type="password" name="reg_admin_pass" required style="width:100%; padding: 8px; text-align: <?php 
        echo ( is_rtl() ? 'right' : 'left' );
        ?>;" />
                </div>

                <div style="margin-bottom: 25px; padding: 12px 14px; background: #f8fafc; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <label style="display: flex; align-items: center; gap: 10px; font-weight: 500; cursor: pointer; color: #334155; font-size: 13px;">
                        <input type="checkbox" name="create_default_pages" value="1" checked="checked" style="margin: 0;" />
                        <span><?php 
        echo esc_html__( 'Automatically create default support pages (/submit-ticket and /support-portal)', 'sahldesk' );
        ?></span>
                    </label>
                </div>

                <button type="submit" class="button button-primary button-large" style="width:100%;"><?php 
        echo esc_html__( 'Create Account & Connect', 'sahldesk' );
        ?></button>
            </form>

            <div style="text-align:center; margin-top: 25px; border-top: 1px solid #e2e8f0; padding-top: 20px;">
                <a href="#" id="sahldesk-show-fallback-form" style="text-decoration:none; color: #2563eb; font-weight:500;"><?php 
        echo esc_html__( 'Already have an account? Enter API Key', 'sahldesk' );
        ?></a>
            </div>

            <form method="POST" id="sahldesk_fallback_form" style="display:none; margin-top:20px;">
                <input type="hidden" name="sahldesk_setup_nonce" value="<?php 
        echo esc_attr( $nonce );
        ?>" />
                <label style="display:block; margin-bottom:8px; font-weight:600;"><?php 
        echo esc_html__( 'SahlDesk License Key', 'sahldesk' );
        ?></label>
                <input type="text" name="fallback_api_key" style="width:100%; padding: 10px; margin-bottom:15px;" placeholder="fe86..." />
                
                <div style="margin-bottom: 20px; padding: 12px 14px; background: #f8fafc; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <label style="display: flex; align-items: center; gap: 10px; font-weight: 500; cursor: pointer; color: #334155; font-size: 13px;">
                        <input type="checkbox" name="create_default_pages" value="1" checked="checked" style="margin: 0;" />
                        <span><?php 
        echo esc_html__( 'Automatically create default support pages (/submit-ticket and /support-portal)', 'sahldesk' );
        ?></span>
                    </label>
                </div>

                <button type="submit" class="button button-secondary button-large" style="width:100%;"><?php 
        echo esc_html__( 'Connect API Key', 'sahldesk' );
        ?></button>
            </form>
        </div>
        <?php 
    }

}
// -----------------------------------------------------------------------------
// Core Settings
// -----------------------------------------------------------------------------
if ( !function_exists( 'sahldesk_render_settings_page' ) ) {
    function sahldesk_render_settings_page() {
        if ( !current_user_can( 'manage_options' ) ) {
            return;
        }
        if ( isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] === 'POST' ) {
            if ( !isset( $_POST['sahldesk_settings_nonce'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sahldesk_settings_nonce'] ) ), 'sahldesk_save_settings' ) ) {
                wp_die( esc_html__( 'Security check failed.', 'sahldesk' ) );
            }
            $sahldesk_action = ( isset( $_POST['sahldesk_action'] ) ? sanitize_text_field( wp_unslash( $_POST['sahldesk_action'] ) ) : '' );
            if ( 'create_pages' === $sahldesk_action ) {
                $created = sahldesk_create_default_pages();
                if ( $created > 0 ) {
                    echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Default support pages created successfully.', 'sahldesk' ) . '</p></div>';
                } else {
                    echo '<div class="notice notice-info is-dismissible"><p>' . esc_html__( 'Support pages already exist.', 'sahldesk' ) . '</p></div>';
                }
            } else {
                if ( isset( $_POST['sahldesk_tenant_api_key'] ) ) {
                    update_option( 'sahldesk_tenant_api_key', sanitize_text_field( wp_unslash( $_POST['sahldesk_tenant_api_key'] ) ) );
                }
                if ( isset( $_POST['sahldesk_widget_color'] ) ) {
                    update_option( 'sahldesk_widget_color', sanitize_hex_color( wp_unslash( $_POST['sahldesk_widget_color'] ) ) );
                }
                $enable_widget = ( isset( $_POST['sahldesk_enable_floating_widget'] ) ? '1' : '0' );
                update_option( 'sahldesk_enable_floating_widget', $enable_widget );
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'sahldesk' ) . '</p></div>';
            }
        }
        $api_key = get_option( 'sahldesk_tenant_api_key', '' );
        $color = get_option( 'sahldesk_widget_color', '#2563eb' );
        $enable_widget = get_option( 'sahldesk_enable_floating_widget', '1' );
        $nonce = wp_create_nonce( 'sahldesk_save_settings' );
        ?>
        <div class="wrap" style="max-width: 800px; margin-top: 20px;">
            <h1 style="margin-bottom: 20px; font-weight: 600;"><?php 
        echo esc_html__( 'SahlDesk Configuration', 'sahldesk' );
        ?></h1>
            <div class="postbox" style="padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                <h2 style="font-size: 18px; margin-top: 0; padding-bottom: 15px; border-bottom: 1px solid #e2e8f0; color: #1e293b;"><?php 
        echo esc_html__( 'General Settings', 'sahldesk' );
        ?></h2>
                <p style="color: #64748b; margin-bottom: 20px;"><?php 
        echo esc_html__( 'Configure your SahlDesk API credentials and widget appearance. These settings control how SahlDesk interacts with your WordPress site.', 'sahldesk' );
        ?></p>
                <form method="POST">
                    <input type="hidden" name="sahldesk_settings_nonce" value="<?php 
        echo esc_attr( $nonce );
        ?>" />
                    <table class="form-table" style="margin-bottom: 20px;">
                        <tr>
                            <th scope="row"><label style="font-weight: 600; color: #334155;"><?php 
        echo esc_html__( 'License / API Key', 'sahldesk' );
        ?></label></th>
                            <td>
                                <div style="display: flex; align-items: center; gap: 8px; width: 100%; max-width: 440px;">
                                    <input type="password" id="sahldesk_tenant_api_key_input" name="sahldesk_tenant_api_key" value="<?php 
        echo esc_attr( $api_key );
        ?>" class="regular-text" dir="ltr" style="flex: 1; border-radius: 4px; font-family: monospace; letter-spacing: 1px;" />
                                    <button type="button" id="sahldesk-toggle-api-key" class="button button-secondary" style="flex-shrink: 0; min-width: 60px;"><?php 
        echo esc_html__( 'Show', 'sahldesk' );
        ?></button>
                                </div>
                                <p class="description"><?php 
        echo esc_html__( 'Your unique API key from the SahlDesk portal.', 'sahldesk' );
        ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label style="font-weight: 600; color: #334155;"><?php 
        echo esc_html__( 'Floating Support Widget', 'sahldesk' );
        ?></label></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="sahldesk_enable_floating_widget" value="1" <?php 
        checked( $enable_widget, '1' );
        ?> />
                                    <?php 
        echo esc_html__( 'Enable floating support widget on website frontend.', 'sahldesk' );
        ?>
                                </label>
                                <p class="description"><?php 
        echo esc_html__( 'Display the floating support launcher on the frontend of your website.', 'sahldesk' );
        ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label style="font-weight: 600; color: #334155;"><?php 
        echo esc_html__( 'Widget Theme Color', 'sahldesk' );
        ?></label></th>
                            <td>
                                <input type="color" name="sahldesk_widget_color" value="<?php 
        echo esc_attr( $color );
        ?>" style="border: none; padding: 0; width: 40px; height: 40px; border-radius: 4px; cursor: pointer;" />
                                <p class="description"><?php 
        echo esc_html__( 'Select the primary color for the floating support widget.', 'sahldesk' );
        ?></p>
                            </td>
                        </tr>

                    </table>
                    <?php 
        submit_button(
            __( 'Save Configuration', 'sahldesk' ),
            'primary',
            'submit',
            true,
            array(
                'style' => 'border-radius: 4px; padding: 6px 14px; font-weight: 500;',
            )
        );
        ?>
                </form>
            </div>

            <div class="postbox" style="padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-top: 25px;">
                <h2 style="font-size: 18px; margin-top: 0; padding-bottom: 15px; border-bottom: 1px solid #e2e8f0; color: #1e293b;"><?php 
        echo esc_html__( 'Frontend Pages & Shortcodes', 'sahldesk' );
        ?></h2>
                <p style="color: #64748b; margin-bottom: 20px;"><?php 
        echo esc_html__( 'You can embed SahlDesk forms and portals anywhere on your site using shortcodes, or automatically generate default pages.', 'sahldesk' );
        ?></p>
                
                <form method="POST" style="margin-bottom: 25px;">
                    <input type="hidden" name="sahldesk_settings_nonce" value="<?php 
        echo esc_attr( $nonce );
        ?>" />
                    <input type="hidden" name="sahldesk_action" value="create_pages" />
                    <?php 
        submit_button(
            __( 'Generate / Restore Default Support Pages', 'sahldesk' ),
            'secondary',
            'submit_create_pages',
            false,
            array(
                'style' => 'border-radius: 4px; padding: 6px 14px; font-weight: 500;',
            )
        );
        ?>
                </form>

                <h3 style="font-size: 15px; color: #334155; margin-bottom: 12px;"><?php 
        echo esc_html__( 'Available Shortcodes', 'sahldesk' );
        ?></h3>
                <table class="widefat striped" style="border: 1px solid #e2e8f0; border-radius: 6px; overflow: hidden;">
                    <thead>
                        <tr>
                            <th style="font-weight: 600; padding: 10px 15px; width: 230px;"><?php 
        echo esc_html__( 'Shortcode', 'sahldesk' );
        ?></th>
                            <th style="font-weight: 600; padding: 10px 15px;"><?php 
        echo esc_html__( 'Description', 'sahldesk' );
        ?></th>
                            <th style="font-weight: 600; padding: 10px 15px; width: 140px;"><?php 
        echo esc_html__( 'Default Slug', 'sahldesk' );
        ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="padding: 10px 15px;"><code style="font-size: 13px; font-weight: 600; color: #2563eb;">[sahldesk_create_ticket]</code></td>
                            <td style="padding: 10px 15px;"><?php 
        echo esc_html__( 'Embeds the ticket submission form where customers or guests can open a new ticket.', 'sahldesk' );
        ?></td>
                            <td style="padding: 10px 15px;"><code>/submit-ticket</code></td>
                        </tr>
                        <tr>
                            <td style="padding: 10px 15px;"><code style="font-size: 13px; font-weight: 600; color: #2563eb;">[sahldesk_dashboard]</code></td>
                            <td style="padding: 10px 15px;"><?php 
        echo esc_html__( 'Embeds the customer support portal where users can view and reply to their tickets.', 'sahldesk' );
        ?></td>
                            <td style="padding: 10px 15px;"><code>/support-portal</code></td>
                        </tr>
                        <tr>
                            <td style="padding: 10px 15px;"><code style="font-size: 13px; font-weight: 600; color: #2563eb;">[sahldesk_view_ticket]</code></td>
                            <td style="padding: 10px 15px;"><?php 
        echo esc_html__( 'Embeds a single ticket view. Automatically handles routing based on URL parameters.', 'sahldesk' );
        ?></td>
                            <td style="padding: 10px 15px;">&mdash;</td>
                        </tr>
                        <tr>
                            <td style="padding: 10px 15px;"><code style="font-size: 13px; font-weight: 600; color: #2563eb;">[sahldesk_login]</code></td>
                            <td style="padding: 10px 15px;"><?php 
        echo esc_html__( 'Embeds the standalone customer login form.', 'sahldesk' );
        ?></td>
                            <td style="padding: 10px 15px;">&mdash;</td>
                        </tr>
                        <tr>
                            <td style="padding: 10px 15px;"><code style="font-size: 13px; font-weight: 600; color: #2563eb;">[sahldesk_register]</code></td>
                            <td style="padding: 10px 15px;"><?php 
        echo esc_html__( 'Embeds the standalone customer registration form.', 'sahldesk' );
        ?></td>
                            <td style="padding: 10px 15px;">&mdash;</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <?php 
    }

}
// -----------------------------------------------------------------------------
// Shortcodes (Portal Bridge)
// -----------------------------------------------------------------------------
add_shortcode( 'sahldesk_dashboard', 'sahldesk_shortcode_dashboard' );
if ( !function_exists( 'sahldesk_shortcode_dashboard' ) ) {
    function sahldesk_shortcode_dashboard() {
        $api_key = get_option( 'sahldesk_tenant_api_key', '' );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading URL query param for view routing, not form submission.
        $ticket_id = ( isset( $_GET['ticket_id'] ) ? absint( wp_unslash( $_GET['ticket_id'] ) ) : 0 );
        if ( $ticket_id > 0 ) {
            $url = SAHLDESK_PORTAL_URL . '/tickets/' . $ticket_id . '?api_key=' . urlencode( $api_key ) . '&wp_embedded=1';
        } else {
            $url = SAHLDESK_PORTAL_URL . '/inbox?api_key=' . urlencode( $api_key ) . '&wp_embedded=1';
        }
        if ( is_user_logged_in() ) {
            $current_user = wp_get_current_user();
            $url .= '&admin_email=' . urlencode( $current_user->user_email ) . '&admin_name=' . urlencode( $current_user->display_name );
        }
        $wp_lang = substr( get_user_locale(), 0, 2 );
        $url .= '&lang=' . urlencode( $wp_lang );
        return '<div class="sahldesk-portal-wrapper alignwide" style="width:100%; max-width:1200px; margin:0 auto; display:block; clear:both;"><iframe src="' . esc_url( $url ) . '" style="width:100%; min-height:800px; border:none; display:block;" title="SahlDesk Dashboard"></iframe></div>';
    }

}
add_shortcode( 'sahldesk_view_ticket', 'sahldesk_shortcode_view_ticket' );
if ( !function_exists( 'sahldesk_shortcode_view_ticket' ) ) {
    function sahldesk_shortcode_view_ticket(  $atts  ) {
        $api_key = get_option( 'sahldesk_tenant_api_key', '' );
        $token = sahldesk_get_auth_token();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- shortcode reads a URL query param, not a form submission.
        $ticket_id = ( isset( $_GET['ticket_id'] ) ? absint( wp_unslash( $_GET['ticket_id'] ) ) : 0 );
        if ( !$ticket_id ) {
            $portal_url = ( function_exists( 'sahldesk_get_portal_page_url' ) ? sahldesk_get_portal_page_url() : home_url( '/support-portal/' ) );
            return '<div class="sahldesk-portal-wrapper" style="width:100%; max-width:800px; margin:20px auto; padding:30px 20px; text-align:center; border:1px solid #e2e8f0; border-radius:8px; background:#f8fafc; color:#475569;">' . '<p style="margin-bottom: 14px; font-size: 15px; font-weight: 500;">' . esc_html__( 'Please select a ticket from your support portal to view its details.', 'sahldesk' ) . '</p>' . '<a href="' . esc_url( $portal_url ) . '" style="display: inline-block; padding: 8px 18px; background: #2563eb; color: #ffffff; text-decoration: none; border-radius: 6px; font-weight: 500;">' . esc_html__( 'Go to Support Portal', 'sahldesk' ) . '</a>' . '</div>';
        }
        $url = SAHLDESK_PORTAL_URL . '/tickets/' . intval( $ticket_id ) . '?api_key=' . urlencode( $api_key ) . '&wp_embedded=1';
        if ( is_user_logged_in() ) {
            $current_user = wp_get_current_user();
            $url .= '&admin_email=' . urlencode( $current_user->user_email ) . '&admin_name=' . urlencode( $current_user->display_name );
        }
        $wp_lang = substr( get_user_locale(), 0, 2 );
        $url .= '&lang=' . urlencode( $wp_lang );
        return '<div class="sahldesk-portal-wrapper alignwide" style="width:100%; max-width:1200px; margin:0 auto; display:block; clear:both;"><iframe src="' . esc_url( $url ) . '" style="width:100%; min-height:800px; border:none; display:block;" title="SahlDesk Ticket"></iframe></div>';
    }

}
if ( !function_exists( 'sahldesk_get_portal_page_url' ) ) {
    function sahldesk_get_portal_page_url() {
        $portal_page = get_page_by_path( 'support-portal' );
        if ( $portal_page && 'publish' === $portal_page->post_status ) {
            return get_permalink( $portal_page );
        }
        $pages = get_posts( array(
            'post_type'   => 'page',
            'post_status' => 'publish',
            's'           => '[sahldesk_dashboard]',
            'numberposts' => 1,
        ) );
        if ( !empty( $pages ) ) {
            return get_permalink( $pages[0]->ID );
        }
        return home_url( '/support-portal/' );
    }

}
add_shortcode( 'sahldesk_login', 'sahldesk_shortcode_login' );
if ( !function_exists( 'sahldesk_shortcode_login' ) ) {
    function sahldesk_shortcode_login() {
        $api_key = get_option( 'sahldesk_tenant_api_key', '' );
        $wp_lang = substr( get_user_locale(), 0, 2 );
        $portal_url = sahldesk_get_portal_page_url();
        $url = SAHLDESK_PORTAL_URL . '/login?api_key=' . urlencode( $api_key ) . '&wp_embedded=1&lang=' . urlencode( $wp_lang ) . '&portal_url=' . urlencode( $portal_url );
        return '<div class="sahldesk-login-wrapper" style="max-width:480px; margin:0 auto; width:100%;"><iframe src="' . esc_url( $url ) . '" style="width:100%; min-height:650px; border:none; border-radius:12px;" title="SahlDesk Login"></iframe></div>';
    }

}
add_shortcode( 'sahldesk_register', 'sahldesk_shortcode_register' );
if ( !function_exists( 'sahldesk_shortcode_register' ) ) {
    function sahldesk_shortcode_register() {
        $api_key = get_option( 'sahldesk_tenant_api_key', '' );
        $wp_lang = substr( get_user_locale(), 0, 2 );
        $portal_url = sahldesk_get_portal_page_url();
        $url = SAHLDESK_PORTAL_URL . '/login?mode=register&api_key=' . urlencode( $api_key ) . '&wp_embedded=1&lang=' . urlencode( $wp_lang ) . '&portal_url=' . urlencode( $portal_url );
        return '<div class="sahldesk-register-wrapper" style="max-width:540px; margin:0 auto; width:100%;"><iframe src="' . esc_url( $url ) . '" style="width:100%; min-height:700px; border:none; border-radius:12px;" title="SahlDesk Register"></iframe></div>';
    }

}
add_shortcode( 'sahldesk_create_ticket', 'sahldesk_shortcode_create_ticket' );
if ( !function_exists( 'sahldesk_shortcode_create_ticket' ) ) {
    function sahldesk_shortcode_create_ticket() {
        $api_key = get_option( 'sahldesk_tenant_api_key', '' );
        $portal_url = sahldesk_get_portal_page_url();
        $url = SAHLDESK_PORTAL_URL . '/inbox?action=new_ticket&api_key=' . urlencode( $api_key ) . '&wp_embedded=1&portal_url=' . urlencode( $portal_url );
        if ( is_user_logged_in() ) {
            $current_user = wp_get_current_user();
            $url .= '&admin_email=' . urlencode( $current_user->user_email ) . '&admin_name=' . urlencode( $current_user->display_name );
        }
        $wp_lang = substr( get_user_locale(), 0, 2 );
        $url .= '&lang=' . urlencode( $wp_lang );
        return '<div class="sahldesk-create-ticket-wrapper" style="max-width:680px; margin:0 auto; width:100%;"><iframe src="' . esc_url( $url ) . '" style="width:100%; min-height:720px; border:none; border-radius:12px;" title="SahlDesk Create Ticket"></iframe></div>';
    }

}
// -----------------------------------------------------------------------------
// Floating Support Widget
// -----------------------------------------------------------------------------
add_action( 'wp_enqueue_scripts', 'sahldesk_load_scripts' );
if ( !function_exists( 'sahldesk_load_scripts' ) ) {
    function sahldesk_load_scripts() {
        $api_key = get_option( 'sahldesk_tenant_api_key', '' );
        if ( empty( $api_key ) ) {
            return;
        }
        // Check if floating widget is enabled
        $enable_widget = get_option( 'sahldesk_enable_floating_widget', '1' );
        if ( '1' !== (string) $enable_widget ) {
            return;
        }
        wp_enqueue_script(
            'sahldesk-widget-js',
            SAHLDESK_PLUGIN_URL . 'assets/js/sahldesk-widget.js',
            array(),
            SAHLDESK_PLUGIN_VERSION,
            true
        );
        $is_arabic = strpos( get_locale(), 'ar' ) === 0;
        wp_localize_script( 'sahldesk-widget-js', 'sahldeskWidgetData', array(
            'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
            'nonce'        => wp_create_nonce( 'sahldesk_guest_widget' ),
            'apiKey'       => $api_key,
            'apiBase'      => SAHLDESK_API_BASE_URL,
            'clientDomain' => get_site_url(),
            'apiLanguage'  => ( $is_arabic ? 'ar' : 'en' ),
            'color'        => get_option( 'sahldesk_widget_color', '#2563eb' ),
            'i18n'         => array(
                'fillEmailIssue' => esc_html__( 'Please fill out your email and issue.', 'sahldesk' ),
                'fileTooLarge'   => esc_html__( 'File must be under 5MB.', 'sahldesk' ),
                'sendMessage'    => esc_html__( 'Send Message', 'sahldesk' ),
            ),
        ) );
    }

}
// -----------------------------------------------------------------------------
// Pro Feature: WooCommerce RMA Return Action
// -----------------------------------------------------------------------------
/* @fs_premium_only */
add_action( 'init', 'sahldesk_register_woo_rma_hooks' );
if ( !function_exists( 'sahldesk_register_woo_rma_hooks' ) ) {
    function sahldesk_register_woo_rma_hooks() {
        if ( !function_exists( 'sahldesk_fs' ) || !sahldesk_fs()->can_use_premium_code() ) {
            return;
        }
        // 1. Single Order Details View (Frontend Customer: /my-account/view-order/123 & Order Received)
        add_action( 'woocommerce_order_details_after_order_table', 'sahldesk_pro_woo_return_button' );
        // 2. Customer My Account Orders List Table Action Column (Frontend Customer: /my-account/orders/)
        add_filter(
            'woocommerce_my_account_my_orders_actions',
            'sahldesk_pro_woo_order_actions',
            10,
            2
        );
        // 3. WP-Admin Order Details View (Merchant / Staff: WooCommerce -> Orders -> Edit Order)
        add_action( 'woocommerce_admin_order_data_after_order_details', 'sahldesk_pro_woo_admin_order_button' );
    }

}
if ( !function_exists( 'sahldesk_pro_woo_return_button' ) ) {
    function sahldesk_pro_woo_return_button(  $order  ) {
        if ( !is_a( $order, 'WC_Order' ) ) {
            return;
        }
        $order_id = $order->get_id();
        $api_key = get_option( 'sahldesk_tenant_api_key', '' );
        $wp_lang = substr( get_user_locale(), 0, 2 );
        $cust_email = ( method_exists( $order, 'get_billing_email' ) ? $order->get_billing_email() : '' );
        $cust_name = ( method_exists( $order, 'get_formatted_billing_full_name' ) ? $order->get_formatted_billing_full_name() : '' );
        if ( empty( $cust_name ) && is_user_logged_in() ) {
            $current_user = wp_get_current_user();
            $cust_name = $current_user->display_name;
            if ( empty( $cust_email ) ) {
                $cust_email = $current_user->user_email;
            }
        }
        $return_url = ( method_exists( $order, 'get_view_order_url' ) ? $order->get_view_order_url() : '' );
        if ( empty( $return_url ) ) {
            $return_url = ( function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'orders' ) : home_url() );
        }
        $url = SAHLDESK_PORTAL_URL . '/rma?order_id=' . urlencode( $order_id ) . '&reference_id=' . urlencode( $order_id ) . '&api_key=' . urlencode( $api_key ) . '&customer_email=' . urlencode( $cust_email ) . '&customer_name=' . urlencode( $cust_name ) . '&return_url=' . urlencode( $return_url ) . '&lang=' . urlencode( $wp_lang );
        $btn_label = ( 'ar' === $wp_lang ? 'طلب استرجاع / الدعم' : __( 'Request Return / Support', 'sahldesk' ) );
        $help_text = ( 'ar' === $wp_lang ? 'هل تواجه مشكلة في هذا الطلب أو ترغب بطلب استرجاع؟' : __( 'Need support or want to return an item from this order?', 'sahldesk' ) );
        echo '<div class="sahldesk-rma-wrapper" style="margin-top:20px; padding:15px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px;">';
        echo '<p style="margin:0 0 10px 0; font-size:14px; color:#475569;">' . esc_html( $help_text ) . '</p>';
        echo '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer" class="button sahldesk-rma-button" style="background:#2563eb; color:#ffffff; padding:10px 18px; border-radius:6px; text-decoration:none; display:inline-block; font-weight:600;">📦 ' . esc_html( $btn_label ) . '</a>';
        echo '</div>';
    }

}
if ( !function_exists( 'sahldesk_pro_woo_order_actions' ) ) {
    function sahldesk_pro_woo_order_actions(  $actions, $order  ) {
        if ( !is_a( $order, 'WC_Order' ) ) {
            return $actions;
        }
        $order_id = $order->get_id();
        $api_key = get_option( 'sahldesk_tenant_api_key', '' );
        $wp_lang = substr( get_user_locale(), 0, 2 );
        $cust_email = ( method_exists( $order, 'get_billing_email' ) ? $order->get_billing_email() : '' );
        $cust_name = ( method_exists( $order, 'get_formatted_billing_full_name' ) ? $order->get_formatted_billing_full_name() : '' );
        if ( empty( $cust_name ) && is_user_logged_in() ) {
            $current_user = wp_get_current_user();
            $cust_name = $current_user->display_name;
            if ( empty( $cust_email ) ) {
                $cust_email = $current_user->user_email;
            }
        }
        $return_url = ( function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'orders' ) : home_url() );
        $url = SAHLDESK_PORTAL_URL . '/rma?order_id=' . urlencode( $order_id ) . '&reference_id=' . urlencode( $order_id ) . '&api_key=' . urlencode( $api_key ) . '&customer_email=' . urlencode( $cust_email ) . '&customer_name=' . urlencode( $cust_name ) . '&return_url=' . urlencode( $return_url ) . '&lang=' . urlencode( $wp_lang );
        $btn_label = ( 'ar' === $wp_lang ? 'طلب استرجاع' : __( 'Return / RMA', 'sahldesk' ) );
        $actions['sahldesk_rma'] = array(
            'url'  => $url,
            'name' => $btn_label,
        );
        return $actions;
    }

}
if ( !function_exists( 'sahldesk_pro_woo_admin_order_button' ) ) {
    function sahldesk_pro_woo_admin_order_button(  $order  ) {
        if ( !is_a( $order, 'WC_Order' ) ) {
            return;
        }
        $order_id = $order->get_id();
        $api_key = get_option( 'sahldesk_tenant_api_key', '' );
        $wp_lang = substr( get_user_locale(), 0, 2 );
        $cust_email = ( method_exists( $order, 'get_billing_email' ) ? $order->get_billing_email() : '' );
        $cust_name = ( method_exists( $order, 'get_formatted_billing_full_name' ) ? $order->get_formatted_billing_full_name() : '' );
        $return_url = ( method_exists( $order, 'get_edit_order_url' ) ? $order->get_edit_order_url() : admin_url( 'edit.php?post_type=shop_order' ) );
        $url = SAHLDESK_PORTAL_URL . '/rma?order_id=' . urlencode( $order_id ) . '&reference_id=' . urlencode( $order_id ) . '&api_key=' . urlencode( $api_key ) . '&customer_email=' . urlencode( $cust_email ) . '&customer_name=' . urlencode( $cust_name ) . '&return_url=' . urlencode( $return_url ) . '&lang=' . urlencode( $wp_lang );
        $btn_label = ( 'ar' === $wp_lang ? 'إنشاء تذكرة استرجاع / دعم لهذا الطلب' : __( 'Create RMA / Support Ticket for this Order', 'sahldesk' ) );
        echo '<div style="clear:both; margin-top:15px; padding-top:12px; border-top:1px solid #e2e8f0;">';
        echo '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer" class="button button-secondary" style="display:inline-flex; align-items:center; gap:6px;">📦 ' . esc_html( $btn_label ) . '</a>';
        echo '</div>';
    }

}
/* @fs_end_premium_only */
// -----------------------------------------------------------------------------
// CRM REST API ENDPOINT
// -----------------------------------------------------------------------------
add_action( 'rest_api_init', 'sahldesk_register_crm_endpoint' );
function sahldesk_register_crm_endpoint() {
    register_rest_route( 'sahldesk/v1', '/customer-crm', array(
        'methods'             => 'GET',
        'callback'            => 'sahldesk_get_customer_crm_context',
        'permission_callback' => 'sahldesk_crm_permission_check',
    ) );
}

function sahldesk_crm_permission_check(  WP_REST_Request $request  ) {
    $api_key = get_option( 'sahldesk_tenant_api_key', '' );
    $header_key = $request->get_header( 'X-SahlDesk-Key' );
    if ( empty( $api_key ) || $api_key !== $header_key ) {
        return new WP_Error('unauthorized', 'Invalid or missing API key', array(
            'status' => 401,
        ));
    }
    return true;
}

function sahldesk_get_customer_crm_context(  WP_REST_Request $request  ) {
    $email = sanitize_email( $request->get_param( 'email' ) );
    $order_id = intval( $request->get_param( 'order_id' ) );
    if ( empty( $email ) ) {
        return new WP_Error('invalid_request', 'Email is required', array(
            'status' => 400,
        ));
    }
    $context = array(
        'Customer'    => array(),
        'ActiveOrder' => null,
        'PastOrders'  => array(),
        'StoreUrl'    => get_site_url(),
    );
    if ( !class_exists( 'WooCommerce' ) ) {
        return rest_ensure_response( $context );
    }
    $user = get_user_by( 'email', $email );
    $context['Customer']['Email'] = $email;
    $context['Customer']['Name'] = ( $user ? $user->display_name : '' );
    $context['Customer']['Phone'] = '';
    // Always fetch by email to include guest checkouts and unlinked orders
    $orders = wc_get_orders( array(
        'billing_email' => $email,
        'limit'         => -1,
    ) );
    $total_spent = 0;
    $order_count = count( $orders );
    foreach ( $orders as $o ) {
        $total_spent += $o->get_total();
        if ( empty( $context['Customer']['Phone'] ) && $o->get_billing_phone() ) {
            $context['Customer']['Phone'] = $o->get_billing_phone();
        }
        if ( empty( $context['Customer']['Name'] ) && $o->get_formatted_billing_full_name() ) {
            $context['Customer']['Name'] = $o->get_formatted_billing_full_name();
        }
    }
    $context['Customer']['TotalSpend'] = $total_spent;
    $context['Customer']['OrdersCount'] = $order_count;
    $context['Customer']['Aov'] = ( $order_count > 0 ? round( $total_spent / $order_count, 2 ) : 0 );
    // Fetch specific or latest order
    $active_order = null;
    if ( $order_id ) {
        $active_order = wc_get_order( $order_id );
    } else {
        $latest_orders = wc_get_orders( array(
            'billing_email' => $email,
            'limit'         => 1,
            'orderby'       => 'date',
            'order'         => 'DESC',
        ) );
        if ( !empty( $latest_orders ) ) {
            $active_order = $latest_orders[0];
        }
    }
    if ( $active_order ) {
        $items = array();
        foreach ( $active_order->get_items() as $item_id => $item ) {
            $product = $item->get_product();
            $image_id = ( $product ? $product->get_image_id() : 0 );
            $image_url = ( $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '' );
            $items[] = array(
                'Name'         => $item->get_name(),
                'Quantity'     => $item->get_quantity(),
                'Price'        => (float) $active_order->get_item_total( $item, true, true ),
                'ThumbnailUrl' => $image_url,
                'Variation'    => ( $product && $product->is_type( 'variation' ) ? wc_get_formatted_variation( $product, true ) : '' ),
            );
        }
        $context['ActiveOrder'] = array(
            'OrderId'     => (string) $active_order->get_id(),
            'OrderNumber' => $active_order->get_order_number(),
            'Status'      => $active_order->get_status(),
            'TotalAmount' => (float) $active_order->get_total(),
            'Currency'    => $active_order->get_currency(),
            'CreatedAt'   => ( $active_order->get_date_created() ? $active_order->get_date_created()->date( 'Y-m-d\\TH:i:s' ) : '' ),
            'Items'       => $items,
            'Shipping'    => array(
                'RecipientName' => ( $active_order->get_formatted_shipping_full_name() ?: $active_order->get_formatted_billing_full_name() ),
                'Address'       => ( $active_order->get_shipping_address_1() ?: $active_order->get_billing_address_1() ),
                'City'          => ( $active_order->get_shipping_city() ?: $active_order->get_billing_city() ),
                'CarrierName'   => ( $active_order->get_meta( '_shipping_carrier' ) ?: '' ),
                'WaybillNumber' => ( (( $active_order->get_meta( '_tracking_number' ) ?: $active_order->get_meta( '_bosta_tracking_number' ) )) ?: '' ),
                'TrackingUrl'   => '',
            ),
        );
    }
    // Fetch past orders (up to 5)
    $past_orders = wc_get_orders( array(
        'billing_email' => $email,
        'limit'         => 5,
        'orderby'       => 'date',
        'order'         => 'DESC',
    ) );
    foreach ( $past_orders as $po ) {
        $context['PastOrders'][] = array(
            'OrderNumber' => $po->get_order_number(),
            'Date'        => ( $po->get_date_created() ? $po->get_date_created()->date( 'Y-m-d\\TH:i:s' ) : '' ),
            'Status'      => $po->get_status(),
            'Total'       => (float) $po->get_total(),
            'ItemsCount'  => $po->get_item_count(),
        );
    }
    return rest_ensure_response( $context );
}
