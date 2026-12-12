<?php

namespace App\Console\Commands\Dev;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetPostMember;
use App\Models\PostVelita;
use App\Models\User;
use App\Settings\VelitaSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Local-only playground for velitas: switches them on and creates a handful of
 * posts in every state worth looking at. Running it again replaces the demo
 * posts it made before.
 */
class VelitasDemo extends Command
{
    private const TOKEN_PREFIX = 'VELITADEMO-';

    protected $signature = 'app:dev-velitas-demo {--user= : Email of the account that will run the demo posts}';

    protected $description = 'Create demo posts with velitas in every state (local only)';

    public function handle(VelitaSettings $settings): int
    {
        if (! app()->environment('local')) {
            $this->error('Solo corre en local.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', (string) $this->option('user'))->first();

        if (! $user instanceof User) {
            $this->error('Pasá --user= con el email de una cuenta existente.');

            return self::FAILURE;
        }

        $this->removePreviousDemo();

        $settings->enabled = true;
        $settings->save();

        $helper = User::query()->where('email', 'velitas-demo@example.com')->first()
            ?? User::factory()->create(['name' => 'Co-gestora Demo', 'email' => 'velitas-demo@example.com']);
        $stranger = User::query()->where('email', 'velitas-otra-familia@example.com')->first()
            ?? User::factory()->create(['name' => 'Otra Familia', 'email' => 'velitas-otra-familia@example.com']);

        $toby = $this->post(LostPet::class, $user, 'Toby', ['expires_at' => now()->addDays(5)]);

        $luna = $this->post(LostPet::class, $user, 'Luna');
        $this->joinFamily($luna, $helper);
        $this->velita($luna, $user, hoursAgo: 30);
        $this->velita($luna, $helper, hoursAgo: 3);

        $milo = $this->post(FoundPet::class, $stranger, 'Milo');
        foreach ([2, 9, 16, 23, 40] as $hoursAgo) {
            $this->velita($milo, $stranger, hoursAgo: $hoursAgo);
        }

        $rocco = $this->post(LostPet::class, $user, 'Rocco');
        $this->velita($rocco, $user, hoursAgo: 49);

        $nina = $this->post(LostPet::class, $user, 'Nina', [
            'status' => PostStatus::EXPIRED->value,
            'expires_at' => now()->subDay(),
        ]);

        $this->table(['Caso', 'MMN', 'Qué probar', 'URL'], [
            ['Toby', $toby->petable_id, 'Sin velitas, vence en 5 días: encender una la renueva', route('pet.profile', $toby->petable_id)],
            ['Luna', $luna->petable_id, '2 encendidas (vos y una co-gestora); podés sumar otra', route('pet.profile', $luna->petable_id)],
            ['Milo', $milo->petable_id, 'Encontrado de otra familia con 5: vista pública y "+2" en el muro', route('pet.profile', $milo->petable_id)],
            ['Rocco', $rocco->petable_id, 'Se apagó hace 1 h: corré app:notify-dark-velitas y mirá la campanita', route('pet.profile', $rocco->petable_id)],
            ['Nina', $nina->petable_id, 'Venció ayer: encender una velita la reactiva', route('pet.profile', $nina->petable_id)],
        ]);

        $this->info('Velitas encendidas. Muro: '.route('home').' · Panel: '.route('dashboard').' · Ajustes: '.route('admin.velitas.index'));

        return self::SUCCESS;
    }

    /**
     * @param  class-string<LostPet|FoundPet>  $model
     * @param  array<string, mixed>  $attributes
     */
    private function post(string $model, User $owner, string $name, array $attributes = []): LostPet|FoundPet
    {
        $pet = Pet::factory()->create(['name' => $name]);

        return $model::factory()->create(array_merge([
            'token' => self::TOKEN_PREFIX.Str::upper(Str::random(8)),
            'pet_name' => $name,
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            'user_id' => $owner->id,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(30),
            'bumped_at' => now(),
        ], $attributes));
    }

    private function joinFamily(LostPet|FoundPet $post, User $member): void
    {
        PetPostMember::factory()->create([
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->id,
            'user_id' => $member->id,
        ]);
    }

    private function velita(LostPet|FoundPet $post, User $user, int $hoursAgo): void
    {
        $litAt = now()->subHours($hoursAgo);

        PostVelita::query()->create([
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->id,
            'user_id' => $user->id,
            'lit_at' => $litAt,
            'burns_out_at' => $litAt->copy()->addHours(app(VelitaSettings::class)->burnHours),
        ]);
    }

    private function removePreviousDemo(): void
    {
        foreach ([LostPet::class, FoundPet::class] as $model) {
            $model::query()->where('token', 'like', self::TOKEN_PREFIX.'%')->get()->each(function (LostPet|FoundPet $post): void {
                PostVelita::query()->forPost($post)->delete();
                PetPostMember::query()->where('post_type', $post->getMorphClass())->where('post_id', $post->id)->forceDelete();
                $pet = $post->petable;
                $post->forceDelete();
                $pet?->forceDelete();
            });
        }
    }
}
