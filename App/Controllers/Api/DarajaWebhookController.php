<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;
use App\Services\DarajaService;

final class DarajaWebhookController extends Controller
{
    public function stk(Request $request): never
    {
        $this->json((new DarajaService())->handleStkCallback($request->all()));
    }

    public function c2bValidation(Request $request): never
    {
        $this->json((new DarajaService())->handleC2BValidation($request->all()));
    }

    public function c2bConfirmation(Request $request): never
    {
        $this->json((new DarajaService())->handleC2BConfirmation($request->all()));
    }

    public function b2cResult(Request $request): never
    {
        $this->json((new DarajaService())->handleGenericCallback('b2c_result', $request->all()));
    }

    public function b2cTimeout(Request $request): never
    {
        $this->json((new DarajaService())->handleGenericCallback('b2c_timeout', $request->all()));
    }

    public function transactionStatusResult(Request $request): never
    {
        $this->json((new DarajaService())->handleGenericCallback('transaction_status_result', $request->all()));
    }

    public function transactionStatusTimeout(Request $request): never
    {
        $this->json((new DarajaService())->handleGenericCallback('transaction_status_timeout', $request->all()));
    }

    public function reversalResult(Request $request): never
    {
        $this->json((new DarajaService())->handleGenericCallback('reversal_result', $request->all()));
    }

    public function reversalTimeout(Request $request): never
    {
        $this->json((new DarajaService())->handleGenericCallback('reversal_timeout', $request->all()));
    }

    public function accountBalanceResult(Request $request): never
    {
        $this->json((new DarajaService())->handleGenericCallback('account_balance_result', $request->all()));
    }

    public function accountBalanceTimeout(Request $request): never
    {
        $this->json((new DarajaService())->handleGenericCallback('account_balance_timeout', $request->all()));
    }
}
