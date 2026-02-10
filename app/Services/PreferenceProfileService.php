<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Session;
use App\Models\UserPreference;

class PreferenceProfileService
{
    /**
     * Get or create the user preference record.
     */
    public function getProfile(): UserPreference
    {
        return UserPreference::singleton();
    }

    /**
     * Apply an updated auto-generated profile.
     */
    public function applyUpdate(string $updatedProfile): void
    {
        $preference = $this->getProfile();
        $preference->update(['auto_profile' => $updatedProfile]);
    }
}
