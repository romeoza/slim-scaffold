<?php
declare(strict_types=1);

namespace Core\Event;

use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\EventDispatcher\StoppableEventInterface;

/**
 * PSR-14 compatible event dispatcher.
 *
 * Iterates the listeners returned by the ListenerProvider and calls each one
 * with the event.  Propagation stops early if the event implements
 * StoppableEventInterface and isPropagationStopped() returns true.
 *
 * Listeners that throw exceptions are caught and logged (dev) or silently
 * swallowed (prod) so a failing listener never breaks the primary request.
 *
 * Inject EventDispatcher wherever events are dispatched:
 *
 *   class ProductService {
 *       public function __construct(
 *           private ProductRepository $products,
 *           private EventDispatcher   $events,
 *       ) {}
 *
 *       public function update(int $id, …): Result {
 *           …
 *           $this->events->dispatch(new LowStockEvent($id, $name, $qty, $threshold));
 *           return Result::ok();
 *       }
 *   }
 */
final class EventDispatcher implements EventDispatcherInterface
{
    public function __construct(private readonly ListenerProvider $provider) {}

    /**
     * {@inheritDoc}
     */
    public function dispatch(object $event): object
    {
        foreach ($this->provider->getListenersForEvent($event) as $listener) {
            if ($event instanceof StoppableEventInterface
                && $event->isPropagationStopped()) {
                break;
            }

            try {
                $listener($event);
            } catch (\Throwable $e) {
                // Listener failures must never crash the primary request.
                if (defined('DEV_MODE') && DEV_MODE) {
                    throw $e;   // Re-throw in dev so problems surface immediately.
                }
                // In production: log and continue to next listener.
                error_log('[EventDispatcher] Listener ' . get_class($event) . ': ' . $e->getMessage());
            }
        }

        return $event;
    }
}
