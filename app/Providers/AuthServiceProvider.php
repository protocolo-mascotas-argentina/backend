<?php

namespace App\Providers;

// use Illuminate\Support\Facades\Gate;
use App\Models\Conversation;
use App\Models\FoundPet;
use App\Models\Link;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Models\Sponsor;
use App\Models\SponsorContract;
use App\Models\SponsorCreative;
use App\Models\User;
use App\Models\Zone;
use App\Policies\CommentPolicy;
use App\Policies\ConversationPolicy;
use App\Policies\LinkPolicy;
use App\Policies\PetPostPolicy;
use App\Policies\SponsorContractPolicy;
use App\Policies\SponsorCreativePolicy;
use App\Policies\SponsorPolicy;
use App\Policies\ZonePolicy;
use BeyondCode\Comments\Comment;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Comment::class => CommentPolicy::class,
        Conversation::class => ConversationPolicy::class,
        Link::class => LinkPolicy::class,
        LostPet::class => PetPostPolicy::class,
        FoundPet::class => PetPostPolicy::class,
        SeenPet::class => PetPostPolicy::class,
        Sponsor::class => SponsorPolicy::class,
        SponsorContract::class => SponsorContractPolicy::class,
        SponsorCreative::class => SponsorCreativePolicy::class,
        Zone::class => ZonePolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        /*
            Exchange partners hold Sanctum tokens too, but they authenticate
            through AuthenticateExchangePartner; on an auth:sanctum route
            their token must read as a guest instead of breaking the guard.
        */
        Sanctum::authenticateAccessTokensUsing(
            fn (PersonalAccessToken $token, bool $isValid): bool => $isValid && $token->tokenable instanceof User,
        );
    }
}
