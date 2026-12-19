<x-layouts.app title="Courses">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Courses</h1>
            <p class="text-sm text-gray-500 mt-1">Browse, search, and manage training courses.</p>
        </div>
        <a href="{{ route('courses.create') }}"
           class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 transition whitespace-nowrap">
            Create Course
        </a>
    </div>

    <div class="bg-white border border-gray-200 rounded-lg shadow-sm p-4 mb-6">
        <label for="course-search" class="block text-sm font-medium text-gray-700 mb-1">Search Courses</label>
        <input
            type="search"
            id="course-search"
            placeholder="Search by course name..."
            class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
        >
    </div>

    <div class="bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="bg-gray-50 border-b border-gray-200 text-gray-700">
                    <tr>
                        <th class="px-4 py-3 font-semibold">ID</th>
                        <th class="px-4 py-3 font-semibold">Name</th>
                        <th class="px-4 py-3 font-semibold">Duration</th>
                        <th class="px-4 py-3 font-semibold">Fee</th>
                        <th class="px-4 py-3 font-semibold">Difficulty</th>
                        <th class="px-4 py-3 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody id="course-results" class="divide-y divide-gray-200">
                    @forelse($courses as $course)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-4 py-3 text-gray-700 whitespace-nowrap">{{ $course->id }}</td>
                            <td class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">{{ $course->name }}</td>
                            <td class="px-4 py-3 text-gray-700 whitespace-nowrap">{{ $course->duration }}</td>
                            <td class="px-4 py-3 text-gray-700 whitespace-nowrap">Rs. {{ number_format((float) $course->fee, 2) }}</td>
                            <td class="px-4 py-3 text-gray-700 whitespace-nowrap">{{ $course->difficulty }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('courses.show', $course) }}"
                                       class="text-blue-600 hover:text-blue-800 font-medium">View</a>
                                    <a href="{{ route('courses.edit', $course) }}"
                                       class="text-gray-700 hover:text-gray-900 font-medium">Edit</a>
                                    <form action="{{ route('courses.destroy', $course) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this record?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="rounded-md bg-red-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-red-700 cursor-pointer transition">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-gray-500">No courses found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        const searchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

        let searchTimeout = null;
        let courseController = null;

        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function buildTableRow(course) {
            const id = escapeHtml(course.id);
            const name = escapeHtml(course.name);
            const duration = escapeHtml(course.duration);
            const fee = Number(course.fee).toFixed(2);
            const difficulty = escapeHtml(course.difficulty);

            return `
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3 text-gray-700 whitespace-nowrap">${id}</td>
                    <td class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">${name}</td>
                    <td class="px-4 py-3 text-gray-700 whitespace-nowrap">${duration}</td>
                    <td class="px-4 py-3 text-gray-700 whitespace-nowrap">Rs. ${fee}</td>
                    <td class="px-4 py-3 text-gray-700 whitespace-nowrap">${difficulty}</td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-2">
                            <a href="/courses/${id}" class="text-blue-600 hover:text-blue-800 font-medium">View</a>
                            <a href="/courses/${id}/edit" class="text-gray-700 hover:text-gray-900 font-medium">Edit</a>
                            <form action="/courses/${id}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this record?')">
                                <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}" autocomplete="off">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="rounded-md bg-red-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-red-700 cursor-pointer transition">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            `;
        }

        async function searchCourses(search) {
            if (courseController) {
                courseController.abort();
            }
            courseController = new AbortController();

            const params = new URLSearchParams();
            if (search.trim() !== '') {
                params.set('search', search.trim());
            }

            const queryString = params.toString();
            const url = queryString ? `/courses/search?${queryString}` : '/courses/search';

            try {
                const response = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: courseController.signal,
                });

                if (!response.ok) {
                    throw new Error(`HTTP error ${response.status}`);
                }

                const courses = await response.json();

                if (!Array.isArray(courses) || courses.length === 0) {
                    courseResults.innerHTML = '<tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">No courses found.</td></tr>';
                    return;
                }

                courseResults.innerHTML = courses.map(buildTableRow).join('');
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }
                courseResults.innerHTML = '<tr><td colspan="6" class="px-4 py-6 text-center text-red-600">Could not load courses. Please try again.</td></tr>';
            }
        }

        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimeout);
            const value = this.value;
            searchTimeout = setTimeout(() => {
                searchCourses(value);
            }, 300);
        });
    </script>
</x-layouts.app>
