<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\ChamaLedgerState;
use App\Models\Transaction;

final class LedgerIntegrityService
{
    private Transaction $transactions;
    private ChamaLedgerState $ledgerStates;
    private LedgerService $ledger;
    private ActivityLogService $activityLogs;

    public function __construct()
    {
        $this->transactions = new Transaction();
        $this->ledgerStates = new ChamaLedgerState();
        $this->ledger = new LedgerService();
        $this->activityLogs = new ActivityLogService();
    }

    public function verify(int $chamaId): array
    {
        $openingState = (new AccountingService())->openingState($chamaId);
        $openingBalance = round((float) ($openingState['opening_balance'] ?? 0), 2);
        $transactions = $this->transactions->orderedByChama($chamaId);
        $ledgerState = $this->ledgerStates->findByChama($chamaId);
        $runningBalance = $openingBalance;
        $cumulativeCost = 0.0;
        $previousHash = null;
        $anomalies = [];

        foreach ($transactions as $transaction) {
            $amount = round((float) ($transaction['amount'] ?? 0), 2);
            $transactionCost = round((float) ($transaction['transaction_cost'] ?? 0), 2);
            $entryType = (string) ($transaction['entry_type'] ?? '');
            $signedAmount = $entryType === 'credit' ? $amount : -$amount;
            $expectedNetAmount = round($signedAmount - $transactionCost, 2);
            $expectedOpeningBalance = $runningBalance;
            $expectedClosingBalance = round($expectedOpeningBalance + $expectedNetAmount, 2);
            $cumulativeCost = round($cumulativeCost + $transactionCost, 2);
            $expectedHash = $this->ledger->calculateHash([
                'user_id' => (int) ($transaction['created_by'] ?? 0),
                'amount' => $amount,
                'timestamp' => (string) ($transaction['transaction_date'] ?? ''),
                'previous_transaction_hash' => $previousHash ?? '',
                'entry_type' => $entryType,
                'source_type' => (string) ($transaction['source_type'] ?? ''),
                'source_id' => $transaction['source_id'] ?? null,
            ]);

            if (abs(((float) ($transaction['opening_balance'] ?? $expectedOpeningBalance)) - $expectedOpeningBalance) > 0.009) {
                $anomalies[] = $this->anomaly('opening_balance_mismatch', $transaction, [
                    'expected' => $expectedOpeningBalance,
                    'actual' => (float) ($transaction['opening_balance'] ?? 0),
                ]);
            }

            if (abs(((float) ($transaction['net_amount'] ?? $expectedNetAmount)) - $expectedNetAmount) > 0.009) {
                $anomalies[] = $this->anomaly('net_amount_mismatch', $transaction, [
                    'expected' => $expectedNetAmount,
                    'actual' => (float) ($transaction['net_amount'] ?? 0),
                ]);
            }

            if (abs(((float) ($transaction['closing_balance'] ?? $transaction['balance_after'] ?? $expectedClosingBalance)) - $expectedClosingBalance) > 0.009) {
                $anomalies[] = $this->anomaly('closing_balance_mismatch', $transaction, [
                    'expected' => $expectedClosingBalance,
                    'actual' => (float) ($transaction['closing_balance'] ?? $transaction['balance_after'] ?? 0),
                ]);
            }

            if (abs(((float) ($transaction['cumulative_transaction_cost'] ?? $cumulativeCost)) - $cumulativeCost) > 0.009) {
                $anomalies[] = $this->anomaly('cumulative_cost_mismatch', $transaction, [
                    'expected' => $cumulativeCost,
                    'actual' => (float) ($transaction['cumulative_transaction_cost'] ?? 0),
                ]);
            }

            if (($transaction['previous_transaction_hash'] ?? null) !== $previousHash) {
                $anomalies[] = $this->anomaly('previous_hash_mismatch', $transaction, [
                    'expected' => $previousHash,
                    'actual' => $transaction['previous_transaction_hash'] ?? null,
                ]);
            }

            if (($transaction['transaction_hash'] ?? null) !== $expectedHash) {
                $anomalies[] = $this->anomaly('transaction_hash_mismatch', $transaction, [
                    'expected' => $expectedHash,
                    'actual' => $transaction['transaction_hash'] ?? null,
                ]);
            }

            $runningBalance = $expectedClosingBalance;
            $previousHash = $expectedHash;
        }

        if ($ledgerState === null) {
            $anomalies[] = [
                'type' => 'missing_ledger_state',
                'message' => 'No ledger state row was found for this chama.',
            ];
        } else {
            if (abs(((float) ($ledgerState['current_balance'] ?? 0)) - $runningBalance) > 0.009) {
                $anomalies[] = [
                    'type' => 'ledger_state_balance_mismatch',
                    'message' => 'Ledger state balance does not match the recomputed balance.',
                    'expected' => $runningBalance,
                    'actual' => (float) ($ledgerState['current_balance'] ?? 0),
                ];
            }

            if (abs(((float) ($ledgerState['cumulative_transaction_cost'] ?? 0)) - $cumulativeCost) > 0.009) {
                $anomalies[] = [
                    'type' => 'ledger_state_cost_mismatch',
                    'message' => 'Ledger state cumulative cost does not match the recomputed cumulative cost.',
                    'expected' => $cumulativeCost,
                    'actual' => (float) ($ledgerState['cumulative_transaction_cost'] ?? 0),
                ];
            }

            if (($ledgerState['last_transaction_hash'] ?? null) !== $previousHash) {
                $anomalies[] = [
                    'type' => 'ledger_state_hash_mismatch',
                    'message' => 'Ledger state last hash does not match the recomputed hash chain tail.',
                    'expected' => $previousHash,
                    'actual' => $ledgerState['last_transaction_hash'] ?? null,
                ];
            }
        }

        $anomalies = array_merge($anomalies, $this->verifyContributionAllocations($chamaId));
        $anomalies = array_merge($anomalies, $this->verifySourceLinkage($chamaId));

        if ($anomalies !== []) {
            $this->activityLogs->log([
                'chama_id' => $chamaId,
                'category' => 'finance',
                'action' => 'ledger_integrity_failed',
                'severity' => 'warning',
                'subject_type' => 'ledger',
                'message' => 'Ledger integrity verification detected anomalies.',
                'context' => [
                    'anomaly_count' => count($anomalies),
                    'sample' => array_slice($anomalies, 0, 5),
                ],
            ]);
        }

        return [
            'verified_at' => date('Y-m-d H:i:s'),
            'chama_id' => $chamaId,
            'opening_balance' => $openingBalance,
            'recomputed_closing_balance' => $runningBalance,
            'transaction_count' => count($transactions),
            'anomaly_count' => count($anomalies),
            'healthy' => $anomalies === [],
            'anomalies' => $anomalies,
        ];
    }

