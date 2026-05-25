<?php
declare(strict_types=1);

namespace Core\Event;

/**
 * Marker interface for all domain events.
 *
 * Implementing this interface is not strictly required (PSR-14 dispatchers
 * accept any object), but it provides a common type hint for listeners and
 * makes it easy to search the codebase for all event classes.
 *
 * Usage:
 *   final class OrderStatusChangedEvent implements EventInterface { … }
 */
interface EventInterface {}
