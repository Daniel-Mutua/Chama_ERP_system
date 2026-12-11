<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Chama;
use App\Models\DarajaCallbackLog;
use App\Models\DarajaTransaction;
use App\Models\Member;
use RuntimeException;

final class DarajaService
{
    private const PLACEHOLDER_VALUES = [
        '',
        'n/a',
        'na',
        'none',
        'null',
        'not set',
        'not-configured',
        'changeme',
        'your_shortcode',
        'your_passkey',
    ];

    private DarajaClient $client;
    private DarajaTransaction $transactions;
    private DarajaCallbackLog $callbackLogs;
    private IdempotencyService $idempotency;

    public function __construct()
    {
        $this->client = new DarajaClient();
        $this->transactions = new DarajaTransaction();
        $this->callbackLogs = new DarajaCallbackLog();
        $this->idempotency = new IdempotencyService();
    }

    public function configSummary(): array
    {
        $requiredKeys = [
            'consumer_key' => 'DARAJA_CONSUMER_KEY',
            'consumer_secret' => 'DARAJA_CONSUMER_SECRET',
            'shortcode' => 'DARAJA_SHORTCODE',
            'passkey' => 'DARAJA_PASSKEY',
        ];

        $missing = [];

        foreach ($requiredKeys as $configKey => $envKey) {
            if ($this->isPlaceholderValue((string) config('daraja.' . $configKey, ''))) {
                $missing[] = $envKey;
            }
        }

        return [
            'enabled' => (bool) config('daraja.enabled', false),
            'environment' => (string) config('daraja.environment', 'sandbox'),
            'collection_mode' => $this->collectionMode(),
            'collection_label' => $this->collectionLabel(),
            'shortcode' => (string) config('daraja.shortcode', ''),
            'stk_transaction_type' => $this->resolveStkTransactionType(),
            'sandbox_phone_lock' => $this->sandboxPhoneLockEnabled(),
            'sandbox_allowed_phones' => array_map(
                fn (string $phone): string => $this->maskPhone($phone),
                $this->sandboxAllowedPhones()
            ),
            'callback_urls' => [
                'stk' => (string) config('daraja.stk_callback_url'),
                'c2b_confirmation' => (string) config('daraja.c2b_confirmation_url'),
                'c2b_validation' => (string) config('daraja.c2b_validation_url'),
                'b2c_result' => (string) config('daraja.b2c_result_url'),
                'b2c_timeout' => (string) config('daraja.b2c_timeout_url'),
                'transaction_status_result' => (string) config('daraja.transaction_status_result_url'),
                'transaction_status_timeout' => (string) config('daraja.transaction_status_timeout_url'),
                'reversal_result' => (string) config('daraja.reversal_result_url'),
                'reversal_timeout' => (string) config('daraja.reversal_timeout_url'),
                'account_balance_result' => (string) config('daraja.account_balance_result_url'),
                'account_balance_timeout' => (string) config('daraja.account_balance_timeout_url'),
            ],
            'missing' => $missing,
        ];
    }

    private function isPlaceholderValue(string $value): bool
    {
        return in_array(strtolower(trim($value)), self::PLACEHOLDER_VALUES, true);
    }

    public function listTransactions(?int $chamaId = null, int $limit = 20): array
    {
        return $chamaId !== null
            ? $this->transactions->listByChama($chamaId, $limit)
            : $this->transactions->listRecent($limit);
    }

    public function listUnmatchedTransactions(int $chamaId, int $limit = 20): array
    {
        return $this->transactions->listUnmatchedByChama($chamaId, $limit);
    }

    public function findTransaction(int $id): ?array
    {
        return $this->transactions->find($id);
    }

