<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function view(User $user, Ticket $ticket): bool
    {
        if (! $user->can('support.ticket.view')) {
            return false;
        }

        if ($user->can('support.ticket.view_all')) {
            return true;
        }

        // کارشناس: فقط تیکت‌های تخصیصی
        return $ticket->assignee_id === $user->id;
    }

    public function respond(User $user, Ticket $ticket): bool
    {
        if (! $user->can('support.ticket.respond')) {
            return false;
        }

        return $user->can('support.ticket.view_all') || $ticket->assignee_id === $user->id;
    }

    public function assign(User $user): bool
    {
        return $user->can('support.ticket.assign');
    }

    public function close(User $user): bool
    {
        return $user->can('support.ticket.close');
    }
}
