<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Loan;
use App\Models\MemberMonthlyDue;

final class ReportService
{
    private const DEFAULT_POLICY_CUTOVER_DATE = '2026-04-10';

    public function memberSummaries(int $chamaId): array
    {
        $statement = Database::connection()->prepare(
            "SELECT m.id,
                    m.full_name,
                    m.status,
                    COALESCE(s.savings_balance, 0) AS savings_balance,
                    COALESCE(d.monthly_due_outstanding_amount, 0) AS monthly_due_outstanding_amount,
                    CASE
                        WHEN m.registration_fee_required = 1 AND m.joined_at IS NOT NULL
                            THEN GREATEST(m.registration_fee_amount - COALESCE(f.total_fee_paid, 0), 0)
                        ELSE 0
                    END AS registration_fee_outstanding_amount,
                    COALESCE(f.total_fee_paid, 0) AS registration_fee_paid_amount,
                    COALESCE(l.loan_outstanding_amount, 0) AS loan_outstanding_amount
             FROM members m
              LEFT JOIN (
                 SELECT member_id, SUM(savings_applied_amount) AS savings_balance
                 FROM contributions
                WHERE chama_id = :savings_chama_id
                AND is_reversed = 0
                GROUP BY member_id
              ) s ON s.member_id = m.id
              LEFT JOIN (
                 SELECT member_id, SUM(due_amount - covered_amount) AS monthly_due_outstanding_amount
                 FROM member_monthly_dues
                 WHERE chama_id = :dues_chama_id
                 GROUP BY member_id
              ) d ON d.member_id = m.id
              LEFT JOIN (
                 SELECT member_id,
                        SUM(registration_fee_applied_amount) AS total_fee_paid
                 FROM contributions
                 WHERE chama_id = :fees_chama_id
                 AND is_reversed = 0
                 GROUP BY member_id
              ) f ON f.member_id = m.id
              LEFT JOIN (
                 SELECT l.member_id,
                        SUM(GREATEST(l.total_payable - COALESCE(r.total_repaid, 0), 0)) AS loan_outstanding_amount
                 FROM loans l
                LEFT JOIN (
                    SELECT loan_id, SUM(amount) AS total_repaid
                    FROM repayments
                    WHERE is_reversed = 0
                    GROUP BY loan_id
                ) r ON r.loan_id = l.id
                WHERE l.chama_id = :loans_chama_id
                AND l.status IN ('approved', 'disbursed', 'closed')
                GROUP BY l.member_id
             ) l ON l.member_id = m.id
             WHERE m.chama_id = :members_chama_id
             ORDER BY FIELD(m.status, 'active', 'invited', 'inactive'),
                       COALESCE(l.loan_outstanding_amount, 0) DESC,
                       COALESCE(d.monthly_due_outstanding_amount, 0)
                           + CASE
                               WHEN m.registration_fee_required = 1 AND m.joined_at IS NOT NULL
                                   THEN GREATEST(m.registration_fee_amount - COALESCE(f.total_fee_paid, 0), 0)
                               ELSE 0
                             END DESC,
                       COALESCE(s.savings_balance, 0) DESC,
                       m.full_name ASC"
        );
        $statement->execute([
            'savings_chama_id' => $chamaId,
            'dues_chama_id' => $chamaId,
            'fees_chama_id' => $chamaId,
            'loans_chama_id' => $chamaId,
            'members_chama_id' => $chamaId,
        ]);

        $rows = $statement->fetchAll();

        return array_map(static function (array $row): array {
            $savingsBalance = (float) $row['savings_balance'];
            $monthlyDueOutstanding = (float) $row['monthly_due_outstanding_amount'];
            $registrationFeeOutstanding = (float) $row['registration_fee_outstanding_amount'];
            $dueOutstanding = $monthlyDueOutstanding + $registrationFeeOutstanding;
            $loanOutstanding = (float) $row['loan_outstanding_amount'];

            return [
                'id' => (int) $row['id'],
                'full_name' => $row['full_name'],
                'status' => $row['status'],
                'savings_balance' => $savingsBalance,
                'monthly_due_outstanding_amount' => $monthlyDueOutstanding,
                'registration_fee_outstanding_amount' => $registrationFeeOutstanding,
                'registration_fee_paid_amount' => (float) $row['registration_fee_paid_amount'],
                'due_outstanding_amount' => $dueOutstanding,
                'loan_outstanding_amount' => $loanOutstanding,
                'total_required_amount' => $dueOutstanding + $loanOutstanding,
                'net_member_position' => $savingsBalance - $loanOutstanding - $dueOutstanding,
            ];
        }, $rows);
    }

