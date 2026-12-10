<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class SecurityAlertMail extends Mailable
{
    public function __construct(public string $what)
    {
    }

    public function build(): self
    {
        return $this->subject('Security notice — AUSHVERA')->view('emails.security');
    }
}
