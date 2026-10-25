<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function statefulHeaders(): array
    {
        return [
            'Origin' => 'http://localhost:5173',
            'Referer' => 'http://localhost:5173/',
        ];
    }

    public function test_a_user_can_log_in_with_valid_credentials(): void
    {
        $user = User::factory()->create(['email' => 'user@example.com']);

        $response = $this->withHeaders($this->statefulHeaders())->postJson('/api/login', [
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.email', 'user@example.com')
            ->assertJsonPath('user.role', 'operator');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_rejects_wrong_credentials_in_arabic(): void
    {
        User::factory()->create(['email' => 'user@example.com']);

        $response = $this->withHeaders($this->statefulHeaders())->postJson('/api/login', [
            'email' => 'user@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email'])
            ->assertJsonPath('message', 'بيانات الدخول غير صحيحة.');
    }

    public function test_login_rejects_inactive_accounts(): void
    {
        User::factory()->create([
            'email' => 'inactive@example.com',
            'is_active' => false,
        ]);

        $response = $this->withHeaders($this->statefulHeaders())->postJson('/api/login', [
            'email' => 'inactive@example.com',
            'password' => 'password',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('message', 'حسابك غير مفعّل، تواصل مع مدير النظام.');
    }

    public function test_a_user_can_log_out(): void
    {
        User::factory()->create(['email' => 'user@example.com']);

        $this->withHeaders($this->statefulHeaders())
            ->postJson('/api/login', [
                'email' => 'user@example.com',
                'password' => 'password',
            ])
            ->assertOk();

        $this->withHeaders($this->statefulHeaders())
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'تم تسجيل الخروج بنجاح.');

        $this->assertTrue(auth()->guard('web')->guest());
    }

    public function test_the_current_user_endpoint_requires_authentication(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }
}