    public function memberSummary(int $chamaId, int $memberId): ?array
    {
        foreach ($this->memberSummaries($chamaId) as $member) {
            if ((int) $member['id'] === $memberId) {
                return $member;
            }
        }

        return null;
    }

    public function memberStatement(int $chamaId, int $memberId, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $pdo = Database::connection();
        $events = [];
        $filters = $this->normalizeMemberStatementDateRange($dateFrom, $dateTo);

        $contributionSql = "SELECT contribution_date AS event_date,
                    CONCAT(contribution_date, ' 09:00:00') AS event_at,
                    'Contribution' AS entry_type,
                    amount AS paid_in,
                    NULL AS paid_out,
                    NULL AS interest,
                    reference_no,
                    notes,
                    schedule_type,
                    due_covered_amount,
                    registration_fee_applied_amount,
                    loan_applied_amount,
                    savings_applied_amount
             FROM contributions
             WHERE chama_id = :chama_id
             AND member_id = :member_id
             AND is_reversed = 0";

        if ($filters['date_from'] !== null) {
            $contributionSql .= ' AND contribution_date >= :date_from';
        }

        if ($filters['date_to'] !== null) {
            $contributionSql .= ' AND contribution_date <= :date_to';
        }

        $contributions = $pdo->prepare($contributionSql);
        $contributions->execute([
            'chama_id' => $chamaId,
            'member_id' => $memberId,
            ...$this->memberStatementDateParams($filters),
        ]);
        $events = array_merge($events, $contributions->fetchAll());

        $repaymentSql = "SELECT payment_date AS event_date,
                    CONCAT(payment_date, ' 13:00:00') AS event_at,
                    'Loan repayment' AS entry_type,
                    amount AS paid_in,
                    NULL AS paid_out,
                    NULL AS interest,
                    reference_no,
                    notes,
                    NULL AS schedule_type,
                    NULL AS due_covered_amount,
                    NULL AS registration_fee_applied_amount,
                    amount AS loan_applied_amount,
                    NULL AS savings_applied_amount
             FROM repayments
             WHERE chama_id = :chama_id
             AND member_id = :member_id
             AND is_reversed = 0
             AND ledger_posted = 1";

        if ($filters['date_from'] !== null) {
            $repaymentSql .= ' AND payment_date >= :date_from';
        }

        if ($filters['date_to'] !== null) {
            $repaymentSql .= ' AND payment_date <= :date_to';
        }

        $repayments = $pdo->prepare($repaymentSql);
        $repayments->execute([
            'chama_id' => $chamaId,
            'member_id' => $memberId,
            ...$this->memberStatementDateParams($filters),
        ]);
        $events = array_merge($events, $repayments->fetchAll());

        $loanSql = "SELECT DATE(applied_at) AS event_date,
                    applied_at AS event_at,
                    'Loan disbursement' AS entry_type,
                    NULL AS paid_in,
                    principal_amount AS paid_out,
                    ROUND(total_payable - principal_amount, 2) AS interest,
                    reference_no,
                    notes,
                    NULL AS schedule_type,
                    NULL AS due_covered_amount,
                    NULL AS registration_fee_applied_amount,
                    NULL AS loan_applied_amount,
                    NULL AS savings_applied_amount
             FROM loans
             WHERE chama_id = :chama_id
             AND member_id = :member_id
             AND status <> 'reversed'
             AND status IN ('approved', 'disbursed', 'closed')";

        if ($filters['date_from'] !== null) {
            $loanSql .= ' AND DATE(applied_at) >= :date_from';
        }

        if ($filters['date_to'] !== null) {
            $loanSql .= ' AND DATE(applied_at) <= :date_to';
        }

        $loans = $pdo->prepare($loanSql);
        $loans->execute([
            'chama_id' => $chamaId,
            'member_id' => $memberId,
            ...$this->memberStatementDateParams($filters),
        ]);
        $events = array_merge($events, $loans->fetchAll());

        usort($events, static function (array $left, array $right): int {
            $comparison = strcmp((string) $right['event_at'], (string) $left['event_at']);

            if ($comparison !== 0) {
                return $comparison;
            }

            return strcmp((string) $right['entry_type'], (string) $left['entry_type']);
        });

        return $events;
    }

    public function memberStatementFilters(int $chamaId, int $memberId, array $input = []): array
    {
        $defaults = $this->memberStatementDefaultRange($chamaId, $memberId);
        $allTime = $this->booleanLike($input['all_time'] ?? false);
        $dateFrom = $this->normalizeDate((string) ($input['date_from'] ?? ''), $defaults['date_from']);
        $dateTo = $this->normalizeDate((string) ($input['date_to'] ?? ''), $defaults['date_to']);

        if ($dateTo < $dateFrom) {
            $dateTo = $dateFrom;
        }

        return [
            'all_time' => $allTime,
            'date_from' => $allTime ? null : $dateFrom,
            'date_to' => $allTime ? null : $dateTo,
            'default_date_from' => $defaults['date_from'],
            'default_date_to' => $defaults['date_to'],
            'available_from' => $defaults['available_from'],
            'available_to' => $defaults['available_to'],
        ];
    }

