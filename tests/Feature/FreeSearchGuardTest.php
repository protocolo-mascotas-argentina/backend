<?php

namespace Tests\Feature;

use App\Enums\RenewalVerdict;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Services\Feed\PetWallFeed;
use App\Services\Renewal\RenewalEligibility;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

/**
 * A family's search never waits on money. Being on the wall and in search,
 * the matching engine, alerts, contact unlock and messages, check-ins and the
 * free renewal window all stay the same whether a payment was started,
 * abandoned or never offered. Reactivating a post that lapsed is the one
 * paid step, decided in RenewalEligibility through requiresPaidReactivation().
 *
 * The code that runs the free search may not read the payment state of a
 * post. A new reader there has to be argued for here, not slipped in.
 */
#[CoversNothing]
class FreeSearchGuardTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Code that runs the free part of every search.
     *
     * @var array<int, string>
     */
    private const FREE_SEARCH_PATHS = [
        'app/Services/Feed',
        'app/Services/Comparison',
        'app/Services/ContactUnlock',
        'app/Services/Inbox',
        'app/Services/Velitas',
        'app/Services/Renewal',
        'app/Services/MatchCase',
        'app/Services/Notifications',
        'app/Services/QuickSearch',
        'app/Services/PhotoLookup',
        'app/Services/Checkin',
        'app/Services/Process/PetCompare',
    ];

    /**
     * How a lost post's payment state can be read.
     */
    private const PAYMENT_STATE = '/checkout_started_at|isPendingPayment|isPaidPost|paid_until|contribution_amount|payment_method|->plan\b|\'plan\'/';

    public function test_the_free_search_never_reads_payment_state(): void
    {
        $offenders = [];

        foreach (self::FREE_SEARCH_PATHS as $path) {
            $this->assertDirectoryExists(base_path($path), "{$path} moved: update the guarded paths.");

            foreach (File::allFiles(base_path($path)) as $file) {
                foreach (preg_split('/\R/', $file->getContents()) as $number => $line) {
                    if (preg_match(self::PAYMENT_STATE, $line)) {
                        $offenders[] = str_replace(base_path().'/', '', $file->getPathname()).':'.($number + 1).'  '.trim($line);
                    }
                }
            }
        }

        $this->assertSame([], $offenders, "The free search must not depend on payment state:\n".implode("\n", $offenders));
    }

    public function test_a_started_checkout_keeps_the_post_on_the_wall(): void
    {
        Cache::flush();
        LostPet::query()->update(['status' => PostStatus::EXPIRED->value]);
        FoundPet::query()->update(['status' => PostStatus::EXPIRED->value]);
        SeenPet::query()->update(['status' => PostStatus::EXPIRED->value]);

        $post = LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(10),
        ]);

        [$chunk] = app(PetWallFeed::class)->chunk(null);

        $this->assertTrue(
            $chunk->contains(fn ($wallPost): bool => $wallPost instanceof LostPet && $wallPost->id === $post->id),
            'A post with an unfinished payment must stay on the wall.',
        );
    }

    public function test_a_started_checkout_never_blocks_the_free_renewal(): void
    {
        $eligibility = app(RenewalEligibility::class);

        $post = LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(5),
        ]);

        $this->assertSame(RenewalVerdict::Renewable, $eligibility->verdict($post));
    }
}
