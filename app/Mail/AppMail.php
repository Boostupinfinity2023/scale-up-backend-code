<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AppMail extends Mailable
{
    use Queueable, SerializesModels;

    public $subjectLine;
    public $content;
    public $isHtml;
    public $attachmentsList = [];

    public function __construct($subject, $content, $isHtml = false, $attachments = [])
    {
        $this->subjectLine = $subject;
        $this->content     = $content;
        $this->isHtml      = $isHtml;
        $this->attachmentsList = $attachments;
    }

    public function build()
    {
        $email = $this->subject($this->subjectLine);
        if ($this->isHtml && str_starts_with($this->content, "view:")) {

            $view = str_replace("view:", "", $this->content);

            return $email->view($view, $this->attachmentsList);
        }

        if ($this->isHtml) {
            return $email->html($this->content);
        }

        return $email->text($this->content);
    }


}
