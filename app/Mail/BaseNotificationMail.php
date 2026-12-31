<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\App;

abstract class BaseNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        protected User $recipient,
        protected string $locale = 'en',
        protected array $data = []
    ) {
        $this->locale($locale);
    }

    public function build(): static
    {
        App::setLocale($this->locale);

        return $this
            ->from(config('mail.from.address'), config('mail.from.name'))
            ->subject($this->subject())
            ->view('emails.'.$this->htmlView())
            ->text('emails.text.'.$this->textView())
            ->with(array_merge([
                'recipient' => $this->recipient,
                'subject' => $this->subject(),
                'appName' => config('app.name'),
                'appUrl' => config('app.url'),
                'year' => now()->year,
            ], $this->data));
    }

    abstract protected function subject(): string;

    abstract protected function htmlView(): string;

    abstract protected function textView(): string;
}
