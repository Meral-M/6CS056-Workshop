<x-layouts.app title="Register">
    <div class="w-full max-w-md mx-auto bg-white border border-gray-200 rounded-lg shadow-sm p-6 sm:p-8">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">Register</h1>

        <form action="{{ route('register') }}" method="POST" class="space-y-4">
            @csrf

            <x-form-input name="name" label="Name" required />
            <x-form-input name="email" label="Email" type="email" required />
            <x-form-input name="password" label="Password" type="password" required />
            <x-form-input name="password_confirmation" label="Confirm Password" type="password" required />

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2">
                <button type="submit"
                        class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 cursor-pointer transition">
                    Register
                </button>
                <a href="{{ route('login') }}" class="text-sm font-medium text-blue-600 hover:text-blue-700 hover:underline">
                    Already have an account? Login
                </a>
            </div>
        </form>
    </div>
</x-layouts.app>
