<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\EmailQueue;
use Core\ErrorHandler;
use Core\View;
use PHPMailer\PHPMailer\PHPMailer;
use Throwable;

/**
 * Every email is saved to email_queue first, then sent. A message that fails is
 * retried by "php cli.php mail:send", so nothing a visitor sends is ever lost.
 *
 * Drivers (MAIL_DRIVER): smtp sends through PHPMailer; log writes the message to
 * storage/logs/mail-YYYY-MM-DD.log for local work; array keeps it in memory for tests.
 */
final class Mailer
{
    /** @var list<array{to: string, subject: string, html: string, text: string}> */
    public static array $sent = [];

    /**
     * Render an email view and add it to the queue.
     *
     * @param array<string, mixed> $data
     */
    public static function queue(string $toEmail, ?string $toName, string $subject, string $view, array $data = []): int
    {
        $html = View::make('emails/layout', ['subject' => $subject, 'content' => View::make('emails/' . $view, $data)]);

        return EmailQueue::add($toEmail, $toName, $subject, $html, self::toText($html));
    }

    /**
     * Send messages that are due. Pass IDs to send only those, such as the ones
     * just queued by a form, so the visitor's confirmation goes out straight away.
     *
     * @param list<int>|null $ids
     * @return array{sent: int, failed: int}
     */
    public static function sendDue(?array $ids = null, int $limit = 20): array
    {
        $sent = 0;
        $failed = 0;

        foreach (EmailQueue::due($limit, $ids) as $message) {
            try {
                self::deliver($message);
                EmailQueue::markSent((int) $message['id']);
                $sent++;
            } catch (Throwable $e) {
                EmailQueue::markFailed((int) $message['id'], (int) $message['attempts'], $e->getMessage());
                ErrorHandler::log($e);
                $failed++;
            }
        }

        return ['sent' => $sent, 'failed' => $failed];
    }

    /**
     * @param array<string, mixed> $message
     */
    private static function deliver(array $message): void
    {
        $driver = (string) config('mail.driver', 'log');

        if ($driver === 'array') {
            self::$sent[] = [
                'to' => (string) $message['to_email'],
                'subject' => (string) $message['subject'],
                'html' => (string) $message['html_body'],
                'text' => (string) $message['text_body'],
            ];

            return;
        }

        if ($driver === 'log') {
            $dir = base_path('storage/logs');
            file_put_contents(
                $dir . '/mail-' . date('Y-m-d') . '.log',
                sprintf("[%s] To: %s\nSubject: %s\n\n%s\n%s\n\n", date('Y-m-d H:i:s'), $message['to_email'], $message['subject'], $message['text_body'], str_repeat('-', 60)),
                FILE_APPEND | LOCK_EX,
            );

            return;
        }

        self::compose($message)->send();
    }

    /**
     * The SMTP message, ready to send. Kept apart from sending so tests can check
     * what would go out.
     *
     * @param array<string, mixed> $message
     */
    public static function compose(array $message): PHPMailer
    {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = (string) config('mail.host');
        $mail->Port = (int) config('mail.port');
        $mail->SMTPAuth = config('mail.username') !== '';
        $mail->Username = (string) config('mail.username');
        $mail->Password = (string) config('mail.password');
        $mail->SMTPSecure = config('mail.encryption') === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom((string) config('mail.from.address'), (string) config('mail.from.name'));
        $mail->addAddress((string) $message['to_email'], (string) ($message['to_name'] ?? ''));
        $mail->Subject = (string) $message['subject'];
        $mail->isHTML(true);
        $html = (string) $message['html_body'];
        $imageBase = self::imageBase();
        if ($imageBase !== null) {
            $html = self::linkImages($html, $imageBase);
        } else {
            foreach (self::images($html) as $cid => $file) {
                $mail->addEmbeddedImage($file, $cid, basename($file));
            }
        }
        $mail->Body = $html;
        $mail->AltBody = (string) $message['text_body'];

        return $mail;
    }

    /**
     * The brand images an email refers to as cid:name, mapped to their files.
     *
     * @return array<string, string>
     */
    public static function images(string $html): array
    {
        $files = [];
        preg_match_all('/cid:([a-z]+)/', $html, $matches);
        foreach (array_unique($matches[1]) as $cid) {
            foreach (['png', 'jpg'] as $ext) {
                $file = base_path('public/assets/email/' . $cid . '.' . $ext);
                if (is_file($file)) {
                    $files[$cid] = $file;
                    break;
                }
            }
        }

        return $files;
    }

    /**
     * Where emails load their brand images from, or null to attach them instead.
     * Linked images are not listed as attachments in Gmail and other mail apps, so
     * they are linked whenever there is a public address to link to.
     */
    public static function imageBase(): ?string
    {
        $base = rtrim((string) config('mail.image_url', ''), '/');
        if ($base !== '') {
            return $base;
        }

        // The site's own folder works once mail services can reach it, which a local computer is not.
        $site = url('assets/email');
        $host = strtolower((string) parse_url($site, PHP_URL_HOST));

        return preg_match('/^(localhost|127\.|10\.|192\.168\.|\[::1\])|\.(test|local|localhost)$/', $host) ? null : $site;
    }

    /**
     * The email with each cid: image swapped for its web address under $base.
     */
    public static function linkImages(string $html, string $base): string
    {
        return (string) preg_replace_callback('/cid:([a-z]+)/', static function (array $m) use ($base): string {
            $file = array_values(self::images('cid:' . $m[1]))[0] ?? '';

            return $file !== '' ? rtrim($base, '/') . '/' . basename($file) : '';
        }, $html);
    }

    /**
     * The email as a browser would show it, with images loaded from the site.
     * Used by the admin preview.
     */
    public static function preview(string $html): string
    {
        return self::linkImages($html, url('assets/email'));
    }

    /**
     * A plain-text copy of an HTML email, with links written out.
     */
    public static function toText(string $html): string
    {
        $html = (string) preg_replace('#<(head|style)\b.*?</\1>#si', '', $html);
        $html = (string) preg_replace('#<a [^>]*href="([^"]+)"[^>]*>(.*?)</a>#si', '$2 ($1)', $html);
        $html = (string) preg_replace('#<br\s*/?>|</(p|tr|h1|h2|h3|li|div)>#i', "\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = (string) preg_replace("/[ \t]+/", ' ', $text);
        $text = (string) preg_replace("/\n\s*\n\s*/", "\n\n", $text);

        return trim($text);
    }
}
