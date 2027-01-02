<?php

declare(strict_types=1);

namespace App\Mail;

use App\Mail\Text\English;
use App\Mail\Text\French;
use App\Mail\Text\Italian;
use App\Mail\Text\Spanish;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\File;
use Twig\Environment;

/**
 * The account mails: one layout, in HTML and in text, filled with the texts of the account's language.
 */
final readonly class AccountMail
{
    public const string VERIFY_EMAIL = 'verify_email';
    public const string CODE = 'code';
    public const string RESET_PASSWORD = 'reset_password';
    public const string EMAIL_CHANGE = 'email_change';
    public const string EMAIL_CHANGE_NOTICE = 'email_change_notice';
    public const string EXTERNAL_LINK = 'external_link';
    public const string EXTERNAL_LOGIN_ADDED = 'external_login_added';
    public const string EXTERNAL_LOGIN_REMOVED = 'external_login_removed';
    public const string NEW_DEVICE = 'new_device';
    public const string PASSWORD_CHANGED = 'password_changed';
    public const string TWO_FACTOR_ON = 'two_factor_on';
    public const string TWO_FACTOR_OFF = 'two_factor_off';
    public const string DELETION_SCHEDULED = 'deletion_scheduled';
    public const string PAUSED = 'paused';
    public const string INACTIVE = 'inactive';

    private const string NAME = 'MenuChef';

    private const array MAILS = ['fr' => French::MAILS, 'en' => English::MAILS, 'es' => Spanish::MAILS, 'it' => Italian::MAILS];
    private const array COMMON = ['fr' => French::COMMON, 'en' => English::COMMON, 'es' => Spanish::COMMON, 'it' => Italian::COMMON];

    // The app page of a button whose link the caller does not give, and whether it is an alert's, where there is often nothing to do.
    private const array PAGES = [
        self::EMAIL_CHANGE_NOTICE => ['/settings', true],
        self::EXTERNAL_LOGIN_ADDED => ['/settings', true],
        self::EXTERNAL_LOGIN_REMOVED => ['/settings', true],
        self::NEW_DEVICE => ['/settings', true],
        self::PASSWORD_CHANGED => ['/forgot-password', true],
        self::TWO_FACTOR_ON => ['/legal/contact', true],
        self::TWO_FACTOR_OFF => ['/settings', true],
        self::DELETION_SCHEDULED => ['/login', false],
        self::PAUSED => ['/login', false],
        self::INACTIVE => ['/login', false],
    ];

    public function __construct(
        private MailerInterface $mailer,
        private Environment $twig,
        #[Autowire(env: 'MAILER_FROM')] private string $from,
        #[Autowire(env: 'DEFAULT_URI')] private string $site,
        #[Autowire(env: 'PROJECT_ENV')] private string $environment,
        #[Autowire(param: 'app.mail_logo')] private string $logo,
    ) {
    }

    /**
     * @param array<string, string|\DateTimeInterface> $values by placeholder, such as '{provider}': a date is written without its hour
     */
    public function send(string $type, string $language, string $to, array $values = [], ?string $link = null): void
    {
        $this->mailer->send($this->build($type, $language, $to, $values, $link));
    }

    /**
     * @param array<string, string|\DateTimeInterface> $values
     */
    public function build(string $type, string $language, string $to, array $values = [], ?string $link = null): Email
    {
        $short = isset(self::MAILS[substr($language, 0, 2)]) ? substr($language, 0, 2) : 'en';
        $locale = 'en' === $short && !str_starts_with($language, 'en') ? 'en-GB' : $language;
        $common = self::COMMON[$short];
        $now = new \DateTimeImmutable();
        // The server's zone, named by its city in the mail's language: an account has no zone of its own.
        $zone = strtr($common['zone'], ['{city}' => self::format($now, 'VVV', $locale)]);
        $values = array_map(static fn (string|\DateTimeInterface $value): string => \is_string($value) ? $value : self::format($value, [\IntlDateFormatter::LONG, \IntlDateFormatter::NONE], $locale), $values) + [
            '{account}' => $to,
            '{date}' => self::format($now, [\IntlDateFormatter::LONG, \IntlDateFormatter::SHORT], $locale).' ('.$zone.')',
            '{name}' => self::NAME,
        ];
        $text = self::MAILS[$short][$type] ?? throw new \LogicException(\sprintf('No mail "%s".', $type));
        $fill = static fn (string $text): string => strtr($text, $values);
        [$page, $alert] = self::PAGES[$type] ?? [null, false];
        $context = [
            'language' => $locale,
            'name' => self::NAME,
            'preprod' => 'preprod' === $this->environment,
            'logo' => is_file($this->logo),
            'common' => array_map($fill, $common),
            'title' => $fill($text['title']),
            'text' => $fill($text['text']),
            'facts' => array_map($fill, $text['facts']),
            'code' => $values['{code}'] ?? null,
            'button' => $fill($text['button']),
            'link' => $link ?? (null === $page ? null : rtrim($this->site, '/').'/'.$language.$page),
            'alert' => $alert,
            'note' => $fill($text['note']),
        ];

        $from = Address::create($this->from);
        $email = (new Email())
            ->from('' === $from->getName() ? new Address($from->getAddress(), self::NAME) : $from)
            ->to($to)
            ->subject($fill($text['subject']))
            ->text($this->twig->render('mail/account.txt.twig', $context))
            ->html($this->twig->render('mail/account.html.twig', $context));
        if ($context['logo']) {
            $email->addPart((new DataPart(new File($this->logo), 'logo', 'image/png'))->asInline());
        }

        return $email;
    }

    /**
     * @param string|array{int, int} $format
     */
    private static function format(\DateTimeInterface $at, string|array $format, string $locale): string
    {
        return (string) \IntlDateFormatter::formatObject($at, $format, $locale);
    }
}
