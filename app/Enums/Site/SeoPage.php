<?php

namespace App\Enums\Site;

enum SeoPage: string
{
    case Home = 'home';
    case About = 'about';
    case Faq = 'faq';
    case PrivacyPolicy = 'privacy_policy';
    case Wheel = 'wheel';
    case Qr = 'qr';
    case ShortUrl = 'short_url';
    case Certificates = 'certificates';
    case SmartBoard = 'smart_board';
    case TypingTrainer = 'typing_trainer';
    case ScreenRecorder = 'screen_recorder';

    public function label(): string
    {
        return match ($this) {
            self::Home => 'الصفحة الرئيسية',
            self::About => 'من نحن',
            self::Faq => 'الأسئلة الشائعة',
            self::PrivacyPolicy => 'سياسة الخصوصية',
            self::Wheel => 'عجلة الأسماء',
            self::Qr => 'إنشاء رمز QR',
            self::ShortUrl => 'اختصار الروابط',
            self::Certificates => 'إنشاء الشهادات',
            self::SmartBoard => 'السبورة الذكية',
            self::TypingTrainer => 'مدرب الطباعة',
            self::ScreenRecorder => 'تسجيل الشاشة والمونتاج',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Home => 'واجهة المنصة ونقطة الدخول الرئيسية للزوار.',
            self::About => 'التعريف بمنصة معلم وأدواتها التعليمية.',
            self::Faq => 'إجابات عن أدوات المنصة والحسابات والصفوف وحفظ الأعمال.',
            self::PrivacyPolicy => 'معلومات الخصوصية والتعامل مع بيانات مستخدمي المنصة.',
            self::Wheel => 'أداة الاختيار العشوائي وعجلة الأسماء.',
            self::Qr => 'أداة إنشاء وتصميم رموز QR.',
            self::ShortUrl => 'أداة اختصار الروابط وإنشاء QR وتتبع الزيارات.',
            self::Certificates => 'أداة تصميم الشهادات وطباعتها.',
            self::SmartBoard => 'مساحة صفية عربية تفاعلية تجمع أدوات إدارة الحصة في شاشة واحدة.',
            self::TypingTrainer => 'تدريب تفاعلي على الطباعة السريعة والدقيقة بالعربية والإنجليزية.',
            self::ScreenRecorder => 'تسجيل الشاشة والكاميرا والصوت ومونتاج الدروس محليًا على جهازك.',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Home => 'fa-house',
            self::About => 'fa-circle-info',
            self::Faq => 'fa-circle-question',
            self::PrivacyPolicy => 'fa-user-shield',
            self::Wheel => 'fa-dharmachakra',
            self::Qr => 'fa-qrcode',
            self::ShortUrl => 'fa-link',
            self::Certificates => 'fa-award',
            self::SmartBoard => 'fa-chalkboard-user',
            self::TypingTrainer => 'fa-keyboard',
            self::ScreenRecorder => 'fa-video',
        };
    }

    public function routeName(): string
    {
        return match ($this) {
            self::Home => 'home',
            self::About => 'about',
            self::Faq => 'faqs.index',
            self::PrivacyPolicy => 'privacy-policy',
            self::Wheel => 'tools.wheel',
            self::Qr => 'tools.qr',
            self::ShortUrl => 'tools.short-url',
            self::Certificates => 'tools.certificates',
            self::SmartBoard => 'tools.smart-board',
            self::TypingTrainer => 'tools.typing-trainer',
            self::ScreenRecorder => 'tools.screen-recorder',
        };
    }

    /** @return array<string, mixed> */
    public function defaults(): array
    {
        return [
            'page_key' => $this->value,
            'site_name' => 'معلم',
            'title' => $this->defaultTitle(),
            'description' => $this->defaultDescription(),
            'keywords' => $this->defaultKeywords(),
            'allow_indexing' => true,
            'allow_following' => true,
            'include_in_sitemap' => true,
            'sitemap_change_frequency' => $this === self::PrivacyPolicy ? 'monthly' : 'weekly',
            'sitemap_priority' => match ($this) {
                self::Home => 1.0,
                self::PrivacyPolicy => 0.3,
                default => 0.9,
            },
            'twitter_card' => 'summary_large_image',
        ];
    }

