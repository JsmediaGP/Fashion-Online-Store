<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_pages_show_the_asonex_page(): void
    {
        $this->get('/nothing-here')->assertNotFound()->assertSee('We cannot find that page')->assertSee('Go to the shop');
    }

    public function test_forbidden_pages_show_the_asonex_page(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.users.index'))->assertForbidden()->assertSee('You cannot open this page');
    }

    #[TestWith(['419'])]
    #[TestWith(['429'])]
    #[TestWith(['500'])]
    #[TestWith(['503'])]
    public function test_every_error_page_renders(string $code): void
    {
        $this->view("errors.{$code}")->assertSee("Error {$code}")->assertSee('Go to the shop');
    }
}
