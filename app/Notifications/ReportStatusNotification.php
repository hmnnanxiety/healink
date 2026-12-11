<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Dispatcher;

class ReportStatusNotification extends Notification
{
    public function __construct(
        public string $category,
        public string $facility,
        public string $period,
        public string $message,
        public string $senderName,
        public ?int $versionId = null,
    ) {
    }

    public function sendToFacility(): array
    {
        $facilitySlug = $this->facility;
        $users = User::where('role', 'petugas')->where('facility', $facilitySlug)->get();
        Dispatcher::sendNow($users, $this, ['database']);

        $testAddress = config('mail.test_to');
        $recipients = $testAddress
            ? [Dispatcher::route('mail', $testAddress)]
            : $users;

        $mailSent = 0;
        $mailFailed = 0;
        foreach ($recipients as $recipient) {
            try {
                Dispatcher::sendNow($recipient, $this, ['mail']);
                $mailSent++;
            } catch (\Throwable $error) {
                $mailFailed++;
                report($error);
            }
        }

        return ['in_app' => $users->count(), 'mail_sent' => $mailSent, 'mail_failed' => $mailFailed];
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => match ($this->category) {
                'accepted' => 'Laporan diterima',
                'revision' => 'Permintaan revisi laporan',
                'reminder' => 'Pengingat dari Dinkes',
                'etl_ready' => 'Laporan siap dikirim',
            },
            'message' => $this->message,
            'category' => $this->category,
            'facility' => $this->facility,
            'period' => $this->period,
            'report_version_id' => $this->versionId,
            'sender_name' => $this->senderName,
            'action_url' => url('/?page=laporan'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toDatabase($notifiable);
        $facility = config('healink.facilities.'.$this->facility, $this->facility);
        return (new MailMessage)
            ->subject('HEALINK · '.$data['title'])
            ->greeting('Yth. Petugas '.$facility.',')
            ->line($data['title'].' untuk periode '.$this->period.'.')
            ->line($this->message)
            ->line('Pengirim: '.$this->senderName)
            ->action('Buka pelaporan HEALINK', $data['action_url'])
            ->salutation('Hormat kami, HEALINK');
    }
}
