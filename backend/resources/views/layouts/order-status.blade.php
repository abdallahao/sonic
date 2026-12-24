@php
    $name = $record->status_name ?? $t['none'];
    $state = strtolower(str_replace(' ', '_', $name));
    $labels = [
        'pending_payment'=>'بانتظار الدفع', 'paid'=>'مدفوع', 'confirmed'=>'مؤكد',
        'preparing'=>'قيد التجهيز', 'ready'=>'جاهز', 'ready_for_pickup'=>'جاهز للاستلام',
        'picked_up'=>'تم الاستلام', 'out_for_delivery'=>'قيد التوصيل', 'delivered'=>'تم التوصيل',
        'cancelled'=>'ملغي', 'canceled'=>'ملغي', 'rejected'=>'مرفوض', 'refunded'=>'مسترد',
    ];
@endphp
<span @class(['status-pill', 'status-pill-success'=>in_array($state,['paid','delivered','ready','confirmed']),
    'status-pill-warn'=>in_array($state,['preparing','pending_payment']),
    'status-pill-danger'=>in_array($state,['rejected','cancelled','canceled'])])
    title="{{ $name }}">{{ $isAr ? ($labels[$state] ?? $name) : $name }}</span>