    public function initiateContributionStkPush(int $chamaId, int $initiatedByUserId, array $data): array
    {
        $member = (new Member())->find((int) $data['member_id']);

        if ($member === null || (int) $member['chama_id'] !== $chamaId) {
            throw new RuntimeException('The selected member does not belong to this chama.');
        }

        if ($member['status'] !== 'active') {
            throw new RuntimeException('Only active members can receive a contribution STK push.');
        }

        $phone = $this->normalizePhone((string) ($data['phone_number'] ?? $member['phone'] ?? ''));
        $this->assertSandboxPhoneAllowed($phone, 'STK push');
        $amount = $this->normalizeAmount((string) $data['amount']);
        $idempotencyKey = $this->resolveIdempotencyKey($data['idempotency_key'] ?? null);
        $timestamp = $this->timestamp();
        $accountReference = $this->buildAccountReference($chamaId, (int) $member['id']);
        $localReference = $this->generateLocalReference('STK');
        $requestPayload = [
            'BusinessShortCode' => (string) config('daraja.shortcode'),
            'Password' => $this->client->generateStkPassword($timestamp),
            'Timestamp' => $timestamp,
            'TransactionType' => $this->resolveStkTransactionType(),
            'Amount' => $amount,
            'PartyA' => $phone,
            'PartyB' => (string) config('daraja.shortcode'),
            'PhoneNumber' => $phone,
            'CallBackURL' => (string) config('daraja.stk_callback_url'),
            'AccountReference' => $accountReference,
            'TransactionDesc' => trim((string) ($data['notes'] ?? 'Chama contribution')) ?: 'Chama contribution',
        ];

        return Database::transaction(function () use ($chamaId, $initiatedByUserId, $member, $phone, $amount, $accountReference, $localReference, $requestPayload, $data, $idempotencyKey): array {
            return $this->idempotency->execute(
                $chamaId,
                'daraja_stk_request',
                $idempotencyKey,
                [
                    'member_id' => (int) $member['id'],
                    'phone_number' => $phone,
                    'amount' => $amount,
                    'contribution_date' => $data['contribution_date'] ?? null,
                    'schedule_type' => $data['schedule_type'] ?? null,
                ],
                $initiatedByUserId,
                function () use ($chamaId, $initiatedByUserId, $member, $phone, $amount, $accountReference, $localReference, $requestPayload, $data, $idempotencyKey): array {
                    $transactionId = $this->transactions->create([
                        'chama_id' => $chamaId,
                        'member_id' => (int) $member['id'],
                        'category' => 'contribution',
                        'operation' => 'stk_push',
                        'local_reference' => $localReference,
                        'phone_number' => $phone,
                        'amount' => $amount,
                        'account_reference' => $accountReference,
                        'transaction_desc' => $requestPayload['TransactionDesc'],
                        'request_payload' => $requestPayload,
                        'context_payload' => [
                            'contribution_date' => $data['contribution_date'],
                            'schedule_type' => $data['schedule_type'],
                            'period_start' => $data['period_start'] ?? null,
                            'period_end' => $data['period_end'] ?? null,
                            'notes' => $data['notes'] ?? null,
                            'reference_no' => $data['reference_no'] ?? null,
                            'idempotency_key' => $idempotencyKey,
                        ],
                        'status' => 'draft',
                        'created_by' => $initiatedByUserId,
                    ]);

                    try {
                        $response = $this->client->initiateStkPush($requestPayload);

                        $this->transactions->update($transactionId, [
                            'merchant_request_id' => $response['MerchantRequestID'] ?? null,
                            'checkout_request_id' => $response['CheckoutRequestID'] ?? null,
                            'response_payload' => $response,
                            'status' => (string) ($response['ResponseCode'] ?? '') === '0' ? 'pending' : 'failed',
                            'result_code' => $response['ResponseCode'] ?? null,
                            'result_desc' => $response['CustomerMessage'] ?? $response['ResponseDescription'] ?? null,
                        ]);
                    } catch (\Throwable $throwable) {
                        $this->transactions->update($transactionId, [
                            'status' => 'failed',
                            'result_desc' => $throwable->getMessage(),
                        ]);

                        throw new RuntimeException('Unable to initiate the Daraja STK push: ' . $throwable->getMessage());
                    }

                    return [
                        'resource_type' => 'daraja_transaction',
                        'resource_id' => $transactionId,
                        'result' => $this->transactions->find($transactionId) ?? throw new RuntimeException('Unable to load the saved Daraja transaction.'),
                    ];
                },
                fn (array $existing): array => $this->transactions->find((int) $existing['resource_id']) ?? throw new RuntimeException('Unable to reload the saved Daraja transaction.')
            );
        });
    }

    public function queryStkStatus(int $darajaTransactionId, ?int $chamaId = null): array
    {
        $transaction = $this->assertTransactionOwnership($darajaTransactionId, $chamaId);

        if (empty($transaction['checkout_request_id'])) {
            throw new RuntimeException('This transaction does not have a CheckoutRequestID for STK query.');
        }

        $timestamp = $this->timestamp();
        $payload = [
            'BusinessShortCode' => (string) config('daraja.shortcode'),
            'Password' => $this->client->generateStkPassword($timestamp),
            'Timestamp' => $timestamp,
            'CheckoutRequestID' => $transaction['checkout_request_id'],
        ];

        $response = $this->client->queryStkPush($payload);

        $this->transactions->update($darajaTransactionId, [
            'response_payload' => $response,
            'result_code' => $response['ResultCode'] ?? $response['ResponseCode'] ?? null,
            'result_desc' => $response['ResultDesc'] ?? $response['ResponseDescription'] ?? null,
            'status' => isset($response['ResultCode']) && (string) $response['ResultCode'] !== '0' ? 'failed' : 'processing',
        ]);

        return $this->transactions->find($darajaTransactionId) ?? $transaction;
    }

    public function registerC2BUrls(?int $chamaId, int $initiatedByUserId): array
    {
        $payload = [
            'ShortCode' => (string) config('daraja.shortcode'),
            'ResponseType' => (string) config('daraja.c2b_response_type', 'Completed'),
            'ConfirmationURL' => (string) config('daraja.c2b_confirmation_url'),
            'ValidationURL' => (string) config('daraja.c2b_validation_url'),
        ];

        return $this->performGenericOperation([
            'chama_id' => $chamaId,
            'category' => 'general',
            'operation' => 'c2b_register_urls',
            'transaction_desc' => 'Register Daraja C2B URLs',
            'request_payload' => $payload,
            'created_by' => $initiatedByUserId,
        ], fn (): array => $this->client->registerC2BUrls($payload));
    }

