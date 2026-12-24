@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'الموافقات | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => 'الموافقات',
        'subtitle' => 'راجع المنتجات والكوبونات والعروض والإعلانات المعلقة قبل نشرها.',
        'panel_title' => 'العناصر المعلقة',
        'panel_subtitle' => 'افتح العنصر لمراجعته واتخاذ قرار الموافقة أو الرفض.',
        'caption' => 'قائمة الموافقات المعلقة',
        'type' => 'النوع',
        'item' => 'العنصر',
        'vendor' => 'المتجر',
        'dates' => 'التواريخ',
        'actions' => 'الإجراءات',
        'starts' => 'من',
        'ends' => 'إلى',
        'review' => 'مراجعة',
        'select_all' => 'تحديد الكل',
        'approve_selected' => 'اعتماد المحدد',
        'reject_selected' => 'رفض المحدد',
        'bulk_confirm' => 'هل تريد تنفيذ القرار على جميع العناصر المحددة؟',
        'empty' => 'لا توجد عناصر بانتظار الموافقة.',
        'none' => '—',
        'error_title' => 'تعذر تنفيذ العملية',
        'types' => [
            'products' => 'منتجات',
            'coupons' => 'كوبونات',
            'offers' => 'عروض',
            'ads' => 'إعلانات',
        ],
    ] : [
        'title' => 'Approvals | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => 'Approvals',
        'subtitle' => 'Review pending products, coupons, offers and ads before publishing them.',
        'panel_title' => 'Pending items',
        'panel_subtitle' => 'Open an item to review it and approve or reject it.',
        'caption' => 'Pending approvals',
        'type' => 'Type',
        'item' => 'Item',
        'vendor' => 'Vendor',
        'dates' => 'Dates',
        'actions' => 'Actions',
        'starts' => 'Starts',
        'ends' => 'Ends',
        'review' => 'Review',
        'select_all' => 'Select all',
        'approve_selected' => 'Approve selected',
        'reject_selected' => 'Reject selected',
        'bulk_confirm' => 'Apply this decision to all selected items?',
        'empty' => 'No items awaiting approval.',
        'none' => '—',
        'error_title' => 'Could not complete the action',
        'types' => [
            'products' => 'Products',
            'coupons' => 'Coupons',
            'offers' => 'Offers',
            'ads' => 'Ads',
        ],
    ];
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $t['eyebrow'] }}</p>
            <h1>{{ $t['heading'] }}</h1><a class="btn" href="{{ route('dash.drafts.index') }}">{{ app()->getLocale()==='ar'?'مسودات الموظفين':'Staff drafts' }}</a>
            <p class="page-subtitle">{{ $t['subtitle'] }}</p>
        </div>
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

    <section class="panel" aria-labelledby="approvals-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="approvals-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        <form id="bulk-approvals" method="POST" action="{{ route('dash.approvals.bulk') }}" data-confirm="{{ $t['bulk_confirm'] }}">
            @csrf
            @if (count($approvals) > 0)
                <div style="display: flex; flex-wrap: wrap; gap: 10px; padding: 14px 24px; border-block-end: 1px solid var(--border);">
                    <button type="submit" name="decision" value="approved" class="btn btn-primary">{{ $t['approve_selected'] }}</button>
                    <button type="submit" name="decision" value="rejected" class="btn btn-sidebar">{{ $t['reject_selected'] }}</button>
                </div>
            @endif
        </form>
        @include('layouts.filters',['rows'=>$approvals,'filters'=>['kind'=>'kind']])
        <div class="table-wrap" data-server-page>
            <table class="data-table">
                <caption>{{ $t['caption'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col"><label class="select-rows"><input type="checkbox" data-select-all aria-label="{{ $t['select_all'] }}"><span>{{ $t['select_all'] }}</span></label></th>
                        <th scope="col">{{ $t['type'] }}</th>
                        <th scope="col">{{ $t['item'] }}</th>
                        <th scope="col">{{ $t['vendor'] }}</th>
                        <th scope="col">{{ $t['dates'] }}</th>
                        <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($approvals as $approval)
                        <tr>
                            <td>
                                <input type="checkbox" form="bulk-approvals" name="items[]" value="{{ $approval->type }}:{{ $approval->id }}" data-select-row aria-label="{{ $approval->name }}">
                            </td>
                            <td>
                                <span class="status-pill">{{ $t['types'][$approval->type] ?? $approval->type }}</span>
                            </td>
                            <td>
                                <strong>{{ $approval->name }}</strong>
                                @if (! empty($approval->code))
                                    <span class="page-subtitle" dir="ltr">{{ $approval->code }}</span>
                                @endif
                            </td>
                            <td>{{ $approval->vendor_name ?? $t['none'] }}</td>
                            <td>
                                <span dir="ltr">
                                    {{ $approval->starting_date ?? $t['none'] }}
                                    &rarr;
                                    {{ $approval->ended_date ?? $t['none'] }}
                                </span>
                            </td>
                            <td>
                                <a class="btn btn-sidebar" href="{{ route('dash.approvals.edit', ['type' => $approval->type, 'approval' => $approval->id]) }}">{{ $t['review'] }}</a>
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
@include('layouts.pager',['rows'=>$approvals])

    </section>
@endsection
