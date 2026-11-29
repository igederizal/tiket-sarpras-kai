<?php

namespace App\Mail;

use App\Models\Ticket;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TicketNotification extends Mailable
{
    public function __construct(
        public readonly Ticket $ticket,
        public readonly string $tipe,
        public readonly string $judul,
        public readonly string $keterangan,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '['.strtoupper($this->tipe).'] '.$this->judul.' - '.$this->ticket->nomor_tiket,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.ticket',
        );
    }
}
