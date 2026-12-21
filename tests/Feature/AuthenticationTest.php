<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    public function test_auth_pages_render(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/forgot-password')->assertOk();
        $this->get('/admin/login')->assertOk();
    }

    public function test_a_visitor_can_register_and_receives_a_verification_email(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'New Customer',
            'email' => 'new@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'terms' => '1',
        ]);

        $response->assertRedirect();
        $user = User::where('email', 'new@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('secret1234', $user->password), 'The password must be stored hashed.');
        $this->assertNotSame('secret1234', $user->password);
        $this->assertFalse($user->isStaffMember(), 'A registration never creates an admin user.');
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registration_validates_input(): void
    {
        $this->customer(['email' => 'taken@example.com']);

        $this->post('/register', [
            'name' => '', 'email' => 'taken@example.com', 'password' => 'short', 'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['name', 'email', 'password', 'terms']);

        $this->assertGuest();
    }

    public function test_a_customer_can_log_in_and_out(): void
    {
        $user = $this->customer(['email' => 'dara@example.com']);

        $this->post('/login', ['email' => 'dara@example.com', 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_login_fails_with_a_wrong_password(): void
    {
        $this->customer(['email' => 'dara@example.com']);

        $this->from('/login')->post('/login', ['email' => 'dara@example.com', 'password' => 'wrong-password'])
            ->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_deactivated_account_cannot_log_in(): void
    {
        User::factory()->inactive()->create(['email' => 'blocked@example.com']);

        $this->post('/login', ['email' => 'blocked@example.com', 'password' => 'password'])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $this->customer(['email' => 'dara@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'dara@example.com', 'password' => 'wrong-password']);
        }

        $response = $this->post('/login', ['email' => 'dara@example.com', 'password' => 'password']);

        $this->assertGuest();
        $this->assertTrue($response->isRedirect() || $response->status() === 429);
    }

    public function test_a_password_reset_link_can_be_requested_and_used(): void
    {
        Notification::fake();
        $user = $this->customer(['email' => 'dara@example.com']);

        $this->post('/forgot-password', ['email' => 'dara@example.com'])->assertSessionHasNoErrors();

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $this->get('/reset-password/'.$notification->token.'?email='.urlencode($user->email))->assertOk();

            $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'brand-new-pass1',
                'password_confirmation' => 'brand-new-pass1',
            ])->assertSessionHasNoErrors()->assertRedirect();

            return true;
        });

        $this->assertTrue(Hash::check('brand-new-pass1', $user->fresh()->password));
    }

    public function test_the_reset_form_does_not_reveal_whether_an_email_exists(): void
    {
        $known = $this->post('/forgot-password', ['email' => $this->customer()->email]);
        $unknown = $this->post('/forgot-password', ['email' => 'nobody@example.com']);

        $known->assertSessionHasNoErrors();
        $unknown->assertSessionHasNoErrors();
        $this->assertSame(session('status'), $unknown->getSession()->get('status'));
    }

    public function test_an_email_address_can_be_verified_with_the_signed_link(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

        $this->actingAs($user)->get($url)->assertRedirect();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_a_tampered_verification_link_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1('other@example.com')]);

        $this->actingAs($user)->get($url)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_guests_are_redirected_from_the_account_area(): void
    {
        $this->get('/account')->assertRedirect('/login');
        $this->get('/account/orders')->assertRedirect('/login');
        $this->get('/checkout')->assertRedirect('/login');
    }

    public function test_a_staff_member_signs_in_through_the_admin_login(): void
    {
        $admin = $this->staff('admin', ['email' => 'admin@example.com']);

        $this->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'password'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_a_customer_cannot_sign_in_through_the_admin_login(): void
    {
        $this->customer(['email' => 'dara@example.com']);

        $this->post('/admin/login', ['email' => 'dara@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
