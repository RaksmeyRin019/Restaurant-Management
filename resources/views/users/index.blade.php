
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Management</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-gray-100">

    <div class="mx-auto max-w-7xl px-6 py-10">

        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-800">
                User Management
            </h1>

            <p class="mt-2 text-gray-500">
                Manage system users.
            </p>
        </div>

        <div class="overflow-hidden rounded-xl bg-white shadow">

            <table class="w-full text-left">

                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-4">ID</th>
                        <th class="px-6 py-4">Name</th>
                        <th class="px-6 py-4">Email</th>
                        <th class="px-6 py-4">Created At</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-200">

                    @forelse($users as $user)
                        <tr>
                            <td class="px-6 py-4">
                                {{ $user->id }}
                            </td>

                            <td class="px-6 py-4">
                                {{ $user->name }}
                            </td>

                            <td class="px-6 py-4">
                                {{ $user->email }}
                            </td>

                            <td class="px-6 py-4">
                                {{ $user->created_at?->format('d M Y') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4"
                                class="px-6 py-8 text-center text-gray-500">
                                No users found.
                            </td>
                        </tr>
                    @endforelse

                </tbody>

            </table>

            <div class="border-t border-gray-200 px-6 py-4">
                {{ $users->links() }}
            </div>

        </div>

    </div>

</body>
</html>
