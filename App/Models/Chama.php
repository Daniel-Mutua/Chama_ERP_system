<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class Chama extends BaseModel
{
    public function find(int $id): ?array
    {
        return $this->fetch('SELECT * FROM chamas WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function allForUser(int $userId): array
    {
        return $this->fetchAll(
            'SELECT c.*, m.access_role, m.group_role, m.status AS membership_status
             FROM chamas c
             INNER JOIN members m ON m.chama_id = c.id
             WHERE m.user_id = :user_id
             ORDER BY c.name ASC',
            ['user_id' => $userId]
        );
    }

    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO chamas (name, description, registration_number, contribution_schedule, default_contribution_amount, loan_interest_rate, merry_go_round_enabled, start_date, created_by)
             VALUES (:name, :description, :registration_number, :contribution_schedule, :default_contribution_amount, :loan_interest_rate, :merry_go_round_enabled, :start_date, :created_by)',
            [
                'name' => $data['name'],
                'description' => $data['description'] ?: null,
                'registration_number' => $data['registration_number'] ?: null,
                'contribution_schedule' => $data['contribution_schedule'],
                'default_contribution_amount' => $data['default_contribution_amount'],
                'loan_interest_rate' => $data['loan_interest_rate'],
                'merry_go_round_enabled' => $data['merry_go_round_enabled'],
                'start_date' => $data['start_date'] ?: null,
                'created_by' => $data['created_by'],
            ]
        );
    }

    public function update(int $id, array $data): bool
    {
        return $this->execute(
            'UPDATE chamas
             SET name = :name,
                 description = :description,
                 registration_number = :registration_number,
                 contribution_schedule = :contribution_schedule,
                 default_contribution_amount = :default_contribution_amount,
                 loan_interest_rate = :loan_interest_rate,
                 merry_go_round_enabled = :merry_go_round_enabled,
                 start_date = :start_date
             WHERE id = :id',
            [
                'id' => $id,
                'name' => $data['name'],
                'description' => $data['description'] ?: null,
                'registration_number' => $data['registration_number'] ?: null,
                'contribution_schedule' => $data['contribution_schedule'],
                'default_contribution_amount' => $data['default_contribution_amount'],
                'loan_interest_rate' => $data['loan_interest_rate'],
                'merry_go_round_enabled' => $data['merry_go_round_enabled'],
                'start_date' => $data['start_date'] ?: null,
            ]
        );
    }
}
