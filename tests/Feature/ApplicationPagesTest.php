<?php
namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicationPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_is_available(): void
    {
        $this->get('/')->assertOk()->assertSee('МастерДом');
    }

    public function test_admin_area_is_closed_for_guest(): void
    {
        $this->get('/admin')->assertForbidden();
    }

    public function test_public_information_pages_are_available(): void
    {
        $this->get('/how')->assertOk();
        $this->get('/contacts')->assertOk();
        $this->get('/services')->assertOk();
        $this->get('/executors')->assertOk();
    }
}
