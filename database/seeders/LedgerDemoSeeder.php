<?php

namespace Database\Seeders;

use App\Enums\CurrencyCode;
use App\Enums\LedgerAccountStatus;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntryDirection;
use App\Enums\LedgerTransactionStatus;
use App\Enums\UserRole;
use App\Enums\WalletStatus;
use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;
use App\Models\User;
use App\Models\Wallet;
use App\Support\Money;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds the classic demo:
 * Ali starts with Rs. 10,000, Ahmed with Rs. 5,000,
 * then Ali transfers Rs. 3,000 to Ahmed via a balanced journal.
 */
class LedgerDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $admin = User::query()->firstOrNew(['email' => 'admin@ledgercore.test']);
            $admin->fill([
                'name' => 'Ledger Admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $admin->role = UserRole::Admin;
            $admin->save();

            $ali = User::query()->firstOrNew(['email' => 'ali@ledgercore.test']);
            $ali->fill([
                'name' => 'Ali',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $ali->role = UserRole::User;
            $ali->save();

            $ahmed = User::query()->firstOrNew(['email' => 'ahmed@ledgercore.test']);
            $ahmed->fill([
                'name' => 'Ahmed',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $ahmed->role = UserRole::User;
            $ahmed->save();

            $aliOpening = Money::fromMajorString('10000.00', CurrencyCode::PKR);
            $ahmedOpening = Money::fromMajorString('5000.00', CurrencyCode::PKR);
            $transfer = Money::fromMajorString('3000.00', CurrencyCode::PKR);

            $aliWallet = $this->createWalletWithAccount($ali, $aliOpening);
            $ahmedWallet = $this->createWalletWithAccount($ahmed, $ahmedOpening);

            $this->postOpeningBalance($aliWallet, $aliOpening, 'ALI-OPENING');
            $this->postOpeningBalance($ahmedWallet, $ahmedOpening, 'AHMED-OPENING');

            if (! LedgerTransaction::query()->where('reference', 'TXN-ALI-TO-AHMED-3000')->exists()) {
                $journal = LedgerTransaction::query()->create([
                    'reference' => 'TXN-ALI-TO-AHMED-3000',
                    'status' => LedgerTransactionStatus::Posted,
                    'currency' => CurrencyCode::PKR,
                    'description' => 'Ali transfers Rs. 3,000 to Ahmed',
                    'metadata' => [
                        'demo' => true,
                        'type' => 'wallet_transfer',
                    ],
                    'posted_at' => now(),
                ]);

                LedgerEntry::query()->create([
                    'ledger_transaction_id' => $journal->id,
                    'ledger_account_id' => $aliWallet->ledgerAccount->id,
                    'direction' => LedgerEntryDirection::Debit,
                    'amount_minor' => $transfer->amountMinor,
                    'currency' => CurrencyCode::PKR,
                    'description' => 'Transfer out',
                    'created_at' => now(),
                ]);

                LedgerEntry::query()->create([
                    'ledger_transaction_id' => $journal->id,
                    'ledger_account_id' => $ahmedWallet->ledgerAccount->id,
                    'direction' => LedgerEntryDirection::Credit,
                    'amount_minor' => $transfer->amountMinor,
                    'currency' => CurrencyCode::PKR,
                    'description' => 'Transfer in',
                    'created_at' => now(),
                ]);
            }

            // Demo-only cache sync. Production balance changes go through ledger posting (Phase 3+).
            $aliWallet->balance_minor = $aliOpening->amountMinor - $transfer->amountMinor;
            $aliWallet->save();

            $ahmedWallet->balance_minor = $ahmedOpening->amountMinor + $transfer->amountMinor;
            $ahmedWallet->save();
        });
    }

    private function createWalletWithAccount(User $user, Money $opening): Wallet
    {
        $wallet = Wallet::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'currency' => CurrencyCode::PKR,
            ],
            [
                'status' => WalletStatus::Active,
            ],
        );

        $wallet->balance_minor = $opening->amountMinor;
        $wallet->save();

        LedgerAccount::query()->updateOrCreate(
            [
                'wallet_id' => $wallet->id,
                'currency' => CurrencyCode::PKR,
            ],
            [
                'code' => 'WALLET-'.$wallet->id.'-PKR',
                'name' => "{$user->name} PKR Wallet Liability",
                'type' => LedgerAccountType::Liability,
                'status' => LedgerAccountStatus::Active,
            ],
        );

        return $wallet->fresh(['ledgerAccount']);
    }

    /**
     * Opening balances need a balanced journal too.
     * Credit user liability, debit a system clearing account.
     */
    private function postOpeningBalance(Wallet $wallet, Money $amount, string $reference): void
    {
        $clearing = LedgerAccount::query()->firstOrCreate(
            ['code' => 'SYSTEM-OPENING-CLEARING-PKR'],
            [
                'wallet_id' => null,
                'name' => 'System Opening Clearing (PKR)',
                'type' => LedgerAccountType::Equity,
                'currency' => CurrencyCode::PKR,
                'status' => LedgerAccountStatus::Active,
            ],
        );

        if (LedgerTransaction::query()->where('reference', $reference)->exists()) {
            return;
        }

        $journal = LedgerTransaction::query()->create([
            'reference' => $reference,
            'status' => LedgerTransactionStatus::Posted,
            'currency' => CurrencyCode::PKR,
            'description' => "Opening balance for wallet {$wallet->id}",
            'metadata' => ['demo' => true, 'type' => 'opening_balance'],
            'posted_at' => now(),
        ]);

        LedgerEntry::query()->create([
            'ledger_transaction_id' => $journal->id,
            'ledger_account_id' => $clearing->id,
            'direction' => LedgerEntryDirection::Debit,
            'amount_minor' => $amount->amountMinor,
            'currency' => CurrencyCode::PKR,
            'description' => 'Opening clearing debit',
            'created_at' => now(),
        ]);

        LedgerEntry::query()->create([
            'ledger_transaction_id' => $journal->id,
            'ledger_account_id' => $wallet->ledgerAccount->id,
            'direction' => LedgerEntryDirection::Credit,
            'amount_minor' => $amount->amountMinor,
            'currency' => CurrencyCode::PKR,
            'description' => 'Opening wallet credit',
            'created_at' => now(),
        ]);
    }
}