    public function simulateC2B(?int $chamaId, int $initiatedByUserId, array $data): array
    {
        $memberId = !empty($data['member_id']) ? (int) $data['member_id'] : null;
        $member = null;

        if ($memberId !== null) {
            $member = (new Member())->find($memberId);

            if ($member === null) {
                throw new RuntimeException('The selected member for C2B simulation was not found.');
            }

            if ($chamaId !== null && (int) $member['chama_id'] !== $chamaId) {
                throw new RuntimeException('The selected member does not belong to the active chama.');
            }
        }

        $amount = $this->normalizeAmount((string) $data['amount']);
        $phone = $this->normalizePhone((string) $data['phone_number']);
        $this->assertSandboxPhoneAllowed($phone, 'C2B simulation');
        $resolvedChamaId = $chamaId ?? ($member !== null ? (int) $member['chama_id'] : null);
        $billRef = $member !== null && $resolvedChamaId !== null
            ? $this->buildAccountReference($resolvedChamaId, (int) $member['id'])
            : trim((string) ($data['bill_ref_number'] ?? ''));

        if ($billRef === '') {
            throw new RuntimeException('Provide a BillRefNumber or choose a member for C2B simulation.');
        }

        $payload = [
            'ShortCode' => (string) config('daraja.shortcode'),
            'CommandID' => 'CustomerPayBillOnline',
            'Amount' => $amount,
            'Msisdn' => $phone,
            'BillRefNumber' => $billRef,
        ];

        return $this->performGenericOperation([
            'chama_id' => $resolvedChamaId,
            'member_id' => $member['id'] ?? null,
            'category' => 'contribution',
            'operation' => 'c2b_simulate',
            'amount' => $amount,
            'phone_number' => $phone,
            'account_reference' => $billRef,
            'transaction_desc' => 'Simulate C2B payment',
            'request_payload' => $payload,
            'created_by' => $initiatedByUserId,
        ], fn (): array => $this->client->simulateC2B($payload));
    }

    public function initiateB2C(?int $chamaId, int $initiatedByUserId, array $data): array
    {
        $amount = $this->normalizeAmount((string) $data['amount']);
        $phone = $this->normalizePhone((string) $data['phone_number']);
        $this->assertSandboxPhoneAllowed($phone, 'B2C payout');
        $payload = [
            'InitiatorName' => (string) config('daraja.initiator_name'),
            'SecurityCredential' => $this->client->resolveSecurityCredential(),
            'CommandID' => (string) ($data['command_id'] ?? config('daraja.command_id', 'BusinessPayment')),
            'Amount' => $amount,
            'PartyA' => (string) config('daraja.shortcode'),
            'PartyB' => $phone,
            'Remarks' => trim((string) ($data['remarks'] ?? 'Chama disbursement')),
            'QueueTimeOutURL' => (string) config('daraja.b2c_timeout_url'),
            'ResultURL' => (string) config('daraja.b2c_result_url'),
            'Occasion' => trim((string) ($data['occasion'] ?? '')),
        ];

        return $this->performGenericOperation([
            'chama_id' => $chamaId,
            'category' => 'general',
            'operation' => 'b2c_payment_request',
            'amount' => $amount,
            'phone_number' => $phone,
            'account_reference' => trim((string) ($data['account_reference'] ?? '')),
            'transaction_desc' => trim((string) ($data['remarks'] ?? 'Chama disbursement')),
            'request_payload' => $payload,
            'created_by' => $initiatedByUserId,
        ], fn (): array => $this->client->initiateB2C($payload));
    }

    public function queryTransactionStatus(int $darajaTransactionId, ?int $chamaId, int $initiatedByUserId): array
    {
        $transaction = $this->assertTransactionOwnership($darajaTransactionId, $chamaId);
        $transactionIdentifier = (string) ($transaction['transaction_receipt'] ?? '');

        if ($transactionIdentifier === '') {
            throw new RuntimeException('The selected transaction does not have an M-Pesa receipt number yet.');
        }

        $payload = [
            'Initiator' => (string) config('daraja.initiator_name'),
            'SecurityCredential' => $this->client->resolveSecurityCredential(),
            'CommandID' => 'TransactionStatusQuery',
            'TransactionID' => $transactionIdentifier,
            'PartyA' => (string) config('daraja.shortcode'),
            'IdentifierType' => '4',
            'ResultURL' => (string) config('daraja.transaction_status_result_url'),
            'QueueTimeOutURL' => (string) config('daraja.transaction_status_timeout_url'),
            'Remarks' => 'Transaction status query',
            'Occasion' => $transaction['local_reference'],
        ];

        return $this->performGenericOperation([
            'chama_id' => $transaction['chama_id'] ?? null,
            'member_id' => $transaction['member_id'] ?? null,
            'category' => $transaction['category'] ?? 'general',
            'operation' => 'transaction_status_query',
            'amount' => $transaction['amount'] ?? null,
            'phone_number' => $transaction['phone_number'] ?? null,
            'account_reference' => $transaction['account_reference'] ?? null,
            'transaction_desc' => 'Query transaction status for ' . $transactionIdentifier,
            'request_payload' => $payload,
            'context_payload' => ['parent_transaction_id' => $darajaTransactionId],
            'created_by' => $initiatedByUserId,
        ], fn (): array => $this->client->queryTransactionStatus($payload));
    }

