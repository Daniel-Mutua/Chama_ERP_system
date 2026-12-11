<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Contribution;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Transaction;

final class DashboardService
{
    public function summary(int $chamaId): array
    {
        $transactionModel = new Transaction();
        $contributionModel = new Contribution();
        $memberModel = new Member();
        $loanModel = new Loan();
        $accountingService = new AccountingService();
        $openingState = $accountingService->openingState($chamaId);

        return [
            'total_savings' => $this->resolveBalance($chamaId, $transactionModel, $accountingService),
            'total_contributions' => $contributionModel->sumByChama($chamaId),
            'monthly_contributions' => $contributionModel->sumCurrentMonth($chamaId),
            'members_count' => $memberModel->countActiveByChama($chamaId),
            'active_loans' => $loanModel->countActiveByChama($chamaId),
            'outstanding_loan_balance' => $loanModel->outstandingBalanceByChama($chamaId),
            'total_transaction_cost' => $transactionModel->latestCumulativeCostByChama($chamaId),
            'opening_balance' => $openingState,
            'recent_transactions' => $transactionModel->recentByChama($chamaId),
            'charts' => [
                'balance_trend' => $this->balanceTrend($chamaId, $openingState),
                'monthly_contributions' => $this->monthlyContributionTrend($chamaId, $openingState),
            ],
        ];
    }

    private function resolveBalance(int $chamaId, Transaction $transactions, AccountingService $accountingService): float
    {
        if ($transactions->countByChama($chamaId) > 0) {
            return $transactions->balanceByChama($chamaId);
        }

        return (float) $accountingService->openingState($chamaId)['opening_balance'];
    }

    private function balanceTrend(int $chamaId, array $openingState): array
    {
        $statement = Database::connection()->prepare(
            'SELECT transaction_date, COALESCE(closing_balance, balance_after) AS ledger_balance, description
             FROM transactions
             WHERE chama_id = :chama_id
             ORDER BY transaction_date ASC, id ASC'
        );
        $statement->execute(['chama_id' => $chamaId]);
        $rows = $statement->fetchAll();
        $points = [];

        foreach ($rows as $row) {
            $dateKey = date('Y-m-d', strtotime((string) $row['transaction_date']));
            $points[$dateKey] = [
                'label' => date('d M', strtotime($dateKey)),
                'value' => (float) $row['ledger_balance'],
            ];
        }

        if ($points === [] && !empty($openingState['opening_balance_date'])) {
            $points[] = [
                'label' => date('d M', strtotime((string) $openingState['opening_balance_date'])),
                'value' => (float) ($openingState['opening_balance'] ?? 0),
            ];
        } else {
            $points = array_values($points);
        }

        $points = array_slice($points, -8);

        return [
            'labels' => array_map(static fn (array $point): string => $point['label'], $points),
            'values' => array_map(static fn (array $point): float => $point['value'], $points),
        ];
    }

    private function monthlyContributionTrend(int $chamaId, array $openingState): array
    {
        $months = $this->monthWindow((string) ($openingState['opening_balance_date'] ?? ''), 6);

        if ($months === []) {
            return ['labels' => [], 'values' => []];
        }

        $startMonth = array_key_first($months);
        $endMonth = array_key_last($months);
        $statement = Database::connection()->prepare(
            "SELECT DATE_FORMAT(contribution_date, '%Y-%m-01') AS month_key,
                    COALESCE(SUM(amount), 0) AS aggregate
             FROM contributions
             WHERE chama_id = :chama_id
             AND is_reversed = 0
             AND contribution_date >= :start_date
             AND contribution_date < :end_boundary
             GROUP BY month_key
             ORDER BY month_key ASC"
        );
        $statement->execute([
            'chama_id' => $chamaId,
            'start_date' => $startMonth,
            'end_boundary' => date('Y-m-d', strtotime($endMonth . ' +1 month')),
        ]);

        foreach ($statement->fetchAll() as $row) {
            $months[(string) $row['month_key']] = (float) $row['aggregate'];
        }

        return [
            'labels' => array_map(static fn (string $month): string => date('M Y', strtotime($month)), array_keys($months)),
            'values' => array_values($months),
        ];
    }

    private function monthWindow(string $openingDate, int $limit): array
    {
        $currentMonth = date('Y-m-01');
        $startMonth = $openingDate !== ''
            ? date('Y-m-01', strtotime($openingDate))
            : date('Y-m-01', strtotime('-' . max(0, $limit - 1) . ' months'));
        $minimumWindowStart = date('Y-m-01', strtotime($currentMonth . ' -' . max(0, $limit - 1) . ' months'));

        if ($startMonth < $minimumWindowStart) {
            $startMonth = $minimumWindowStart;
        }

        if ($startMonth > $currentMonth) {
            $startMonth = $currentMonth;
        }

        $months = [];
        $cursor = $startMonth;

        while ($cursor <= $currentMonth) {
            $months[$cursor] = 0.0;
            $cursor = date('Y-m-01', strtotime($cursor . ' +1 month'));
        }

        return $months;
    }
}