    public function memberStatementExportPayload(int $chamaId, array $member, array $input = []): array
    {
        $memberId = (int) ($member['id'] ?? 0);
        $filters = $this->memberStatementFilters($chamaId, $memberId, $input);
        $rows = $this->memberStatement(
            $chamaId,
            $memberId,
            $filters['date_from'],
            $filters['date_to']
        );
        $orderedRows = array_reverse($rows);
        $snapshot = $this->memberSummary($chamaId, $memberId) ?? [
            'savings_balance' => 0.0,
            'due_outstanding_amount' => 0.0,
            'loan_outstanding_amount' => 0.0,
            'net_member_position' => 0.0,
        ];

        return [
            'report_type' => 'member_statement',
            'orientation' => 'landscape',
            'title' => 'Member Statement',
            'subtitle' => 'Member account statement showing paid in, paid out, interest, and allocation notes for the selected period.',
            'chama_name' => (string) ($member['chama_name'] ?? $member['chama'] ?? 'Chama'),
            'generated_on' => date('Y-m-d'),
            'member_name' => (string) ($member['full_name'] ?? 'Member'),
            'member_joined_at' => (string) ($member['joined_at'] ?? ''),
            'all_time' => $filters['all_time'],
            'period_from' => $filters['all_time'] ? null : $filters['date_from'],
            'period_to' => $filters['all_time'] ? null : $filters['date_to'],
            'filters' => [
                'member' => (string) ($member['full_name'] ?? 'Member'),
                'scope' => $filters['all_time'] ? 'All time' : 'Selected period',
                'available_from' => $filters['available_from'],
                'available_to' => $filters['available_to'],
            ],
            'summary' => [
                'entries' => count($orderedRows),
                'paid_in' => array_sum(array_map(static fn (array $row): float => (float) ($row['paid_in'] ?? 0), $orderedRows)),
                'paid_out' => array_sum(array_map(static fn (array $row): float => (float) ($row['paid_out'] ?? 0), $orderedRows)),
                'interest' => array_sum(array_map(static fn (array $row): float => (float) ($row['interest'] ?? 0), $orderedRows)),
                'savings_balance' => (float) ($snapshot['savings_balance'] ?? 0),
                'due_outstanding_amount' => (float) ($snapshot['due_outstanding_amount'] ?? 0),
                'loan_outstanding_amount' => (float) ($snapshot['loan_outstanding_amount'] ?? 0),
                'net_member_position' => (float) ($snapshot['net_member_position'] ?? 0),
            ],
            'rows' => array_map(function (array $row): array {
                $allocationParts = [];

                if ((float) ($row['due_covered_amount'] ?? 0) > 0) {
                    $allocationParts[] = 'Due ' . format_money($row['due_covered_amount']);
                }

                if ((float) ($row['registration_fee_applied_amount'] ?? 0) > 0) {
                    $allocationParts[] = 'Reg fee ' . format_money($row['registration_fee_applied_amount']);
                }

                if ((float) ($row['loan_applied_amount'] ?? 0) > 0 && ($row['entry_type'] ?? '') === 'Contribution') {
                    $allocationParts[] = 'Loan ' . format_money($row['loan_applied_amount']);
                }

                if ((float) ($row['savings_applied_amount'] ?? 0) > 0) {
                    $allocationParts[] = 'Savings ' . format_money($row['savings_applied_amount']);
                }

                return [
                    'date' => (string) ($row['event_date'] ?? ''),
                    'entry_type' => (string) ($row['entry_type'] ?? ''),
                    'schedule_type' => (string) ($row['schedule_type'] ?? ''),
                    'reference' => (string) ($row['reference_no'] ?? ''),
                    'paid_in' => $row['paid_in'] !== null ? (float) $row['paid_in'] : null,
                    'paid_out' => $row['paid_out'] !== null ? (float) $row['paid_out'] : null,
                    'interest' => $row['interest'] !== null ? (float) $row['interest'] : null,
                    'allocation' => implode(' | ', $allocationParts),
                    'notes' => (string) ($row['notes'] ?? ''),
                ];
            }, $orderedRows),
            'export_name' => $this->memberStatementExportName((string) ($member['full_name'] ?? 'Member'), $filters),
        ];
    }

