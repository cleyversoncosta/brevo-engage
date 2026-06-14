<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Providers\Brevo;

use RuntimeException;
use Throwable;

abstract class AbstractBrevoProvider
{
    protected function brevo(): object
    {
        foreach (['brevo', 'laravel-brevo', 'Brevo'] as $binding) {
            if (app()->bound($binding)) {
                $client = app($binding);

                if (is_object($client)) {
                    return $client;
                }
            }
        }

        $facade = \RizwanSarfraz\LaravelBrevo\Facades\Brevo::class;

        if (class_exists($facade)) {
            $client = $facade::getFacadeRoot();

            if (is_object($client)) {
                return $client;
            }
        }

        throw new RuntimeException('The sarfrazrizwan/laravel-brevo client could not be resolved from the container.');
    }

    /**
     * @param array<int, mixed> $arguments
     */
    protected function call(object $client, string $method, array $arguments = []): mixed
    {
        if (method_exists($client, $method)) {
            return $client->{$method}(...$arguments);
        }

        try {
            return $client->{$method}(...$arguments);
        } catch (Throwable $exception) {
            throw new RuntimeException(
                "The Brevo client does not expose an expected [{$method}] method.",
                previous: $exception,
            );
        }
    }

    protected function contactsApi(object $client): object
    {
        foreach (['contacts', 'contactsApi', 'getContactsApi'] as $method) {
            try {
                $api = $this->call($client, $method);

                if (is_object($api)) {
                    return $api;
                }
            } catch (RuntimeException) {
                continue;
            }
        }

        return $client;
    }

    protected function emailApi(object $client): object
    {
        foreach (['smtp', 'smtpApi', 'transactionalEmails', 'getTransactionalEmailsApi'] as $method) {
            try {
                $api = $this->call($client, $method);

                if (is_object($api)) {
                    return $api;
                }
            } catch (RuntimeException) {
                continue;
            }
        }

        return $client;
    }
}
