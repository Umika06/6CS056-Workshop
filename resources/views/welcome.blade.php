<x-layouts.app title="Home">
    <h1>Training Institute</h1>

    @auth
        <p>Welcome, {{ auth()->user()->name }}.</p>
        <a href="{{ route('courses.index') }}" class="btn">My Courses</a>
    @else
        <p>Please log in or register to manage courses and students.</p>
        <a href="{{ route('login') }}" class="btn">Login</a>
        <a href="{{ route('register') }}" class="btn">Register</a>
    @endauth
</x-layouts.app>