<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Chama;
use App\Models\Contribution;
use App\Models\Member;
use App\Models\MemberDueAllocation;
use App\Models\MemberMonthlyDue;

final class MonthlyDueService
{
    private const MEMBER_DUE_BANNER_START_MONTH = '2026-05-01';

    private MemberMonthlyDue $dues;
    private MemberDueAllocation $allocations;

    public function __construct()
    {
        $this->dues = new MemberMonthlyDue();
        $this->allocations = new MemberDueAllocation();
    }

    public function ensureDuesThrough(int $chamaId, string $throughDate, ?int $excludeContributionId = null): void
    {
        $chama = (new Chama())->find($chamaId);

        if ($chama === null) {
            return;
        }

        $members = array_filter(
            (new Member())->listByChama($chamaId),
            static fn (array $member): bool => $member['status'] === 'active'
        );

        if ($members === []) {
            return;
        }

        $openingState = (new AccountingService())->openingState($chamaId);
        $openingDate = $openingState['opening_balance_date'] ?? $throughDate;
        $startMonth = date('Y-m-01', strtotime((string) $openingDate));
        $throughMonth = date('Y-m-01', strtotime($throughDate));
        $dueAmount = (float) $chama['default_contribution_amount'];
        $openingMonthSettledAtGoLive = $this->openingMonthAlreadySettled($openingState);

        Database::transaction(function () use (
            $chamaId,
            $throughDate,
            $throughMonth,
            $startMonth,
            $dueAmount,
            $members,
            $openingMonthSettledAtGoLive,
            $excludeContributionId
        ): void {
            foreach ($members as $member) {
                $memberId = (int) $member['id'];
                $memberStartMonth = $startMonth;
                $joinedAt = trim((string) ($member['joined_at'] ?? ''));

                if ($joinedAt !== '') {
                    $joinedMonth = date('Y-m-01', strtotime($joinedAt));

                    if ($joinedMonth > $memberStartMonth) {
                        $memberStartMonth = $joinedMonth;
                    }
                }

                $cursor = $memberStartMonth;

                while ($cursor <= $throughMonth) {
                    $this->dues->createIfMissing($chamaId, $memberId, $cursor, $dueAmount);
                    $cursor = date('Y-m-01', strtotime($cursor . ' +1 month'));
                }
            }

            if ($openingMonthSettledAtGoLive) {
                $this->dues->markMonthPaid($chamaId, $startMonth);
            }

            foreach ($members as $member) {
                $this->applySavingsToOpenDues(
                    $chamaId,
                    (int) $member['id'],
                    $throughMonth,
                    substr($throughDate, 0, 10),
                    $excludeContributionId
                );
            }
        });
    }

    public function applyPayment(int $chamaId, int $memberId, float $amount, string $paymentDate, int $contributionId): float
    {
        $this->ensureDuesThrough($chamaId, $paymentDate, $contributionId);
        $throughMonth = date('Y-m-01', strtotime($paymentDate));
        $remaining = $amount;
        $covered = 0.0;

        foreach ($this->dues->openByMemberThroughMonthForUpdate($chamaId, $memberId, $throughMonth) as $due) {
            if ($remaining <= 0) {
                break;
            }

            $outstanding = max(0, (float) $due['due_amount'] - (float) $due['covered_amount']);

            if ($outstanding <= 0) {
                continue;
            }

            $applied = min($remaining, $outstanding);
            $this->allocations->create([
                'due_id' => (int) $due['id'],
                'chama_id' => $chamaId,
                'member_id' => $memberId,
                'contribution_id' => $contributionId,
                'amount' => $applied,
                'allocated_on' => substr($paymentDate, 0, 10),
            ]);
            $this->dues->updateCoverage((int) $due['id'], (float) $due['covered_amount'] + $applied);
            $covered += $applied;
            $remaining -= $applied;
        }

        return $covered;
    }