    private function defaultTitle(): string
    {
        return match ($this) {
            self::Home => 'معلم | أدوات ذكية لكل معلم',
            self::About => 'من نحن | معلم',
            self::Faq => 'الأسئلة الشائعة | معلم',
            self::PrivacyPolicy => 'سياسة الخصوصية | معلم',
            self::Wheel => 'عجلة الأسماء العشوائية | معلم',
            self::Qr => 'إنشاء رمز QR احترافي | معلم',
            self::ShortUrl => 'اختصار الروابط وإنشاء QR | معلم',
            self::Certificates => 'إنشاء شهادات احترافية | معلم',
            self::SmartBoard => 'السبورة الذكية للمعلمين | معلم',
            self::TypingTrainer => 'تعلم الطباعة بالعربية والإنجليزية | معلم',
            self::ScreenRecorder => 'تسجيل الشاشة والمونتاج المحلي | معلم',
        };
    }

    private function defaultDescription(): string
    {
        return match ($this) {
            self::Home => 'منصة أدوات تعليمية عربية تساعد المعلم على إنشاء الأنشطة ورموز QR والشهادات بسهولة واحترافية.',
            self::About => 'تعرف على منصة معلم وأدواتها العربية لإدارة الصفوف وإنشاء الأنشطة والموارد التعليمية.',
            self::Faq => 'إجابات عن استخدام أدوات معلم وإدارة الحسابات والصفوف وحفظ الأعمال ومشاركتها.',
            self::PrivacyPolicy => 'تعرف على كيفية التعامل مع بيانات الحساب والصفوف والموارد التعليمية والتخزين المحلي وخدمات الطرف الثالث في منصة معلم.',
            self::Wheel => 'أضف الأسماء وأدر عجلة الأسماء العشوائية لاختيار اسم بسرعة ووضوح داخل الصف.',
            self::Qr => 'أنشئ رمز QR احترافياً وخصص تصميمه ثم نزله أو احفظه في حسابك بسهولة.',
            self::ShortUrl => 'اختصر روابطك بمقطع مخصص، أنشئ رمز QR، وتابع الزيارات بإحصائيات تحافظ على الخصوصية.',
            self::Certificates => 'صمم شهادات احترافية بقوالب جاهزة، وخصص النصوص ثم نزلها أو اطبعها بجودة عالية.',
            self::SmartBoard => 'سبورة ذكية عربية لإدارة الحصة بالمؤقت والتعليمات والاختيار العشوائي والاستطلاع المباشر وأدوات صفية سهلة.',
            self::TypingTrainer => 'تدرب على الطباعة السريعة بالعربية والإنجليزية عبر دروس تفاعلية ولوحة مفاتيح مرئية وتقارير فورية للسرعة والدقة.',
            self::ScreenRecorder => 'سجل شاشتك والكاميرا والميكروفون، ثم حرر الدرس وصدره من جهازك دون رفع الفيديو إلى السحابة.',
        };
    }

    private function defaultKeywords(): string
    {
        return match ($this) {
            self::Home => 'أدوات المعلم، عجلة الأسماء، إنشاء QR، إنشاء شهادات، معلم',
            self::About => 'من نحن، منصة معلم، أدوات المعلم، أدوات تعليمية',
            self::Faq => 'الأسئلة الشائعة، مساعدة معلم، الحسابات، الصفوف، حفظ الأعمال',
            self::PrivacyPolicy => 'سياسة الخصوصية، بيانات المعلم، بيانات الطلاب، معلم',
            self::Wheel => 'عجلة الأسماء، اختيار عشوائي، عجلة الحظ، أدوات المعلم',
            self::Qr => 'إنشاء QR، رمز QR، باركود، مولد QR',
            self::ShortUrl => 'اختصار الروابط، رابط قصير، إنشاء QR للرابط، إحصائيات الروابط',
            self::Certificates => 'إنشاء شهادات، تصميم شهادات، شهادات تقدير، قوالب شهادات',
            self::SmartBoard => 'سبورة ذكية، أدوات المعلم، إدارة الصف، مؤقت صفي، استطلاع طلابي',
            self::TypingTrainer => 'تعلم الطباعة، الطباعة السريعة، الكتابة على الكيبورد، تدريب عربي، typing trainer',
            self::ScreenRecorder => 'تسجيل الشاشة، مونتاج فيديو، تسجيل الدروس، مسجل شاشة، تحرير فيديو محلي',
        };
    }
}
