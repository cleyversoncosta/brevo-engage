<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Providers\Mautic;

use Mautic\Auth\ApiAuth;
use Mautic\Auth\AuthInterface;
use Mautic\MauticApi;
use RuntimeException;

class MauticClient
{
    private ?AuthInterface $auth = null;

    private ?object $contacts = null;

    private ?object $segments = null;

    private ?object $tags = null;

    public function __construct(
        private readonly ?ApiAuth $authFactory = null,
        private readonly ?MauticApi $apiFactory = null,
    ) {
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function ensureContact(string $email, array $attributes = []): int
    {
        $payload = array_filter(['email' => $email] + $attributes, static fn (mixed $value): bool => $value !== null);
        $contact = $this->findContactByEmail($email);

        if ($contact !== null) {
            $id = $this->idFrom($contact, 'contact');
            $response = $this->contactsApi()->edit($id, $payload);
            $this->assertSuccessful($response, "Unable to update Mautic contact [{$email}].");

            return $this->idFrom($response['contact'] ?? $contact, 'contact');
        }

        $response = $this->contactsApi()->create($payload);
        $this->assertSuccessful($response, "Unable to create Mautic contact [{$email}].");

        return $this->idFrom($response['contact'] ?? [], 'contact');
    }

    public function deleteContact(int $contactId): void
    {
        $response = $this->contactsApi()->delete($contactId);
        $this->assertSuccessful($response, "Unable to delete Mautic contact [{$contactId}].");
    }

    public function addTagToContact(int $contactId, string $tag): void
    {
        $this->ensureTag($tag);

        $tags = $this->contactTags($contactId);

        if (! in_array($tag, $tags, true)) {
            $tags[] = $tag;
        }

        $response = $this->contactsApi()->edit($contactId, ['tags' => array_values($tags)]);
        $this->assertSuccessful($response, "Unable to add Mautic tag [{$tag}] to contact [{$contactId}].");
    }

    public function removeTagFromContact(int $contactId, string $tag): void
    {
        $tags = array_values(array_filter(
            $this->contactTags($contactId),
            static fn (string $current): bool => $current !== $tag,
        ));

        $response = $this->contactsApi()->edit($contactId, ['tags' => $tags]);
        $this->assertSuccessful($response, "Unable to remove Mautic tag [{$tag}] from contact [{$contactId}].");
    }

    public function ensureSegment(string $segment): int
    {
        $existing = $this->findSegmentByName($segment);

        if ($existing !== null) {
            return $this->idFrom($existing, 'segment');
        }

        $response = $this->segmentsApi()->create([
            'name' => $segment,
            'description' => 'Created by Engage.',
            'isPublished' => true,
            'isGlobal' => true,
            'filters' => [],
        ]);
        $this->assertSuccessful($response, "Unable to create Mautic segment [{$segment}].");

        return $this->idFrom($response['list'] ?? [], 'segment');
    }

    public function addContactToSegment(int $contactId, string $segment): void
    {
        $segmentId = $this->ensureSegment($segment);
        $response = $this->segmentsApi()->addContact($segmentId, $contactId);
        $this->assertSuccessful($response, "Unable to add Mautic contact [{$contactId}] to segment [{$segment}].");
    }

    public function removeContactFromSegment(int $contactId, string $segment): void
    {
        $segmentId = $this->ensureSegment($segment);
        $response = $this->segmentsApi()->removeContact($segmentId, $contactId);
        $this->assertSuccessful($response, "Unable to remove Mautic contact [{$contactId}] from segment [{$segment}].");
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findContactByEmail(string $email): ?array
    {
        $response = $this->contactsApi()->getList('email:' . $email, 0, 1);
        $this->assertSuccessful($response, "Unable to search Mautic contact [{$email}].");

        return $this->firstItem($response['contacts'] ?? []);
    }

    private function ensureTag(string $tag): int
    {
        $existing = $this->findTagByName($tag);

        if ($existing !== null) {
            return $this->idFrom($existing, 'tag');
        }

        $response = $this->tagsApi()->create(['tag' => $tag]);
        $this->assertSuccessful($response, "Unable to create Mautic tag [{$tag}].");

        return $this->idFrom($response['tag'] ?? [], 'tag');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findTagByName(string $tag): ?array
    {
        $response = $this->tagsApi()->getList($tag, 0, 10);
        $this->assertSuccessful($response, "Unable to search Mautic tag [{$tag}].");

        foreach ($response['tags'] ?? [] as $candidate) {
            if (is_array($candidate) && (($candidate['tag'] ?? $candidate['name'] ?? null) === $tag)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findSegmentByName(string $segment): ?array
    {
        $response = $this->segmentsApi()->getList($segment, 0, 10);
        $this->assertSuccessful($response, "Unable to search Mautic segment [{$segment}].");

        foreach ($response['lists'] ?? [] as $candidate) {
            if (is_array($candidate) && (($candidate['name'] ?? null) === $segment)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function contactTags(int $contactId): array
    {
        $response = $this->contactsApi()->get($contactId);
        $this->assertSuccessful($response, "Unable to read Mautic contact [{$contactId}].");

        $tags = $response['contact']['tags'] ?? [];

        if (! is_array($tags)) {
            return [];
        }

        $normalized = [];

        foreach ($tags as $tag) {
            if (is_string($tag) && $tag !== '') {
                $normalized[] = $tag;
            }

            if (is_array($tag)) {
                $name = $tag['tag'] ?? $tag['name'] ?? null;

                if (is_string($name) && $name !== '') {
                    $normalized[] = $name;
                }
            }
        }

        return array_values(array_unique($normalized));
    }

    private function contactsApi(): object
    {
        return $this->contacts ??= $this->api('contacts');
    }

    private function segmentsApi(): object
    {
        return $this->segments ??= $this->api('segments');
    }

    private function tagsApi(): object
    {
        return $this->tags ??= $this->api('tags');
    }

    private function api(string $context): object
    {
        return ($this->apiFactory ?? new MauticApi())->newApi($context, $this->auth(), $this->baseUrl());
    }

    private function auth(): AuthInterface
    {
        return $this->auth ??= ($this->authFactory ?? new ApiAuth())->newAuth([
            'userName' => $this->username(),
            'password' => $this->password(),
        ], 'BasicAuth');
    }

    private function baseUrl(): string
    {
        $baseUrl = config('engage.mautic.base_url');

        if (! is_string($baseUrl) || $baseUrl === '') {
            throw new RuntimeException('Mautic base URL is not configured.');
        }

        return $baseUrl;
    }

    private function username(): string
    {
        $username = config('engage.mautic.username');

        if (! is_string($username) || $username === '') {
            throw new RuntimeException('Mautic username is not configured.');
        }

        return $username;
    }

    private function password(): string
    {
        $password = config('engage.mautic.password');

        if (! is_string($password) || $password === '') {
            throw new RuntimeException('Mautic password is not configured.');
        }

        return $password;
    }

    /**
     * @param array<mixed> $items
     * @return array<string, mixed>|null
     */
    private function firstItem(array $items): ?array
    {
        foreach ($items as $item) {
            if (is_array($item)) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $response
     */
    private function assertSuccessful(array $response, string $message): void
    {
        if (($response['errors'] ?? []) === []) {
            return;
        }

        $error = $response['errors'][0]['message'] ?? null;

        throw new RuntimeException(is_string($error) && $error !== '' ? "{$message} {$error}" : $message);
    }

    /**
     * @param array<string, mixed> $item
     */
    private function idFrom(array $item, string $resource): int
    {
        $id = $item['id'] ?? null;

        if (is_int($id)) {
            return $id;
        }

        if (is_string($id) && ctype_digit($id)) {
            return (int) $id;
        }

        throw new RuntimeException("Mautic {$resource} response did not include an ID.");
    }
}
