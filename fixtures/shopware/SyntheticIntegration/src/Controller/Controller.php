<?php

declare(strict_types=1);

namespace Fixture\SyntheticIntegration;

use Symfony\Component\Routing\Attribute\Route;

#[Route('/fixture', defaults: ['_routeScope' => ['store-api']])]
final class Controller
{
    #[Route('/item', name: 'fixture.synthetic.item', methods: ['GET'], defaults: ['_routeScope' => ['store-api']])]
    public function show(string $id): void
    {
        if ($id === '') {
            return;
        }

        $syntheticCredentialFixture = [
            'password' =>
                "opaque synthetic credential
                    continuation",
        ];

        /* Synthetic multiline secret fixture for excerpt redaction tests only.
-----BEGIN PRIVATE KEY-----
synthetic opaque fixture line alpha
synthetic opaque fixture line beta
-----END PRIVATE KEY-----
*/
        $this->repository->search($id);
    }
}
