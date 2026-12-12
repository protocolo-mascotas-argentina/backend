<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Turns the one-way "casilla privada" into threads. Every message that
     * already exists becomes its own read-only legacy conversation: guest
     * senders cannot be told apart reliably, so nothing is merged.
     */
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 16)->index();
            $table->nullableMorphs('subject');
            $table->foreignId('starter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('staff_last_read_message_id')->nullable();
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('conversation_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('last_read_message_id')->nullable();
            $table->unsignedBigInteger('emailed_message_id')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->unique(['conversation_id', 'user_id']);
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->foreignId('conversation_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->boolean('sent_as_staff')->default(false)->after('user_id');
            $table->json('flags')->nullable()->after('body');
        });

        Schema::create('message_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->text('reason')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['message_id', 'reporter_id']);
        });

        Schema::create('user_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blocker_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('blocked_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['blocker_id', 'blocked_id']);
        });

        $this->backfillLegacyConversations();
    }

    public function down(): void
    {
        Schema::dropIfExists('user_blocks');
        Schema::dropIfExists('message_reports');

        Schema::table('messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('conversation_id');
            $table->dropColumn(['sent_as_staff', 'flags']);
        });

        Schema::dropIfExists('conversation_participants');
        Schema::dropIfExists('conversations');
    }

    private function backfillLegacyConversations(): void
    {
        DB::table('messages')->orderBy('id')->chunkById(500, function ($messages) {
            foreach ($messages as $message) {
                $conversationId = DB::table('conversations')->insertGetId([
                    'kind' => 'legacy',
                    'subject_type' => $message->messageable_type,
                    'subject_id' => $message->messageable_id,
                    'starter_id' => $message->user_id,
                    'last_message_at' => $message->created_at,
                    'staff_last_read_message_id' => $message->read_at !== null ? $message->id : null,
                    'created_at' => $message->created_at,
                    'updated_at' => $message->created_at,
                ]);

                DB::table('messages')->where('id', $message->id)->update(['conversation_id' => $conversationId]);

                $ownerId = $this->postOwnerId($message->messageable_type, (int) $message->messageable_id);

                if ($ownerId !== null) {
                    DB::table('conversation_participants')->insert([
                        'conversation_id' => $conversationId,
                        'user_id' => $ownerId,
                        'last_read_message_id' => $message->read_at !== null ? $message->id : null,
                        'emailed_message_id' => $message->id,
                        'created_at' => $message->created_at,
                        'updated_at' => $message->created_at,
                    ]);
                }
            }
        });
    }

    private function postOwnerId(?string $type, int $id): ?int
    {
        $table = match ($type) {
            'App\\Models\\LostPet' => 'lost_pets',
            'App\\Models\\FoundPet' => 'found_pets',
            'App\\Models\\SeenPet' => 'seen_pets',
            default => null,
        };

        if ($table === null) {
            return null;
        }

        $userId = DB::table($table)->where('id', $id)->value('user_id');

        return $userId !== null && DB::table('users')->where('id', $userId)->exists() ? (int) $userId : null;
    }
};
