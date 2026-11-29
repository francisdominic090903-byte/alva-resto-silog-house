<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $customers */
/** @var bool $smtpConfigured */

$oldMode = old('mode', 'single');
$oldRecipient = old('recipient_email', '');
$oldSubject = old('subject', '');
$oldMessage = old('message', '');
?>
<div class="max-w-4xl mx-auto space-y-6">
    <div>
        <p class="text-xs font-bold uppercase tracking-widest text-amber-700">PHPMailer Campaign Tool</p>
        <h1 class="font-display text-3xl font-bold text-[#2C1A12]">Promotional Email Center</h1>
        <p class="text-sm text-gray-600 mt-1">
            Send targeted promos to a single customer or broadcast announcements to all <?= count($customers) ?> registered customer(s).
        </p>
    </div>

    <?php if (!$smtpConfigured): ?>
        <div role="status" class="p-4 rounded-2xl bg-amber-50 border border-amber-500 text-amber-950 text-sm font-medium">
            SMTP credentials are not configured in environment variables yet. Configure <code>SMTP_USER</code> and <code>SMTP_PASS</code> before sending live emails.
        </div>
    <?php endif; ?>

    <section class="bg-white rounded-3xl p-6 sm:p-8 border border-[#E7DEC8] shadow-sm">
        <form id="promo-email-form" action="/admin/emails/send" method="POST" class="space-y-6">
            <?= csrf_field() ?>

            <fieldset>
                <legend class="block text-sm font-semibold text-[#2C1A12] mb-2">Delivery Mode</legend>
                <div class="grid sm:grid-cols-2 gap-3">
                    <label class="flex items-center gap-3 p-4 rounded-2xl border border-gray-500 cursor-pointer hover:border-[#2C1A12]">
                        <input type="radio" name="mode" value="single" <?= $oldMode !== 'broadcast' ? 'checked' : '' ?>
                               class="text-amber-500 focus:ring-[#2C1A12]">
                        <div>
                            <span class="block text-sm font-bold text-[#2C1A12]">Single Recipient</span>
                            <span class="block text-xs text-gray-600">Send to one customer email address</span>
                        </div>
                    </label>

                    <label class="flex items-center gap-3 p-4 rounded-2xl border border-gray-500 cursor-pointer hover:border-[#2C1A12]">
                        <input type="radio" name="mode" value="broadcast" <?= $oldMode === 'broadcast' ? 'checked' : '' ?>
                               class="text-amber-500 focus:ring-[#2C1A12]">
                        <div>
                            <span class="block text-sm font-bold text-[#2C1A12]">Broadcast All Customers</span>
                            <span class="block text-xs text-gray-600">All <?= count($customers) ?> registered customer(s)</span>
                        </div>
                    </label>
                </div>
            </fieldset>

            <div id="single-recipient-panel" class="grid sm:grid-cols-2 gap-5">
                <div>
                    <label for="customer-quick-pick" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">
                        Quick-Pick Customer (Optional)
                    </label>
                    <select id="customer-quick-pick"
                            class="w-full px-4 py-3 rounded-2xl border border-gray-500 bg-white focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                        <option value="">— Select registered customer —</option>
                        <?php foreach ($customers as $cust): ?>
                            <option value="<?= e((string) $cust['email']) ?>">
                                <?= e((string) $cust['fullname']) ?> (<?= e((string) $cust['email']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="recipient-email" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">
                        Recipient Email Address
                    </label>
                    <input id="recipient-email" type="email" name="recipient_email" autocomplete="email" value="<?= e($oldRecipient) ?>"
                           placeholder="customer@example.com"
                           class="w-full px-4 py-3 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                </div>
            </div>

            <div>
                <label for="email-subject" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">
                    Subject <span class="text-xs font-normal text-gray-600">(max 150 chars)</span>
                </label>
                <input id="email-subject" type="text" name="subject" maxlength="150" required value="<?= e($oldSubject) ?>"
                       placeholder="e.g., Fresh 99ers Combos & Unli Sisig Night at Alva Resto!"
                       class="w-full px-4 py-3 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="email-message" class="block text-sm font-semibold text-[#2C1A12]">
                        Promotional Message
                    </label>
                    <span id="email-char-counter" class="text-xs font-semibold text-gray-700">0 / 2000</span>
                </div>
                <textarea id="email-message" name="message" rows="7" maxlength="2000" required
                          aria-describedby="email-char-counter"
                          placeholder="Write your promotional announcement or customer message..."
                          class="w-full px-4 py-3.5 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12] resize-y"><?= e($oldMessage) ?></textarea>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-end gap-3">
                <button type="button" id="email-clear-btn"
                        class="px-6 py-3 min-h-[46px] rounded-2xl border border-gray-500 hover:bg-gray-100 text-sm font-semibold text-gray-800 transition-colors">
                    Clear Form
                </button>
                <button type="submit"
                        class="px-8 py-3 min-h-[46px] rounded-2xl bg-amber-400 hover:bg-amber-300 text-black font-bold text-sm transition-colors">
                    Send Email via PHPMailer
                </button>
            </div>
        </form>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const modeInputs = document.querySelectorAll('input[name="mode"]');
    const singlePanel = document.getElementById('single-recipient-panel');
    const quickPick = document.getElementById('customer-quick-pick');
    const emailInput = document.getElementById('recipient-email');
    const msgInput = document.getElementById('email-message');
    const counter = document.getElementById('email-char-counter');
    const clearBtn = document.getElementById('email-clear-btn');
    const form = document.getElementById('promo-email-form');

    const syncMode = () => {
        const checked = document.querySelector('input[name="mode"]:checked');
        const isSingle = !checked || checked.value === 'single';
        if (singlePanel && emailInput) {
            singlePanel.classList.toggle('hidden', !isSingle);
            emailInput.required = isSingle;
        }
    };

    const syncCounter = () => {
        if (msgInput && counter) {
            counter.textContent = `${msgInput.value.length} / 2000`;
        }
    };

    modeInputs.forEach((el) => el.addEventListener('change', syncMode));
    quickPick?.addEventListener('change', () => {
        if (emailInput && quickPick.value) {
            emailInput.value = quickPick.value;
        }
    });
    msgInput?.addEventListener('input', syncCounter);
    clearBtn?.addEventListener('click', () => {
        const singleRadio = document.querySelector('input[name="mode"][value="single"]');
        if (singleRadio) singleRadio.checked = true;
        if (quickPick) quickPick.value = '';
        if (emailInput) emailInput.value = '';
        const subj = document.getElementById('email-subject');
        if (subj) subj.value = '';
        if (msgInput) msgInput.value = '';
        syncMode();
        syncCounter();
    });

    syncMode();
    syncCounter();
});
</script>
