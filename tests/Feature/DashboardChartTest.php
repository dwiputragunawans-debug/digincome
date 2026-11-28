<?php

namespace Tests\Feature;

use App\Filament\App\Widgets\CashFlowChart;
use App\Filament\App\Widgets\ExpenseBreakdownChart;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardChartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('app'));

        $this->actingAs(User::factory()->create());
    }

    public function test_dashboard_page_renders_with_lazy_chart_widgets(): void
    {
        $this->get('/app')
            ->assertOk()
            ->assertSee('Ringkasan Keuangan')
            ->assertSee('Tambah Transaksi');
    }

    public function test_cash_flow_chart_options_contain_javascript_callbacks(): void
    {
        $html = Livewire::test(CashFlowChart::class)
            ->assertOk()
            ->html();

        $this->assertStringContainsString('label: (context) =>', $html);
        $this->assertStringContainsString('callback: (value) =>', $html);
        $this->assertStringContainsString("notation: 'compact'", $html);
        $this->assertStringNotContainsString('"callback":{}', $html);
    }

    public function test_expense_breakdown_chart_options_contain_javascript_callbacks(): void
    {
        $html = Livewire::test(ExpenseBreakdownChart::class)
            ->assertOk()
            ->html();

        $this->assertStringContainsString('label: (context) =>', $html);
        $this->assertStringContainsString('context.parsed', $html);
        $this->assertStringNotContainsString('"label":{}', $html);
    }
}
