@extends('general.layouts.panel')

@php
    $panelTitle = 'لوحة الإدارة';
    $panelNavigation = [
        ['route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'icon' => 'fa-chart-pie', 'label' => 'نظرة عامة'],
        ['route' => 'dashboard', 'active' => 'dashboard', 'icon' => 'fa-chalkboard-user', 'label' => 'لوحة المعلم'],
        ['heading' => 'إدارة المنصة'],
        ['route' => 'admin.users.index', 'active' => ['admin.users.*', 'admin.teachers.*'], 'icon' => 'fa-users', 'label' => 'إدارة الحسابات'],
        [
            'route' => 'admin.ad-campaigns.index',
            'active' => 'admin.ad-campaigns.*',
            'icon' => 'fa-rectangle-ad',
            'label' => 'الحملات الإعلانية',
        ],
        ['heading' => 'المحتوى التعليمي'],
        [
            'route' => 'admin.qr-templates.index',
            'active' => 'admin.qr-templates.*',
            'icon' => 'fa-qrcode',
            'label' => 'قوالب QR',
        ],
        [
            'route' => 'admin.certificate-templates.index',
            'active' => 'admin.certificate-templates.*',
            'icon' => 'fa-award',
            'label' => 'قوالب الشهادات',
        ],
        [
            'route' => 'admin.typing-lessons.index',
            'active' => 'admin.typing-lessons.*',
            'icon' => 'fa-keyboard',
            'label' => 'دروس الطباعة',
        ],
        ['heading' => 'الإعدادات والمتابعة'],
        [
            'route' => 'admin.privacy-policy.edit',
            'active' => 'admin.privacy-policy.*',
            'icon' => 'fa-user-shield',
            'label' => 'سياسة الخصوصية',
        ],
        [
            'route' => 'admin.faqs.index',
            'active' => 'admin.faqs.*',
            'icon' => 'fa-circle-question',
            'label' => 'الأسئلة الشائعة',
        ],
        [
            'route' => 'admin.api-clients.index',
            'active' => 'admin.api-clients.*',
            'icon' => 'fa-shield-halved',
            'label' => 'ربط API',
        ],
        [
            'route' => 'admin.analytics',
            'active' => 'admin.analytics',
            'icon' => 'fa-chart-line',
            'label' => 'نشاط الأدوات',
        ],
        [
            'route' => 'admin.settings.edit',
            'active' => 'admin.settings.*',
            'icon' => 'fa-sliders',
            'label' => 'إعدادات الموقع',
        ],
        [
            'route' => 'admin.seo.edit',
            'active' => 'admin.seo.*',
            'icon' => 'fa-magnifying-glass-chart',
            'label' => 'إعدادات SEO',
        ],
        [
            'route' => 'admin.audit-logs',
            'active' => 'admin.audit-logs',
            'icon' => 'fa-clock-rotate-left',
            'label' => 'سجل الإدارة',
        ],
    ];
@endphp
