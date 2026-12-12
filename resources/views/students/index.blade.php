@extends('layouts.app', ['title' => 'Students'])

@section('content')
<div class="card">
    <div class="actions">
        <h1 style="margin-right:auto">Students</h1>
        <a class="button" href="{{ route('students.create') }}">Create Student</a>
    </div>

    <label for="student-search">Search Students</label>
    <input type="search" id="student-search" placeholder="Search students..." autocomplete="off">
    <p id="student-error" class="error" hidden></p>

    <table>
        <thead>
            <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Actions</th></tr>
        </thead>
        <tbody id="student-table-body">
            {{-- Students will be loaded using Fetch API --}}
            <tr><td colspan="5" class="muted">Loading students...</td></tr>
        </tbody>
    </table>

    <div id="student-pagination" class="actions" style="margin-top:1rem">
        <button type="button" id="student-previous" disabled>Previous</button>
        <span id="student-page">Page 1</span>
        <button type="button" id="student-next" disabled>Next</button>
    </div>
</div>
@endsection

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
            return '<tr><td colspan="5" class="muted">No students found.</td></tr>';
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        let studentTableRows = '';

        data.students.forEach(student => {
            const id = encodeURIComponent(student.id);

            studentTableRows += `
                <tr>
                    <td>${escapeHtml(student.id)}</td>
                    <td>${escapeHtml(student.name)}</td>
                    <td>${escapeHtml(student.email)}</td>
                    <td>${escapeHtml(student.phone)}</td>
                    <td class="actions">
                        <a href="/students/${id}">View</a>
                        <a href="/students/${id}/edit">Edit</a>
                        <form action="/students/${id}" method="POST" onsubmit="return confirm('Are you sure you want to delete this record?')">
                            <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}" autocomplete="off">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="danger">Delete</button>
                        </form>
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
