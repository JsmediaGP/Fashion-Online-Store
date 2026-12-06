<x-policy-page title="Help" intro="Quick answers about buying, custom orders, problems and selling." current="help">
    @foreach ([
        'Buying' => [
            ['How do I pay?', 'Place your order, then pay with Paystack from the order page. If you paid but the page has not changed, choose Verify my payment.'],
            ['Why can I not pay for delivery yet?', 'The designer must price delivery first. We notify you when the price is ready to accept.'],
            ['What is the platform fee?', 'It is '.rtrim(rtrim(number_format($fee['percent'], 2), '0'), '.').'% of the items, at least ₦'.number_format($fee['minimum_minor'] / 100).' and at most ₦'.number_format($fee['maximum_minor'] / 100).', once per order. It keeps the marketplace running.'],
            ['How long is my order kept?', "Pay within {$unpaidHours} hours, or the order may be cancelled so others can buy the items."],
            ['What is the private handover code?', 'It proves you received your item. Give it only to the person handing the item to you.'],
        ],
        'Custom orders' => [
            ['How does a custom order work?', 'Open a designer’s page and send a request. The designer sends a quote. You accept and pay, then follow the progress and fittings.'],
            ['Can I change a quote?', 'Yes. Send a message and ask for changes before you accept it.'],
            ['Is my money safe?', 'Asonex holds it. Part may be released for materials when work starts, and the rest after delivery and the report period.'],
            ['Why can I not send a request to a designer?', 'They may be away, fully booked or not taking orders. Their page shows the reason.'],
        ],
        'Problems and refunds' => [
            ['My item is wrong or faulty. What do I do?', "Open the order and choose Report a problem within {$reportHours['ready_to_wear']} hours of delivery for ready-to-wear or {$reportHours['custom']} hours for custom orders. Add photos. A fault that only shows when you wear the item can still be reported for up to {$hiddenFaultDays} days."],
            ['How do I cancel?', 'Open the order and choose Request cancellation. The page shows whether a refund is due.'],
            ['When will I get my refund?', 'Refunds return to the payment method you used. Your bank may need several working days.'],
        ],
        'Selling' => [
            ['How do I become a designer?', 'Create a designer account and send your application. We review it and notify you.'],
            ['Why can I not publish my storefront?', 'Complete your business profile and add your bank details under Earnings.'],
            ['When am I paid?', 'After the report period ends with no open case. Custom orders can include an upfront payment when work starts.'],
        ],
    ] as $group => $questions)
        <section>
            <h2>{{ $group }}</h2>
            <div class="mt-3 divide-y divide-asonex-gold/20 rounded-2xl border border-asonex-gold/20">
                @foreach ($questions as [$question, $answer])
                    <details class="px-4 py-1"><summary class="cursor-pointer font-semibold text-asonex-charcoal">{{ $question }}</summary><p class="pb-4 text-sm leading-6">{{ $answer }}</p></details>
                @endforeach
            </div>
        </section>
    @endforeach
    <section><h2>Still need help?</h2><p>Use the messages on your custom request or problem report, so the right people can see the details. For anything else, <a href="{{ route('contact.create') }}">contact us</a>.</p></section>
</x-policy-page>
