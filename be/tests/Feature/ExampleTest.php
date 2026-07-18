<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_beranda_mengarahkan_ke_modul_penduduk(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/penduduk');
    }
}
