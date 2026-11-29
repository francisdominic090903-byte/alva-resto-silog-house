<?php

declare(strict_types=1);
?>
<section class="py-14 sm:py-20 px-4 sm:px-6 bg-[#FAF5EB]">
    <div class="max-w-md mx-auto bg-white rounded-3xl p-8 sm:p-10 border border-[#E7DEC8] shadow-sm">
        <div class="text-center mb-8">
            <img src="/assets/images/alva-logo.webp"
                 width="64"
                 height="64"
                 alt=""
                 class="w-16 h-16 mx-auto rounded-full border-2 border-amber-400 object-cover mb-4">
            <p class="text-amber-800 text-xs font-bold uppercase tracking-widest mb-1">Welcome Back</p>
            <h1 class="font-display text-3xl font-bold text-[#2C1A12]">Sign In</h1>
            <p class="text-sm text-gray-700 mt-2">Log in to order Silog favorites and track your deliveries.</p>
        </div>

        <form action="/login" method="POST" class="space-y-5">
            <?= csrf_field() ?>

            <div>
                <label for="login-email" class="block text-sm font-semibold text-[#2C1A12] mb-2">
                    Email Address
                </label>
                <input id="login-email"
                       type="email"
                       name="email"
                       required
                       autocomplete="email"
                       value="<?= e(old('email')) ?>"
                       placeholder="juan@example.com"
                       class="w-full px-4 py-3.5 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
            </div>

            <div>
                <label for="login-password" class="block text-sm font-semibold text-[#2C1A12] mb-2">
                    Password
                </label>
                <input id="login-password"
                       type="password"
                       name="password"
                       required
                       autocomplete="current-password"
                       placeholder="Enter your password"
                       class="w-full px-4 py-3.5 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
            </div>

            <button type="submit"
                    class="w-full py-4 px-6 min-h-[48px] rounded-2xl bg-[#2C1A12] hover:bg-amber-500 hover:text-black text-white font-bold text-base transition-colors">
                Log In
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-gray-600">
            New to Alva Resto?
            <a href="/register" class="font-bold text-amber-700 hover:text-amber-800 underline underline-offset-4">
                Create an account
            </a>
        </p>
    </div>
</section>
