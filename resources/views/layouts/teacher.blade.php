@extends('layouts.panel')

@php
    $panelTitle = 'لوحة المعلم';
    $panelIcon = 'fa-chalkboard-user';
    $panelIntro = 'مساحة عملك التعليمية';
    $panelDescription = 'صفوفك وطلابك وأدواتك في مكان واحد.';
    $panelSpaceLabel = 'مساحتك التعليمية';
    $panelNavigation = [
        ['route' => 'dashboard', 'active' => 'dashboard', 'section' => 'competitions', 'icon' => 'fa-house', 'label' => 'لوحة المعلم'],
        ['route' => 'teacher.classrooms.index', 'active' => 'teacher.classrooms.*', 'icon' => 'fa-chalkboard-user', 'label' => 'صفوفي'],
        ['heading' => 'مواردي'],
        ['route' => 'dashboard', 'parameters' => ['section' => 'lists'], 'active' => 'dashboard', 'section' => 'lists', 'icon' => 'fa-list-check', 'label' => 'قوائم الأسماء'],
        ['route' => 'dashboard', 'parameters' => ['section' => 'links'], 'active' => 'dashboard', 'section' => 'links', 'icon' => 'fa-link', 'label' => 'روابطي'],
        ['route' => 'dashboard', 'parameters' => ['section' => 'qr'], 'active' => 'dashboard', 'section' => 'qr', 'icon' => 'fa-qrcode', 'label' => 'رموز QR'],
        ['route' => 'dashboard', 'parameters' => ['section' => 'certificates'], 'active' => 'dashboard', 'section' => 'certificates', 'icon' => 'fa-award', 'label' => 'شهاداتي'],
        ['route' => 'dashboard', 'parameters' => ['section' => 'boards'], 'active' => 'dashboard', 'section' => 'boards', 'icon' => 'fa-chalkboard', 'label' => 'السبورات'],
        ['heading' => 'أدوات الدرس'],
        ['route' => 'tools.wheel', 'active' => 'tools.wheel', 'icon' => 'fa-dharmachakra', 'label' => 'أداة العجلة'],
        ['route' => 'tools.qr', 'active' => 'tools.qr', 'icon' => 'fa-wand-magic-sparkles', 'label' => 'إنشاء رمز QR'],
        ['route' => 'tools.certificates', 'active' => 'tools.certificates', 'icon' => 'fa-certificate', 'label' => 'إنشاء شهادة'],
        ['route' => 'tools.short-url', 'active' => 'tools.short-url', 'icon' => 'fa-arrow-up-right-from-square', 'label' => 'اختصار رابط'],
        ['route' => 'tools.smart-board', 'active' => 'tools.smart-board', 'icon' => 'fa-display', 'label' => 'السبورة الذكية'],
        ['route' => 'profile.edit', 'active' => 'profile.edit', 'icon' => 'fa-user-gear', 'label' => 'حسابي'],
    ];
@endphp
