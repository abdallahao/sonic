@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'المستخدمون | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => 'المستخدمون',
        'subtitle' => 'إدارة حسابات المستخدمين وأدوارهم وحالاتهم.',
        'create' => 'إضافة مستخدم',
        'panel_title' => 'قائمة المستخدمين',
        'panel_subtitle' => 'الأدوار متاحة على حارس الويب فقط.',
        'caption' => 'حسابات المستخدمين المسجلة',
        'name' => 'الاسم الكامل',
        'mobile' => 'رقم الجوال',
        'email' => 'البريد الإلكتروني',
        'role' => 'الدور',
        'status' => 'الحالة',
        'actions' => 'الإجراءات',
        'edit' => 'تعديل',
        'delete' => 'حذف',
        'delete_confirm' => 'هل تريد حذف هذا المستخدم؟',
        'empty' => 'لا يوجد مستخدمون حتى الآن.',
        'you' => 'أنت',
        'none' => '—',
        'role_admin' => 'مدير',
        'role_vendor' => 'تاجر',
        'role_user' => 'مستخدم',
        'role_driver' => 'سائق',
        'status_active' => 'نشط',
        'status_inactive' => 'غير نشط',
        'status_suspended' => 'موقوف',
        'error_title' => 'تعذر تنفيذ العملية',
    ] : [
        'title' => 'Users | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => 'Users',
        'subtitle' => 'Manage user accounts, roles, and statuses.',
        'create' => 'Add user',
        'panel_title' => 'Users list',
        'panel_subtitle' => 'Roles are limited to the web guard.',
        'caption' => 'Registered user accounts',
        'name' => 'Full name',
        'mobile' => 'Mobile number',
        'email' => 'Email',
        'role' => 'Role',
        'status' => 'Status',
        'actions' => 'Actions',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'delete_confirm' => 'Delete this user?',
        'empty' => 'No users yet.',
        'you' => 'You',
        'none' => '—',
        'role_admin' => 'Admin',
        'role_vendor' => 'Vendor',
        'role_user' => 'User',
        'role_driver' => 'Driver',
        'status_active' => 'Active',
        'status_inactive' => 'Inactive',
        'status_suspended' => 'Suspended',
        'error_title' => 'Could not complete the action',
    ];

    $roleLabel = fn (?string $role): string => match ($role) {
        'Admin' => $t['role_admin'],
        'Vendor' => $t['role_vendor'],
        'User' => $t['role_user'],
        'Driver' => $t['role_driver'],
        default => $role ?? $t['none'],
    };
    $statusLabel = fn (?object $status): string => $status === null
        ? $t['none']
        : ($t['status_'.$status->code] ?? $status->name);
    $currentId = auth()->id();
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $t['eyebrow'] }}</p>
            <h1>{{ $t['heading'] }}</h1>
            <p class="page-subtitle">{{ $t['subtitle'] }}</p>
        </div>
        <a class="btn btn-primary" href="{{ route('dash.users.create') }}">@include('layouts.icon', ['icon'=>'plus']) {{ $t['create'] }}</a>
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

    <section class="panel" aria-labelledby="users-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="users-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        @include('layouts.filters',['rows'=>$users,'filters'=>['status'=>'um_users_status']])
        <div class="table-wrap" data-server-page>
            <table class="data-table">
                <caption>{{ $t['caption'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['name'] }}</th>
                        <th scope="col">{{ $t['mobile'] }}</th>
                        <th scope="col">{{ $t['email'] }}</th>
                        <th scope="col">{{ $t['role'] }}</th>
                        <th scope="col">{{ $t['status'] }}</th>
                        <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        @php
                            $roleName = $user->roles->first()?->name;
                            $status = $statuses->firstWhere('id', $user->status_id);
                            $isSelf = $currentId === $user->id;
                        @endphp
                        <tr>
                            <th scope="row">
                                {{ $user->full_name }}
                                @if ($isSelf)
                                    <span class="badge">{{ $t['you'] }}</span>
                                @endif
                            </th>
                            <td dir="ltr">{{ $user->mobile_no }}</td>
                            <td dir="ltr">{{ $user->email ?? $t['none'] }}</td>
                            <td>{{ $roleLabel($roleName) }}</td>
                            <td><span class="status-pill">{{ $statusLabel($status) }}</span></td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-sidebar" href="{{ route('dash.users.edit', $user) }}">{{ $t['edit'] }}</a>
                                    @if (! $isSelf)
                                        <form method="POST" action="{{ route('dash.users.destroy', $user) }}" data-confirm="{{ $t['delete_confirm'] }}">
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
                            <td colspan="6">{{ $t['empty'] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
@include('layouts.pager',['rows'=>$users])

    </section>
@endsection
