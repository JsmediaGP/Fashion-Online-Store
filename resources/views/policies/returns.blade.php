<x-policy-page title="Returns and refunds" intro="When you can report a problem, who pays and how money is returned." current="returns">
    <section><h2>How long you have</h2><ul><li><strong>Ready-to-wear:</strong> {{ $reportHours['ready_to_wear'] }} hours after delivery.</li><li><strong>Custom orders:</strong> {{ $reportHours['custom'] }} hours after delivery.</li><li><strong>Hidden faults:</strong> if an item is faulty or badly made in a way you could only find by wearing it, such as a seam splitting or dye running, you can still report it for up to {{ $hiddenFaultDays }} days after delivery. Our team checks these reports.</li></ul><p>The time starts when delivery is confirmed: when you confirm it, give the designer your handover code, or {{ $deliveryProofHours }} hours after the designer uploads proof of delivery if you do not tell us it has not arrived. We email you when the time starts and again before it ends. Open your order and choose <strong>Report a problem</strong>. The designer’s payment stays on hold while a case is open.</p><p>This time is for <strong>reporting</strong> the problem. If a return is agreed, you then have {{ $deadlines['awaiting_return'] }} days to send the item back.</p></section>
    <section><h2>If your order has not arrived</h2><p>If the designer says your order was delivered but it has not reached you, open the order and choose <strong>I have not received it</strong> before it is confirmed. Asonex checks the delivery proof and decides: the designer delivers it, or we cancel the order and refund you in full.</p></section>
    <section>
        <h2>What happens</h2>
        <div class="mt-4 space-y-3">
            @foreach ([
                ['Faulty, wrong or not as described', 'The designer pays for the return and the refund.'],
                ['Custom piece does not match the agreed measurements', 'The designer alters it for free first. You are refunded only if it cannot be fixed.'],
                ['You gave the wrong measurements', 'You pay for the alteration. There is no refund.'],
                ['You changed your mind, ready-to-wear', 'You pay for the return. An unworn item is refunded, without the original delivery cost.'],
                ['You changed your mind, custom order', 'Not possible, because the piece was made for you.'],
                ['Damaged during delivery', 'The designer pays and claims from the courier.'],
            ] as [$reason, $outcome])
                <div class="rounded-2xl bg-asonex-ivory/70 p-4"><h3 class="font-semibold text-asonex-charcoal">{{ $reason }}</h3><p class="mt-1 text-sm leading-6">{{ $outcome }}</p></div>
            @endforeach
        </div>
    </section>
    <section><h2>Steps and deadlines</h2><ul><li>The designer has {{ $deadlines['awaiting_designer'] }} days to accept or disagree. If they do not answer, Asonex decides.</li><li>When a return is agreed, you have {{ $deadlines['awaiting_return'] }} days to send the item. If you do not, the case closes.</li><li>The designer checks the item when it arrives.</li><li>If you and the designer disagree, Asonex looks at the photos and messages and decides.</li></ul></section>
    <section><h2>Refunds</h2><ul><li>Asonex sends refunds through Paystack to the payment method you used. Designers never refund you directly.</li><li>The platform fee is also refunded when you cancel before work starts, or when the designer cancels or is at fault. It is kept when you change your mind or gave the wrong measurements.</li><li>Items must be returned unworn, unwashed and with their tags. The refund is sent after the designer receives and checks the item.</li><li>Your bank may need several working days to show the money.</li></ul></section>
    <section><h2>Cancelling an order</h2><ul><li><strong>Before payment:</strong> it is cancelled straight away.</li><li><strong>Paid, work not started:</strong> a full refund is reviewed.</li><li><strong>Work started:</strong> Asonex reviews what has been done and decides the refund.</li></ul></section>
</x-policy-page>
