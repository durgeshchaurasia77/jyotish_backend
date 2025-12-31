<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaySlipMail extends Mailable
{
    use Queueable, SerializesModels;

    public $earningsByAstrologerMonthly;
    public $astrologer;
    protected $pdfPath;
    /**
     * Create a new message instance.
     *
     * @param mixed $earningsByAstrologerMonthly
     * @param mixed $astrologer
     * @return void
     */
    public function __construct($earningsByAstrologerMonthly, $astrologer,$pdfPath)
    {
        $this->earningsByAstrologerMonthly = $earningsByAstrologerMonthly;
        $this->astrologer = $astrologer;
        $this->pdfPath = $pdfPath;
    }

    /**
     * Get the message envelope.
     *
     * @return \Illuminate\Mail\Mailables\Envelope
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pay Slip Mail',
        );
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.payslipmsg')
                    ->subject('Monthly Pay Slip')
                    ->with([
                        'earningsByAstrologerMonthly' => $this->earningsByAstrologerMonthly,
                        'astrologer' => $this->astrologer,
                    ])
                    ->attach($this->pdfPath, [
                        'as' => 'payslip.pdf',
                        'mime' => 'application/pdf',
                    ]);
    }
}
