<?php

declare(strict_types=1);

namespace SyntheticPromotion\Subscriber;

use Shopware\Core\Checkout\Cart\Event\CartLoadedEvent;
/** Synthetic example demonstrating a configuration-gated cart condition. */
final class SyntheticPromotionSubscriber
{
    public function shouldEvaluate(CartLoadedEvent $event, bool $promotionEnabled): bool
    {
        return $promotionEnabled && $event->getCart()->getLineItems()->count() > 0;
    }
}
