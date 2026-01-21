<?php

namespace App\Helpers;

class NotificationHelper
{
    public static function make($type, $subject, $description, $count = 1)
    {
        return [
            'count' => $count,
            'type' => $type,
            'subject' => $subject,
            'description' => $description,
        ];
    }
}
