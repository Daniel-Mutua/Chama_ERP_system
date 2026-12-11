<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\ChamaAccountingSetting;
use App\Models\ChamaLedgerState;
use App\Models\Transaction;
use RuntimeException;

final class LedgerService
{
    private Transaction $transactions;
    private ChamaLedgerState $ledgerStates;
    private ChamaAccountingSetting $settings;

    public function __construct()
    {
        $this->transactions = new Transaction();
        $this->ledgerStates = new ChamaLedgerState();
        $this->settings = new ChamaAccountingSetting();
    }

    public function post(array $data): int
    {
        $chamaId = (int) $data['chama_id'];
        $amount = round((float) ($data['amount'] ?? 0), 2);
        $transactionCost = round((float) ($data['transaction_cost'] ?? 0), 2);
        $entryType = (string) ($data['entry_type'] ?? '');
        $transactionDate = trim((string) ($data['transaction_date'] ?? ''));

        if ($amount <= 0) {
            throw new RuntimeException('Transaction amount must be greater than zero.');
        }

        if ($transactionCost < 0) {
            throw new RuntimeException('Transaction cost cannot be negative.');
        }

        if (!in_array($entryType, ['credit', 'debit'], true)) {
            throw new RuntimeException('Invalid ledger entry type supplied.');
        }

        if ($transactionDate === '') {
            throw new RuntimeException('Transaction date is required for ledger posting.');
        }

        return Database::transaction(function () use ($data, $chamaId, $amount, $transactionCost, $entryType, $transactionDate): int {
            $sourceType = (string) ($data['source_type'] ?? '');
            $sourceId = isset($data['source_id']) && $data['source_id'] !== null ? (int) $data['source_id'] : null;

            if ($sourceType !== '' && $sourceId !== null) {
                $existing = $this->transactions->findBySource($sourceType, $sourceId);

                if ($existing !== null) {
                    return (int) $existing['id'];
                }
            }

            $this->assertBalanceSheetWillBalance($chamaId, $amount, $transactionCost, $entryType, $transactionDate);

            $state = $this->lockLedgerState($chamaId);
            $openingBalance = round((float) ($state['current_balance'] ?? $this->openingBalance($chamaId)), 2);
            $cumulativeCost = round((float) ($state['cumulative_transaction_cost'] ?? 0), 2);
            $previousHash = $state['last_transaction_hash'] !== null ? (string) $state['last_transaction_hash'] : null;
            $signedAmount = $entryType === 'credit' ? $amount : -$amount;
            $netAmount = round($signedAmount - $transactionCost, 2);
            $closingBalance = round($openingBalance + $netAmount, 2);

            if ($closingBalance < -0.009) {
                throw new RuntimeException('This transaction would overdraw chama funds and was cancelled.');
            }

            $cumulativeCost = round($cumulativeCost + $transactionCost, 2);
            $transactionUid = trim((string) ($data['transaction_uid'] ?? ''));

            if ($transactionUid === '') {
                $transactionUid = bin2hex(random_bytes(16));
            }

            $transactionHash = $this->calculateHash([
                'user_id' => (int) ($data['created_by'] ?? 0),
                'amount' => $amount,
                'timestamp' => $transactionDate,
                'previous_transaction_hash' => $previousHash ?? '',
                'entry_type' => $entryType,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
            ]);

            $transactionId = $this->transactions->create([
                'chama_id' => $chamaId,
                'member_id' => $data['member_id'] ?? null,
                'transaction_uid' => $transactionUid,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'entry_type' => $entryType,
                'amount' => $amount,
                'transaction_cost' => $transactionCost,
                'net_amount' => $netAmount,
                'opening_balance' => $openingBalance,
                'closing_balance' => $closingBalance,
                'balance_after' => $closingBalance,
                'cumulative_transaction_cost' => $cumulativeCost,
                'previous_transaction_hash' => $previousHash,
                'transaction_hash' => $transactionHash,
                'reversal_of_transaction_id' => $data['reversal_of_transaction_id'] ?? null,
                'is_reversal' => $data['is_reversal'] ?? 0,
                'description' => $data['description'],
                'reference_code' => $data['reference_code'] ?? null,
                'transaction_date' => $transactionDate,
                'created_by' => $data['created_by'],
            ]);

            $this->ledgerStates->updateState(
                $chamaId,
                $transactionId,
                $closingBalance,
                $cumulativeCost,
                $transactionHash
            );

            return $transactionId;
        });
    }

