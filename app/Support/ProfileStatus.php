<?php

namespace App\Support;

class ProfileStatus
{
    // Only the user's own details are checked. Children and BPPOKU can be filled in later.
    public static function missing($user): ?string
    {
        $own = $user->role === 'ngo' ? ['name', 'email', 'contact_no', 'staff_id', 'department'] : ['name', 'email', 'contact_no', 'relationship'];
        foreach ($own as $field) {
            if (blank($user->$field)) {
                return 'Please fill in all your details first.';
            }
        }
        return null;
    }
}