    public function requestReversal(int $darajaTransactionId, ?int $chamaId, int $initiatedByUserId): array
    {
        $transaction = $this->assertTransactionOwnership($darajaTransactionId, $chamaId);
        $transactionIdentifier = (string) ($transaction['transaction_receipt'] ?? '');

        if ($transactionIdentifier === '') {
            throw new RuntimeException('The selected transaction does not have an M-Pesa receipt number yet.');
        }

        $amount = $this->normalizeAmount((string) ($transaction['amount'] ?? 0));
        $payload = [
            'Initiator' => (string) config('daraja.initiator_name'),
            'SecurityCredential' => $this->client->resolveSecurityCredential(),
            'CommandID' => 'TransactionReversal',
            'TransactionID' => $transactionIdentifier,
            'Amount' => $amount,
            'ReceiverParty' => (string) config('daraja.shortcode'),
            'RecieverIdentifierType' => '11',
            'ResultURL' => (string) config('daraja.reversal_result_url'),
            'QueueTimeOutURL' => (string) config('daraja.reversal_timeout_url'),
            'Remarks' => 'Transaction reversal request',
            'Occasion' => $transaction['local_reference'],
        ];

        return $this->performGenericOperation([
            'chama_id' => $transaction['chama_id'] ?? null,
            'member_id' => $transaction['member_id'] ?? null,
            'category' => $transaction['category'] ?? 'general',
            'operation' => 'reversal_request',
            'amount' => $amount,
            'phone_number' => $transaction['phone_number'] ?? null,
            'account_reference' => $transaction['account_reference'] ?? null,
            'transaction_desc' => 'Reverse transaction ' . $transactionIdentifier,
            'request_payload' => $payload,
            'context_payload' => ['parent_transaction_id' => $darajaTransactionId],
            'created_by' => $initiatedByUserId,
        ], fn (): array => $this->client->requestReversal($payload));
    }

    public function queryAccountBalance(?int $chamaId, int $initiatedByUserId): array
    {
        $payload = [
            'Initiator' => (string) config('daraja.initiator_name'),
            'SecurityCredential' => $this->client->resolveSecurityCredential(),
            'CommandID' => 'AccountBalance',
            'PartyA' => (string) config('daraja.shortcode'),
            'IdentifierType' => '4',
            'Remarks' => 'Account balance query',
            'QueueTimeOutURL' => (string) config('daraja.account_balance_timeout_url'),
            'ResultURL' => (string) config('daraja.account_balance_result_url'),
        ];

        return $this->performGenericOperation([
            'chama_id' => $chamaId,
            'category' => 'general',
            'operation' => 'account_balance_query',
            'transaction_desc' => 'Query Daraja account balance',
            'request_payload' => $payload,
            'created_by' => $initiatedByUserId,
        ], fn (): array => $this->client->queryAccountBalance($payload));
    }

    public function handleStkCallback(array $payload): array
    {
        return Database::transaction(function () use ($payload): array {
            $callback = $payload['Body']['stkCallback'] ?? [];
            $merchantRequestId = (string) ($callback['MerchantRequestID'] ?? '');
            $checkoutRequestId = (string) ($callback['CheckoutRequestID'] ?? '');
            $resultCode = (string) ($callback['ResultCode'] ?? '');
            $resultDesc = (string) ($callback['ResultDesc'] ?? '');
            $metadata = $this->flattenMetadata($callback['CallbackMetadata']['Item'] ?? []);

            $transaction = $checkoutRequestId !== ''
                ? $this->transactions->findByCheckoutRequestIdForUpdate($checkoutRequestId)
                : ($merchantRequestId !== '' ? $this->transactions->findByMerchantRequestIdForUpdate($merchantRequestId) : null);

            $this->logCallback($transaction['id'] ?? null, 'daraja', 'stk_callback', $payload, true);

            if ($transaction === null) {
                return ['ResultCode' => 0, 'ResultDesc' => 'Accepted'];
            }

            $update = [
                'merchant_request_id' => $merchantRequestId !== '' ? $merchantRequestId : $transaction['merchant_request_id'],
                'checkout_request_id' => $checkoutRequestId !== '' ? $checkoutRequestId : $transaction['checkout_request_id'],
                'callback_payload' => $payload,
                'result_code' => $resultCode,
                'result_desc' => $resultDesc,
            ];

            if ($resultCode === '0') {
                $receipt = (string) ($metadata['MpesaReceiptNumber'] ?? '');
                $update['transaction_receipt'] = $receipt !== '' ? $receipt : ($transaction['transaction_receipt'] ?? null);
                $update['status'] = 'success';
                $update['completed_at'] = date('Y-m-d H:i:s');

                if (empty($transaction['contribution_id'])) {
                    $context = is_array($transaction['context_payload']) ? $transaction['context_payload'] : [];
                    $paidAt = $this->parseDarajaTimestamp((string) ($metadata['TransactionDate'] ?? ''));
                    $contributionDate = $paidAt !== null ? substr($paidAt, 0, 10) : (string) ($context['contribution_date'] ?? date('Y-m-d'));
                    $recordedBy = $this->resolveRecordedByUserId((int) ($transaction['chama_id'] ?? 0), $transaction['created_by'] ?? null);
                    $callbackKeyToken = $receipt !== '' ? $receipt : $checkoutRequestId;

                    $contributionId = (new ContributionService())->record((int) $transaction['chama_id'], $recordedBy, [
                        'member_id' => (int) $transaction['member_id'],
                        'amount' => (float) ($metadata['Amount'] ?? $transaction['amount'] ?? 0),
                        'contribution_date' => $contributionDate,
                        'schedule_type' => (string) ($context['schedule_type'] ?? 'monthly'),
                        'period_start' => $context['period_start'] ?? null,
                        'period_end' => $context['period_end'] ?? null,
                        'payment_method' => 'mpesa',
                        'reference_no' => $receipt,
                        'notes' => trim(((string) ($context['notes'] ?? '')) . ' M-Pesa receipt: ' . $receipt),
                        'idempotency_key' => $this->callbackIdempotencyKey('stk', $callbackKeyToken),
                    ]);

                    $update['contribution_id'] = $contributionId;
                    $update['reconciliation_status'] = 'matched';
                    $update['reconciled_at'] = date('Y-m-d H:i:s');
                }
            } else {
                $update['status'] = 'failed';
                $update['completed_at'] = date('Y-m-d H:i:s');
            }

            $this->transactions->update((int) $transaction['id'], $update);

            return ['ResultCode' => 0, 'ResultDesc' => 'Accepted'];
        });
    }

