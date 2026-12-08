<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MemberPasswordChangeSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'Better-pass-42';

    private function change(User $user, array $overrides = [])
    {
        return $this->actingAs($user)->put(route('account.password.update'), $overrides + [
            'current_password' => 'password',
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ]);
    }

    public function test_guests_cannot_change_a_password(): void
    {
        $user = User::factory()->create();
        $hash = $user->password;

        $this->put(route('account.password.update'), [
            'current_password' => 'password', 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD,
        ])->assertRedirect(route('login'));

        $this->assertSame($hash, $user->fresh()->password);
    }

    public function test_password_is_stored_hashed_and_old_password_stops_working(): void
    {
        $user = User::factory()->create(['email' => 'member@example.com']);

        $this->change($user)->assertRedirect()->assertSessionHas('success')->assertSessionHasNoErrors();

        $stored = $user->fresh()->password;
        $this->assertNotSame(self::NEW_PASSWORD, $stored);
        $this->assertStringStartsWith('$2y$', $stored);
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $stored));
        $this->assertSame(0, DB::table('users')->where('password', self::NEW_PASSWORD)->count());

        auth()->logout();
        $this->post(route('member.login.store'), ['email' => 'member@example.com', 'password' => 'password'])
            ->assertSessionHasErrors();
        $this->assertGuest();

        $this->post(route('member.login.store'), ['email' => 'member@example.com', 'password' => self::NEW_PASSWORD])
            ->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_other_members_passwords_are_unchanged(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $otherHash = $other->password;

        $this->change($user)->assertSessionHas('success');

        $this->assertSame($otherHash, $other->fresh()->password);
        $this->assertTrue(Hash::check('password', $other->fresh()->password));
    }

    public function test_a_wrong_current_password_changes_nothing_and_echoes_no_password(): void
    {
        $user = User::factory()->create();
        $hash = $user->password;

        $response = $this->change($user, ['current_password' => 'wrong-guess-1']);

        $response->assertSessionHasErrors('current_password');
        $this->assertSame($hash, $user->fresh()->password);
        $this->assertStringNotContainsString('wrong-guess-1', json_encode(session()->all()));
        $this->assertStringNotContainsString(self::NEW_PASSWORD, json_encode(session()->all()));
    }

    /** @return array<string, array{0: string}> */
    public static function weakPasswords(): array
    {
        return ['short' => ['abc123'], 'letters only' => ['onlyletters'], 'numbers only' => ['123456789']];
    }

    #[DataProvider('weakPasswords')]
    public function test_weak_passwords_follow_the_registration_policy(string $weak): void
    {
        $user = User::factory()->create();
        $hash = $user->password;

        $this->change($user, ['password' => $weak, 'password_confirmation' => $weak])->assertSessionHasErrors('password');

        $this->assertSame($hash, $user->fresh()->password);
    }

    public function test_confirmation_mismatch_and_reusing_the_current_password_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->change($user, ['password_confirmation' => 'Different-pass-1'])->assertSessionHasErrors('password');
        $this->change($user, ['password' => 'password', 'password_confirmation' => 'password'])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_remember_token_is_rotated(): void
    {
        $user = User::factory()->create(['remember_token' => 'old-remember-token']);

        $this->change($user);

        $this->assertNotSame('old-remember-token', $user->fresh()->remember_token);
    }

    public function test_other_sessions_are_revoked_with_the_database_session_driver(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        $other = User::factory()->create();
        $row = fn (string $id, int $userId) => DB::table('sessions')->insert([
            'id' => $id, 'user_id' => $userId, 'ip_address' => '127.0.0.1', 'user_agent' => 'test',
            'payload' => '', 'last_activity' => time(),
        ]);
        $row('phone-session', $user->id);
        $row('laptop-session', $user->id);
        $row('other-members-session', $other->id);

        $this->change($user)->assertSessionHas('success');

        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->whereIn('id', ['phone-session', 'laptop-session'])->count());
        $this->assertSame(1, DB::table('sessions')->where('id', 'other-members-session')->count());
    }

    public function test_sessions_are_left_alone_with_a_non_database_driver(): void
    {
        config(['session.driver' => 'array']);
        $user = User::factory()->create();
        DB::table('sessions')->insert([
            'id' => 'kept', 'user_id' => $user->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test',
            'payload' => '', 'last_activity' => time(),
        ]);

        $this->change($user)->assertSessionHas('success');

        $this->assertSame(1, DB::table('sessions')->where('id', 'kept')->count());
    }

    public function test_password_change_is_throttled_separately(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->change($user, ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        }
        $this->change($user, ['current_password' => 'wrong'])->assertStatus(429);
    }

    public function test_profile_and_email_verification_behaviour_is_unaffected(): void
    {
        $user = User::factory()->create();
        $this->change($user)->assertSessionHas('success');

        $this->actingAs($user->fresh())->get(route('account.profile.edit'))->assertOk()->assertSee('Verified');
        $this->actingAs($user->fresh())->put(route('account.profile.update'), ['name' => 'Renamed Member'])->assertSessionHas('success');

        config(['auth.email_verification' => true]);
        $unverified = User::factory()->unverified()->create();
        $this->actingAs($unverified)->get(route('account.password.edit'))->assertRedirect(route('verification.notice'));
        $this->actingAs($unverified)->put(route('account.password.update'), [
            'current_password' => 'password', 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD,
        ])->assertRedirect(route('verification.notice'));
        $this->assertTrue(Hash::check('password', $unverified->fresh()->password));
    }
}
