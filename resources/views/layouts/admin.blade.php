@extends('layouts.panel')

@php
    $panelTitle = 'لوحة الإدارة';
    $panelIcon = 'fa-shield-halved';
    $panelIntro = 'إدارة منصة معلم';
    $panelDescription = 'المستخدمون والمحتوى والأداء من مكان واحد.';
    $panelSpaceLabel = 'مساحة التحكم';
    $panelNavigation = [
        ['route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'icon' => 'fa-chart-pie', 'label' => 'نظرة عامة'],
        ['route' => 'admin.users.index', 'active' => ['admin.users.*', 'admin.teachers.*'], 'icon' => 'fa-users', 'label' => 'إدارة الحسابات'],
        [
            'route' => 'admin.saved-wheels.index',
            'active' => 'admin.saved-wheels.*',
            'icon' => 'fa-list-check',
            'label' => 'القوائم',
        ],
        [
            'route' => 'admin.ad-campaigns.index',
            'active' => 'admin.ad-campaigns.*',
            'icon' => 'fa-rectangle-ad',
            'label' => 'الحملات الإعلانية',
        ],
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
            'label' => 'الإحصائيات',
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