    public function handleC2BValidation(array $payload): array
    {
        $this->logCallback(null, 'daraja', 'c2b_validation', $payload, true);

        return ['ResultCode' => 0, 'ResultDesc' => 'Accepted'];
    }

    public function handleC2BConfirmation(array $payload): array
    {
        return Database::transaction(function () use ($payload): array {
            $receipt = (string) ($payload['TransID'] ?? '');
            $billRef = trim((string) ($payload['BillRefNumber'] ?? ''));
            $parsedReference = $this->parseAccountReference($billRef);
            $transaction = $receipt !== '' ? $this->transactions->findByTransactionReceiptForUpdate($receipt) : null;

            $this->logCallback($transaction['id'] ?? null, 'daraja', 'c2b_confirmation', $payload, true);

            if ($parsedReference === null) {
                $this->createOrUpdateUnmatchedC2B($transaction, $payload, 'Bill reference could not be matched to a chama member.');
                return ['ResultCode' => 0, 'ResultDesc' => 'Accepted'];
            }

            $member = (new Member())->find($parsedReference['member_id']);

            if ($member === null || (int) $member['chama_id'] !== $parsedReference['chama_id']) {
                $this->createOrUpdateUnmatchedC2B($transaction, $payload, 'Bill reference points to a member that does not exist in this chama.');
                return ['ResultCode' => 0, 'ResultDesc' => 'Accepted'];
            }

            $recordedBy = $this->resolveRecordedByUserId((int) $member['chama_id'], null);

            if ($transaction === null) {
                $transactionId = $this->transactions->create([
                    'chama_id' => (int) $member['chama_id'],
                    'member_id' => (int) $member['id'],
                    'category' => 'contribution',
                    'operation' => 'c2b_confirmation',
                    'local_reference' => $this->generateLocalReference('C2B'),
                    'transaction_receipt' => $receipt,
                    'phone_number' => $this->safeNormalizePhone((string) ($payload['MSISDN'] ?? $member['phone'] ?? '')),
                    'amount' => (float) ($payload['TransAmount'] ?? 0),
                    'account_reference' => $billRef,
                    'transaction_desc' => 'C2B contribution confirmation',
                    'callback_payload' => $payload,
                    'status' => 'success',
                    'reconciliation_status' => 'matched',
                    'result_code' => '0',
                    'result_desc' => 'C2B payment confirmed',
                    'completed_at' => date('Y-m-d H:i:s'),
                    'created_by' => $recordedBy,
                ]);

                $transaction = $this->transactions->findForUpdate($transactionId);
            } else {
                $this->transactions->update((int) $transaction['id'], [
                    'chama_id' => (int) $member['chama_id'],
                    'member_id' => (int) $member['id'],
                    'amount' => (float) ($payload['TransAmount'] ?? ($transaction['amount'] ?? 0)),
                    'account_reference' => $billRef,
                    'callback_payload' => $payload,
                    'status' => 'success',
                    'reconciliation_status' => 'matched',
                    'result_code' => '0',
                    'result_desc' => 'C2B payment confirmed',
                    'completed_at' => date('Y-m-d H:i:s'),
                ]);
            }

            if ($transaction !== null && empty($transaction['contribution_id'])) {
                $paidAt = $this->parseDarajaTimestamp((string) ($payload['TransTime'] ?? ''));
                $contributionId = (new ContributionService())->record((int) $member['chama_id'], $recordedBy, [
                    'member_id' => (int) $member['id'],
                    'amount' => (float) ($payload['TransAmount'] ?? 0),
                    'contribution_date' => $paidAt !== null ? substr($paidAt, 0, 10) : date('Y-m-d'),
                    'schedule_type' => 'adhoc',
                    'period_start' => null,
                    'period_end' => null,
                    'payment_method' => 'mpesa',
                    'reference_no' => $receipt,
                    'notes' => 'C2B payment confirmation',
                    'idempotency_key' => $this->callbackIdempotencyKey('c2b', $receipt !== '' ? $receipt : $billRef),
                ]);

                $this->transactions->update((int) $transaction['id'], [
                    'contribution_id' => $contributionId,
                    'reconciliation_status' => 'matched',
                    'reconciled_at' => date('Y-m-d H:i:s'),
                ]);
            }

            return ['ResultCode' => 0, 'ResultDesc' => 'Accepted'];
        });
    }

