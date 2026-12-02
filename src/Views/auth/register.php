<?php

declare(strict_types=1);
?>
<section class="py-12 sm:py-16 px-4 sm:px-6 bg-[#FAF5EB]">
    <div class="max-w-lg mx-auto bg-white rounded-3xl p-8 sm:p-10 border border-[#E7DEC8] shadow-sm">
        <div class="text-center mb-6">
            <img src="/assets/images/alva-logo.webp"
                 width="64"
                 height="64"
                 alt=""
                 class="w-16 h-16 mx-auto rounded-full border-2 border-amber-400 object-cover mb-4">
            <p class="text-amber-800 text-xs font-bold uppercase tracking-widest mb-1">Join Alva Resto</p>
            <h1 class="font-display text-3xl font-bold text-[#2C1A12]">Create Account</h1>
            <p class="text-sm text-gray-700 mt-2">Order daily (8:00 AM – 10:00 PM) for dine-in, pickup, or delivery across San Jose, Antique.</p>
        </div>

        <p class="text-xs text-gray-700 mb-5">
            Fields marked with <span class="text-red-700 font-bold" aria-hidden="true">*</span><span class="sr-only">an asterisk</span> are required.
        </p>

        <form action="/register" method="POST" class="space-y-5">
            <?= csrf_field() ?>

            <div>
                <label for="reg-fullname" class="block text-sm font-semibold text-[#2C1A12] mb-2">
                    Full Name <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <input id="reg-fullname"
                       type="text"
                       name="fullname"
                       required
                       minlength="2"
                       maxlength="120"
                       autocomplete="name"
                       value="<?= e(old('fullname')) ?>"
                       placeholder="Juan Dela Cruz"
                       class="w-full px-4 py-3.5 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="reg-email" class="block text-sm font-semibold text-[#2C1A12] mb-2">
                        Email Address <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <input id="reg-email"
                           type="email"
                           name="email"
                           required
                           autocomplete="email"
                           value="<?= e(old('email')) ?>"
                           placeholder="juan@example.com"
                           class="w-full px-4 py-3.5 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                </div>

                <div>
                    <label for="reg-phone" class="block text-sm font-semibold text-[#2C1A12] mb-2">
                        Mobile Number
                    </label>
                    <input id="reg-phone"
                           type="tel"
                           name="phone"
                           maxlength="30"
                           autocomplete="tel"
                           value="<?= e(old('phone')) ?>"
                           placeholder="0997 612 3892"
                           class="w-full px-4 py-3.5 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                </div>
            </div>

            <div>
                <label for="reg-address" class="block text-sm font-semibold text-[#2C1A12] mb-2">
                    Default Delivery Address (Optional)
                </label>
                <input id="reg-address"
                       type="text"
                       name="address"
                       autocomplete="street-address"
                       value="<?= e(old('address')) ?>"
                       placeholder="Brgy. 8, San Jose de Buenavista, Antique"
                       class="w-full px-4 py-3.5 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="reg-password" class="block text-sm font-semibold text-[#2C1A12] mb-2">
                        Password <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <input id="reg-password"
                           type="password"
                           name="password"
                           required
                           minlength="8"
                           maxlength="72"
                           aria-describedby="reg-password-help"
                           autocomplete="new-password"
                           placeholder="At least 8 characters"
                           class="w-full px-4 py-3.5 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                    <p id="reg-password-help" class="text-xs text-gray-700 mt-1.5">Must be 8–72 characters long.</p>
                </div>

                <div>
                    <label for="reg-confirm-password" class="block text-sm font-semibold text-[#2C1A12] mb-2">
                        Confirm Password <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <input id="reg-confirm-password"
                           type="password"
                           name="confirm_password"
                           required
                           minlength="8"
                           maxlength="72"
                           autocomplete="new-password"
                           placeholder="Repeat password"
                           class="w-full px-4 py-3.5 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                </div>
            </div>

            <button type="submit"
                    class="w-full py-4 px-6 min-h-[48px] rounded-2xl bg-amber-400 hover:bg-amber-300 text-black font-bold text-base transition-colors">
                Create Account
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-gray-700">
            Already have an account?
            <a href="/login" class="font-bold text-amber-800 hover:text-amber-900 underline underline-offset-4">
                Sign in here
            </a>
        </p>
    </div>
</section>