    public function legacyCsvMatrix(int $chamaId): array
    {
        $members = $this->memberSummaries($chamaId);
        $eventBlocks = [];
        $maxRows = 0;

        foreach ($members as $member) {
            $events = $this->memberEvents($chamaId, (int) $member['id']);
            $eventBlocks[] = [
                'member' => $member,
                'events' => $events,
            ];
            $maxRows = max($maxRows, count($events));
        }

        $rows = [];
        $memberHeader = [];
        $columnHeader = [];

        foreach ($eventBlocks as $block) {
            $memberHeader[] = '';
            $memberHeader[] = $block['member']['full_name'];
            $memberHeader[] = '';
            $memberHeader[] = '';
            $memberHeader[] = '';
            $columnHeader[] = 'DATE';
            $columnHeader[] = 'PAID IN';
            $columnHeader[] = 'PAID OUT';
            $columnHeader[] = 'INTEREST';
            $columnHeader[] = '';
        }

        $rows[] = $memberHeader;
        $rows[] = $columnHeader;

        for ($index = 0; $index < $maxRows; $index++) {
            $row = [];

            foreach ($eventBlocks as $block) {
                $event = $block['events'][$index] ?? null;
                $row[] = $event !== null ? date('d-M-y', strtotime($event['event_date'])) : '';
                $row[] = $event !== null && $event['paid_in'] !== null ? $this->csvNumber($event['paid_in']) : '';
                $row[] = $event !== null && $event['paid_out'] !== null ? $this->csvNumber($event['paid_out']) : '';
                $row[] = $event !== null && $event['interest'] !== null ? $this->csvNumber($event['interest']) : '';
                $row[] = '';
            }

            $rows[] = $row;
        }

        return $rows;
    }

    public function legacyWorkbookPayload(int $chamaId): array
    {
        $members = $this->memberSummaries($chamaId);
        $palette = [
            ['header' => '#0f766e', 'subheader' => '#dff5f1', 'body' => '#f4fbfa', 'border' => '#6fc9bb', 'text' => '#0f172a'],
            ['header' => '#1d4ed8', 'subheader' => '#e2ecff', 'body' => '#f7f9ff', 'border' => '#91b5ff', 'text' => '#0f172a'],
            ['header' => '#b45309', 'subheader' => '#fff1df', 'body' => '#fffaf2', 'border' => '#f2bf81', 'text' => '#0f172a'],
            ['header' => '#7c3aed', 'subheader' => '#efe7ff', 'body' => '#faf7ff', 'border' => '#c3adff', 'text' => '#0f172a'],
            ['header' => '#be123c', 'subheader' => '#ffe2ea', 'body' => '#fff8fa', 'border' => '#f3a6b9', 'text' => '#0f172a'],
            ['header' => '#0f766e', 'subheader' => '#dff5f1', 'body' => '#f4fbfa', 'border' => '#6fc9bb', 'text' => '#0f172a'],
        ];

        $blocks = [];
        $maxRows = 0;

        foreach ($members as $index => $member) {
            $events = $this->memberEvents($chamaId, (int) $member['id']);
            $blocks[] = [
                'member' => $member,
                'events' => $events,
                'palette' => $palette[$index % count($palette)],
            ];
            $maxRows = max($maxRows, count($events));
        }

        return [
            'blocks' => $blocks,
            'max_rows' => $maxRows,
        ];
    }

    public function detailedRows(int $chamaId): array
    {
        $statement = Database::connection()->prepare(
            "SELECT transaction_date AS event_at,
                    DATE(transaction_date) AS event_date,
                    m.full_name,
                    t.source_type,
                    CASE WHEN t.entry_type = 'credit' THEN t.amount ELSE NULL END AS paid_in,
                    CASE WHEN t.entry_type = 'debit' THEN t.amount ELSE NULL END AS paid_out,
                    CASE
                        WHEN t.source_type = 'loan_disbursement' THEN COALESCE(l.total_payable - l.principal_amount, 0)
                        ELSE NULL
                    END AS interest,
                    t.reference_code,
                    t.transaction_cost,
                    t.net_amount,
                    COALESCE(t.closing_balance, t.balance_after) AS balance_after,
                    t.description
             FROM transactions t
             LEFT JOIN members m ON m.id = t.member_id
             LEFT JOIN loans l ON l.id = t.source_id AND t.source_type = 'loan_disbursement'
             WHERE t.chama_id = :chama_id
             ORDER BY t.transaction_date ASC, t.id ASC"
        );
        $statement->execute(['chama_id' => $chamaId]);

        $rows = $statement->fetchAll();
        $openingRows = $this->openingLoanRows($chamaId);

        foreach ($openingRows as $row) {
            array_unshift($rows, $row);
        }

        return $rows;
    }

