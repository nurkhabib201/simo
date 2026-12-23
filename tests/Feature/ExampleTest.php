<?php
namespace Tests\Feature;
use Tests\TestCase;
class ExampleTest extends TestCase {
    public function test_root_mengarahkan_ke_dashboard_atau_login(): void {
        $this->get('/')->assertRedirect('/dashboard');
    }
}
