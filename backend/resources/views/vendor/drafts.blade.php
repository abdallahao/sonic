@extends('layouts.dashboard')
@php
$ar=app()->getLocale()==='ar';
$title=$ar?'مسودات الموظفين':'Staff drafts';
$form=$edit?->payload??[];
@endphp
@section('title',$title)
@section('content')
<header class="page-head"><div>
    <p class="eyebrow">{{ $ar ? 'الكتالوج' : 'Catalog' }}</p>
    <h1>{{ $title }}</h1>
</div></header>
@if($errors->any())<p class="alert alert-error" role="alert">{{ $errors->first() }}</p>@endif
@if($staff)
<section class="panel editor-section">
<h2>{{ $ar?'منتجات المتجر':'Store products' }}</h2>
@foreach($products as $item)
<a class="btn" href="{{ route('dash.drafts.index',['product'=>$item->id]) }}">{{ $item->product_code }} · {{ $item->name }}</a>
@endforeach
@if ($products->hasPages()) @include('layouts.pager', ['rows'=>$products]) @endif
<p>{{ $ar?'اختر منتجاً لتعديله أو تصنيفاً لإضافة منتج بخياراته. تخضع المسودات لموافقة التاجر ثم الإدارة.':'Choose a product to edit or a category to add a product with options. Both owner and admin must approve.' }}</p>
@foreach($categories as $c)<a class="btn" href="{{ route('dash.drafts.index',['category'=>$c->id]) }}">+ {{ $c->id }} · {{ $c->name }}</a>@endforeach
<form class="form-stack" method="post" enctype="multipart/form-data" action="{{ route('dash.drafts.store') }}">@csrf
<input type="hidden" name="draft_id" value="{{ $edit?->id }}">
<input type="hidden" name="product_id" value="{{ $product?->id }}">
<label>{{ $ar?'نوع المسودة':'Draft type' }}<select name="kind" class="input">
<option value="product">{{ $ar?'منتج':'Product' }}</option>
@if(!$product)<option value="category" @selected(($form['kind']??'')==='category')>{{ $ar?'تصنيف':'Category' }}</option>@endif</select></label>
<label>{{ $ar?'الاسم':'Name' }}<input class="input" name="name" required value="{{ old('name',$form['name']??$product?->name) }}"></label>
<label>{{ $ar?'الوصف':'Description' }}<textarea class="input" name="description" required>{{ old('description',$form['description']??$product?->description) }}</textarea></label>
@if($product)
<input type="hidden" name="category_id" value="{{ $product->category_id }}">
<input type="hidden" name="currency_id" value="{{ $product->currency_id }}">
<p class="field-help">{{ $ar?'التصنيف':'Category' }}: {{ $categories->firstWhere('id', $product->category_id)?->name ?? ('#'.$product->category_id) }} · {{ $ar?'العملة':'Currency' }}: {{ $currencies->firstWhere('id', $product->currency_id)?->code ?? ('#'.$product->currency_id) }} ({{ $ar?'ثابتة عند تعديل منتج قائم':'fixed for existing products' }})</p>
@else
<label>{{ $ar?'تصنيف المنتج':'Product category' }}<select class="input" name="category_id">
@foreach($categories as $c)<option value="{{ $c->id }}" @selected($c->id==($form['category_id']??request('category')))>{{ $c->id }} · {{ $c->name }}</option>@endforeach</select></label>
<label>{{ $ar?'العملة':'Currency' }}<select name="currency_id" class="input">@foreach($currencies as $currency)<option value="{{ $currency->id }}" @selected($currency->id==($form['currency_id']??null))>{{ $currency->id }} · {{ $currency->code }}</option>@endforeach</select></label>
@endif
@if($product)<label>{{ $ar?'رقم الخيار':'Variation ID' }}<select name="variation_id" class="input">@foreach($product->variations as $variant)<option value="{{ $variant->id }}" @selected(($form['variation_id']??null)==$variant->id)>#{{ $variant->id }} {{ $variant->options->pluck('value_name')->join(' / ') }}</option>@endforeach</select></label>@endif
@foreach($options as $typeId => $values)<fieldset><legend>{{ $values->first()->attribute }}</legend>
<label><input type="radio" name="options[{{ $typeId }}]" value="" @checked(empty(array_intersect($values->pluck('id')->all(), $form['options']??[])))>{{ $ar?'بدون':'None' }}</label>
@foreach($values as $value)<label><input type="radio" name="options[{{ $typeId }}]" value="{{ $value->id }}" @checked(in_array($value->id,$form['options']??[]))>{{ $value->name }}</label>@endforeach</fieldset>@endforeach
@if(app()->bound(\App\Contracts\ImageStorage::class) && function_exists('imagewebp'))
<label>{{ $ar?'صورة المنتج':'Product image' }}<input type="file" name="image" data-image-preview="draft-preview" accept="image/png,image/jpeg,image/webp"></label>
<img hidden id="draft-preview" alt="{{ $title }}" width="150">
@endif
<button class="btn btn-primary">{{ $ar?'إرسال للمراجعة':'Send for review' }}</button>
</form>
<a class="btn" href="{{ route('dash.drafts.template') }}">{{ $ar?'قالب مسودات Excel':'Excel draft template' }}</a>
<form method="post" action="{{ route('dash.drafts.store') }}" enctype="multipart/form-data">@csrf
<label>Excel <input type="file" name="file" required accept=".xlsx"></label><button class="btn">{{ $ar?'استيراد كمسودات':'Import as drafts' }}</button></form>
</section>
@endif
@forelse($drafts as $draft)
@php $data=$draft->payload; @endphp
<article class="panel editor-section">
<h2>{{ $data['name'] }}</h2>
@php $stageLabel = ($ar ? ['vendor'=>'بانتظار التاجر','admin'=>'بانتظار الإدارة','published'=>'منشورة','rejected'=>'مرفوضة'] : ['vendor'=>'Pending vendor','admin'=>'Pending admin','published'=>'Published','rejected'=>'Rejected'])[$draft->stage] ?? $draft->stage; @endphp
<p>{{ $draft->vendor_id }} · {{ $draft->kind === 'category' ? ($ar?'تصنيف':'Category') : ($ar?'منتج':'Product') }} · <span class="status-pill">{{ $stageLabel }}</span> @if($draft->product_id) · #{{ $draft->product_id }} @endif</p>
<p>{{ $data['description'] }}</p>
@if($draft->kind==='product')
<p>{{ $ar?'التصنيف والعملة':'Category and currency' }} · {{ $data['category_id'] }} / {{ $data['currency_id'] }} · {{ implode(', ',$data['options']??[]) }}</p>
@if(!$staff && isset($data['initial_price']))<p>{{ $data['initial_price'] }} × {{ $data['initial_stock'] }}</p>@endif
@if(isset($data['media']) && app()->bound(\App\Contracts\ImageStorage::class))<img width="150" alt="{{ $data['name'] }}" src="{{ app(\App\Contracts\ImageStorage::class)->url($data['media']['path']) }}">@endif
@endif
@if($staff)
@if($draft->stage==='vendor')<a class="btn" href="{{ route('dash.drafts.index',['edit'=>$draft->id]) }}">{{ $ar?'تعديل':'Edit' }}</a>@endif
@else
<form method="post" action="{{ route('dash.drafts.decide',$draft) }}">@csrf<input type="hidden" name="payload_hash" value="{{ hash('sha256', json_encode($draft->payload)) }}">
@if(!$admin && !$draft->product_id && $draft->kind==='product')
<label>{{ $ar?'السعر':'Price' }}<input class="input" name="initial_price" inputmode="decimal" data-number value="{{ old('initial_price') }}" required></label>
<label>{{ $ar?'المخزون':'Stock' }}<input class="input" name="initial_stock" inputmode="numeric" data-number value="{{ old('initial_stock') }}" required></label>
@endif
<button class="btn btn-primary" name="decision" value="approve">{{ $ar?'اعتماد':'Approve' }}</button>
<button class="btn" name="decision" value="reject" formnovalidate>{{ $ar?'رفض':'Reject' }}</button></form>
@endif</article>
@empty<p class="panel empty-note">@include('layouts.icon', ['icon'=>'files']) {{ $ar?'لا توجد مسودات':'No drafts' }}</p>@endforelse
@if ($drafts->hasPages()) @include('layouts.pager', ['rows'=>$drafts]) @endif
@endsection
