<?php

namespace App\Services;

use App\Models\Wallet;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Exception;

class WalletService
{
    /**
     * Зачисление средств
     */
    public function deposit(Wallet $wallet, float $amount, string $idempotencyKey, ?string $externalId = null)
    {
        return DB::transaction(function () use ($wallet, $amount, $idempotencyKey, $externalId) {

            if (Transaction::where('idempotency_key', $idempotencyKey)->exists()) {
                return;
            }

            $wallet = Wallet::where('id', $wallet->id)->lockForUpdate()->first();

            $wallet->balance += $amount;
            $wallet->save();

            Transaction::create([
                'wallet_id' => $wallet->id,
                'type' => 'deposit',
                'amount' => $amount,
                'status' => 'confirmed',
                'external_id' => $externalId,
                'idempotency_key' => $idempotencyKey,
            ]);
        });
    }

    /**
     * Списание средств
     */
    public function withdraw(Wallet $wallet, float $amount, string $idempotencyKey)
    {
        return DB::transaction(function () use ($wallet, $amount, $idempotencyKey) {

            if (Transaction::where('idempotency_key', $idempotencyKey)->exists()) {
                return;
            }

            $wallet = Wallet::where('id', $wallet->id)->lockForUpdate()->first();

            if ($wallet->balance < $amount) {
                throw new Exception('Insufficient funds');
            }

            $wallet->balance -= $amount;
            $wallet->save();

            Transaction::create([
                'wallet_id' => $wallet->id,
                'type' => 'withdrawal',
                'amount' => $amount,
                'status' => 'pending',
                'idempotency_key' => $idempotencyKey,
            ]);
        });
    }
}