    public function reconcileContributionPayment(int $chamaId, int $darajaTransactionId, int $memberId, int $recordedByUserId, array $data): array
    {
        return Database::transaction(function () use ($chamaId, $darajaTransactionId, $memberId, $recordedByUserId, $data): array {
            $transaction = $this->transactions->findForUpdate($darajaTransactionId);

            if ($transaction === null || (int) ($transaction['chama_id'] ?? 0) !== $chamaId) {
                throw new RuntimeException('The selected M-Pesa transaction was not found in this chama.');
            }

            if (($transaction['status'] ?? '') !== 'success' || ($transaction['category'] ?? '') !== 'contribution') {
                throw new RuntimeException('Only successful contribution payments can be reconciled.');
            }

            if (($transaction['reconciliation_status'] ?? 'matched') !== 'unmatched') {
                throw new RuntimeException('This M-Pesa transaction has already been reconciled.');
            }

            $member = (new Member())->find($memberId);

            if ($member === null || (int) $member['chama_id'] !== $chamaId) {
                throw new RuntimeException('The selected member does not belong to this chama.');
            }

            $payload = is_array($transaction['callback_payload']) ? $transaction['callback_payload'] : [];
            $paidAt = $this->parseDarajaTimestamp((string) ($payload['TransTime'] ?? ''));
            $receipt = (string) ($transaction['transaction_receipt'] ?? ($payload['TransID'] ?? ''));
            $amount = (float) ($transaction['amount'] ?? ($payload['TransAmount'] ?? 0));
            $contributionDate = trim((string) ($data['contribution_date'] ?? ''));

            if ($contributionDate === '') {
                $contributionDate = $paidAt !== null ? substr($paidAt, 0, 10) : date('Y-m-d');
            }

            $scheduleType = (string) ($data['schedule_type'] ?? 'adhoc');

            if (!in_array($scheduleType, ['weekly', 'monthly', 'adhoc'], true)) {
                throw new RuntimeException('The selected contribution schedule type is invalid.');
            }

            $contributionId = (new ContributionService())->record($chamaId, $recordedByUserId, [
                'member_id' => $memberId,
                'amount' => $amount,
                'contribution_date' => $contributionDate,
                'schedule_type' => $scheduleType,
                'period_start' => $data['period_start'] ?? null,
                'period_end' => $data['period_end'] ?? null,
                'payment_method' => 'mpesa',
                'reference_no' => $receipt,
                'notes' => trim((string) ($data['notes'] ?? 'Reconciled M-Pesa payment')),
                'idempotency_key' => $this->callbackIdempotencyKey('recon', $receipt !== '' ? $receipt : (string) $darajaTransactionId),
            ]);

            $this->transactions->update($darajaTransactionId, [
                'member_id' => $memberId,
                'contribution_id' => $contributionId,
                'reconciliation_status' => 'matched',
                'reconciliation_note' => trim((string) ($data['reconciliation_note'] ?? 'Matched manually by treasurer')) ?: null,
                'reconciled_by' => $recordedByUserId,
                'reconciled_at' => date('Y-m-d H:i:s'),
            ]);

            (new NotificationService())->notifyMember(
                $chamaId,
                $memberId,
                'payment_confirmed',
                'M-Pesa payment matched',
                'Your M-Pesa payment of ' . format_money($amount) . ' has been linked to your contribution record.',
                url('member-portal/contributions'),
                'mpesa-matched-' . $darajaTransactionId,
                ['daraja_transaction_id' => $darajaTransactionId, 'contribution_id' => $contributionId]
            );

            return $this->transactions->find($darajaTransactionId) ?? $transaction;
        });
    }

