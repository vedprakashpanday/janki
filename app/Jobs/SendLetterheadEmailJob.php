<?php

namespace App\Jobs;

use App\Models\Letterhead;
use App\Models\Company;
use App\Models\Branch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\File;
use Spatie\Browsershot\Browsershot; // 🔥 Ensure this line is present

class SendLetterheadEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $letterheadId;
    public $emailData;
    public $attachmentPaths;

    public function __construct($letterheadId, $emailData, $attachmentPaths = [])
    {
        $this->letterheadId = $letterheadId;
        $this->emailData = $emailData;
        $this->attachmentPaths = $attachmentPaths;
    }

    public function handle()
    {
        $letterhead = Letterhead::find($this->letterheadId);
        if (!$letterhead) return;

        $attachments = $this->attachmentPaths;
        $tempPdfPath = null;

        // Agar signed file nahi hai, toh PDF Generate karein
        if (empty($letterhead->signed_file_path) || !file_exists(public_path($letterhead->signed_file_path))) {
            $company = Company::find($letterhead->company_id) ?? Company::first();
            $branch = Branch::find($letterhead->branch_id);

            $records = [
                'ref_no' => $letterhead->ref_no,
                'letter_date' => $letterhead->letter_date,
                'letter_title' => $letterhead->subject,
                'emp_code' => $letterhead->emp_code,
                'paid_to_name' => $letterhead->paid_to_name ?? '',
                'paid_to_id' => $letterhead->paid_to_id ?? '',
                'paid_to_designation' => $letterhead->paid_to_designation ?? '',
                'paid_to_doj' => $letterhead->paid_to_doj ?? '-',
                'paid_to_mobile' => $letterhead->paid_to_mobile ?? '',
                'paid_to_relation' => $letterhead->paid_to_relation ?? '',
                'paid_to_address' => $letterhead->paid_to_address ?? '',
                'message' => $letterhead->message,
            ];

            $pdfViewHtml = view('admin.print_letterhead', [
                'records'          => $records,
                'companyForHeader' => $company,
                'branchForHeader'  => $branch
            ])->render();

            $destinationPath = public_path('uploads/letterheads/temp_emails');
            if (!file_exists($destinationPath)) mkdir($destinationPath, 0777, true);

            $tempPdfPath = $destinationPath . '/Letterhead_' . str_replace('/', '_', $letterhead->ref_no) . '_' . time() . '.pdf';

            // 🔥 Same working configuration
            putenv('CHROME_DISABLE_CRASHPAD=1');
            putenv('HOME=/tmp');

            Browsershot::html($pdfViewHtml)
                ->setChromePath('/usr/bin/google-chrome')
                ->setNodeBinary('/usr/bin/node')
                ->setNpmBinary('/usr/bin/npm')
                ->noSandbox()
                ->addChromiumArguments(['disable-setuid-sandbox', 'disable-dev-shm-usage', 'disable-gpu'])
                ->paperSize(210, 297)
                ->margins(0, 0, 0, 0)
                ->showBackground()
                ->waitUntilNetworkIdle()
                ->save($tempPdfPath);

            $attachments[] = $tempPdfPath;
        } else {
            $attachments[] = public_path($letterhead->signed_file_path);
        }

        // Email Send Karein
        Mail::send([], [], function ($message) use ($attachments) {
            $message->to($this->emailData['to_email'])
                    ->subject('Official Communication: ' . $this->emailData['subject']);

            if (!empty($this->emailData['cc_email'])) $message->cc(array_map('trim', explode(',', $this->emailData['cc_email'])));
            if (!empty($this->emailData['bcc_email'])) $message->bcc(array_map('trim', explode(',', $this->emailData['bcc_email'])));

            $htmlContent = '<div style="font-family: Arial, sans-serif; line-height: 1.6;">';
            $htmlContent .= '<p>Dear Recipient,</p>';
            $htmlContent .= '<p>' . nl2br(htmlspecialchars($this->emailData['message'])) . '</p>';
            $htmlContent .= '<br><p style="font-size: 12px; color: #666;">Regards,<br><strong>AMITABH GROUP OF COMPANIES</strong></p></div>';

            $message->html($htmlContent);

            foreach ($attachments as $filePath) {
                if (file_exists($filePath)) $message->attach($filePath);
            }
        });

        // Cleanup temp PDF and uploaded other files
        if ($tempPdfPath && file_exists($tempPdfPath)) @unlink($tempPdfPath);
        foreach ($this->attachmentPaths as $uploadedTempFile) {
            if (file_exists($uploadedTempFile)) @unlink($uploadedTempFile);
        }
    }
}