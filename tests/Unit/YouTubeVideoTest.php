<?php

namespace Tests\Unit;

use App\Utils\YouTube\YouTubeVideo;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(YouTubeVideo::class)]
class YouTubeVideoTest extends TestCase
{
    /**
     * @return array<string, array{0: string}>
     */
    public static function acceptedForms(): array
    {
        return [
            'watch link' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ'],
            'share link' => ['https://youtu.be/dQw4w9WgXcQ'],
            'mobile link' => ['https://m.youtube.com/watch?v=dQw4w9WgXcQ'],
            'shorts link' => ['https://www.youtube.com/shorts/dQw4w9WgXcQ'],
            'embed link' => ['https://www.youtube.com/embed/dQw4w9WgXcQ'],
            'no-cookie embed' => ['https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
            'bare id' => ['dQw4w9WgXcQ'],
            'link with extra params' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&list=PL123&index=2'],
        ];
    }

    #[DataProvider('acceptedForms')]
    public function test_it_reads_the_video_id_from_every_shape_of_link(string $input): void
    {
        $video = YouTubeVideo::tryFrom($input);

        $this->assertNotNull($video, "Failed to parse: {$input}");
        $this->assertSame('dQw4w9WgXcQ', $video->id);
    }

    /**
     * @return array<string, array{0: ?string}>
     */
    public static function rejectedForms(): array
    {
        return [
            'empty' => [''],
            'null' => [null],
            'plain words' => ['mirá este video'],
            'another platform' => ['https://vimeo.com/123456789'],
            'lookalike host' => ['https://youtube.com.evil.test/watch?v=dQw4w9WgXcQ'],
            'youtube channel' => ['https://www.youtube.com/@misionmascota'],
            'truncated id' => ['https://youtu.be/dQw4w9'],
        ];
    }

    #[DataProvider('rejectedForms')]
    public function test_it_rejects_anything_that_is_not_a_playable_video(?string $input): void
    {
        $this->assertNull(YouTubeVideo::tryFrom($input));
    }

    public function test_it_builds_its_own_urls_rather_than_echoing_the_input(): void
    {
        $video = YouTubeVideo::tryFrom('https://youtu.be/dQw4w9WgXcQ?feature=share');

        $this->assertSame('https://www.youtube.com/watch?v=dQw4w9WgXcQ', $video->watchUrl());
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0', $video->embedUrl());
        $this->assertSame('https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg', $video->thumbnailUrl());
    }

    public function test_it_keeps_a_start_offset_from_a_share_link(): void
    {
        $this->assertSame(90, YouTubeVideo::tryFrom('https://youtu.be/dQw4w9WgXcQ?t=90')->startsAt);
        $this->assertSame(90, YouTubeVideo::tryFrom('https://youtu.be/dQw4w9WgXcQ?t=1m30s')->startsAt);
        $this->assertSame(3661, YouTubeVideo::tryFrom('https://youtu.be/dQw4w9WgXcQ?t=1h1m1s')->startsAt);
        $this->assertNull(YouTubeVideo::tryFrom('https://youtu.be/dQw4w9WgXcQ')->startsAt);

        $this->assertSame(
            'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0&start=90',
            YouTubeVideo::tryFrom('https://youtu.be/dQw4w9WgXcQ?t=90')->embedUrl()
        );
    }
}
