<x-layouts.app title="Customer Sign Up">
    <div class="min-h-screen flex items-center justify-center px-4">
        <div class="w-full max-w-md bg-white border border-zinc-200 rounded-lg p-8">
            <h1 class="text-xl font-semibold text-zinc-900">Create customer account</h1>
            <p class="mt-1 text-sm text-zinc-500">One account for all D2C stores on the platform.</p>
            <x-ui.flash-alerts />
            <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label for="name" class="block text-sm font-medium text-zinc-700">Full name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium text-zinc-700">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-zinc-700">Password</label>
                    <input id="password" name="password" type="password" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-zinc-700">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="w-full rounded-md bg-[#0F4C5C] px-4 py-2 text-sm font-medium text-white hover:bg-[#0B3B47]">Create account</button>
            </form>
        </div>
    </div>
</x-layouts.app>

