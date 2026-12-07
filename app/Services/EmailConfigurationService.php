<?php

namespace App\Services;

use App\Models\SmtpConfiguration;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

class EmailConfigurationService
{
    public function configured(): bool
    {
        $configuration = SmtpConfiguration::query()->first();

        try {
            return $configuration !== null && $configuration->is_enabled && $configuration->password !== null;
        } catch (\Throwable) {
            return false;
        }
    }

    public function apply(): bool
    {
        $configuration = SmtpConfiguration::query()->first();
        if (! $configuration || ! $configuration->is_enabled || ! $configuration->password) {
            return false;
        }

        $scheme = match ($configuration->encryption) {
            'ssl' => 'smtps',
            'starttls' => 'smtp',
            default => null,
        };
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp' => [
                'transport' => 'smtp',
                'scheme' => $scheme,
                'host' => $configuration->host,
                'port' => $configuration->port,
                'username' => $configuration->username,
                'password' => $configuration->password,
                'timeout' => 10,
                'require_tls' => $configuration->encryption === 'starttls',
                'auto_tls' => $configuration->encryption !== 'ssl',
                'local_domain' => parse_url((string) config('app.url'), PHP_URL_HOST),
            ],
            'mail.from.address' => $configuration->from_email,
            'mail.from.name' => $configuration->from_name,
        ]);
        Mail::purge('smtp');

        return true;
    }

    public function testConnection(): void
    {
        if (! $this->apply()) {
            throw new RuntimeException('Email service is disabled or SMTP credentials are incomplete.');
        }

        $transport = Mail::mailer('smtp')->getSymfonyTransport();
        if (! $transport instanceof EsmtpTransport) {
            throw new RuntimeException('SMTP transport could not be created.');
        }

        $transport->start();
        $transport->stop();
    }
}
