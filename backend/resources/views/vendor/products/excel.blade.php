@extends('layouts.dashboard')
@section('title', $ar ? 'استيراد وتصدير المنتجات' : 'Product import and export')
@section('content')
@php
    $labels = $ar ? ['create'=>'جديد','update'=>'تحديث','same'=>'دون تغيير','error'=>'خطأ']
                  : ['create'=>'New','update'=>'Update','same'=>'Unchanged','error'=>'Error'];
@endphp

<header class="page-head">
<h1>{{ $ar ? 'استيراد وتصدير المنتجات' : 'Product import and export' }}</h1>
<a class="btn" href="{{ route('dash.products.index') }}">{{ $ar ? 'العودة للمنتجات' : 'Back to products' }}</a>
</header>
@if($errors->any())<div role="alert" class="alert alert-error">{{ $errors->first() }}</div>@endif
@if(isset($preview))
<section class="panel excel-box">
<h2>{{ $ar ? 'المعاينة قبل الحفظ' : 'Review before saving' }}</h2>
<div class="excel-actions">@foreach($counts as $kind=>$count)<span class="excel-total">{{ $labels[$kind] }} · {{ $count }}</span>@endforeach</div>
@if($counts['error'])
<p role="alert">{{ $ar ? 'صحّح الصفوف المعلّمة وأعد رفع الملف. لم يتم حفظ أي تغيير.' : 'Correct the flagged rows and upload again. No changes saved.' }}</p>
@elseif($counts['create']+$counts['update'])
<form method="post" action="{{ route('dash.products.import','confirm') }}">@csrf
<input type="hidden" name="token" value="{{ $token }}">
<button class="btn btn-primary">{{ $ar ? 'تأكيد الاستيراد' : 'Confirm import' }}</button>
{{ $ar ? 'المعاينة صالحة لعشر دقائق.' : 'Preview valid for ten minutes.' }}
</form>
@endif
<div class="excel-preview">
<table><thead><tr>
@foreach(($ar ? ['الصف','الكود','الاسم','الإجراء','الملاحظات'] : ['Row','Code','Name','Action','Notes']) as $label)<th>{{ $label }}</th>@endforeach
</tr></thead><tbody>
@foreach($preview as $n=>[$code,$name,$kind,$notes])
<tr data-kind="{{ $kind }}"><td>{{ $n }}</td><td>{{ $code }}</td><td>{{ $name }}</td><td>{{ $labels[$kind] }}</td><td>{{ $notes }}</td></tr>
@endforeach
</tbody></table></div>
</section>
@endif
<section class="panel excel-box">
<h2>{{ $ar ? '١. جهّز ملف Excel' : '1. Prepare your workbook' }}</h2>
<div class="excel-actions">
<a class="btn btn-primary" href="{{ route('dash.products.excel','template') }}">{{ $ar ? 'تحميل القالب الفارغ' : 'Download template' }}</a>
<a class="btn" href="{{ route('dash.products.excel','export') }}">{{ $ar ? 'تصدير المنتجات الحالية' : 'Export existing products' }}</a>
</div>
@foreach($guide as $line)<p>{{ $line }}</p>@endforeach
</section>
<form class="panel excel-box" method="post" enctype="multipart/form-data" action="{{ route('dash.products.import','preview') }}">
@csrf
<h2>{{ $ar ? '٢. ارفع الملف للمراجعة' : '2. Upload for review' }}</h2>
<p>{{ $ar ? 'ملف XLSX حتى 2 ميجابايت. تعديلات المورّد تعود لمراجعة الإدارة.' : 'XLSX up to 2 MB. Vendor changes require fresh approval.' }}</p>
<div class="excel-actions">
<input type="file" name="file" required accept=".xlsx" aria-label="Excel">
<select name="mode" aria-label="{{ $ar ? 'طريقة الاستيراد' : 'Import mode' }}">
<option value="create">{{ $ar ? 'إضافة فقط' : 'Add only' }}</option>
<option value="update">{{ $ar ? 'تحديث فقط' : 'Update only' }}</option>
<option value="both">{{ $ar ? 'إضافة وتحديث' : 'Add and update' }}</option>
</select>
<button class="btn btn-primary">{{ $ar ? 'معاينة الملف' : 'Preview file' }}</button>
</div></form>
@endsection
