@php
    $guides = [
        'variations' => ['لكل خيار سعر ومخزون مستقلان، مثل قهوة صغيرة أو كبيرة. للمنتج البسيط يكفي السعر والمخزون عند إنشائه.', 'Each variation has a price and stock level. Use one for each size or flavor.'],
        'attributes' => ['عرّف خاصية مثل المقاس وأضف قيمها ثم اربطها بالتصنيفات لاستخدامها في خيارات المنتجات.', 'Define sizes or colors, add values, then assign them to categories for use in variations.'],
        'lookups' => ['عدّل أسماء الحالات والأنواع المشتركة. لإدارة العملات والدول انتقل إلى الإعدادات. تغيير الرمز قد يؤثر في سير الطلبات.', 'Maintain shared statuses and types. Currencies and countries are under Settings.'],
        'cms' => ['حرّر النصوص والروابط التي تظهر في صفحات التطبيق مثل الشروط والخصوصية.', 'Manage content and links shown in app pages such as terms and privacy.'],
        'sms' => ['راجع سجل إرسال الرسائل وحالاتها. أرقام الهواتف محجوبة لحماية الخصوصية.', 'Review SMS delivery records. Phone numbers are masked for privacy.'],
        'contacts' => ['راجع استفسارات العملاء وافتح الرسالة لقراءة التفاصيل وتسجيل ردك.', 'Open a customer inquiry to read it and record a reply.'],
        'permissions' => ['الصلاحية تحدد ما يمكن فعله. اربط الصلاحيات بالأدوار ثم عيّن الدور للمستخدم.', 'Permissions grant specific actions. Group them into roles and assign a role to each user.'],
        'fulfillment' => ['تابع تجهيز طلبات متجرك من تأكيد الطلب المدفوع حتى يصبح جاهزًا لاستلام السائق.', 'Confirm paid orders, start preparation and mark them ready for driver pickup.'],
    ];
    $guideKey = explode('.', request()->route()?->getName() ?? '')[1] ?? '';
@endphp
@if (request()->routeIs('dash.fulfillment.index'))
    <p class="page-subtitle">{{ $guides['fulfillment'][$isAr ? 0 : 1] }}</p>
@elseif (isset($guides[$guideKey]))
    <aside class="page-guide">{{ $guides[$guideKey][$isAr ? 0 : 1] }}
        @if ($guideKey === 'lookups') <a href="{{ route('dash.settings.index') }}">{{ $t['nav_settings'] }}</a> @endif
        @if ($guideKey === 'attributes') <a href="{{ route('dash.variations.index') }}">{{ $t['nav_variations'] }}</a> @endif
    </aside>
@endif
