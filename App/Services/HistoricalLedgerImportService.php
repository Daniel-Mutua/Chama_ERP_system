<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Chama;
use App\Models\Contribution;
use App\Models\HistoricalImportBatch;
use App\Models\HistoricalImportItem;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Transaction;
use RuntimeException;

final class HistoricalLedgerImportService
{
    private HistoricalLedgerWorkbookParser $parser;
    private Member $members;
    private HistoricalImportBatch $batches;
    private HistoricalImportItem $items;
    private Loan $loans;
    private Transaction $transactions;

    public function __construct()
    {
        $this->parser = new HistoricalLedgerWorkbookParser();
        $this->members = new Member();
        $this->batches = new HistoricalImportBatch();
        $this->items = new HistoricalImportItem();
        $this->loans = new Loan();
        $this->transactions = new Transaction();
    }

    public function preview(string $filePath, int $year): array
    {
        $parsed = $this->parser->parse($filePath);
        $summary = $this->buildSummary($parsed, $year);

        return [
            'parsed' => $parsed,
            'summary' => $summary,
        ];
    }

    public function import(string $filePath, int $chamaId, int $createdByUserId, int $year, bool $dryRun = true): array
    {
        $chama = (new Chama())->find($chamaId);

        if ($chama === null) {
            throw new RuntimeException('Chama not found for import.');
        }

        $preview = $this->preview($filePath, $year);
        $parsed = $preview['parsed'];
        $summary = $preview['summary'];

        $imported = [
            'members_created' => 0,
            'contributions_created' => 0,
            'loans_created' => 0,
            'duplicates_skipped' => 0,
        ];

        if ($dryRun) {
            return [
                'dry_run' => true,
                'chama' => $chama,
                'summary' => $summary,
                'imported' => $imported,
            ];
        }

        Database::transaction(function () use ($parsed, $summary, $year, $chamaId, $createdByUserId, &$imported): void {
            $batchId = $this->batches->create([
                'chama_id' => $chamaId,
                'source_filename' => basename($parsed['file']),
                'source_hash' => $parsed['sha256'],
                'source_year' => $year,
                'summary_json' => $summary,
                'assumptions_json' => [
                    'year_filter' => $year,
                    'paid_in_maps_to' => 'contributions',
                    'paid_out_maps_to' => 'loans',
                    'loan_interest_rate_percent' => 10,
                    'duplicate_scope' => 'per_chama',
                    'workbook_interest_column' => 'stored in notes for traceability',
                    'members_created_without_users' => true,
                    'placeholder_email_domain' => 'import.invalid',
                    'historical_contribution_payment_method' => 'bank',
                ],
                'created_by' => $createdByUserId,
            ]);

            foreach ($parsed['blocks'] as $blockIndex => $block) {
                $member = $this->findOrCreateImportedMember($chamaId, $createdByUserId, (string) $block['name']);

                if ($member['was_created']) {
                    $imported['members_created']++;
                }

                $memberId = (int) $member['member']['id'];
                $memberSourceKey = $this->buildSourceKey(
                    $parsed['sha256'],
                    $chamaId,
                    'member',
                    (string) $year,
                    (string) $blockIndex,
                    (string) $memberId
                );

                if (!$this->items->existsBySourceKey($memberSourceKey)) {
                    $this->items->create([
                        'batch_id' => $batchId,
                        'source_key' => $memberSourceKey,
                        'entry_type' => 'member',
                        'member_name' => $block['name'],
                        'member_id' => $memberId,
                        'row_date' => null,
                        'amount' => null,
                        'raw_paid_in' => null,
                        'raw_paid_out' => null,
                        'raw_interest' => null,
                        'raw_payload' => [
                            'block_index' => $blockIndex,
                            'member_name' => $block['name'],
                        ],
                    ]);
                }

                foreach ($block['entries'] as $entry) {
                    if ($entry['date'] === null || (int) substr($entry['date'], 0, 4) !== $year) {
                        continue;
                    }

                    if ($entry['paid_in'] !== null && $entry['paid_in'] > 0) {
                        $sourceKey = $this->buildSourceKey(
                            $parsed['sha256'],
                            $chamaId,
                            'contribution',
                            (string) $blockIndex,
                            (string) $entry['row_index'],
                            (string) $entry['date'],
                            (string) $entry['paid_in']
                        );

                        if ($this->items->existsBySourceKey($sourceKey)) {
                            $imported['duplicates_skipped']++;
                        } else {
                            $contributionId = (new ContributionService())->record($chamaId, $createdByUserId, [
                                'member_id' => $memberId,
                                'amount' => $entry['paid_in'],
                                'contribution_date' => $entry['date'],
                                'schedule_type' => 'adhoc',
                                'period_start' => null,
                                'period_end' => null,
                                'payment_method' => 'bank',
                                'reference_no' => 'IMPORT-' . $year . '-' . $entry['row_index'],
                                'notes' => 'Imported from workbook ' . basename($parsed['file']) . ' row ' . $entry['row_index'],
                            ]);

                            $this->items->create([
                                'batch_id' => $batchId,
                                'source_key' => $sourceKey,
                                'entry_type' => 'contribution',
                                'member_name' => $block['name'],
                                'member_id' => $memberId,
                                'contribution_id' => $contributionId,
                                'row_date' => $entry['date'],
                                'amount' => $entry['paid_in'],
                                'raw_paid_in' => $entry['paid_in'],
                                'raw_paid_out' => $entry['paid_out'],
                                'raw_interest' => $entry['interest'],
                                'raw_payload' => $entry,
                            ]);

                            $imported['contributions_created']++;
                        }
                    }

                    if ($entry['paid_out'] !== null && $entry['paid_out'] > 0) {
                        $sourceKey = $this->buildSourceKey(
                            $parsed['sha256'],
                            $chamaId,
                            'loan',
                            (string) $blockIndex,
                            (string) $entry['row_index'],
                            (string) $entry['date'],
                            (string) $entry['paid_out'],
                            (string) ($entry['interest'] ?? '')
                        );

                        if ($this->items->existsBySourceKey($sourceKey)) {
                            $imported['duplicates_skipped']++;
                            continue;
                        }

                        $principal = (float) $entry['paid_out'];
                        $computedInterest = round($principal * 0.10, 2);
                        $sheetInterest = $entry['interest'];
                        $notes = [
                            'Imported historical loan from workbook ' . basename($parsed['file']),
                            'Source row: ' . $entry['row_index'],
                            'Applied import interest rate: 10%',
                        ];

                        if ($sheetInterest !== null) {
                            $notes[] = 'Workbook interest value: ' . number_format((float) $sheetInterest, 2);
                        }

                        $loanDateTime = $entry['date'] . ' 12:00:00';
                        $loanId = $this->loans->create([
                            'chama_id' => $chamaId,
                            'member_id' => $memberId,
                            'source_type' => 'admin_direct',
                            'requested_amount' => null,
                            'requested_due_date' => null,
                            'request_note' => null,
                            'decision_note' => null,
                            'requested_by_user_id' => $createdByUserId,
                            'principal_amount' => $principal,
                            'interest_rate' => 10.00,
                            'total_payable' => $principal + $computedInterest,
                            'amount_approved' => $principal,
                            'transaction_cost' => 0,
                            'payment_method' => 'bank',
                            'reference_no' => 'IMPORT-' . $year . '-' . $entry['row_index'],
                            'is_opening_balance' => 0,
                            'status' => 'disbursed',
                            'due_date' => null,
                            'applied_at' => $loanDateTime,
                            'approved_at' => $loanDateTime,
                            'approved_by' => $createdByUserId,
                            'notes' => implode('; ', $notes),
                        ]);

                        $this->transactions->create([
                            'chama_id' => $chamaId,
                            'member_id' => $memberId,
                            'source_type' => 'loan_disbursement',
                            'source_id' => $loanId,
                            'entry_type' => 'debit',
                            'amount' => $principal,
                            'reference_code' => 'IMPORT-' . $year . '-' . $entry['row_index'],
                            'description' => 'Imported historical loan disbursement to ' . $block['name'],
                            'transaction_date' => $loanDateTime,
                            'created_by' => $createdByUserId,
                        ]);

                        $this->items->create([
                            'batch_id' => $batchId,
                            'source_key' => $sourceKey,
                            'entry_type' => 'loan',
                            'member_name' => $block['name'],
                            'member_id' => $memberId,
                            'loan_id' => $loanId,
                            'row_date' => $entry['date'],
                            'amount' => $principal,
                            'raw_paid_in' => $entry['paid_in'],
                            'raw_paid_out' => $entry['paid_out'],
                            'raw_interest' => $entry['interest'],
                            'raw_payload' => $entry,
                        ]);

                        $imported['loans_created']++;
                    }
                }
            }

            $accountingService = new AccountingService();
            $accountingService->recalculateLedger($chamaId);
            $accountingService->refreshPolicyAnchors($chamaId, $createdByUserId);
        });

        return [
            'dry_run' => false,
            'chama' => $chama,
            'summary' => $summary,
            'imported' => $imported,
        ];
    }