    public function ignoreUnmatchedPayment(int $chamaId, int $darajaTransactionId, int $ignoredByUserId, string $reason): void
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new RuntimeException('A reconciliation note is required before ignoring a payment.');
        }

        $transaction = $this->transactions->find($darajaTransactionId);

        if ($transaction === null || (int) ($transaction['chama_id'] ?? 0) !== $chamaId) {
            throw new RuntimeException('The selected M-Pesa transaction was not found in this chama.');
        }

        if (($transaction['reconciliation_status'] ?? '') !== 'unmatched') {
            throw new RuntimeException('Only unmatched payments can be ignored.');
        }

        $this->transactions->update($darajaTransactionId, [
            'reconciliation_status' => 'ignored',
            'reconciliation_note' => $reason,
            'reconciled_by' => $ignoredByUserId,
            'reconciled_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function handleGenericCallback(string $eventType, array $payload): array
    {
        $root = $payload['Result'] ?? $payload;
        $conversationId = (string) ($root['ConversationID'] ?? $payload['ConversationID'] ?? '');
        $originatorConversationId = (string) ($root['OriginatorConversationID'] ?? $payload['OriginatorConversationID'] ?? '');
        $resultCode = (string) ($root['ResultCode'] ?? $payload['ResultCode'] ?? '');
        $resultDesc = (string) ($root['ResultDesc'] ?? $payload['ResultDesc'] ?? '');

        $transaction = $originatorConversationId !== ''
            ? $this->transactions->findByOriginatorConversationId($originatorConversationId)
            : ($conversationId !== '' ? $this->transactions->findByConversationId($conversationId) : null);

        $this->logCallback($transaction['id'] ?? null, 'daraja', $eventType, $payload, true);

        if ($transaction !== null) {
            $status = str_contains($eventType, 'timeout') ? 'failed' : ((string) $resultCode === '0' ? 'success' : 'failed');

            $this->transactions->update((int) $transaction['id'], [
                'conversation_id' => $conversationId !== '' ? $conversationId : $transaction['conversation_id'],
                'originator_conversation_id' => $originatorConversationId !== '' ? $originatorConversationId : $transaction['originator_conversation_id'],
                'callback_payload' => $payload,
                'result_code' => $resultCode,
                'result_desc' => $resultDesc,
                'status' => $status,
                'completed_at' => date('Y-m-d H:i:s'),
            ]);
        }

        return ['ResultCode' => 0, 'ResultDesc' => 'Accepted'];
    }

    private function performGenericOperation(array $transactionData, callable $requestCallback): array
    {
        $transactionId = $this->transactions->create($transactionData + [
            'local_reference' => $this->generateLocalReference('DARAJA'),
            'status' => 'draft',
        ]);

        try {
            $response = $requestCallback();

            $this->transactions->update($transactionId, [
                'response_payload' => $response,
                'conversation_id' => $response['ConversationID'] ?? null,
                'originator_conversation_id' => $response['OriginatorConversationID'] ?? null,
                'merchant_request_id' => $response['MerchantRequestID'] ?? null,
                'checkout_request_id' => $response['CheckoutRequestID'] ?? null,
                'status' => (string) ($response['ResponseCode'] ?? '0') === '0' ? 'pending' : 'failed',
                'result_code' => $response['ResponseCode'] ?? null,
                'result_desc' => $response['ResponseDescription'] ?? $response['CustomerMessage'] ?? null,
            ]);
        } catch (\Throwable $throwable) {
            $this->transactions->update($transactionId, [
                'status' => 'failed',
                'result_desc' => $throwable->getMessage(),
            ]);

            throw new RuntimeException($throwable->getMessage());
        }

        return $this->transactions->find($transactionId) ?? throw new RuntimeException('Unable to load the Daraja transaction.');
    }

    private function createOrUpdateUnmatchedC2B(?array $transaction, array $payload, string $note): void
    {
        $receipt = (string) ($payload['TransID'] ?? '');
        $amount = (float) ($payload['TransAmount'] ?? 0);
        $billRef = trim((string) ($payload['BillRefNumber'] ?? ''));
        $completedAt = $this->parseDarajaTimestamp((string) ($payload['TransTime'] ?? '')) ?? date('Y-m-d H:i:s');
        $phone = $this->safeNormalizePhone((string) ($payload['MSISDN'] ?? ''));
        $chamaId = $this->resolveUnmatchedChamaId($billRef);

        if ($transaction !== null) {
            $this->transactions->update((int) $transaction['id'], [
                'chama_id' => $transaction['chama_id'] ?? $chamaId,
                'callback_payload' => $payload,
                'status' => 'success',
                'reconciliation_status' => 'unmatched',
                'reconciliation_note' => $note,
                'result_code' => '0',
                'result_desc' => 'C2B payment confirmed but not matched',
                'completed_at' => $completedAt,
            ]);

            return;
        }

        $transactionId = $this->transactions->create([
            'chama_id' => $chamaId,
            'member_id' => null,
            'category' => 'contribution',
            'operation' => 'c2b_confirmation',
            'local_reference' => $this->generateLocalReference('C2B'),
            'transaction_receipt' => $receipt !== '' ? $receipt : null,
            'phone_number' => $phone,
            'amount' => $amount > 0 ? $amount : null,
            'account_reference' => $billRef !== '' ? $billRef : null,
            'transaction_desc' => 'Unmatched C2B contribution confirmation',
            'callback_payload' => $payload,
            'status' => 'success',
            'reconciliation_status' => 'unmatched',
            'reconciliation_note' => $note,
            'result_code' => '0',
            'result_desc' => 'C2B payment confirmed but not matched',
            'completed_at' => $completedAt,
            'created_by' => $chamaId !== null ? $this->resolveRecordedByUserId($chamaId, null) : null,
        ]);

        if ($chamaId !== null) {
            (new NotificationService())->notifyAdmins(
                $chamaId,
                'mpesa_unmatched',
                'Unmatched M-Pesa payment received',
                'A C2B payment of ' . format_money($amount) . ' could not be linked automatically.',
                url('daraja'),
                'mpesa-unmatched-transaction-' . $transactionId,
                ['daraja_transaction_id' => $transactionId]
            );
        }
    }

    private function resolveUnmatchedChamaId(string $billRef): ?int
    {
        if (preg_match('/CHAMA-(\d+)/i', $billRef, $matches)) {
            return (int) $matches[1];
        }

        $activeChamas = Database::connection()->query('SELECT id FROM chamas ORDER BY id ASC LIMIT 2');

        if ($activeChamas === false) {
            return null;
        }

        $ids = $activeChamas->fetchAll(\PDO::FETCH_COLUMN);

        return count($ids) === 1 ? (int) $ids[0] : null;
    }

    private function assertTransactionOwnership(int $darajaTransactionId, ?int $chamaId): array
    {
        $transaction = $this->transactions->find($darajaTransactionId);

        if ($transaction === null) {
            throw new RuntimeException('Daraja transaction not found.');
        }

        if ($chamaId !== null && (int) ($transaction['chama_id'] ?? 0) !== $chamaId) {
            throw new RuntimeException('The selected Daraja transaction does not belong to the active chama.');
        }

        return $transaction;
    }

    private function logCallback(?int $darajaTransactionId, string $eventSource, string $eventType, array $payload, bool $processed): void
    {
        $this->callbackLogs->create([
            'daraja_transaction_id' => $darajaTransactionId,
            'event_source' => $eventSource,
            'event_type' => $eventType,
            'payload' => $payload,
            'processed' => $processed,
        ]);
    }

    private function generateLocalReference(string $prefix): string
    {
        return strtoupper($prefix) . '-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(4)));
    }

    private function buildAccountReference(int $chamaId, int $memberId): string
    {
        return 'CHAMA-' . $chamaId . '-MEM-' . $memberId;
    }

    private function parseAccountReference(string $billRef): ?array
    {
        if (!preg_match('/^CHAMA-(\d+)-MEM-(\d+)$/i', strtoupper($billRef), $matches)) {
            return null;
        }

        return [
            'chama_id' => (int) $matches[1],
            'member_id' => (int) $matches[2],
        ];
    }

    private function flattenMetadata(array $items): array
    {
        $metadata = [];

        foreach ($items as $item) {
            if (!is_array($item) || empty($item['Name'])) {
                continue;
            }

            $metadata[(string) $item['Name']] = $item['Value'] ?? null;
        }

        return $metadata;
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '0')) {
            $digits = '254' . substr($digits, 1);
        }

        if (str_starts_with($digits, '7') || str_starts_with($digits, '1')) {
            $digits = '254' . $digits;
        }

        if (!preg_match('/^254(7\d{8}|1\d{8})$/', $digits)) {
            throw new RuntimeException('Provide a valid Safaricom phone number in the format 07XXXXXXXX or 2547XXXXXXXX.');
        }

        return $digits;
    }

    private function safeNormalizePhone(string $phone): ?string
    {
        try {
            return $this->normalizePhone($phone);
        } catch (RuntimeException) {
            return null;
        }
    }

    private function assertSandboxPhoneAllowed(string $phone, string $operation): void
    {
        if (!$this->sandboxPhoneLockEnabled()) {
            return;
        }

        $allowedPhones = $this->sandboxAllowedPhones();

        if ($allowedPhones === []) {
            throw new RuntimeException(
                'Sandbox safety lock is active for ' . $operation . '. Add approved Daraja test MSISDNs to DARAJA_SANDBOX_ALLOWED_PHONES before sending sandbox phone-based requests.'
            );
        }

        if (!in_array($phone, $allowedPhones, true)) {
            throw new RuntimeException(
                'Sandbox safety lock blocked this phone number for ' . $operation . '. Use one of the approved test MSISDNs configured in DARAJA_SANDBOX_ALLOWED_PHONES.'
            );
        }
    }

    private function sandboxPhoneLockEnabled(): bool
    {
        return strtolower((string) config('daraja.environment', 'sandbox')) === 'sandbox'
            && (bool) config('daraja.sandbox_strict_phone_lock', true);
    }

    private function sandboxAllowedPhones(): array
    {
        $configuredPhones = config('daraja.sandbox_allowed_phones', []);

        if (!is_array($configuredPhones)) {
            return [];
        }

        $normalized = [];

        foreach ($configuredPhones as $phone) {
            try {
                $normalized[] = $this->normalizePhone((string) $phone);
            } catch (RuntimeException) {
                continue;
            }
        }

        return array_values(array_unique($normalized));
    }

    private function maskPhone(string $phone): string
    {
        if (strlen($phone) <= 6) {
            return $phone;
        }

        return substr($phone, 0, 4) . str_repeat('X', max(0, strlen($phone) - 6)) . substr($phone, -2);
    }

    private function normalizeAmount(string $amount): int
    {
        $numericAmount = (float) $amount;

        if ($numericAmount <= 0) {
            throw new RuntimeException('M-Pesa amount must be greater than zero.');
        }

        if ((float) (int) $numericAmount !== round($numericAmount, 2)) {
            throw new RuntimeException('M-Pesa Daraja expects whole Kenya shilling amounts.');
        }

        return (int) round($numericAmount);
    }

    private function timestamp(): string
    {
        return date('YmdHis');
    }

    private function collectionMode(): string
    {
        $mode = strtolower(trim((string) config('daraja.collection_mode', 'paybill')));

        return in_array($mode, ['till', 'paybill'], true) ? $mode : 'paybill';
    }

    private function collectionLabel(): string
    {
        return $this->collectionMode() === 'till' ? 'Till number' : 'PayBill shortcode';
    }

    private function resolveStkTransactionType(): string
    {
        $configured = trim((string) config('daraja.stk_transaction_type', ''));

        if ($configured !== '') {
            return $configured;
        }

        return $this->collectionMode() === 'till'
            ? 'CustomerBuyGoodsOnline'
            : 'CustomerPayBillOnline';
    }

    private function parseDarajaTimestamp(string $value): ?string
    {
        if ($value === '' || !preg_match('/^\d{14}$/', $value)) {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('YmdHis', $value);

        return $date === false ? null : $date->format('Y-m-d H:i:s');
    }

    private function resolveRecordedByUserId(int $chamaId, mixed $preferredUserId): int
    {
        if (!empty($preferredUserId)) {
            return (int) $preferredUserId;
        }

        $chama = (new Chama())->find($chamaId);

        if ($chama === null) {
            throw new RuntimeException('Unable to resolve the recording user for the chama.');
        }

        return (int) $chama['created_by'];
    }

    private function resolveIdempotencyKey(mixed $value): string
    {
        $key = trim((string) ($value ?? ''));

        if ($key !== '') {
            return $key;
        }

        return function_exists('generate_idempotency_key')
            ? generate_idempotency_key()
            : bin2hex(random_bytes(18));
    }

    private function callbackIdempotencyKey(string $prefix, string $token): string
    {
        return strtoupper($prefix) . '-' . strtoupper(substr(hash('sha256', trim($token)), 0, 32));
    }
}
