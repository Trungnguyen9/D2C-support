<x-layouts.app title="Sign In">
    <div class="min-h-screen flex items-center justify-center px-4">
        <div class="w-full max-w-md bg-white border border-zinc-200 rounded-lg p-8">
            <h1 class="text-xl font-semibold text-zinc-900">Sign in</h1>
            <p class="mt-1 text-sm text-zinc-500">Access your business workspace or customer account.</p>
            <x-ui.flash-alerts />
            <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-sm font-medium text-zinc-700">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm focus:border-[#0F4C5C] focus:outline-none">
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-zinc-700">Password</label>
                    <input id="password" name="password" type="password" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm focus:border-[#0F4C5C] focus:outline-none">
                </div>
                <label class="flex items-center gap-2 text-sm text-zinc-600">
                    <input type="checkbox" name="remember" class="rounded border-zinc-300">
                    <span>Keep me signed in</span>
                </label>
                <button type="submit" class="w-full rounded-md bg-[#0F4C5C] px-4 py-2 text-sm font-medium text-white hover:bg-[#0B3B47]">Sign in</button>
            </form>
            <div class="mt-6 pt-4 border-t border-zinc-200 flex justify-between text-xs text-zinc-600">
                <a href="{{ route('register') }}" class="hover:underline">Customer Sign Up</a>
                <a href="{{ route('register.business') }}" class="text-[#0F4C5C] font-medium hover:underline">Register D2C Business →</a>
            </div>
        </div>
    </div>
</x-layouts.app>

