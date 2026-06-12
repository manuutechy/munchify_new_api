<?php

namespace App\Modules\Payments\Services;

use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\MpesaTransaction;
use App\Modules\Payments\Models\WalletTransaction;
use App\Modules\Payments\Models\SplitPayment;
use App\Modules\Payments\Models\PromoCode;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function initiateStkPush(User $user, float $amount, string $referenceId, string $type = 'stk_push'): array
    {
        // 1. Create unique idempotency key
        $timestamp = date('YmdHis');
        $idempotencyKey = "{$user->id}:{$referenceId}:" . substr($timestamp, 0, 10); // user_id:ref_id:YYYYMMDDHH

        // Prevent double charging
        $existing = MpesaTransaction::where('idempotency_key', $idempotencyKey)
            ->whereIn('status', ['pending', 'success'])
            ->first();

        if ($existing) {
            return [
                'checkout_request_id' => $existing->checkout_request_id,
                'merchant_request_id' => $existing->merchant_request_id,
                'status' => $existing->status,
                'message' => 'A transaction is already in progress for this order/topup.',
            ];
        }

        // 2. Create mpesa_transactions record (status: pending)
        $checkoutRequestId = 'ws_CO_' . uniqid();
        $merchantRequestId = 'ws_MR_' . uniqid();

        $transaction = MpesaTransaction::create([
            'user_id' => $user->id,
            'reference_id' => $referenceId,
            'type' => $type,
            'merchant_request_id' => $merchantRequestId,
            'checkout_request_id' => $checkoutRequestId,
            'phone' => $user->phone ?? '254712345678',
            'amount' => $amount,
            'status' => 'pending',
            'idempotency_key' => $idempotencyKey,
        ]);

        // 3. Mock Safaricom Daraja STK Push call
        // In production, you would retrieve token and make HTTP POST call to Daraja STK Push endpoint.
        // We'll skip real API call in tests or sandbox and just simulate success.
        
        return [
            'checkout_request_id' => $checkoutRequestId,
            'merchant_request_id' => $merchantRequestId,
            'status' => 'pending',
            'message' => 'STK push request sent successfully.',
        ];
    }

    public function handleCallback(array $payload): void
    {
        DB::transaction(function () use ($payload) {
            $body = $payload['Body'] ?? [];
            $stkCallback = $body['stkCallback'] ?? [];
            $checkoutRequestId = $stkCallback['CheckoutRequestID'] ?? null;
            $resultCode = $stkCallback['ResultCode'] ?? null;
            $resultDesc = $stkCallback['ResultDesc'] ?? '';

            $transaction = MpesaTransaction::where('checkout_request_id', $checkoutRequestId)
                ->lockForUpdate()
                ->first();

            if (!$transaction) {
                return;
            }

            if ($transaction->status !== 'pending') {
                return; // Already processed
            }

            if ($resultCode === 0) {
                // Success
                $metaItems = $stkCallback['CallbackMetadata']['Item'] ?? [];
                $receiptNumber = null;

                foreach ($metaItems as $item) {
                    if (($item['Name'] ?? '') === 'MpesaReceiptNumber') {
                        $receiptNumber = $item['Value'] ?? null;
                    }
                }

                $transaction->update([
                    'status' => 'success',
                    'mpesa_receipt' => $receiptNumber,
                    'result_code' => (string)$resultCode,
                    'result_description' => $resultDesc,
                    'raw_callback' => $payload,
                ]);

                // Update referenced order payment status or credit user wallet if topup
                if ($transaction->type === 'stk_push') {
                    $order = Order::find($transaction->reference_id);
                    if ($order) {
                        $order->update([
                            'payment_status' => 'paid',
                            'status' => 'confirmed',
                        ]);
                        // Record history log
                        OrderStatusHistory::create([
                            'order_id' => $order->id,
                            'status' => 'confirmed',
                            'note' => "Payment confirmed via M-Pesa (Receipt: {$receiptNumber}).",
                        ]);
                    } else {
                        // User Topup wallet
                        $this->creditWallet($transaction->user_id, $transaction->amount, $transaction->id, 'topup', "M-Pesa Topup ({$receiptNumber})");
                    }
                }
            } else {
                // Failed/Cancelled
                $transaction->update([
                    'status' => 'failed',
                    'result_code' => (string)$resultCode,
                    'result_description' => $resultDesc,
                    'raw_callback' => $payload,
                ]);

                if ($transaction->type === 'stk_push') {
                    $order = Order::find($transaction->reference_id);
                    if ($order) {
                        $order->update(['payment_status' => 'failed']);
                    }
                }
            }
        });
    }

    public function payFromWallet(User $user, Order $order): void
    {
        DB::transaction(function () use ($user, $order) {
            // Retrieve user with pessimistic locking to prevent race condition
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->wallet_balance < $order->total_amount) {
                throw ValidationException::withMessages([
                    'balance' => ['Insufficient wallet balance. Please top up your wallet.'],
                ]);
            }

            if ($order->payment_status === 'paid') {
                throw ValidationException::withMessages([
                    'payment' => ['This order is already paid.'],
                ]);
            }

            $balanceBefore = $lockedUser->wallet_balance;
            $balanceAfter = $balanceBefore - $order->total_amount;

            // Update user balance
            $lockedUser->update(['wallet_balance' => $balanceAfter]);

            // Create transaction log
            WalletTransaction::create([
                'user_id' => $lockedUser->id,
                'type' => 'debit',
                'source' => 'order',
                'amount' => $order->total_amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference_id' => $order->id,
                'description' => "Payment for order {$order->order_number}",
            ]);

            // Update order status
            $order->update([
                'payment_status' => 'paid',
                'status' => 'confirmed',
            ]);
        });
    }

    public function creditWallet(string $userId, float $amount, string $referenceId, string $source, string $description): void
    {
        DB::transaction(function () use ($userId, $amount, $referenceId, $source, $description) {
            $lockedUser = User::where('id', $userId)->lockForUpdate()->firstOrFail();

            $balanceBefore = $lockedUser->wallet_balance;
            $balanceAfter = $balanceBefore + $amount;

            $lockedUser->update(['wallet_balance' => $balanceAfter]);

            WalletTransaction::create([
                'user_id' => $lockedUser->id,
                'type' => 'credit',
                'source' => $source,
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference_id' => $referenceId,
                'description' => $description,
            ]);
        });
    }

    public function initiateSplit(Order $order, array $participants): void
    {
        DB::transaction(function () use ($order, $participants) {
            // Count includes original order placer
            $count = count($participants) + 1;
            $share = round($order->total_amount / $count, 2);

            // Create Split payment records
            SplitPayment::create([
                'order_id' => $order->id,
                'user_id' => $order->customer_id,
                'amount' => $share,
                'method' => 'wallet',
                'status' => 'pending',
            ]);

            foreach ($participants as $userId) {
                SplitPayment::create([
                    'order_id' => $order->id,
                    'user_id' => $userId,
                    'amount' => $share,
                    'method' => 'wallet',
                    'status' => 'pending',
                ]);
            }
        });
    }

    public function paySplitShare(User $user, string $splitId): void
    {
        DB::transaction(function () use ($user, $splitId) {
            $split = SplitPayment::where('id', $splitId)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($split->status === 'paid') {
                return;
            }

            // Debit from wallet with lock
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->wallet_balance < $split->amount) {
                throw ValidationException::withMessages([
                    'balance' => ['Insufficient wallet balance to pay your share.'],
                ]);
            }

            $balanceBefore = $lockedUser->wallet_balance;
            $balanceAfter = $balanceBefore - $split->amount;

            $lockedUser->update(['wallet_balance' => $balanceAfter]);

            WalletTransaction::create([
                'user_id' => $lockedUser->id,
                'type' => 'debit',
                'source' => 'split',
                'amount' => $split->amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference_id' => $split->order_id,
                'description' => "Paid split share for order",
            ]);

            $split->update([
                'status' => 'paid',
                'paid_at' => Carbon::now(),
            ]);

            // Check if all splits for this order are paid
            $allPaid = SplitPayment::where('order_id', $split->order_id)
                ->where('status', '!=', 'paid')
                ->count() === 0;

            if ($allPaid) {
                $order = Order::find($split->order_id);
                if ($order) {
                    $order->update([
                        'payment_status' => 'paid',
                        'status' => 'confirmed',
                    ]);
                }
            }
        });
    }
}
