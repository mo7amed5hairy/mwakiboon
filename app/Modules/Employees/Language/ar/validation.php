<?php

return [
    'employee' => [
        'first_name.required' => 'الاسم الأول مطلوب',
        'first_name.string' => 'يجب أن يكون الاسم الأول نصاً',
        'last_name.required' => 'الاسم الأخير مطلوب',
        'last_name.string' => 'يجب أن يكون الاسم الأخير نصاً',
        'email.required' => 'البريد الإلكتروني مطلوب',
        'email.email' => 'يجب أن يكون البريد صحيحاً',
        'email.unique' => 'البريد الإلكتروني مستخدم مسبقاً',
        'phone.required' => 'رقم الهاتف مطلوب',
        'phone.numeric' => 'يجب أن يكون رقم الهاتف أرقاماً',
        'clinic_id.required' => 'العيادة مطلوبة',
        'clinic_id.exists' => 'العيادة غير موجودة',
    ],
];
