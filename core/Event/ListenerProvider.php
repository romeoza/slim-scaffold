<?php
declare(strict_types=1);

namespace Core\Event;

use Psr\EventDispatcher\ListenerProviderInterface;

/**
 * Simple in-memory listener registry.
 *
 * Register listeners in ioc.php when building the container, then inject
 * EventDispatcher wherever events need to be dispatched.
 *
 * Usage (ioc.php):
 *   $provider->listen(LowStockEvent::class,
 *       new CreateLowStockNotificationListener($notificationRepo));
 *   $provider->listen(OrderStatusChangedEvent::class,
 *       new LogOrderStatusChangeListener());
 */
final class ListenerProvider implements ListenerProviderInterface
{
    /** @var array<class-string, callable[]> */
    private array $listeners = [];

    /**
     * Register a listener for a specific event class.
     *
     * @param class-string $eventClass  Fully-qualified event class name.
     * @param callable     $listener    Any callable; receives the event as its only argument.
     */
    public function listen(string $eventClass, callable $listener): void
    {
        $this->listeners[$eventClass][] = $listener;
    }

    /**
     * {@inheritDoc}
     *
     * Returns all listeners whose registered event class matches the given
     * event (exact class match — no inheritance walk for simplicity).
     */
    public function getListenersForEvent(object $event): iterable
    {
        return $this->listeners[$event::class] ?? [];
    }
}
