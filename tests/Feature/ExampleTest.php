<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /** "/" redirects to the dashboard (the original test wrongly expected a 200). */
    public function test_root_redirects_to_dashboard(): void
    {
        $this->get('/')->assertRedirect('/browse/events');
    }
}
