@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'الرد على الرسالة | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => 'الرد على الرسالة',
        'subtitle' => 'اقرأ الرسالة الواردة ثم اكتب الرد المناسب.',
        'panel_title' => 'بيانات الرسالة',
        'panel_subtitle' => 'جميع الحقول المطلوبة ضرورية لإتمام العملية.',
        'back' => 'العودة إلى رسائل التواصل',
        'sender' => 'المرسل',
        'received' => 'تاريخ الاستلام',
        'content' => 'الرسالة',
        'reply' => 'الرد',
        'reply_hint' => 'يُحفظ الرد وتُعلَّم الرسالة كمقروءة.',
        'submit' => 'إرسال الرد',
        'cancel' => 'إلغاء',
        'error_title' => 'تعذر حفظ الرد',
    ] : [
        'title' => 'Reply to message | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => 'Reply to message',
        'subtitle' => 'Read the incoming message and write a reply.',
        'panel_title' => 'Message details',
        'panel_subtitle' => 'All required fields must be filled to complete the action.',
        'back' => 'Back to contacts',
        'sender' => 'Sender',
        'received' => 'Received',
        'content' => 'Message',
        'reply' => 'Reply',
        'reply_hint' => 'The reply is saved and the message is marked as read.',
        'submit' => 'Send reply',
        'cancel' => 'Cancel',
        'error_title' => 'Could not save the reply',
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
        <a class="btn btn-sidebar" href="{{ route('dash.contacts.index') }}">@include('layouts.icon', ['icon'=>'arrow-left']) {{ $t['back'] }}</a>
    </header>

    @if ($errors->any())
        <div class="alert alert-error" role="alert" aria-live="assertive">
            <strong>{{ $t['error_title'] }}</strong>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <section class="panel" aria-labelledby="contact-form-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="contact-form-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        <div class="panel-body">
            <div class="field">
                <p><strong>{{ $t['sender'] }}:</strong>
                    @if ($contact->email)
                        <span dir="ltr">{{ $contact->email }}</span>
                    @endif
                    @if ($contact->mobile_no)
                        <span dir="ltr">{{ $contact->mobile_no }}</span>
                    @endif
                </p>
                <p><strong>{{ $t['received'] }}:</strong> <span dir="ltr">{{ $contact->created_at }}</span></p>
            </div>

            <div class="field">
                <p><strong>{{ $t['content'] }}:</strong></p>
                <pre style="white-space: pre-wrap; margin: 0;">{{ $contact->content }}</pre>
            </div>

            <form class="form-stack" method="POST" action="{{ route('dash.contacts.update', ['contact' => $contact->id]) }}">
                @csrf
                @method('PUT')

                <div class="field">
                    <label for="reply_msg">{{ $t['reply'] }}</label>
                    <textarea
                        id="reply_msg"
                        placeholder="{{ $isAr ? 'شكرًا لتواصلك معنا…' : 'Thanks for contacting us…' }}" name="reply_msg"
                        rows="6"
                        required
                        maxlength="65000"
                        class="input @error('reply_msg') is-invalid @enderror"
                        @error('reply_msg') aria-invalid="true" aria-describedby="reply_msg-error" @enderror
                    >{{ old('reply_msg', $contact->reply_msg) }}</textarea>
                    <small class="field-help">{{ $isAr ? 'مثال: شكرًا لتواصلك معنا…' : 'Example: Thanks for contacting us…' }}</small>
                    <p class="page-subtitle">{{ $t['reply_hint'] }}</p>
                    @error('reply_msg')
                        <p class="field-error" id="reply_msg-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="row-actions">
                    <button type="submit" class="btn btn-primary">{{ $t['submit'] }}</button>
                    <a class="btn btn-sidebar" href="{{ route('dash.contacts.index') }}">{{ $t['cancel'] }}</a>
                </div>
            </form>
        </div>
    </section>
@endsection
