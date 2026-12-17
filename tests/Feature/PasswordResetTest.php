<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_does_not_reveal_whether_email_exists(): void
    {
        Notification::fake();

        $user = User::create([
            'full_name' => 'Người Dùng Thử',
            'email'     => 'alice@example.test',
            'password'  => 'OldPass@123',
        ]);

        $resExisting = $this->post(route('password.email'), ['email' => 'alice@example.test']);
        $resMissing  = $this->post(route('password.email'), ['email' => 'missing@example.test']);

        $resExisting->assertRedirect();
        $resMissing->assertRedirect();

        $expectedMsg = 'Nếu email tồn tại trong hệ thống, chúng tôi đã gửi hướng dẫn đặt lại mật khẩu. Vui lòng kiểm tra hộp thư.';
        $this->assertSame($expectedMsg, session('status'));
        $resExisting->assertSessionHas('status', $expectedMsg);
        $resMissing->assertSessionHas('status', $expectedMsg);

        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }

    public function test_reset_password_with_valid_token_updates_password(): void
    {
        $user = User::create([
            'full_name' => 'Người Dùng Thử',
            'email'     => 'alice@example.test',
            'password'  => 'OldPass@123',
        ]);

        $token = Password::broker()->createToken($user);

        $response = $this->post(route('password.update'), [
            'token'                 => $token,
            'email'                 => $user->email,
            'password'              => 'NewPass@123',
            'password_confirmation' => 'NewPass@123',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');
        $this->assertTrue(Hash::check('NewPass@123', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_reset_password_rejects_invalid_token(): void
    {
        $user = User::create([
            'full_name' => 'Người Dùng Thử',
            'email'     => 'alice@example.test',
            'password'  => 'OldPass@123',
        ]);

        Password::broker()->createToken($user);

        $response = $this->from(route('password.reset', ['token' => 'wrong-token']))
            ->post(route('password.update'), [
                'token'                 => 'wrong-token',
                'email'                 => $user->email,
                'password'              => 'NewPass@123',
                'password_confirmation' => 'NewPass@123',
            ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('OldPass@123', $user->fresh()->password));
    }

    public function test_reset_password_rejects_expired_token(): void
    {
        $user = User::create([
            'full_name' => 'Người Dùng Thử',
            'email'     => 'alice@example.test',
            'password'  => 'OldPass@123',
        ]);

        $token = Password::broker()->createToken($user);
        $expireMinutes = (int) config('auth.passwords.users.expire', 60);

        DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->update(['created_at' => now()->subMinutes($expireMinutes + 5)]);

        $response = $this->from(route('password.reset', ['token' => $token]))
            ->post(route('password.update'), [
                'token'                 => $token,
                'email'                 => $user->email,
                'password'              => 'NewPass@123',
                'password_confirmation' => 'NewPass@123',
            ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('OldPass@123', $user->fresh()->password));
    }
}
