<?php 

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;

trait AuditTrait
{
    public function audit($event)
    {
        $this->audits()->create([
            'event' => $event,
            'old_values' => null,
            'new_values' => $this->attributesToArray(),
            'user_id' => auth()->check() ? auth()->id() : null,
            'company_id' => auth()->check() ? auth()->user()->company_id : null,
        ]);
    }
}