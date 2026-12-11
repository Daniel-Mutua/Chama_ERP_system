<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class ChamaAccountingSetting extends BaseModel
{
    public function findByChama(int $chamaId): ?array
    {
        return $this->fetch(
            'SELECT * FROM chama_accounting_settings WHERE chama_id = :chama_id LIMIT 1',
            ['chama_id' => $chamaId]
        );
    }

    public function upsert(array $data): bool
    {
        return $this->execute(
            "INSERT INTO chama_accounting_settings (
                chama_id,
                opening_balance_date,
                opening_balance,
                opening_notes,
                policy_cutover_date,
                equity_brought_forward,
                created_by,
                updated_by
             )
             VALUES (
                :chama_id,
                :opening_balance_date,
                :opening_balance,
                :opening_notes,
                COALESCE(:policy_cutover_date, '2026-04-10'),
                COALESCE(:equity_brought_forward, :opening_balance_fallback),
                :created_by,
                :updated_by
             )
             ON DUPLICATE KEY UPDATE
                opening_balance_date = VALUES(opening_balance_date),
                opening_balance = VALUES(opening_balance),
                opening_notes = VALUES(opening_notes),
                policy_cutover_date = COALESCE(VALUES(policy_cutover_date), policy_cutover_date),
                equity_brought_forward = COALESCE(VALUES(equity_brought_forward), equity_brought_forward),
                updated_by = VALUES(updated_by)",
            [
                'chama_id' => $data['chama_id'],
                'opening_balance_date' => $data['opening_balance_date'],
                'opening_balance' => $data['opening_balance'],
                'opening_balance_fallback' => $data['opening_balance'],
                'opening_notes' => $data['opening_notes'] ?: null,
                'policy_cutover_date' => $data['policy_cutover_date'] ?? null,
                'equity_brought_forward' => $data['equity_brought_forward'] ?? null,
                'created_by' => $data['created_by'] ?? null,
                'updated_by' => $data['updated_by'] ?? null,
            ]
        );
    }

    public function savePolicyAnchors(int $chamaId, string $cutoverDate, float $equityBroughtForward, ?int $updatedBy = null): bool
    {
        return $this->execute(
            'INSERT INTO chama_accounting_settings (
                chama_id,
                opening_balance_date,
                opening_balance,
                opening_notes,
                policy_cutover_date,
                equity_brought_forward,
                created_by,
                updated_by
             ) VALUES (
                :chama_id,
                :opening_balance_date,
                0.00,
                NULL,
                :policy_cutover_date,
                :equity_brought_forward,
                :created_by,
                :updated_by
             )
             ON DUPLICATE KEY UPDATE
                policy_cutover_date = VALUES(policy_cutover_date),
                equity_brought_forward = VALUES(equity_brought_forward),
                updated_by = VALUES(updated_by)',
            [
                'chama_id' => $chamaId,
                'opening_balance_date' => $cutoverDate,
                'policy_cutover_date' => $cutoverDate,
                'equity_brought_forward' => $equityBroughtForward,
                'created_by' => $updatedBy,
                'updated_by' => $updatedBy,
            ]
        );
    }
}
