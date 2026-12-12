<?php

namespace Tests\Feature\MobileApp;

use App\Models\User;
use App\Services\MobileApp\MobileAppLink;
use App\View\Components\MobileApp\NavLink;
use App\View\Components\MobileApp\ReturnBar;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Js;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[CoversClass(MobileAppLink::class)]
#[CoversClass(ReturnBar::class)]
#[CoversClass(NavLink::class)]
class MobileAppLinkTest extends TestCase
{
    use DatabaseTransactions;

    private const string APP = 'https://app.example.test';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.mobile_app.url' => self::APP]);
    }

    public function test_app_url_comes_from_config(): void
    {
        $this->assertSame(self::APP.'/', app(MobileAppLink::class)->url());
    }

    public function test_a_request_from_the_app_returns_to_the_screen_it_left(): void
    {
        $request = Request::create('/', 'GET', ['from' => 'app', 'return' => self::APP.'/#/case/01ABC']);

        $this->assertSame(self::APP.'/#/case/01ABC', app(MobileAppLink::class)->returnUrlFrom($request));
    }

    public function test_a_request_from_the_app_without_return_goes_back_to_the_app_root(): void
    {
        $request = Request::create('/', 'GET', ['from' => 'app']);

        $this->assertSame(self::APP.'/', app(MobileAppLink::class)->returnUrlFrom($request));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function foreignReturnUrls(): array
    {
        return [
            'other host' => ['https://evil.example/phish'],
            'lookalike suffix' => ['https://app.example.test.evil.example/'],
            'plain http' => ['http://app.example.test/'],
            'credentials trick' => ['https://app.example.test@evil.example/'],
            'other port' => ['https://app.example.test:8443/'],
            'javascript' => ['javascript:alert(1)'],
            'protocol relative' => ['//evil.example/'],
            'relative path' => ['/admin'],
        ];
    }

    #[DataProvider('foreignReturnUrls')]
    public function test_a_return_url_outside_the_app_falls_back_to_the_app_root(string $return): void
    {
        $request = Request::create('/', 'GET', ['from' => 'app', 'return' => $return]);

        $this->assertSame(self::APP.'/', app(MobileAppLink::class)->returnUrlFrom($request));
    }

    public function test_an_app_referer_counts_as_coming_from_the_app(): void
    {
        $request = Request::create('/', 'GET', server: ['HTTP_REFERER' => self::APP.'/']);

        $this->assertSame(self::APP.'/', app(MobileAppLink::class)->returnUrlFrom($request));
    }

    public function test_other_visitors_are_not_treated_as_coming_from_the_app(): void
    {
        $links = app(MobileAppLink::class);

        $this->assertNull($links->returnUrlFrom(Request::create('/')));
        $this->assertNull($links->returnUrlFrom(Request::create('/', 'GET', ['return' => self::APP.'/'])));
        $this->assertNull($links->returnUrlFrom(Request::create('/', 'GET', server: ['HTTP_REFERER' => 'https://www.google.com/'])));
    }

    public function test_the_return_bar_remembers_the_way_back_for_the_tab(): void
    {
        $response = $this->get(route('home', ['from' => 'app', 'return' => self::APP.'/#/case/01ABC']));

        $response->assertOk();
        $response->assertSee('data-mobile-app-return-bar', false);
        $response->assertSee('Volver a la app');
        $response->assertSee("sessionStorage.setItem('mm_app_return', captured)", false);
        $response->assertSee((string) Js::from(self::APP.'/#/case/01ABC'), false);
    }

    public function test_the_return_bar_never_carries_a_foreign_url(): void
    {
        $response = $this->get(route('home', ['from' => 'app', 'return' => 'https://evil.example/phish']));

        $response->assertOk();
        $response->assertDontSee('evil.example', false);
    }

    public function test_the_landing_nav_carries_the_phone_icon(): void
    {
        $response = $this->get(route('home.full'));

        $response->assertOk();
        $navbar = str($response->getContent())->before('id="mobile-menu"');
        $this->assertStringContainsString('data-mobile-app-nav-link', $navbar);
        $this->assertStringContainsString('aria-label="Abrir la app"', $navbar);
        $this->assertStringContainsString('href="'.self::APP.'/"', $navbar);
    }

    public function test_the_landing_more_menu_no_longer_lists_press(): void
    {
        $response = $this->get(route('home.full'));

        $navbar = str($response->getContent())->before('<footer');
        $this->assertStringNotContainsString(route('press'), $navbar);
    }

    public function test_the_dashboard_topbar_carries_the_phone_icon_and_return_bar(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('data-mobile-app-nav-link', false);
        $response->assertSee('data-mobile-app-return-bar', false);
    }
}
