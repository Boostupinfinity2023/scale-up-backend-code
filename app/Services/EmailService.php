<?php

namespace App\Services;

use App\Mail\AppMail;
use Illuminate\Support\Facades\Mail;
class EmailService
{
    public function sendEmail(
        $to,
        $subject,
        $body,
        $isHtml = false,
        $cc = [],
        $bcc = [],
        $attachments = []
    ) {
        try {
            $email = new AppMail($subject, $body, $isHtml, $attachments);

            Mail::to($to)
                ->cc($cc)
                ->bcc($bcc)
                ->send($email);

            return true; // success

        } catch (\Throwable $e) {
            \Log::error("MAIL SEND ERROR", [
                "to"      => $to,
                "subject" => $subject,
                "error"   => $e->getMessage(),
            ]);
            return false; // failed
        }
    }

}
