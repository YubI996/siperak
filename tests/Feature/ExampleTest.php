<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     *
     * @return void
     */
    public function test_root_sends_guest_to_login()
    {
        $this->get('/')->assertRedirect(route('home2'));
        $this->get(route('home2'))->assertRedirect(route('login'));
    }
}
