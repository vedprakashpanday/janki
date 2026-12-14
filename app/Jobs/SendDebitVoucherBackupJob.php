<?php

namespace App\Jobs;

use App\Mail\DebitVoucherBackupMail;
use App\Models\Branch;
use App\Models\Company;
use App\Models\DebitVoucher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Spatie\Browsershot\Browsershot;

class SendDebitVoucherBackupJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 2;
    public $timeout = 120;

    protected int $voucherId;
    protected string $action;
    protected string $actorName;

    public function __construct(int $voucherId, string $action = 'Created', string $actorName = 'System')
    {
        $this->voucherId = $voucherId;
        $this->action    = $action;
        $this->actorName = $actorName;
    }

    /**
     * Code (e.g. ABDPL-A/0038, CEO-01) ko "FULL NAME (CODE)" mein convert karega
     */
    private function resolvePersonLabel(?string $raw): string
    {
        $raw = trim((string) $raw);
        if ($raw === '') return '';

        // Agar pehle se "Name - CODE [role]" format mein hai
        if (preg_match('/^(.*?)\s*-\s*([^\s\[]+)\s*\[/', $raw, $m)) {
            return strtoupper(trim($m[1])) . ' (' . strtoupper(trim($m[2])) . ')';
        }

        // Agar pehle se "Name (CODE)" format mein hai
        if (preg_match('/^.+?\(.+?\)$/', $raw)) {
            return strtoupper($raw);
        }

        $tables = [
            ['table' => 'adm_regist',   'id' => 'member_id',     'name' => 'full_name'],
            ['table' => 'members',      'id' => 'member_id',     'name' => 'member_name'],
            ['table' => 'vendors',      'id' => 'vendor_id',     'name' => 'full_name'],
            ['table' => 'landowners',   'id' => 'land_owner_id', 'name' => 'land_owner_name'],
            ['table' => 'agents',       'id' => 'agent_id',      'name' => 'full_name'],
            ['table' => 'customers',    'id' => 'customer_id',   'name' => 'customer_name'],
            ['table' => 'super_admins', 'id' => 'ceo_id',        'name' => 'full_name'],
            ['table' => 'directors',    'id' => 'director_id',   'name' => 'full_name'],
        ];

        foreach ($tables as $t) {
            if (!\Illuminate\Support\Facades\Schema::hasTable($t['table'])) continue;

            $name = DB::table($t['table'])
                ->where($t['id'], $raw)
                ->value($t['name']);

            if (!empty($name)) {
                return strtoupper(trim($name)) . ' (' . strtoupper($raw) . ')';
            }
        }

        return strtoupper($raw);
    }

    public function handle(): void
    {
        $voucher = DebitVoucher::withTrashed()->find($this->voucherId);
        if (!$voucher) return;

        $company    = Company::find($voucher->company_id ?? 1);
        $branch     = $voucher->branch_id ? Branch::find($voucher->branch_id) : null;
        $ledgerName = DB::table('ledgers')->where('ledger_code', $voucher->head_of_account)->value('ledger_name')
            ?? $voucher->head_of_account;

        // 1. Formatted DV No (e.g. ABDPL-H/29)
        $rawDvNo = trim((string) ($voucher->dv_no ?? ''));
        if ($rawDvNo !== '' && !str_contains($rawDvNo, '/')) {
            $compCode = ($company && !empty($company->company_code))
                ? strtoupper(trim($company->company_code))
                : 'CMP';
            $branchCode = $branch
                ? strtoupper(trim($branch->branch_code ?? substr($branch->branch_name, 0, 3)))
                : 'H';
            $formattedDvNo = "{$compCode}-{$branchCode}/{$rawDvNo}";
        } else {
            $formattedDvNo = $rawDvNo ?: 'N/A';
        }

        // 2. Full Names with Code (Prepared By, Paid To, Approver, Signatory)
        $preparedByName = $this->resolvePersonLabel($voucher->emp_id) ?: strtoupper(trim($this->actorName));
        $paidToName     = $this->resolvePersonLabel($voucher->paid_to) ?: 'N/A';
        $approverName   = $this->resolvePersonLabel($voucher->approved_by);
        $signatoryName  = $this->resolvePersonLabel($voucher->authorized_signatory);

        $displayMode   = strtoupper($voucher->payment_mode ?? 'CASH');
        $paymentRef    = $voucher->transaction_id ?? $voucher->pay_upi ?? '';

        // Non-image attached proofs (PDF / DOCX / XLSX) alag se email mein attach honge
        $rawProofs = $voucher->proof_paths ?? [];
        if (is_string($rawProofs)) {
            $rawProofs = json_decode($rawProofs, true) ?: [];
        }
        $proofPaths = is_array($rawProofs) ? array_values(array_filter($rawProofs)) : [];
        $hasProofs  = count($proofPaths) > 0;

        $extraAttachments = [];
        foreach ($proofPaths as $relPath) {
            $fullPath = public_path(ltrim((string) $relPath, '/'));
            if (!file_exists($fullPath)) continue;
            $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'bmp', 'gif'], true)) {
                $extraAttachments[] = $fullPath;
            }
        }

        $tempDir = storage_path('app/temp');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $pdfPath = $tempDir . '/dv_office_' . $voucher->id . '_' . time() . '.pdf';

        try {
            $html = view('admin.debit_vouchers.print', [
                'voucher'       => $voucher,
                'company'       => $company,
                'branch'        => $branch,
                'ledgerName'    => strtoupper((string) $ledgerName),
                'formattedDvNo' => $formattedDvNo,
                'paidToName'    => $paidToName,
                'displayMode'   => $displayMode,
                'paymentRef'    => $paymentRef,
                'approverName'  => $approverName,
                'preparedByName' => $preparedByName,
                'signatoryName' => $signatoryName,
                'mode'          => 'print',
                'isPdf'         => true,
            ])->render();

            Browsershot::html($html)
                ->emulateMedia('print')
                ->format('A4')
                ->showBackground()
                ->noSandbox()
                ->addChromiumArguments(['disable-setuid-sandbox', 'disable-dev-shm-usage'])
                ->timeout(90)
                ->save($pdfPath);

            Mail::to('abdplgrpbackup@gmail.com')->send(
                new DebitVoucherBackupMail(
                    $voucher,
                    $this->action,
                    $this->actorName,
                    $company,
                    $branch,
                    (string) $ledgerName,
                    $pdfPath,
                    $extraAttachments,
                    $hasProofs
                )
            );
        } catch (\Throwable $e) {
            Log::error('DV Backup Mail Failed (DV #' . $formattedDvNo . '): ' . $e->getMessage());
            throw $e;
        } finally {
            if (file_exists($pdfPath)) {
                @unlink($pdfPath);
            }
        }
    }
}
