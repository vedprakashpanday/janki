<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Table Display & ID Column Mapping
    |--------------------------------------------------------------------------
    | Yahan har user/entity table ka primary varchar ID column aur display ke
    | liye use hone wala Name column define kiya gaya hai.
    */
    'entities' => [
        'adm_regist' => [
            'id_col'   => 'member_id',
            'name_col' => 'full_name',
        ],
        'members' => [
            'id_col'   => 'member_id',
            'name_col' => 'member_name',
        ],
        'agents' => [
            'id_col'   => 'agent_id',
            'name_col' => 'full_name',
        ],
        'customers' => [
            'id_col'   => 'customer_id',
            'name_col' => 'customer_name',
        ],
        'directors' => [
            'id_col'   => 'director_id',
            'name_col' => 'full_name',
        ],
        'landowners' => [
            'id_col'   => 'land_owner_id',
            'name_col' => 'land_owner_name',
        ],
        'vendors' => [
            'id_col'   => 'vendor_id',
            'name_col' => 'full_name',
        ],
        'super_admins' => [
            'id_col'   => 'ceo_id',
            'name_col' => 'full_name',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Blocked Sensitive Columns (Security)
    |--------------------------------------------------------------------------
    | In columns ko koi bhi tag kabhi fetch nahi kar payega.
    */
    'blocked_columns' => [
        'password',
        'remember_token',
        'passkey',
        'otp',
        'api_token',
        'secret',
    ],
];
