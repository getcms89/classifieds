<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Application;

use Cms89\Classifieds\Domain\Listing;
use Cms89\Cms\Identity\Contracts\ActiveAccounts;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class ContactRelay
{
    public function __construct(
        private MailerInterface $mailer,
        private ActiveAccounts $accounts,
        private TranslatorInterface $translator,
        #[Autowire('%env(MAILER_FROM)%')] private string $sender,
        #[Autowire('%env(MAILER_DSN)%')] private string $dsn,
    ) {
    }

    public function hasRecipient(Listing $listing): bool
    {
        return null !== $this->accounts->emailById($listing->getOwnerId());
    }

    public function send(Listing $listing, string $email, string $message, string $locale): void
    {
        $recipient = $this->accounts->emailById($listing->getOwnerId());
        if (null === $recipient || str_starts_with($this->dsn, 'null://')) {
            throw new TransportException('Classifieds contact delivery is unavailable.');
        }

        $this->mailer->send((new Email())->from($this->sender)->to($recipient)->replyTo($email)
            ->subject($this->translator->trans('mail.subject', domain: 'classifieds', locale: $locale))
            ->text($this->translator->trans('mail.body', ['%title%' => $listing->getTitle(), '%message%' => $message], 'classifieds', $locale)));
    }
}
