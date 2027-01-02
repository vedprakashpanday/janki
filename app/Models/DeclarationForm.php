<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeclarationForm extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'declaration_form' => 'array',
    ];

    /**
     * Purane flat array aur naye structured JSON ({commissions, cadre_discount, site_visit})
     * dono me se safely commission rows nikalega
     */
    public function getDeclarationRowsAttribute()
    {
        $data = $this->declaration_form;
        if (is_string($data)) $data = json_decode($data, true);
        if (is_string($data)) $data = json_decode($data, true);

        if (!is_array($data)) return [];

        // Naya structured format
        if (array_key_exists('commissions', $data) && is_array($data['commissions'])) {
            return $data['commissions'];
        }

        // Purana flat array format
        return $data;
    }

    /**
     * Poora unified JSON object return karega (commissions + cadre_discount + site_visit)
     */
    public function getStructuredPayloadAttribute(): array
    {
        $data = $this->declaration_form;
        if (is_string($data)) $data = json_decode($data, true);
        if (is_string($data)) $data = json_decode($data, true);

        if (is_array($data) && array_key_exists('commissions', $data)) {
            return [
                'commissions'    => $data['commissions'] ?? [],
                'cadre_discount' => $data['cadre_discount'] ?? [],
                'site_visit'     => $data['site_visit'] ?? null,
            ];
        }

        return [
            'commissions'    => is_array($data) ? $data : [],
            'cadre_discount' => [],
            'site_visit'     => null,
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function managingDirector()
    {
        return $this->belongsTo(SuperAdmin::class, 'managing_director_id');
    }

    public function teamHeadMember()
    {
        return $this->belongsTo(Member::class, 'team_head', 'member_id')
            ->select(['id', 'member_id', 'member_name']);
    }
}
