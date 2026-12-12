<?php

namespace Tests\Unit;

use App\Utils\WebResultClassifier;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(WebResultClassifier::class)]
class WebResultClassifierTest extends TestCase
{
    public function test_it_classifies_an_instagram_account(): void
    {
        $result = WebResultClassifier::classify('https://www.instagram.com/perdidos_caba/');

        $this->assertSame('instagram', $result['platform']);
        $this->assertSame('@perdidos_caba', $result['account']);
        $this->assertSame('instagram.com', $result['domain']);
    }

    public function test_it_ignores_instagram_post_paths_as_accounts(): void
    {
        $result = WebResultClassifier::classify('https://instagram.com/p/Cabc123/');

        $this->assertSame('instagram', $result['platform']);
        $this->assertNull($result['account']);
    }

    public function test_it_classifies_a_facebook_group(): void
    {
        $result = WebResultClassifier::classify('https://www.facebook.com/groups/123456789/permalink/999');

        $this->assertSame('facebook', $result['platform']);
        $this->assertSame('grupo 123456789', $result['account']);
    }

    public function test_it_classifies_a_facebook_page(): void
    {
        $result = WebResultClassifier::classify('https://facebook.com/MascotasPerdidasBsAs');

        $this->assertSame('facebook', $result['platform']);
        $this->assertSame('MascotasPerdidasBsAs', $result['account']);
    }

    public function test_it_classifies_twitter_and_x(): void
    {
        $this->assertSame('twitter', WebResultClassifier::classify('https://twitter.com/user1')['platform']);
        $this->assertSame('@user2', WebResultClassifier::classify('https://x.com/user2/status/1')['account']);
    }

    public function test_it_classifies_tiktok(): void
    {
        $result = WebResultClassifier::classify('https://www.tiktok.com/@rescatista/video/1');

        $this->assertSame('tiktok', $result['platform']);
        $this->assertSame('@rescatista', $result['account']);
    }

    public function test_it_falls_back_to_web_with_the_domain_as_account(): void
    {
        $result = WebResultClassifier::classify('https://avisos.example.com.ar/mascota/1');

        $this->assertSame('web', $result['platform']);
        $this->assertSame('avisos.example.com.ar', $result['account']);
        $this->assertSame('avisos.example.com.ar', $result['domain']);
    }
}
