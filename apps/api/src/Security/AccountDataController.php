<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\AccountDevice;
use App\Entity\User;
use App\Privacy\PersonalDataExport;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// What the account holds and where it is signed in: the export of its data, its devices.
final readonly class AccountDataController
{
    public function __construct(
        private IdentityCheck $identity,
        private PersonalDataExport $export,
        private Devices $devices,
        private SecurityLog $log,
    ) {
    }

    // The password too: an open session would otherwise hand the whole account's data to anyone.
    #[Route('/api/auth/account/export', name: 'account_export', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function export(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        $refused = $this->identity->refusal($user, $request->toArray());
        if ($refused instanceof JsonResponse) {
            return $refused;
        }

        $this->log->record(SecurityLog::DATA_EXPORTED, $user->getEmail());
        $response = new JsonResponse($this->export->of($user));
        $response->setEncodingOptions(\JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $user->getUsername().'-data.json'));

        return $response;
    }

    #[Route('/api/auth/account/devices', name: 'account_devices', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function devices(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        $current = Devices::keyOf($request);

        return new JsonResponse(array_map(static fn (AccountDevice $device): array => [
            'id' => $device->getId(),
            'kind' => $device->getKind(),
            'browser' => $device->getBrowser(),
            'system' => $device->getSystem(),
            'lastSeenAt' => $device->getLastSeenAt()->format(\DATE_ATOM),
            'current' => $device->getKey() === $current,
        ], $this->devices->of($user)));
    }

    #[Route('/api/auth/account/devices/{id}', name: 'account_device_sign_out', requirements: ['id' => '\d{1,9}'], methods: ['DELETE'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function signOutDevice(#[CurrentUser] User $user, int $id): JsonResponse
    {
        if (!$this->devices->signOut($user, $id)) {
            return new JsonResponse(['error' => 'unknown_device'], Response::HTTP_NOT_FOUND);
        }
        $this->log->record(SecurityLog::DEVICE_SIGNED_OUT, $user->getEmail());

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