    private function verifyContributionAllocations(int $chamaId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, amount, due_covered_amount, loan_applied_amount, savings_applied_amount
             FROM contributions
             WHERE chama_id = :chama_id
             AND is_reversed = 0'
        );
        $statement->execute(['chama_id' => $chamaId]);
        $anomalies = [];

        foreach ($statement->fetchAll() as $row) {
            $amount = round((float) ($row['amount'] ?? 0), 2);
            $allocated = round(
                (float) ($row['due_covered_amount'] ?? 0)
                + (float) ($row['loan_applied_amount'] ?? 0)
                + (float) ($row['savings_applied_amount'] ?? 0),
                2
            );

            if (abs($amount - $allocated) > 0.009) {
                $anomalies[] = [
                    'type' => 'contribution_allocation_mismatch',
                    'message' => 'Contribution allocation totals do not match the recorded amount.',
                    'source_type' => 'contribution',
                    'source_id' => (int) $row['id'],
                    'expected' => $amount,
                    'actual' => $allocated,
                ];
            }
        }

        return $anomalies;
    }

    private function verifySourceLinkage(int $chamaId): array
    {
        $anomalies = [];
        $pdo = Database::connection();

        $checks = [
            [
                'type' => 'missing_contribution_ledger_entry',
                'message' => 'A contribution record is missing its ledger transaction.',
                'sql' => "SELECT c.id AS source_id
                          FROM contributions c
                          LEFT JOIN transactions t
                            ON t.source_type = 'contribution'
                           AND t.source_id = c.id
                          WHERE c.chama_id = :chama_id
                          AND c.is_reversed = 0
                          AND t.id IS NULL",
            ],
            [
                'type' => 'missing_repayment_ledger_entry',
                'message' => 'A posted repayment record is missing its ledger transaction.',
                'sql' => "SELECT r.id AS source_id
                          FROM repayments r
                          LEFT JOIN transactions t
                            ON t.source_type = 'loan_repayment'
                           AND t.source_id = r.id
                          WHERE r.chama_id = :chama_id
                          AND r.is_reversed = 0
                          AND r.ledger_posted = 1
                          AND t.id IS NULL",
            ],
            [
                'type' => 'missing_loan_disbursement_ledger_entry',
                'message' => 'A disbursed loan record is missing its ledger transaction.',
                'sql' => "SELECT l.id AS source_id
                          FROM loans l
                          LEFT JOIN transactions t
                            ON t.source_type = 'loan_disbursement'
                           AND t.source_id = l.id
                          WHERE l.chama_id = :chama_id
                          AND l.status IN ('approved', 'disbursed', 'closed')
                          AND l.is_opening_balance = 0
                          AND t.id IS NULL",
            ],
        ];

        foreach ($checks as $check) {
            $statement = $pdo->prepare($check['sql']);
            $statement->execute(['chama_id' => $chamaId]);

            foreach ($statement->fetchAll() as $row) {
                $anomalies[] = [
                    'type' => $check['type'],
                    'message' => $check['message'],
                    'source_id' => (int) $row['source_id'],
                ];
            }
        }

        return $anomalies;
    }

    private function anomaly(string $type, array $transaction, array $details): array
    {
        return [
            'type' => $type,
            'message' => 'Transaction #' . (int) $transaction['id'] . ' failed ledger verification.',
            'transaction_id' => (int) $transaction['id'],
            'source_type' => (string) ($transaction['source_type'] ?? ''),
            'source_id' => $transaction['source_id'] !== null ? (int) $transaction['source_id'] : null,
            'details' => $details,
        ];
    }
}
