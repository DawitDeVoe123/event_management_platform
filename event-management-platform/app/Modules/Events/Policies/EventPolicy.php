<?php

namespace App\Modules\Events\Policies;

use App\Modules\Registration\Models\User;
use App\Modules\Events\Models\Event;

class EventPolicy
{
    /**
     * Determine if the user can view any events.
     */
    public function viewAny(?User $user): bool
    {
        return true; // Public can view events
    }

    /**
     * Determine if the user can view the event.
     */
    public function view(?User $user, Event $event): bool
    {
        // Public events are viewable by anyone
        if ($event->status === 'published') {
            return true;
        }

        // Draft/cancelled events only visible to owner and admins
        return $user && (
            $user->id === $event->user_id || 
            $user->hasAnyRole(['admin', 'super-admin'])
        );
    }

    /**
     * Determine if the user can create events.
     */
    public function create(User $user): bool
    {
        // Check if user is admin OR approved creator/vendor
        return $user->is_active && (
            $user->hasAnyRole(['admin', 'super-admin']) ||
            ($user->user_type === 'event_creator' && $user->is_approved)
        );
    }

    /**
     * Determine if the user can update the event.
     */
    public function update(User $user, Event $event): bool
    {
        // Admins can edit any event
        if ($user->hasAnyRole(['admin', 'super-admin'])) {
            return true;
        }

        // Creators can edit their own events if approved
        return $user->id === $event->user_id && 
               $user->user_type === 'event_creator' && 
               $user->is_approved;
    }

    /**
     * Determine if the user can delete the event.
     */
    public function delete(User $user, Event $event): bool
    {
        // Only admins can delete events
        return $user->hasAnyRole(['admin', 'super-admin']);
    }

    /**
     * Determine if the user can publish the event.
     */
    public function publish(User $user, Event $event): bool
    {
        // Admins can publish any event
        if ($user->hasAnyRole(['admin', 'super-admin'])) {
            return true;
        }

        // Creators can publish their own events if approved
        return $user->id === $event->user_id && 
               $user->user_type === 'event_creator' && 
               $user->is_approved;
    }

    /**
     * Determine if the user can cancel the event.
     */
    public function cancel(User $user, Event $event): bool
    {
        // Admins can cancel any event
        if ($user->hasAnyRole(['admin', 'super-admin'])) {
            return true;
        }

        // Creators can cancel their own events if approved
        return $user->id === $event->user_id && 
               $user->user_type === 'event_creator' && 
               $user->is_approved;
    }

    /**
     * Determine if the user can duplicate the event.
     */
    public function duplicate(User $user, Event $event): bool
    {
        // Admins can duplicate any event
        if ($user->hasAnyRole(['admin', 'super-admin'])) {
            return true;
        }

        // Creators can duplicate their own events if approved
        return $user->id === $event->user_id && 
               $user->user_type === 'event_creator' && 
               $user->is_approved;
    }

    /**
     * Determine if the user can manage bookings for this event.
     */
    public function manageBookings(User $user, Event $event): bool
    {
        // Admins can manage bookings for any event
        if ($user->hasAnyRole(['admin', 'super-admin'])) {
            return true;
        }

        // Creators can manage bookings for their own events if approved
        return $user->id === $event->user_id && 
               $user->user_type === 'event_creator' && 
               $user->is_approved;
    }

    /**
     * Determine if the user can check-in attendees for this event.
     */
    public function checkInAttendees(User $user, Event $event): bool
    {
        // Admins can check-in for any event
        if ($user->hasAnyRole(['admin', 'super-admin'])) {
            return true;
        }

        // Creators can check-in attendees for their own events if approved
        return $user->id === $event->user_id && 
               $user->user_type === 'event_creator' && 
               $user->is_approved;
    }
}