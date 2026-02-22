<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\Wallet;
use App\Services\WalletService;
use App\Models\Transaction;
use Exception;

class WalletServiceTest extends TestCase
{
    use RefreshDatabase;

    private WalletService $walletService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->walletService = new WalletService();
    }

    /** @test */
    public function it_deposits_money()
    {
        $user = User::factory()->create();
        $wallet = Wallet::create([
            'user_id' => $user->id,
            'currency' => 'BTC',
            'balance' => 0,
        ]);

        $this->walletService->deposit($wallet, 1.5, 'deposit-1');

        $this->assertEquals(1.5, $wallet->fresh()->balance);
        $this->assertDatabaseHas('transactions', [
            'type' => 'deposit',
            'amount' => 1.5,
        ]);
    }

    /** @test */
    public function it_withdraws_money()
    {
        $user = User::factory()->create();
        $wallet = Wallet::create([
            'user_id' => $user->id,
            'currency' => 'BTC',
            'balance' => 2,
        ]);

        $this->walletService->withdraw($wallet, 1, 'withdraw-1');

        $this->assertEquals(1, $wallet->fresh()->balance);

        $this->assertDatabaseHas('transactions', [
            'type' => 'withdrawal',
            'amount' => 1,
        ]);
    }

    /** @test */
    public function it_prevents_withdraw_if_insufficient_funds()
    {
        $this->expectException(Exception::class);

        $user = User::factory()->create();
        $wallet = Wallet::create([
            'user_id' => $user->id,
            'currency' => 'BTC',
            'balance' => 1,
        ]);

        $this->walletService->withdraw($wallet, 5, 'withdraw-2');
    }

    /** @test */
    public function deposit_is_idempotent()
    {
        $user = User::factory()->create();
        $wallet = Wallet::create([
            'user_id' => $user->id,
            'currency' => 'BTC',
            'balance' => 0,
        ]);

        $this->walletService->deposit($wallet, 1, 'unique-key');
        $this->walletService->deposit($wallet, 1, 'unique-key');

        $this->assertEquals(1, $wallet->fresh()->balance);

        $this->assertEquals(1, Transaction::count());
    }

    /** @test */
    public function withdraw_is_idempotent()
    {
        $user = User::factory()->create();
        $wallet = Wallet::create([
            'user_id' => $user->id,
            'currency' => 'BTC',
            'balance' => 5,
        ]);

        $this->walletService->withdraw($wallet, 2, 'withdraw-key');
        $this->walletService->withdraw($wallet, 2, 'withdraw-key');

        $this->assertEquals(3, $wallet->fresh()->balance);
        $this->assertEquals(1, Transaction::count());
    }
}
