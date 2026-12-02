<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SendAccountCode implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(private string $email, private string $purpose, private string $code) {}

    public function handle(): void
    {
        $subject = $this->purpose === 'verify' ? 'Verifikasi email Rancak Trip' : 'Atur ulang sandi Rancak Trip';
        $body = "Salin kode berikut ke formulir Rancak Trip. Kode berlaku 30 menit.\n\n".$this->code;

        if (app()->environment(['local', 'testing']) && ! config('rancak.account_mail')) {
            $written = Storage::disk('local')->put('kotak-akun/'.Str::uuid().'.txt', $this->email."\n".$subject."\n".$body, 'private');
            throw_unless($written, \RuntimeException::class, 'Kotak akun lokal tidak dapat ditulis.');

            return;
        }

        throw_if(! config('rancak.account_mail') || in_array(config('mail.default'), ['log', 'array'], true), \LogicException::class, 'Mailer akun belum dikonfigurasi.');
        try {
            Mail::raw($body, fn ($message) => $message->to($this->email)->subject($subject));
        } catch (\Throwable) {
            throw new \RuntimeException('Pengiriman kode akun gagal.');
        }
    }
}
