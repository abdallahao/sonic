@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'الصلاحيات | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => 'الصلاحيات',
        'subtitle' => 'إدارة صلاحيات حارس الويب ومجموعاتها الهرمية.',
        'create' => 'إضافة صلاحية',
        'panel_title' => 'قائمة الصلاحيات',
        'panel_subtitle' => 'الصلاحيات المدمجة محمية من إعادة التسمية أو الحذف.',
        'caption' => 'صلاحيات حارس الويب',
        'name' => 'اسم الصلاحية',
        'label' => 'التسمية',
        'group' => 'المجموعة',
        'type' => 'النوع',
        'actions' => 'الإجراءات',
        'edit' => 'تعديل',
        'delete' => 'حذف',
        'delete_confirm' => 'هل تريد حذف هذه الصلاحية؟',
        'empty' => 'لا توجد صلاحيات حتى الآن.',
        'none' => '—',
        'builtin' => 'مدمج',
        'custom' => 'مخصص',
        'protected' => 'محمي',
        'groups_title' => 'مجموعات الصلاحيات',
        'groups_subtitle' => 'المجموعات مرتبة هرمياً عبر المجموعة الأب. حذف مجموعة يفصل أبناءها وصلاحياتها.',
        'groups_caption' => 'شجرة مجموعات الصلاحيات',
        'groups_create' => 'إضافة مجموعة',
        'group_name' => 'المجموعة',
        'group_order' => 'الترتيب',
        'group_delete_confirm' => 'هل تريد حذف هذه المجموعة؟ ستصبح المجموعات التابعة جذرية وتُفصل صلاحياتها.',
        'groups_empty' => 'لا توجد مجموعات حتى الآن.',
        'error_title' => 'تعذر تنفيذ العملية',
    ] : [
        'title' => 'Permissions | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => 'Permissions',
        'subtitle' => 'Manage web-guard permissions and their hierarchical groups.',
        'create' => 'Add permission',
        'panel_title' => 'Permissions list',
        'panel_subtitle' => 'Built-in permissions are protected from renaming and deletion.',
        'caption' => 'Web-guard permissions',
        'name' => 'Permission name',
        'label' => 'Label',
        'group' => 'Group',
        'type' => 'Type',
        'actions' => 'Actions',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'delete_confirm' => 'Delete this permission?',
        'empty' => 'No permissions yet.',
        'none' => '—',
        'builtin' => 'Built-in',
        'custom' => 'Custom',
        'protected' => 'Protected',
        'groups_title' => 'Permission groups',
        'groups_subtitle' => 'Groups form a hierarchy through the parent group. Deleting a group detaches its children and permissions.',
        'groups_caption' => 'Permission group hierarchy',
        'groups_create' => 'Add group',
        'group_name' => 'Group',
        'group_order' => 'Order',
        'group_delete_confirm' => 'Delete this group? Child groups become roots and its permissions become ungrouped.',
        'groups_empty' => 'No groups yet.',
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
        <a class="btn btn-primary" href="{{ route('dash.permissions.create') }}">@include('layouts.icon', ['icon'=>'plus']) {{ $t['create'] }}</a>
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

    <section class="panel" aria-labelledby="permissions-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="permissions-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        <div class="table-wrap">
            <table class="data-table">
                <caption>{{ $t['caption'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['name'] }}</th>
                        <th scope="col">{{ $t['label'] }}</th>
                        <th scope="col">{{ $t['group'] }}</th>
                        <th scope="col">{{ $t['type'] }}</th>
                        <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($permissions as $permission)
                        @php
                            $isBuiltin = in_array($permission->name, $builtinPermissions, true);
                            $group = $permission->group_id ? ($groupNames[$permission->group_id] ?? null) : null;
                        @endphp
                        <tr>
                            <th scope="row" dir="ltr">{{ $permission->name }}</th>
                            <td>{{ $permission->label ?? $t['none'] }} @include('admin.permissions.description')</td>
                            <td>{{ $group ? ($isAr ? $group->name_ar : $group->name_en) : $t['none'] }}</td>
                            <td>
                                <span class="status-pill">{{ $isBuiltin ? $t['builtin'] : $t['custom'] }}</span>
                                @if ($isBuiltin)
                                    <span class="badge">{{ $t['protected'] }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-sidebar" href="{{ route('dash.permissions.edit', $permission) }}">{{ $t['edit'] }}</a>
                                    @if (! $isBuiltin)
                                        <form method="POST" action="{{ route('dash.permissions.destroy', $permission) }}" data-confirm="{{ $t['delete_confirm'] }}">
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
                            <td colspan="5">{{ $t['empty'] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel" aria-labelledby="permission-groups-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="permission-groups-panel-title">{{ $t['groups_title'] }}</h2>
                <p>{{ $t['groups_subtitle'] }}</p>
            </div>
            <a class="btn btn-primary" href="{{ route('dash.permissions.groups.create') }}">@include('layouts.icon', ['icon'=>'plus']) {{ $t['groups_create'] }}</a>
        </header>

        <div class="table-wrap">
            <table class="data-table">
                <caption>{{ $t['groups_caption'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['group_name'] }}</th>
                        <th scope="col">{{ $t['group_order'] }}</th>
                        <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($groups as $row)
                        @php
                            $group = $row['group'];
                            $depth = $row['depth'];
                        @endphp
                        <tr>
                            <th scope="row">
                                <span style="padding-inline-start: {{ $depth * 18 }}px;">
                                    @if ($depth > 0)
                                        <span aria-hidden="true">— </span>
                                    @endif
                                    {{ $isAr ? $group->name_ar : $group->name_en }}
                                    <span class="page-subtitle" dir="ltr">({{ $isAr ? $group->name_en : $group->name_ar }})</span>
                                </span>
                            </th>
                            <td>{{ $group->order_no }}</td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-sidebar" href="{{ route('dash.permissions.groups.edit', $group->id) }}">{{ $t['edit'] }}</a>
                                    <form method="POST" action="{{ route('dash.permissions.groups.destroy', $group->id) }}" data-confirm="{{ $t['group_delete_confirm'] }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sidebar">{{ $t['delete'] }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">{{ $t['groups_empty'] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
