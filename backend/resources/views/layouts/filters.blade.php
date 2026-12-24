@php
$ar=app()->getLocale()==='ar';
$labels=$ar?['status'=>'الحالة','type'=>'النوع','kind'=>'نوع السجل','sms'=>'الحالة','review'=>'الموافقة','read'=>'القراءة']:['status'=>'Status','type'=>'Type','kind'=>'Record type','sms'=>'Status','review'=>'Approval','read'=>'Read status'];
@endphp
<form method="get" class="table-tools" data-server-filters role="search">
@if(request()->boolean('trashed'))<input type="hidden" name="trashed" value="1">@endif
<label>{{ $ar?'بحث':'Search' }}<input class="input" name="q" type="search" maxlength="150" value="{{ request('q') }}" autocomplete="off"></label>
@foreach($filters as $key=>$source)
<label>{{ $labels[$key] }}<select class="input" name="{{ $key }}"><option value="">{{ $ar?'الكل':'All' }}</option>
@foreach(\App\Services\Panel\PanelTable::choices($source) as $id=>$label)
<option value="{{ $id }}" @selected((string)request($key)===(string)$id)>{{ $label }}</option>
@endforeach</select></label>
@endforeach
<label>{{ $ar?'من':'From' }}<input class="input" type="date" name="from" value="{{ request('from') }}"></label>
<label>{{ $ar?'إلى':'To' }}<input class="input" type="date" name="to" value="{{ request('to') }}"></label>
<label>{{ $ar?'عدد الصفوف':'Rows' }}<select class="input" name="per_page">@foreach([10,25,50,100] as $size)<option @selected($rows->perPage()===$size)>{{ $size }}</option>@endforeach</select></label>
<div class="filter-actions">
<button class="btn btn-primary">{{ $ar?'تطبيق':'Apply' }}</button>
<a class="btn" href="{{ request()->url() . (request()->boolean('trashed')?'?trashed=1':'') }}">{{ $ar?'مسح الفلاتر':'Reset filters' }}</a>
</div>
</form>
