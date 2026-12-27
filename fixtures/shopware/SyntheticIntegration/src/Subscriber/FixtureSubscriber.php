<?php

declare(strict_types=1);

namespace Fixture\SyntheticIntegration\Subscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class FixtureSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return ['fixture.synthetic.event' => 'onFixtureEvent'];
    }

    public function onFixtureEvent(object $event): void
    {
    }
}
