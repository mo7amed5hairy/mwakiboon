<?php


namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class HasItems implements Rule
{
    public function passes($attribute, $value)
    {
        return is_array($value) && count($value) > 0;
    }

    public function message()
    {
        return 'يجب اختيار عنصر واحد على الأقل';
    }
}