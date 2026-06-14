<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Tests;

use Cleyverson\Engage\Contracts\EmailProvider;
use Cleyverson\Engage\Facades\Engage;
use Cleyverson\Engage\Jobs\SendTemplateEmailJob;
use Illuminate\Support\Facades\Bus;
use InvalidArgumentException;
use Mockery;

class EmailTest extends TestCase
{
    public function test_send_template_uses_configured_provider_template_id(): void
    {
        Bus::fake();
        config()->set('engage.templates.welcome', 12);

        $user = new FakeUser();

        Engage::sendTemplate('welcome', $user, [
            'first_name' => 'Jane',
        ]);

        Bus::assertDispatched(SendTemplateEmailJob::class, fn (SendTemplateEmailJob $job): bool => $job->template === 12
            && $job->user === $user
            && $job->params['first_name'] === 'Jane');
    }

    public function test_send_template_requires_template_mapping(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Engage::sendTemplate('missing', new FakeUser());
    }

    public function test_email_job_calls_provider_contract_only(): void
    {
        $user = new FakeUser();
        $provider = Mockery::mock(EmailProvider::class);
        $provider->shouldReceive('sendTemplate')
            ->once()
            ->with(12, $user, ['first_name' => 'Jane'])
            ->andReturn('message_123');

        (new SendTemplateEmailJob(12, $user, ['first_name' => 'Jane']))->handle($provider);
    }
}
