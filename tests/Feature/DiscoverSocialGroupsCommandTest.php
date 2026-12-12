<?php

namespace Tests\Feature;

use App\Ai\Agents\SocialGroupSearchAgent;
use App\Console\Commands\DiscoverSocialGroupsCommand;
use App\Jobs\DiscoverSocialGroupsJob;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SocialGroupCandidate;
use App\Models\SocialGroupSearch;
use App\Models\User;
use App\Utils\Enums\SocialGroupSearchStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(DiscoverSocialGroupsCommand::class)]
class DiscoverSocialGroupsCommandTest extends TestCase
{
    use DatabaseTransactions;

    private function fakeAgent(): void
    {
        SocialGroupSearchAgent::fake([[
            'groups' => [[
                'name' => 'Mascotas perdidas Pichincha',
                'url' => 'https://www.facebook.com/groups/pichincha-mascotas',
                'platform' => 'facebook',
                'species' => 'dog',
                'area_label' => 'Pichincha, Rosario',
                'center_lat' => -32.9442,
                'center_lng' => -60.6505,
                'radius_km' => 8,
                'confidence' => 88,
            ]],
        ]]);
    }

    public function test_it_queues_candidates_for_the_requested_area(): void
    {
        $this->fakeAgent();
        $operator = User::factory()->create();

        $this->artisan('app:discover-social-groups', [
            'state' => 'Santa Fe',
            '--city' => 'Rosario',
            '--neighborhood' => 'Pichincha',
            '--species' => 'D',
            '--user' => $operator->email,
        ])->assertSuccessful();

        $candidate = SocialGroupCandidate::query()->firstWhere('name', 'Mascotas perdidas Pichincha');

        $this->assertNotNull($candidate);
        $this->assertSame($operator->id, $candidate->discovered_by);
        $this->assertSame('Pichincha, Rosario, Santa Fe', $candidate->query);
        $this->assertSame(8, $candidate->radius_km);
    }

    public function test_it_fails_on_an_unknown_province(): void
    {
        $this->fakeAgent();

        $this->artisan('app:discover-social-groups', ['state' => 'Montevideo'])->assertFailed();

        $this->assertSame(0, SocialGroupCandidate::query()->count());
    }

    public function test_it_takes_the_area_from_a_case(): void
    {
        $this->fakeAgent();

        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => Location::factory()->create([
                'state' => 'Santa Fe',
                'city' => 'Rosario',
                'zone' => 'Pichincha',
            ])->id,
        ]);

        $this->artisan('app:discover-social-groups', ['--mmn' => $pet->id])->assertSuccessful();

        $search = SocialGroupSearch::query()->latest('id')->first();

        $this->assertNotNull($search);
        $this->assertSame($pet->id, $search->pet_id);
        $this->assertSame('Pichincha, Rosario, Santa Fe', $search->label());
        $this->assertSame(SocialGroupSearchStatus::COMPLETED, $search->status);
        $this->assertSame(1, $search->candidates_found);
    }

    public function test_the_queue_flag_dispatches_instead_of_running(): void
    {
        Queue::fake();

        $this->artisan('app:discover-social-groups', ['state' => 'Santa Fe', '--queue' => true])->assertSuccessful();

        $search = SocialGroupSearch::query()->latest('id')->first();

        $this->assertNotNull($search);
        $this->assertSame(SocialGroupSearchStatus::QUEUED, $search->status);

        Queue::assertPushed(DiscoverSocialGroupsJob::class);
    }
}
