<?php

declare(strict_types=1);

namespace App\Domains\Staff\Notifications;

use App\Domains\Staff\Models\StaffProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class StaffInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(
        public StaffProfile $staffProfile,
        public string $plainToken,
        public \DateTimeInterface $expiresAt
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        $acceptUrl = route('staff.invitations.accept', ['token' => $this->plainToken]);
        $locale = app()->getLocale();
        $roleName = $this->staffProfile->role ? ($this->staffProfile->role->{'name_'.$locale} ?? $this->staffProfile->role->name_en) : ($this->staffProfile->job_title ?? 'Staff Member');
        $department = $this->staffProfile->department;
        $employeeName = $this->staffProfile->full_name;
        $formattedExpiration = $this->expiresAt->format('M d, Y H:i T');

        $subject = match ($locale) {
            'am' => 'ወደ ኢትዮጵያ ሪል እስቴት (ERE) ቡድን ለመቀላቀል የቀረበ ግብዣ',
            'om' => 'Garee Gabaa Manneen Itoophiyaa (ERE)tti Makamuuf Waamicha',
            default => 'Invitation to Join the ERE Team',
        };

        $greeting = match ($locale) {
            'am' => "ሰላም {$employeeName}፣",
            'om' => "Akkam {$employeeName},",
            default => "Hello {$employeeName},",
        };

        $bodyIntro = match ($locale) {
            'am' => "ወደ ኢትዮጵያ ሪል እስቴት ማርኬትፕሌስ (ERE) በ{$department} ክፍል ውስጥ እንደ {$roleName} ሆነው እንዲቀላቀሉ ተጋብዘዋል።",
            'om' => "Gabaa Manneen Itoophiyaa (ERE) keessatti kutaa {$department} keessatti akka {$roleName} taatanii akka makamtan affeeramtaniittu.",
            default => "You have been invited to join Ethiopian Real Estate Marketplace (ERE) as a {$roleName} in the {$department} department.",
        };

        $actionText = match ($locale) {
            'am' => 'ግብዣውን ተቀበልና መለያህን አንቃ',
            'om' => 'Affeedha Fudhadhu Akkaawuntii Kee Jalqabsiisi',
            default => 'Accept Invitation & Activate Account',
        };

        $footerNote = match ($locale) {
            'am' => "ይህ ግብዣ የሚያበቃው በ: {$formattedExpiration} ላይ ነው። ይህን ግብዣ ካልጠበቁት ይህንን ኢሜይል ችላ ማለት ይችላሉ።",
            'om' => "Afferraan kun guyyaa {$formattedExpiration} irratti dhumata. Yoo affeerraa kana hin eegne ta'e, e-meelii kana dhiisuu dandeessu.",
            default => "Your invitation expires on {$formattedExpiration}. If you were not expecting this invitation, you can ignore this email.",
        };

        return (new MailMessage)
            ->subject($subject)
            ->greeting($greeting)
            ->line($bodyIntro)
            ->line(match ($locale) {
                'am' => 'የሰራተኛ መለያዎን ለማንቃት ከዚህ በታች ያለውን ደህንነቱ የተጠበቀ ማስፈንጠሪያ ይጠቀሙ።',
                'om' => 'Akkaawuntii hojjetaa keessan jalqabsiisuuf hidhaa eegumsa qabu kan armaan gadii fayyadamaa.',
                default => 'To activate your staff account, use the secure invitation link below.',
            })
            ->action($actionText, $acceptUrl)
            ->line($footerNote)
            ->salutation(match ($locale) {
                'am' => 'ከሰላምታ ጋር፣ የERE አስተዳደር ቡድን',
                'om' => 'Nagaa Wajjiin, Garee Bulchiinsa ERE',
                default => 'Regards, ERE Administration Team',
            });
    }
}
