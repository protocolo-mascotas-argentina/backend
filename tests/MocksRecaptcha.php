<?php

namespace Tests;

use Anhskohbo\NoCaptcha\NoCaptcha;
use Mockery;

trait MocksRecaptcha
{
    /**
     * Swap the reCAPTCHA verifier for one that always returns the given result,
     * so tests never hit Google. Rendering (display/renderJs) proxies through
     * to the real instance untouched.
     *
     * Built from config rather than from the container, so a test can call this
     * again to flip the answer without wrapping a mock in another mock.
     */
    protected function fakeRecaptcha(bool $passes = true): void
    {
        $captcha = Mockery::mock(new NoCaptcha(
            config('captcha.secret'),
            config('captcha.sitekey'),
            config('captcha.options', [])
        ));

        $captcha->shouldReceive('verifyResponse')->andReturn($passes);

        $this->app->instance('captcha', $captcha);
    }
}
