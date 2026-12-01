<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;

class PolicyPageController extends Controller
{
    public function __invoke(): View
    {
        $view = match (Route::currentRouteName()) {
            'policies.terms' => 'policies.terms',
            'policies.privacy' => 'policies.privacy',
            'policies.returns' => 'policies.returns',
            default => 'policies.help',
        };

        return view($view, [
            'fee' => config('marketplace.platform_fee'),
            'reportDays' => config('marketplace.report_days'),
            'deadlines' => config('marketplace.issue_deadline_days'),
            'unpaidHours' => (int) config('marketplace.unpaid_order_hours'),
            'quoteHours' => (int) config('marketplace.delivery_quote_hours'),
            'supportEmail' => config('marketplace.support_email'),
        ]);
    }
}
