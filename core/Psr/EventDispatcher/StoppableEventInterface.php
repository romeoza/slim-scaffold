<?php
declare(strict_types=1);

namespace Psr\EventDispatcher;

/**
 * An Event whose processing may be interrupted when the event has been handled.
 *
 * PSR-14 stub — bundled to avoid a network dependency on psr/event-dispatcher.
 */
interface StoppableEventInterface
{
    /**
     * Is propagation stopped?
     *
     * This will typically only be used by the Dispatcher to determine if the
     * previous listener halted propagation.
     *
     * @return bool TRUE if the Event is complete and no further listeners should be called.
     *              FALSE to continue calling listeners.
     */
    public function isPropagationStopped(): bool;
}
