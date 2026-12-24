@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'سجل رسائل SMS | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => 'سجل رسائل SMS',
        'subtitle' => 'سجل بيانات إرسال سجل رسائل SMS مع إخفاء أرقام الجوال.',
        'panel_title' => 'سجل سجل رسائل SMS',
        'panel_subtitle' => 'بيانات وصفية فقط؛ لا تُعرض أكواد التحقق.',
        'caption' => 'سجل إرسال سجل رسائل SMS',
        'id' => 'المعرف',
        'user' => 'المستخدم',
        'mobile' => 'رقم الجوال',
        'provider' => 'المرجع',
        'status' => 'الحالة',
        'sent_at' => 'وقت الإرسال',
        'created_at' => 'تاريخ الإنشاء',
        'empty' => 'لا توجد رسائل نصية مسجلة حتى الآن.',
        'none' => '—',
    ] : [
        'title' => 'SMS | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => 'SMS',
        'subtitle' => 'SMS delivery metadata log with masked mobile numbers.',
        'panel_title' => 'SMS log',
        'panel_subtitle' => 'Metadata only; verification codes are never shown.',
        'caption' => 'SMS delivery log',
        'id' => 'ID',
        'user' => 'User',
        'mobile' => 'Mobile number',
        'provider' => 'Reference',
        'status' => 'Status',
        'sent_at' => 'Sent at',
        'created_at' => 'Created at',
        'empty' => 'No SMS logs yet.',
        'none' => '—',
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
    </header>

    <section class="panel" aria-labelledby="sms-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="sms-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        @include('layouts.filters',['rows'=>$logs,'filters'=>['sms'=>'sms']])
        <div class="table-wrap" data-server-page>
            <table class="data-table">
                <caption>{{ $t['caption'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['id'] }}</th>
                        <th scope="col">{{ $t['user'] }}</th>
                        <th scope="col">{{ $t['mobile'] }}</th>
                        <th scope="col">{{ $t['provider'] }}</th>
                        <th scope="col">{{ $t['status'] }}</th>
                        <th scope="col">{{ $t['sent_at'] }}</th>
                        <th scope="col">{{ $t['created_at'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td>{{ $log->id }}</td>
                            <td>{{ $log->user_id ?? $t['none'] }}</td>
                            <td dir="ltr">{{ $log->mobile_no }}</td>
                            <td dir="ltr">{{ $log->provider_reference ?: $t['none'] }}</td>
                            <td>{{ $log->status }}</td>
                            <td dir="ltr">{{ $log->sent_at ?: $t['none'] }}</td>
                            <td dir="ltr">{{ $log->created_at ?: $t['none'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">{{ $t['empty'] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
@include('layouts.pager',['rows'=>$logs])


        
    </section>
@endsection
