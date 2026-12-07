<?php

namespace App\Mail;

use App\Models\Invoice;
use App\Models\Organization;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoicePaidMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Organization $organization, public Invoice $invoice) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Facture payée '.$this->invoice->invoice_number);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.invoices.paid');
    }
}