    private function buildSummary(array $parsed, int $year): array
    {
        $members = [];
        $contributionsCount = 0;
        $contributionsTotal = 0.0;
        $loansCount = 0;
        $loansTotal = 0.0;
        $sheetInterestTotal = 0.0;
        $minDate = null;
        $maxDate = null;

        foreach ($parsed['blocks'] as $block) {
            $memberSummary = [
                'name' => $block['name'],
                'contributions_count' => 0,
                'contributions_total' => 0.0,
                'loans_count' => 0,
                'loans_total' => 0.0,
                'sheet_interest_total' => 0.0,
            ];

            foreach ($block['entries'] as $entry) {
                if ($entry['date'] === null || (int) substr($entry['date'], 0, 4) !== $year) {
                    continue;
                }

                $minDate = $minDate === null || $entry['date'] < $minDate ? $entry['date'] : $minDate;
                $maxDate = $maxDate === null || $entry['date'] > $maxDate ? $entry['date'] : $maxDate;

                if ($entry['paid_in'] !== null && $entry['paid_in'] > 0) {
                    $contributionsCount++;
                    $contributionsTotal += $entry['paid_in'];
                    $memberSummary['contributions_count']++;
                    $memberSummary['contributions_total'] += $entry['paid_in'];
                }

                if ($entry['paid_out'] !== null && $entry['paid_out'] > 0) {
                    $loansCount++;
                    $loansTotal += $entry['paid_out'];
                    $memberSummary['loans_count']++;
                    $memberSummary['loans_total'] += $entry['paid_out'];
                }

                if ($entry['interest'] !== null && $entry['interest'] > 0) {
                    $sheetInterestTotal += $entry['interest'];
                    $memberSummary['sheet_interest_total'] += $entry['interest'];
                }
            }

            $members[] = $memberSummary;
        }

        return [
            'sheet_name' => $parsed['sheet_name'],
            'source_file' => basename($parsed['file']),
            'source_hash' => $parsed['sha256'],
            'year_filter' => $year,
            'date_range' => [
                'from' => $minDate,
                'to' => $maxDate,
            ],
            'members_count' => count($members),
            'contributions_count' => $contributionsCount,
            'contributions_total' => round($contributionsTotal, 2),
            'loans_count' => $loansCount,
            'loans_total' => round($loansTotal, 2),
            'sheet_interest_total' => round($sheetInterestTotal, 2),
            'computed_loan_interest_total_10_percent' => round($loansTotal * 0.10, 2),
            'members' => $members,
        ];
    }

