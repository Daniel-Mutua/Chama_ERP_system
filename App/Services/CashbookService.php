<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class CashbookService
{
    private const SOURCE_TYPES = [
        'contribution',
        'loan_disbursement',
        'loan_repayment',
        'expense',
        'merry_go_round_payout',
        'adjustment',
    ];

    private const PAYMENT_METHODS = [
        'cash',
        'mpesa',
        'bank',
        'cheque',
    ];

    public function resolveFilters(int $chamaId, array $input): array
    {
        $defaults = $this->defaultDateRange($chamaId);
        $dateFrom = $this->normalizeDate((string) ($input['date_from'] ?? ''), $defaults['date_from']);
        $dateTo = $this->normalizeDate((string) ($input['date_to'] ?? ''), $defaults['date_to']);

        if ($dateTo < $dateFrom) {
            $dateTo = $dateFrom;
        }

        $memberIdRaw = trim((string) ($input['member_id'] ?? ''));
        $memberId = ctype_digit($memberIdRaw) && (int) $memberIdRaw > 0 ? (int) $memberIdRaw : null;

        $sourceType = strtolower(trim((string) ($input['source_type'] ?? '')));
        if (!in_array($sourceType, self::SOURCE_TYPES, true)) {
            $sourceType = '';
        }

        $paymentMethod = strtolower(trim((string) ($input['payment_method'] ?? '')));
        if (!in_array($paymentMethod, self::PAYMENT_METHODS, true)) {
            $paymentMethod = '';
        }

        return [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'member_id' => $memberId,
            'source_type' => $sourceType,
            'payment_method' => $paymentMethod,
        ];
    }

    public function data(int $chamaId, array $rawFilters): array
    {
        $filters = $this->resolveFilters($chamaId, $rawFilters);
        $openingBalance = $this->openingBalanceAtDate($chamaId, $filters);
        $transactions = $this->transactionsForPeriod($chamaId, $filters);
        $rows = [[
            'event_at' => $filters['date_from'] . ' 00:00:00',
            'event_date' => $filters['date_from'],
            'particulars' => 'Opening balance brought forward',
            'reference' => null,
            'receipt' => null,
            'payment' => null,
            'transaction_cost' => null,
            'running_balance' => $openingBalance,
            'source_type' => 'opening_balance',
            'source_label' => 'Opening balance',
            'payment_method' => null,
            'member_name' => null,
        ]];

        $totalReceipts = 0.0;
        $totalPayments = 0.0;
        $totalTransactionCost = 0.0;
        $runningBalance = $openingBalance;

        foreach ($transactions as $transaction) {
            $amount = (float) $transaction['amount'];
            $transactionCost = (float) $transaction['transaction_cost'];
            $receipt = $transaction['entry_type'] === 'credit' ? $amount : null;
            $payment = $transaction['entry_type'] === 'debit' ? $amount : null;
            $resolvedReference = trim((string) ($transaction['resolved_reference'] ?? ''));
            $netEffect = ($transaction['entry_type'] === 'credit' ? $amount : -$amount) - $transactionCost;
            $runningBalance = round($runningBalance + $netEffect, 2);

            $rows[] = [
                'event_at' => (string) $transaction['transaction_date'],
                'event_date' => date('Y-m-d', strtotime((string) $transaction['transaction_date'])),
                'particulars' => (string) $transaction['description'],
                'reference' => $resolvedReference !== '' ? $resolvedReference : null,
                'receipt' => $receipt,
                'payment' => $payment,
                'transaction_cost' => $transactionCost,
                'running_balance' => $runningBalance,
                'source_type' => (string) $transaction['source_type'],
                'source_label' => $this->sourceLabel((string) $transaction['source_type']),
                'payment_method' => ($transaction['payment_method'] ?? null) !== null ? (string) $transaction['payment_method'] : null,
                'member_name' => ($transaction['full_name'] ?? null) !== null ? (string) $transaction['full_name'] : null,
            ];

            $totalReceipts += $receipt ?? 0.0;
            $totalPayments += $payment ?? 0.0;
            $totalTransactionCost += $transactionCost;
        }

        return [
            'filters' => $filters,
            'rows' => $rows,
            'summary' => [
                'opening_balance' => round($openingBalance, 2),
                'total_receipts' => round($totalReceipts, 2),
                'total_payments' => round($totalPayments, 2),
                'total_transaction_cost' => round($totalTransactionCost, 2),
                'closing_balance' => round($runningBalance, 2),
                'transaction_count' => count($transactions),
            ],
            'source_type_options' => self::SOURCE_TYPES,
            'payment_method_options' => self::PAYMENT_METHODS,
        ];
    }

    private function openingBalanceAtDate(int $chamaId, array $filters): float
    {
        if ($this->hasScopedFilters($filters)) {
            $where = [
                't.chama_id = :chama_id',
                't.transaction_date < :start_boundary',
            ];
            $params = [
                'chama_id' => $chamaId,
                'start_boundary' => $filters['date_from'] . ' 00:00:00',
            ];

            $this->appendScopedFilters($where, $params, $filters);

            $statement = Database::connection()->prepare(
                "SELECT COALESCE(SUM(
                    (CASE WHEN t.entry_type = 'credit' THEN t.amount ELSE -t.amount END) - COALESCE(t.transaction_cost, 0)
                ), 0) AS aggregate
                 FROM transactions t
                 LEFT JOIN contributions c ON t.source_type = 'contribution' AND c.id = t.source_id
                 LEFT JOIN repayments r ON t.source_type = 'loan_repayment' AND r.id = t.source_id
                 LEFT JOIN loans l ON t.source_type = 'loan_disbursement' AND l.id = t.source_id
                 WHERE " . implode(' AND ', $where)
            );
            $statement->execute($params);
            $row = $statement->fetch();

            return (float) ($row['aggregate'] ?? 0);
        }

        $statement = Database::connection()->prepare(
            'SELECT balance_after
             FROM transactions
             WHERE chama_id = :chama_id
             AND transaction_date < :start_boundary
             ORDER BY transaction_date DESC, id DESC
             LIMIT 1'
        );
        $statement->execute([
            'chama_id' => $chamaId,
            'start_boundary' => $filters['date_from'] . ' 00:00:00',
        ]);
        $row = $statement->fetch();

        if ($row !== false) {
            return (float) ($row['balance_after'] ?? 0);
        }

        return (float) ((new AccountingService())->openingState($chamaId)['opening_balance'] ?? 0);
    }

    private function transactionsForPeriod(int $chamaId, array $filters): array
    {
        $where = [
            't.chama_id = :chama_id',
            't.transaction_date >= :start_boundary',
            't.transaction_date < :end_boundary',
        ];
        $params = [
            'chama_id' => $chamaId,
            'start_boundary' => $filters['date_from'] . ' 00:00:00',
            'end_boundary' => date('Y-m-d', strtotime($filters['date_to'] . ' +1 day')) . ' 00:00:00',
        ];

        $this->appendScopedFilters($where, $params, $filters);

        $statement = Database::connection()->prepare(
            "SELECT t.id,
                    t.transaction_date,
                    t.description,
                    t.entry_type,
                    t.amount,
                    t.transaction_cost,
                    t.balance_after,
                    t.source_type,
                    t.reference_code,
                    m.full_name,
                    COALESCE(c.payment_method, r.payment_method, l.payment_method) AS payment_method,
                    COALESCE(c.reference_no, r.reference_no, l.reference_no, t.reference_code) AS resolved_reference
             FROM transactions t
             LEFT JOIN members m ON m.id = t.member_id
             LEFT JOIN contributions c ON t.source_type = 'contribution' AND c.id = t.source_id
             LEFT JOIN repayments r ON t.source_type = 'loan_repayment' AND r.id = t.source_id
             LEFT JOIN loans l ON t.source_type = 'loan_disbursement' AND l.id = t.source_id
             WHERE " . implode(' AND ', $where) . '
             ORDER BY t.transaction_date ASC, t.id ASC'
        );
        $statement->execute($params);

        return $statement->fetchAll();
    }

    private function defaultDateRange(int $chamaId): array
    {
        $opening = (new AccountingService())->openingState($chamaId);
        $defaultFrom = (string) ($opening['opening_balance_date'] ?? '');

        if ($defaultFrom === '') {
            $statement = Database::connection()->prepare(
                'SELECT DATE(MIN(transaction_date)) AS earliest_date
                 FROM transactions
                 WHERE chama_id = :chama_id'
            );
            $statement->execute(['chama_id' => $chamaId]);
            $row = $statement->fetch();
            $defaultFrom = (string) ($row['earliest_date'] ?? '');
        }

        if ($defaultFrom === '') {
            $defaultFrom = date('Y-m-d');
        }

        return [
            'date_from' => $defaultFrom,
            'date_to' => date('Y-m-d'),
        ];
    }

    private function normalizeDate(string $value, string $fallback): string
    {
        $normalized = trim($value);

        if ($normalized === '') {
            return $fallback;
        }

        $date = \DateTimeImmutable::createFromFormat('Y-m-d', $normalized);

        if ($date === false || $date->format('Y-m-d') !== $normalized) {
            return $fallback;
        }

        return $normalized;
    }

    private function sourceLabel(string $sourceType): string
    {
        return match ($sourceType) {
            'contribution' => 'Contribution',
            'loan_disbursement' => 'Loan disbursement',
            'loan_repayment' => 'Loan repayment',
            'expense' => 'Expense',
            'merry_go_round_payout' => 'Merry-go-round payout',
            'adjustment' => 'Adjustment',
            default => ucfirst(str_replace('_', ' ', $sourceType)),
        };
    }

    private function hasScopedFilters(array $filters): bool
    {
        return $filters['member_id'] !== null
            || $filters['source_type'] !== ''
            || $filters['payment_method'] !== '';
    }

    private function appendScopedFilters(array &$where, array &$params, array $filters): void
    {
        if ($filters['member_id'] !== null) {
            $where[] = 't.member_id = :member_id';
            $params['member_id'] = $filters['member_id'];
        }

        if ($filters['source_type'] !== '') {
            $where[] = 't.source_type = :source_type';
            $params['source_type'] = $filters['source_type'];
        }

        if ($filters['payment_method'] !== '') {
            $where[] = 'COALESCE(c.payment_method, r.payment_method, l.payment_method) = :payment_method';
            $params['payment_method'] = $filters['payment_method'];
        }
    }
}
