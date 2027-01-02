<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\File;
use App\Models\Booking;
use App\Models\ReceiptVoucher;
use Spatie\Browsershot\Browsershot;
use App\Mail\ReceiptMail;

class SendReceiptNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $bookingId;
    protected $receiptIds;
    public $tries = 3;
    public $timeout = 180;
    public $backoff = [60, 300, 900];

    public function __construct($bookingId, array $receiptIds)
    {
        $this->bookingId = $bookingId;
        $this->receiptIds = $receiptIds;
    }

  public function handle()
    {
        // Per minute max 3 receipt jobs (max ~6 emails/min) - Hostinger SMTP safe limit
        $executed = \Illuminate\Support\Facades\RateLimiter::attempt(
            'smtp-receipt-sender',
            $perMinute = 3,
            function () {
                $this->processReceiptNotification();
            },
            $decaySeconds = 60
        );

        if (!$executed) {
            $this->release(60);
            return;
        }
    }

    protected function processReceiptNotification()
    {
        $booking = $this->bookingId
            ? Booking::with(['customer', 'company', 'phase', 'project', 'bookingUnits.propertyUnit'])->find($this->bookingId)
            : null;

        $receipts = ReceiptVoucher::with(['company', 'branch', 'customer', 'booking.customer', 'booking.phase', 'booking.project', 'booking.bookingUnits.propertyUnit'])
            ->whereIn('id', $this->receiptIds)
            ->get();

        if ($receipts->isEmpty()) return;

        $firstReceipt = $receipts->first();
        $customerObj = $booking->customer ?? $firstReceipt->customer;
        $customerEmail = $customerObj->customer_email ?? null;
        $adminEmail = 'abdplgrpbackup@gmail.com';
        $companyName = $firstReceipt->company->company_name ?? 'Our Company';

        $processedReceiptNos = [];
        $processedAdmissionNos = [];

        foreach ($receipts as $baseReceipt) {
            if ($baseReceipt->receipt_type == 'Penalty' || $baseReceipt->receipt_type == 'Offer') continue;

            $receipt = clone $baseReceipt;

            if ($receipt->receipt_no) {
                if (in_array($receipt->receipt_no, $processedReceiptNos)) continue;
                $processedReceiptNos[] = $receipt->receipt_no;

                $groupQuery = ReceiptVoucher::where('company_id', $receipt->company_id)
                    ->where('receipt_no', $receipt->receipt_no)
                    ->whereDate('created_at', \Carbon\Carbon::parse($receipt->created_at)->toDateString())
                    ->whereNull('deleted_at')
                    ->where('status', '!=', 'cancelled');

                if ($receipt->booking_id) {
                    $groupQuery->where('booking_id', $receipt->booking_id);
                } else {
                    $groupQuery->where('customer_id', $receipt->customer_id)->whereNull('booking_id');
                }

                $grouped = $groupQuery->get();
                $receipt->amount = $grouped->sum('amount');
                $receipt->receipt_type = implode(' + ', $grouped->pluck('receipt_type')->unique()->toArray());
            } elseif ($receipt->admission_no) {
                if (in_array($receipt->admission_no, $processedAdmissionNos)) continue;
                $processedAdmissionNos[] = $receipt->admission_no;
            }

            $netPayable = $booking ? (float) $booking->net_payable : 0;
            $totalPaidTillNow = 0;

            if ($booking) {
                $totalPaidTillNow = ReceiptVoucher::where('booking_id', $booking->id)
                    ->where('id', '<=', $receipt->id)
                    ->whereNull('deleted_at')
                    ->where('status', '!=', 'cancelled')
                    ->sum('amount');
            }

            $showPlotPassbook = ($booking && $netPayable > 0 && $totalPaidTillNow >= ($netPayable * 0.10));
            $isOverLimit = ($booking && $netPayable > 0 && $totalPaidTillNow >= ($netPayable * 0.25));

            $mdName = \Illuminate\Support\Facades\DB::table('super_admins')->where('ceo_id', $receipt->managing_director_id)->value('full_name')
                ?: \Illuminate\Support\Facades\DB::table('directors')->where('director_id', $receipt->managing_director_id)->value('full_name') ?: 'Managing Director';

            $authName = \Illuminate\Support\Facades\DB::table('adm_regist')->where('member_id', $receipt->auth_signatory_id)->value('full_name')
                ?: \Illuminate\Support\Facades\DB::table('super_admins')->where('ceo_id', $receipt->auth_signatory_id)->value('full_name')
                ?: \Illuminate\Support\Facades\DB::table('directors')->where('director_id', $receipt->auth_signatory_id)->value('full_name') ?: 'Authorised Signatory';

            $dataForPdf = [
                'receipt' => $receipt,
                'showPlotPassbook' => $showPlotPassbook,
                'mdName' => $mdName,
                'authName' => $authName,
                'isPdf' => true
            ];

            $destinationPath = public_path('uploads/receipts/temp_emails');
            if (!file_exists($destinationPath)) mkdir($destinationPath, 0777, true);

            putenv('CHROME_DISABLE_CRASHPAD=1');
            putenv('HOME=/tmp');

            $officePdfPath = null;
            $customerPdfPath = null;

            try {
                // 1. GENERATE OFFICE COPY (ALWAYS)
                $dataForPdf['copyTypes'] = ['OFFICE COPY'];
                $officeHtml = view('admin.payments.print', $dataForPdf)->render();
                $officePdfPath = $destinationPath . '/Office_Copy_' . time() . '_' . uniqid() . '.pdf';

                Browsershot::html($officeHtml)
                    ->setChromePath('/usr/bin/google-chrome')
                    ->setNodeBinary('/usr/bin/node')
                    ->setNpmBinary('/usr/bin/npm')
                    ->noSandbox()
                    ->addChromiumArguments(['disable-setuid-sandbox', 'disable-dev-shm-usage', 'disable-gpu'])
                    ->paperSize(210, 297)
                    ->margins(0, 0, 0, 0)
                    ->showBackground()
                    ->timeout(120)
                    ->save($officePdfPath);

                $officePdfData = file_get_contents($officePdfPath);

                
                // 2. GENERATE CUSTOMER COPY (TEMPORARILY PAUSED - Uncomment to resume customer mail)
                $customerPdfData = null;
                /*
                if (!$isOverLimit) {
                    $dataForPdf['copyTypes'] = ['CUSTOMER COPY'];
                    $customerHtml = view('admin.payments.print', $dataForPdf)->render();
                    $customerPdfPath = $destinationPath . '/Customer_Copy_' . time() . '_' . uniqid() . '.pdf';

                    Browsershot::html($customerHtml)
                        ->setChromePath('/usr/bin/google-chrome')
                        ->setNodeBinary('/usr/bin/node')
                        ->setNpmBinary('/usr/bin/npm')
                        ->noSandbox()
                        ->addChromiumArguments(['disable-setuid-sandbox', 'disable-dev-shm-usage', 'disable-gpu'])
                        ->paperSize(210, 297)
                        ->margins(0, 0, 0, 0)
                        ->showBackground()
                        ->timeout(120)
                        ->save($customerPdfPath);

                    $customerPdfData = file_get_contents($customerPdfPath);
                }
                */

                // 3. SEND MAILS
                $refLabel = !empty($receipt->passbook_no) ? 'Passbook No.' : ($booking ? 'Booking Number' : 'Customer ID');
                $refValue = !empty($receipt->passbook_no) ? $receipt->passbook_no : ($booking ? $booking->booking_number : ($customerObj->customer_id ?? 'N/A'));

                $mailData = [
                    'companyName' => $companyName,
                    'customerName' => $customerObj->customer_name ?? 'Customer',
                    'bookingLabel' => $refLabel,
                    'bookingNumber' => $refValue,
                    'amount' => $receipt->amount,
                    'paymentDate' => $receipt->receipt_date,
                    'project' => $booking->project->project_name ?? 'Janki Villa',
                ];

                $adminMailData = $mailData;
                $adminMailData['customerName'] = 'Admin / Accounts Team';
                Mail::to($adminEmail)->send(new ReceiptMail($adminMailData, $officePdfData, 'Receipt_OfficeCopy.pdf', false));

                // TEMPORARILY PAUSED: Customer receipt email (Uncomment with Patch 2A to resume)
                /*
                if (!empty($customerEmail)) {
                    if ($isOverLimit) {
                        Mail::to($customerEmail)->send(new ReceiptMail($mailData, null, null, true));
                    } else {
                        Mail::to($customerEmail)->send(new ReceiptMail($mailData, $customerPdfData, 'Receipt_CustomerCopy.pdf', false));
                    }
                }
                */
            } finally {
                // 4. CLEANUP TEMP FILES (Error aaye tab bhi temp PDF delete hoga)
                if ($officePdfPath && file_exists($officePdfPath)) @unlink($officePdfPath);
                if ($customerPdfPath && file_exists($customerPdfPath)) @unlink($customerPdfPath);
            }
        }
    }
}