    private function buildSourceKey(string $fileHash, int $chamaId, string $entryType, string ...$parts): string
    {
        return implode('|', array_merge([$fileHash, 'chama', (string) $chamaId, $entryType], $parts));
    }

    private function findOrCreateImportedMember(int $chamaId, int $createdByUserId, string $memberName): array
    {
        $existing = $this->findMemberByName($chamaId, $memberName);

        if ($existing !== null) {
            return [
                'was_created' => false,
                'member' => $existing,
            ];
        }

        $email = $this->generatePlaceholderEmail($chamaId, $memberName);
        $memberId = $this->members->create([
            'chama_id' => $chamaId,
            'user_id' => null,
            'full_name' => $memberName,
            'email' => $email,
            'phone' => null,
            'national_id' => null,
            'access_role' => 'member',
            'group_role' => 'member',
            'status' => 'active',
            'joined_at' => date('Y-m-d'),
            'invited_by' => $createdByUserId,
            'invitation_token' => null,
            'invitation_expires_at' => null,
        ]);

        $member = $this->members->find($memberId);

        if ($member === null) {
            throw new RuntimeException('Imported member could not be reloaded after creation.');
        }

        return [
            'was_created' => true,
            'member' => $member,
        ];
    }

    private function findMemberByName(int $chamaId, string $memberName): ?array
    {
        foreach ($this->members->listByChama($chamaId) as $member) {
            if (mb_strtoupper(trim((string) $member['full_name'])) === mb_strtoupper(trim($memberName))) {
                return $member;
            }
        }

        return null;
    }

    private function generatePlaceholderEmail(int $chamaId, string $memberName): string
    {
        $base = preg_replace('/[^a-z0-9]+/i', '.', strtolower(trim($memberName))) ?: 'member';
        $base = trim($base, '.');
        $candidate = $base . '.chama' . $chamaId . '@import.invalid';
        $suffix = 1;

        while ($this->members->findByEmailInChama($chamaId, $candidate) !== null) {
            $candidate = $base . '.' . $suffix . '.chama' . $chamaId . '@import.invalid';
            $suffix++;
        }

        return $candidate;
    }
}
