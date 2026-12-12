<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        // Admin sees every course; a normal user only their own.
        return view('course.list', [
            'courses' => $this->visibleCourses($request)->latest()->get(),
        ]);
    }

    /**
     * Live search (called with Fetch). Uses the same visibility rule as
     * index(), so a normal user can never find another user's courses.
     */
    public function search(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $courses = $this->visibleCourses($request)
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->latest()
            ->get();

        return response()->json($courses);
    }

    public function create()
    {
        return view('course.create');
    }

    public function store(Request $request)
    {
        // user_id is never taken from the browser: the relationship sets
        // it to the currently authenticated user.
        $course = $request->user()->courses()->create($request->validate($this->rules()));

        return redirect()
            ->route('courses.index')
            ->with('success', "Course {$course->name} created successfully!");
    }

    public function show(Course $course)
    {
        Gate::authorize('manage-course', $course);

        return view('course.detail', ['course' => $course]);
    }

    public function edit(Course $course)
    {
        Gate::authorize('manage-course', $course);

        return view('course.edit', ['course' => $course]);
    }

    public function update(Request $request, Course $course)
    {
        Gate::authorize('manage-course', $course);

        $course->update($request->validate($this->rules()));

        return redirect()
            ->route('courses.show', $course)
            ->with('success', 'Course updated successfully!');
    }

    public function destroy(Course $course)
    {
        Gate::authorize('manage-course', $course);

        $course->delete();

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course deleted successfully!');
    }

    /**
     * The query every list/search starts from:
     * admin -> all courses (with the owner's name), user -> only their own.
     */
    private function visibleCourses(Request $request)
    {
        $user = $request->user();

        return $user->isAdmin()
            ? Course::with('user:id,name')
            : $user->courses();
    }

    private function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'duration' => 'required|integer|min:1|max:520',
            'fee' => 'required|numeric|min:0|max:99999999.99',
            'difficulty' => ['required', Rule::in(['Easy', 'Medium', 'Hard'])],
            'is_active' => 'boolean',
        ];
    }
}
