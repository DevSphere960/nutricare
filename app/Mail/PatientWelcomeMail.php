<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PatientWelcomeMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public User $patient, public User $nutritionist, public string $temporaryPassword) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Welcome to NutriCare: your login details');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.patient-welcome', with: [
            'androidUrl' => config('services.mobile_app.android'),
            'iosUrl' => config('services.mobile_app.ios'),
        ]);
    }
}
