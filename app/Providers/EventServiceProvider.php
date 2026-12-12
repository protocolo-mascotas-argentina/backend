<?php

namespace App\Providers;

use App\Events\AdCreated;
use App\Events\CancelVoted;
use App\Events\FormSubmitted;
use App\Events\FoundPetCareFlagChanged;
use App\Events\FoundPostActivated;
use App\Events\LostPostActivated;
use App\Events\MessageReported;
use App\Events\NewCommentCreated;
use App\Events\NewComparisonCommentCreated;
use App\Events\NewMessage;
use App\Events\PetAdopted;
use App\Events\PetBroadcastReady;
use App\Events\PetDeceased;
use App\Events\PetMatchDetected;
use App\Events\PetReunited;
use App\Events\PetSightingMatchDetected;
use App\Events\PetSupportAdded;
use App\Events\PostCheckinAnswered;
use App\Events\PostDesisted;
use App\Events\PosterGenerated;
use App\Events\PostRenewed;
use App\Events\ReunitedPetSubmitted;
use App\Events\Voted;
use App\Listeners\ActivateLocalNetworkMembershipsOnVerification;
use App\Listeners\BellPostCompletion;
use App\Listeners\BlockSuppressedRecipients;
use App\Listeners\BroadcastCommentToChannel;
use App\Listeners\BroadcastPetToChannel;
use App\Listeners\BroadcastReunionToChannel;
use App\Listeners\BroadcastSupportToChannel;
use App\Listeners\ClaimQuickPostDraft;
use App\Listeners\ClaimQuickSightingOnLogin;
use App\Listeners\CloseComparisons;
use App\Listeners\CloseMatchCases;
use App\Listeners\CommentReunionOnInstagram;
use App\Listeners\EmailInboxRecipients;
use App\Listeners\EmailOwnerOfSightingMatch;
use App\Listeners\EmailPostOwnerOfComment;
use App\Listeners\ForgetPushSubscriptionOnLogout;
use App\Listeners\LightVelitaOnCheckin;
use App\Listeners\LinkUserPetPostsOnVerification;
use App\Listeners\LogScheduledTaskTiming;
use App\Listeners\NotifyAdCreated;
use App\Listeners\NotifyCareFlagChanged;
use App\Listeners\NotifyCheckinAnswer;
use App\Listeners\NotifyCheckinAnswerInApp;
use App\Listeners\NotifyGatheringsOfClosure;
use App\Listeners\NotifyGatheringsOfRenewal;
use App\Listeners\NotifyMatchDetected;
use App\Listeners\NotifyModeratorsOfMessageReport;
use App\Listeners\NotifyModeratorsOfPendingReunion;
use App\Listeners\NotifyNewComment;
use App\Listeners\NotifyNewComparisonComment;
use App\Listeners\NotifyNewFormSubmission;
use App\Listeners\NotifyNewMessageLeft;
use App\Listeners\NotifyPosterGenerated;
use App\Listeners\NotifyReunion;
use App\Listeners\NotifyReunitedPetSubmission;
use App\Listeners\NotifySightingMatchDetected;
use App\Listeners\NotifyUserOfComment;
use App\Listeners\NotifyUserOfMatch;
use App\Listeners\NotifyUserOfPostRenewal;
use App\Listeners\NotifyUserOfReunion;
use App\Listeners\NotifyUserOfSightingMatch;
use App\Listeners\NotifyUserRegistration;
use App\Listeners\NudgeStaffAboutSightingReunion;
use App\Listeners\PushInboxRecipients;
use App\Listeners\QueuePhotoSimilarityOnSupport;
use App\Listeners\RecordFormFunnelSubmission;
use App\Listeners\RecordPushReports;
use App\Listeners\RefreshReputationOnActivity;
use App\Listeners\RefreshVotesBalance;
use App\Listeners\ReleaseUnverifiedPosts;
use App\Listeners\RenewPost;
use App\Listeners\ResumeQuickPostOnVerification;
use App\Listeners\ResumeQuickSightingOnVerification;
use App\Listeners\ScanComparisonsOnPostActivated;
use App\Listeners\ScanSightingsOnLostPostActivated;
use App\Listeners\SendFoundPetOnboardingEmail;
use App\Listeners\SendLostPetOnboardingEmail;
use App\Listeners\SendWelcomeEmail;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Services\MatchingShowcase\ShowcaseGuard;
use App\Services\Queue\JobRunRecorder;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskSkipped;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Queue\Events\JobAttempted;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            NotifyUserRegistration::class,
            SendWelcomeEmail::class,
        ],

        NewMessage::class => [
            NotifyNewMessageLeft::class,
            EmailInboxRecipients::class,
            PushInboxRecipients::class,
        ],

        Logout::class => [
            ForgetPushSubscriptionOnLogout::class,
        ],

        NotificationSent::class => [
            RecordPushReports::class,
        ],

        MessageReported::class => [
            NotifyModeratorsOfMessageReport::class,
        ],

        PostRenewed::class => [
            RenewPost::class,
            NotifyUserOfPostRenewal::class,
            NotifyGatheringsOfRenewal::class,
        ],

        FormSubmitted::class => [
            NotifyNewFormSubmission::class,
            RecordFormFunnelSubmission::class,
        ],

        LostPostActivated::class => [
            SendLostPetOnboardingEmail::class,
            ScanSightingsOnLostPostActivated::class,
            ScanComparisonsOnPostActivated::class,
        ],

        FoundPostActivated::class => [
            SendFoundPetOnboardingEmail::class,
            ScanComparisonsOnPostActivated::class,
        ],

        PosterGenerated::class => [
            NotifyPosterGenerated::class,
        ],

        AdCreated::class => [
            NotifyAdCreated::class,
        ],

        NewCommentCreated::class => [
            NotifyNewComment::class,
            NotifyUserOfComment::class,
            EmailPostOwnerOfComment::class,
            BroadcastCommentToChannel::class,
        ],

        NewComparisonCommentCreated::class => [
            NotifyNewComparisonComment::class,
        ],

        PetBroadcastReady::class => [
            BroadcastPetToChannel::class,
            BellPostCompletion::class,
        ],

        PetSupportAdded::class => [
            BroadcastSupportToChannel::class,
            QueuePhotoSimilarityOnSupport::class,
        ],

        PetReunited::class => [
            NotifyReunion::class,
            NotifyUserOfReunion::class,
            BroadcastReunionToChannel::class,
            CloseMatchCases::class,
            CloseComparisons::class,
            CommentReunionOnInstagram::class,
            NudgeStaffAboutSightingReunion::class,
            NotifyGatheringsOfClosure::class,
        ],

        ReunitedPetSubmitted::class => [
            NotifyReunitedPetSubmission::class,
            NotifyModeratorsOfPendingReunion::class,
            RefreshReputationOnActivity::class,
        ],

        PostCheckinAnswered::class => [
            NotifyCheckinAnswer::class,
            NotifyCheckinAnswerInApp::class,
            LightVelitaOnCheckin::class,
        ],

        FoundPetCareFlagChanged::class => [
            NotifyCareFlagChanged::class,
        ],

        PetMatchDetected::class => [
            NotifyMatchDetected::class,
            NotifyUserOfMatch::class,
        ],

        PetSightingMatchDetected::class => [
            NotifySightingMatchDetected::class,
            NotifyUserOfSightingMatch::class,
            EmailOwnerOfSightingMatch::class,
        ],

        PetDeceased::class => [
            CloseMatchCases::class,
            CloseComparisons::class,
            NotifyGatheringsOfClosure::class,
        ],

        PostDesisted::class => [
            CloseMatchCases::class,
            CloseComparisons::class,
            NotifyGatheringsOfClosure::class,
        ],

        PetAdopted::class => [
            CloseMatchCases::class,
            CloseComparisons::class,
            NotifyGatheringsOfClosure::class,
        ],

        Verified::class => [
            LinkUserPetPostsOnVerification::class,
            ActivateLocalNetworkMembershipsOnVerification::class,
            ResumeQuickPostOnVerification::class,
            ResumeQuickSightingOnVerification::class,
            ReleaseUnverifiedPosts::class,
        ],

        Login::class => [
            ClaimQuickPostDraft::class,
            ClaimQuickSightingOnLogin::class,
        ],

        Voted::class => [
            RefreshVotesBalance::class,
        ],

        CancelVoted::class => [
            RefreshVotesBalance::class,
        ],

        MessageSending::class => [
            BlockSuppressedRecipients::class,
        ],

        ScheduledTaskStarting::class => [
            LogScheduledTaskTiming::class,
        ],

        ScheduledTaskFinished::class => [
            LogScheduledTaskTiming::class,
        ],

        ScheduledTaskSkipped::class => [
            LogScheduledTaskTiming::class,
        ],

        ScheduledTaskFailed::class => [
            LogScheduledTaskTiming::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        Event::listen(JobProcessing::class, [JobRunRecorder::class, 'started']);
        Event::listen(JobAttempted::class, [JobRunRecorder::class, 'attempted']);
        Event::listen(JobFailed::class, [JobRunRecorder::class, 'failed']);

        Media::updated(fn (Media $media) => app(ShowcaseGuard::class)->mediaChanged($media));
        Media::deleted(fn (Media $media) => app(ShowcaseGuard::class)->mediaRemoved($media));
        LostPet::updated(fn (LostPet $lostPet) => app(ShowcaseGuard::class)->postStatusChanged($lostPet));

        foreach ([LostPet::class, FoundPet::class, SeenPet::class] as $postClass) {
            $postClass::deleted(fn (LostPet|FoundPet|SeenPet $post) => app(ShowcaseGuard::class)->postRemoved($post));
        }
    }

    /**
     * The verification link travels inside WelcomeEmail, so the framework's own
     * VerifyEmail listener must not be auto-registered on top of it.
     */
    protected function configureEmailVerification(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
