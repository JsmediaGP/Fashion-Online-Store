<?php

namespace App\Policies;

use App\Models\OrderIssue;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class OrderIssuePolicy
{
    public function view(User $user, OrderIssue $issue): Response
    {
        return $this->isCustomer($user, $issue) || $this->isDesigner($user, $issue) || $user->canReviewDesignerApplications()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function actAsCustomer(User $user, OrderIssue $issue): Response
    {
        return $this->isCustomer($user, $issue) ? Response::allow() : Response::denyAsNotFound();
    }

    public function actAsDesigner(User $user, OrderIssue $issue): Response
    {
        return $this->isDesigner($user, $issue) ? Response::allow() : Response::denyAsNotFound();
    }

    public function moderate(User $user, OrderIssue $issue): Response
    {
        return $user->canReviewDesignerApplications() ? Response::allow() : Response::denyAsNotFound();
    }

    private function isCustomer(User $user, OrderIssue $issue): bool
    {
        return $issue->order->user_id === $user->id;
    }

    private function isDesigner(User $user, OrderIssue $issue): bool
    {
        return $user->designerProfile !== null && $issue->designerOrder->designer_profile_id === $user->designerProfile->id;
    }
}
