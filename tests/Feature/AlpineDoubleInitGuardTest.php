<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

/**
 * Alpine 3 calls a component's init() on its own. Calling it again from
 * x-init runs it twice: staged photos showed up duplicated, listeners and
 * timers were registered twice.
 */
#[CoversNothing]
class AlpineDoubleInitGuardTest extends TestCase
{
    public function test_no_view_calls_init_from_x_init(): void
    {
        $offenders = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            if (preg_match('/x-init="\s*init\(\)\s*"/', $file->getContents())) {
                $offenders[] = str_replace(base_path().'/', '', $file->getPathname());
            }
        }

        $this->assertSame([], $offenders, "Alpine already calls init(); drop x-init=\"init()\" from:\n".implode("\n", $offenders));
    }
}
