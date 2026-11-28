<?php

namespace App\Models;

use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

class PersonalAccessToken extends SanctumPersonalAccessToken
{
    public function save(array $options = [])
    {
        $dirty = $this->getDirty();

        // Agar sirf 'last_used_at' update ho raha hai aur pichla update 5 min ke andar hua hai, toh DB write skip karein
        if (
            count($dirty) === 1 &&
            array_key_exists('last_used_at', $dirty) &&
            $this->getOriginal('last_used_at') &&
            now()->diffInMinutes($this->getOriginal('last_used_at')) < 5
        ) {
            return true;
        }

        return parent::save($options);
    }
}