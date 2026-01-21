<?php

namespace App\Modules\Employees\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeSalaryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'clinic_id' => $this->clinic_id,
            'basic_salary' => $this->basic_salary,
            'bonus' => $this->bonus,
            'deductions' => $this->deductions,
            'total_salary' => $this->basic_salary + $this->bonus - $this->deductions,
            'commission_percentage' => $this->commission_percentage,
            'salary_date' => $this->salary_date,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
