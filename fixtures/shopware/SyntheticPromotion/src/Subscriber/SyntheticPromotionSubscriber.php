<?php

declare(strict_types=1);

namespace SyntheticPromotion\Subscriber;

use Shopware\Core\Checkout\Cart\Event\CartLoadedEvent as CartEvent;
use Shopware\Core\Framework\Event\EventSubscriberInterface as SubscriberContract;
use Shopware\Core\System\SystemConfig\SystemConfigService as PluginConfigService;
/** Synthetic example demonstrating a configuration-gated cart condition. */
final class SyntheticPromotionSubscriber implements SubscriberContract
{
    public const EXTRA_EVENT = 'synthetic.promotion.extra';

    public function __construct(private readonly PluginConfigService $systemConfig)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            CartEvent::class => 'onCartLoaded',
            'synthetic.promotion.literal' => ['onLiteralEvent', 17],
            self::EXTRA_EVENT => 'onExtraEvent',
            self::dynamicEventName() => 'onDynamicEvent',
        ];
    }

    public function onCartLoaded(CartEvent $event): void
    {
    }

    public function onLiteralEvent(object $event): void
    {
    }

    public function onExtraEvent(object $event): void
    {
    }

    public function onDynamicEvent(object $event): void
    {
    }

    private static function dynamicEventName(): string
    {
        return 'synthetic.promotion.dynamic';
    }

    public function configuredPromotionEnabled(): mixed
    {
        return $this->systemConfig->get('SyntheticPromotion.config.promotionEnabled');
    }

    public function dynamicallyConfiguredValue(string $key): mixed
    {
        return $this->systemConfig->get($key);
    }

    public function shouldEvaluate(CartEvent $event, bool $promotionEnabled): bool
    {
        return $promotionEnabled && $event->getCart()->getLineItems()->count() > 0;
    }
}
