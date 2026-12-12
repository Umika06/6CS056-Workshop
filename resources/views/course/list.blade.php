<x-layouts.app title="Courses">
    <h1>Courses</h1>

    <a href="{{ route('courses.create') }}" class="btn">Create Course</a>

    <div class="form-group search-group">
        <label for="course-search">Search Courses</label>

        <input
            type="search"
            id="course-search"
            placeholder="Search by course name..."
            autocomplete="off"
        >
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                @if(auth()->user()->isAdmin())
                    <th>Owner</th>
                @endif
                <th>Duration</th>
                <th>Fee</th>
                <th>Difficulty</th>
                <th>Active</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="course-results">
            @forelse($courses as $course)
                <tr>
                    <td>{{ $course->id }}</td>
                    <td>{{ $course->name }}</td>
                    @if(auth()->user()->isAdmin())
                        <td>{{ $course->user->name }}</td>
                    @endif
                    <td>{{ $course->duration }} weeks</td>
                    <td>{{ number_format($course->fee, 2) }}</td>
                    <td>
                        <span class="badge badge-{{ strtolower($course->difficulty) }}">{{ $course->difficulty }}</span>
                    </td>
                    <td>
                        @if($course->is_active)
                            <span class="badge badge-active">Yes</span>
                        @else
                            <span class="badge badge-inactive">No</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('courses.show', $course) }}" class="btn btn-secondary btn-sm">View</a>
                        <a href="{{ route('courses.edit', $course) }}" class="btn btn-secondary btn-sm">Edit</a>
                        <x-delete-form :action="route('courses.destroy', $course)" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ auth()->user()->isAdmin() ? 8 : 7 }}">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script>
        const isAdmin = @json(auth()->user()->isAdmin());
        const columnCount = isAdmin ? 8 : 7;
        const searchUrl = @json(route('courses.search', [], false));
        const coursesUrl = @json(route('courses.index', [], false));

        const searchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');

        let searchTimeout;
        let courseController = null;

        async function searchCourses(search) {
            // Cancel the previous request so an old response can never
            // overwrite the results of a newer search.
            if (courseController) {
                courseController.abort();
            }
            courseController = new AbortController();
            const controller = courseController;

            const params = new URLSearchParams({ search });

            try {
                const response = await fetch(`${searchUrl}?${params}`, {
                    signal: controller.signal,
                    headers: { 'Accept': 'application/json' },
                });

                if (!response.ok) {
                    const error = new Error(`Request failed with status ${response.status}`);
                    error.status = response.status;
                    throw error;
                }

                const courses = await response.json();

                courseResults.innerHTML = courses.length === 0
                    ? messageRow('No courses found.')
                    : courses.map(buildTableRow).join('');
            } catch (error) {
                // A cancelled request is expected, not an error.
                if (error.name === 'AbortError') {
                    return;
                }

                console.error('Course search failed:', error);
                courseResults.innerHTML = messageRow(fetchErrorMessage(error), true);
            }
        }

        // Debounce: wait until the user stops typing before searching.
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimeout);

            searchTimeout = setTimeout(() => {
                searchCourses(this.value.trim());
            }, 300);
        });

        function messageRow(text, isError = false) {
            return `
                <tr>
                    <td colspan="${columnCount}" class="table-message ${isError ? 'error' : ''}"
                        ${isError ? 'role="alert"' : ''}>${escapeHtml(text)}</td>
                </tr>
            `;
        }

        // Builds a row that looks exactly like the rows rendered by Blade.
        function buildTableRow(course) {
            const fee = Number(course.fee).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
            const level = escapeHtml(String(course.difficulty).toLowerCase());
            const owner = isAdmin ? `<td>${escapeHtml(course.user?.name)}</td>` : '';
            const status = course.is_active
                ? '<span class="badge badge-active">Yes</span>'
                : '<span class="badge badge-inactive">No</span>';

            return `
                <tr>
                    <td>${escapeHtml(course.id)}</td>
                    <td>${escapeHtml(course.name)}</td>
                    ${owner}
                    <td>${escapeHtml(course.duration)} weeks</td>
                    <td>${fee}</td>
                    <td><span class="badge badge-${level}">${escapeHtml(course.difficulty)}</span></td>
                    <td>${status}</td>
                    <td>
                        <a href="${coursesUrl}/${course.id}" class="btn btn-secondary btn-sm">View</a>
                        <a href="${coursesUrl}/${course.id}/edit" class="btn btn-secondary btn-sm">Edit</a>
                        ${deleteFormHtml(`${coursesUrl}/${course.id}`)}
                    </td>
                </tr>
            `;
        }
    </script>
</x-layouts.app>
