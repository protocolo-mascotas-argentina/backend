<?php

namespace Tests\Unit\Services;

use App\Services\Links\LinkSafetyService;
use App\Utils\Enums\LinkPlatform;
use App\Utils\Enums\LinkStatus;
use App\Utils\Enums\LinkVisibility;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(LinkSafetyService::class)]
class LinkSafetyServiceTest extends TestCase
{
    private LinkSafetyService $safety;

    protected function setUp(): void
    {
        parent::setUp();
        $this->safety = new LinkSafetyService;
    }

    public function test_it_adds_a_scheme_and_lowercases_the_host(): void
    {
        $this->assertSame(
            'https://www.facebook.com/Grupo/posts/123',
            $this->safety->normalize('WWW.Facebook.com/Grupo/posts/123')
        );
    }

    public function test_it_keeps_query_and_fragment(): void
    {
        $this->assertSame(
            'https://instagram.com/p/abc?utm=1#foto',
            $this->safety->normalize('https://instagram.com/p/abc?utm=1#foto')
        );
    }

    public function test_it_rejects_non_http_schemes(): void
    {
        $this->assertNull($this->safety->normalize('javascript:alert(1)'));
        $this->assertNull($this->safety->normalize('data:text/html;base64,PHNjcmlwdD4='));
        $this->assertNull($this->safety->normalize('ftp://files.example.com/x'));
    }

    public function test_it_rejects_urls_that_disguise_the_real_host_with_credentials(): void
    {
        $this->assertNull($this->safety->normalize('https://facebook.com@evil.example/aviso'));
    }

    public function test_it_rejects_junk(): void
    {
        $this->assertNull($this->safety->normalize(''));
        $this->assertNull($this->safety->normalize('no-es-una-url'));
        $this->assertNull($this->safety->normalize('https://localhost/aviso'));
        $this->assertNull($this->safety->normalize('https://example.com:8080/aviso'));
    }

    public function test_it_rejects_urls_over_the_length_cap(): void
    {
        $this->assertNull($this->safety->normalize('https://facebook.com/'.str_repeat('a', 600)));
    }

    public function test_allowlist_matches_subdomains_but_not_lookalikes(): void
    {
        $this->assertTrue($this->safety->isAllowed('https://m.facebook.com/groups/1'));
        $this->assertTrue($this->safety->isAllowed('https://facebook.com/groups/1'));
        $this->assertFalse($this->safety->isAllowed('https://facebook.com.evil.example/groups/1'));
        $this->assertFalse($this->safety->isAllowed('https://mifacebook.com/groups/1'));
    }

    public function test_url_shorteners_are_blocked(): void
    {
        $this->assertTrue($this->safety->isBlocked('https://bit.ly/abc'));
        $this->assertFalse($this->safety->isAllowed('https://bit.ly/abc'));

        $verdict = $this->safety->evaluate('https://bit.ly/abc');
        $this->assertSame(LinkStatus::UNSAFE, $verdict['status']);
        $this->assertSame(LinkVisibility::VISIBILITY_PRIVATE, $verdict['visibility']);
    }

    public function test_allowlisted_urls_are_published_and_unknown_ones_wait_for_review(): void
    {
        $allowed = $this->safety->evaluate('https://www.instagram.com/p/abc');
        $this->assertSame(LinkStatus::SAFE, $allowed['status']);
        $this->assertSame(LinkVisibility::VISIBILITY_PUBLIC, $allowed['visibility']);

        $unknown = $this->safety->evaluate('https://diario-local.example/nota');
        $this->assertSame(LinkStatus::UNVERIFIED, $unknown['status']);
        $this->assertSame(LinkVisibility::VISIBILITY_PRIVATE, $unknown['visibility']);
    }

    public function test_it_classifies_the_destination_platform(): void
    {
        $this->assertSame(LinkPlatform::FACEBOOK, $this->safety->classify('https://m.facebook.com/x'));
        $this->assertSame(LinkPlatform::INSTAGRAM, $this->safety->classify('https://instagram.com/x'));
        $this->assertSame(LinkPlatform::TWITTER, $this->safety->classify('https://x.com/x'));
        $this->assertSame(LinkPlatform::WEB, $this->safety->classify('https://diario-local.example/nota'));
    }

    public function test_links_to_the_configured_own_hosts_count_as_the_site_itself(): void
    {
        config(['biz.own_hosts' => ['refugio.example', 'refugio.example.ar']]);

        $this->assertSame(LinkPlatform::OWN_SITE, $this->safety->classify('https://refugio.example/mascota/1'));
        $this->assertSame(LinkPlatform::OWN_SITE, $this->safety->classify('https://www.refugio.example.ar/perdidos'));
        $this->assertSame(LinkPlatform::WEB, $this->safety->classify('https://misionmascota.org/perdidos'));
    }

    public function test_display_host_strips_www(): void
    {
        $this->assertSame('facebook.com', $this->safety->displayHost('https://www.facebook.com/x'));
    }
}
