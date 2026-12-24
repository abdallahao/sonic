@extends('layouts.dashboard')
@php $ar=app()->getLocale()==='ar'; $title=$ar?'تصنيفات المتاجر':'Store categories'; @endphp
@section('title',$title)
@section('content')
<header class="page-head"><div>
    <p class="eyebrow">{{ $ar ? 'الكتالوج' : 'Catalog' }}</p>
    <h1>{{ $title }}</h1>
</div></header>
@if($errors->any())<p class="alert alert-error" role="alert">{{ $errors->first() }}</p>@endif
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if(!$admin)
<section class="panel editor-section">
<form class="form-stack" method="post" action="{{ route('dash.storeCategories.store') }}">@csrf
<label>{{ $ar?'اسم التصنيف':'Category name' }}<input class="input" required maxlength="255" name="name" value="{{ old('name') }}"></label>
<label>{{ $ar?'الوصف':'Description' }}<textarea class="input" name="description">{{ old('description') }}</textarea></label>
<label>{{ $ar?'نطاق النشر':'Visibility' }}<select class="input" name="scope"  aria-label="{{ $ar?'النطاق':'Scope' }}"><option value="store" @selected(old('scope', 'store') === 'store')>{{ $ar?'خاص بمتجري • نشر مباشر':'My store • publish now' }}</option><option value="public" @selected(old('scope') === 'public')>{{ $ar?'عام • يتطلب موافقة الإدارة':'Public • admin review' }}</option></select></label>
<button class="btn btn-primary">{{ $ar?'إضافة':'Add' }}</button></form>
</section>
<section class="panel editor-section">
<h2>{{ $ar?'استيراد التصنيفات':'Import categories' }}</h2>
<a class="btn" href="{{ route('dash.storeCategories','template') }}">{{ $ar?'قالب Excel':'Excel template' }}</a>
<form method="post" action="{{ route('dash.storeCategories.store') }}" enctype="multipart/form-data">@csrf
<label>{{ $ar?'حتى 1000 تصنيف جديد. اكتب store للخاص أو public للعام.':'Up to 1,000 new categories. Use store or public.' }}<input name="file" required type="file" accept=".xlsx"></label>
<button class="btn">{{ $ar?'استيراد':'Import' }}</button></form>
</section>
@endif
<section class="panel editor-section">
<a class="btn" href="{{ route('dash.storeCategories','export') }}">{{ $ar?'تصدير Excel':'Export Excel' }}</a>
@forelse($categories as $category)
<article class="panel editor-section"><strong>{{ $category->name }}</strong> · {{ $category->vendor?->company_name }}
<p>{{ $category->description }}</p>
@if($admin)
<div style="display:flex;gap:8px;flex-wrap:wrap">
<form method="post" action="{{ route('dash.storeCategories.decide',$category->id) }}">@csrf
<button class="btn btn-primary" name="decision" value="approve">{{ $ar?'اعتماد عام':'Approve globally' }}</button></form>
<form method="post" action="{{ route('dash.storeCategories.decide',$category->id) }}" data-confirm="{{ ($ar ? 'هل تريد رفض وحذف طلب التصنيف العام: ' : 'Reject and delete public category request: ').$category->name }}">@csrf
<button class="btn" name="decision" value="reject">{{ $ar?'رفض':'Reject' }}</button></form>
</div>
@else
{{ $category->requests_public?($ar?'بانتظار الإدارة':'Pending admin'):($ar?'خاص':'Store only') }}
@endif</article>
@empty<p class="empty-note">{{ $ar?'لا توجد تصنيفات':'No categories' }}</p>@endforelse
@if ($categories->hasPages()) @include('layouts.pager', ['rows'=>$categories]) @endif</section>
@endsection
