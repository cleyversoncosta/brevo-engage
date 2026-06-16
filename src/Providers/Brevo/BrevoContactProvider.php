<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Providers\Brevo;

use Brevo\Client\Model\AddContactToList;
use Brevo\Client\Model\RemoveContactFromList;
use Cleyverson\Engage\Contracts\ContactProvider;
use RuntimeException;

class BrevoContactProvider extends AbstractBrevoProvider implements ContactProvider
{
    public function __construct(private readonly BrevoContactGateway $contacts)
    {
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function identify($user, array $attributes = []): void
    {
        $this->contacts->identify($user, $attributes);
    }

    public function syncUser($user): void
    {
        $this->identify($user);
    }

    public function deleteUser($user): void
    {
        $email = $this->contacts->emailForUser($user);
        $api = $this->contactsApi($this->brevo());

        foreach (['deleteContact', 'delete', 'removeContact'] as $method) {
            try {
                $this->call($api, $method, [$email]);

                return;
            } catch (RuntimeException) {
                continue;
            }
        }

        throw new RuntimeException('Unable to delete the contact because the Brevo contact API method was not found.');
    }

    public function addToList(string $list, $user): void
    {
        $this->updateList($list, $user, ['addContactToList', 'addToList']);
    }

    public function removeFromList(string $list, $user): void
    {
        $this->updateList($list, $user, ['removeContactFromList', 'removeFromList']);
    }

    /**
     * @param array<string, mixed> $properties
     */
    public function track(string $event, $user, array $properties = []): void
    {
    }

    public function addTag(string $tag, $user): void
    {
        throw new RuntimeException('Brevo tag operations are not supported by this provider.');
    }

    public function removeTag(string $tag, $user): void
    {
        throw new RuntimeException('Brevo tag operations are not supported by this provider.');
    }

    public function addToSegment(string $segment, $user): void
    {
        $this->addToList($segment, $user);
    }

    public function removeFromSegment(string $segment, $user): void
    {
        $this->removeFromList($segment, $user);
    }

    /**
     * @param array<int, string> $methods
     */
    private function updateList(string $list, $user, array $methods): void
    {
        $listId = config("engage.lists.{$list}", $list);
        $email = $this->contacts->emailForUser($user);
        $api = $this->contactsApi($this->brevo());
        $payload = str_starts_with($methods[0], 'remove')
            ? new RemoveContactFromList(['emails' => [$email]])
            : new AddContactToList(['emails' => [$email]]);

        foreach ($methods as $method) {
            try {
                $this->call($api, $method, [$listId, $payload]);

                return;
            } catch (RuntimeException) {
                continue;
            }
        }

        throw new RuntimeException("Unable to update Brevo list [{$list}] because no supported list API method was found.");
    }
}
