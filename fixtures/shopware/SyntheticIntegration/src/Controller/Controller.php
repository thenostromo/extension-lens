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

        $this->repository->search($id);
    }
}
