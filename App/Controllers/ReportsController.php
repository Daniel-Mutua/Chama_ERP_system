<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Services\CashbookService;
use App\Services\MonthlyDueService;
use App\Services\ReportService;

final class ReportsController extends Controller
{
    public function index(Request $request): void
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before viewing reports.');
            $this->redirect('/chama');
        }

        (new MonthlyDueService())->ensureDuesThrough((int) $chama['id'], date('Y-m-d'));
        $service = new ReportService();
        $payload = $service->visualSummaryPayload((int) $chama['id']);
        $members = $payload['members'];

        $this->view('reports/index', [
            'pageTitle' => 'Reports',
            'chama' => $chama,
            'members' => $members,
            'visualPayload' => $payload,
            'preferredVisualExport' => count($members) > 6 ? 'pdf' : 'png',
            'reportNamePrefix' => $this->reportNamePrefix(),
        ]);
    }

    public function legacyCsv(Request $request): never
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before downloading reports.');
            $this->redirect('/chama');
        }

        (new MonthlyDueService())->ensureDuesThrough((int) $chama['id'], date('Y-m-d'));
        $filename = $this->downloadName('legacy_member_report', 'xls');
        $payload = (new ReportService())->legacyWorkbookPayload((int) $chama['id']);

        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0, no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');

        $this->view('reports/legacy-sheet', [
            'chama' => $chama,
            'reportNamePrefix' => $this->reportNamePrefix(),
            'blocks' => $payload['blocks'],
            'maxRows' => $payload['max_rows'],
        ], null);
        exit;
    }

    public function detailedCsv(Request $request): never
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before downloading reports.');
            $this->redirect('/chama');
        }

        (new MonthlyDueService())->ensureDuesThrough((int) $chama['id'], date('Y-m-d'));
        $filename = $this->downloadName('detailed_finance_report');
        $rows = (new ReportService())->detailedRows((int) $chama['id']);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'wb');

        if ($output === false) {
            exit;
        }

        fputcsv($output, [
            'DATE',
            'MEMBER',
            'TYPE',
            'PAID IN',
            'PAID OUT',
            'INTEREST',
            'REFERENCE CODE',
            'TRANSACTION COST',
            'NET EFFECT',
            'BALANCE AFTER',
            'DESCRIPTION',
        ]);

        foreach ($rows as $row) {
            fputcsv($output, [
                format_date((string) $row['event_date'], 'd-M-y'),
                $row['full_name'] ?? '',
                str_replace('_', ' ', (string) ($row['source_type'] ?? '')),
                $row['paid_in'] !== null ? (string) $row['paid_in'] : '',
                $row['paid_out'] !== null ? (string) $row['paid_out'] : '',
                $row['interest'] !== null ? (string) $row['interest'] : '',
                $row['reference_code'] ?? '',
                $row['transaction_cost'] !== null ? (string) $row['transaction_cost'] : '',
                $row['net_amount'] !== null ? (string) $row['net_amount'] : '',
                $row['balance_after'] !== null ? (string) $row['balance_after'] : '',
                $row['description'] ?? '',
            ]);
        }

        fclose($output);
        exit;
    }

    public function cashbookCsv(Request $request): never
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before downloading reports.');
            $this->redirect('/chama');
        }

        (new MonthlyDueService())->ensureDuesThrough((int) $chama['id'], date('Y-m-d'));

        $service = new CashbookService();
        $payload = $service->data((int) $chama['id'], $request->only([
            'date_from',
            'date_to',
            'member_id',
            'source_type',
            'payment_method',
        ]));
        $rows = $payload['rows'];
        $summary = $payload['summary'];

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $this->downloadName('cashbook') . '"');

        $output = fopen('php://output', 'wb');

        if ($output === false) {
            exit;
        }

        fputcsv($output, [
            'DATE',
            'PARTICULARS',
            'REFERENCE',
            'RECEIPT',
            'PAYMENT',
            'TRANSACTION COST',
            'RUNNING BALANCE',
            'SOURCE',
        ]);

        foreach ($rows as $row) {
            fputcsv($output, [
                format_date((string) $row['event_date'], 'd-M-y'),
                $row['particulars'] ?? '',
                $row['reference'] ?? '',
                $row['receipt'] !== null ? (string) $row['receipt'] : '',
                $row['payment'] !== null ? (string) $row['payment'] : '',
                $row['transaction_cost'] !== null ? (string) $row['transaction_cost'] : '',
                $row['running_balance'] !== null ? (string) $row['running_balance'] : '',
                $row['source_label'] ?? '',
            ]);
        }

        fputcsv($output, []);
        fputcsv($output, ['OPENING BALANCE', (string) $summary['opening_balance']]);
        fputcsv($output, ['TOTAL RECEIPTS', (string) $summary['total_receipts']]);
        fputcsv($output, ['TOTAL PAYMENTS', (string) $summary['total_payments']]);
        fputcsv($output, ['TOTAL TRANSACTION COST', (string) $summary['total_transaction_cost']]);
        fputcsv($output, ['CLOSING BALANCE', (string) $summary['closing_balance']]);

        fclose($output);
        exit;
    }

    private function downloadName(string $suffix, string $extension = 'csv'): string
    {
        return $this->reportNamePrefix() . '_' . strtoupper($suffix) . '.' . ltrim($extension, '.');
    }

    private function reportNamePrefix(): string
    {
        return 'UPDATED_VERSION_AS_AT_OF_' . strtoupper(date('d_F_Y'));
    }
}
