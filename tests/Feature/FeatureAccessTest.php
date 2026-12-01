<?php

namespace Tests\Feature;

use App\Enums\AppFeature;
use App\Filament\Admin\Resources\Users\Pages\ManageUserAccess;
use App\Filament\Admin\Resources\Users\Pages\ManageUsers;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Filament\Admin\Widgets\UserStatsOverview;
use App\Filament\App\Pages\Settings\FeatureAccess;
use App\Filament\App\Widgets\AccountsOverview;
use App\Filament\App\Widgets\BudgetProgress;
use App\Filament\App\Widgets\RecentTransactionsTable;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FeatureAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('app'));
    }

    public function test_new_user_gets_every_feature(): void
    {
        $user = User::factory()->create();

        $this->assertTrue($user->hasAllFeatures());
        $this->assertTrue($user->canUseFeature(AppFeature::Transactions));
        $this->assertSame(count(AppFeature::cases()), $user->grantedFeatureCount());
    }

    public function test_super_admin_always_has_every_feature(): void
    {
        $admin = User::factory()->create([
            'is_super_admin' => true,
            'workspace_id' => null,
            'feature_access' => array_fill_keys(AppFeature::values(), false),
        ]);

        $this->assertTrue($admin->canUseFeature(AppFeature::Transactions));
        $this->assertTrue($admin->hasAllFeatures());
    }

    public function test_revoked_feature_is_blocked_and_other_features_stay_open(): void
    {
        $user = User::factory()->create();
        $user->setFeatureAccess([AppFeature::Accounts->value]);

        $this->actingAs($user)->get('/app')->assertOk()
            ->assertSee('Sebagian fitur terkunci')
            ->assertSee('Terkunci');

        $this->assertFalse(RecentTransactionsTable::canView());
        $this->assertFalse(BudgetProgress::canView());
        $this->assertTrue(AccountsOverview::canView());

        $this->actingAs($user)->get('/app/transactions')->assertForbidden();
        $this->actingAs($user)->get('/app/categories')->assertForbidden();
        $this->actingAs($user)->get('/app/accounts')->assertOk();
    }

    public function test_feature_access_page_lists_active_and_locked_features(): void
    {
        $user = User::factory()->create();
        $user->setFeatureAccess([AppFeature::Transactions->value, AppFeature::Accounts->value]);

        $this->actingAs($user)
            ->get(FeatureAccess::getUrl())
            ->assertOk()
            ->assertSee('Hak Akses Fitur')
            ->assertSee('Transaksi')
            ->assertSee('Anggaran')
            ->assertSee('Terkunci');
    }

    public function test_profile_page_is_available_from_settings_group(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/app/profile')
            ->assertOk()
            ->assertSee('Profil Saya');

        $this->actingAs($user)
            ->get('/app')
            ->assertOk()
            ->assertSee('Pengaturan')
            ->assertSee('Profil Saya')
            ->assertDontSee('Kelola Pengguna');
    }

    public function test_admin_can_change_feature_permissions_for_a_user(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::factory()->create([
            'is_super_admin' => true,
            'workspace_id' => null,
        ]);
        $user = User::factory()->create();

        Livewire::actingAs($admin)
            ->test(ManageUserAccess::class, ['record' => $user->getRouteKey()])
            ->assertOk()
            ->assertSee('Hak Akses Fitur')
            ->set('data.features.transactions', false)
            ->set('data.features.budgets', false)
            ->call('save')
            ->assertHasNoErrors();

        $user->refresh();

        $this->assertFalse($user->canUseFeature(AppFeature::Transactions));
        $this->assertFalse($user->canUseFeature(AppFeature::Budgets));
        $this->assertTrue($user->canUseFeature(AppFeature::Accounts));
        $this->assertSame(count(AppFeature::cases()) - 2, $user->grantedFeatureCount());
    }

    public function test_admin_user_table_shows_feature_summary_and_access_action(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::factory()->create([
            'is_super_admin' => true,
            'workspace_id' => null,
        ]);
        User::factory()->create();

        Livewire::actingAs($admin)
            ->test(ManageUsers::class)
            ->assertOk()
            ->assertSee('Hak Akses')
            ->assertSee(count(AppFeature::cases()).'/'.count(AppFeature::cases()).' fitur');
    }

    public function test_access_page_is_not_available_for_super_admin_records(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::factory()->create([
            'is_super_admin' => true,
            'workspace_id' => null,
        ]);

        $this->actingAs($admin)
            ->get(ManageUserAccess::getUrl(['record' => $admin]))
            ->assertNotFound();
    }

    public function test_admin_users_page_shows_registration_statistics_and_access_shortcut(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::factory()->create([
            'is_super_admin' => true,
            'workspace_id' => null,
        ]);
        User::factory()->pending()->create(['name' => 'Pendaftar Baru']);
        User::factory()->create();

        $this->actingAs($admin);

        Livewire::test(ManageUsers::class)
            ->assertOk()
            ->assertSee('Atur Hak Akses')
            ->assertSee('pengguna terdaftar')
            ->assertSee('menunggu persetujuan')
            ->assertActionExists('manageAccess');

        Livewire::test(UserStatsOverview::class)
            ->assertOk()
            ->assertSee('Total Pengguna')
            ->assertSee('Menunggu Persetujuan')
            ->assertSee('Aktif')
            ->assertSee('Ditangguhkan');

        $this->assertSame('2', UserResource::getNavigationBadge());
    }

    public function test_admin_can_open_access_page_from_users_header_action(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::factory()->create([
            'is_super_admin' => true,
            'workspace_id' => null,
        ]);
        $user = User::factory()->create();

        Livewire::actingAs($admin)
            ->test(ManageUsers::class)
            ->callAction('manageAccess', ['user_id' => $user->getKey()])
            ->assertRedirect(ManageUserAccess::getUrl(['record' => $user]));
    }

    public function test_admin_can_approve_pending_user_from_access_page(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::factory()->create([
            'is_super_admin' => true,
            'workspace_id' => null,
        ]);
        $user = User::factory()->pending()->create();

        Livewire::actingAs($admin)
            ->test(ManageUserAccess::class, ['record' => $user->getRouteKey()])
            ->assertOk()
            ->assertSee('Akun masih menunggu persetujuan')
            ->assertActionVisible('approve')
            ->callAction('approve')
            ->assertHasNoActionErrors();

        $user->refresh();

        $this->assertTrue($user->isApproved());
        $this->assertNotNull($user->approved_at);
    }

    public function test_admin_can_change_feature_access_from_user_edit_form(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::factory()->create([
            'is_super_admin' => true,
            'workspace_id' => null,
        ]);
        $user = User::factory()->create();

        Livewire::actingAs($admin)
            ->test(ManageUsers::class)
            ->mountTableAction('edit', $user)
            ->assertFormFieldExists('feature_access.transactions')
            ->assertFormFieldExists('feature_access.budgets')
            ->setTableActionData([
                'feature_access.transactions' => false,
                'feature_access.budgets' => false,
            ])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $user->refresh();

        $this->assertFalse($user->canUseFeature(AppFeature::Transactions));
        $this->assertFalse($user->canUseFeature(AppFeature::Budgets));
        $this->assertTrue($user->canUseFeature(AppFeature::Accounts));
    }
}
