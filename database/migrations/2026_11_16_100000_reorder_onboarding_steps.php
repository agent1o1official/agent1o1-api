<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The wizard now opens on the workspace step and ends on the profile picture
 * (see `OnboardingStep`). A saved step means "everything before this is
 * behind me", so the two saved steps whose place moved later are carried back
 * to the first step in the new order the user has not been through. Left
 * alone, a user saved on `profile_picture` (the old first step) would read as
 * having finished every step, plan included.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('onboarding_current_step', 'profile_picture')->update(['onboarding_current_step' => 'create_workspace']);
        DB::table('users')->where('onboarding_current_step', 'invite_team')->update(['onboarding_current_step' => 'role_selection']);
    }

    /**
     * Which rows `up()` moved is not recorded, so nothing is restored.
     */
    public function down(): void
    {
        //
    }
};
