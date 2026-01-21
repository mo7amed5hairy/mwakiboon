<?php

return [
    'employee' => [
        'first_name.required' => 'First name is required',
        'first_name.string' => 'First name must be a string',
        'last_name.required' => 'Last name is required',
        'last_name.string' => 'Last name must be a string',
        'email.required' => 'Email is required',
        'email.email' => 'Email must be valid',
        'email.unique' => 'Email is already used',
        'phone.required' => 'Phone number is required',
        'phone.numeric' => 'Phone number must be numeric',
        'clinic_id.required' => 'Clinic is required',
        'clinic_id.exists' => 'Clinic does not exist',
    ],
];
