<?php

namespace Tests\Feature\Push;

use App\Models\User;
use App\Settings\PushSettings;
use NotificationChannels\WebPush\PushSubscription;
use Spatie\Permission\Models\Permission;

trait PushTestHelpers
{
    protected function configureVapid(): void
    {
        config([
            'webpush.vapid.public_key' => 'BPublicKeyForTests',
            'webpush.vapid.private_key' => 'PrivateKeyForTests',
            'webpush.vapid.subject' => 'mailto:equipo@example.com',
        ]);
    }

    protected function switchPush(bool $enabled, int $hourlyCap = 6): void
    {
        app(PushSettings::class)->fill(['enabled' => $enabled, 'hourlyCap' => $hourlyCap])->save();
    }

    protected function subscribe(User $user, string $suffix = 'device-1'): PushSubscription
    {
        return $user->updatePushSubscription('https://fcm.googleapis.com/fcm/send/'.$suffix, 'p256dh-key', 'auth-token', 'aes128gcm');
    }

    protected function staff(): User
    {
        Permission::findOrCreate('system');

        $user = User::factory()->create();
        $user->givePermissionTo('system');

        return $user;
    }
}
