<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\Licenses\LicenseResource;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Filament\Admin\Resources\Workspaces\WorkspaceResource;
use App\Filament\Admin\Widgets\PlatformStatsOverview;
use App\Filament\Admin\Widgets\UserStatsOverview;
use App\Filament\App\Resources\Accounts\AccountResource;
use App\Filament\App\Resources\Assets\AssetResource;
use App\Filament\App\Resources\Budgets\BudgetResource;
use App\Filament\App\Resources\Categories\CategoryResource;
use App\Filament\App\Resources\Liabilities\LiabilityResource;
use App\Filament\App\Resources\ScheduledTransactions\ScheduledTransactionResource;
use App\Filament\App\Resources\Transactions\TransactionResource;
use App\Filament\App\Widgets\FinanceStatsOverview;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Schemas\Schema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionClass;
use Tests\TestCase;

class ResponsiveLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('app'));
    }

    public function test_resource_forms_use_full_width_single_column_layout(): void
    {
        $resources = [
            AccountResource::class,
            AssetResource::class,
            BudgetResource::class,
            CategoryResource::class,
            LiabilityResource::class,
            ScheduledTransactionResource::class,
            TransactionResource::class,
            LicenseResource::class,
            UserResource::class,
            WorkspaceResource::class,
        ];

        foreach ($resources as $resource) {
            $schema = $resource::form(Schema::make());

            $this->assertTrue($schema->hasCustomColumns(), "{$resource} harus punya kolom eksplisit.");
            $this->assertSame(1, $schema->getColumns('lg'), "{$resource} harus satu kolom agar form mengisi lebar konten.");
        }
    }

    public function test_resource_tables_stack_rows_on_mobile(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/app/transactions')
            ->assertOk()
            ->assertSee('fi-ta-table-stacked-on-mobile', false);
    }

    public function test_stats_widgets_use_responsive_column_counts(): void
    {
        $this->assertSame(
            ['default' => 1, 'sm' => 2, 'xl' => 4],
            $this->defaultProperty(FinanceStatsOverview::class, 'columns'),
        );

        $this->assertSame(
            ['default' => 1, 'sm' => 2, 'xl' => 4],
            $this->defaultProperty(UserStatsOverview::class, 'columns'),
        );

        $this->assertSame(
            ['default' => 1, 'sm' => 2, 'xl' => 3],
            $this->defaultProperty(PlatformStatsOverview::class, 'columns'),
        );
    }

    /**
     * @param  class-string  $class
     */
    private function defaultProperty(string $class, string $property): mixed
    {
        return (new ReflectionClass($class))->getDefaultProperties()[$property] ?? null;
    }
}