    public function visualSummaryPayload(int $chamaId): array
    {
        $members = $this->memberSummaries($chamaId);

        return [
            'generated_at' => date('Y-m-d H:i:s'),
            'members' => $members,
            'charts' => [
                'monthly_flow' => $this->monthlyFlowChart($chamaId),
                'member_obligations' => $this->memberObligationsChart($members),
            ],
        ];
    }

    public function balanceSheet(int $chamaId): array
    {
        return $this->balanceSheetWithProjection($chamaId);
    }

    public function projectedBalanceSheetAfterLedgerEntry(int $chamaId, float $netCashMovement, float $transactionCost, string $transactionDate): array
    {
        $projection = [
            'net_cash_movement' => round($netCashMovement, 2),
            'transaction_cost' => 0.0,
        ];
        $opening = (new AccountingService())->openingState($chamaId);
        $policyCutoverDate = (string) ($opening['policy_cutover_date'] ?? self::DEFAULT_POLICY_CUTOVER_DATE);

        if (substr($transactionDate, 0, 10) >= $policyCutoverDate) {
            $projection['transaction_cost'] = round($transactionCost, 2);
        }

        return $this->balanceSheetWithProjection($chamaId, $projection);
    }

    private function balanceSheetWithProjection(int $chamaId, array $projection = []): array
    {
        $accountingService = new AccountingService();
        $dashboardService = new DashboardService();
        $loanModel = new Loan();
        $duesModel = new MemberMonthlyDue();
        $summary = $dashboardService->summary($chamaId);
        $opening = $accountingService->openingState($chamaId);

        $policyCutoverDate = (string) ($opening['policy_cutover_date'] ?? self::DEFAULT_POLICY_CUTOVER_DATE);
        $equityBroughtForward = (float) ($opening['equity_brought_forward'] ?? 0.0);
        $projectedCashMovement = round((float) ($projection['net_cash_movement'] ?? 0), 2);
        $projectedTransactionCost = round((float) ($projection['transaction_cost'] ?? 0), 2);
        $cashAtBank = round((float) $summary['total_savings'] + $projectedCashMovement, 2);
        $loanPrincipalReceivable = round($loanModel->principalOutstandingByChama($chamaId), 2);
        $totalAssets = round($cashAtBank + $loanPrincipalReceivable, 2);

        $memberSavingsPayable = $this->memberSavingsPayable($chamaId);
        $memberDueIncomeSinceCutover = round($this->memberDueIncomeSinceCutover($chamaId, $policyCutoverDate), 2);
        $registrationFeeIncomeSinceCutover = round($this->registrationFeeIncomeSinceCutover($chamaId, $policyCutoverDate), 2);
        $realizedInterestSinceCutover = round($loanModel->realizedInterestSinceDate($chamaId, $policyCutoverDate), 2);
        $expenseSinceCutover = round($this->expenseSinceCutover($chamaId, $policyCutoverDate), 2);
        $transactionCostSinceCutover = round($this->transactionCostSinceCutover($chamaId, $policyCutoverDate) + $projectedTransactionCost, 2);

        $totalLiabilities = round($memberSavingsPayable, 2);
        $totalEquity = round(
            $equityBroughtForward
            + $memberDueIncomeSinceCutover
            + $registrationFeeIncomeSinceCutover
            + $realizedInterestSinceCutover
            - $expenseSinceCutover
            - $transactionCostSinceCutover,
            2
        );
        $totalLiabilitiesAndEquity = round($totalLiabilities + $totalEquity, 2);
        $difference = round($totalAssets - $totalLiabilitiesAndEquity, 2);

        return [
            'assets' => [
                ['label' => 'Cash at bank', 'amount' => $cashAtBank],
                ['label' => 'Loan principal receivable', 'amount' => $loanPrincipalReceivable],
            ],
            'liabilities' => [
                ['label' => 'Member savings payable', 'amount' => $memberSavingsPayable],
            ],
            'equity' => [
                ['label' => 'Equity brought forward', 'amount' => $equityBroughtForward],
                ['label' => 'Member dues income since cutover', 'amount' => $memberDueIncomeSinceCutover],
                ['label' => 'Registration fee income since cutover', 'amount' => $registrationFeeIncomeSinceCutover],
                ['label' => 'Realized loan interest since cutover', 'amount' => $realizedInterestSinceCutover],
                ['label' => 'Less: expenses since cutover', 'amount' => -1 * $expenseSinceCutover],
                ['label' => 'Less: transaction costs since cutover', 'amount' => -1 * $transactionCostSinceCutover],
            ],
            'total_assets' => $totalAssets,
            'total_liabilities' => $totalLiabilities,
            'total_equity' => $totalEquity,
            'total_liabilities_and_equity' => $totalLiabilitiesAndEquity,
            'difference' => $difference,
            'is_balanced' => abs($difference) <= 0.009,
            'policy_cutover_date' => $policyCutoverDate,
            'equity_brought_forward' => $equityBroughtForward,
            'member_due_income_since_cutover' => $memberDueIncomeSinceCutover,
            'registration_fee_income_since_cutover' => $registrationFeeIncomeSinceCutover,
            'realized_interest_since_cutover' => $realizedInterestSinceCutover,
            'expense_since_cutover' => $expenseSinceCutover,
            'transaction_cost_since_cutover' => $transactionCostSinceCutover,
            'projection' => [
                'net_cash_movement' => $projectedCashMovement,
                'transaction_cost' => $projectedTransactionCost,
            ],
            'memorandum' => [
                ['label' => 'Outstanding member monthly dues', 'amount' => $duesModel->totalOutstandingByChama($chamaId)],
                ['label' => 'Member dues income since cutover', 'amount' => $memberDueIncomeSinceCutover],
                ['label' => 'Registration fee income since cutover', 'amount' => $registrationFeeIncomeSinceCutover],
                ['label' => 'Realized loan interest since cutover', 'amount' => $realizedInterestSinceCutover],
                ['label' => 'Expenses since cutover', 'amount' => $expenseSinceCutover],
                ['label' => 'Transaction costs since cutover', 'amount' => $transactionCostSinceCutover],
            ],
        ];
    }

