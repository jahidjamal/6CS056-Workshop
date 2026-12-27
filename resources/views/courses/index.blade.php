<x-layouts.app title="Courses">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 md:text-3xl">Courses</h1>
            <p class="mt-1 text-sm text-gray-600">Search, view and manage your training courses.</p>
        </div>
        <x-primary-button href="{{ route('courses.create') }}">Add Course</x-primary-button>
    </div>

    <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm md:p-6">
        <div class="mb-4">
            <label for="course-search" class="mb-1 block text-sm font-medium text-gray-700">Search Courses</label>
            <input type="search" id="course-search" class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-gray-900 placeholder:text-gray-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 focus:outline-none md:max-w-sm" placeholder="Search by course name..." autocomplete="off">
        </div>
        <p id="course-search-error" class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" hidden></p>

        <div class="overflow-x-auto rounded-md border border-gray-200">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="bg-gray-100 text-gray-600">
                    <tr><th class="px-3 py-3 font-semibold lg:px-4 whitespace-nowrap">Name</th><th class="px-3 py-3 font-semibold lg:px-4 whitespace-nowrap">Duration</th><th class="px-3 py-3 font-semibold lg:px-4 whitespace-nowrap">Fee</th><th class="px-3 py-3 font-semibold lg:px-4 whitespace-nowrap">Difficulty</th><th class="px-3 py-3 font-semibold lg:px-4 whitespace-nowrap">Status</th><th class="px-3 py-3 font-semibold lg:px-4 whitespace-nowrap">Actions</th></tr>
                </thead>
                <tbody id="course-results" class="[&>tr:last-child]:border-b-0">
                    @forelse($courses as $course)
                        <tr class="border-b border-gray-200 hover:bg-gray-50">
                            <td class="min-w-44 px-3 py-3 font-medium text-gray-900 lg:px-4">{{ $course->name }}</td>
                            <td class="px-3 py-3 whitespace-nowrap text-gray-700 lg:px-4">{{ $course->duration }} weeks</td>
                            <td class="px-3 py-3 whitespace-nowrap text-gray-700 lg:px-4">{{ number_format((float) $course->fee, 2) }}</td>
                            <td class="px-3 py-3 whitespace-nowrap text-gray-700 lg:px-4">{{ $course->difficulty }}</td>
                            <td class="px-3 py-3 whitespace-nowrap text-gray-700 lg:px-4">{{ $course->is_active ? 'Active' : 'Inactive' }}</td>
                            <td class="px-3 py-3 whitespace-nowrap lg:px-4">
                                <div class="flex items-center gap-1">
                                    <a href="{{ route('courses.show', $course) }}" class="rounded-md px-2 py-1.5 font-medium text-blue-600 hover:bg-blue-50 hover:text-blue-700">View</a>
                                    <a href="{{ route('courses.edit', $course) }}" class="rounded-md px-2 py-1.5 font-medium text-blue-600 hover:bg-blue-50 hover:text-blue-700">Edit</a>
                                    <form method="POST" action="{{ route('courses.destroy', $course) }}" onsubmit="return confirm('Are you sure you want to delete this record?')">
                                        @csrf @method('DELETE')
                                        <button class="cursor-pointer rounded-md px-2 py-1.5 font-medium text-red-600 hover:bg-red-50 hover:text-red-700">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">No courses found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div id="course-pagination" class="mt-4">{{ $courses->links() }}</div>
    </div>

@push('scripts')
<script>
    const searchInput = document.querySelector('#course-search');
    const courseResults = document.querySelector('#course-results');
    const coursePagination = document.querySelector('#course-pagination');
    const courseSearchError = document.querySelector('#course-search-error');
    const courseSearchUrl = @json(route('courses.search'));

    let searchTimeout;
    let courseController = null;

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function showCourseError(message) {
        courseSearchError.textContent = message;
        courseSearchError.hidden = false;
    }

    async function searchCourses(search) {
        // Cancel the previous request so an older response cannot overwrite newer results.
        if (courseController) {
            courseController.abort();
        }
        courseController = new AbortController();

        const params = new URLSearchParams({ search: search.trim() });

        try {
            const response = await fetch(`${courseSearchUrl}?${params}`, {
                headers: { 'Accept': 'application/json' },
                signal: courseController.signal,
            });

            if (!response.ok) {
                throw new Error(`Server responded with status ${response.status}`);
            }

            const data = await response.json();
            courseSearchError.hidden = true;
            coursePagination.hidden = true;

            courseResults.innerHTML = data.courses.length === 0
                ? '<tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">No courses found.</td></tr>'
                : data.courses.map(buildTableRow).join('');
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }

            console.error(error);
            showCourseError('Unable to search courses right now. Please try again.');
        }
    }

    searchInput.addEventListener('input', function () {
        clearTimeout(searchTimeout);

        searchTimeout = setTimeout(() => {
            searchCourses(this.value);
        }, 300);
    });

    function buildTableRow(course) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const id = encodeURIComponent(course.id);

        return `
            <tr class="border-b border-gray-200 hover:bg-gray-50">
                <td class="min-w-44 px-3 py-3 font-medium text-gray-900 lg:px-4">${escapeHtml(course.name)}</td>
                <td class="px-3 py-3 whitespace-nowrap text-gray-700 lg:px-4">${escapeHtml(course.duration)} weeks</td>
                <td class="px-3 py-3 whitespace-nowrap text-gray-700 lg:px-4">${Number(course.fee).toFixed(2)}</td>
                <td class="px-3 py-3 whitespace-nowrap text-gray-700 lg:px-4">${escapeHtml(course.difficulty)}</td>
                <td class="px-3 py-3 whitespace-nowrap text-gray-700 lg:px-4">${course.is_active ? 'Active' : 'Inactive'}</td>
                <td class="px-3 py-3 whitespace-nowrap lg:px-4">
                    <div class="flex items-center gap-1">
                        <a href="{{ url("/courses") }}/${id}" class="rounded-md px-2 py-1.5 font-medium text-blue-600 hover:bg-blue-50 hover:text-blue-700">View</a>
                        <a href="{{ url("/courses") }}/${id}/edit" class="rounded-md px-2 py-1.5 font-medium text-blue-600 hover:bg-blue-50 hover:text-blue-700">Edit</a>
                        <form action="{{ url("/courses") }}/${id}" method="POST" onsubmit="return confirm('Are you sure you want to delete this record?')">
                            <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}" autocomplete="off">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="cursor-pointer rounded-md px-2 py-1.5 font-medium text-red-600 hover:bg-red-50 hover:text-red-700">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
        `;
    }
</script>
@endpush
</x-layouts.app>
