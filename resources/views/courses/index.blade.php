@extends('layouts.app', ['title' => 'Courses'])

@section('content')
<div class="card">
    <div class="actions">
        <h1 style="margin-right:auto">Courses</h1>
        <a class="button" href="{{ route('courses.create') }}">Create Course</a>
    </div>

    <div class="form-group">
        <label for="course-search">Search Courses</label>
        <input type="search" id="course-search" placeholder="Search by course name..." autocomplete="off">
    </div>
    <p id="course-search-error" class="error" hidden></p>

    <table>
        <thead>
            <tr><th>Name</th><th>Duration</th><th>Fee</th><th>Difficulty</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody id="course-results">
            @forelse($courses as $course)
                <tr>
                    <td>{{ $course->name }}</td>
                    <td>{{ $course->duration }} weeks</td>
                    <td>{{ number_format((float) $course->fee, 2) }}</td>
                    <td>{{ $course->difficulty }}</td>
                    <td>{{ $course->is_active ? 'Active' : 'Inactive' }}</td>
                    <td class="actions">
                        <a href="{{ route('courses.show', $course) }}">View</a>
                        <a href="{{ route('courses.edit', $course) }}">Edit</a>
                        <form method="POST" action="{{ route('courses.destroy', $course) }}" onsubmit="return confirm('Are you sure you want to delete this record?')">
                            @csrf @method('DELETE')
                            <button class="danger">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">No courses found.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div id="course-pagination">{{ $courses->links() }}</div>
</div>
@endsection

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
                ? '<tr><td colspan="6" class="muted">No courses found.</td></tr>'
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
            <tr>
                <td>${escapeHtml(course.name)}</td>
                <td>${escapeHtml(course.duration)} weeks</td>
                <td>${Number(course.fee).toFixed(2)}</td>
                <td>${escapeHtml(course.difficulty)}</td>
                <td>${course.is_active ? 'Active' : 'Inactive'}</td>
                <td class="actions">
                    <a href="/courses/${id}">View</a>
                    <a href="/courses/${id}/edit">Edit</a>
                    <form action="/courses/${id}" method="POST" onsubmit="return confirm('Are you sure you want to delete this record?')">
                        <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}" autocomplete="off">
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="danger">Delete</button>
                    </form>
                </td>
            </tr>
        `;
    }
</script>
@endpush