    private function memberEvents(int $chamaId, int $memberId): array
    {
        $events = [];
        $pdo = Database::connection();

        $contributionStatement = $pdo->prepare(
            'SELECT contribution_date AS event_date,
                    contribution_date AS event_at,
                    amount AS paid_in,
                    NULL AS paid_out,
                    NULL AS interest
             FROM contributions
             WHERE chama_id = :chama_id AND member_id = :member_id AND is_reversed = 0'
        );
        $contributionStatement->execute([
            'chama_id' => $chamaId,
            'member_id' => $memberId,
        ]);
        $events = array_merge($events, $contributionStatement->fetchAll());

        $repaymentStatement = $pdo->prepare(
            "SELECT payment_date AS event_date,
                    CONCAT(payment_date, ' 15:00:00') AS event_at,
                    amount AS paid_in,
                    NULL AS paid_out,
                    NULL AS interest
             FROM repayments
             WHERE chama_id = :chama_id
             AND member_id = :member_id
             AND is_reversed = 0
             AND ledger_posted = 1"
        );
        $repaymentStatement->execute([
            'chama_id' => $chamaId,
            'member_id' => $memberId,
        ]);
        $events = array_merge($events, $repaymentStatement->fetchAll());

        $loanStatement = $pdo->prepare(
            "SELECT DATE(applied_at) AS event_date,
                    applied_at AS event_at,
                    NULL AS paid_in,
                    principal_amount AS paid_out,
                    ROUND(total_payable - principal_amount, 2) AS interest
             FROM loans
             WHERE chama_id = :chama_id
             AND member_id = :member_id
             AND status <> 'reversed'
             AND status IN ('approved', 'disbursed', 'closed')"
        );
        $loanStatement->execute([
            'chama_id' => $chamaId,
            'member_id' => $memberId,
        ]);
        $events = array_merge($events, $loanStatement->fetchAll());

        usort($events, static function (array $left, array $right): int {
            $comparison = strcmp((string) $left['event_at'], (string) $right['event_at']);

            if ($comparison !== 0) {
                return $comparison;
            }

            return strcmp((string) ($left['paid_out'] ?? ''), (string) ($right['paid_out'] ?? ''));
        });

        return $events;
    }

    private function openingLoanRows(int $chamaId): array
    {
        $openingDate = (new AccountingService())->openingState($chamaId)['opening_balance_date'] ?? null;

        if ($openingDate === null) {
            return [];
        }

        $statement = Database::connection()->prepare(
            "SELECT CONCAT(:opening_date_time, ' 12:00:00') AS event_at,
                    :opening_date_value AS event_date,
                    m.full_name,
                    'opening_loan_balance' AS source_type,
                    NULL AS paid_in,
                    l.principal_amount AS paid_out,
                    ROUND(l.total_payable - l.principal_amount, 2) AS interest,
                    NULL AS reference_code,
                    l.transaction_cost,
                    NULL AS net_amount,
                    NULL AS balance_after,
                    'Opening loan balance carried forward' AS description
             FROM loans l
             INNER JOIN members m ON m.id = l.member_id
             WHERE l.chama_id = :chama_id
             AND l.status <> 'reversed'
             AND DATE(l.applied_at) = :opening_date
             AND l.is_opening_balance = 1"
        );
        $statement->execute([
            'chama_id' => $chamaId,
            'opening_date_time' => $openingDate,
            'opening_date_value' => $openingDate,
            'opening_date' => $openingDate,
        ]);

        return array_reverse($statement->fetchAll());
    }

