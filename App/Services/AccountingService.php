<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\ChamaAccountingSetting;

final class AccountingService
{
    private const DEFAULT_POLICY_CUTOVER_DATE = '2026-04-10';

    private ChamaAccountingSetting $settings;
    private LedgerService $ledger;

    public function __construct()
    {
        $this->settings = new ChamaAccountingSetting();
        $this->ledger = new LedgerService();
    }

    public function openingState(int $chamaId): array
    {
        $settings = $this->settings->findByChama($chamaId);

        if ($settings === null) {
            return [
                'opening_balance_date' => null,
                'opening_balance' => 0.0,
                'opening_notes' => null,
                'policy_cutover_date' => self::DEFAULT_POLICY_CUTOVER_DATE,
                'equity_brought_forward' => 0.0,
            ];
        }

        return [
            'opening_balance_date' => $settings['opening_balance_date'],
            'opening_balance' => (float) $settings['opening_balance'],
            'opening_notes' => $settings['opening_notes'],
            'policy_cutover_date' => (string) ($settings['policy_cutover_date'] ?: self::DEFAULT_POLICY_CUTOVER_DATE),
            'equity_brought_forward' => $settings['equity_brought_forward'] !== null ? (float) $settings['equity_brought_forward'] : null,
        ];
    }

    public function saveOpeningBalance(int $chamaId, int $userId, string $date, float $amount, string $notes = ''): void
    {
        $this->settings->upsert([
            'chama_id' => $chamaId,
            'opening_balance_date' => $date,
            'opening_balance' => $amount,
            'opening_notes' => $notes,
            'policy_cutover_date' => null,
            'equity_brought_forward' => null,
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);

        $this->recalculateLedger($chamaId);
        $this->refreshPolicyAnchors($chamaId, $userId);
    }

    public function recordTransaction(array $data): int
    {
        $transactionId = $this->ledger->post($data);

        $this->refreshPolicyAnchorsIfDateIsBeforeCutover(
            (int) $data['chama_id'],
            substr((string) $data['transaction_date'], 0, 10),
            isset($data['created_by']) ? (int) $data['created_by'] : null
        );

        return $transactionId;
    }

    public function recalculateLedger(int $chamaId): void
    {
        $this->ledger->rebuild($chamaId);
    }

    public function refreshPolicyAnchorsIfDateIsBeforeCutover(int $chamaId, ?string $effectiveDate, ?int $updatedBy = null): void
    {
        $cutoverDate = (string) ($this->openingState($chamaId)['policy_cutover_date'] ?? self::DEFAULT_POLICY_CUTOVER_DATE);

        if ($effectiveDate === null || trim($effectiveDate) === '' || trim($effectiveDate) < $cutoverDate) {
            $this->refreshPolicyAnchors($chamaId, $updatedBy);
        }
    }

    public function refreshPolicyAnchors(int $chamaId, ?int $updatedBy = null): void
    {
        $opening = $this->openingState($chamaId);
        $cutoverDate = (string) ($opening['policy_cutover_date'] ?? self::DEFAULT_POLICY_CUTOVER_DATE);
        $equityBroughtForward = $this->calculateEquityBroughtForward($chamaId, $cutoverDate, (float) ($opening['opening_balance'] ?? 0));

        $this->settings->savePolicyAnchors($chamaId, $cutoverDate, $equityBroughtForward, $updatedBy);
    }

    private function calculateEquityBroughtForward(int $chamaId, string $cutoverDate, float $openingBalance): float
    {
        $pdo = Database::connection();

        $cashStatement = $pdo->prepare(
            "SELECT COALESCE(SUM(
                (CASE WHEN entry_type = 'credit' THEN amount ELSE -amount END) - COALESCE(transaction_cost, 0)
            ), 0) AS aggregate
             FROM transactions
             WHERE chama_id = :chama_id
             AND transaction_date < :cutover_boundary"
        );
        $cashStatement->execute([
            'chama_id' => $chamaId,
            'cutover_boundary' => $cutoverDate . ' 00:00:00',
        ]);
        $cashMovement = (float) (($cashStatement->fetch()['aggregate'] ?? 0));

        $loanStatement = $pdo->prepare(
            "SELECT COALESCE(SUM(
                GREATEST(
                    l.principal_amount - COALESCE(repayments_before_cutover.total_repaid, 0),
                    0
                )
            ), 0) AS aggregate
             FROM loans l
             LEFT JOIN (
                SELECT loan_id, SUM(amount) AS total_repaid
                FROM repayments
                WHERE is_reversed = 0
                AND payment_date < :cutover_repayments
                GROUP BY loan_id
             ) repayments_before_cutover ON repayments_before_cutover.loan_id = l.id
             WHERE l.chama_id = :chama_id
             AND l.applied_at < :cutover_loans
             AND l.status IN ('approved', 'disbursed', 'closed')"
        );
        $loanStatement->execute([
            'chama_id' => $chamaId,
            'cutover_repayments' => $cutoverDate,
            'cutover_loans' => $cutoverDate . ' 00:00:00',
        ]);
        $loanPrincipalReceivable = (float) (($loanStatement->fetch()['aggregate'] ?? 0));

        $savingsStatement = $pdo->prepare(
            'SELECT COALESCE(SUM(savings_applied_amount), 0) AS aggregate
             FROM contributions
             WHERE chama_id = :chama_id
             AND is_reversed = 0
             AND contribution_date < :cutover_date'
        );
        $savingsStatement->execute([
            'chama_id' => $chamaId,
            'cutover_date' => $cutoverDate,
        ]);
        $memberSavingsPayable = (float) (($savingsStatement->fetch()['aggregate'] ?? 0));

        return round($openingBalance + $cashMovement + $loanPrincipalReceivable - $memberSavingsPayable, 2);
    }
}
