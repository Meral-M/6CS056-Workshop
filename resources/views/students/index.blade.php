<x-layouts.app title="Students">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Students</h1>
            <p class="text-sm text-gray-500 mt-1">Search students and paginate through records.</p>
        </div>
    </div>

    <div class="bg-white border border-gray-200 rounded-lg shadow-sm p-4 mb-6">
        <label for="student-search" class="block text-sm font-medium text-gray-700 mb-1">Search Students</label>
        <input
            type="search"
            id="student-search"
            placeholder="Search students..."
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
                        <th class="px-4 py-3 font-semibold">Email</th>
                        <th class="px-4 py-3 font-semibold">Phone</th>
                        <th class="px-4 py-3 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody id="student-table-body" class="divide-y divide-gray-200">
                    {{-- Students will be loaded using Fetch API --}}
                </tbody>
            </table>
        </div>
    </div>

    <div id="student-pagination" class="mt-4 flex flex-wrap items-center justify-between gap-3">
        <button
            type="button"
            id="student-previous"
            disabled
            class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer transition"
        >
            Previous
        </button>
        <span id="student-page" class="text-sm font-medium text-gray-700">
            Page 1
        </span>
        <button
            type="button"
            id="student-next"
            class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer transition"
        >
            Next
        </button>
    </div>

    <script>
        let currentStudentPage = 1;
        let lastStudentPage = 1;
        let studentController = null;
        let studentSearchTimeout = null;

        const studentSearchInput = document.querySelector('#student-search');
        const studentTableBody = document.querySelector('#student-table-body');
        const previousButton = document.querySelector('#student-previous');
        const nextButton = document.querySelector('#student-next');
        const pageLabel = document.querySelector('#student-page');

        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function renderStudents(data) {
            let studentTableRows = '';

            if (!data.students || data.students.length === 0) {
                studentTableRows = '<tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">No students found.</td></tr>';
                return studentTableRows;
            }

            data.students.forEach(student => {
                const id = escapeHtml(student.id);
                const name = escapeHtml(student.name);
                const email = escapeHtml(student.email);
                const phone = escapeHtml(student.phone);

                studentTableRows += `
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-4 py-3 text-gray-700 whitespace-nowrap">${id}</td>
                        <td class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">${name}</td>
                        <td class="px-4 py-3 text-gray-700 whitespace-nowrap">${email}</td>
                        <td class="px-4 py-3 text-gray-700 whitespace-nowrap">${phone}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="flex items-center gap-3">
                                <a href="/students/${id}" class="text-blue-600 hover:text-blue-800 font-medium">View</a>
                                <a href="/students/${id}/edit" class="text-gray-700 hover:text-gray-900 font-medium">Edit</a>
                            </div>
                        </td>
                    </tr>
                `;
            });

            return studentTableRows;
        }

        function updateStudentPagination(currentPage, lastPage) {
            previousButton.disabled = currentPage <= 1;
            nextButton.disabled = currentPage >= lastPage;
            pageLabel.textContent = `Page ${currentPage}`;
        }

        async function loadStudents(page = 1) {
            if (studentController) {
                studentController.abort();
            }
            studentController = new AbortController();

            const search = studentSearchInput.value.trim();
            const params = new URLSearchParams();
            params.set('page', page);
            if (search !== '') {
                params.set('search', search);
            }

            const url = `/students/data?${params.toString()}`;

            try {
                const response = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: studentController.signal,
                });

                if (!response.ok) {
                    throw new Error(`HTTP error ${response.status}`);
                }

                const data = await response.json();
                studentTableBody.innerHTML = renderStudents(data);

                currentStudentPage = Number(data.current_page) || 1;
                lastStudentPage = Number(data.last_page) || 1;
                updateStudentPagination(currentStudentPage, lastStudentPage);
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }
                studentTableBody.innerHTML = '<tr><td colspan="5" class="px-4 py-6 text-center text-red-600">Could not load students. Please try again.</td></tr>';
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            loadStudents(1);
        });

        nextButton.addEventListener('click', function () {
            if (currentStudentPage < lastStudentPage) {
                loadStudents(currentStudentPage + 1);
            }
        });

        previousButton.addEventListener('click', function () {
            if (currentStudentPage > 1) {
                loadStudents(currentStudentPage - 1);
            }
        });

        studentSearchInput.addEventListener('input', function () {
            clearTimeout(studentSearchTimeout);
            studentSearchTimeout = setTimeout(() => {
                loadStudents(1);
            }, 300);
        });
    </script>
</x-layouts.app>