    private function memberSavingsPayable(int $chamaId): float
    {
        $statement = Database::connection()->prepare(
            'SELECT COALESCE(SUM(savings_applied_amount), 0) AS aggregate
             FROM contributions
             WHERE chama_id = :chama_id
             AND is_reversed = 0'
        );
        $statement->execute(['chama_id' => $chamaId]);
        $row = $statement->fetch();

        return (float) ($row['aggregate'] ?? 0);
    }

    private function transactionCostSinceCutover(int $chamaId, string $cutoverDate): float
    {
        $statement = Database::connection()->prepare(
            'SELECT COALESCE(SUM(transaction_cost), 0) AS aggregate
             FROM transactions
             WHERE chama_id = :chama_id
             AND transaction_date >= :cutover_boundary'
        );
        $statement->execute([
            'chama_id' => $chamaId,
            'cutover_boundary' => $cutoverDate . ' 00:00:00',
        ]);
        $row = $statement->fetch();

        return (float) ($row['aggregate'] ?? 0);
    }

    private function memberDueIncomeSinceCutover(int $chamaId, string $cutoverDate): float
    {
        $statement = Database::connection()->prepare(
            'SELECT COALESCE(SUM(due_covered_amount), 0) AS aggregate
             FROM contributions
             WHERE chama_id = :chama_id
             AND is_reversed = 0
             AND contribution_date >= :cutover_date'
        );
        $statement->execute([
            'chama_id' => $chamaId,
            'cutover_date' => $cutoverDate,
        ]);
        $row = $statement->fetch();

        return (float) ($row['aggregate'] ?? 0);
    }

    private function registrationFeeIncomeSinceCutover(int $chamaId, string $cutoverDate): float
    {
        $statement = Database::connection()->prepare(
            'SELECT COALESCE(SUM(registration_fee_applied_amount), 0) AS aggregate
             FROM contributions
             WHERE chama_id = :chama_id
             AND is_reversed = 0
             AND contribution_date >= :cutover_date'
        );
        $statement->execute([
            'chama_id' => $chamaId,
            'cutover_date' => $cutoverDate,
        ]);
        $row = $statement->fetch();

        return (float) ($row['aggregate'] ?? 0);
    }

    private function expenseSinceCutover(int $chamaId, string $cutoverDate): float
    {
        $statement = Database::connection()->prepare(
            "SELECT COALESCE(SUM(amount), 0) AS aggregate
             FROM expenses
             WHERE chama_id = :chama_id
             AND approval_status = 'posted'
             AND expense_date >= :cutover_date"
        );
        $statement->execute([
            'chama_id' => $chamaId,
            'cutover_date' => $cutoverDate,
        ]);
        $row = $statement->fetch();

        return (float) ($row['aggregate'] ?? 0);
    }

    private function csvNumber(float|int|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $numeric = (float) $value;
        $formatted = number_format($numeric, 2, '.', '');

        return str_ends_with($formatted, '.00') ? substr($formatted, 0, -3) : rtrim(rtrim($formatted, '0'), '.');
    }

    private function monthlyFlowChart(int $chamaId): array
    {
        $months = $this->monthWindow($chamaId, 6);

        if ($months === []) {
            return [
                'labels' => [],
                'paid_in' => [],
                'paid_out' => [],
            ];
        }

        $startMonth = array_key_first($months);
        $endMonth = array_key_last($months);
        $statement = Database::connection()->prepare(
            "SELECT DATE_FORMAT(transaction_date, '%Y-%m-01') AS month_key,
                    COALESCE(SUM(CASE WHEN entry_type = 'credit' THEN amount ELSE 0 END), 0) AS paid_in,
                    COALESCE(SUM(CASE WHEN entry_type = 'debit' THEN amount ELSE 0 END), 0) AS paid_out
             FROM transactions
             WHERE chama_id = :chama_id
             AND transaction_date >= :start_date
             AND transaction_date < :end_boundary
             GROUP BY month_key
             ORDER BY month_key ASC"
        );
        $statement->execute([
            'chama_id' => $chamaId,
            'start_date' => $startMonth,
            'end_boundary' => date('Y-m-d', strtotime($endMonth . ' +1 month')),
        ]);

        foreach ($statement->fetchAll() as $row) {
            $months[(string) $row['month_key']] = [
                'paid_in' => (float) $row['paid_in'],
                'paid_out' => (float) $row['paid_out'],
            ];
        }

        return [
            'labels' => array_map(static fn (string $month): string => date('M Y', strtotime($month)), array_keys($months)),
            'paid_in' => array_map(static fn (array $row): float => (float) $row['paid_in'], array_values($months)),
            'paid_out' => array_map(static fn (array $row): float => (float) $row['paid_out'], array_values($months)),
        ];
    }

