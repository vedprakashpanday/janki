<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SalaryFinalizedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $fileName;
    public $month;

    public function __construct($fileName, $month)
    {
        $this->fileName = $fileName;
        $this->month = $month;
    }

   public function build()
    {
        return $this->subject("Finalized Salary Register - " . date('F Y', strtotime($this->month . '-01')))
                    ->view('emails.salary_finalized')
                    // 🔥 NAYA: Public path se attach karega
                    ->attach(public_path('pdfs/' . $this->fileName)); 
    }
}