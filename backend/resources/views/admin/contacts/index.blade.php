@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'رسائل التواصل | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => 'رسائل التواصل',
        'subtitle' => 'استعرض الرسائل الواردة من نموذج التواصل وردّ عليها.',
        'panel_title' => 'الرسائل الواردة',
        'panel_subtitle' => 'افتح الرسالة لقراءتها والرد عليها.',
        'caption' => 'رسائل التواصل الواردة',
        'sender' => 'المرسل',
        'message' => 'الرسالة',
        'status' => 'الحالة',
        'received' => 'تاريخ الاستلام',
        'actions' => 'الإجراءات',
        'read' => 'مقروءة',
        'unread' => 'غير مقروءة',
        'reply' => 'قراءة والرد',
        'empty' => 'لا توجد رسائل واردة حتى الآن.',
        'none' => '—',
        'error_title' => 'تعذر تنفيذ العملية',
    ] : [
        'title' => 'Contacts | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => 'Contacts',
        'subtitle' => 'Review incoming contact messages and reply to them.',
        'panel_title' => 'Incoming messages',
        'panel_subtitle' => 'Open a message to read it and send a reply.',
        'caption' => 'Incoming contact messages',
        'sender' => 'Sender',
        'message' => 'Message',
        'status' => 'Status',
        'received' => 'Received',
        'actions' => 'Actions',
        'read' => 'Read',
        'unread' => 'Unread',
        'reply' => 'Read and reply',
        'empty' => 'No incoming messages yet.',
        'none' => '—',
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

    <section class="panel" aria-labelledby="contacts-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="contacts-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        @include('layouts.filters',['rows'=>$contacts,'filters'=>['read'=>'read']])
        <div class="table-wrap" data-server-page>
            <table class="data-table">
                <caption>{{ $t['caption'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['sender'] }}</th>
                        <th scope="col">{{ $t['message'] }}</th>
                        <th scope="col">{{ $t['status'] }}</th>
                        <th scope="col">{{ $t['received'] }}</th>
                        <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($contacts as $contact)
                        <tr>
                            <th scope="row">
                                @if ($contact->email)
                                    <span dir="ltr">{{ $contact->email }}</span>
                                @endif
                                @if ($contact->mobile_no)
                                    <span dir="ltr">{{ $contact->mobile_no }}</span>
                                @endif
                                @if (! $contact->email && ! $contact->mobile_no)
                                    {{ $t['none'] }}
                                @endif
                            </th>
                            <td>
                                <pre style="white-space: pre-wrap; margin: 0;">{{ $contact->content }}</pre>
                                @if ($contact->reply_msg)
                                    <p class="page-subtitle">{{ $t['reply'] }}: {{ $contact->reply_msg }}</p>
                                @endif
                            </td>
                            <td>
                                <span class="status-pill">{{ $contact->is_read ? $t['read'] : $t['unread'] }}</span>
                            </td>
                            <td dir="ltr">{{ $contact->created_at }}</td>
                            <td>
                                <a class="btn btn-sidebar" href="{{ route('dash.contacts.edit', ['contact' => $contact->id]) }}">{{ $t['reply'] }}</a>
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
@include('layouts.pager',['rows'=>$contacts])

    </section>
@endsection