    private function memberObligationsChart(array $members): array
    {
        return [
            'labels' => array_map(static fn (array $member): string => (string) $member['full_name'], $members),
            'loan_balances' => array_map(static fn (array $member): float => (float) $member['loan_outstanding_amount'], $members),
            'due_balances' => array_map(static fn (array $member): float => (float) $member['due_outstanding_amount'], $members),
        ];
    }

    private function monthWindow(int $chamaId, int $limit): array
    {
        $openingDate = (string) ((new AccountingService())->openingState($chamaId)['opening_balance_date'] ?? '');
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
            $months[$cursor] = [
                'paid_in' => 0.0,
                'paid_out' => 0.0,
            ];
            $cursor = date('Y-m-01', strtotime($cursor . ' +1 month'));
        }

        return $months;
    }

    private function memberStatementDefaultRange(int $chamaId, int $memberId): array
    {
        $statement = Database::connection()->prepare(
            "SELECT MIN(event_date) AS earliest_date
             FROM (
                SELECT contribution_date AS event_date
                FROM contributions
                WHERE chama_id = :contribution_chama_id
                  AND member_id = :contribution_member_id
                  AND is_reversed = 0
                UNION ALL
                SELECT payment_date AS event_date
                FROM repayments
                WHERE chama_id = :repayment_chama_id
                  AND member_id = :repayment_member_id
                  AND is_reversed = 0
                  AND ledger_posted = 1
                UNION ALL
                SELECT DATE(applied_at) AS event_date
                FROM loans
                WHERE chama_id = :loan_chama_id
                  AND member_id = :loan_member_id
                  AND status <> 'reversed'
                  AND status IN ('approved', 'disbursed', 'closed')
             ) member_events"
        );
        $statement->execute([
            'contribution_chama_id' => $chamaId,
            'contribution_member_id' => $memberId,
            'repayment_chama_id' => $chamaId,
            'repayment_member_id' => $memberId,
            'loan_chama_id' => $chamaId,
            'loan_member_id' => $memberId,
        ]);

        $row = $statement->fetch();
        $availableFrom = (string) ($row['earliest_date'] ?? '');

        if ($availableFrom === '') {
            $memberStatement = Database::connection()->prepare(
                'SELECT joined_at
                 FROM members
                 WHERE chama_id = :chama_id
                   AND id = :member_id
                 LIMIT 1'
            );
            $memberStatement->execute([
                'chama_id' => $chamaId,
                'member_id' => $memberId,
            ]);
            $memberRow = $memberStatement->fetch();
            $availableFrom = (string) ($memberRow['joined_at'] ?? '');
        }

        if ($availableFrom === '') {
            $availableFrom = date('Y-m-d');
        }

        $availableTo = date('Y-m-d');

        return [
            'available_from' => $availableFrom,
            'available_to' => $availableTo,
            'date_from' => $availableFrom,
            'date_to' => $availableTo,
        ];
    }

    private function normalizeMemberStatementDateRange(?string $dateFrom, ?string $dateTo): array
    {
        $normalizedFrom = $this->normalizeDate((string) $dateFrom, null);
        $normalizedTo = $this->normalizeDate((string) $dateTo, null);

        if ($normalizedFrom !== null && $normalizedTo !== null && $normalizedTo < $normalizedFrom) {
            $normalizedTo = $normalizedFrom;
        }

        return [
            'date_from' => $normalizedFrom,
            'date_to' => $normalizedTo,
        ];
    }

    private function memberStatementDateParams(array $filters): array
    {
        $params = [];

        if ($filters['date_from'] !== null) {
            $params['date_from'] = $filters['date_from'];
        }

        if ($filters['date_to'] !== null) {
            $params['date_to'] = $filters['date_to'];
        }

        return $params;
    }

    private function normalizeDate(string $value, ?string $fallback): ?string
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

    private function booleanLike(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
    }

    private function memberStatementExportName(string $memberName, array $filters): string
    {
        $normalizedName = strtoupper(preg_replace('/[^A-Z]+/', '_', strtoupper($memberName)) ?? 'MEMBER');
        $normalizedName = trim($normalizedName, '_');

        if ($normalizedName === '') {
            $normalizedName = 'MEMBER';
        }

        if ($filters['all_time']) {
            return $normalizedName . '_STATEMENT_ALL_TIME_' . strtoupper(date('d_M_Y'));
        }

        return $normalizedName
            . '_STATEMENT_'
            . strtoupper(str_replace('-', '_', (string) $filters['date_from']))
            . '_TO_'
            . strtoupper(str_replace('-', '_', (string) $filters['date_to']));
    }
}
