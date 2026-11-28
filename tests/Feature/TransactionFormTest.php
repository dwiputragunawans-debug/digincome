<?php

namespace Tests\Feature;

use App\Enums\CategoryType;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Filament\App\Resources\Transactions\Pages\CreateTransaction;
use App\Filament\App\Resources\Transactions\Pages\EditTransaction;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Livewire;
use Tests\TestCase;

class TransactionFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('app'));

        $this->actingAs(User::factory()->create());
    }

    public function test_category_options_are_filtered_by_transaction_type(): void
    {
        $component = Livewire::test(CreateTransaction::class);

        $this->assertSame(
            $this->categoryNamesFor(CategoryType::Expense),
            $this->categoryOptions($component->instance()),
        );

        $component->set('data.type', TransactionType::Income->value);

        $this->assertSame(
            $this->categoryNamesFor(CategoryType::Income),
            $this->categoryOptions($component->instance()),
        );

        $component->set('data.type', TransactionType::Expense->value);

        $this->assertSame(
            $this->categoryNamesFor(CategoryType::Expense),
            $this->categoryOptions($component->instance()),
        );
    }

    public function test_transfer_type_shows_destination_account_and_hides_category(): void
    {
        Livewire::test(CreateTransaction::class)
            ->set('data.type', TransactionType::Transfer->value)
            ->assertFormFieldVisible('to_account_id')
            ->assertFormFieldHidden('category_id');
    }

    public function test_income_transaction_can_be_created_with_an_income_category(): void
    {
        $account = Account::query()->firstOrFail();
        $category = Category::query()->where('type', CategoryType::Income->value)->firstOrFail();

        Livewire::test(CreateTransaction::class)
            ->fillForm([
                'type' => TransactionType::Income->value,
                'date' => now()->toDateString(),
                'description' => 'Gaji bulanan',
                'amount' => 5_000_000,
                'account_id' => $account->getKey(),
                'category_id' => $category->getKey(),
                'status' => TransactionStatus::Completed->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('transactions', [
            'type' => TransactionType::Income->value,
            'description' => 'Gaji bulanan',
            'category_id' => $category->getKey(),
        ]);
    }

    public function test_amount_accepts_thousand_separator_and_is_stored_as_raw_number(): void
    {
        $account = Account::query()->firstOrFail();
        $category = Category::query()->where('type', CategoryType::Expense->value)->firstOrFail();

        Livewire::test(CreateTransaction::class)
            ->fillForm([
                'type' => TransactionType::Expense->value,
                'date' => now()->toDateString(),
                'description' => 'Makan malam',
                'amount' => '10.000',
                'account_id' => $account->getKey(),
                'category_id' => $category->getKey(),
                'status' => TransactionStatus::Completed->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('transactions', [
            'description' => 'Makan malam',
            'amount' => 10000,
        ]);
    }

    public function test_edit_form_shows_amount_with_thousand_separators(): void
    {
        $account = Account::query()->firstOrFail();
        $category = Category::query()->where('type', CategoryType::Expense->value)->firstOrFail();

        $transaction = Transaction::create([
            'account_id' => $account->getKey(),
            'category_id' => $category->getKey(),
            'type' => TransactionType::Expense->value,
            'description' => 'Belanja bulanan',
            'amount' => 1_500_000,
            'date' => now()->toDateString(),
            'status' => TransactionStatus::Completed->value,
        ]);

        Livewire::test(EditTransaction::class, ['record' => $transaction->getKey()])
            ->assertFormSet(['amount' => '1.500.000']);
    }

    public function test_saving_edit_form_without_touching_amount_keeps_the_raw_number(): void
    {
        $account = Account::query()->firstOrFail();
        $category = Category::query()->where('type', CategoryType::Expense->value)->firstOrFail();

        $transaction = Transaction::create([
            'account_id' => $account->getKey(),
            'category_id' => $category->getKey(),
            'type' => TransactionType::Expense->value,
            'description' => 'Belanja bulanan',
            'amount' => 1_500_000,
            'date' => now()->toDateString(),
            'status' => TransactionStatus::Completed->value,
        ]);

        Livewire::test(EditTransaction::class, ['record' => $transaction->getKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('1500000.00', $transaction->refresh()->amount);
    }

    public function test_transaction_type_state_helper_handles_enum_and_string_values(): void
    {
        $this->assertSame(TransactionType::Income, TransactionType::fromState('income'));

        $this->assertNull(TransactionType::fromState(null));
        $this->assertNull(TransactionType::fromState('tidak-dikenal'));
    }

    /**
     * @return array<int, string>
     */
    private function categoryNamesFor(CategoryType $type): array
    {
        return Category::query()
            ->where('type', $type->value)
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function categoryOptions(Component $page): array
    {
        return array_values(
            $page->getSchemaComponent('form.category_id')->getOptions(),
        );
    }
}
