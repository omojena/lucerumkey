<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use OwenIt\Auditing\Models\Audit;
use OwenIt\Auditing\Models\Audit as BaseAudit;

class AuditCustom extends BaseAudit
{
    protected $fillable = [
        'user_id',
        'event',
        'auditable_type',
        'auditable_id',
        'old_values',
        'new_values',
        'url',
        'ip_address',
        'user_agent',
        'tags',
        'companyname',
        'username',
        'company_id',
        'user_type'
    ];

    public function transformAudit(array $data): array
    {
        $user = auth()->user();

        $data['companyname']    = $user?->Company->companyname ?? 'N/A'; 
        $data['username']       = $user?->username ?? 'N/A';
        $data['company_id']     = $user?->company_id ?? 'N/A';
        //$data['url']            = Request::fullUrl();  
        $data['url']            = session('request_url');               

        return $data;
    }
}