<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class NameLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_user_can_log_in_with_trimmed_name_and_password(): void
    {
        $user = User::factory()->create(['name' => '张三']);

        Livewire::test(Login::class)
            ->fillForm([
                'name' => '  张三  ',
                'password' => 'password',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_email_cannot_be_used_to_log_in(): void
    {
        $user = User::factory()->create([
            'name' => '李四',
            'email' => 'lisi@example.com',
        ]);

        Livewire::test(Login::class)
            ->fillForm([
                'name' => $user->email,
                'password' => 'password',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['name']);

        $this->assertGuest();
    }

    public function test_email_is_optional_and_name_is_trimmed(): void
    {
        $user = User::create([
            'name' => '  王五  ',
            'password' => Hash::make('password'),
        ]);

        $this->assertSame('王五', $user->fresh()->name);
        $this->assertNull($user->fresh()->email);
    }

    public function test_email_column_allows_null_values(): void
    {
        $column = DB::selectOne("SHOW COLUMNS FROM users LIKE 'email'");

        $this->assertSame('YES', $column->Null);
    }

    public function test_trimmed_duplicate_names_are_rejected(): void
    {
        User::factory()->create(['name' => '赵六']);

        $this->expectException(UniqueConstraintViolationException::class);

        User::factory()->create(['name' => '  赵六  ']);
    }
}
