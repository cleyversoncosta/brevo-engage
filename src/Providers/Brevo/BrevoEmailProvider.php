<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Providers\Brevo;

use Brevo\Client\Model\SendSmtpEmail;
use Cleyverson\Engage\Contracts\EmailProvider;
use Cleyverson\Engage\Support\UserResolver;
use RuntimeException;

class BrevoEmailProvider extends AbstractBrevoProvider implements EmailProvider
{
    public function __construct(private readonly UserResolver $users)
    {
    }

    /**
     * @param array<string, mixed> $params
     */
    public function sendTemplate(int|string $template, object $user, array $params = []): ?string
    {
        $email = $this->users->email($user);

        if ($email === null) {
            throw new RuntimeException('Engage template emails require a user email address.');
        }

        $payload = [
            'templateId' => (int) $template,
            'to' => [[
                'email' => $email,
                'name' => $this->users->value($user, 'name'),
            ]],
            'params' => $params,
        ];

        $api = $this->emailApi($this->brevo());

        foreach (['sendTransacEmail', 'sendTemplateEmail', 'sendEmail'] as $method) {
            try {
                $response = $this->call($api, $method, [new SendSmtpEmail($payload)]);

                return $this->providerId($response);
            } catch (RuntimeException) {
                continue;
            }
        }

        throw new RuntimeException('Unable to send the template email because the Brevo email API method was not found.');
    }

    private function providerId(mixed $response): ?string
    {
        if (is_array($response)) {
            return isset($response['messageId']) ? (string) $response['messageId'] : null;
        }

        if (is_object($response) && isset($response->messageId)) {
            return (string) $response->messageId;
        }

        return null;
    }
}
