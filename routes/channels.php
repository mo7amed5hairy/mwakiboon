<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});



// Broadcast::channel('wallet.{employeeId}', function ($user, $employeeId) {
//     return (int) $user->id === (int) $employeeId;
// });
// Broadcast::channel('employee.{employeeId}', function ($user, $employeeId) {
//     return (int) $user->employee_id === (int) $employeeId;
// });
// Broadcast::channel('clinic.{clinicId}', function ($user, $clinicId) {
//     return (int) $user->clinic_id === (int) $clinicId;
// });



Broadcast::channel('wallet.{employeeId}', function ($user, $employeeId) {
    
    return (int) $user->employee_id === (int) $employeeId;
});

Broadcast::channel('employee.{employeeId}', function ($user, $employeeId) {
    return (int) $user->employee_id === (int) $employeeId;
});

Broadcast::channel('clinic.{clinicId}', function ($user, $clinicId) {
    return (int) $user->clinic_id === (int) $clinicId;
});
