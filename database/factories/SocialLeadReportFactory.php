<?php

namespace Database\Factories;

use App\Enums\SocialLeadCertainty;
use App\Enums\SocialLeadSignal;
use App\Models\SocialLead;
use App\Models\SocialLeadReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SocialLeadReport>
 */
class SocialLeadReportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'social_lead_id' => SocialLead::factory(),
            'user_id' => User::factory(),
            'certainty' => SocialLeadCertainty::Maybe,
            'found_by' => [SocialLeadSignal::Photo->value],
            'photo_score' => 0.8,
        ];
    }
}
