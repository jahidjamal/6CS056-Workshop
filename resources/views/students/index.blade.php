<x-layouts.app title="Students">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 md:text-3xl">Students</h1>
            <p class="mt-1 text-sm text-gray-600">Search, view and manage student records.</p>
        </div>
        <x-primary-button href="{{ route('students.create') }}">Add Student</x-primary-button>
    </div>

    <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm md:p-6">
        <div class="mb-4">
            <label for="student-search" class="mb-1 block text-sm font-medium text-gray-700">Search Students</label>
            <input type="search" id="student-search" class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-gray-900 placeholder:text-gray-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 focus:outline-none md:max-w-sm" placeholder="Search students..." autocomplete="off">
        </div>
        <p id="student-error" class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" hidden></p>

        <div class="overflow-x-auto rounded-md border border-gray-200">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="bg-gray-100 text-gray-600">
                    <tr><th class="px-3 py-3 font-semibold lg:px-4 whitespace-nowrap">ID</th><th class="px-3 py-3 font-semibold lg:px-4 whitespace-nowrap">Name</th><th class="px-3 py-3 font-semibold lg:px-4 whitespace-nowrap">Email</th><th class="px-3 py-3 font-semibold lg:px-4 whitespace-nowrap">Phone</th><th class="px-3 py-3 font-semibold lg:px-4 whitespace-nowrap">Actions</th></tr>
                </thead>
                <tbody id="student-table-body" class="[&>tr:last-child]:border-b-0">
                    {{-- Students will be loaded using Fetch API --}}
                    <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">Loading students...</td></tr>
                </tbody>
            </table>
        </div>

        <div id="student-pagination" class="mt-4 flex flex-wrap items-center justify-between gap-3 sm:justify-start">
            <button type="button" id="student-previous" class="cursor-pointer rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:bg-white" disabled>Previous</button>
            <span id="student-page" class="text-sm text-gray-600">Page 1</span>
            <button type="button" id="student-next" class="cursor-pointer rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:bg-white" disabled>Next</button>
        </div>
    </div>

@push('scripts')
<script>
    const studentDataUrl = @json(route('students.data'));
    const studentTableBody = document.querySelector('#student-table-body');
    const studentSearchInput = document.querySelector('#student-search');
    const studentError = document.querySelector('#student-error');

    let currentStudentPage = 1;
    let lastStudentPage = 1;
    let studentController = null;
    let studentSearchTimeout;

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    async function loadStudents(page = 1) {
        const search = studentSearchInput.value.trim();
        const params = new URLSearchParams({ page });

        if (search !== '') {
            params.set('search', search);
        }

        // Abort the previous request and create a new AbortController.
        if (studentController) {
            studentController.abort();
        }
        studentController = new AbortController();

        try {
            const response = await fetch(`${studentDataUrl}?${params}`, {
                headers: { 'Accept': 'application/json' },
                signal: studentController.signal,
            });

            if (!response.ok) {
                throw new Error(`Server responded with status ${response.status}`);
            }

            const data = await response.json();

            studentError.hidden = true;
            studentTableBody.innerHTML = renderStudents(data);

            currentStudentPage = data.current_page;
            lastStudentPage = data.last_page;
            updateStudentPagination(currentStudentPage, lastStudentPage);
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }

            console.error(error);
            studentError.textContent = 'Unable to load students right now. Please try again.';
            studentError.hidden = false;
        }
    }

    function renderStudents(data) {
        if (data.students.length === 0) {
            return '<tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">No students found.</td></tr>';
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        let studentTableRows = '';

        data.students.forEach(student => {
            const id = encodeURIComponent(student.id);

            studentTableRows += `
                <tr class="border-b border-gray-200 hover:bg-gray-50">
                    <td class="px-3 py-3 whitespace-nowrap text-gray-700 lg:px-4">${escapeHtml(student.id)}</td>
                    <td class="px-3 py-3 font-medium whitespace-nowrap text-gray-900 lg:px-4">${escapeHtml(student.name)}</td>
                    <td class="px-3 py-3 whitespace-nowrap text-gray-700 lg:px-4">${escapeHtml(student.email)}</td>
                    <td class="px-3 py-3 whitespace-nowrap text-gray-700 lg:px-4">${escapeHtml(student.phone)}</td>
                    <td class="px-3 py-3 whitespace-nowrap lg:px-4">
                        <div class="flex items-center gap-1">
                            <a href="{{ url("/students") }}/${id}" class="rounded-md px-2 py-1.5 font-medium text-blue-600 hover:bg-blue-50 hover:text-blue-700">View</a>
                            <a href="{{ url("/students") }}/${id}/edit" class="rounded-md px-2 py-1.5 font-medium text-blue-600 hover:bg-blue-50 hover:text-blue-700">Edit</a>
                            <form action="{{ url("/students") }}/${id}" method="POST" onsubmit="return confirm('Are you sure you want to delete this record?')">
                                <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}" autocomplete="off">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="cursor-pointer rounded-md px-2 py-1.5 font-medium text-red-600 hover:bg-red-50 hover:text-red-700">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            `;
        });

        return studentTableRows;
    }

    function updateStudentPagination(currentStudentPage, lastStudentPage) {
        const previousButton = document.querySelector('#student-previous');
        const nextButton = document.querySelector('#student-next');
        const pageLabel = document.querySelector('#student-page');

        // Disable Previous on the first page.
        previousButton.disabled = currentStudentPage === 1;

        // Disable Next on the last page.
        nextButton.disabled = currentStudentPage === lastStudentPage;

        // Display the current page.
        pageLabel.textContent = `Page ${currentStudentPage} of ${lastStudentPage}`;
    }

    document.addEventListener('DOMContentLoaded', function () {
        loadStudents(1);
    });

    document.querySelector('#student-next').addEventListener('click', function () {
        if (currentStudentPage >= lastStudentPage) {
            return;
        }

        loadStudents(currentStudentPage + 1);
    });

    document.querySelector('#student-previous').addEventListener('click', function () {
        if (currentStudentPage <= 1) {
            return;
        }

        loadStudents(currentStudentPage - 1);
    });

    studentSearchInput.addEventListener('input', function () {
        clearTimeout(studentSearchTimeout);

        // Searching always starts from page 1.
        studentSearchTimeout = setTimeout(() => {
            loadStudents(1);
        }, 300);
    });
</script>
@endpush
</x-layouts.app>
