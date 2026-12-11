<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class DocumentVerification extends BaseModel
{
    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO document_verifications (
                chama_id,
                created_by_user_id,
                report_type,
                document_title,
                verification_code,
                verification_url,
                scope_label,
                period_from,
                period_to,
                as_at_date,
                payload_json,
                is_active
             ) VALUES (
                :chama_id,
                :created_by_user_id,
                :report_type,
                :document_title,
                :verification_code,
                :verification_url,
                :scope_label,
                :period_from,
                :period_to,
                :as_at_date,
                :payload_json,
                :is_active
             )',
            [
                'chama_id' => $data['chama_id'] ?? null,
                'created_by_user_id' => $data['created_by_user_id'] ?? null,
                'report_type' => $data['report_type'],
                'document_title' => $data['document_title'],
                'verification_code' => $data['verification_code'],
                'verification_url' => $data['verification_url'],
                'scope_label' => $data['scope_label'] ?? null,
                'period_from' => $data['period_from'] ?? null,
                'period_to' => $data['period_to'] ?? null,
                'as_at_date' => $data['as_at_date'] ?? null,
                'payload_json' => $data['payload_json'] ?? null,
                'is_active' => $data['is_active'] ?? 1,
            ]
        );
    }

    public function findByCode(string $verificationCode): ?array
    {
        return $this->fetch(
            'SELECT dv.*, c.name AS chama_name
             FROM document_verifications dv
             LEFT JOIN chamas c ON c.id = dv.chama_id
             WHERE dv.verification_code = :verification_code
             LIMIT 1',
            ['verification_code' => $verificationCode]
        );
    }
}
