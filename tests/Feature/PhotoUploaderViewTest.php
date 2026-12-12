<?php

namespace Tests\Feature;

use App\Http\Controllers\CredentialController;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * The staged photo uploader is shared by the lost, found and IDM forms, so the
 * IDM form stands in for all three here.
 */
#[CoversClass(CredentialController::class)]
class PhotoUploaderViewTest extends TestCase
{
    use DatabaseTransactions;

    private function render(): string
    {
        return $this->actingAs(User::factory()->create())
            ->get(route('credential-dogs.create'))
            ->assertOk()
            ->getContent();
    }

    public function test_uploader_receives_the_configured_size_limits(): void
    {
        $html = $this->render();

        $maxSizeMb = (int) config('biz.form_photos.max_size_mb');
        $optimizeOverMb = (int) config('biz.form_photos.optimize_over_mb');

        $this->assertStringContainsString('maxSizeMb: '.$maxSizeMb, $html);
        $this->assertStringContainsString('optimizeOverMb: '.$optimizeOverMb, $html);
        $this->assertStringContainsString('hasta '.$maxSizeMb.'MB cada una', $html);
    }

    public function test_oversize_photos_are_announced_with_a_dialog(): void
    {
        $html = $this->render();

        $this->assertStringContainsString('La foto es demasiado pesada', $html);
        $this->assertStringContainsString('window.Swal.fire', $html);
    }

    public function test_heavy_photos_are_downscaled_before_they_are_sent(): void
    {
        $html = $this->render();

        $this->assertStringContainsString('window.optimizeImageFile(file, {', $html);
        $this->assertStringContainsString('optimizeOverBytes: this.optimizeOverMb * 1024 * 1024', $html);
    }

    public function test_progress_never_rewinds(): void
    {
        $html = $this->render();

        $this->assertStringContainsString('Math.max(t.progress, percent)', $html);
        $this->assertStringNotContainsString('startSyntheticProgress', $html);
    }
}
