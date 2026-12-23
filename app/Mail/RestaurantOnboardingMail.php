<?php

namespace App\Mail;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Bilingual (TR/EN) sign-in details for a restaurant's single dashboard account. */
class RestaurantOnboardingMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public User $account, public Restaurant $restaurant, public string $temporaryPassword) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'NutriCare restoran hesabınız / Your NutriCare restaurant account');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.restaurant-onboarding', with: ['loginUrl' => route('login')]);
    }
}