    public function rebuild(int $chamaId): void
    {
        Database::transaction(function () use ($chamaId): void {
            $openingBalance = $this->openingBalance($chamaId);
            $this->ledgerStates->ensureExists($chamaId, $openingBalance);
            $this->ledgerStates->lockForChama($chamaId);

            $runningBalance = round($openingBalance, 2);
            $cumulativeCost = 0.0;
            $previousHash = null;
            $latestTransactionId = null;

            foreach ($this->transactions->orderedByChama($chamaId) as $transaction) {
                $amount = round((float) $transaction['amount'], 2);
                $transactionCost = round((float) $transaction['transaction_cost'], 2);
                $signedAmount = (string) $transaction['entry_type'] === 'credit' ? $amount : -$amount;
                $netAmount = round($signedAmount - $transactionCost, 2);
                $opening = $runningBalance;
                $closing = round($opening + $netAmount, 2);
                $cumulativeCost = round($cumulativeCost + $transactionCost, 2);

                $transactionHash = $this->calculateHash([
                    'user_id' => (int) ($transaction['created_by'] ?? 0),
                    'amount' => $amount,
                    'timestamp' => (string) $transaction['transaction_date'],
                    'previous_transaction_hash' => $previousHash ?? '',
                    'entry_type' => (string) $transaction['entry_type'],
                    'source_type' => (string) ($transaction['source_type'] ?? ''),
                    'source_id' => $transaction['source_id'] ?? null,
                ]);

                $this->transactions->updateLedgerState(
                    (int) $transaction['id'],
                    $netAmount,
                    $opening,
                    $closing,
                    $cumulativeCost,
                    $previousHash,
                    $transactionHash
                );

                $runningBalance = $closing;
                $previousHash = $transactionHash;
                $latestTransactionId = (int) $transaction['id'];
            }

            $this->ledgerStates->updateState(
                $chamaId,
                $latestTransactionId,
                $runningBalance,
                $cumulativeCost,
                $previousHash
            );
        });
    }

    public function calculateHash(array $payload): string
    {
        return hash('sha256', json_encode([
            'user_id' => (int) ($payload['user_id'] ?? 0),
            'amount' => number_format((float) ($payload['amount'] ?? 0), 2, '.', ''),
            'timestamp' => (string) ($payload['timestamp'] ?? ''),
            'previous_transaction_hash' => (string) ($payload['previous_transaction_hash'] ?? ''),
            'entry_type' => (string) ($payload['entry_type'] ?? ''),
            'source_type' => (string) ($payload['source_type'] ?? ''),
            'source_id' => $payload['source_id'] ?? null,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function lockLedgerState(int $chamaId): array
    {
        $openingBalance = $this->openingBalance($chamaId);
        $this->ledgerStates->ensureExists($chamaId, $openingBalance);

        $state = $this->ledgerStates->lockForChama($chamaId);

        if ($state === null) {
            throw new RuntimeException('Ledger state could not be initialized for this chama.');
        }

        return $state;
    }

    private function openingBalance(int $chamaId): float
    {
        $settings = $this->settings->findByChama($chamaId);

        return round((float) ($settings['opening_balance'] ?? 0), 2);
    }

    private function assertBalanceSheetWillBalance(int $chamaId, float $amount, float $transactionCost, string $entryType, string $transactionDate): void
    {
        $signedAmount = $entryType === 'credit' ? $amount : -$amount;
        $netCashMovement = round($signedAmount - $transactionCost, 2);
        $projection = (new ReportService())->projectedBalanceSheetAfterLedgerEntry(
            $chamaId,
            $netCashMovement,
            $transactionCost,
            $transactionDate
        );

        if (!($projection['is_balanced'] ?? false)) {
            $difference = number_format((float) ($projection['difference'] ?? 0), 2);

            throw new RuntimeException(
                'Transaction rejected: the balance sheet would not balance after posting this entry. '
                . 'Please check the amount, transaction type, member, date, fees, and payment details. '
                . 'Projected difference: ' . $difference . '.'
            );
        }
    }
}