    private function applySavingsToOpenDues(
        int $chamaId,
        int $memberId,
        string $throughMonth,
        string $allocatedOn,
        ?int $excludeContributionId = null
    ): float {
        $contributionModel = new Contribution();
        $openDues = $this->dues->openByMemberThroughMonthForUpdate($chamaId, $memberId, $throughMonth);

        if ($openDues === []) {
            return 0.0;
        }

        $appliedTotal = 0.0;
        $dueIndex = 0;

        foreach ($contributionModel->savingsBucketsByMemberForUpdate($chamaId, $memberId, $excludeContributionId) as $contribution) {
            $availableSavings = round((float) ($contribution['savings_applied_amount'] ?? 0), 2);
            $dueCoveredAmount = round((float) ($contribution['due_covered_amount'] ?? 0), 2);
            $loanAppliedAmount = round((float) ($contribution['loan_applied_amount'] ?? 0), 2);
            $registrationFeeAppliedAmount = round((float) ($contribution['registration_fee_applied_amount'] ?? 0), 2);

            if ($availableSavings <= 0.009) {
                continue;
            }

            while ($availableSavings > 0.009 && isset($openDues[$dueIndex])) {
                $due = $openDues[$dueIndex];
                $coveredAmount = round((float) $due['covered_amount'], 2);
                $outstanding = round(max(0, (float) $due['due_amount'] - $coveredAmount), 2);

                if ($outstanding <= 0.009) {
                    $dueIndex++;
                    continue;
                }

                $allocation = round(min($availableSavings, $outstanding), 2);

                if ($allocation <= 0.009) {
                    break;
                }

                $this->allocations->create([
                    'due_id' => (int) $due['id'],
                    'chama_id' => $chamaId,
                    'member_id' => $memberId,
                    'contribution_id' => (int) $contribution['id'],
                    'amount' => $allocation,
                    'allocated_on' => $allocatedOn,
                ]);

                $coveredAmount = round($coveredAmount + $allocation, 2);
                $this->dues->updateCoverage((int) $due['id'], $coveredAmount);
                $dueCoveredAmount = round($dueCoveredAmount + $allocation, 2);
                $availableSavings = round($availableSavings - $allocation, 2);
                $contributionModel->updateAllocationSummary(
                    (int) $contribution['id'],
                    $dueCoveredAmount,
                    $loanAppliedAmount,
                    $availableSavings,
                    $registrationFeeAppliedAmount
                );

                $openDues[$dueIndex]['covered_amount'] = $coveredAmount;
                $appliedTotal = round($appliedTotal + $allocation, 2);

                if ($outstanding - $allocation <= 0.009) {
                    $dueIndex++;
                }
            }
        }

        return $appliedTotal;
    }

    public function currentMonthBanner(int $chamaId, int $memberId, ?string $today = null): ?array
    {
        $today = $today !== null ? $today : date('Y-m-d');
        $currentMonth = date('Y-m-01', strtotime($today));

        // This banner starts from May 1, 2026 so historical April 2026 records stay untouched.
        if (strtotime($currentMonth) < strtotime(self::MEMBER_DUE_BANNER_START_MONTH)) {
            return null;
        }

        $due = $this->dues->findByMemberAndMonth($chamaId, $memberId, $currentMonth);

        if ($due === null) {
            return null;
        }

        $outstandingAmount = max(0, (float) $due['due_amount'] - (float) $due['covered_amount']);

        if ($outstandingAmount <= 0.009) {
            return null;
        }

        return [
            'due_month' => (string) $due['due_month'],
            'label' => date('F Y', strtotime((string) $due['due_month'])),
            'due_amount' => (float) $due['due_amount'],
            'covered_amount' => (float) $due['covered_amount'],
            'outstanding_amount' => $outstandingAmount,
            'status' => (string) $due['status'],
        ];
    }

    private function openingMonthAlreadySettled(array $openingState): bool
    {
        $notes = strtolower(trim((string) ($openingState['opening_notes'] ?? '')));

        if ($notes === '') {
            return false;
        }

        return str_contains($notes, 'monthly dues were already included')
            || (str_contains($notes, 'included in the opening') && str_contains($notes, 'settled'))
            || (str_contains($notes, 'opening member loan balances') && str_contains($notes, 'settled'));
    }
}
