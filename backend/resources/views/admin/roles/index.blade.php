@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'الأدوار | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => 'الأدوار',
        'subtitle' => 'إدارة أدوار حارس الويب وتعيين الصلاحيات لها.',
        'create' => 'إضافة دور',
        'panel_title' => 'قائمة الأدوار',
        'panel_subtitle' => 'الأدوار المدمجة محمية من التعديل أو الحذف. صلاحية admin.access محصورة بدور المدير.',
        'caption' => 'أدوار حارس الويب',
        'name' => 'اسم الدور',
        'permissions' => 'الصلاحيات',
        'type' => 'النوع',
        'actions' => 'الإجراءات',
        'edit' => 'تعديل',
        'delete' => 'حذف',
        'delete_confirm' => 'هل تريد حذف هذا الدور؟',
        'empty' => 'لا توجد أدوار حتى الآن.',
        'none' => '—',
        'builtin' => 'مدمج',
        'custom' => 'مخصص',
        'protected' => 'محمي',
        'error_title' => 'تعذر تنفيذ العملية',
    ] : [
        'title' => 'Roles | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => 'Roles',
        'subtitle' => 'Manage web-guard roles and assign their permissions.',
        'create' => 'Add role',
        'panel_title' => 'Roles list',
        'panel_subtitle' => 'Built-in roles are protected from edits and deletion. The admin.access permission is reserved for the Admin role.',
        'caption' => 'Web-guard roles',
        'name' => 'Role name',
        'permissions' => 'Permissions',
        'type' => 'Type',
        'actions' => 'Actions',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'delete_confirm' => 'Delete this role?',
        'empty' => 'No roles yet.',
        'none' => '—',
        'builtin' => 'Built-in',
        'custom' => 'Custom',
        'protected' => 'Protected',
        'error_title' => 'Could not complete the action',
    ];
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $t['eyebrow'] }}</p>
            <h1>{{ $t['heading'] }}</h1>
            <p class="page-subtitle">{{ $t['subtitle'] }}</p>
        </div>
        <a class="btn btn-primary" href="{{ route('dash.roles.create') }}">@include('layouts.icon', ['icon'=>'plus']) {{ $t['create'] }}</a>
    </header>

    @if (session('status'))
        <div class="alert" role="status" aria-live="polite">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-error" role="alert" aria-live="assertive">
            <strong>{{ $t['error_title'] }}</strong>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <section class="panel" aria-labelledby="roles-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="roles-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        <div class="table-wrap">
            <table class="data-table">
                <caption>{{ $t['caption'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['name'] }}</th>
                        <th scope="col">{{ $t['permissions'] }}</th>
                        <th scope="col">{{ $t['type'] }}</th>
                        <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($roles as $role)
                        @php
                            $isBuiltin = in_array($role->name, $builtinRoles, true);
                        @endphp
                        <tr>
                            <th scope="row">{{ $role->name }}</th>
                            <td>
                                @forelse ($role->permissions as $permission)
                                    <span class="badge">{{ $permission->label ?? $permission->name }}</span>
                                @empty
                                    {{ $t['none'] }}
                                @endforelse
                            </td>
                            <td>
                                <span class="status-pill">{{ $isBuiltin ? $t['builtin'] : $t['custom'] }}</span>
                                @if ($isBuiltin)
                                    <span class="badge">{{ $t['protected'] }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-sidebar" href="{{ route('dash.roles.edit', $role) }}">{{ $t['edit'] }}</a>
                                    @if (! $isBuiltin)
                                        <form method="POST" action="{{ route('dash.roles.destroy', $role) }}" data-confirm="{{ $t['delete_confirm'] }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sidebar">{{ $t['delete'] }}</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">{{ $t['empty'] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
