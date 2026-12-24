@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'الفروع | Sonic',
        'eyebrow' => $isAdmin ? 'إدارة المنصة' : 'لوحة التاجر',
        'heading' => 'الفروع',
        'subtitle' => $isAdmin
            ? 'إدارة فروع جميع المتاجر ومواقعها وساعات عملها.'
            : 'إدارة الفروع المباشرة التابعة لمتجرك فقط.',
        'create' => 'إضافة فرع',
        'panel_title' => 'قائمة الفروع',
        'panel_subtitle' => $isAdmin
            ? 'كل الفروع في المنصة مرتبطة بمتجر أب.'
            : 'تظهر هنا الفروع المباشرة التابعة لمتجرك فقط.',
        'caption' => 'الفروع المسجلة',
        'branch' => 'الفرع',
        'parent' => 'المتجر الأب',
        'type' => 'النوع',
        'status' => 'الحالة',
        'location' => 'الموقع',
        'hours' => 'ساعات العمل',
        'actions' => 'الإجراءات',
        'edit' => 'تعديل',
        'delete' => 'حذف',
        'delete_confirm' => 'هل تريد حذف هذا الفرع؟',
        'empty' => 'لا توجد فروع حتى الآن.',
        'none' => '—',
        'error_title' => 'تعذر تنفيذ العملية',
        'type_restaurant' => 'مطعم',
        'type_grocery' => 'بقالة',
        'type_pharmacy' => 'صيدلية',
        'status_active' => 'نشط',
        'status_inactive' => 'غير نشط',
        'status_pending' => 'قيد المراجعة',
    ] : [
        'title' => 'Branches | Sonic',
        'eyebrow' => $isAdmin ? 'Platform management' : 'Vendor panel',
        'heading' => 'Branches',
        'subtitle' => $isAdmin
            ? 'Manage branches for all vendors with their locations and working hours.'
            : 'Manage the direct branches that belong to your vendor only.',
        'create' => 'Add branch',
        'panel_title' => 'Branches list',
        'panel_subtitle' => $isAdmin
            ? 'Every branch on the platform is linked to a parent vendor.'
            : 'Only direct branches of your vendor are listed here.',
        'caption' => 'Registered branches',
        'branch' => 'Branch',
        'parent' => 'Parent vendor',
        'type' => 'Type',
        'status' => 'Status',
        'location' => 'Location',
        'hours' => 'Working hours',
        'actions' => 'Actions',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'delete_confirm' => 'Delete this branch?',
        'empty' => 'No branches yet.',
        'none' => '—',
        'error_title' => 'Could not complete the action',
        'type_restaurant' => 'Restaurant',
        'type_grocery' => 'Grocery',
        'type_pharmacy' => 'Pharmacy',
        'status_active' => 'Active',
        'status_inactive' => 'Inactive',
        'status_pending' => 'Pending',
    ];

    $typeLabel = fn (?object $type): string => $type === null
        ? $t['none']
        : ($t['type_'.$type->code] ?? $type->name);
    $statusLabel = fn (?object $status): string => $status === null
        ? $t['none']
        : ($t['status_'.$status->code] ?? $status->name);
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $t['eyebrow'] }}</p>
            <h1>{{ $t['heading'] }}</h1>
            <p class="page-subtitle">{{ $t['subtitle'] }}</p>
        </div>
        <a class="btn btn-primary" href="{{ route('dash.branches.create') }}">@include('layouts.icon', ['icon'=>'plus']) {{ $t['create'] }}</a>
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

    <section class="panel" aria-labelledby="branches-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="branches-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        @include('layouts.filters',['rows'=>$branches,'filters'=>['status'=>'vn_vendors_status','type'=>'vn_types_of_vendors']])
        <div class="table-wrap" data-server-page>
            <table class="data-table">
                <caption>{{ $t['caption'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['branch'] }}</th>
                        <th scope="col">{{ $t['parent'] }}</th>
                        <th scope="col">{{ $t['type'] }}</th>
                        <th scope="col">{{ $t['status'] }}</th>
                        <th scope="col">{{ $t['location'] }}</th>
                        <th scope="col">{{ $t['hours'] }}</th>
                        <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($branches as $branch)
                        @php
                            $location = is_array($branch->location) ? $branch->location : [];
                            $type = $types->firstWhere('id',$branch->type_id);
                            $status = $statuses->firstWhere('id',$branch->status_id);
                        @endphp
                        <tr>
                            <th scope="row">
                                <span>{{ $branch->company_name }}</span>
                                <span>{{ $branch->description }}</span>
                            </th>
                            <td>{{ $branch->parent?->company_name ?? $t['none'] }}</td>
                            <td>{{ $typeLabel($type) }}</td>
                            <td>{{ $statusLabel($status) }}</td>
                            <td dir="ltr">
                                @if (isset($location['lat'], $location['lng']))
                                    {{ $location['lat'] }}, {{ $location['lng'] }}
                                @else
                                    {{ $t['none'] }}
                                @endif
                            </td>
                            <td dir="ltr">{{ substr((string) $branch->starting_time, 0, 5) }} - {{ substr((string) $branch->closing_time, 0, 5) }}</td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-sidebar" href="{{ route('dash.branches.edit', $branch) }}">{{ $t['edit'] }}</a>
                                    <form method="POST" action="{{ route('dash.branches.destroy', $branch) }}" data-confirm="{{ $t['delete_confirm'] }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" @disabled($protectedIds->contains($branch->id)) class="btn btn-sidebar">{{ $t['delete'] }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">{{ $t['empty'] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
@include('layouts.pager',['rows'=>$branches])

    </section>
@endsection
