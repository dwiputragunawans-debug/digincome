<?php

namespace Tests\Feature;

use App\Filament\Admin\Pages\Dashboard as AdminDashboard;
use App\Filament\Admin\Resources\Users\Pages\ManageUsers;
use App\Filament\Admin\Widgets\PlatformStatsOverview;
use App\Models\User;
use Filament\Auth\Pages\Register;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AccessApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('app'));
    }

    public function test_new_user_gets_pending_status_and_workspace(): void
    {
        $user = User::factory()->pending()->create();

        $this->assertTrue($user->isPending());
        $this->assertFalse($user->hasAccess());
        $this->assertNotNull($user->workspace_id);
        $this->assertTrue($user->workspace->is_active);
    }

    public function test_filament_registration_creates_pending_account(): void
    {
        Livewire::test(Register::class)
            ->fillForm([
                'name' => 'Calon Pengguna',
                'email' => 'calon@example.com',
                'password' => 'password123',
                'passwordConfirmation' => 'password123',
            ])
            ->call('register')
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', 'calon@example.com')->first();

        $this->assertNotNull($user);
        $this->assertTrue($user->isPending());
        $this->assertNotNull($user->workspace_id);
        $this->assertAuthenticatedAs($user);
    }

    public function test_pending_user_is_redirected_to_status_page(): void
    {
        $user = User::factory()->pending()->create();

        $this->actingAs($user)
            ->get('/app')
            ->assertRedirect(route('account.status'));

        $this->actingAs($user)
            ->get(route('account.status'))
            ->assertOk()
            ->assertSee('Menunggu persetujuan admin')
            ->assertSee('Cek status sekarang');
    }

    public function test_suspended_user_is_redirected_to_status_page(): void
    {
        $user = User::factory()->suspended()->create();

        $this->actingAs($user)
            ->get('/app')
            ->assertRedirect(route('account.status'));

        $this->actingAs($user)
            ->get(route('account.status'))
            ->assertOk()
            ->assertSee('Akses akun ditangguhkan');
    }

    public function test_approved_user_can_open_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/app')
            ->assertOk();
    }

    public function test_inactive_workspace_blocks_dashboard_access(): void
    {
        $user = User::factory()->create();
        $user->workspace->update(['is_active' => false]);

        $this->actingAs($user)
            ->get('/app')
            ->assertRedirect(route('account.status'));

        $this->actingAs($user)
            ->get(route('account.status'))
            ->assertOk()
            ->assertSee('Workspace sedang dinonaktifkan');
    }

    public function test_admin_can_approve_user_from_panel(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::factory()->create([
            'is_super_admin' => true,
            'workspace_id' => null,
        ]);
        $user = User::factory()->pending()->create();

        $this->actingAs($admin);

        Livewire::test(ManageUsers::class)
            ->callTableAction('approve', $user)
            ->assertHasNoTableActionErrors();

        $user->refresh();

        $this->assertTrue($user->isApproved());
        $this->assertNotNull($user->approved_at);
        $this->assertTrue($user->workspace->is_active);
    }

    public function test_admin_can_suspend_user_from_panel(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::factory()->create([
            'is_super_admin' => true,
            'workspace_id' => null,
        ]);
        $user = User::factory()->create();

        $this->actingAs($admin);

        Livewire::test(ManageUsers::class)
            ->callTableAction('suspend', $user)
            ->assertHasNoTableActionErrors();

        $this->assertTrue($user->refresh()->isSuspended());
    }

    public function test_admin_dashboard_shows_pending_approval_stat(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::factory()->create([
            'is_super_admin' => true,
            'workspace_id' => null,
        ]);
        User::factory()->pending()->create();

        $this->actingAs($admin);

        Livewire::test(AdminDashboard::class)
            ->assertOk();

        Livewire::test(PlatformStatsOverview::class)
            ->assertSee('Menunggu Persetujuan');
    }

    public function test_user_list_renders_with_access_status(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::factory()->create([
            'is_super_admin' => true,
            'workspace_id' => null,
        ]);
        User::factory()->pending()->create(['email' => 'menunggu@example.com']);

        $this->actingAs($admin);

        Livewire::test(ManageUsers::class)
            ->assertCanSeeTableRecords(User::query()->pending()->get())
            ->assertSee('Menunggu Persetujuan');
    }

    public function test_admin_login_page_explains_super_admin_requirement(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Panel ini khusus super admin')
            ->assertSee('masuk ke panel aplikasi');
    }

    public function test_only_super_admin_can_open_admin_panel(): void
    {
        $demo = User::factory()->create([
            'is_super_admin' => false,
        ]);

        $this->actingAs($demo)
            ->get('/admin')
            ->assertForbidden();

        $admin = User::factory()->create([
            'is_super_admin' => true,
            'workspace_id' => null,
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk();
    }
}
